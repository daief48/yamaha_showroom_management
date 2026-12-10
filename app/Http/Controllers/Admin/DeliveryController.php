<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Ops\BulkDeliveryRequest;
use App\Http\Requests\Admin\Ops\DeliverySettingsRequest;
use App\Models\Order;
use App\Services\AuditLogger;
use App\Services\OrderService;
use App\Services\SettingsService;

class DeliveryController extends Controller
{
    public function index()
    {
        $orders = Order::query()->whereIn('status', [OrderStatus::Confirmed->value, OrderStatus::Processing->value, OrderStatus::Shipped->value])
            ->withCount('items')->orderBy('placed_at')->get();

        return view('admin.delivery.index', [
            'zones' => [
                'dhaka' => ['label' => 'Dhaka', 'orders' => $orders->where('delivery_zone', 'dhaka')->values()],
                'outside' => ['label' => 'Outside Dhaka', 'orders' => $orders->where('delivery_zone', '!=', 'dhaka')->values()],
            ],
            'settings' => [
                'delivery_charge_dhaka' => setting('delivery_charge_dhaka', 60),
                'delivery_charge_outside' => setting('delivery_charge_outside', 120),
                'free_delivery_threshold' => setting('free_delivery_threshold', ''),
            ],
        ]);
    }

    public function bulk(BulkDeliveryRequest $request, OrderService $service)
    {
        $ship = $request->validated('action') === 'ship';
        $tracking = $request->validated('tracking') ?? [];
        $done = 0;
        $skipped = [];

        foreach (Order::whereIn('id', $request->validated('orders'))->get() as $order) {
            $from = $ship ? OrderStatus::Processing : OrderStatus::Shipped;
            if ($order->status !== $from) {
                $skipped[] = "{$order->order_no} (must be {$from->label()})";

                continue;
            }
            if ($ship) {
                $no = trim((string) ($tracking[$order->id] ?? ''));
                if ($no === '') {
                    $skipped[] = "{$order->order_no} (tracking number missing)";

                    continue;
                }
                $order->update(['tracking_no' => $no]);
            }
            try {
                $service->updateStatus($order, $ship ? OrderStatus::Shipped : OrderStatus::Delivered, 'Bulk update from delivery board', $request->user()->id);
                AuditLogger::log($ship ? 'order.bulk_shipped' : 'order.bulk_delivered', $order, ['tracking_no' => $order->tracking_no]);
                $done++;
            } catch (\Throwable $e) {
                $skipped[] = "{$order->order_no} ({$e->getMessage()})";
            }
        }

        $msg = "{$done} order(s) updated.";
        $redirect = back()->with($done ? 'success' : 'error', $done ? $msg : 'No orders were updated.');

        return $skipped ? $redirect->with('warning', 'Skipped: '.implode('; ', $skipped)) : $redirect;
    }

    public function settings(DeliverySettingsRequest $request, SettingsService $settings)
    {
        $data = $request->validated();
        $data['free_delivery_threshold'] = $data['free_delivery_threshold'] ?? '';
        $settings->setMany($data, 'delivery');
        AuditLogger::log('delivery.settings_updated', null, $data);

        return back()->with('success', 'Delivery charges updated.');
    }
}
