<?php

namespace App\Services;

use App\Enums\InventoryType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\ShopException;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function __construct(private InventoryService $inventory)
    {
    }

    /**
     * Change an order's status: writes history, timestamps, restocks on cancellation,
     * marks COD payment paid on delivery, notifies the customer.
     */
    public function updateStatus(Order $order, OrderStatus $status, ?string $note = null, ?int $userId = null): Order
    {
        DB::transaction(function () use ($order, $status, $note, $userId) {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            $from = $locked->status;
            if ($from === $status) {
                return;
            }
            if (in_array($from, [OrderStatus::Cancelled, OrderStatus::Refunded], true)) {
                throw new ShopException("A {$from->label()} order cannot be changed.");
            }
            if ($from === OrderStatus::Delivered && $status !== OrderStatus::Refunded) {
                throw new ShopException('A delivered order can only be refunded.');
            }

            $attrs = ['status' => $status];
            $tsCol = match ($status) {
                OrderStatus::Confirmed => 'confirmed_at',
                OrderStatus::Shipped => 'shipped_at',
                OrderStatus::Delivered => 'delivered_at',
                OrderStatus::Cancelled => 'cancelled_at',
                default => null,
            };
            if ($tsCol) {
                $attrs[$tsCol] = now();
            }

            if ($status === OrderStatus::Cancelled) {
                foreach ($locked->items()->get() as $item) {
                    if ($item->product_id && ($product = $item->product)) {
                        $this->inventory->increase($product, $item->qty, InventoryType::Return, $locked->order_no, 'Order cancelled', $userId);
                    }
                }
                $locked->payments()->whereIn('status', [PaymentStatus::Pending->value, PaymentStatus::Unpaid->value])
                    ->update(['status' => PaymentStatus::Failed->value]);
                if ($locked->payment_status === PaymentStatus::Pending) {
                    $attrs['payment_status'] = PaymentStatus::Unpaid;
                }
            }

            if ($status === OrderStatus::Delivered && $locked->payment_method === PaymentMethod::Cod && $locked->payment_status !== PaymentStatus::Paid) {
                $attrs['payment_status'] = PaymentStatus::Paid;
                $payment = $locked->payments()->latest('id')->first();
                if ($payment) {
                    $payment->update(['status' => PaymentStatus::Paid, 'verified_at' => now()]);
                }
            }

            $locked->update($attrs);
            OrderStatusHistory::create(['order_id' => $locked->id, 'status' => $status, 'note' => $note, 'user_id' => $userId ?? auth()->id()]);
        });

        $order->refresh();
        $this->notifyCustomer($order, $status, $note);

        return $order;
    }

    /** Customer-initiated cancellation (only pending/confirmed). */
    public function cancelByCustomer(Order $order, User $user, ?string $reason = null): Order
    {
        if (! $order->can_cancel) {
            throw new ShopException('This order can no longer be cancelled.');
        }
        $this->updateStatus($order, OrderStatus::Cancelled, 'Cancelled by customer'.($reason ? ": {$reason}" : ''), $user->id);
        AuditLogger::log('order_cancelled', $order, ['by' => 'customer'], $user->id);
        $refundNote = $order->fresh()->payment_status === PaymentStatus::Paid ? ' Payment was received — refund required.' : '';
        NotificationService::admins('orders.manage', 'order', "Order {$order->order_no} cancelled", "Cancelled by customer.{$refundNote}", \Illuminate\Support\Facades\Route::has('admin.orders.show') ? route('admin.orders.show', $order, false) : null);

        return $order->fresh();
    }

    /** Record a (manual) refund. Updates payment + order payment status; full refund of a live order sets status Refunded. */
    public function refund(Order $order, float $amount, ?string $reason = null, ?int $userId = null): Refund
    {
        $refund = DB::transaction(function () use ($order, $amount, $reason, $userId) {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            $payment = $locked->payments()
                ->whereIn('status', [PaymentStatus::Paid->value, PaymentStatus::PartiallyRefunded->value])->latest('id')->first();
            if (! $payment) {
                throw new ShopException('There is no received payment to refund.');
            }
            $refundable = round((float) $payment->amount - (float) $payment->refunded_amount, 2);
            if ($amount <= 0 || $amount > $refundable + 0.001) {
                throw new ShopException('Refund amount must be between '.money(0.01, 2).' and '.money($refundable, 2).'.');
            }
            $refund = Refund::create([
                'order_id' => $locked->id, 'payment_id' => $payment->id, 'amount' => $amount, 'reason' => $reason,
                'status' => 'completed', 'processed_by' => $userId ?? auth()->id(), 'refunded_at' => now(),
            ]);
            $totalRefunded = round((float) $payment->refunded_amount + $amount, 2);
            $full = $totalRefunded >= (float) $payment->amount - 0.001;
            $ps = $full ? PaymentStatus::Refunded : PaymentStatus::PartiallyRefunded;
            $payment->update(['refunded_amount' => $totalRefunded, 'status' => $ps]);
            $locked->update(['payment_status' => $ps]);

            return $refund;
        });

        $order->refresh();
        if ($order->payment_status === PaymentStatus::Refunded && $order->status === OrderStatus::Delivered) {
            $this->updateStatus($order, OrderStatus::Refunded, 'Fully refunded'.($reason ? ": {$reason}" : ''), $userId);
        }
        if ($order->user) {
            NotificationService::user($order->user, 'order', "Refund processed for {$order->order_no}", money($amount).' has been refunded.', url('/orders/'.$order->order_no));
        }
        AuditLogger::log('order_refunded', $order, ['amount' => $amount, 'reason' => $reason], $userId);

        return $refund;
    }

    private function notifyCustomer(Order $order, OrderStatus $status, ?string $note): void
    {
        if (! $order->user) {
            return;
        }
        try {
            NotificationService::user($order->user, 'order', "Order {$order->order_no}: {$status->label()}",
                "Your order is now {$status->label()}.".($note ? " {$note}" : ''), url('/orders/'.$order->order_no));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
