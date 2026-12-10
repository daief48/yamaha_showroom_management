<?php

namespace Tests\Feature\Customer;

use App\Enums\BookingStatus;
use App\Enums\ServiceStatus;
use App\Models\Address;
use App\Models\BikeBooking;
use App\Models\CustomerBike;
use App\Models\Notification;
use App\Models\Review;
use App\Models\ServiceBooking;
use App\Models\TestRideBooking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomerAreaTest extends TestCase
{
    use RefreshDatabase;

    private function customer(): User
    {
        return User::factory()->customer()->create();
    }

    public function test_guests_are_redirected(): void
    {
        foreach (['/dashboard', '/profile', '/addresses', '/garage', '/my/orders', '/my/services', '/my/notifications'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_all_pages_render(): void
    {
        $u = $this->customer();
        $bike = CustomerBike::factory()->for($u)->create();
        $addr = Address::factory()->for($u)->create();
        $sb = ServiceBooking::factory()->for($u)->create(['customer_bike_id' => $bike->id]);
        app(\App\Services\ServiceBookingService::class)->confirm($sb);
        $done = ServiceBooking::factory()->for($u)->create(['status' => BookingStatus::Completed, 'service_status' => ServiceStatus::Delivered, 'final_cost' => 1500]);
        BikeBooking::factory()->for($u)->create();
        TestRideBooking::factory()->for($u)->create();
        $review = Review::factory()->for($u)->create();
        Notification::create(['user_id' => $u->id, 'type' => 'x', 'title' => 'Hello', 'url' => '/dashboard']);

        foreach ([
            '/dashboard', '/profile', '/addresses', '/addresses/create', "/addresses/{$addr->id}/edit", '/garage', '/garage/create', "/garage/{$bike->id}", "/garage/{$bike->id}/edit",
            '/my/orders', '/my/bike-bookings', '/my/test-rides', '/my/services', "/my/services/{$sb->booking_no}", "/my/services/{$done->booking_no}", '/my/service-history',
            '/my/reviews', "/my/reviews/{$review->id}/edit", '/my/notifications',
        ] as $url) {
            $this->actingAs($u)->get($url)->assertOk();
        }
    }

    public function test_dashboard_redirects_admins(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/dashboard')->assertRedirect(route('admin.dashboard'));
    }

    public function test_profile_update_and_password(): void
    {
        Storage::fake('public');
        $u = $this->customer();
        $this->actingAs($u)->put('/profile', ['name' => 'New Name', 'email' => 'new@example.com', 'phone' => '01712345678', 'avatar' => UploadedFile::fake()->image('a.jpg', 100, 100)])->assertSessionHasNoErrors();
        $u->refresh();
        $this->assertSame('New Name', $u->name);
        $this->assertSame('new@example.com', $u->email);
        $this->assertNotNull($u->avatar);
        Storage::disk('public')->assertExists($u->avatar);

        $this->put('/profile', ['name' => '', 'email' => 'bad'])->assertSessionHasErrors(['name', 'email']);
        $other = $this->customer();
        $this->put('/profile', ['name' => 'X', 'email' => $other->email])->assertSessionHasErrors('email');

        $this->put('/profile/password', ['current_password' => 'wrong', 'password' => 'newpassword1', 'password_confirmation' => 'newpassword1'])->assertSessionHasErrors('current_password');
        $this->put('/profile/password', ['current_password' => 'password', 'password' => 'newpassword1', 'password_confirmation' => 'newpassword1'])->assertSessionHasNoErrors();
        $this->assertTrue(\Hash::check('newpassword1', $u->fresh()->password));
    }

    public function test_address_crud_default_and_ownership(): void
    {
        $a = $this->customer();
        $b = $this->customer();
        $data = ['label' => 'Home', 'name' => 'Rahim', 'phone' => '01712345678', 'address_line' => 'House 1, Road 2', 'city' => 'Dhaka', 'district' => 'Dhaka', 'postcode' => '1212'];
        $this->actingAs($a)->post('/addresses', $data)->assertRedirect('/addresses');
        $first = Address::first();
        $this->assertTrue($first->is_default); // first becomes default

        $this->post('/addresses', ['label' => 'Office', 'is_default' => 1] + $data);
        $this->assertSame(1, Address::where('user_id', $a->id)->where('is_default', true)->count());
        $this->assertFalse($first->fresh()->is_default);

        $this->post('/addresses', [])->assertSessionHasErrors(['label', 'name', 'phone', 'address_line', 'city', 'district']);

        $this->patch("/addresses/{$first->id}/default")->assertSessionHasNoErrors();
        $this->assertTrue($first->fresh()->is_default);
        $this->put("/addresses/{$first->id}", ['label' => 'Flat'] + $data)->assertRedirect('/addresses');
        $this->assertSame('Flat', $first->fresh()->label);

        $this->actingAs($b)->get("/addresses/{$first->id}/edit")->assertForbidden();
        $this->put("/addresses/{$first->id}", $data)->assertForbidden();
        $this->patch("/addresses/{$first->id}/default")->assertForbidden();
        $this->delete("/addresses/{$first->id}")->assertForbidden();

        $this->actingAs($a)->delete("/addresses/{$first->id}")->assertSessionHasNoErrors();
        $this->assertSame(1, Address::where('user_id', $a->id)->count());
        $this->assertSame(1, Address::where('user_id', $a->id)->where('is_default', true)->count());
    }

    public function test_garage_crud_and_ownership(): void
    {
        Storage::fake('public');
        $a = $this->customer();
        $b = $this->customer();
        $this->actingAs($a)->post('/garage', ['brand' => 'Yamaha', 'model' => 'R15', 'year' => 2022, 'reg_no' => 'DHK-1', 'engine_cc' => 155, 'odometer' => 1200, 'image' => UploadedFile::fake()->image('b.jpg')])
            ->assertSessionHasNoErrors();
        $bike = CustomerBike::firstOrFail();
        $this->assertSame($a->id, $bike->user_id);
        $this->assertSame(155, (int) $bike->engine_cc);
        $this->assertNotNull($bike->image);

        $this->post('/garage', ['brand' => '', 'model' => ''])->assertSessionHasErrors(['brand', 'model']);
        $this->put("/garage/{$bike->id}", ['brand' => 'Honda', 'model' => 'CBR'])->assertRedirect("/garage/{$bike->id}");
        $this->assertSame('Honda', $bike->fresh()->brand);

        $this->actingAs($b)->get("/garage/{$bike->id}")->assertForbidden();
        $this->get("/garage/{$bike->id}/edit")->assertForbidden();
        $this->put("/garage/{$bike->id}", ['brand' => 'X', 'model' => 'Y'])->assertForbidden();
        $this->delete("/garage/{$bike->id}")->assertForbidden();
        $this->assertSame('Honda', $bike->fresh()->brand);

        $this->actingAs($a)->delete("/garage/{$bike->id}")->assertRedirect('/garage');
        $this->assertSame(0, CustomerBike::count());
    }

    public function test_service_booking_ownership_and_cancel(): void
    {
        $a = $this->customer();
        $b = $this->customer();
        $sb = ServiceBooking::factory()->for($a)->create();

        $this->actingAs($b)->get("/my/services/{$sb->booking_no}")->assertForbidden();
        $this->patch("/my/services/{$sb->booking_no}/cancel")->assertForbidden();

        $this->actingAs($a)->get("/my/services/{$sb->booking_no}")->assertOk()->assertSee($sb->booking_no);
        $this->patch("/my/services/{$sb->booking_no}/cancel")->assertRedirect();
        $this->assertSame(BookingStatus::Cancelled, $sb->fresh()->status);
        // cannot cancel again / non-pending
        $this->patch("/my/services/{$sb->booking_no}/cancel")->assertRedirect()->assertSessionHas("error");
    }

    public function test_staff_with_permission_can_view_any_booking_policy(): void
    {
        $sb = ServiceBooking::factory()->create();
        $admin = User::factory()->admin()->create();
        $this->assertTrue($admin->can('view', $sb));
    }

    public function test_bike_booking_cancel_ownership(): void
    {
        $a = $this->customer();
        $b = $this->customer();
        $bb = BikeBooking::factory()->for($a)->create(['status' => BookingStatus::Pending]);
        $this->actingAs($b)->patch("/my/bike-bookings/{$bb->booking_no}/cancel")->assertForbidden();
        $this->actingAs($a)->patch("/my/bike-bookings/{$bb->booking_no}/cancel")->assertSessionHasNoErrors();
        $this->assertSame(BookingStatus::Cancelled, $bb->fresh()->status);
    }

    public function test_review_edit_delete_ownership(): void
    {
        $a = $this->customer();
        $b = $this->customer();
        $r = Review::factory()->for($a)->create();
        $this->actingAs($b)->get("/my/reviews/{$r->id}/edit")->assertForbidden();
        $this->put("/my/reviews/{$r->id}", ['rating' => 1, 'body' => 'hacked review'])->assertForbidden();
        $this->delete("/my/reviews/{$r->id}")->assertForbidden();

        $this->actingAs($a)->put("/my/reviews/{$r->id}", ['rating' => 4, 'title' => 'Good', 'body' => 'Updated review body'])->assertRedirect('/my/reviews');
        $this->assertSame(4, $r->fresh()->rating);
        $this->put("/my/reviews/{$r->id}", ['rating' => 9, 'body' => ''])->assertSessionHasErrors(['rating', 'body']);
        $this->delete("/my/reviews/{$r->id}")->assertRedirect('/my/reviews');
        $this->assertSame(0, Review::count());
    }

    public function test_notifications_read_flow(): void
    {
        $a = $this->customer();
        $b = $this->customer();
        $n1 = Notification::create(['user_id' => $a->id, 'type' => 'x', 'title' => 'One', 'url' => '/my/orders']);
        $n2 = Notification::create(['user_id' => $a->id, 'type' => 'x', 'title' => 'Two']);
        $other = Notification::create(['user_id' => $b->id, 'type' => 'x', 'title' => 'Other']);

        $this->actingAs($b)->post("/my/notifications/{$n1->id}/read")->assertForbidden();
        $this->actingAs($a)->post("/my/notifications/{$n1->id}/read", ['go' => 1])->assertRedirect('/my/orders');
        $this->assertNotNull($n1->fresh()->read_at);
        $this->post('/my/notifications/read-all')->assertSessionHasNoErrors();
        $this->assertNotNull($n2->fresh()->read_at);
        $this->assertNull($other->fresh()->read_at);
    }

    public function test_cannot_see_other_users_lists(): void
    {
        $a = $this->customer();
        $b = $this->customer();
        ServiceBooking::factory()->for($b)->create();
        $this->actingAs($a)->get('/my/services')->assertOk()->assertDontSee(ServiceBooking::first()->booking_no);
    }
}
