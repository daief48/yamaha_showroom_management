@extends('layouts.admin')
@php $editing = $brand->exists; @endphp
@section('title', $editing ? 'Edit brand' : 'New brand')
@section('content')
<x-admin.page-header :title="$editing ? 'Edit '.$brand->name : 'Add a brand'"><x-slot:actions><a href="{{ route('admin.brands.index') }}" class="btn-ghost btn-sm"><i data-lucide="arrow-left" class="h-4 w-4"></i>Back</a></x-slot:actions></x-admin.page-header>
<form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('admin.brands.update', $brand) : route('admin.brands.store') }}" class="space-y-6">
    @csrf @if ($editing) @method('PUT') @endif
    <x-admin.form-section title="Brand details" description="Shown in filters and on product pages.">
        <x-input name="name" label="Name" :value="$brand->name" required />
        <x-input name="country" label="Country" :value="$brand->country" />
        <div class="col-span-full"><x-textarea name="description" label="Description" rows="4" :value="$brand->description" /></div>
        <div class="col-span-full">
            <x-label for="logo">Logo</x-label>
            <div class="flex items-center gap-4">@if ($editing && $brand->logo)<img src="{{ $brand->logo_url }}" alt="" class="h-16 w-16 rounded-xl bg-white/5 object-contain p-2">@endif
            <input type="file" name="logo" id="logo" accept="image/jpeg,image/png,image/webp,image/gif" class="field file:mr-4 file:rounded-lg file:border-0 file:bg-brand-500 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white"></div>
            <x-error name="logo" />
        </div>
        <label class="flex items-center gap-2 text-sm"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" class="accent-red-600" @checked(old('is_active', $brand->is_active ?? true))> Active</label>
    </x-admin.form-section>
    <div class="flex justify-end gap-3"><a href="{{ route('admin.brands.index') }}" class="btn-ghost">Cancel</a><button class="btn-primary"><i data-lucide="save" class="h-4 w-4"></i>{{ $editing ? 'Save changes' : 'Create brand' }}</button></div>
</form>
@endsection
