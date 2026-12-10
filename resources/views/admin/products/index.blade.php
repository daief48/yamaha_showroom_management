@extends('layouts.admin')
@section('title', 'Spare parts')
@section('content')
<x-admin.page-header title="Spare parts" subtitle="Manage parts, pricing and stock.">
    <x-slot:actions><a href="{{ route('admin.products.create') }}" class="btn-primary btn-sm"><i data-lucide="plus" class="h-4 w-4"></i>Add part</a></x-slot:actions>
</x-admin.page-header>
<x-admin.table :headers="['Part', 'Category', 'Price|right', 'Stock', 'Status', '']" :empty="$products->isEmpty()" empty-text="No parts match your filters.">
    <x-slot:toolbar>
        <form method="GET" class="flex w-full flex-wrap items-center gap-3">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Search name or SKU…" class="field !w-60">
            <select name="category" class="field !w-44"><option value="">All categories</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>@endforeach</select>
            <select name="brand" class="field !w-40"><option value="">All brands</option>@foreach ($brands as $b)<option value="{{ $b->id }}" @selected(request('brand') == $b->id)>{{ $b->name }}</option>@endforeach</select>
            <select name="stock" class="field !w-36"><option value="">Any stock</option><option value="in" @selected(request('stock') === 'in')>In stock</option><option value="low" @selected(request('stock') === 'low')>Low stock</option><option value="out" @selected(request('stock') === 'out')>Out of stock</option></select>
            <select name="status" class="field !w-32"><option value="">Any status</option><option value="active" @selected(request('status') === 'active')>Active</option><option value="inactive" @selected(request('status') === 'inactive')>Inactive</option></select>
            <button class="btn-dark btn-sm">Filter</button>
            @if (request()->hasAny(['q', 'category', 'brand', 'stock', 'status']))<a href="{{ route('admin.products.index') }}" class="text-xs text-muted hover:text-white">Reset</a>@endif
        </form>
    </x-slot:toolbar>
    @foreach ($products as $p)
        <tr>
            <td><div class="flex items-center gap-3"><img src="{{ $p->thumbnail_url }}" alt="" class="h-12 w-12 rounded-lg object-cover" loading="lazy"><div class="min-w-0"><a href="{{ route('admin.products.edit', $p) }}" class="block truncate font-medium hover:text-brand-400">{{ $p->name }}</a><span class="text-xs text-muted">{{ $p->sku }}@if ($p->brand) · {{ $p->brand->name }}@endif</span></div></div></td>
            <td class="text-muted">{{ $p->category?->name ?? '—' }}</td>
            <td class="text-right">@if ($p->has_discount)<span class="font-semibold">{{ money($p->discount_price) }}</span><div class="text-xs text-muted line-through">{{ money($p->price) }}</div>@else<span class="font-semibold">{{ money($p->price) }}</span>@endif</td>
            <td><x-badge :color="$p->stock === 0 ? 'red' : ($p->is_low_stock ? 'amber' : 'green')">{{ $p->stock }}</x-badge></td>
            <td><x-status-badge :status="$p->is_active ? 'active' : 'inactive'" /></td>
            <td><div class="flex justify-end gap-1">
                <a href="{{ route('admin.products.edit', $p) }}" class="flex h-9 w-9 items-center justify-center rounded-lg text-muted hover:bg-white/5 hover:text-white" aria-label="Edit"><i data-lucide="pencil" class="h-4 w-4"></i></a>
                <x-admin.confirm-delete :action="route('admin.products.destroy', $p)" title="Delete {{ $p->name }}?" text="The part is archived and removed from the storefront. Past orders keep their history." icon-only />
            </div></td>
        </tr>
    @endforeach
    <x-slot:footer><x-pagination :paginator="$products" /></x-slot:footer>
</x-admin.table>
@endsection
