<?php

namespace Tests\Feature\BikeSales;

use App\Enums\BookingStatus;
use App\Models\Bike;
use App\Models\BikeBooking;
use App\Models\BikeSpecification;
use App\Models\Brand;
use App\Models\Notification;
use App\Models\TestRideBooking;
use App\Models\User;
use App\Models\Wishlist;
use App\Services\EmiCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BikeSalesTest extends TestCase
{
    use RefreshDatabase;

    public function test_emi_math(): void
    {
        $c = new EmiCalculator;
        $r = $c->calculate(100000, 20000, 12, 12);
        $this->assertEquals(80000, $r['financed']);
        $this->assertEqualsWithDelta(7107.90, $r['emi'], 0.05);
        $z = $c->calculate(120000, 0, 0, 12);
        $this->assertEquals(10000, $z['emi']);
        $this->assertEquals(0, $z['total_interest']);
        $this->expectException(\InvalidArgumentException::class);
        $c->calculate(1000, 2000, 10, 12);
    }

    public function test_emi_endpoint(): void
    {
        $bike = Bike::factory()->create(['price' => 200000, 'discount_price' => null]);
        $this->postJson("/bikes/{$bike->slug}/emi", ['down_payment' => 50000, 'rate' => 10, 'tenure' => 24])
            ->assertOk()->assertJsonPath('financed', 150000)->assertJsonStructure(['emi', 'emi_formatted']);
        $this->postJson("/bikes/{$bike->slug}/emi", ['down_payment' => 500000, 'rate' => 10, 'tenure' => 24])->assertStatus(422);
        $this->postJson("/bikes/{$bike->slug}/emi", ['down_payment' => 1, 'rate' => 10, 'tenure' => 1])->assertStatus(422);
    }

    public function test_listing_filters_and_pages_render(): void
    {
        $honda = Brand::factory()->create(['name' => 'Honda']);
        $a = Bike::factory()->create(['brand_id' => $honda->id, 'name' => 'Alpha One', 'engine_cc' => 150, 'price' => 200000, 'discount_price' => null, 'stock' => 3, 'colors' => ['Red']]);
        $b = Bike::factory()->create(['name' => 'Bravo Two', 'engine_cc' => 650, 'price' => 900000, 'discount_price' => null, 'stock' => 0, 'colors' => ['Blue']]);
        $c = Bike::factory()->used()->create(['name' => 'Charlie Three', 'engine_cc' => 250, 'price' => 300000, 'discount_price' => null]);
        Bike::factory()->create(['name' => 'Hidden', 'is_active' => false]);

        $this->get('/bikes')->assertOk()->assertSee('Alpha One')->assertSee('Bravo Two')->assertDontSee('Hidden');
        $this->get('/bikes?brand=honda')->assertSee('Alpha One')->assertDontSee('Bravo Two');
        $this->get('/bikes?min_cc=200&max_cc=700')->assertDontSee('Alpha One')->assertSee('Bravo Two')->assertSee('Charlie Three');
        $this->get('/bikes?min_price=250000&max_price=500000')->assertSee('Charlie Three')->assertDontSee('Alpha One');
        $this->get('/bikes?condition=used')->assertSee('Charlie Three')->assertDontSee('Alpha One');
        $this->get('/bikes?availability=in_stock')->assertSee('Alpha One')->assertDontSee('Bravo Two');
        $this->get('/bikes?color=Blue')->assertSee('Bravo Two')->assertDontSee('Alpha One');
        $this->get('/bikes?search=alpha')->assertSee('Alpha One')->assertDontSee('Bravo Two');
        $this->get('/bikes?sort=price_desc')->assertOk()->assertSeeInOrder(['Bravo Two', 'Charlie Three', 'Alpha One']);
        $this->get('/bikes?search=zzzz')->assertOk()->assertSee('No bikes match');
        $this->get('/bikes?search=alpha&partial=1')->assertOk()->assertSee('Alpha One')->assertDontSee('<html', false);
        $this->get('/bikes?sort=bogus')->assertSessionHasErrors('sort');

        BikeSpecification::create(['bike_id' => $a->id, 'group' => 'Engine', 'key' => 'Cylinders', 'value' => '2', 'sort' => 1]);
        $this->get("/bikes/{$a->slug}")->assertOk()->assertSee('Alpha One')->assertSee('Cylinders')->assertSee('EMI calculator');
        $this->assertSame(1, $a->fresh()->views - $a->views);
        $this->get("/bikes/{$a->slug}")->assertOk();
        $this->assertSame(1, $a->fresh()->views - $a->views, 'views counted once per session');
        $this->get('/bikes/nope')->assertNotFound();
    }

    public function test_whatsapp_button_follows_setting(): void
    {
        $bike = Bike::factory()->create();
        $this->get("/bikes/{$bike->slug}")->assertDontSee('wa.me');
        \App\Models\Setting::create(['key' => 'whatsapp_number', 'value' => '+8801700000000', 'group' => 'general']);
        app(\App\Services\SettingsService::class)->flush();
        $this->get("/bikes/{$bike->slug}")->assertSee('wa.me/8801700000000');
    }

    public function test_compare_limit_and_table(): void
    {
        $bikes = Bike::factory()->count(5)->create(['price' => 100000, 'discount_price' => null]);
        foreach ($bikes->take(4) as $b) {
            $this->postJson("/compare/{$b->slug}")->assertOk();
        }
        $this->postJson("/compare/{$bikes[4]->slug}")->assertStatus(422)->assertJsonPath('count', 4);
        $this->postJson("/compare/{$bikes[0]->slug}")->assertOk()->assertJsonPath('count', 4);
        $this->getJson('/compare/state')->assertJsonPath('count', 4);
        $this->get('/compare')->assertOk()->assertSee($bikes[0]->name);
        $this->deleteJson("/compare/{$bikes[0]->slug}")->assertJsonPath('count', 3);
        $this->deleteJson('/compare')->assertJsonPath('count', 0);
        $this->get('/compare')->assertOk()->assertSee('Nothing to compare');
    }

    public function test_compare_highlights_best(): void
    {
        $lo = Bike::factory()->create(['price' => 100000, 'discount_price' => null, 'engine_cc' => 150]);
        $hi = Bike::factory()->create(['price' => 300000, 'discount_price' => null, 'engine_cc' => 600]);
        $this->postJson("/compare/{$lo->slug}");
        $this->postJson("/compare/{$hi->slug}");
        $rows = collect(app(\App\Services\CompareService::class)->table(app(\App\Services\CompareService::class)->bikes()));
        $this->assertSame([$lo->id], $rows->firstWhere('label', 'Price')['best']);
        $this->assertSame([$hi->id], $rows->firstWhere('label', 'Engine (cc)')['best']);
    }

    public function test_wishlist_toggle(): void
    {
        $bike = Bike::factory()->create();
        $this->postJson('/wishlist/toggle', ['type' => 'bike', 'id' => $bike->id])->assertStatus(401)->assertJsonStructure(['message']);
        $this->get('/wishlist')->assertRedirect('/login');

        $u = User::factory()->create();
        $this->actingAs($u);
        $this->postJson('/wishlist/toggle', ['type' => 'bike', 'id' => $bike->id])->assertOk()->assertJson(['wishlisted' => true, 'count' => 1]);
        $this->assertDatabaseHas('wishlists', ['user_id' => $u->id, 'wishable_type' => 'bike', 'wishable_id' => $bike->id]);
        $this->get('/wishlist')->assertOk()->assertSee($bike->name);
        $this->postJson('/wishlist/toggle', ['type' => 'bike', 'id' => $bike->id])->assertJson(['wishlisted' => false, 'count' => 0]);
        $this->postJson('/wishlist/toggle', ['type' => 'car', 'id' => 1])->assertStatus(422);
        $this->postJson('/wishlist/toggle', ['type' => 'bike', 'id' => 99999])->assertNotFound();
        $this->assertSame(0, Wishlist::count());

        $p = \App\Models\Product::factory()->create();
        $this->postJson('/wishlist/toggle', ['type' => 'product', 'id' => $p->id])->assertJson(['wishlisted' => true]);
        $this->get('/wishlist')->assertOk()->assertSee($p->name);
    }

    public function test_booking_creation(): void
    {
        $bike = Bike::factory()->create(['stock' => 2, 'colors' => ['Red', 'Blue']]);
        $this->post("/bikes/{$bike->slug}/book", ['color' => 'Red'])->assertRedirect('/login');

        $u = User::factory()->create();
        $this->actingAs($u)->get("/bikes/{$bike->slug}")->assertOk()->assertSee('Book this bike');
        $this->post("/bikes/{$bike->slug}/book", ['color' => 'Green'])->assertSessionHasErrors('color');
        $this->post("/bikes/{$bike->slug}/book", ['color' => 'Red', 'notes' => 'Hi'])->assertRedirect("/bikes/{$bike->slug}");
        $bk = BikeBooking::first();
        $this->assertSame('Red', $bk->color);
        $this->assertSame(BookingStatus::Pending, $bk->status);
        $this->assertStringStartsWith('BKG-', $bk->booking_no);
        $this->assertTrue(Notification::where('user_id', $u->id)->where('type', 'booking')->exists());
        $this->post("/bikes/{$bike->slug}/book", ['color' => 'Blue'])->assertSessionHas('error');
        $this->assertSame(1, BikeBooking::count());

        $sold = Bike::factory()->outOfStock()->create(['colors' => ['Red']]);
        $this->post("/bikes/{$sold->slug}/book", ['color' => 'Red'])->assertSessionHas('error');
    }

    public function test_reviews(): void
    {
        $bike = Bike::factory()->create();
        $u = User::factory()->create();
        $this->actingAs($u)->post("/bikes/{$bike->slug}/reviews", ['rating' => 9, 'body' => 'short'])->assertSessionHasErrors(['rating', 'body']);
        $this->post("/bikes/{$bike->slug}/reviews", ['rating' => 5, 'body' => 'Absolutely brilliant machine.'])->assertSessionHas('success');
        $this->assertFalse((bool) $bike->reviews()->first()->is_approved);
        $this->post("/bikes/{$bike->slug}/reviews", ['rating' => 4, 'body' => 'Second attempt review text.'])->assertSessionHas('error');
        $this->assertSame(1, $bike->reviews()->count());
        $this->get("/bikes/{$bike->slug}")->assertOk()->assertDontSee('Absolutely brilliant');
    }

    public function test_test_ride_flow(): void
    {
        $bike = Bike::factory()->create();
        $this->get('/test-ride')->assertOk()->assertSee('Log in to book');
        $this->post('/test-ride', [])->assertRedirect('/login');

        $u = User::factory()->create();
        $this->actingAs($u)->get("/test-ride?bike={$bike->slug}")->assertOk()->assertSee($bike->name);
        $good = ['bike_id' => $bike->id, 'name' => 'Rider', 'phone' => '01712345678', 'preferred_date' => now()->addDays(3)->toDateString(), 'time_slot' => '10:00 AM - 12:00 PM'];

        $this->post('/test-ride', ['preferred_date' => now()->toDateString()] + $good)->assertSessionHasErrors('preferred_date');
        $this->post('/test-ride', ['time_slot' => 'midnight'] + $good)->assertSessionHasErrors('time_slot');
        $this->post('/test-ride', ['phone' => 'abc'] + $good)->assertSessionHasErrors('phone');
        $this->post('/test-ride', ['bike_id' => 9999] + $good)->assertSessionHasErrors('bike_id');

        $this->post('/test-ride', $good)->assertRedirect('/test-ride');
        $t = TestRideBooking::first();
        $this->assertSame(BookingStatus::Pending, $t->status);
        $this->assertTrue(Notification::where('user_id', $u->id)->where('type', 'test_ride')->exists());
        $this->post('/test-ride', $good)->assertSessionHasErrors('time_slot'); // duplicate slot
        $this->assertSame(1, TestRideBooking::count());
        $this->get('/test-ride')->assertOk()->assertSee('Your upcoming test rides');

        $other = User::factory()->create();
        $this->actingAs($other)->delete("/test-ride/{$t->id}")->assertForbidden();
        $this->actingAs($u)->delete("/test-ride/{$t->id}")->assertSessionHas('success');
        $this->assertSame(BookingStatus::Cancelled, $t->fresh()->status);
        $this->post('/test-ride', $good)->assertRedirect('/test-ride'); // slot freed
    }
}
