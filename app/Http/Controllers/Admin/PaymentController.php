<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Services\AuditLogger;
use App\Services\NotificationService;
use App\Services\Payment\PaymentManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $q = Payment::query()->with('order:id,order_no,name');
        $q->when($request->filled('status'), fn ($s) => $s->where('status', $request->string('status')))
            ->when($request->filled('method'), fn ($s) => $s->where('method', $request->string('method')))
            ->when($request->filled('from'), fn ($s) => $s->whereDate('created_at', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($s) => $s->whereDate('created_at', '<=', $request->date('to')))
            ->when($request->filled('q'), function ($s) use ($request) {
                $t = '%'.trim($request->string('q')).'%';
                $s->where(fn ($w) => $w->where('tran_id', 'like', $t)->orWhere('val_id', 'like', $t)
                    ->orWhereHas('order', fn ($o) => $o->where('order_no', 'like', $t)->orWhere('name', 'like', $t)));
            });

        return view('admin.payments.index', [
            'payments' => $q->latest()->paginate(15)->withQueryString(),
            'statuses' => PaymentStatus::options(),
            'methods' => PaymentMethod::options(),
            'totalPaid' => (float) Payment::where('status', PaymentStatus::Paid->value)->sum('amount'),
        ]);
    }

    public function show(Payment $payment)
    {
        $payment->load(['order.user', 'refunds']);

        return view('admin.payments.show', compact('payment'));
    }

    /** Server-side re-verification with the gateway. Never trusts anything from the browser. */
    public function verify(Payment $payment, PaymentManager $manager)
    {
        if ($payment->method === PaymentMethod::Cod) {
            return back()->with('error', 'Cash on delivery payments have no gateway to verify.');
        }
        if ($payment->status === PaymentStatus::Paid) {
            return back()->with('info', 'Payment is already verified as paid.');
        }

        if (! $payment->tran_id || ! $payment->val_id) {
            return back()->with('error', 'This payment has no gateway validation id yet, so it cannot be verified. The customer may not have completed it.');
        }

        try {
            $result = $manager->gateway($payment->method)->verify(['tran_id' => $payment->tran_id, 'val_id' => $payment->val_id]);
            if ($result->valid && $result->payment) {
                $manager->markPaid($result);
            }
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Gateway verification failed: '.$e->getMessage());
        }

        $payment->refresh();
        AuditLogger::log('payment.reverified', $payment, ['valid' => $result->valid, 'reason' => $result->reason]);

        return $result->valid
            ? back()->with('success', 'Gateway confirmed the payment - marked as paid.')
            : back()->with('warning', 'Gateway did not confirm this payment: '.($result->reason ?? 'unknown reason'));
    }

    public function markCodPaid(Payment $payment)
    {
        return $this->collectCod($payment->order, $payment);
    }

    public function markOrderCodPaid(Order $order)
    {
        return $this->collectCod($order, $order->payments()->where('method', PaymentMethod::Cod->value)->latest()->first());
    }

    /** Admin confirms the courier handed over the cash. Audit logged. */
    private function collectCod(Order $order, ?Payment $payment)
    {
        if ($order->payment_method !== PaymentMethod::Cod) {
            return back()->with('error', 'Only cash on delivery orders can be marked as collected.');
        }
        if ($order->payment_status === PaymentStatus::Paid) {
            return back()->with('info', 'This order is already marked as paid.');
        }
        if (! in_array($order->status, [OrderStatus::Shipped, OrderStatus::Delivered], true)) {
            return back()->with('error', 'Cash can only be collected once the order is shipped or delivered.');
        }

        DB::transaction(function () use ($order, &$payment) {
            $payment ??= new Payment(['order_id' => $order->id, 'method' => PaymentMethod::Cod->value, 'amount' => $order->total]);
            $payment->forceFill(['status' => PaymentStatus::Paid, 'verified_at' => now(), 'amount' => $payment->amount ?: $order->total])->save();
            $order->update(['payment_status' => PaymentStatus::Paid]);
        });

        AuditLogger::log('payment.cod_collected', $order, ['amount' => (string) $payment->amount, 'payment_id' => $payment->id]);
        if ($order->user_id) {
            NotificationService::user($order->user_id, 'order', 'Payment received', "We received your cash payment for order {$order->order_no}.", null);
        }

        return back()->with('success', 'COD cash marked as received.');
    }

    public function refunds(Request $request)
    {
        $q = Refund::query()->with(['order:id,order_no,name', 'processor:id,name'])
            ->when($request->filled('status'), fn ($s) => $s->where('status', $request->string('status')));

        return view('admin.payments.refunds', [
            'refunds' => $q->latest()->paginate(15)->withQueryString(),
            'pendingTotal' => (float) Refund::where('status', 'pending')->sum('amount'),
        ]);
    }

    /** Mark a pending refund as actually paid out. */
    public function processRefund(Request $request, Refund $refund)
    {
        if ($refund->status !== 'pending') {
            return back()->with('error', 'Only pending refunds can be processed.');
        }

        DB::transaction(function () use ($refund, $request) {
            $refund->update(['status' => 'completed', 'processed_by' => $request->user()->id, 'refunded_at' => now()]);
            if ($refund->payment) {
                $total = (float) $refund->payment->refunds()->where('status', 'completed')->sum('amount');
                $refund->payment->update([
                    'refunded_amount' => $total,
                    'status' => $total >= (float) $refund->payment->amount ? PaymentStatus::Refunded : PaymentStatus::PartiallyRefunded,
                ]);
            }
        });
        AuditLogger::log('refund.processed', $refund, ['amount' => (string) $refund->amount]);

        return back()->with('success', 'Refund marked as processed.');
    }
}
