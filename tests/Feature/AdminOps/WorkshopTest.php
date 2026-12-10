<?php

namespace Tests\Feature\AdminOps;

use App\Enums\BookingStatus;
use App\Enums\ServiceStatus;
use App\Models\CustomerBike;
use App\Models\Mechanic;
use App\Models\Service;
use App\Models\ServiceBooking;
use App\Models\ServiceCategory;

class WorkshopTest extends AdminOpsTestCase
{
    private function booking(array $attrs = []): ServiceBooking
    {
        $u = $this->customer();

        return ServiceBooking::factory()->create($attrs + [
            'user_id' => $u->id,
            'customer_bike_id' => CustomerBike::factory()->create(['user_id' => $u->id])->id,
            'scheduled_date' => today()->addDay()->toDateString(), 'time_slot' => '10:00',
        ]);
    }

    public function test_pages_render(): void
    {
        $this->actingAs($this->staff());
        $b = $this->booking();
        $m = Mechanic::factory()->create();
        $s = Service::factory()->create();
        $this->get(route('admin.service-bookings.index', ['status' => 'pending']))->assertOk()->assertSee($b->booking_no);
        $this->get(route('admin.service-bookings.show', $b))->assertOk();
        $this->get(route('admin.service-bookings.schedule', ['date' => today()->addDay()->toDateString()]))->assertOk()->assertSee($b->booking_no);
        $this->get(route('admin.service-bookings.schedule'))->assertOk();
        $this->get(route('admin.mechanics.index'))->assertOk()->assertSee($m->name);
        $this->get(route('admin.mechanics.create'))->assertOk();
        $this->get(route('admin.mechanics.edit', $m))->assertOk();
        $this->get(route('admin.services.index'))->assertOk()->assertSee($s->name);
        $this->get(route('admin.services.create'))->assertOk();
        $this->get(route('admin.services.edit', $s))->assertOk();
        $this->get(route('admin.services.categories'))->assertOk();
        $this->get(route('admin.garage.index'))->assertOk();
        $this->get(route('admin.garage.show', $b->customerBike))->assertOk();
        $this->get(route('admin.garage.edit', $b->customerBike))->assertOk();
    }

    public function test_confirm_assign_and_progress_flow(): void
    {
        $this->actingAs($this->staff('workshop'));
        $b = $this->booking();
        $m = Mechanic::factory()->create();

        $this->post(route('admin.service-bookings.confirm', $b))->assertSessionHasNoErrors();
        $this->assertSame(BookingStatus::Confirmed, $b->fresh()->status);
        $this->post(route('admin.service-bookings.assign', $b), ['mechanic_id' => $m->id])->assertSessionHasNoErrors();
        $this->assertSame($m->id, $b->fresh()->mechanic_id);

        // skipping a stage is rejected
        $this->post(route('admin.service-bookings.progress', $b), ['service_status' => 'completed'])->assertSessionHasErrors('service_status');
        $this->post(route('admin.service-bookings.progress', $b), ['service_status' => 'in_progress', 'progress_notes' => 'Started']);
        $this->assertSame(ServiceStatus::InProgress, $b->fresh()->service_status);
        $this->get(route('admin.service-bookings.show', $b))->assertOk()->assertSee('Started');
        $this->assertDatabaseHas('notifications', ['user_id' => $b->user_id]);
    }

    public function test_mechanic_double_booking_blocked_and_inactive_rejected(): void
    {
        $this->actingAs($this->staff());
        $m = Mechanic::factory()->create();
        $a = $this->booking(['mechanic_id' => $m->id]);
        $b = $this->booking();
        $this->post(route('admin.service-bookings.assign', $b), ['mechanic_id' => $m->id])->assertSessionHasErrors('mechanic_id');
        $this->assertNull($b->fresh()->mechanic_id);

        $other = $this->booking(['time_slot' => '14:00']);
        $this->post(route('admin.service-bookings.assign', $other), ['mechanic_id' => $m->id])->assertSessionHasNoErrors();
        $this->assertSame($m->id, $other->fresh()->mechanic_id);

        $off = Mechanic::factory()->create(['is_active' => false]);
        $this->post(route('admin.service-bookings.assign', $b), ['mechanic_id' => $off->id])->assertSessionHasErrors('mechanic_id');
    }

