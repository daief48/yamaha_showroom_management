@extends('layouts.admin')
@section('title', 'Delivery')
@section('content')
<x-admin.page-header title="Delivery" subtitle="Ship orders in bulk and configure delivery charges." />
@include('admin.orders._errors')

<div class="grid gap-6 xl:grid-cols-[1fr_340px]">
    <form method="POST" action="{{ route('admin.delivery.bulk') }}" class="space-y-6" x-data="{ all: {}, toggle(zone, on) { document.querySelectorAll('[data-zone=' + zone + '] input[type=checkbox][name=\'orders[]\']').forEach(c => c.checked = on) } }">
        @csrf
        @foreach ($zones as $key => $zone)
            <div class="admin-card overflow-hidden" data-zone="{{ $key }}">
                <div class="flex items-center justify-between border-b border-white/8 px-5 py-4">
                    <h2 class="font-display font-semibold">{{ $zone['label'] }} <span class="ml-2 text-sm text-muted">{{ $zone['orders']->count() }} order(s)</span></h2>
                    @if ($zone['orders']->isNotEmpty())<button type="button" class="text-xs text-brand-500 hover:underline" @click="toggle('{{ $key }}', true)">Select all</button>@endif
                </div>
                @forelse ($zone['orders'] as $o)
                    <div class="flex flex-wrap items-center gap-3 border-b border-white/5 px-5 py-3 text-sm last:border-0">
                        <input type="checkbox" name="orders[]" value="{{ $o->id }}" class="h-4 w-4 accent-red-600" aria-label="Select {{ $o->order_no }}">
                        <div class="min-w-[180px] flex-1"><a href="{{ route('admin.orders.show', $o) }}" class="font-semibold hover:text-brand-500">{{ $o->order_no }}</a><div class="text-xs text-muted">{{ $o->name }} · {{ $o->phone }} · {{ $o->district }}</div></div>
                        <x-status-badge :status="$o->status" />
                        @if ($o->status->value === 'shipped')
                            <span class="font-mono text-xs text-muted">{{ $o->tracking_no }}</span>
                        @elseif ($o->status->value === 'processing')
                            <input type="text" name="tracking[{{ $o->id }}]" placeholder="Tracking no" class="field !w-44 !py-2" maxlength="100" aria-label="Tracking for {{ $o->order_no }}">
                        @else
                            <span class="text-xs text-muted">Mark as Processing first</span>
                        @endif
                    </div>
                @empty
                    <p class="px-5 py-8 text-center text-sm text-muted">No orders awaiting delivery in this zone.</p>
                @endforelse
            </div>
        @endforeach
        <div class="admin-card flex flex-wrap items-center gap-3 p-4">
            <span class="text-sm text-muted">With selected:</span>
            <button name="action" value="ship" class="btn-primary btn-sm"><i data-lucide="truck" class="h-4 w-4"></i>Assign tracking &amp; mark shipped</button>
            <button name="action" value="deliver" class="btn-ghost btn-sm" onclick="return confirm('Mark selected shipped orders as delivered?')"><i data-lucide="package-check" class="h-4 w-4"></i>Mark delivered</button>
        </div>
    </form>

    <form method="POST" action="{{ route('admin.delivery.settings') }}" class="admin-card h-fit space-y-4 p-5">
        @csrf @method('PUT')
        <h2 class="font-display font-semibold">Delivery charges</h2>
        <x-input name="delivery_charge_dhaka" type="number" step="0.01" min="0" label="Inside Dhaka (BDT)" :value="$settings['delivery_charge_dhaka']" required />
        <x-input name="delivery_charge_outside" type="number" step="0.01" min="0" label="Outside Dhaka (BDT)" :value="$settings['delivery_charge_outside']" required />
        <x-input name="free_delivery_threshold" type="number" step="0.01" min="0" label="Free delivery above (BDT)" :value="$settings['free_delivery_threshold']" hint="Leave blank or 0 to disable." />
        <button class="btn-primary btn-sm btn-block">Save charges</button>
    </form>
</div>
@endsection
