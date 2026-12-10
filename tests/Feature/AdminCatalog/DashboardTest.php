<?php

namespace Tests\Feature\AdminCatalog;

use App\Enums\PaymentStatus;
use App\Models\Bike;
use App\Models\BikeBooking;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Services\DashboardService;

class DashboardTest extends AdminCatalogTestCase
{
    public function test_dashboard_renders_empty(): void
    {
        $this->actingAs($this->admin())->get('/admin')->assertOk()->assertSee('Monthly sales')->assertSee('No orders yet');
    }

    public function test_dashboard_with_data(): void
    {
        $admin = $this->admin();
        $product = Product::factory()->create(['stock' => 1, 'low_stock_threshold' => 5, 'name' => 'Alert Part']);
        Bike::factory()->create(['stock' => 0, 'name' => 'Sold Out Bike']);
        $order = Order::factory()->create(['payment_status' => PaymentStatus::Paid, 'total' => 5000]);
        OrderItem::create(['order_id' => $order->id, 'product_id' => $product->id, 'name' => $product->name, 'sku' => $product->sku, 'price' => 1000, 'qty' => 5, 'total' => 5000]);
        BikeBooking::factory()->create();
        Review::factory()->create();

        DashboardService::flush();
        $data = app(DashboardService::class)->data();
        $this->assertSame(5000.0, $data['stats']['order_revenue']);
        $this->assertSame(12, count($data['monthly']));
        $this->assertSame(5000.0, end($data['monthly'])['revenue']);
        $this->assertSame(1, $data['stats']['pending_orders'] >= 1 ? 1 : 0);

        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Alert Part')->assertSee('Sold Out Bike')->assertSee($order->order_no)->assertSee('Low-stock alerts');
    }
}
