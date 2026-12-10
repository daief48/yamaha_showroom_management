<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Report builders. Every report returns:
 *   ['kpis' => [label => value], 'charts' => [['title','type','labels','data'|'datasets']], 'tables' => [key => ['title','headers','rows']]]
 * Date grouping is done in PHP so it works identically on MySQL and sqlite.
 */
class ReportService
{
    public const TYPES = ['sales', 'bikes', 'service', 'customers', 'inventory'];

    private const EXCLUDED_ORDER = ['cancelled', 'refunded'];

    /** @return array{0:Carbon,1:Carbon} */
    public function range(?string $from, ?string $to): array
    {
        try {
            $f = $from ? Carbon::parse($from)->startOfDay() : now()->subDays(29)->startOfDay();
            $t = $to ? Carbon::parse($to)->endOfDay() : now()->endOfDay();
        } catch (\Throwable) {
            $f = now()->subDays(29)->startOfDay();
            $t = now()->endOfDay();
        }
        if ($f->gt($t)) {
            [$f, $t] = [$t->copy()->startOfDay(), $f->copy()->endOfDay()];
        }

        return [$f, $t];
    }

    public function build(string $type, Carbon $from, Carbon $to): array
    {
        return match ($type) {
            'sales' => $this->sales($from, $to),
            'bikes' => $this->bikes($from, $to),
            'service' => $this->service($from, $to),
            'customers' => $this->customers($from, $to),
            'inventory' => $this->inventory(),
        };
    }

    private function orders(Carbon $from, Carbon $to)
    {
        return DB::table('orders')->whereBetween('orders.created_at', [$from, $to])->whereNotIn('orders.status', self::EXCLUDED_ORDER);
    }

    /** Group [date, amount] rows by day (or month when the range is long). */
    private function series(iterable $rows, Carbon $from, Carbon $to, string $dateKey, ?string $amountKey): array
    {
        $monthly = $from->diffInDays($to) > 92;
        $fmt = $monthly ? 'Y-m' : 'Y-m-d';
        $buckets = [];
        $cursor = $from->copy();
        while ($cursor->lte($to)) {
            $buckets[$cursor->format($fmt)] = ['count' => 0, 'sum' => 0.0];
            $monthly ? $cursor->addMonthNoOverflow()->startOfMonth() : $cursor->addDay();
        }
        foreach ($rows as $r) {
            $k = Carbon::parse($r->{$dateKey})->format($fmt);
            $buckets[$k] ??= ['count' => 0, 'sum' => 0.0];
            $buckets[$k]['count']++;
            $buckets[$k]['sum'] += $amountKey ? (float) $r->{$amountKey} : 0;
        }
        ksort($buckets);

        return $buckets;
    }

