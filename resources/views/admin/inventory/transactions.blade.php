@extends('layouts.admin')
@section('title', 'Inventory ledger')
@section('content')
<x-admin.page-header title="Inventory ledger" subtitle="Every stock movement, newest first.">
    <x-slot:actions>
        <a href="{{ route('admin.inventory.index') }}" class="btn-ghost btn-sm"><i data-lucide="arrow-left" class="h-4 w-4"></i>Stock levels</a>
        <a href="{{ route('admin.inventory.export', request()->query()) }}" class="btn-primary btn-sm" data-no-transition><i data-lucide="download" class="h-4 w-4"></i>Export CSV</a>
    </x-slot:actions>
</x-admin.page-header>
<x-admin.table :headers="['Date', 'Item', 'Type', 'Qty|right', 'Balance|right', 'Reference / note', 'User']" :empty="$transactions->isEmpty()" empty-text="No transactions match your filters.">
    <x-slot:toolbar>
        <form method="GET" class="flex w-full flex-wrap items-center gap-3">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Item or reference…" class="field !w-52">
            <select name="item_type" class="field !w-36"><option value="">Bikes &amp; parts</option><option value="product" @selected(request('item_type') === 'product')>Parts</option><option value="bike" @selected(request('item_type') === 'bike')>Bikes</option></select>
            <select name="type" class="field !w-44"><option value="">All types</option>@foreach ($types as $k => $l)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $l }}</option>@endforeach</select>
            <input type="date" name="from" value="{{ request('from') }}" class="field !w-40" aria-label="From date">
            <input type="date" name="to" value="{{ request('to') }}" class="field !w-40" aria-label="To date">
            <button class="btn-dark btn-sm">Filter</button>
            @if (request()->hasAny(['q', 'item_type', 'type', 'from', 'to', 'item_id']))<a href="{{ route('admin.inventory.transactions') }}" class="text-xs text-muted hover:text-white">Reset</a>@endif
        </form>
    </x-slot:toolbar>
    @foreach ($transactions as $t)
        <tr>
            <td class="whitespace-nowrap text-muted">{{ $t->created_at?->format('d M Y, H:i') }}</td>
            <td><span class="font-medium">{{ $t->inventoriable?->name ?? 'Deleted item' }}</span><div class="text-xs capitalize text-muted">{{ $t->inventoriable_type === 'bike' ? 'Bike' : 'Part' }}{{ $t->inventoriable?->sku ? ' · '.$t->inventoriable->sku : '' }}</div></td>
            <td><x-status-badge :status="$t->type" /></td>
            <td class="text-right font-semibold {{ $t->quantity < 0 ? 'text-red-400' : 'text-emerald-400' }}">{{ $t->quantity > 0 ? '+' : '' }}{{ $t->quantity }}</td>
            <td class="text-right">{{ $t->balance_after }}</td>
            <td class="max-w-xs text-muted"><span class="line-clamp-2">{{ $t->reference }}{{ $t->reference && $t->note ? ' — ' : '' }}{{ $t->note }}</span></td>
            <td class="text-muted">{{ $t->user?->name ?? 'System' }}</td>
        </tr>
    @endforeach
    <x-slot:footer><x-pagination :paginator="$transactions" /></x-slot:footer>
</x-admin.table>
@endsection
