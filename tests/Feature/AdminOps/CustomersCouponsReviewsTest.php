<?php

namespace Tests\Feature\AdminOps;

use App\Models\Bike;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Review;

class CustomersCouponsReviewsTest extends AdminOpsTestCase
{
    public function test_customer_pages_and_edit(): void
    {
        $admin = $this->staff();
        $c = $this->customer(['name' => 'Zed Customer']);
        Order::factory()->create(['user_id' => $c->id, 'status' => 'delivered', 'total' => 2500]);
        $this->actingAs($admin)->get(route('admin.customers.index', ['q' => 'Zed']))->assertOk()->assertSee('Zed Customer');
        $this->get(route('admin.customers.show', $c))->assertOk()->assertSee('2,500');
        $this->get(route('admin.customers.edit', $c))->assertOk();
        $this->put(route('admin.customers.update', $c), ['name' => 'Zed Two', 'email' => $c->email, 'phone' => '01700000000'])->assertSessionHasNoErrors();
        $this->assertSame('Zed Two', $c->fresh()->name);
        $this->put(route('admin.customers.update', $c), ['name' => '', 'email' => 'bad'])->assertSessionHasErrors(['name', 'email']);
        // staff are not listed as customers
        $this->get(route('admin.customers.show', $admin))->assertNotFound();
    }

    public function test_toggle_and_protection(): void
    {
        $admin = $this->staff();
        $c = $this->customer();
        $this->actingAs($admin)->post(route('admin.customers.toggle', $c))->assertSessionHas('success');
        $this->assertFalse($c->fresh()->is_active);
        $this->post(route('admin.customers.toggle', $c));
        $this->assertTrue($c->fresh()->is_active);

        $this->post(route('admin.customers.toggle', $admin))->assertSessionHas('error');
        $this->assertTrue($admin->fresh()->is_active);
        $other = $this->staff();
        $manager = $this->staff('sales');
        $this->actingAs($manager)->post(route('admin.customers.toggle', $other))->assertSessionHas('error');
        $this->assertTrue($other->fresh()->is_active);
    }

    public function test_customers_cannot_be_hard_deleted(): void
    {
        $c = $this->customer();
        $this->actingAs($this->staff())->delete('/admin/customers/'.$c->id)->assertStatus(405);
        $this->assertDatabaseHas('users', ['id' => $c->id]);
    }

    public function test_coupon_validation_and_crud(): void
    {
        $this->actingAs($this->staff('sales'));
        $this->get(route('admin.coupons.create'))->assertOk();
        $this->post(route('admin.coupons.store'), ['code' => 'a b', 'type' => 'weird', 'value' => 0])->assertSessionHasErrors(['code', 'type', 'value']);
        $this->post(route('admin.coupons.store'), ['code' => 'save10', 'type' => 'percent', 'value' => 150])->assertSessionHasErrors('value');
        $this->post(route('admin.coupons.store'), ['code' => 'SAVE10', 'type' => 'percent', 'value' => 10, 'starts_at' => '2030-01-02', 'expires_at' => '2030-01-01'])->assertSessionHasErrors('expires_at');

        $this->post(route('admin.coupons.store'), ['code' => 'save10', 'type' => 'percent', 'value' => 10, 'min_order' => 500, 'max_discount' => 300, 'usage_limit' => 5, 'is_active' => 1])->assertSessionHasNoErrors();
        $c = Coupon::where('code', 'SAVE10')->firstOrFail();
        $this->post(route('admin.coupons.store'), ['code' => 'SAVE10', 'type' => 'fixed', 'value' => 50])->assertSessionHasErrors('code');
        $this->get(route('admin.coupons.index'))->assertOk()->assertSee('SAVE10');
        $this->get(route('admin.coupons.edit', $c))->assertOk();
        $this->put(route('admin.coupons.update', $c), ['code' => 'SAVE10', 'type' => 'fixed', 'value' => 50, 'is_active' => 1])->assertSessionHasNoErrors();
        $this->assertSame('fixed', $c->fresh()->type);
        $this->post(route('admin.coupons.toggle', $c));
        $this->assertFalse($c->fresh()->is_active);
        $this->delete(route('admin.coupons.destroy', $c));
        $this->assertDatabaseMissing('coupons', ['id' => $c->id]);
    }

    public function test_coupon_used_on_order_is_deactivated_not_deleted(): void
    {
        $c = Coupon::factory()->create();
        Order::factory()->create(['coupon_id' => $c->id, 'coupon_code' => $c->code]);
        $this->actingAs($this->staff())->delete(route('admin.coupons.destroy', $c));
        $this->assertDatabaseHas('coupons', ['id' => $c->id, 'is_active' => 0]);
    }

    public function test_review_moderation(): void
    {
        $this->actingAs($this->staff('content'));
        $r = Review::factory()->create(['is_approved' => false, 'reviewable_id' => Bike::factory()->create()->id]);
        $this->get(route('admin.reviews.index', ['status' => 'pending']))->assertOk()->assertSee($r->title);
        $this->post(route('admin.reviews.approve', $r));
        $this->assertTrue($r->fresh()->is_approved);
        $this->post(route('admin.reviews.reply', $r), ['admin_reply' => 'Thanks for riding with us']);
        $this->assertSame('Thanks for riding with us', $r->fresh()->admin_reply);
        $this->get(route('admin.reviews.index', ['status' => 'approved']))->assertOk()->assertSee('Thanks for riding with us');
        $this->post(route('admin.reviews.reject', $r));
        $this->assertFalse($r->fresh()->is_approved);
        $this->delete(route('admin.reviews.destroy', $r));
        $this->assertDatabaseMissing('reviews', ['id' => $r->id]);
    }
}
