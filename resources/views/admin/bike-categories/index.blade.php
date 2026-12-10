@extends('layouts.admin')
@section('title', 'Bike categories')
@section('content')
<x-admin.page-header title="Bike categories" subtitle="Sport, cruiser, scooter and more.">
    <x-slot:actions><a href="{{ route('admin.bike-categories.create') }}" class="btn-primary btn-sm"><i data-lucide="plus" class="h-4 w-4"></i>Add category</a></x-slot:actions>
</x-admin.page-header>
<x-admin.table :headers="['Category', 'Bikes', 'Order', 'Status', '']" :empty="$categories->isEmpty()" empty-text="No categories found.">
    <x-slot:toolbar>
        <form method="GET" class="flex w-full flex-wrap items-center gap-3">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Search categories…" class="field !w-60">
            <select name="status" class="field !w-36"><option value="">Any status</option><option value="active" @selected(request('status') === 'active')>Active</option><option value="inactive" @selected(request('status') === 'inactive')>Inactive</option></select>
            <button class="btn-dark btn-sm">Filter</button>
            @if (request()->hasAny(['q', 'status']))<a href="{{ route('admin.bike-categories.index') }}" class="text-xs text-muted hover:text-white">Reset</a>@endif
        </form>
    </x-slot:toolbar>
    @foreach ($categories as $c)
        <tr>
            <td><div class="flex items-center gap-3"><img src="{{ $c->image_url }}" alt="" class="h-10 w-14 rounded-lg object-cover"><a href="{{ route('admin.bike-categories.edit', $c) }}" class="font-medium hover:text-brand-400">{{ $c->name }}</a></div></td>
            <td>{{ $c->bikes_count }}</td><td class="text-muted">{{ $c->sort }}</td>
            <td><x-status-badge :status="$c->is_active ? 'active' : 'inactive'" /></td>
            <td><div class="flex justify-end gap-1">
                <a href="{{ route('admin.bike-categories.edit', $c) }}" class="flex h-9 w-9 items-center justify-center rounded-lg text-muted hover:bg-white/5 hover:text-white" aria-label="Edit"><i data-lucide="pencil" class="h-4 w-4"></i></a>
                <x-admin.confirm-delete :action="route('admin.bike-categories.destroy', $c)" title="Delete {{ $c->name }}?" text="Categories that contain bikes cannot be deleted." icon-only />
            </div></td>
        </tr>
    @endforeach
    <x-slot:footer><x-pagination :paginator="$categories" /></x-slot:footer>
</x-admin.table>
@endsection
