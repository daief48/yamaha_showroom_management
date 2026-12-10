<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\ShopException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Ops\OrderNoteRequest;
use App\Http\Requests\Admin\Ops\RefundOrderRequest;
use App\Http\Requests\Admin\Ops\UpdateOrderStatusRequest;
use App\Models\Order;
use App\Services\AuditLogger;
use App\Services\InvoiceService;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class OrderController extends Controller
{
    public function __construct(private OrderService $orders) {}

    public function index(Request $request)
    {
        $q = Order::query()->with('user:id,name')->withCount('items');

        $q->when($request->filled('status'), fn ($s) => $s->where('status', $request->string('status')))
            ->when($request->filled('payment_status'), fn ($s) => $s->where('payment_status', $request->string('payment_status')))
            ->when($request->filled('method'), fn ($s) => $s->where('payment_method', $request->string('method')))
            ->when($request->filled('zone'), fn ($s) => $s->where('delivery_zone', $request->string('zone')))
            ->when($request->filled('from'), fn ($s) => $s->whereDate('placed_at', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($s) => $s->whereDate('placed_at', '<=', $request->date('to')))
            ->when($request->filled('q'), function ($s) use ($request) {
                $term = '%'.trim($request->string('q')).'%';
                $s->where(fn ($w) => $w->where('order_no', 'like', $term)->orWhere('name', 'like', $term)
                    ->orWhere('phone', 'like', $term)->orWhere('email', 'like', $term));
            });

        return view('admin.orders.index', [
            'orders' => $q->latest('placed_at')->latest('id')->paginate(15)->withQueryString(),
            'statuses' => OrderStatus::options(),
            'paymentStatuses' => PaymentStatus::options(),
            'methods' => PaymentMethod::options(),
        ]);
    }

    public function show(Order $order)
    {
        $order->load(['items.product', 'user', 'payments', 'refunds.processor', 'histories.user' => fn ($q) => $q, 'coupon']);

        return view('admin.orders.show', [
            'order' => $order,
            'nextStatuses' => UpdateOrderStatusRequest::allowedFrom($order->status),
            'refundable' => RefundOrderRequest::refundable($order),
        ]);
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order)
    {
        $new = OrderStatus::from($request->validated('status'));
        $old = $order->status;

        if ($new === OrderStatus::Shipped) {
            $order->update(['tracking_no' => $request->validated('tracking_no')]);
        }

        try {
            $this->orders->updateStatus($order, $new, $request->validated('note'), $request->user()->id);
        } catch (ShopException $e) {
            return back()->with("error", $e->getMessage());
        }
        AuditLogger::log('order.status_changed', $order, ['status' => ['old' => $old->value, 'new' => $new->value], 'tracking_no' => $order->tracking_no]);

        return back()->with('success', "Order {$order->order_no} moved to {$new->label()}.");
    }

    public function addNote(OrderNoteRequest $request, Order $order)
    {
        $stamp = now()->format('d M Y H:i').' - '.$request->user()->name;
        $order->update(['notes' => trim(($order->notes ? $order->notes."\n" : '')."[{$stamp}] ".$request->validated('note'))]);
        AuditLogger::log('order.note_added', $order);

        return back()->with('success', 'Note added.');
    }

    public function refund(RefundOrderRequest $request, Order $order)
    {
        $amount = (float) $request->validated('amount');
        try {
            $this->orders->refund($order, $amount, $request->validated("reason"), $request->user()->id);
        } catch (ShopException $e) {
            return back()->with("error", $e->getMessage());
        }

        return back()->with('success', 'Refund of '.money($amount).' recorded.');
    }

    public function invoice(Order $order, InvoiceService $invoices): Response
    {
        $pdf = $invoices->pdf($order);

        if ($pdf instanceof Response) {
            return $pdf;
        }
        if (is_object($pdf) && method_exists($pdf, 'stream')) {
            return $pdf->stream("invoice-{$order->order_no}.pdf");
        }

        return response((string) $pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="invoice-'.$order->order_no.'.pdf"',
        ]);
    }
}
