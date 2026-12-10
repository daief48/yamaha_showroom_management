<?php

namespace App\Services;

use App\Exceptions\ShopException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CartService
{
    public const COUPON_SESSION_KEY = 'cart_coupon';

    public const DISTRICT_SESSION_KEY = 'cart_district';

    public function __construct(private CouponService $coupons, private DeliveryService $delivery)
    {
    }

    /** Current user's / session's cart (null when none exists and $create is false). */
    public function cart(bool $create = false): ?Cart
    {
        if (auth()->check()) {
            $q = Cart::query()->where('user_id', auth()->id());
            $attrs = ['user_id' => auth()->id()];
        } else {
            $sid = session()->getId();
            $q = Cart::query()->whereNull('user_id')->where('session_id', $sid);
            $attrs = ['session_id' => $sid];
        }

        return $q->first() ?? ($create ? Cart::create($attrs) : null);
    }

    public function count(): int
    {
        $cart = $this->cart();

        return $cart ? (int) $cart->items()->sum('quantity') : 0;
    }

    public function add(Product|int $product, int $qty = 1): CartItem
    {
        $qty = max(1, $qty);

        return DB::transaction(function () use ($product, $qty) {
            $p = Product::query()->find($product instanceof Product ? $product->id : $product);
            if (! $p || ! $p->is_active) {
                throw new ShopException('This product is not available.');
            }
            $cart = $this->cart(true);
            $item = $cart->items()->where('product_id', $p->id)->first();
            $newQty = ($item?->quantity ?? 0) + $qty;
            $this->assertStock($p, $newQty);
            if ($item) {
                $item->update(['quantity' => $newQty, 'unit_price' => $p->final_price]);
            } else {
                $item = $cart->items()->create(['product_id' => $p->id, 'quantity' => $newQty, 'unit_price' => $p->final_price]);
            }
            $cart->touch();

            return $item;
        });
    }

    public function update(CartItem $item, int $qty): ?CartItem
    {
        $this->assertOwns($item);
        if ($qty <= 0) {
            $this->remove($item);

            return null;
        }
        $p = $item->product;
        if (! $p || $p->trashed() || ! $p->is_active) {
            throw new ShopException('This product is no longer available.');
        }
        $this->assertStock($p, $qty);
        $item->update(['quantity' => $qty, 'unit_price' => $p->final_price]);

        return $item;
    }

    public function remove(CartItem $item): void
    {
        $this->assertOwns($item);
        $item->delete();
    }

    public function clear(?Cart $cart = null): void
    {
        $cart ??= $this->cart();
        $cart?->items()->delete();
        session()->forget(self::COUPON_SESSION_KEY);
    }

    /** Merge a guest (session) cart into the user's cart. Quantities are capped to available stock. */
    public function mergeGuestCart(string $sessionId, User $user): void
    {
        $guest = Cart::query()->whereNull('user_id')->where('session_id', $sessionId)->first();
        if (! $guest) {
            return;
        }
        DB::transaction(function () use ($guest, $user) {
            $mine = Cart::query()->firstOrCreate(['user_id' => $user->id]);
            foreach ($guest->items()->with('product')->get() as $gi) {
                $p = $gi->product;
                if (! $p || $p->trashed() || ! $p->is_active || $p->stock <= 0) {
                    continue;
                }
                $existing = $mine->items()->where('product_id', $p->id)->first();
                $qty = min(($existing?->quantity ?? 0) + $gi->quantity, $p->stock);
                if ($existing) {
                    $existing->update(['quantity' => $qty, 'unit_price' => $p->final_price]);
                } else {
                    $mine->items()->create(['product_id' => $p->id, 'quantity' => $qty, 'unit_price' => $p->final_price]);
                }
            }
            $guest->delete();
        });
    }

    /**
     * Fully computed cart. Prices always come from the current product price.
     *
     * @return array{cart:?Cart,lines:Collection,count:int,subtotal:float,discount:float,coupon:?Coupon,coupon_error:?string,
     *               delivery:array,delivery_charge:float,total:float,issues:array,has_issues:bool}
     */
    public function summary(?string $district = null, ?string $couponCode = null): array
    {
        $cart = $this->cart();
        $items = $cart ? $cart->items()->with('product')->orderBy('id')->get() : collect();
        $lines = collect();
        $issues = [];
        foreach ($items as $item) {
            $p = $item->product;
            if (! $p || $p->trashed() || ! $p->is_active) {
                $issues[] = ($p?->name ?? 'An item').' is no longer available.';
                $item->delete();

                continue;
            }
            if ($p->stock < $item->quantity) {
                if ($p->stock <= 0) {
                    $issues[] = "{$p->name} is out of stock.";
                } else {
                    $issues[] = "Only {$p->stock} of {$p->name} left; quantity adjusted.";
                    $item->update(['quantity' => $p->stock]);
                }
                if ($p->stock <= 0) {
                    $lines->push(['item' => $item, 'product' => $p, 'qty' => $item->quantity, 'price' => $p->final_price, 'total' => round($p->final_price * $item->quantity, 2), 'unavailable' => true]);

                    continue;
                }
            }
            $lines->push(['item' => $item, 'product' => $p, 'qty' => $item->quantity, 'price' => $p->final_price,
                'total' => round($p->final_price * $item->quantity, 2), 'unavailable' => false]);
        }
        $subtotal = round($lines->where('unavailable', false)->sum('total'), 2);

        $coupon = null;
        $discount = 0.0;
        $couponError = null;
        $code = $couponCode ?? session(self::COUPON_SESSION_KEY);
        if ($code && $subtotal > 0) {
            try {
                $coupon = $this->coupons->validate($code, $subtotal, auth()->user());
                $discount = $this->coupons->discount($coupon, $subtotal);
            } catch (ShopException $e) {
                $couponError = $e->getMessage();
                if ($couponCode === null) {
                    session()->forget(self::COUPON_SESSION_KEY);
                }
            }
        }
        $district ??= session(self::DISTRICT_SESSION_KEY) ?: 'Dhaka'; // estimate as Dhaka until a district is chosen
        $afterDiscount = max(0, $subtotal - $discount);
        $delivery = $this->delivery->quote($district, $afterDiscount);
        $deliveryCharge = $subtotal > 0 ? $delivery['charge'] : 0.0;

        return [
            'cart' => $cart, 'lines' => $lines, 'count' => (int) $lines->sum('qty'), 'subtotal' => $subtotal,
            'discount' => $discount, 'coupon' => $coupon, 'coupon_error' => $couponError, 'delivery' => $delivery,
            'delivery_charge' => $deliveryCharge, 'total' => round($afterDiscount + $deliveryCharge, 2),
            'issues' => $issues, 'has_issues' => $lines->contains('unavailable', true) || $issues !== [],
        ];
    }

    public function applyCoupon(string $code): Coupon
    {
        $s = $this->summary(null, '');
        if ($s['subtotal'] <= 0) {
            throw new ShopException('Your cart is empty.');
        }
        $coupon = $this->coupons->validate($code, $s['subtotal'], auth()->user());
        session([self::COUPON_SESSION_KEY => $coupon->code]);

        return $coupon;
    }

    public function removeCoupon(): void
    {
        session()->forget(self::COUPON_SESSION_KEY);
    }

    /** Payload for GET /cart/mini. */
    public function mini(): array
    {
        $s = $this->summary();

        return [
            'items' => $s['lines']->map(fn ($l) => [
                'id' => $l['item']->id,
                'name' => $l['product']->name,
                'image' => $l['product']->thumbnail_url,
                'url' => url('/parts/'.$l['product']->slug),
                'qty' => $l['qty'],
                'price_formatted' => money($l['price']),
                'line_total_formatted' => money($l['total']),
            ])->values()->all(),
            'subtotal_formatted' => money($s['subtotal']),
            'count' => $s['count'],
        ];
    }

    private function assertStock(Product $p, int $qty): void
    {
        if ($p->stock <= 0) {
            throw new ShopException("{$p->name} is out of stock.");
        }
        if ($qty > $p->stock) {
            throw new ShopException("Only {$p->stock} unit(s) of {$p->name} available.");
        }
    }

    private function assertOwns(CartItem $item): void
    {
        $cart = $this->cart();
        abort_unless($cart && $item->cart_id === $cart->id, 403);
    }
}
