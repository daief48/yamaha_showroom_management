<?php

namespace Tests\Feature\Shop;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\Http;

class PaymentTest extends ShopTestCase
{
    private function onlineOrder(User $u, string $method = 'sslcommerz'): array
    {
        $this->configureGateway();
        $p = $this->product(['price' => 1000, 'stock' => 5]);
        $this->fillCart($u, [[$p, 1]]);
        Http::fake(['*gwprocess/v4/api.php' => Http::response(['status' => 'SUCCESS', 'GatewayPageURL' => 'https://sandbox.sslcommerz.com/gw/abc'])]);
        $res = $this->actingAs($u)->post('/checkout', $this->addressPayload(['payment_method' => $method]));
        $res->assertRedirect('https://sandbox.sslcommerz.com/gw/abc');
        $order = Order::first();
        $payment = $order->payments()->first();

        return [$order, $payment];
    }

    private function fakeValidation(Payment $p, array $over = []): void
    {
        Http::fake(['*validationserverAPI.php*' => Http::response($over + [
            'status' => 'VALID', 'tran_id' => $p->tran_id, 'val_id' => 'VAL1', 'amount' => number_format((float) $p->amount, 2, '.', ''),
            'currency_type' => 'BDT', 'store_id' => 'testbox',
        ])]);
    }

    public function test_online_checkout_initiates_payment_and_sends_bkash_card_name(): void
    {
        $u = User::factory()->create();
        [$order, $payment] = $this->onlineOrder($u, 'bkash');
        $this->assertSame(PaymentStatus::Pending, $order->payment_status);
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertNotNull($payment->tran_id);
        Http::assertSent(fn ($r) => str_contains($r->url(), 'gwprocess/v4/api.php') && $r['multi_card_name'] === 'bkash'
            && $r['tran_id'] === $payment->tran_id && $r['total_amount'] === '1060.00' && $r['currency'] === 'BDT');
    }

    public function test_valid_success_callback_marks_paid_and_confirms_once(): void
    {
        $u = User::factory()->create();
        [$order, $payment] = $this->onlineOrder($u);
        $this->fakeValidation($payment);

        $payload = ['tran_id' => $payment->tran_id, 'val_id' => 'VAL1', 'status' => 'VALID'];
        $this->actingAs($u)->post('/payment/success', $payload)->assertRedirect(route('orders.show', $order));

        $order->refresh();
        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertSame(OrderStatus::Confirmed, $order->status);
        $this->assertSame('VAL1', $payment->fresh()->val_id);
        $this->assertNotNull($payment->fresh()->verified_at);
        $this->assertIsArray($payment->fresh()->gateway_response);
        $historyCount = $order->histories()->count();

        // replay (success again + IPN) is a no-op
        $this->post('/payment/ipn', $payload)->assertOk();
        $this->post('/payment/success', $payload);
        $this->assertSame($historyCount, $order->histories()->count());
        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
    }

    public function test_tampered_amount_is_not_marked_paid(): void
    {
        $u = User::factory()->create();
        [$order, $payment] = $this->onlineOrder($u);
        $this->fakeValidation($payment, ['amount' => '10.00']);
        $this->post('/payment/success', ['tran_id' => $payment->tran_id, 'val_id' => 'VAL1', 'status' => 'VALID']);
        $this->assertNotSame(PaymentStatus::Paid, $payment->fresh()->status);
        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }

    public function test_wrong_tran_id_or_invalid_status_from_gateway_is_rejected(): void
    {
        $u = User::factory()->create();
        [$order, $payment] = $this->onlineOrder($u);
        $this->fakeValidation($payment, ['tran_id' => 'SOMEONE-ELSE']);
        $this->post('/payment/success', ['tran_id' => $payment->tran_id, 'val_id' => 'VAL1']);
        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);

        $this->fakeValidation($payment, ['status' => 'FAILED']);
        $this->post('/payment/ipn', ['tran_id' => $payment->tran_id, 'val_id' => 'VAL1']);
        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
    }

    public function test_redirect_params_alone_never_mark_paid(): void
    {
        $u = User::factory()->create();
        [$order, $payment] = $this->onlineOrder($u);
        // no val_id => cannot validate
        $this->post('/payment/success', ['tran_id' => $payment->tran_id, 'status' => 'VALID', 'amount' => '1060.00']);
        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }

    public function test_fail_and_cancel_keep_order_pending_with_retry(): void
    {
        $u = User::factory()->create();
        [$order, $payment] = $this->onlineOrder($u);
        $this->actingAs($u)->post('/payment/cancel', ['tran_id' => $payment->tran_id])->assertRedirect(route('orders.show', $order));
        $this->assertSame(PaymentStatus::Failed, $payment->fresh()->status);
        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
        $this->actingAs($u)->get(route('orders.show', $order))->assertOk()->assertSee('Retry payment');

        // retry creates a fresh tran_id and redirects to gateway
        $old = $payment->tran_id;
        $this->actingAs($u)->post(route('orders.pay', $order))->assertRedirect('https://sandbox.sslcommerz.com/gw/abc');
        $this->assertNotSame($old, $payment->fresh()->tran_id);
        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
    }

    public function test_fail_callback_cannot_unpay_a_paid_payment(): void
    {
        $u = User::factory()->create();
        [$order, $payment] = $this->onlineOrder($u);
        $this->fakeValidation($payment);
        $this->post('/payment/success', ['tran_id' => $payment->tran_id, 'val_id' => 'VAL1']);
        $this->post('/payment/fail', ['tran_id' => $payment->tran_id]);
        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
    }

    public function test_gateway_rejection_leaves_order_with_retry_message(): void
    {
        $this->configureGateway();
        $u = User::factory()->create();
        $this->fillCart($u, [[$this->product(), 1]]);
        Http::fake(['*gwprocess/v4/api.php' => Http::response(['status' => 'FAILED', 'failedreason' => 'x'])]);
        $res = $this->actingAs($u)->post('/checkout', $this->addressPayload(['payment_method' => 'nagad']));
        $res->assertRedirect(route('orders.show', Order::first()))->assertSessionHas('warning');
    }

    public function test_callback_routes_are_csrf_exempt_and_unknown_tran_is_safe(): void
    {
        $this->post('/payment/ipn', ['tran_id' => 'nope'])->assertOk();
        $this->post('/payment/fail', ['tran_id' => 'nope'])->assertRedirect();
        $this->assertSame(PaymentMethod::Cod, PaymentMethod::from('cod'));
    }
}