    public function sales(Carbon $from, Carbon $to): array
    {
        $rows = $this->orders($from, $to)->get(['created_at', 'total']);
        $series = $this->series($rows, $from, $to, 'created_at', 'total');
        $revenue = (float) $rows->sum('total');
        $count = $rows->count();

        $byMethod = $this->orders($from, $to)->selectRaw('payment_method, count(*) as c, sum(total) as s')->groupBy('payment_method')->orderByDesc('s')->get();
        $byCategory = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
            ->leftJoin('product_categories', 'product_categories.id', '=', 'products.product_category_id')
            ->whereBetween('orders.created_at', [$from, $to])->whereNotIn('orders.status', self::EXCLUDED_ORDER)
            ->selectRaw('product_categories.name as cat, sum(order_items.qty) as q, sum(order_items.total) as s')
            ->groupBy('product_categories.name')->orderByDesc('s')->get();
        $top = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereBetween('orders.created_at', [$from, $to])->whereNotIn('orders.status', self::EXCLUDED_ORDER)
            ->selectRaw('order_items.name as name, order_items.sku as sku, sum(order_items.qty) as q, sum(order_items.total) as s')
            ->groupBy('order_items.name', 'order_items.sku')->orderByDesc('s')->limit(10)->get();

        $label = fn ($v) => $v ? (\App\Enums\PaymentMethod::tryFrom($v)?->label() ?? ucfirst($v)) : 'Unknown';

        return [
            'kpis' => ['Revenue' => money($revenue), 'Orders' => $count, 'Avg. order value' => money($count ? $revenue / $count : 0)],
            'charts' => [
                ['title' => 'Revenue over time', 'type' => 'line', 'labels' => array_keys($series), 'data' => array_map(fn ($b) => round($b['sum'], 2), array_values($series)), 'wide' => true],
                ['title' => 'By payment method', 'type' => 'doughnut', 'labels' => $byMethod->map(fn ($r) => $label($r->payment_method))->all(), 'data' => $byMethod->map(fn ($r) => (float) $r->s)->all()],
            ],
            'tables' => [
                'timeline' => ['title' => 'Revenue by '.($from->diffInDays($to) > 92 ? 'month' : 'day'), 'headers' => ['Period', 'Orders', 'Revenue'],
                    'rows' => collect($series)->map(fn ($b, $k) => [$k, $b['count'], number_format($b['sum'], 2, '.', '')])->values()->all()],
                'methods' => ['title' => 'By payment method', 'headers' => ['Method', 'Orders', 'Revenue'],
                    'rows' => $byMethod->map(fn ($r) => [$label($r->payment_method), $r->c, number_format((float) $r->s, 2, '.', '')])->all()],
                'categories' => ['title' => 'By category', 'headers' => ['Category', 'Units', 'Revenue'],
                    'rows' => $byCategory->map(fn ($r) => [$r->cat ?: 'Uncategorised', $r->q, number_format((float) $r->s, 2, '.', '')])->all()],
                'top_products' => ['title' => 'Top products', 'headers' => ['Product', 'SKU', 'Units', 'Revenue'],
                    'rows' => $top->map(fn ($r) => [$r->name, $r->sku, $r->q, number_format((float) $r->s, 2, '.', '')])->all()],
            ],
        ];
    }

    public function bikes(Carbon $from, Carbon $to): array
    {
        $bookings = DB::table('bike_bookings')->whereBetween('created_at', [$from, $to]);
        $rides = DB::table('test_ride_bookings')->whereBetween('created_at', [$from, $to]);
        $bStatus = (clone $bookings)->selectRaw('status, count(*) as c, sum(amount_paid) as s')->groupBy('status')->get();
        $rStatus = (clone $rides)->selectRaw('status, count(*) as c')->groupBy('status')->get();
        $topBooked = DB::table('bike_bookings')->join('bikes', 'bikes.id', '=', 'bike_bookings.bike_id')
            ->whereBetween('bike_bookings.created_at', [$from, $to])
            ->selectRaw('bikes.name as name, count(*) as c, sum(bike_bookings.amount_paid) as s')->groupBy('bikes.name')->orderByDesc('c')->limit(10)->get();
        $topRides = DB::table('test_ride_bookings')->join('bikes', 'bikes.id', '=', 'test_ride_bookings.bike_id')
            ->whereBetween('test_ride_bookings.created_at', [$from, $to])
            ->selectRaw('bikes.name as name, count(*) as c')->groupBy('bikes.name')->orderByDesc('c')->limit(10)->get();
        $viewed = DB::table('bikes')->whereNull('deleted_at')->orderByDesc('views')->limit(10)->get(['name', 'views', 'stock']);
        $series = $this->series((clone $bookings)->get(['created_at']), $from, $to, 'created_at', null);
        $st = fn ($v) => \App\Enums\BookingStatus::tryFrom((string) $v)?->label() ?? ucfirst((string) $v);

        return [
            'kpis' => ['Bike bookings' => $bStatus->sum('c'), 'Deposits collected' => money($bStatus->sum('s')), 'Test rides' => $rStatus->sum('c')],
            'charts' => [
                ['title' => 'Bike bookings over time', 'type' => 'bar', 'labels' => array_keys($series), 'data' => array_column(array_values($series), 'count'), 'wide' => true],
                ['title' => 'Test rides by status', 'type' => 'doughnut', 'labels' => $rStatus->map(fn ($r) => $st($r->status))->all(), 'data' => $rStatus->pluck('c')->map(fn ($v) => (int) $v)->all()],
            ],
            'tables' => [
                'booking_status' => ['title' => 'Bike bookings by status', 'headers' => ['Status', 'Bookings', 'Deposits'], 'rows' => $bStatus->map(fn ($r) => [$st($r->status), $r->c, number_format((float) $r->s, 2, '.', '')])->all()],
                'ride_status' => ['title' => 'Test rides by status', 'headers' => ['Status', 'Test rides'], 'rows' => $rStatus->map(fn ($r) => [$st($r->status), $r->c])->all()],
                'top_booked' => ['title' => 'Most booked bikes', 'headers' => ['Bike', 'Bookings', 'Deposits'], 'rows' => $topBooked->map(fn ($r) => [$r->name, $r->c, number_format((float) $r->s, 2, '.', '')])->all()],
                'top_rides' => ['title' => 'Most test-ridden bikes', 'headers' => ['Bike', 'Test rides'], 'rows' => $topRides->map(fn ($r) => [$r->name, $r->c])->all()],
                'top_viewed' => ['title' => 'Most viewed bikes (all time)', 'headers' => ['Bike', 'Views', 'Stock'], 'rows' => $viewed->map(fn ($r) => [$r->name, $r->views, $r->stock])->all()],
            ],
        ];
    }

