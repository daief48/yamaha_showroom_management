@extends('layouts.admin')
@php $editing = $service->exists; @endphp
@section('title', $editing ? 'Edit service' : 'New service')
@section('content')
<x-admin.page-header :title="$editing ? 'Edit '.$service->name : 'New service'" subtitle="Single services and multi-item packages.">
    <x-slot:actions><a href="{{ route('admin.services.index') }}" class="btn-dark btn-sm">Back</a></x-slot:actions>
</x-admin.page-header>
<form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('admin.services.update', $service) : route('admin.services.store') }}"
      class="space-y-6" x-data="{ pkg: {{ old('is_package', $service->is_package) ? 'true' : 'false' }}, items: {{ \Illuminate\Support\Js::from(old('includes', $service->includes ?: [''])) }} }">
    @csrf @if($editing) @method('PUT') @endif
    <x-admin.form-section title="Basics" description="Name, category and description shown on the booking page.">
        <div class="col-span-full"><x-input name="name" label="Name" :value="$service->name" required maxlength="150" /></div>
        <x-select name="service_category_id" label="Category" :options="$categories->pluck('name', 'id')->all()" :value="$service->service_category_id" placeholder="No category" />
        <x-input name="image" type="file" label="Image" accept="image/*" />
        <div class="col-span-full"><x-textarea name="description" label="Description" :value="$service->description" rows="4" /></div>
    </x-admin.form-section>
    <x-admin.form-section title="Pricing & duration" description="Base price in BDT and estimated time.">
        <x-input name="base_price" type="number" step="0.01" min="0" label="Base price (BDT)" :value="$service->base_price" required />
        <x-input name="duration_minutes" type="number" min="5" label="Duration (minutes)" :value="$service->duration_minutes" required />
        <label class="flex items-center gap-3 text-sm"><input type="hidden" name="is_package" value="0"><input type="checkbox" name="is_package" value="1" x-model="pkg" class="h-4 w-4 accent-red-600"> This is a package (bundle of tasks)</label>
        <label class="flex items-center gap-3 text-sm"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $service->is_active ?? true)) class="h-4 w-4 accent-red-600"> Active (bookable)</label>
    </x-admin.form-section>
    <div x-show="pkg" x-cloak>
        <x-admin.form-section title="Package includes" description="List each task included in this package.">
            <div class="col-span-full space-y-2">
                <template x-for="(item, i) in items" :key="i">
                    <div class="flex gap-2"><input type="text" name="includes[]" x-model="items[i]" class="field" maxlength="150" placeholder="e.g. Engine oil change" :disabled="!pkg"><button type="button" class="btn-dark btn-sm" @click="items.splice(i, 1); if (!items.length) items.push('')" aria-label="Remove item"><i data-lucide="x" class="h-4 w-4"></i></button></div>
                </template>
                <button type="button" class="btn-ghost btn-sm" @click="items.push('')"><i data-lucide="plus" class="h-4 w-4"></i>Add item</button>
                <x-error name="includes" /><x-error name="includes.*" />
            </div>
        </x-admin.form-section>
    </div>
    <div class="flex gap-3"><button class="btn-primary">{{ $editing ? 'Save changes' : 'Create service' }}</button><a href="{{ route('admin.services.index') }}" class="btn-ghost">Cancel</a></div>
</form>
@endsection
