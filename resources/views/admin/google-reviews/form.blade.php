@extends('layouts.admin')
@php $edit = $review->exists; @endphp
@section('title', $edit ? 'Edit review' : 'Add review')
@section('content')
<x-admin.page-header :title="$edit ? 'Edit review' : 'Add review'">
    <x-slot:actions><a href="{{ route('admin.google-reviews.index') }}" class="btn-ghost btn-sm">Back</a></x-slot:actions>
</x-admin.page-header>
<form method="POST" action="{{ $edit ? route('admin.google-reviews.update', $review) : route('admin.google-reviews.store') }}" class="space-y-6">
    @csrf @if ($edit) @method('PUT') @endif
    <x-admin.form-section title="Reviewer" description="Name, rating and the review text. Copy from Google Reviews or write your own.">
        <x-input name="reviewer_name" label="Reviewer name" :value="$review->reviewer_name" required />
        <x-input type="number" name="rating" label="Rating (1–5)" :value="$review->rating" min="1" max="5" required />
        <div class="col-span-full"><x-textarea name="body" label="Review text" :value="$review->body" rows="4" required /></div>
    </x-admin.form-section>
    <x-admin.form-section title="Details" description="Source, date and display order.">
        <div>
            <x-label for="source">Source</x-label>
            <select name="source" id="source" class="field">
                <option value="google" @selected(old('source', $review->source) === 'google')>Google</option>
                <option value="admin" @selected(old('source', $review->source) === 'admin')>Admin (custom)</option>
            </select>
        </div>
        <x-input type="date" name="reviewed_at" label="Review date" :value="optional($review->reviewed_at)->format('Y-m-d')" />
        <x-input type="number" name="sort" label="Sort order" :value="$review->sort" min="0" />
        <label class="flex items-center gap-3 self-end pb-3 text-sm"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $review->is_active)) class="h-4 w-4 accent-red-600">Active</label>
    </x-admin.form-section>
    <div class="flex justify-end gap-3"><a href="{{ route('admin.google-reviews.index') }}" class="btn-ghost">Cancel</a><button class="btn-primary">{{ $edit ? 'Save changes' : 'Add review' }}</button></div>
</form>
@endsection
