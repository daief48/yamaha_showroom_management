<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\PaymentMethod;
use App\Exceptions\ShopException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\CheckoutRequest;
use App\Models\Address;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\DeliveryService;
use App\Services\Payment\PaymentManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(private CartService $carts, private CheckoutService $checkout, private PaymentManager $payments)
    {
    }

    public function show(): View|RedirectResponse
    {
        $user = auth()->user();
        $addresses = Address::where('user_id', $user->id)->orderByDesc('is_default')->latest('id')->get();
        $default = $addresses->first();
        $s = $this->carts->summary($default?->district);
        if ($s['lines']->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Your cart is empty.');
        }

        $methods = collect(PaymentMethod::cases())->map(fn (PaymentMethod $m) => [
            'value' => $m->value, 'label' => $m === PaymentMethod::Cod ? 'Cash on Delivery' : (config("payment.methods.{$m->value}.label") ?? $m->label()),
            'available' => $this->payments->isAvailable($m),
        ]);

        return view('shop.checkout', [
            's' => $s, 'addresses' => $addresses, 'default' => $default, 'methods' => $methods,
            'districts' => DeliveryService::DISTRICTS,
            'rates' => ['dhaka' => app(DeliveryService::class)->charge('dhaka', 0), 'outside' => app(DeliveryService::class)->charge('outside', 0),
                'threshold' => app(DeliveryService::class)->freeThreshold()],
        ]);
    }

    public function store(CheckoutRequest $request): RedirectResponse
    {
        $method = PaymentMethod::from($request->input('payment_method'));
        if (! $this->payments->isAvailable($method)) {
            return back()->withInput()->withErrors(['payment_method' => 'This payment method is not available right now. Please choose another.']);
        }

        $data = $request->addressData() + ['payment_method' => $method->value, 'notes' => $request->input('notes')];
        try {
            $order = $this->checkout->placeOrder($request->user(), $data);
        } catch (ShopException $e) {
            return redirect()->route('cart.index')->with('error', $e->getMessage());
        }

        if (! $request->filled('address_id') && $request->boolean('save_address')) {
            $user = $request->user();
            Address::create([
                'user_id' => $user->id, 'label' => 'Home', 'name' => $data['name'], 'phone' => $data['phone'], 'address_line' => $data['address_line'],
                'city' => $data['city'], 'district' => $data['district'], 'postcode' => $data['postcode'],
                'is_default' => ! Address::where('user_id', $user->id)->exists(),
            ]);
        }

        if ($method === PaymentMethod::Cod) {
            return redirect()->route('orders.show', $order)->with('success', "Order {$order->order_no} placed! Pay on delivery.");
        }
        try {
            return redirect()->away($this->payments->start($order));
        } catch (ShopException $e) {
            return redirect()->route('orders.show', $order)->with('warning', 'Order placed, but payment could not be started: '.$e->getMessage().' You can retry from here.');
        }
    }
}
