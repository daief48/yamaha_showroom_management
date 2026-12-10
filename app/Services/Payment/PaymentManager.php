<?php

namespace App\Services\Payment;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\ShopException;
use App\Models\Order;
use App\Models\Payment;
use App\Services\NotificationService;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentManager
{
    public function __construct(private OrderService $orders)
    {
    }

    public function gateway(PaymentMethod|string $method): PaymentGateway
    {
        $m = $method instanceof PaymentMethod ? $method->value : $method;
        $driver = config("payment.methods.{$m}.driver");
        if ($driver === 'sslcommerz') {
            return app(SslCommerzGateway::class);
        }
        throw new ShopException('Unsupported payment method.');
    }

    /** Admin toggle (settings payment_{method}_enabled, default on). */
    public function isEnabled(PaymentMethod $m): bool
    {
        return filter_var(setting("payment_{$m->value}_enabled", '1'), FILTER_VALIDATE_BOOLEAN);
    }

    /** Can this method be chosen at checkout right now? (COD only needs the toggle; online needs credentials too.) */
    public function isAvailable(PaymentMethod|string $method): bool
    {
        $m = $method instanceof PaymentMethod ? $method : PaymentMethod::tryFrom($method);
        if (! $m || ! $this->isEnabled($m)) {
            return false;
        }

        return $m === PaymentMethod::Cod || $this->gateway($m)->isConfigured();
    }

    /** Create a fresh gateway transaction for the order's payment and return the hosted payment URL. */
    public function start(Order $order): string
    {
        if ($order->payment_method === PaymentMethod::Cod) {
            throw new ShopException('This order is Cash on Delivery.');
        }
        if (! in_array($order->status, [OrderStatus::Pending], true) || $order->payment_status === PaymentStatus::Paid) {
            throw new ShopException('This order cannot be paid online.');
        }
        $gateway = $this->gateway($order->payment_method);
        if (! $gateway->isConfigured()) {
            throw new ShopException('Online payment is not configured yet. Please contact us or choose Cash on Delivery.');
        }
        $payment = DB::transaction(function () use ($order) {
            $payment = $order->payments()->lockForUpdate()->latest('id')->first()
                ?? $order->payments()->create(['method' => $order->payment_method, 'amount' => $order->total, 'status' => PaymentStatus::Pending]);
            $payment->update([
                'method' => $order->payment_method, 'amount' => $order->total, 'status' => PaymentStatus::Pending,
                'tran_id' => 'APX'.$order->id.'-'.strtoupper(Str::random(10)),
            ]);
            $order->update(['payment_status' => PaymentStatus::Pending]);

            return $payment;
        });

        return $gateway->initiate($order, $payment);
    }

    /** Success redirect / IPN: verify server-side, then settle idempotently. Returns the payment (or null when unknown). */
    public function handleCallback(array|Request $payload): ?Payment
    {
        $data = $payload instanceof Request ? $payload->all() : $payload;
        $tranId = $data['tran_id'] ?? null;
        $payment = $tranId ? Payment::query()->where('tran_id', $tranId)->first() : null;
        if (! $payment) {
            return null;
        }
        $result = $this->gateway($payment->method)->verify($data);
        if ($result->valid && $result->payment) {
            return $this->markPaid($result);
        }

        return $payment->fresh();
    }

    /** Fail/cancel redirect: only moves a still-pending payment to failed (never touches a paid one). */
    public function handleFailure(array|Request $payload, string $reason = 'failed'): ?Payment
    {
        $data = $payload instanceof Request ? $payload->all() : $payload;
        $payment = ! empty($data['tran_id']) ? Payment::query()->where('tran_id', $data['tran_id'])->first() : null;
        if (! $payment) {
            return null;
        }
        DB::transaction(function () use ($payment, $reason, $data) {
            $locked = Payment::query()->lockForUpdate()->find($payment->id);
            if ($locked->status !== PaymentStatus::Pending) {
                return;
            }
            $locked->update(['status' => PaymentStatus::Failed, 'gateway_response' => array_merge($locked->gateway_response ?? [], ['last_event' => $reason, 'payload_status' => $data['status'] ?? null])]);
            $locked->order()->where('payment_status', PaymentStatus::Pending->value)->update(['payment_status' => PaymentStatus::Failed->value]);
        });

        return $payment->fresh();
    }

    /** Idempotent: a second call for an already-paid payment changes nothing. */
    public function markPaid(VerificationResult $result): Payment
    {
        $order = null;
        $paidNow = false;
        $payment = DB::transaction(function () use ($result, &$order, &$paidNow) {
            $payment = Payment::query()->lockForUpdate()->findOrFail($result->payment->id);
            $order = $payment->order()->lockForUpdate()->first();
            if ($payment->status === PaymentStatus::Paid || $payment->status === PaymentStatus::Refunded || $payment->status === PaymentStatus::PartiallyRefunded) {
                return $payment;
            }
            $payment->update([
                'status' => PaymentStatus::Paid, 'val_id' => $result->valId, 'verified_at' => now(),
                'gateway_response' => $result->response,
            ]);
            $order->update(['payment_status' => PaymentStatus::Paid]);
            $paidNow = true;

            return $payment;
        });

        if ($paidNow && $order) {
            if ($order->status === OrderStatus::Pending) {
                $this->orders->updateStatus($order, OrderStatus::Confirmed, 'Payment received online ('.$order->payment_method->label().')');
            } elseif ($order->status === OrderStatus::Cancelled) {
                NotificationService::admins('orders.manage', 'order', "Payment received for cancelled order {$order->order_no}", 'Refund required.');
            }
            if ($order->user) {
                NotificationService::user($order->user, 'payment', 'Payment received', "We received your payment of ".money($payment->amount)." for order {$order->order_no}.", url('/orders/'.$order->order_no));
            }
        }

        return $payment->fresh();
    }
}
