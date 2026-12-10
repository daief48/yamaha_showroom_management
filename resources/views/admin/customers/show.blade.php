@extends('layouts.admin')
@section('title', $customer->name)
@section('content')
<x-admin.page-header :title="$customer->name" :subtitle="$customer->email.' · '.($customer->phone ?: 'no phone')">
    <x-slot:actions>
        <x-status-badge :status="$customer->is_active ? 'active' : 'inactive'" />
        <a href="{{ route('admin.customers.edit', $customer) }}" class="btn-ghost btn-sm">Edit</a>
        @if ($customer->id !== auth()->id())
            <form method="POST" action="{{ route('admin.customers.toggle', $customer) }}" onsubmit="return confirm('{{ $customer->is_active ? 'Deactivate this customer? They will not be able to log in.' : 'Reactivate this customer?' }}')">@csrf
                <button class="btn-dark btn-sm {{ $customer->is_active ? '!text-red-400' : '' }}">{{ $customer->is_active ? 'Deactivate' : 'Activate' }}</button></form>
        @endif
        <a href="{{ route('admin.customers.index') }}" class="btn-dark btn-sm">Back</a>
    </x-slot:actions>
</x-admin.page-header>
@include('admin.orders._errors')
<div class="mb-6 grid gap-4 sm:grid-cols-3">
    <x-admin.stat-card label="Total spend" :value="money($totalSpend)" icon="wallet" />
    <x-admin.stat-card label="Orders" :value="$orderCount" icon="shopping-bag" />
    <x-admin.stat-card label="Joined" :value="$customer->created_at->format('d M Y')" icon="calendar" />
</div>
<div class="grid gap-6 lg:grid-cols-2">
    <div class="admin-card overflow-hidden"><div class="border-b border-white/8 px-5 py-4 font-display font-semibold">Recent orders</div>
        @forelse ($orders as $o)<div class="flex items-center justify-between border-b border-white/5 px-5 py-3 text-sm last:border-0"><div>@can('orders.manage')<a href="{{ route('admin.orders.show', $o) }}" class="font-semibold hover:text-brand-500">{{ $o->order_no }}</a>@else<span class="font-semibold">{{ $o->order_no }}</span>@endcan<div class="text-xs text-muted">{{ optional($o->placed_at)->format('d M Y') }} · {{ money($o->total) }}</div></div><x-status-badge :status="$o->status" /></div>
        @empty<p class="px-5 py-8 text-center text-sm text-muted">No orders yet.</p>@endforelse</div>
    <div class="admin-card overflow-hidden"><div class="border-b border-white/8 px-5 py-4 font-display font-semibold">Service bookings</div>
        @forelse ($bookings as $b)<div class="flex items-center justify-between border-b border-white/5 px-5 py-3 text-sm last:border-0"><div>@can('bookings.manage')<a href="{{ route('admin.service-bookings.show', $b) }}" class="font-semibold hover:text-brand-500">{{ $b->booking_no }}</a>@else<span class="font-semibold">{{ $b->booking_no }}</span>@endcan<div class="text-xs text-muted">{{ $b->service?->name }} · {{ $b->scheduled_date->format('d M Y') }}</div></div><x-status-badge :status="$b->service_status" /></div>
        @empty<p class="px-5 py-8 text-center text-sm text-muted">No bookings yet.</p>@endforelse</div>
    <div class="admin-card overflow-hidden"><div class="border-b border-white/8 px-5 py-4 font-display font-semibold">Garage</div>
        @forelse ($bikes as $b)<div class="flex items-center justify-between border-b border-white/5 px-5 py-3 text-sm last:border-0"><div><span class="font-semibold">{{ $b->display_name }}</span><div class="text-xs text-muted">{{ $b->reg_no ?: 'No registration' }}</div></div>@can('garage.manage')<a href="{{ route('admin.garage.show', $b) }}" class="btn-dark btn-sm">View</a>@endcan</div>
        @empty<p class="px-5 py-8 text-center text-sm text-muted">No bikes in garage.</p>@endforelse</div>
    <div class="admin-card overflow-hidden"><div class="border-b border-white/8 px-5 py-4 font-display font-semibold">Addresses</div>
        @forelse ($customer->addresses as $a)<div class="border-b border-white/5 px-5 py-3 text-sm last:border-0"><span class="font-semibold">{{ $a->label }}</span> @if($a->is_default)<x-badge color="green">Default</x-badge>@endif<div class="text-xs text-muted">{{ $a->name }} · {{ $a->phone }} · {{ $a->address_line }}, {{ $a->city }}</div></div>
        @empty<p class="px-5 py-8 text-center text-sm text-muted">No saved addresses.</p>@endforelse</div>
</div>
@endsection
