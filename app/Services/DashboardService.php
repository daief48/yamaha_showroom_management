<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ServiceStatus;
use App\Models\Bike;
use App\Models\BikeBooking;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\ServiceBooking;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Aggregates for the admin dashboard. DB-agnostic (grouping by date is done in PHP); cached for 60 seconds. */
class DashboardService
{
    public const CACHE_KEY = 'admin.dashboard.v1';

    public function data(): array
    {
        return Cache::remember(self::CACHE_KEY, 60, fn () => $this->build());
    }

    public static function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    private function build(): array
    {
        $paid = Order::query()->where('payment_status', PaymentStatus::Paid->value);
        $serviceDone = ServiceBooking::query()->whereIn('service_status', [ServiceStatus::Completed->value, ServiceStatus::Delivered->value]);

        $orderRevenue = (float) (clone $paid)->sum('total');
        $serviceRevenue = (float) (clone $serviceDone)->sum('final_cost');

        return [
            'stats' => [
                'order_revenue' => $orderRevenue,
                'service_revenue' => $serviceRevenue,
                'total_revenue' => $orderRevenue + $serviceRevenue,
                'orders' => Order::count(),
                'bikes' => Bike::count(),
                'parts' => Product::count(),
                'customers' => User::where(fn ($q) => $q->whereNull('role_id')->orWhereHas('role', fn ($r) => $r->where('slug', 'customer')))->count(),
                'pending_orders' => Order::where('status', OrderStatus::Pending->value)->count(),
                'pending_services' => ServiceBooking::where('status', BookingStatus::Pending->value)->count(),
            ],
            'monthly' => $this->monthly(),
            'daily' => $this->daily(),
            'recent_orders' => Order::with('user:id,name')->latest('id')->limit(8)->get(),
            'top_bikes' => Bike::query()->withCount('bookings')->orderByDesc('bookings_count')->orderByDesc('views')->limit(5)->get(),
            'top_parts' => $this->topParts(),
            'low_parts' => Product::lowStock()->orderBy('stock')->limit(8)->get(),
            'low_bikes' => Bike::where('stock', '<=', 1)->orderBy('stock')->limit(8)->get(),
            'activity' => $this->activity(),
        ];
    }

    private function monthly(): array
    {
        $start = now()->startOfMonth()->subMonths(11);
        $rows = Order::query()->where('payment_status', PaymentStatus::Paid->value)
            ->where(fn ($q) => $q->where('placed_at', '>=', $start)->orWhere(fn ($w) => $w->whereNull('placed_at')->where('created_at', '>=', $start)))
            ->get(['total', 'placed_at', 'created_at']);

        $buckets = [];
        for ($i = 0; $i < 12; $i++) {
            $buckets[$start->copy()->addMonths($i)->format('Y-m')] = ['label' => $start->copy()->addMonths($i)->format('M y'), 'revenue' => 0.0, 'orders' => 0];
        }
        foreach ($rows as $o) {
            $k = Carbon::parse($o->placed_at ?? $o->created_at)->format('Y-m');
            if (isset($buckets[$k])) {
                $buckets[$k]['revenue'] += (float) $o->total;
                $buckets[$k]['orders']++;
            }
        }

        return array_values($buckets);
    }

    private function daily(): array
    {
        $start = now()->subDays(29)->startOfDay();
        $orders = Order::query()->where('payment_status', PaymentStatus::Paid->value)->where('created_at', '>=', $start)->get(['total', 'created_at']);
        $services = ServiceBooking::query()->whereIn('service_status', [ServiceStatus::Completed->value, ServiceStatus::Delivered->value])->where('updated_at', '>=', $start)->get(['final_cost', 'updated_at']);

        $days = [];
        for ($i = 0; $i < 30; $i++) {
            $days[$start->copy()->addDays($i)->format('Y-m-d')] = ['label' => $start->copy()->addDays($i)->format('d M'), 'orders' => 0.0, 'services' => 0.0];
        }
        foreach ($orders as $o) {
            $k = $o->created_at->format('Y-m-d');
            if (isset($days[$k])) {
                $days[$k]['orders'] += (float) $o->total;
            }
        }
        foreach ($services as $s) {
            $k = $s->updated_at->format('Y-m-d');
            if (isset($days[$k])) {
                $days[$k]['services'] += (float) $s->final_cost;
            }
        }

        return array_values($days);
    }

    private function topParts()
    {
        return DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->whereNotIn('orders.status', [OrderStatus::Cancelled->value, OrderStatus::Refunded->value])
            ->groupBy('products.id', 'products.name', 'products.sku')
            ->orderByDesc('sold')
            ->limit(5)
            ->get(['products.id', 'products.name', 'products.sku', DB::raw('SUM(order_items.qty) as sold'), DB::raw('SUM(order_items.total) as revenue')]);
    }

    private function activity(): array
    {
        $items = collect();
        User::latest('id')->limit(6)->get(['id', 'name', 'created_at'])->each(fn ($u) => $items->push(['icon' => 'user-plus', 'text' => "{$u->name} joined", 'at' => $u->created_at, 'url' => null]));
        Order::latest('id')->limit(6)->get(['id', 'order_no', 'name', 'total', 'created_at'])->each(fn ($o) => $items->push(['icon' => 'shopping-bag', 'text' => "{$o->name} placed order {$o->order_no} (".money($o->total).')', 'at' => $o->created_at, 'url' => null]));
        BikeBooking::with(['user:id,name', 'bike:id,name'])->latest('id')->limit(6)->get()->each(fn ($b) => $items->push(['icon' => 'calendar-check', 'text' => ($b->user?->name ?? 'A customer').' booked '.($b->bike?->name ?? 'a bike'), 'at' => $b->created_at, 'url' => null]));
        Review::with('user:id,name')->latest('id')->limit(6)->get()->each(fn ($r) => $items->push(['icon' => 'star', 'text' => ($r->user?->name ?? 'A customer')." left a {$r->rating}-star review", 'at' => $r->created_at, 'url' => null]));

        return $items->sortByDesc('at')->take(10)->values()->all();
    }
}
