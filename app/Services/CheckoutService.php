<?php

namespace App\Services;

use App\Enums\InventoryType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\ShopException;
use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CheckoutService
{
    public function __construct(
        private CartService $carts,
        private CouponService $coupons,
        private DeliveryService $delivery,
        private InventoryService $inventory,
        private \App\Services\Payment\PaymentManager $payments,
    ) {
    }

    /**
     * Place an order from the user's cart in ONE transaction. Prices, stock, coupon and delivery are recomputed server-side.
     *
     * @param  array{name:string,email?:?string,phone:string,address_line:string,city:string,district:string,postcode?:?string,payment_method:string,notes?:?string}  $data
     */
    public function placeOrder(User $user, array $data, ?string $couponCode = null): Order
    {
        $method = PaymentMethod::tryFrom((string) ($data['payment_method'] ?? ''));
        if (! $method || ! $this->payments->isAvailable($method)) {
            throw new ShopException('This payment method is not available right now. Please choose another.');
        }
        $cart = Cart::query()->where('user_id', $user->id)->first();
        if (! $cart || ! $cart->items()->exists()) {
            throw new ShopException('Your cart is empty.');
        }
        $couponCode ??= session(CartService::COUPON_SESSION_KEY);

        try {
            $order = DB::transaction(function () use ($user, $data, $cart, $method, $couponCode) {
                $items = $cart->items()->orderBy('product_id')->get();
                $products = Product::query()->whereIn('id', $items->pluck('product_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');

                $subtotal = 0.0;
                foreach ($items as $item) {
                    $p = $products->get($item->product_id);
                    if (! $p || ! $p->is_active) {
                        throw new ShopException(($p?->name ?? 'An item').' is no longer available. Please review your cart.');
                    }
                    if ($p->stock < $item->quantity) {
                        throw new ShopException($p->stock > 0
                            ? "Only {$p->stock} unit(s) of {$p->name} left. Please update your cart."
                            : "{$p->name} is out of stock. Please remove it from your cart.");
                    }
                    $subtotal += $p->final_price * $item->quantity;
                }
                $subtotal = round($subtotal, 2);

                $discount = 0.0;
                $coupon = null;
                if ($couponCode) {
                    $coupon = $this->coupons->validate($couponCode, $subtotal, $user);
                    $discount = $this->coupons->consume($coupon, $subtotal, $user);
                }
                $quote = $this->delivery->quote($data['district'] ?? null, max(0, $subtotal - $discount));
                $total = round($subtotal - $discount + $quote['charge'], 2);

                $order = Order::create([
                    'order_no' => Order::generateOrderNo(),
                    'user_id' => $user->id,
                    'name' => $data['name'], 'email' => $data['email'] ?? $user->email, 'phone' => $data['phone'],
                    'address_line' => $data['address_line'], 'city' => $data['city'], 'district' => $data['district'] ?? null,
                    'postcode' => $data['postcode'] ?? null,
                    'subtotal' => $subtotal, 'discount' => $discount, 'delivery_charge' => $quote['charge'], 'total' => $total,
                    'coupon_id' => $coupon?->id, 'coupon_code' => $coupon?->code,
                    'status' => OrderStatus::Pending,
                    'payment_status' => $method === PaymentMethod::Cod ? PaymentStatus::Unpaid : PaymentStatus::Pending,
                    'payment_method' => $method, 'delivery_zone' => $quote['zone'], 'notes' => $data['notes'] ?? null,
                    'placed_at' => now(),
                ]);

                foreach ($items as $item) {
                    $p = $products->get($item->product_id);
                    $order->items()->create([
                        'product_id' => $p->id, 'orderable_type' => 'product', 'orderable_id' => $p->id,
                        'name' => $p->name, 'sku' => $p->sku, 'price' => $p->final_price, 'qty' => $item->quantity,
                        'total' => round($p->final_price * $item->quantity, 2),
                    ]);
                    $this->inventory->decrease($p, $item->quantity, InventoryType::Sale, $order->order_no, 'Order placed', $user->id);
                }

                $order->payments()->create([
                    'method' => $method, 'amount' => $total,
                    'status' => $method === PaymentMethod::Cod ? PaymentStatus::Unpaid : PaymentStatus::Pending,
                ]);
                OrderStatusHistory::create(['order_id' => $order->id, 'status' => OrderStatus::Pending, 'note' => 'Order placed', 'user_id' => $user->id]);

                $cart->items()->delete();

                return $order;
            });
        } catch (RuntimeException $e) {
            // InventoryService throws a plain RuntimeException on insufficient stock.
            throw $e instanceof ShopException ? $e : new ShopException($e->getMessage(), 0, $e);
        }

        session()->forget(CartService::COUPON_SESSION_KEY);
        $this->notify($order, $user);

        return $order;
    }

    private function notify(Order $order, User $user): void
    {
        try {
            NotificationService::user($user, 'order', "Order {$order->order_no} received",
                'Thanks for your order of '.money($order->total).'. We will confirm it shortly.', url('/orders/'.$order->order_no));
            NotificationService::admins('orders.manage', 'order', "New order {$order->order_no}",
                "{$order->name} placed an order of ".money($order->total).' ('.$order->payment_method->label().').',
                \Illuminate\Support\Facades\Route::has('admin.orders.show') ? route('admin.orders.show', $order) : null);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
