<?php

namespace Tests\Feature\Shop;

use App\Enums\InventoryType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\ShopException;
use App\Models\InventoryTransaction;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;

class OrderTest extends ShopTestCase
{
    private function placed(User $u, int $qty = 2, int $stock = 10): array
    {
        $p = $this->product(['price' => 1000, 'stock' => $stock]);
        $this->fillCart($u, [[$p, $qty]]);
        $this->actingAs($u)->post('/checkout', $this->addressPayload())->assertRedirect();

        return [Order::latest('id')->first(), $p];
    }

    public function test_customer_cancel_restocks(): void
    {
        $u = User::factory()->create();
        [$order, $p] = $this->placed($u);
        $this->assertSame(8, $p->fresh()->stock);
        $this->actingAs($u)->post(route('orders.cancel', $order), ['reason' => 'changed mind'])->assertSessionHas('success');
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(10, $p->fresh()->stock);
        $this->assertNotNull($order->fresh()->cancelled_at);
        $this->assertTrue(InventoryTransaction::where('reference', $order->order_no)->where('type', InventoryType::Return->value)->exists());
        // second cancel can't double-restock
        $this->actingAs($u)->post(route('orders.cancel', $order))->assertSessionHas('error');
        $this->assertSame(10, $p->fresh()->stock);
    }

    public function test_shipped_order_cannot_be_cancelled_and_others_cannot_touch(): void
    {
        $u = User::factory()->create();
        [$order] = $this->placed($u);
        $other = User::factory()->create();
        $this->actingAs($other)->post(route('orders.cancel', $order))->assertForbidden();
        $this->actingAs($other)->get(route('orders.show', $order))->assertForbidden();
        $this->actingAs($other)->get(route('orders.invoice', $order))->assertForbidden();
        app(OrderService::class)->updateStatus($order, OrderStatus::Shipped);
        $this->actingAs($u)->post(route('orders.cancel', $order))->assertSessionHas('error');
        $this->assertSame(OrderStatus::Shipped, $order->fresh()->status);
    }

    public function test_update_status_history_and_cod_paid_on_delivery(): void
    {
        $u = User::factory()->create();
        [$order] = $this->placed($u);
        $svc = app(OrderService::class);
        $svc->updateStatus($order, OrderStatus::Confirmed, 'ok');
        $svc->updateStatus($order, OrderStatus::Delivered);
        $order->refresh();
        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertSame(PaymentStatus::Paid, $order->payments()->first()->status);
        $this->assertNotNull($order->delivered_at);
        $this->assertSame(3, $order->histories()->count());
        $this->expectException(ShopException::class);
        $svc->updateStatus($order, OrderStatus::Cancelled);
    }

    public function test_refund_flow(): void
    {
        $u = User::factory()->create();
        [$order] = $this->placed($u, 1);
        $svc = app(OrderService::class);
        $this->expectExceptionMessage('no received payment');
        try {
            $svc->refund($order, 100);
        } finally {
            $svc->updateStatus($order, OrderStatus::Delivered); // COD paid
            $r = $svc->refund($order, 100, 'damaged');
            $this->assertSame('100.00', $r->amount);
            $this->assertSame(PaymentStatus::PartiallyRefunded, $order->fresh()->payment_status);
            $svc->refund($order->fresh(), 960, 'rest');
            $order->refresh();
            $this->assertSame(PaymentStatus::Refunded, $order->payment_status);
            $this->assertSame(OrderStatus::Refunded, $order->status);
            $this->assertSame(2, $order->refunds()->count());
            try {
                $svc->refund($order, 1);
                $this->fail('over-refund allowed');
            } catch (ShopException) {
                $this->assertTrue(true);
            }
        }
    }

    public function test_tracking_lookup_requires_matching_phone_or_email(): void
    {
        $u = User::factory()->create(['email' => 'rider@example.com']);
        [$order] = $this->placed($u);
        $this->get('/orders/track')->assertOk();

        $this->post('/orders/track', ['order_no' => $order->order_no, 'contact' => '+8801712345678'])->assertOk()->assertSee($order->order_no)->assertSee('Confirmed');
        $this->post('/orders/track', ['order_no' => strtolower($order->order_no), 'contact' => '01712-345678'])->assertOk()->assertSee('Processing');
        $this->post('/orders/track', ['order_no' => $order->order_no, 'contact' => 'RIDER@example.com'])->assertOk()->assertDontSee('No matching order');
        $this->post('/orders/track', ['order_no' => $order->order_no, 'contact' => '01999999999'])->assertOk()->assertSee('No matching order');
        $this->post('/orders/track', ['order_no' => $order->order_no, 'contact' => 'wrong@example.com'])->assertSee('No matching order');
        $this->post('/orders/track', ['order_no' => 'APX-NOPE', 'contact' => '01712345678'])->assertSee('No matching order');
        $this->post('/orders/track', [])->assertSessionHasErrors(['order_no', 'contact']);
    }

    public function test_order_pages_and_invoice_render(): void
    {
        $u = User::factory()->create();
        [$order] = $this->placed($u);
        $this->actingAs($u)->get('/my/orders')->assertOk()->assertSee($order->order_no);
        $this->actingAs($u)->get(route('orders.show', $order))->assertOk()->assertSee('Cancel order')->assertSee('Download invoice');
        $res = $this->actingAs($u)->get(route('orders.invoice', $order));
        $res->assertOk();
        $this->assertSame('application/pdf', $res->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF', $res->getContent());
        auth()->forgetGuards();
        $this->get(route("orders.show", $order))->assertRedirect(route("login"));
    }

    public function test_invoice_service_pdf(): void
    {
        $u = User::factory()->create();
        [$order] = $this->placed($u);
        $out = app(\App\Services\InvoiceService::class)->pdf($order)->output();
        $this->assertStringStartsWith('%PDF', $out);
        $this->assertSame(PaymentMethod::Cod, $order->payment_method);
    }
}