    public function service(Carbon $from, Carbon $to): array
    {
        $base = fn () => DB::table('service_bookings')->whereBetween('service_bookings.created_at', [$from, $to]);
        $byStatus = $base()->selectRaw('service_status, count(*) as c')->groupBy('service_status')->get();
        $done = ['completed', 'delivered'];
        $cost = 'coalesce(service_bookings.final_cost, service_bookings.estimated_cost, 0)';
        $byService = $base()->leftJoin('services', 'services.id', '=', 'service_bookings.service_id')
            ->selectRaw("services.name as name, count(*) as c, sum(case when service_bookings.service_status in ('completed','delivered') then $cost else 0 end) as s")
            ->groupBy('services.name')->orderByDesc('c')->get();
        $byMech = $base()->leftJoin('mechanics', 'mechanics.id', '=', 'service_bookings.mechanic_id')
            ->selectRaw("mechanics.name as name, count(*) as c, sum(case when service_bookings.service_status in ('completed','delivered') then 1 else 0 end) as d")
            ->groupBy('mechanics.name')->orderByDesc('c')->get();
        $revenue = (float) $base()->whereIn('service_status', $done)->selectRaw("sum($cost) as s")->value('s');
        $series = $this->series($base()->whereIn('service_status', $done)->selectRaw("service_bookings.created_at as created_at, $cost as amt")->get(), $from, $to, 'created_at', 'amt');
        $st = fn ($v) => \App\Enums\ServiceStatus::tryFrom((string) $v)?->label() ?? ucfirst((string) $v);

        return [
            'kpis' => ['Bookings' => $byStatus->sum('c'), 'Service revenue' => money($revenue), 'Completed' => $byStatus->whereIn('service_status', $done)->sum('c')],
            'charts' => [
                ['title' => 'Service revenue over time', 'type' => 'line', 'labels' => array_keys($series), 'data' => array_map(fn ($b) => round($b['sum'], 2), array_values($series)), 'wide' => true],
                ['title' => 'Bookings by status', 'type' => 'doughnut', 'labels' => $byStatus->map(fn ($r) => $st($r->service_status))->all(), 'data' => $byStatus->pluck('c')->map(fn ($v) => (int) $v)->all()],
            ],
            'tables' => [
                'status' => ['title' => 'Bookings by status', 'headers' => ['Status', 'Bookings'], 'rows' => $byStatus->map(fn ($r) => [$st($r->service_status), $r->c])->all()],
                'services' => ['title' => 'By service', 'headers' => ['Service', 'Bookings', 'Revenue'], 'rows' => $byService->map(fn ($r) => [$r->name ?: 'Unknown', $r->c, number_format((float) $r->s, 2, '.', '')])->all()],
                'mechanics' => ['title' => 'By mechanic', 'headers' => ['Mechanic', 'Assigned', 'Completed'], 'rows' => $byMech->map(fn ($r) => [$r->name ?: 'Unassigned', $r->c, $r->d])->all()],
            ],
        ];
    }

