@extends('layouts.admin')
@section('title', 'Bikes')
@section('content')
<x-admin.page-header title="Bikes" subtitle="Manage the showroom catalog.">
    <x-slot:actions><a href="{{ route('admin.bikes.create') }}" class="btn-primary btn-sm"><i data-lucide="plus" class="h-4 w-4"></i>Add bike</a></x-slot:actions>
</x-admin.page-header>

<x-admin.table :headers="['Bike', 'Category', 'Condition', 'Price|right', 'Stock', 'Status', '']" :empty="$bikes->isEmpty()" empty-text="No bikes match your filters.">
    <x-slot:toolbar>
        <form method="GET" class="flex w-full flex-wrap items-center gap-3">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Search name, SKU, brand…" class="field !w-60">
            <select name="brand" class="field !w-40"><option value="">All brands</option>@foreach ($brands as $b)<option value="{{ $b->id }}" @selected(request('brand') == $b->id)>{{ $b->name }}</option>@endforeach</select>
            <select name="category" class="field !w-44"><option value="">All categories</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>@endforeach</select>
            <select name="condition" class="field !w-36"><option value="">Any condition</option>@foreach (\App\Enums\BikeCondition::options() as $k => $l)<option value="{{ $k }}" @selected(request('condition') === $k)>{{ $l }}</option>@endforeach</select>
            <select name="stock" class="field !w-36"><option value="">Any stock</option><option value="in" @selected(request('stock') === 'in')>In stock</option><option value="low" @selected(request('stock') === 'low')>Last unit</option><option value="out" @selected(request('stock') === 'out')>Out of stock</option></select>
            <select name="status" class="field !w-32"><option value="">Any status</option><option value="active" @selected(request('status') === 'active')>Active</option><option value="inactive" @selected(request('status') === 'inactive')>Inactive</option></select>
            <button class="btn-dark btn-sm">Filter</button>
            @if (request()->hasAny(['q', 'brand', 'category', 'condition', 'stock', 'status']))<a href="{{ route('admin.bikes.index') }}" class="text-xs text-muted hover:text-white">Reset</a>@endif
        </form>
    </x-slot:toolbar>
    @foreach ($bikes as $bike)
        <tr>
            <td><div class="flex items-center gap-3"><img src="{{ $bike->thumbnail_url }}" alt="" class="h-12 w-16 rounded-lg object-cover" loading="lazy"><div class="min-w-0"><a href="{{ route('admin.bikes.edit', $bike) }}" class="block truncate font-medium hover:text-brand-400">{{ $bike->name }}</a><span class="text-xs text-muted">{{ $bike->brand?->name }}@if ($bike->sku) · {{ $bike->sku }}@endif</span></div></div></td>
            <td class="text-muted">{{ $bike->category?->name ?? '—' }}</td>
            <td><x-status-badge :status="$bike->condition" /></td>
            <td class="text-right">@if ($bike->has_discount)<span class="font-semibold">{{ money($bike->discount_price) }}</span><div class="text-xs text-muted line-through">{{ money($bike->price) }}</div>@else<span class="font-semibold">{{ money($bike->price) }}</span>@endif</td>
            <td><x-badge :color="$bike->stock === 0 ? 'red' : ($bike->stock <= 1 ? 'amber' : 'green')">{{ $bike->stock }}</x-badge></td>
            <td><x-status-badge :status="$bike->is_active ? 'active' : 'inactive'" /></td>
            <td><div class="flex justify-end gap-1">
                <a href="{{ route('admin.bikes.edit', $bike) }}" class="flex h-9 w-9 items-center justify-center rounded-lg text-muted hover:bg-white/5 hover:text-white" aria-label="Edit"><i data-lucide="pencil" class="h-4 w-4"></i></a>
                <x-admin.confirm-delete :action="route('admin.bikes.destroy', $bike)" title="Delete {{ $bike->name }}?" text="The bike is archived and removed from the storefront. Existing bookings keep their history." icon-only />
            </div></td>
        </tr>
    @endforeach
    <x-slot:footer><x-pagination :paginator="$bikes" /></x-slot:footer>
</x-admin.table>
@endsection
