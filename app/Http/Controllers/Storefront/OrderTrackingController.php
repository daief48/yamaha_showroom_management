<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\OrderStatus;
use App\Exceptions\ShopException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\TrackOrderRequest;
use App\Models\Order;
use App\Services\OrderService;
use App\Services\Payment\PaymentManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OrderTrackingController extends Controller
{
    public function __construct(private OrderService $orders, private PaymentManager $payments)
    {
    }

    public function track(): View
    {
        return view('shop.track', ['order' => null, 'searched' => false]);
    }

    public function lookup(TrackOrderRequest $request): View
    {
        $order = Order::query()->where('order_no', strtoupper(trim($request->input('order_no'))))->first();
        $contact = trim($request->input('contact'));
        $ok = false;
        if ($order) {
            $digits = preg_replace('/\D+/', '', $contact);
            $ok = (str_contains($contact, '@') && $order->email && strcasecmp($order->email, $contact) === 0)
                || (strlen($digits) >= 10 && substr($digits, -10) === substr(preg_replace('/\D+/', '', (string) $order->phone), -10));
        }

        return view('shop.track', ['order' => $ok ? $order->load(['items', 'histories']) : null, 'searched' => true]);
    }

    public function index(Request $request): View
    {
        $orders = Order::where('user_id', $request->user()->id)->withCount('items')->latest('id')->paginate(10);

        return view('shop.orders', ['orders' => $orders]);
    }

    public function show(Order $order): View
    {
        Gate::authorize('view', $order);
        $order->load(['items.product', 'histories', 'payments', 'refunds']);

        return view('shop.order', [
            'order' => $order,
            'canRetry' => $order->payment_method->value !== 'cod' && $order->status === OrderStatus::Pending
                && ! $order->is_paid && $order->user_id === auth()->id(),
            'canPayOnline' => $order->payment_method->value !== 'cod' && $this->payments->isAvailable($order->payment_method),
        ]);
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        Gate::authorize('view', $order);
        abort_unless($order->user_id === $request->user()->id, 403);
        $request->validate(['reason' => ['nullable', 'string', 'max:255']]);
        try {
            $this->orders->cancelByCustomer($order, $request->user(), $request->input('reason'));
        } catch (ShopException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Your order was cancelled.');
    }

    public function retryPayment(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id, 403);
        try {
            return redirect()->away($this->payments->start($order));
        } catch (ShopException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