    public function customers(Carbon $from, Carbon $to): array
    {
        $customerIds = fn () => DB::table('users')->join('roles', 'roles.id', '=', 'users.role_id')->where('roles.slug', 'customer')->whereNull('users.deleted_at');
        $new = $customerIds()->whereBetween('users.created_at', [$from, $to])->get(['users.created_at', 'users.name', 'users.email']);
        $series = $this->series($new, $from, $to, 'created_at', null);
        $spenders = DB::table('orders')->join('users', 'users.id', '=', 'orders.user_id')
            ->whereBetween('orders.created_at', [$from, $to])->whereNotIn('orders.status', self::EXCLUDED_ORDER)
            ->selectRaw('users.name as name, users.email as email, count(*) as c, sum(orders.total) as s')
            ->groupBy('users.id', 'users.name', 'users.email')->orderByDesc('s')->limit(10)->get();

        return [
            'kpis' => ['New customers' => $new->count(), 'Total customers' => $customerIds()->count(), 'Top spender' => $spenders->first() ? money($spenders->first()->s) : '-'],
            'charts' => [
                ['title' => 'New registrations', 'type' => 'bar', 'labels' => array_keys($series), 'data' => array_column(array_values($series), 'count'), 'wide' => true],
                ['title' => 'Top spenders', 'type' => 'bar', 'labels' => $spenders->pluck('name')->all(), 'data' => $spenders->map(fn ($r) => (float) $r->s)->all()],
            ],
            'tables' => [
                'new' => ['title' => 'New customers', 'headers' => ['Name', 'Email', 'Registered'], 'rows' => $new->sortByDesc('created_at')->take(100)->map(fn ($r) => [$r->name, $r->email, Carbon::parse($r->created_at)->format('Y-m-d H:i')])->values()->all()],
                'spenders' => ['title' => 'Top spenders', 'headers' => ['Customer', 'Email', 'Orders', 'Total spent'], 'rows' => $spenders->map(fn ($r) => [$r->name, $r->email, $r->c, number_format((float) $r->s, 2, '.', '')])->all()],
            ],
        ];
    }

    public function inventory(): array
    {
        $default = (int) setting('low_stock_threshold', 5);
        $products = DB::table('products')->whereNull('deleted_at')->get(['name', 'sku', 'stock', 'price', 'discount_price', 'low_stock_threshold']);
        $bikes = DB::table('bikes')->whereNull('deleted_at')->get(['name', 'stock', 'price', 'discount_price']);
        $unit = fn ($r) => (float) ($r->discount_price && $r->discount_price > 0 ? $r->discount_price : $r->price);
        $pVal = $products->sum(fn ($r) => $unit($r) * max(0, (int) $r->stock));
        $bVal = $bikes->sum(fn ($r) => $unit($r) * max(0, (int) $r->stock));
        $low = $products->filter(fn ($r) => (int) $r->stock <= (int) ($r->low_stock_threshold ?: $default))->sortBy('stock');

        return [
            'kpis' => ['Parts stock value' => money($pVal), 'Bikes stock value' => money($bVal), 'Low-stock parts' => $low->count()],
            'charts' => [
                ['title' => 'Stock value split', 'type' => 'doughnut', 'labels' => ['Spare parts', 'Bikes'], 'data' => [round($pVal, 2), round($bVal, 2)]],
            ],
            'tables' => [
                'low_stock' => ['title' => 'Low stock parts', 'headers' => ['Part', 'SKU', 'Stock', 'Threshold'], 'rows' => $low->map(fn ($r) => [$r->name, $r->sku, $r->stock, $r->low_stock_threshold ?: $default])->values()->all()],
                'parts_value' => ['title' => 'Parts valuation', 'headers' => ['Part', 'SKU', 'Stock', 'Unit price', 'Value'], 'rows' => $products->map(fn ($r) => [$r->name, $r->sku, $r->stock, number_format($unit($r), 2, '.', ''), number_format($unit($r) * max(0, (int) $r->stock), 2, '.', '')])->all()],
                'bikes_value' => ['title' => 'Bikes valuation', 'headers' => ['Bike', 'Stock', 'Unit price', 'Value'], 'rows' => $bikes->map(fn ($r) => [$r->name, $r->stock, number_format($unit($r), 2, '.', ''), number_format($unit($r) * max(0, (int) $r->stock), 2, '.', '')])->all()],
            ],
        ];
    }
}
