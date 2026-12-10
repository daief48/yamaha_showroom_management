@extends('layouts.admin')
@section('title', 'Inventory')
@section('content')
@php $isBikes = $tab === 'bikes'; @endphp
<x-admin.page-header title="Inventory" subtitle="Stock levels for spare parts and bikes. Every change is written to the ledger.">
    <x-slot:actions><a href="{{ route('admin.inventory.transactions') }}" class="btn-ghost btn-sm"><i data-lucide="scroll-text" class="h-4 w-4"></i>Transaction ledger</a></x-slot:actions>
</x-admin.page-header>

<div class="mb-5 flex flex-wrap items-center gap-2">
    <a href="{{ route('admin.inventory.index', ['tab' => 'parts']) }}" class="rounded-xl px-4 py-2 text-sm font-semibold {{ ! $isBikes ? 'bg-brand-500 text-white' : 'bg-white/5 text-muted hover:text-white' }}">Spare parts @if ($counts['parts_low'] + $counts['parts_out'])<span class="ml-1 rounded-full bg-black/30 px-2 text-xs">{{ $counts['parts_low'] + $counts['parts_out'] }}</span>@endif</a>
    <a href="{{ route('admin.inventory.index', ['tab' => 'bikes']) }}" class="rounded-xl px-4 py-2 text-sm font-semibold {{ $isBikes ? 'bg-brand-500 text-white' : 'bg-white/5 text-muted hover:text-white' }}">Bikes @if ($counts['bikes_low'] + $counts['bikes_out'])<span class="ml-1 rounded-full bg-black/30 px-2 text-xs">{{ $counts['bikes_low'] + $counts['bikes_out'] }}</span>@endif</a>
</div>

<div x-data="{ adj: { type: 'product', id: 0, name: '', stock: 0, action: 'add' }, base: '{{ url('/admin/inventory') }}' }">
<x-admin.table :headers="[$isBikes ? 'Bike' : 'Part', $isBikes ? 'Brand' : 'Category', 'Stock', $isBikes ? '' : 'Threshold', 'Level', '']" :empty="$items->isEmpty()" empty-text="No items match your filters.">
    <x-slot:toolbar>
        <form method="GET" class="flex w-full flex-wrap items-center gap-3">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Search name or SKU…" class="field !w-60">
            <select name="filter" class="field !w-40"><option value="">All levels</option><option value="low" @selected(request('filter') === 'low')>Low stock</option><option value="out" @selected(request('filter') === 'out')>Out of stock</option></select>
            <button class="btn-dark btn-sm">Filter</button>
            @if (request()->hasAny(['q', 'filter']))<a href="{{ route('admin.inventory.index', ['tab' => $tab]) }}" class="text-xs text-muted hover:text-white">Reset</a>@endif
        </form>
    </x-slot:toolbar>
    @foreach ($items as $item)
        @php
            $low = $isBikes ? $item->stock === 1 : ($item->stock > 0 && $item->is_low_stock);
            $type = $isBikes ? 'bike' : 'product';
        @endphp
        <tr>
            <td><div class="flex items-center gap-3"><img src="{{ $item->thumbnail_url }}" alt="" class="h-10 w-12 rounded-lg object-cover" loading="lazy"><div class="min-w-0"><span class="block truncate font-medium">{{ $item->name }}</span><span class="text-xs text-muted">{{ $item->sku ?: '—' }}</span></div></div></td>
            <td class="text-muted">{{ $isBikes ? ($item->brand?->name ?? '—') : ($item->category?->name ?? '—') }}</td>
            <td class="font-display text-lg font-semibold">{{ $item->stock }}</td>
            <td class="text-muted">{{ $isBikes ? '' : $item->low_stock_threshold }}</td>
            <td>@if ($item->stock === 0)<x-badge color="red">Out of stock</x-badge>@elseif ($low)<x-badge color="amber">Low stock</x-badge>@else<x-badge color="green">Healthy</x-badge>@endif</td>
            <td class="text-right"><button type="button" class="btn-dark btn-sm" @click="adj = { type: '{{ $type }}', id: {{ $item->id }}, name: @js($item->name), stock: {{ $item->stock }}, action: 'add' }; $dispatch('open-modal', 'adjust-stock')"><i data-lucide="sliders-horizontal" class="h-4 w-4"></i>Adjust</button></td>
        </tr>
    @endforeach
    <x-slot:footer><x-pagination :paginator="$items" /></x-slot:footer>
</x-admin.table>

<x-modal name="adjust-stock" title="Adjust stock" max="max-w-md">
    <form method="POST" :action="`${base}/${adj.type}/${adj.id}/adjust`" class="space-y-4">
        @csrf
        <p class="text-sm"><span class="font-semibold" x-text="adj.name"></span><br><span class="text-muted">Current stock: <span x-text="adj.stock"></span></span></p>
        <div>
            <x-label>Action</x-label>
            <div class="grid grid-cols-3 gap-2 text-sm">
                <label class="cursor-pointer rounded-xl border border-white/10 px-3 py-2 text-center" :class="adj.action==='add' && 'border-brand-500 bg-brand-500/10'"><input type="radio" name="action" value="add" x-model="adj.action" class="sr-only">Add stock</label>
                <label class="cursor-pointer rounded-xl border border-white/10 px-3 py-2 text-center" :class="adj.action==='remove' && 'border-brand-500 bg-brand-500/10'"><input type="radio" name="action" value="remove" x-model="adj.action" class="sr-only">Remove</label>
                <label class="cursor-pointer rounded-xl border border-white/10 px-3 py-2 text-center" :class="adj.action==='set' && 'border-brand-500 bg-brand-500/10'"><input type="radio" name="action" value="set" x-model="adj.action" class="sr-only">Set exact</label>
            </div>
        </div>
        <div><x-label for="adj-qty"><span x-text="adj.action==='set' ? 'New stock level' : 'Quantity'"></span></x-label><input id="adj-qty" type="number" name="quantity" min="0" max="1000000" required class="field" value="1"></div>
        <div><x-label for="adj-note">Note</x-label><input id="adj-note" type="text" name="note" maxlength="255" class="field" placeholder="e.g. Supplier invoice #1024"></div>
        <div class="flex justify-end gap-3 pt-2"><button type="button" class="btn-ghost" @click="$dispatch('close-modal','adjust-stock')">Cancel</button><button type="submit" class="btn-primary">Apply</button></div>
    </form>
</x-modal>
</div>
@endsection
