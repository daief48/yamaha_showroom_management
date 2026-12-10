<?php

namespace Tests\Feature;

use App\Models\Bike;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\Wishlist;
use App\Services\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_bike_pricing_scopes_and_slug(): void
    {
        $bike = Bike::factory()->create(['name' => 'Test Bike', 'price' => 200000, 'discount_price' => 150000, 'stock' => 3]);

        $this->assertEquals('test-bike', $bike->slug);
        $this->assertEquals(150000.0, $bike->final_price);
        $this->assertEquals(25, $bike->discount_percent);
        $this->assertTrue($bike->in_stock);
        $this->assertTrue(Bike::inStock()->active()->whereKey($bike->id)->exists());
        $this->assertTrue(Bike::query()->new()->whereKey($bike->id)->exists());
        $this->assertFalse(Bike::query()->used()->whereKey($bike->id)->exists());
        $this->assertEquals('slug', $bike->getRouteKeyName());

        $second = Bike::factory()->create(['name' => 'Test Bike']);
        $this->assertEquals('test-bike-2', $second->slug);
    }

    public function test_product_low_stock_and_polymorphs(): void
    {
        $product = Product::factory()->lowStock()->create();
        $this->assertTrue($product->is_low_stock);
        $this->assertTrue(Product::lowStock()->whereKey($product->id)->exists());

        $review = Review::factory()->create(['reviewable_type' => 'product', 'reviewable_id' => $product->id, 'rating' => 4]);
        $this->assertTrue($review->reviewable->is($product));
        $this->assertEquals(4.0, $product->average_rating);

        $user = $review->user;
        Wishlist::create(['user_id' => $user->id, 'wishable_type' => 'product', 'wishable_id' => $product->id]);
        $this->assertEquals(1, $product->wishlists()->count());
        $this->assertSame('product', $product->wishlists()->first()->wishable_type);
    }

    public function test_order_number_and_audit_logger(): void
    {
        $this->assertMatchesRegularExpression('/^APX-\d{8}-[A-Z0-9]{6}$/', Order::generateOrderNo());
        $order = Order::factory()->create();
        $this->assertEquals('pending', $order->status->value);
        $this->assertEquals('Pending', $order->status->label());

        $log = AuditLogger::log('updated', $order, ['status' => ['old' => 'a', 'new' => 'b']]);
        $this->assertNotNull($log);
        $this->assertTrue($log->subject->is($order));
    }
}
