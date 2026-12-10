<?php

namespace Tests\Feature\Service;

use App\Enums\BookingStatus;
use App\Enums\ServiceStatus;
use App\Models\CustomerBike;
use App\Models\Mechanic;
use App\Models\Service;
use App\Models\ServiceBooking;
use App\Models\User;
use App\Services\ServiceBookingService;
use App\Services\ServiceEstimator;
use App\Services\SettingsService;
use App\Services\SlotService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ServiceBookingTest extends TestCase
{
    use RefreshDatabase;

    private function openDate(): string
    {
        $d = today()->addDays(3);
        while (app(SlotService::class)->isClosed($d)) {
            $d->addDay();
        }

        return $d->toDateString();
    }

    private function slot(int $i = 0): string
    {
        return app(SlotService::class)->slots()[$i];
    }

    private function payload(Service $s, ?CustomerBike $bike, string $date, ?string $slot = null): array
    {
        $slot ??= $this->slot(0);
        return ['service_id' => $s->id, 'bike_mode' => 'garage', 'customer_bike_id' => $bike?->id, 'scheduled_date' => $date, 'time_slot' => $slot, 'notes' => 'Noise from engine'];
    }

    public function test_public_pages_render(): void
    {
        $svc = Service::factory()->create();
        $pkg = Service::factory()->package()->create();
        $this->get('/service')->assertOk();
        $this->get('/service/packages')->assertOk()->assertSee($pkg->name);
        $this->get('/service/packages?category=Nope')->assertOk();
        $this->get('/service/'.$svc->slug)->assertOk()->assertSee($svc->name);
        $this->get('/service/missing-slug')->assertNotFound();
    }

    public function test_booking_page_requires_auth_and_renders(): void
    {
        $svc = Service::factory()->create();
        $this->get('/service/book')->assertRedirect('/login');
        $u = User::factory()->customer()->create();
        CustomerBike::factory()->for($u)->create();
        $this->actingAs($u)->get('/service/book?service='.$svc->slug)->assertOk()->assertSee($svc->name);
    }

    public function test_create_booking_notifies_and_records_history(): void
    {
        $admin = User::factory()->admin()->create();
        $u = User::factory()->customer()->create();
        $bike = CustomerBike::factory()->for($u)->create();
        $svc = Service::factory()->create(['base_price' => 2000]);

        $res = $this->actingAs($u)->post('/service/book', $this->payload($svc, $bike, $this->openDate()));
        $b = ServiceBooking::firstOrFail();
        $res->assertRedirect(route('customer.services.show', $b));
        $this->assertSame(BookingStatus::Pending, $b->status);
        $this->assertSame(ServiceStatus::Received, $b->service_status);
        $this->assertEquals(2000, $b->estimated_cost);
        $this->assertSame(1, $b->histories()->count());
        $this->assertDatabaseHas('notifications', ['user_id' => $u->id, 'type' => 'service']);
        $this->assertDatabaseHas('notifications', ['user_id' => $admin->id, 'type' => 'service']);
    }

    public function test_inline_new_bike_and_parts_estimate(): void
    {
        $u = User::factory()->customer()->create();
        $svc = Service::factory()->create(['base_price' => 1000]);
        $this->actingAs($u)->post('/service/book', [
            'service_id' => $svc->id, 'bike_mode' => 'new', 'new_bike' => ['brand' => 'Yamaha', 'model' => 'R15', 'engine_cc' => 155],
            'scheduled_date' => $this->openDate(), 'time_slot' => $this->slot(1), 'include_parts' => 1,
        ])->assertSessionHasNoErrors();
        $b = ServiceBooking::firstOrFail();
        $this->assertNotNull($b->customer_bike_id);
        $this->assertSame(155, (int) $b->customerBike->engine_cc);
        $this->assertEquals(1000 + 1200, $b->estimated_cost);
        $this->assertSame(1, $u->customerBikes()->count());
    }

    public function test_validation_errors(): void
    {
        $u = User::factory()->customer()->create();
        $svc = Service::factory()->create();
        $this->actingAs($u)->post('/service/book', [])->assertSessionHasErrors(['service_id', 'scheduled_date', 'time_slot']);
        $this->actingAs($u)->post('/service/book', ['service_id' => $svc->id, 'bike_mode' => 'new', 'scheduled_date' => today()->subDay()->toDateString(), 'time_slot' => '03:33'])
            ->assertSessionHasErrors(['new_bike.brand', 'new_bike.model', 'scheduled_date', 'time_slot']);
        $this->assertSame(0, ServiceBooking::count());
    }

    public function test_cannot_book_with_someone_elses_bike(): void
    {
        $u = User::factory()->customer()->create();
        $other = CustomerBike::factory()->create();
        $svc = Service::factory()->create();
        $this->actingAs($u)->post('/service/book', $this->payload($svc, $other, $this->openDate()))->assertSessionHasErrors('customer_bike_id');
        $this->assertSame(0, ServiceBooking::count());
    }

    public function test_slot_capacity_enforced_and_listed(): void
    {
        app(SettingsService::class)->set('service_slot_capacity', 2);
        $svc = Service::factory()->create();
        $date = $this->openDate();
        ServiceBooking::factory()->count(2)->create(['service_id' => $svc->id, 'scheduled_date' => $date, 'time_slot' => $this->slot(0)]);
        ServiceBooking::factory()->create(['service_id' => $svc->id, 'scheduled_date' => $date, 'time_slot' => $this->slot(0), 'status' => BookingStatus::Cancelled]);

        $u = User::factory()->customer()->create();
        $bike = CustomerBike::factory()->for($u)->create();
        $this->actingAs($u)->post('/service/book', $this->payload($svc, $bike, $date, $this->slot(0)))->assertSessionHasErrors('time_slot');
        $this->actingAs($u)->post('/service/book', $this->payload($svc, $bike, $date, $this->slot(1)))->assertSessionHasNoErrors();

        $json = $this->getJson('/service/slots?date='.$date)->assertOk()->json();
        $this->assertFalse($json['closed']);
        $ten = collect($json['slots'])->firstWhere('time', $this->slot(0));
        $this->assertFalse($ten['available']);
        $this->assertSame(0, $ten['remaining']);
        $this->assertTrue(collect($json['slots'])->firstWhere('time', $this->slot(2))['available']);
    }

    public function test_closed_days_are_rejected(): void
    {
        app(SettingsService::class)->set('service_closed_days', 'friday,saturday');
        $d = today()->addDay();
        while ($d->dayOfWeek !== 5) {
            $d->addDay();
        }
        $svc = Service::factory()->create();
        $u = User::factory()->customer()->create();
        $bike = CustomerBike::factory()->for($u)->create();

        $this->getJson('/service/slots?date='.$d->toDateString())->assertOk()->assertJson(['closed' => true, 'slots' => []]);
        $this->actingAs($u)->post('/service/book', $this->payload($svc, $bike, $d->toDateString()))->assertSessionHasErrors('scheduled_date');
        $this->assertSame(0, ServiceBooking::count());
    }

    public function test_date_window_limit(): void
    {
        $svc = Service::factory()->create();
        $u = User::factory()->customer()->create();
        $bike = CustomerBike::factory()->for($u)->create();
        $this->actingAs($u)->post('/service/book', $this->payload($svc, $bike, today()->addDays(45)->toDateString()))->assertSessionHasErrors('scheduled_date');
    }

    public function test_custom_slots_setting(): void
    {
        app(SettingsService::class)->set('service_time_slots', '08:00, 09:30');
        $this->assertSame(['08:00', '09:30'], app(SlotService::class)->slots());
    }

    public function test_estimator_bands(): void
    {
        $e = app(ServiceEstimator::class);
        $s = new Service(['base_price' => 1000]);
        $this->assertSame(['base' => 1000.0, 'parts' => 0.0, 'total' => 1000.0], $e->estimate($s, 150, false));
        $this->assertEquals(1500, $e->estimate($s, 125, true)['total']);
        $this->assertEquals(5500, $e->estimate($s, 1000, true)['total']);
    }

    public function test_confirm_reject_and_status_transitions_with_history(): void
    {
        $svc = app(ServiceBookingService::class);
        $b = ServiceBooking::factory()->create();

        // cannot progress before confirm
        try {
            $svc->updateProgress($b, ServiceStatus::InProgress);
            $this->fail('expected validation exception');
        } catch (ValidationException) {
        }

        $b = $svc->confirm($b);
        $this->assertSame(BookingStatus::Confirmed, $b->status);

        try {
            $svc->updateProgress($b, ServiceStatus::Completed); // skipping steps
            $this->fail('expected validation exception');
        } catch (ValidationException) {
        }

        $b = $svc->updateProgress($b, ServiceStatus::InProgress, 'Started');
        $b = $svc->updateProgress($b, ServiceStatus::QualityCheck);
        $b = $svc->updateProgress($b, ServiceStatus::Completed, 'Done', 2500);
        $this->assertSame(BookingStatus::Completed, $b->status);
        $this->assertEquals(2500, $b->final_cost);
        $b = $svc->updateProgress($b, ServiceStatus::Delivered);
        $this->assertSame(ServiceStatus::Delivered, $b->service_status);

        try {
            $svc->updateProgress($b, ServiceStatus::InProgress); // backwards
            $this->fail('expected validation exception');
        } catch (ValidationException) {
        }

        // histories (factory row has none): confirmed, in_progress, quality_check, completed, delivered
        $this->assertSame(5, $b->histories()->count());
        $this->assertGreaterThanOrEqual(5, \App\Models\Notification::where('user_id', $b->user_id)->count());

        $r = ServiceBooking::factory()->create();
        $r = $svc->reject($r, 'No capacity');
        $this->assertSame(BookingStatus::Rejected, $r->status);
        $this->assertSame(ServiceStatus::Cancelled, $r->service_status);
        $this->expectException(ValidationException::class);
        $svc->confirm($r);
    }

    public function test_cancel_rules(): void
    {
        $svc = app(ServiceBookingService::class);
        $b = ServiceBooking::factory()->create();
        $b = $svc->cancel($b, 'changed my mind');
        $this->assertSame(BookingStatus::Cancelled, $b->status);
        $this->expectException(ValidationException::class);
        $svc->cancel($b);
    }

    public function test_mechanic_double_booking_prevented(): void
    {
        $svc = app(ServiceBookingService::class);
        $date = $this->openDate();
        $m = Mechanic::factory()->create();
        $a = ServiceBooking::factory()->create(['scheduled_date' => $date, 'time_slot' => $this->slot(0)]);
        $b = ServiceBooking::factory()->create(['scheduled_date' => $date, 'time_slot' => $this->slot(0)]);
        $c = ServiceBooking::factory()->create(['scheduled_date' => $date, 'time_slot' => $this->slot(1)]);

        $svc->assignMechanic($a, $m);
        $this->assertSame($m->id, $a->fresh()->mechanic_id);
        $svc->assignMechanic($c, $m); // different slot OK
        $this->assertSame($m->id, $c->fresh()->mechanic_id);

        try {
            $svc->assignMechanic($b, $m);
            $this->fail('expected double-booking error');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('mechanic_id', $e->errors());
        }
        $this->assertNull($b->fresh()->mechanic_id);

        $inactive = Mechanic::factory()->create(['is_active' => false]);
        $this->expectException(ValidationException::class);
        $svc->assignMechanic($b, $inactive);
    }

    public function test_confirm_with_mechanic(): void
    {
        $m = Mechanic::factory()->create();
        $b = ServiceBooking::factory()->create();
        $b = app(ServiceBookingService::class)->confirm($b, $m->id);
        $this->assertSame($m->id, $b->mechanic_id);
        $this->assertSame(BookingStatus::Confirmed, $b->status);
    }
}
