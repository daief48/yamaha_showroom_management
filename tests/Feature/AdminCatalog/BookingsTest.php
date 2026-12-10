<?php

namespace Tests\Feature\AdminCatalog;

use App\Models\Bike;
use App\Models\BikeBooking;
use App\Models\Notification;
use App\Models\TestRideBooking;

class BookingsTest extends AdminCatalogTestCase
{
    public function test_test_ride_flow_notifies_customer(): void
    {
        $admin = $this->admin();
        $ride = TestRideBooking::factory()->create();
        $this->actingAs($admin)->get('/admin/test-rides')->assertOk()->assertSee($ride->name);
        $this->actingAs($admin)->get('/admin/test-rides?status=pending&date='.$ride->preferred_date->toDateString().'&q=zzz')->assertOk();
        $this->actingAs($admin)->get(route('admin.test-rides.show', $ride))->assertOk();

        $this->actingAs($admin)->patch(route('admin.test-rides.status', $ride), ['status' => 'completed'])->assertSessionHas('error');
        $this->actingAs($admin)->patch(route('admin.test-rides.status', $ride), ['status' => 'confirmed', 'admin_note' => 'See you at 10'])->assertSessionHas('success');
        $this->assertSame('confirmed', $ride->fresh()->status->value);
        $this->assertSame(1, Notification::where('user_id', $ride->user_id)->count());
        $this->actingAs($admin)->patch(route('admin.test-rides.status', $ride), ['status' => 'completed'])->assertSessionHas('success');
        $this->actingAs($admin)->get(route('admin.test-rides.show', $ride))->assertOk()->assertSee('no further changes');
    }

    public function test_bike_booking_completion_decrements_stock_with_guard(): void
    {
        $admin = $this->admin();
        $bike = Bike::factory()->create(['stock' => 1]);
        $booking = BikeBooking::factory()->create(['bike_id' => $bike->id]);
        $this->actingAs($admin)->get('/admin/bike-bookings')->assertOk()->assertSee($booking->booking_no);
        $this->actingAs($admin)->get('/admin/bike-bookings?status=pending&q=BKG&from=2020-01-01')->assertOk();
        $this->actingAs($admin)->get(route('admin.bike-bookings.show', $booking))->assertOk();

        $this->actingAs($admin)->patch(route('admin.bike-bookings.status', $booking), ['status' => 'confirmed'])->assertSessionHas('success');
        $this->actingAs($admin)->patch(route('admin.bike-bookings.status', $booking), ['status' => 'completed'])->assertSessionHas('success');
        $this->assertSame(0, $bike->fresh()->stock);
        $this->assertDatabaseHas('inventory_transactions', ['inventoriable_type' => 'bike', 'type' => 'sale', 'quantity' => -1, 'reference' => $booking->booking_no]);
        $this->assertSame(2, Notification::where('user_id', $booking->user_id)->count());

        // out of stock guard: booking stays confirmed
        $b2 = BikeBooking::factory()->create(['bike_id' => $bike->id, 'status' => 'confirmed']);
        $this->actingAs($admin)->patch(route('admin.bike-bookings.status', $b2), ['status' => 'completed'])->assertSessionHas('error');
        $this->assertSame('confirmed', $b2->fresh()->status->value);
        $this->assertSame(0, $bike->fresh()->stock);
    }

    public function test_invalid_status_value_rejected(): void
    {
        $ride = TestRideBooking::factory()->create();
        $this->actingAs($this->admin())->patch(route('admin.test-rides.status', $ride), ['status' => 'nope'])->assertSessionHasErrors('status');
    }
}
