<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\Payment\PaymentManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PaymentController extends Controller
{
    public function __construct(private PaymentManager $payments)
    {
    }

    public function success(Request $request): RedirectResponse
    {
        $payment = $this->payments->handleCallback($request->all());
        if ($payment?->status === PaymentStatus::Paid) {
            return $this->toOrder($payment, 'success', 'Payment received. Thank you!');
        }

        return $payment
            ? $this->toOrder($payment, 'error', 'We could not verify your payment. If money was deducted it will be reconciled automatically; otherwise you can retry.')
            : redirect()->route('orders.track')->with('error', 'Unknown payment reference.');
    }

    public function fail(Request $request): RedirectResponse
    {
        $payment = $this->payments->handleFailure($request->all(), 'failed');

        return $payment ? $this->toOrder($payment, 'error', 'Payment failed. You can retry from your order.') : redirect()->route('home');
    }

    public function cancel(Request $request): RedirectResponse
    {
        $payment = $this->payments->handleFailure($request->all(), 'cancelled');

        return $payment ? $this->toOrder($payment, 'warning', 'Payment cancelled. Your order is saved — you can retry any time.') : redirect()->route('home');
    }

    /** Server-to-server notification from the gateway; settles via the validation API like the success redirect. */
    public function ipn(Request $request): Response
    {
        $this->payments->handleCallback($request->all());

        return response('OK');
    }

    private function toOrder(Payment $payment, string $flash, string $message): RedirectResponse
    {
        $order = $payment->order;
        if (auth()->check() && auth()->id() === $order->user_id) {
            return redirect()->route('orders.show', $order)->with($flash, $message);
        }

        return redirect()->route('orders.track')->with($flash, $message.' Track your order '.$order->order_no.' using your phone or email.');
    }
}
