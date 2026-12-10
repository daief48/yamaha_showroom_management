@extends('layouts.admin')
@section('title', 'Dashboard')
@section('content')
@php
    $s = $d['stats'];
    $user = auth()->user();
    $chartMonthly = ['type' => 'bar', 'labels' => array_column($d['monthly'], 'label'), 'datasets' => [['label' => 'Revenue (৳)', 'data' => array_column($d['monthly'], 'revenue')]]];
    $chartSplit = ['type' => 'doughnut', 'labels' => ['Orders', 'Services'], 'datasets' => [['label' => 'Revenue', 'data' => [$s['order_revenue'], $s['service_revenue']]]]];
    $chartDaily = ['type' => 'line', 'labels' => array_column($d['daily'], 'label'), 'datasets' => [['label' => 'Orders (৳)', 'data' => array_column($d['daily'], 'orders')], ['label' => 'Services (৳)', 'data' => array_column($d['daily'], 'services')]]];
    $cards = [
        ['Total revenue', $s['total_revenue'], 'wallet', '৳', 'Orders '.money($s['order_revenue']).' · Services '.money($s['service_revenue']), null],
        ['Total orders', $s['orders'], 'shopping-bag', '', 'All time', $user->hasPermission('orders.manage') ? route('admin.orders.index') : null],
        ['Pending orders', $s['pending_orders'], 'clock', '', 'Awaiting confirmation', $user->hasPermission('orders.manage') ? route('admin.orders.index', ['status' => 'pending']) : null],
        ['Pending services', $s['pending_services'], 'wrench', '', 'Service bookings to review', $user->hasPermission('bookings.manage') ? route('admin.service-bookings.index') : null],
        ['Bikes', $s['bikes'], 'bike', '', 'In catalog', $user->hasPermission('bikes.manage') ? route('admin.bikes.index') : null],
        ['Spare parts', $s['parts'], 'cog', '', 'In catalog', $user->hasPermission('parts.manage') ? route('admin.products.index') : null],
        ['Customers', $s['customers'], 'users', '', 'Registered', $user->hasPermission('customers.manage') ? route('admin.customers.index') : null],
    ];
@endphp
<x-admin.page-header title="Dashboard" subtitle="Showroom performance at a glance — refreshed every minute." />

<div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4" data-reveal-group>
    @foreach ($cards as [$label, $value, $icon, $prefix, $hint, $href])
        @php $tag = $href ? 'a' : 'div'; @endphp
        <{{ $tag }} @if($href) href="{{ $href }}" @endif class="admin-card group relative block overflow-hidden p-5 transition hover:border-white/20 {{ $loop->first ? 'sm:col-span-2' : '' }}">
            <div class="pointer-events-none absolute -right-8 -top-8 h-28 w-28 rounded-full bg-brand-500/10 blur-2xl transition group-hover:bg-brand-500/20"></div>
            <div class="flex items-start justify-between">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-muted">{{ $label }}</p>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-white/5 text-brand-400"><i data-lucide="{{ $icon }}" class="h-[18px] w-[18px]"></i></span>
            </div>
            <p class="mt-4 font-display text-3xl font-bold tracking-tight"><span data-counter="{{ round($value) }}" @if($prefix) data-prefix="{{ $prefix }}" @endif>{{ $prefix }}{{ number_format($value) }}</span></p>
            <p class="mt-2 text-xs text-muted">{{ $hint }}</p>
        </{{ $tag }}>
    @endforeach
</div>

<div class="mt-8 grid gap-6 xl:grid-cols-3">
    <section class="admin-card p-6 xl:col-span-2">
        <div class="mb-4 flex items-center justify-between"><h2 class="font-display text-lg font-semibold">Monthly sales</h2><span class="text-xs text-muted">Paid orders · last 12 months</span></div>
        <div class="h-72"><canvas data-chart='{{ json_encode($chartMonthly) }}'></canvas></div>
    </section>
    <section class="admin-card p-6">
        <div class="mb-4 flex items-center justify-between"><h2 class="font-display text-lg font-semibold">Revenue split</h2><span class="text-xs text-muted">Orders vs services</span></div>
        @if ($s['total_revenue'] > 0)
            <div class="h-72"><canvas data-chart='{{ json_encode($chartSplit) }}'></canvas></div>
        @else
            <x-empty-state icon="pie-chart" title="No revenue yet" text="Paid orders and completed services will show up here." />
        @endif
    </section>
</div>

<section class="admin-card mt-6 p-6">
    <div class="mb-4 flex items-center justify-between"><h2 class="font-display text-lg font-semibold">Revenue — last 30 days</h2><span class="text-xs text-muted">Orders &amp; services</span></div>
    <div class="h-64"><canvas data-chart='{{ json_encode($chartDaily) }}'></canvas></div>
</section>

