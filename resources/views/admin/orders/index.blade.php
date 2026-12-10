@extends('layouts.admin')
@section('title', 'Orders')
@section('content')
<x-admin.page-header title="Orders" subtitle="Track, process and fulfil customer orders.">
    <x-slot:actions>
        @can('delivery.manage')<a href="{{ route('admin.delivery.index') }}" class="btn-ghost btn-sm"><i data-lucide="truck" class="h-4 w-4"></i>Delivery board</a>@endcan
    </x-slot:actions>
</x-admin.page-header>
@include('admin.orders._errors')

<x-admin.table :headers="['Order', 'Customer', 'Date', 'Items|right', 'Total|right', 'Payment', 'Status', '']" :empty="$orders->isEmpty()" empty-text="No orders match your filters.">
    <x-slot:toolbar>
        <form method="GET" class="grid w-full gap-3 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-8">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Order no, name, phone" class="field xl:col-span-2" aria-label="Search">
            <select name="status" class="field" aria-label="Status"><option value="">All statuses</option>@foreach ($statuses as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select>
            <select name="payment_status" class="field" aria-label="Payment status"><option value="">All payments</option>@foreach ($paymentStatuses as $k => $v)<option value="{{ $k }}" @selected(request('payment_status') === $k)>{{ $v }}</option>@endforeach</select>
            <select name="method" class="field" aria-label="Method"><option value="">All methods</option>@foreach ($methods as $k => $v)<option value="{{ $k }}" @selected(request('method') === $k)>{{ $v }}</option>@endforeach</select>
            <select name="zone" class="field" aria-label="Zone"><option value="">All zones</option><option value="dhaka" @selected(request('zone') === 'dhaka')>Dhaka</option><option value="outside" @selected(request('zone') === 'outside')>Outside Dhaka</option></select>
            <input type="date" name="from" value="{{ request('from') }}" class="field" aria-label="From date">
            <input type="date" name="to" value="{{ request('to') }}" class="field" aria-label="To date">
            <div class="flex gap-2 sm:col-span-2 lg:col-span-4 xl:col-span-8"><button class="btn-primary btn-sm">Filter</button><a href="{{ route('admin.orders.index') }}" class="btn-ghost btn-sm">Reset</a></div>
        </form>
    </x-slot:toolbar>
    @foreach ($orders as $o)
        <tr>
            <td><a href="{{ route('admin.orders.show', $o) }}" class="font-semibold text-white hover:text-brand-500">{{ $o->order_no }}</a><div class="text-xs text-muted">{{ $o->delivery_zone === 'dhaka' ? 'Dhaka' : 'Outside Dhaka' }}</div></td>
            <td>{{ $o->name }}<div class="text-xs text-muted">{{ $o->phone }}</div></td>
            <td class="whitespace-nowrap text-muted">{{ optional($o->placed_at)->format('d M Y, H:i') }}</td>
            <td class="text-right">{{ $o->items_count }}</td>
            <td class="text-right font-semibold">{{ money($o->total) }}</td>
            <td><x-status-badge :status="$o->payment_status" /><div class="mt-1 text-xs text-muted">{{ $o->payment_method?->label() }}</div></td>
            <td><x-status-badge :status="$o->status" /></td>
            <td class="text-right"><a href="{{ route('admin.orders.show', $o) }}" class="btn-dark btn-sm">View</a></td>
        </tr>
    @endforeach
    <x-slot:footer>{{ $orders->links() }}</x-slot:footer>
</x-admin.table>
@endsection
