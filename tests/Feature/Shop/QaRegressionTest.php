<?php

namespace Tests\Feature\Shop;

use App\Exceptions\ShopException;
use App\Models\Bike;
use App\Models\Review;
use App\Models\User;
use App\Services\CheckoutService;

class QaRegressionTest extends ShopTestCase
{
    public function test_place_order_itself_rejects_unconfigured_online_method(): void
    {
        $u = User::factory()->create();
        $this->fillCart($u, [[$this->product(), 1]]);
        config(['payment.sslcommerz.store_id' => null, 'payment.sslcommerz.store_password' => null]);
        $this->expectException(ShopException::class);
        app(CheckoutService::class)->placeOrder($u, $this->addressPayload(['payment_method' => 'bkash']));
    }

    public function test_place_order_rejects_disabled_cod(): void
    {
        $u = User::factory()->create();
        $this->fillCart($u, [[$this->product(), 1]]);
        \App\Models\Setting::create(['key' => 'payment_cod_enabled', 'value' => '0', 'group' => 'payment']);
        app(\App\Services\SettingsService::class)->flush();
        $this->expectException(ShopException::class);
        app(CheckoutService::class)->placeOrder($u, $this->addressPayload());
    }

    public function test_orders_index_redirects_to_customer_orders(): void
    {
        $this->actingAs(User::factory()->create())->get('/orders')->assertRedirect('/my/orders');
    }

    public function test_edited_review_resets_to_unapproved(): void
    {
        $u = User::factory()->create();
        $bike = Bike::factory()->create();
        $r = Review::create(['user_id' => $u->id, 'reviewable_type' => 'bike', 'reviewable_id' => $bike->id, 'rating' => 5, 'title' => 'Great', 'body' => 'Really nice bike indeed.', 'is_approved' => true]);
        $this->actingAs($u)->put("/my/reviews/{$r->id}", ['rating' => 4, 'title' => 'Edited', 'body' => 'Edited body text here.'])->assertRedirect();
        $this->assertFalse((bool) $r->fresh()->is_approved);
    }

    public function test_helpers_are_single_and_defaults_exist(): void
    {
        $this->assertSame('৳1,25,000', money(125000));
        $this->assertSame(0, wishlist_count());
        foreach (['test_ride_slots', 'service_booking_window_days', 'service_cc_bands', 'coupon_once_per_user', 'auto_approve_reviews'] as $k) {
            $this->assertNotNull(\App\Services\SettingsService::defaults()[$k] ?? null, $k);
        }
        $this->assertFileDoesNotExist(app_path('View/helpers.php'));
    }

    public function test_bike_card_has_compare_button_on_home(): void
    {
        Bike::factory()->create(['is_featured' => true, 'is_active' => true]);
        $this->get('/')->assertOk()->assertSee('data-compare', false);
    }

    public function test_service_booking_new_bike_inline_errors(): void
    {
        $u = User::factory()->create();
        $s = \App\Models\Service::factory()->create();
        $res = $this->actingAs($u)->from('/service/book')->post('/service/book', [
            'service_id' => $s->id, 'bike_mode' => 'new', 'new_bike' => ['brand' => '', 'model' => ''],
            'scheduled_date' => now()->addDay()->toDateString(), 'time_slot' => '09:00',
        ]);
        $res->assertSessionHasErrors(['new_bike.brand', 'new_bike.model']);
        $this->actingAs($u)->get('/service/book')->assertOk();
    }

    public function test_cart_adds_do_not_consume_the_checkout_throttle(): void
    {
        $u = User::factory()->create();
        $p = $this->product(['stock' => 100]);
        for ($i = 0; $i < 12; $i++) {
            $this->actingAs($u)->postJson('/cart/add', ['id' => $p->id, 'type' => 'product', 'qty' => 1])->assertOk();
        }
        $this->actingAs($u)->post('/checkout', $this->addressPayload())->assertRedirect();
        $this->assertSame(1, \App\Models\Order::count());
    }
}
