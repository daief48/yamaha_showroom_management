@extends('layouts.admin')
@php $edit = $banner->exists; @endphp
@section('title', $edit ? 'Edit banner' : 'New banner')
@section('content')
<x-admin.page-header :title="$edit ? 'Edit banner' : 'New banner'">
    <x-slot:actions><a href="{{ route('admin.banners.index') }}" class="btn-ghost btn-sm">Back</a></x-slot:actions>
</x-admin.page-header>
<form method="POST" enctype="multipart/form-data" action="{{ $edit ? route('admin.banners.update', $banner) : route('admin.banners.store') }}" class="space-y-6">
    @csrf @if ($edit) @method('PUT') @endif
    <x-admin.form-section title="Content" description="Text and call-to-action shown over the hero image.">
        <div class="col-span-full"><x-input name="title" label="Title" :value="$banner->title" required /></div>
        <div class="col-span-full"><x-input name="subtitle" label="Subtitle" :value="$banner->subtitle" /></div>
        <x-input name="cta_text" label="Button text" :value="$banner->cta_text" />
        <x-input name="cta_url" label="Button link" :value="$banner->cta_url" hint="e.g. /bikes or https://..." />
    </x-admin.form-section>
    <x-admin.form-section title="Image & display" description="Landscape image, at least 1600px wide, JPG/PNG/WEBP up to 4 MB.">
        <div class="col-span-full">
            @if ($edit)<img src="{{ $banner->image_url }}" alt="" class="mb-3 h-32 rounded-xl object-cover">@endif
            <x-input type="file" name="image" label="Image" accept="image/*" :required="! $edit" />
        </div>
        <x-input type="number" name="sort" label="Sort order" :value="$banner->sort" min="0" />
        <label class="flex items-center gap-3 self-end pb-3 text-sm"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $banner->is_active)) class="h-4 w-4 accent-red-600">Active</label>
    </x-admin.form-section>
    <div class="flex justify-end gap-3"><a href="{{ route('admin.banners.index') }}" class="btn-ghost">Cancel</a><button class="btn-primary">{{ $edit ? 'Save changes' : 'Create banner' }}</button></div>
</form>
@endsection
