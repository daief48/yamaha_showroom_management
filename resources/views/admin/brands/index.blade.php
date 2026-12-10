@extends('layouts.admin')
@section('title', 'Brands')
@section('content')
<x-admin.page-header title="Brands" subtitle="Manufacturers used by bikes and parts.">
    <x-slot:actions><a href="{{ route('admin.brands.create') }}" class="btn-primary btn-sm"><i data-lucide="plus" class="h-4 w-4"></i>Add brand</a></x-slot:actions>
</x-admin.page-header>
<x-admin.table :headers="['Brand', 'Country', 'Bikes', 'Parts', 'Status', '']" :empty="$brands->isEmpty()" empty-text="No brands found.">
    <x-slot:toolbar>
        <form method="GET" class="flex w-full flex-wrap items-center gap-3">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Search brands…" class="field !w-60">
            <select name="status" class="field !w-36"><option value="">Any status</option><option value="active" @selected(request('status') === 'active')>Active</option><option value="inactive" @selected(request('status') === 'inactive')>Inactive</option></select>
            <button class="btn-dark btn-sm">Filter</button>
            @if (request()->hasAny(['q', 'status']))<a href="{{ route('admin.brands.index') }}" class="text-xs text-muted hover:text-white">Reset</a>@endif
        </form>
    </x-slot:toolbar>
    @foreach ($brands as $b)
        <tr>
            <td><div class="flex items-center gap-3"><img src="{{ $b->logo_url }}" alt="" class="h-10 w-10 rounded-lg bg-white/5 object-contain p-1"><a href="{{ route('admin.brands.edit', $b) }}" class="font-medium hover:text-brand-400">{{ $b->name }}</a></div></td>
            <td class="text-muted">{{ $b->country ?? '—' }}</td>
            <td>{{ $b->bikes_count }}</td><td>{{ $b->products_count }}</td>
            <td><x-status-badge :status="$b->is_active ? 'active' : 'inactive'" /></td>
            <td><div class="flex justify-end gap-1">
                <a href="{{ route('admin.brands.edit', $b) }}" class="flex h-9 w-9 items-center justify-center rounded-lg text-muted hover:bg-white/5 hover:text-white" aria-label="Edit"><i data-lucide="pencil" class="h-4 w-4"></i></a>
                <x-admin.confirm-delete :action="route('admin.brands.destroy', $b)" title="Delete {{ $b->name }}?" text="Brands that are in use cannot be deleted." icon-only />
            </div></td>
        </tr>
    @endforeach
    <x-slot:footer><x-pagination :paginator="$brands" /></x-slot:footer>
</x-admin.table>
@endsection
