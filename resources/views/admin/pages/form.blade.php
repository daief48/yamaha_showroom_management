@extends('layouts.admin')
@php $edit = $page->exists; $locked = $edit && in_array($page->slug, $protected, true); @endphp
@section('title', $edit ? 'Edit page' : 'New page')
@section('content')
<x-admin.page-header :title="$edit ? 'Edit '.$page->title : 'New page'">
    <x-slot:actions><a href="{{ route('admin.pages.index') }}" class="btn-ghost btn-sm">Back</a></x-slot:actions>
</x-admin.page-header>
<form method="POST" action="{{ $edit ? route('admin.pages.update', $page) : route('admin.pages.store') }}" class="space-y-6">
    @csrf @if ($edit) @method('PUT') @endif
    <x-admin.form-section title="Page" description="Basic formatting HTML is allowed (headings, bold, lists, links, images, tables). Scripts and unsafe markup are stripped on save.">
        <x-input name="title" label="Title" :value="$page->title" required />
        <x-input name="slug" label="Slug" :value="$page->slug" :readonly="$locked" hint="{{ $locked ? 'Core page: slug is locked.' : 'Leave blank to generate from the title.' }}" />
        <div class="col-span-full">
            <x-label for="body">Body (HTML)</x-label>
            <textarea name="body" id="body" rows="18" class="field font-mono text-xs">{{ old('body', $page->body) }}</textarea>
            <x-error name="body" />
        </div>
    </x-admin.form-section>
    <div class="flex justify-end gap-3"><a href="{{ route('admin.pages.index') }}" class="btn-ghost">Cancel</a><button class="btn-primary">Save page</button></div>
</form>
@endsection