    public function test_reject_requires_reason(): void
    {
        $this->actingAs($this->staff());
        $b = $this->booking();
        $this->post(route('admin.service-bookings.reject', $b))->assertSessionHasErrors('note');
        $this->post(route('admin.service-bookings.reject', $b), ['note' => 'Fully booked'])->assertSessionHasNoErrors();
        $this->assertSame(BookingStatus::Rejected, $b->fresh()->status);
    }

    public function test_service_crud_with_package_includes(): void
    {
        $this->actingAs($this->staff());
        $cat = ServiceCategory::create(['name' => 'Maintenance']);
        $this->post(route('admin.services.store'), [
            'name' => 'Gold Package', 'service_category_id' => $cat->id, 'base_price' => 2500, 'duration_minutes' => 120,
            'is_package' => 1, 'is_active' => 1, 'includes' => ['Oil change', '', 'Chain lube'],
        ])->assertSessionHasNoErrors();
        $s = Service::where('name', 'Gold Package')->firstOrFail();
        $this->assertSame(['Oil change', 'Chain lube'], $s->includes);
        $this->assertTrue($s->is_package);
        $this->post(route('admin.services.store'), ['name' => '', 'base_price' => -1, 'duration_minutes' => 1])->assertSessionHasErrors(['name', 'base_price', 'duration_minutes']);
        $this->put(route('admin.services.update', $s), ['name' => 'Gold Package', 'base_price' => 3000, 'duration_minutes' => 120, 'is_package' => 0, 'is_active' => 0])->assertSessionHasNoErrors();
        $this->assertNull($s->fresh()->includes);
        $this->assertFalse($s->fresh()->is_active);
        $this->delete(route('admin.services.destroy', $s));
        $this->assertDatabaseMissing('services', ['id' => $s->id]);
    }

    public function test_service_with_bookings_is_deactivated_not_deleted(): void
    {
        $this->actingAs($this->staff());
        $b = $this->booking();
        $this->delete(route('admin.services.destroy', $b->service));
        $this->assertDatabaseHas('services', ['id' => $b->service_id, 'is_active' => 0]);
    }

    public function test_mechanic_crud(): void
    {
        $this->actingAs($this->staff('workshop'));
        $this->post(route('admin.mechanics.store'), ['name' => ''])->assertSessionHasErrors('name');
        $this->post(route('admin.mechanics.store'), ['name' => 'Rafiq', 'specialty' => 'Engine', 'is_active' => 1])->assertSessionHasNoErrors();
        $m = Mechanic::where('name', 'Rafiq')->firstOrFail();
        $this->put(route('admin.mechanics.update', $m), ['name' => 'Rafiq K', 'is_active' => 0]);
        $this->assertSame('Rafiq K', $m->fresh()->name);
        $this->delete(route('admin.mechanics.destroy', $m));
        $this->assertDatabaseMissing('mechanics', ['id' => $m->id]);
    }

    public function test_garage_edit_and_delete(): void
    {
        $this->actingAs($this->staff('workshop'));
        $bike = CustomerBike::factory()->create(['user_id' => $this->customer()->id]);
        $this->put(route('admin.garage.update', $bike), ['brand' => 'Honda', 'model' => 'CBR', 'year' => 2020])->assertSessionHasNoErrors();
        $this->assertSame('Honda', $bike->fresh()->brand);
        $this->put(route('admin.garage.update', $bike), ['brand' => '', 'model' => ''])->assertSessionHasErrors(['brand', 'model']);
        $this->delete(route('admin.garage.destroy', $bike));
        $this->assertDatabaseMissing('customer_bikes', ['id' => $bike->id]);
    }
}
