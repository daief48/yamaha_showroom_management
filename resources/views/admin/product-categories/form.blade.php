@extends('layouts.admin')
@php $editing = $category->exists; @endphp
@section('title', $editing ? 'Edit category' : 'New category')
@section('content')
<x-admin.page-header :title="$editing ? 'Edit '.$category->name : 'Add a part category'"><x-slot:actions><a href="{{ route('admin.product-categories.index') }}" class="btn-ghost btn-sm"><i data-lucide="arrow-left" class="h-4 w-4"></i>Back</a></x-slot:actions></x-admin.page-header>
<form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('admin.product-categories.update', $category) : route('admin.product-categories.store') }}" class="space-y-6">
    @csrf @if ($editing) @method('PUT') @endif
    <x-admin.form-section title="Category details">
        <x-input name="name" label="Name" :value="$category->name" required />
        <x-select name="parent_id" label="Parent category" :options="$parents->pluck('name', 'id')" :value="$category->parent_id" placeholder="None (top level)" />
        <x-input name="icon" label="Icon (lucide name)" :value="$category->icon" />
        <x-input name="sort" label="Sort order" type="number" min="0" :value="$category->sort ?? 0" />
        <label class="flex items-center gap-2 text-sm"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" class="accent-red-600" @checked(old('is_active', $category->is_active ?? true))> Active</label>
        <div class="col-span-full"><x-textarea name="description" label="Description" rows="3" :value="$category->description" /></div>
        <div class="col-span-full"><x-label for="image">Image</x-label>
            <div class="flex items-center gap-4">@if ($editing && $category->image)<img src="{{ $category->image_url }}" alt="" class="h-16 w-24 rounded-xl object-cover">@endif
            <input type="file" name="image" id="image" accept="image/jpeg,image/png,image/webp,image/gif" class="field file:mr-4 file:rounded-lg file:border-0 file:bg-brand-500 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white"></div><x-error name="image" /></div>
    </x-admin.form-section>
    <div class="flex justify-end gap-3"><a href="{{ route('admin.product-categories.index') }}" class="btn-ghost">Cancel</a><button class="btn-primary"><i data-lucide="save" class="h-4 w-4"></i>{{ $editing ? 'Save changes' : 'Create category' }}</button></div>
</form>
@endsection
