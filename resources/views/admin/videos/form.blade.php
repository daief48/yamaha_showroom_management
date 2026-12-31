@extends('layouts.admin')
@php $edit = $video->exists; @endphp
@section('title', $edit ? 'Edit video' : 'New video')
@section('content')
<x-admin.page-header :title="$edit ? 'Edit video' : 'New video'">
    <x-slot:actions><a href="{{ route('admin.videos.index') }}" class="btn-ghost btn-sm">Back</a></x-slot:actions>
</x-admin.page-header>
<form method="POST" enctype="multipart/form-data" action="{{ $edit ? route('admin.videos.update', $video) : route('admin.videos.store') }}" class="space-y-6">
    @csrf @if ($edit) @method('PUT') @endif
    <x-admin.form-section title="Content" description="Title, optional blurb and the YouTube link that plays when a visitor clicks the thumbnail.">
        <div class="col-span-full"><x-input name="title" label="Title" :value="$video->title" required /></div>
        <div class="col-span-full"><x-textarea name="description" label="Description" :value="$video->description" rows="3" /></div>
        <div class="col-span-full"><x-input name="youtube_url" label="YouTube link" :value="$video->youtube_url" required hint="Paste the full link, e.g. https://youtu.be/XXXXXXXXXXX or https://www.youtube.com/watch?v=XXXXXXXXXXX" /></div>
    </x-admin.form-section>
    <x-admin.form-section title="Thumbnail & display" description="Optional custom thumbnail (landscape, JPG/PNG/WEBP up to 4 MB). If left empty, YouTube's own thumbnail is used.">
        <div class="col-span-full">
            @if ($edit)<img src="{{ $video->thumbnail_url }}" alt="" class="mb-3 h-32 rounded-xl object-cover">@endif
            <x-input type="file" name="thumbnail" label="Thumbnail" accept="image/*" />
        </div>
        <x-input type="number" name="sort" label="Sort order" :value="$video->sort" min="0" />
        <label class="flex items-center gap-3 self-end pb-3 text-sm"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $video->is_active)) class="h-4 w-4 accent-red-600">Active</label>
    </x-admin.form-section>
    <div class="flex justify-end gap-3"><a href="{{ route('admin.videos.index') }}" class="btn-ghost">Cancel</a><button class="btn-primary">{{ $edit ? 'Save changes' : 'Create video' }}</button></div>
</form>
@endsection
