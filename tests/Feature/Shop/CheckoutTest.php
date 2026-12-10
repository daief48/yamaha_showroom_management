<?php

namespace Tests\Feature\Shop;

use App\Enums\InventoryType;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\ShopException;
use App\Models\Coupon;
use App\Models\InventoryTransaction;
use App\Models\Notification;
use App\Models\Order;
use App\Models\User;
use App\Services\CheckoutService;
use App\Services\CouponService;
use App\Services\DeliveryService;

class CheckoutTest extends ShopTestCase
{
    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/checkout')->assertRedirect(route('login'));
    }

    public function test_checkout_page_renders_and_empty_cart_redirects(): void
    {
        $u = User::factory()->create();
        $this->actingAs($u)->get('/checkout')->assertRedirect(route('cart.index'));
        $this->fillCart($u, [[$this->product(), 1]]);
        $this->actingAs($u)->get('/checkout')->assertOk()->assertSee('Place order');
    }

    public function test_cod_checkout_creates_order_items_decrements_stock_and_clears_cart(): void
    {
        $u = User::factory()->create();
        $a = $this->product(['price' => 1000, 'discount_price' => 800, 'stock' => 5]);
        $b = $this->product(['price' => 500, 'stock' => 3]);
        $this->fillCart($u, [[$a, 2], [$b, 1]]);

        $res = $this->actingAs($u)->post('/checkout', $this->addressPayload());
        $order = Order::first();
        $res->assertRedirect(route('orders.show', $order));

        $this->assertSame('2100.00', $order->subtotal);          // 2*800 + 500, server-recomputed
        $this->assertSame('60.00', $order->delivery_charge);     // Dhaka
        $this->assertSame('2160.00', $order->total);
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame(PaymentStatus::Unpaid, $order->payment_status);
        $this->assertCount(2, $order->items);
        $this->assertSame(3, $a->fresh()->stock);
        $this->assertSame(2, $b->fresh()->stock);
        $this->assertTrue(InventoryTransaction::where('reference', $order->order_no)->where('type', InventoryType::Sale->value)->count() === 2);
        $this->assertSame(0, $u->fresh()->id ? \App\Models\CartItem::count() : 1);
        $this->assertCount(1, $order->payments);
        $this->assertCount(1, $order->histories);
        $this->assertTrue(Notification::where('user_id', $u->id)->exists());
    }

    public function test_client_cannot_tamper_prices(): void
    {
        $u = User::factory()->create();
        $p = $this->product(['price' => 1000]);
        $this->fillCart($u, [[$p, 1]]);
        $this->actingAs($u)->post('/checkout', $this->addressPayload(['total' => 1, 'subtotal' => 1, 'delivery_charge' => 0]));
        $this->assertSame('1060.00', Order::first()->total);
    }

    public function test_oversell_is_blocked(): void
    {
        $p = $this->product(['stock' => 1]);
        $u1 = User::factory()->create();
        $u2 = User::factory()->create();
        $this->fillCart($u1, [[$p, 1]]);
        $this->fillCart($u2, [[$p, 1]]);

        $this->actingAs($u1)->post('/checkout', $this->addressPayload())->assertRedirect();
        $this->actingAs($u2)->post('/checkout', $this->addressPayload())->assertRedirect(route('cart.index'))->assertSessionHas('error');

        $this->assertSame(1, Order::count());
        $this->assertSame(0, $p->fresh()->stock);
    }

    public function test_failed_checkout_rolls_back_everything(): void
    {
        $u = User::factory()->create();
        $ok = $this->product(['stock' => 5]);
        $bad = $this->product(['stock' => 0]);
        $this->fillCart($u, [[$ok, 1], [$bad, 1]]);
        $this->actingAs($u)->post('/checkout', $this->addressPayload())->assertSessionHas('error');
        $this->assertSame(0, Order::count());
        $this->assertSame(5, $ok->fresh()->stock);
    }

    public function test_inactive_product_cannot_be_ordered(): void
    {
        $u = User::factory()->create();
        $p = $this->product();
        $this->fillCart($u, [[$p, 1]]);
        $p->update(['is_active' => false]);
        $this->expectException(ShopException::class);
        app(CheckoutService::class)->placeOrder($u, $this->addressPayload());
    }

    public function test_validation_errors(): void
    {
        $u = User::factory()->create();
        $this->fillCart($u, [[$this->product(), 1]]);
        $this->actingAs($u)->post('/checkout', ['payment_method' => 'cod'])->assertSessionHasErrors(['name', 'phone', 'address_line', 'district']);
        $this->actingAs($u)->post('/checkout', $this->addressPayload(['phone' => '123']))->assertSessionHasErrors('phone');
        $this->actingAs($u)->post('/checkout', $this->addressPayload(['payment_method' => 'bitcoin']))->assertSessionHasErrors('payment_method');
    }

    public function test_cannot_use_another_users_saved_address(): void
    {
        $u = User::factory()->create();
        $other = User::factory()->create();
        $addr = \App\Models\Address::factory()->create(['user_id' => $other->id]);
        $this->fillCart($u, [[$this->product(), 1]]);
        $this->actingAs($u)->post('/checkout', ['address_id' => $addr->id, 'payment_method' => 'cod'])->assertSessionHasErrors('address_id');
        $this->assertSame(0, Order::count());
    }

    public function test_saved_address_checkout_and_outside_dhaka_charge(): void
    {
        $u = User::factory()->create();
        $addr = \App\Models\Address::factory()->create(['user_id' => $u->id, 'district' => 'Sylhet']);
        $this->fillCart($u, [[$this->product(['price' => 1000]), 1]]);
        $this->actingAs($u)->post('/checkout', ['address_id' => $addr->id, 'payment_method' => 'cod'])->assertRedirect();
        $o = Order::first();
        $this->assertSame('120.00', $o->delivery_charge);
        $this->assertSame('outside', $o->delivery_zone);
        $this->assertSame('Sylhet', $o->district);
    }

    public function test_online_method_rejected_when_gateway_not_configured(): void
    {
        config(['payment.sslcommerz.store_id' => null, 'payment.sslcommerz.store_password' => null]);
        $u = User::factory()->create();
        $this->fillCart($u, [[$this->product(), 1]]);
        $this->actingAs($u)->post('/checkout', $this->addressPayload(['payment_method' => 'bkash']))->assertSessionHasErrors('payment_method');
        $this->assertSame(0, Order::count());
    }

    // --- coupons -------------------------------------------------------------------------------

    public function test_coupon_math(): void
    {
        $svc = app(CouponService::class);
        $pct = Coupon::factory()->create(['type' => 'percent', 'value' => 10, 'max_discount' => 150, 'min_order' => 1000]);
        $this->assertSame(100.0, $svc->discount($pct, 1000));
        $this->assertSame(150.0, $svc->discount($pct, 5000)); // capped
        $fixed = Coupon::factory()->create(['type' => 'fixed', 'value' => 300, 'max_discount' => null]);
        $this->assertSame(300.0, $svc->discount($fixed, 1000));
        $this->assertSame(200.0, $svc->discount($fixed, 200)); // never exceeds subtotal
    }

    public function test_coupon_validation_rules(): void
    {
        $svc = app(CouponService::class);
        $c = Coupon::factory()->create(['min_order' => 1000]);
        $this->expectExceptionMessageMatches('/Minimum order/');
        try {
            $svc->validate($c->code, 500);
        } finally {
            foreach ([
                Coupon::factory()->expired()->create(),
                Coupon::factory()->create(['is_active' => false]),
                Coupon::factory()->create(['usage_limit' => 1, 'used_count' => 1]),
                Coupon::factory()->create(['starts_at' => now()->addDay()]),
            ] as $bad) {
                try {
                    $svc->validate($bad->code, 5000);
                    $this->fail('Expected coupon rejection for '.$bad->code);
                } catch (ShopException) {
                    $this->assertTrue(true);
                }
            }
            $this->assertSame($c->id, $svc->validate(strtolower($c->code), 1000)->id);
        }
    }

    public function test_coupon_applied_through_cart_and_consumed_at_checkout_once_per_user(): void
    {
        $u = User::factory()->create();
        $coupon = Coupon::factory()->create(['type' => 'percent', 'value' => 10, 'max_discount' => null, 'min_order' => 500, 'usage_limit' => 5]);
        $p = $this->product(['price' => 2000, 'stock' => 10]);
        $this->fillCart($u, [[$p, 1]]);

        $this->actingAs($u)->post('/cart/coupon', ['code' => $coupon->code])->assertSessionHas('success');
        $this->actingAs($u)->get('/cart')->assertOk()->assertSee($coupon->code);
        $this->actingAs($u)->post('/checkout', $this->addressPayload())->assertRedirect();

        $o = Order::first();
        $this->assertSame('200.00', $o->discount);
        $this->assertSame('1860.00', $o->total); // 2000 - 200 + 60
        $this->assertSame($coupon->code, $o->coupon_code);
        $this->assertSame(1, $coupon->fresh()->used_count);

        $this->fillCart($u, [[$p, 1]]);
        $this->actingAs($u)->post('/cart/coupon', ['code' => $coupon->code])->assertSessionHas('error');
    }

    public function test_invalid_coupon_json_returns_422(): void
    {
        $u = User::factory()->create();
        $this->fillCart($u, [[$this->product(), 1]]);
        $this->actingAs($u)->postJson('/cart/coupon', ['code' => 'NOPE'])->assertStatus(422)->assertJsonStructure(['message']);
    }

    // --- delivery -------------------------------------------------------------------------------

    public function test_delivery_zones_and_free_threshold(): void
    {
        $d = app(DeliveryService::class);
        $this->assertCount(64, DeliveryService::DISTRICTS);
        $this->assertSame('dhaka', $d->zoneFor('Dhaka'));
        $this->assertSame('dhaka', $d->zoneFor(' dhaka '));
        $this->assertSame('outside', $d->zoneFor('Khulna'));
        $this->assertSame(60.0, $d->charge('dhaka', 100));
        $this->assertSame(120.0, $d->charge('outside', 100));

        \App\Models\Setting::create(['key' => 'delivery_charge_dhaka', 'value' => '80', 'group' => 'delivery']);
        \App\Models\Setting::create(['key' => 'free_delivery_threshold', 'value' => '5000', 'group' => 'delivery']);
        app(\App\Services\SettingsService::class)->flush();
        $this->assertSame(80.0, $d->charge('dhaka', 100));
        $this->assertSame(0.0, $d->charge('outside', 5000));
        $this->assertTrue($d->quote('Dhaka', 6000)['free']);
    }
}
