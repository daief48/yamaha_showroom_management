@extends('layouts.admin')
@section('title', 'Services & Packages')
@section('content')
<x-admin.page-header title="Services & Packages" subtitle="Workshop services customers can book.">
    <x-slot:actions>
        <a href="{{ route('admin.services.categories') }}" class="btn-ghost btn-sm"><i data-lucide="folder" class="h-4 w-4"></i>Categories</a>
        <a href="{{ route('admin.services.create') }}" class="btn-primary btn-sm"><i data-lucide="plus" class="h-4 w-4"></i>New service</a>
    </x-slot:actions>
</x-admin.page-header>
@include('admin.orders._errors')
<x-admin.table :headers="['Service', 'Type', 'Category', 'Price|right', 'Duration', 'Bookings|right', 'Status', '']" :empty="$services->isEmpty()" empty-text="No services found.">
    <x-slot:toolbar>
        <form method="GET" class="flex w-full flex-wrap gap-3">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Search services" class="field !w-60" aria-label="Search">
            <select name="type" class="field !w-40" aria-label="Type"><option value="">All types</option><option value="package" @selected(request('type') === 'package')>Packages</option><option value="single" @selected(request('type') === 'single')>Single services</option></select>
            <select name="category" class="field !w-48" aria-label="Category"><option value="">All categories</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>@endforeach</select>
            <select name="active" class="field !w-36" aria-label="Status"><option value="">Any status</option><option value="1" @selected(request('active') === '1')>Active</option><option value="0" @selected(request('active') === '0')>Inactive</option></select>
            <button class="btn-primary btn-sm">Filter</button><a href="{{ route('admin.services.index') }}" class="btn-ghost btn-sm">Reset</a>
        </form>
    </x-slot:toolbar>
    @foreach ($services as $s)
        <tr>
            <td class="font-semibold">{{ $s->name }}</td>
            <td><x-badge :color="$s->is_package ? 'purple' : 'gray'">{{ $s->is_package ? 'Package' : 'Service' }}</x-badge></td>
            <td class="text-muted">{{ $s->serviceCategory?->name ?? $s->category ?? '-' }}</td>
            <td class="text-right">{{ money($s->base_price) }}</td>
            <td class="text-muted">{{ $s->duration_minutes }} min</td>
            <td class="text-right">{{ $s->bookings_count }}</td>
            <td><x-status-badge :status="$s->is_active ? 'active' : 'inactive'" /></td>
            <td class="whitespace-nowrap text-right"><a href="{{ route('admin.services.edit', $s) }}" class="btn-dark btn-sm">Edit</a>
                <x-admin.confirm-delete :action="route('admin.services.destroy', $s)" title="Delete service?" text="Services with bookings are deactivated instead." icon-only /></td>
        </tr>
    @endforeach
    <x-slot:footer>{{ $services->links() }}</x-slot:footer>
</x-admin.table>
@endsection
