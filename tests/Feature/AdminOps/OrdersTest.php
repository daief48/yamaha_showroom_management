<?php

namespace Tests\Feature\AdminOps;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;

class OrdersTest extends AdminOpsTestCase
{
    private function order(array $attrs = []): Order
    {
        $o = Order::factory()->create($attrs + ['user_id' => $this->customer()->id]);
        OrderItem::create(['order_id' => $o->id, 'name' => 'Brake pad', 'sku' => 'BP-1', 'price' => 500, 'qty' => 2, 'total' => 1000]);

        return $o;
    }

    public function test_pages_render(): void
    {
        $admin = $this->staff();
        $o = $this->order();
        $this->actingAs($admin)->get(route('admin.orders.index'))->assertOk()->assertSee($o->order_no);
        $this->get(route('admin.orders.index', ['status' => 'pending', 'q' => $o->order_no, 'from' => '2020-01-01']))->assertOk()->assertSee($o->order_no);
        $this->get(route('admin.orders.show', $o))->assertOk()->assertSee('Brake pad');
        $this->get(route('admin.delivery.index'))->assertOk();
        $this->get(route('admin.payments.index'))->assertOk();
        $this->get(route('admin.payments.refunds'))->assertOk();
    }

    public function test_status_transition_rules(): void
    {
        $admin = $this->staff();
        $o = $this->order();

        // pending -> shipped is not a valid jump
        $this->actingAs($admin)->post(route('admin.orders.status', $o), ['status' => 'shipped', 'tracking_no' => 'T1'])->assertSessionHasErrors('status');
        $this->assertSame(OrderStatus::Pending, $o->fresh()->status);

        $this->post(route('admin.orders.status', $o), ['status' => 'confirmed', 'note' => 'ok'])->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::Confirmed, $o->fresh()->status);
        $this->post(route('admin.orders.status', $o), ['status' => 'processing']);
        // shipping needs tracking number
        $this->post(route('admin.orders.status', $o), ['status' => 'shipped'])->assertSessionHasErrors('tracking_no');
        $this->post(route('admin.orders.status', $o), ['status' => 'shipped', 'tracking_no' => 'TRK-99']);
        $o->refresh();
        $this->assertSame(OrderStatus::Shipped, $o->status);
        $this->assertSame('TRK-99', $o->tracking_no);
        // cannot cancel once shipped
        $this->post(route('admin.orders.status', $o), ['status' => 'cancelled'])->assertSessionHasErrors('status');
        $this->post(route('admin.orders.status', $o), ['status' => 'delivered']);
        $this->assertSame(OrderStatus::Delivered, $o->fresh()->status);
        $this->assertGreaterThan(0, AuditLog::where('action', 'order.status_changed')->count());
        $this->assertSame(OrderStatus::Delivered, $o->fresh()->status);
        $this->post(route('admin.orders.status', $o), ['status' => 'pending'])->assertSessionHasErrors('status');
    }

    public function test_cancel_pending_order(): void
    {
        $o = $this->order();
        $this->actingAs($this->staff())->post(route('admin.orders.status', $o), ['status' => 'cancelled', 'note' => 'Customer asked']);
        $this->assertSame(OrderStatus::Cancelled, $o->fresh()->status);
    }

    public function test_refund_limits(): void
    {
        $admin = $this->staff();
        $o = $this->order(['status' => OrderStatus::Delivered, 'payment_status' => PaymentStatus::Paid, 'payment_method' => PaymentMethod::Sslcommerz]);
        Payment::create(['order_id' => $o->id, 'method' => 'sslcommerz', 'amount' => 1000, 'status' => 'paid', 'tran_id' => 'T-1']);

        $this->actingAs($admin)->post(route('admin.orders.refund', $o), ['amount' => 1500, 'reason' => 'x'])->assertSessionHasErrors('amount');
        $this->post(route('admin.orders.refund', $o), ['amount' => 0, 'reason' => 'x'])->assertSessionHasErrors('amount');
        $this->post(route('admin.orders.refund', $o), ['amount' => 400, 'reason' => 'Damaged'])->assertSessionHasNoErrors();
        $this->assertSame(PaymentStatus::PartiallyRefunded, $o->fresh()->payment_status);
        // remaining balance is 600
        $this->post(route('admin.orders.refund', $o), ['amount' => 700, 'reason' => 'x'])->assertSessionHasErrors('amount');
        $this->post(route('admin.orders.refund', $o), ['amount' => 600, 'reason' => 'Rest']);
        $this->assertSame(PaymentStatus::Refunded, $o->fresh()->payment_status);
        $this->assertSame(2, $o->refunds()->count());
    }

    public function test_cod_collection_requires_shipped_and_is_audited(): void
    {
        $admin = $this->staff();
        $o = $this->order(['status' => OrderStatus::Confirmed]);
        $this->actingAs($admin)->post(route('admin.orders.mark-cod', $o))->assertSessionHas('error');
        $this->assertNotSame(PaymentStatus::Paid, $o->fresh()->payment_status);

        $o->update(['status' => OrderStatus::Shipped]);
        $this->post(route('admin.orders.mark-cod', $o))->assertSessionHas('success');
        $this->assertSame(PaymentStatus::Paid, $o->fresh()->payment_status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'payment.cod_collected', 'subject_id' => $o->id]);
    }

    public function test_payment_detail_and_unverifiable_payment(): void
    {
        $o = $this->order(['payment_method' => PaymentMethod::Sslcommerz, 'payment_status' => PaymentStatus::Pending]);
        $p = Payment::create(['order_id' => $o->id, 'method' => 'sslcommerz', 'amount' => 1000, 'status' => 'pending', 'tran_id' => 'T-2', 'gateway_response' => ['foo' => 'bar']]);
        $this->actingAs($this->staff())->get(route('admin.payments.show', $p))->assertOk()->assertSee('foo');
        $this->post(route('admin.payments.verify', $p))->assertSessionHas('error');
        $this->assertSame(PaymentStatus::Pending, $p->fresh()->status);
    }

    public function test_bulk_delivery_and_settings(): void
    {
        $admin = $this->staff();
        $a = $this->order(['status' => OrderStatus::Processing]);
        $b = $this->order(['status' => OrderStatus::Processing]);
        $this->actingAs($admin)->post(route('admin.delivery.bulk'), ['action' => 'ship', 'orders' => [$a->id, $b->id], 'tracking' => [$a->id => 'TRK-A']])->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::Shipped, $a->fresh()->status);
        $this->assertSame('TRK-A', $a->fresh()->tracking_no);
        $this->assertSame(OrderStatus::Processing, $b->fresh()->status); // no tracking number -> skipped

        $this->put(route('admin.delivery.settings'), ['delivery_charge_dhaka' => 70, 'delivery_charge_outside' => 140, 'free_delivery_threshold' => 5000])->assertSessionHasNoErrors();
        $this->assertEquals(70, setting('delivery_charge_dhaka'));
        $this->put(route('admin.delivery.settings'), ['delivery_charge_dhaka' => -1, 'delivery_charge_outside' => 'x'])->assertSessionHasErrors(['delivery_charge_dhaka', 'delivery_charge_outside']);
    }

    public function test_invoice_pdf(): void
    {
        $o = $this->order();
        $this->actingAs($this->staff())->get(route('admin.orders.invoice', $o))->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_permissions_sales_vs_workshop(): void
    {
        $o = $this->order();
        $this->actingAs($this->staff('sales'))->get(route('admin.orders.index'))->assertOk();
        $this->get(route('admin.coupons.index'))->assertOk();
        $this->get(route('admin.service-bookings.index'))->assertForbidden();
        $this->get(route('admin.mechanics.index'))->assertForbidden();

        $this->actingAs($this->staff('workshop'))->get(route('admin.service-bookings.index'))->assertOk();
        $this->get(route('admin.mechanics.index'))->assertOk();
        $this->get(route('admin.orders.index'))->assertForbidden();
        $this->post(route('admin.orders.status', $o), ['status' => 'confirmed'])->assertForbidden();
        $this->get(route('admin.coupons.index'))->assertForbidden();

        $this->actingAs($this->customer())->get(route('admin.orders.index'))->assertStatus(403);
    }
}