<div class="mt-6 grid gap-6 xl:grid-cols-3">
    <div class="xl:col-span-2">
        <x-admin.table :headers="['Order', 'Customer', 'Total|right', 'Status', 'Payment']" :empty="$d['recent_orders']->isEmpty()" empty-text="No orders yet.">
            <x-slot:toolbar><h2 class="font-display text-lg font-semibold">Recent orders</h2>@if ($user->hasPermission('orders.manage'))<a href="{{ route('admin.orders.index') }}" class="ml-auto text-xs font-semibold text-brand-400 hover:underline">View all</a>@endif</x-slot:toolbar>
            @foreach ($d['recent_orders'] as $o)
                <tr>
                    <td class="font-medium">@if ($user->hasPermission('orders.manage'))<a class="hover:text-brand-400" href="{{ route('admin.orders.show', $o) }}">{{ $o->order_no }}</a>@else{{ $o->order_no }}@endif<div class="text-xs text-muted">{{ $o->created_at?->diffForHumans() }}</div></td>
                    <td>{{ $o->user?->name ?? $o->name }}</td>
                    <td class="text-right font-semibold">{{ money($o->total) }}</td>
                    <td><x-status-badge :status="$o->status" /></td>
                    <td><x-status-badge :status="$o->payment_status" /></td>
                </tr>
            @endforeach
        </x-admin.table>
    </div>

    <section class="admin-card p-6">
        <h2 class="mb-4 font-display text-lg font-semibold">Customer activity</h2>
        @forelse ($d['activity'] as $a)
            <div class="flex gap-3 border-b border-white/5 py-3 last:border-0">
                <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/5 text-brand-400"><i data-lucide="{{ $a['icon'] }}" class="h-4 w-4"></i></span>
                <div class="min-w-0"><p class="text-sm">{{ $a['text'] }}</p><p class="text-xs text-muted">{{ $a['at']?->diffForHumans() }}</p></div>
            </div>
        @empty
            <x-empty-state icon="activity" title="No activity yet" text="New customers, orders, bookings and reviews appear here." />
        @endforelse
    </section>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-2">
    <section class="admin-card p-6">
        <h2 class="mb-4 font-display text-lg font-semibold">Top bikes</h2>
        @forelse ($d['top_bikes'] as $b)
            <div class="flex items-center gap-3 border-b border-white/5 py-3 last:border-0">
                <img src="{{ $b->thumbnail_url }}" alt="" class="h-12 w-16 rounded-lg object-cover" loading="lazy">
                <div class="min-w-0 flex-1"><p class="truncate text-sm font-medium">{{ $b->name }}</p><p class="text-xs text-muted">{{ number_format($b->views) }} views</p></div>
                <span class="text-sm font-semibold">{{ $b->bookings_count }} <span class="text-xs font-normal text-muted">bookings</span></span>
            </div>
        @empty
            <p class="py-8 text-center text-sm text-muted">No bikes yet.</p>
        @endforelse
    </section>
    <section class="admin-card p-6">
        <h2 class="mb-4 font-display text-lg font-semibold">Best-selling spare parts</h2>
        @forelse ($d['top_parts'] as $p)
            <div class="flex items-center gap-3 border-b border-white/5 py-3 last:border-0">
                <div class="min-w-0 flex-1"><p class="truncate text-sm font-medium">{{ $p->name }}</p><p class="text-xs text-muted">{{ $p->sku }}</p></div>
                <div class="text-right"><p class="text-sm font-semibold">{{ number_format($p->sold) }} sold</p><p class="text-xs text-muted">{{ money($p->revenue) }}</p></div>
            </div>
        @empty
            <p class="py-8 text-center text-sm text-muted">No part sales yet.</p>
        @endforelse
    </section>
</div>

@if ($user->hasPermission('inventory.manage'))
<section class="admin-card mt-6 p-6">
    <div class="mb-4 flex items-center justify-between"><h2 class="font-display text-lg font-semibold">Low-stock alerts</h2><a href="{{ route('admin.inventory.index', ['filter' => 'low']) }}" class="text-xs font-semibold text-brand-400 hover:underline">Manage inventory</a></div>
    @if ($d['low_parts']->isEmpty() && $d['low_bikes']->isEmpty())
        <p class="py-6 text-center text-sm text-muted"><i data-lucide="check-circle-2" class="mx-auto mb-2 h-6 w-6 text-emerald-400"></i>All stock levels are healthy.</p>
    @else
        <div class="grid gap-x-10 md:grid-cols-2">
            @foreach ($d['low_parts'] as $p)
                <div class="flex items-center justify-between gap-3 border-b border-white/5 py-3"><div class="min-w-0"><p class="truncate text-sm font-medium">{{ $p->name }}</p><p class="text-xs text-muted">Part · {{ $p->sku }}</p></div>
                    <div class="flex items-center gap-3"><x-badge :color="$p->stock === 0 ? 'red' : 'amber'">{{ $p->stock }} left</x-badge><a class="btn-dark btn-sm" href="{{ route('admin.inventory.index', ['q' => $p->sku]) }}">Adjust</a></div></div>
            @endforeach
            @foreach ($d['low_bikes'] as $b)
                <div class="flex items-center justify-between gap-3 border-b border-white/5 py-3"><div class="min-w-0"><p class="truncate text-sm font-medium">{{ $b->name }}</p><p class="text-xs text-muted">Bike</p></div>
                    <div class="flex items-center gap-3"><x-badge :color="$b->stock === 0 ? 'red' : 'amber'">{{ $b->stock }} left</x-badge><a class="btn-dark btn-sm" href="{{ route('admin.inventory.index', ['tab' => 'bikes', 'q' => $b->name]) }}">Adjust</a></div></div>
            @endforeach
        </div>
    @endif
</section>
@endif
@endsection
