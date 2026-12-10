@extends('layouts.admin')
@section('title', 'Service categories')
@section('content')
<x-admin.page-header title="Service categories" subtitle="Group services on the booking page.">
    <x-slot:actions><a href="{{ route('admin.services.index') }}" class="btn-dark btn-sm">Services</a></x-slot:actions>
</x-admin.page-header>
@include('admin.orders._errors')
<div class="grid gap-6 lg:grid-cols-[1fr_340px]">
    <x-admin.table :headers="['Category', 'Sort', 'Services|right', 'Active', '']" :empty="$categories->isEmpty()" empty-text="No categories yet.">
        @foreach ($categories as $c)
            <tr>
                <td colspan="5" class="!p-0">
                    <form method="POST" action="{{ route('admin.services.categories.update', $c) }}" class="flex flex-wrap items-center gap-3 px-5 py-3">
                        @csrf @method('PUT')
                        <input type="text" name="name" value="{{ $c->name }}" class="field !w-56" required maxlength="100" aria-label="Name">
                        <input type="number" name="sort" value="{{ $c->sort }}" min="0" class="field !w-20" aria-label="Sort">
                        <span class="w-20 text-right text-sm text-muted">{{ $c->services_count }} svc</span>
                        <label class="flex items-center gap-2 text-sm"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked($c->is_active) class="h-4 w-4 accent-red-600"> Active</label>
                        <button class="btn-dark btn-sm">Save</button>
                        <x-admin.confirm-delete :action="route('admin.services.categories.destroy', $c)" title="Delete category?" icon-only />
                    </form>
                </td>
            </tr>
        @endforeach
    </x-admin.table>
    <form method="POST" action="{{ route('admin.services.categories.store') }}" class="admin-card h-fit space-y-4 p-5">
        @csrf
        <h2 class="font-display font-semibold">Add category</h2>
        <x-input name="name" label="Name" required maxlength="100" />
        <x-input name="icon" label="Icon (lucide name)" hint="Optional, e.g. wrench" />
        <input type="hidden" name="is_active" value="1">
        <button class="btn-primary btn-sm btn-block">Add category</button>
    </form>
</div>
@endsection
