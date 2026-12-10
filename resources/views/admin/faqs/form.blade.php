@extends('layouts.admin')
@php $edit = $faq->exists; @endphp
@section('title', $edit ? 'Edit FAQ' : 'New FAQ')
@section('content')
<x-admin.page-header :title="$edit ? 'Edit FAQ' : 'New FAQ'">
    <x-slot:actions><a href="{{ route('admin.faqs.index') }}" class="btn-ghost btn-sm">Back</a></x-slot:actions>
</x-admin.page-header>
<form method="POST" action="{{ $edit ? route('admin.faqs.update', $faq) : route('admin.faqs.store') }}" class="space-y-6">
    @csrf @if ($edit) @method('PUT') @endif
    <x-admin.form-section title="Question & answer" description="The answer may include basic HTML (bold, lists, links).">
        <div class="col-span-full"><x-input name="question" label="Question" :value="$faq->question" required /></div>
        <div class="col-span-full">
            <x-label for="answer" :required="true">Answer</x-label>
            <textarea name="answer" id="answer" rows="8" class="field" required>{{ old('answer', $faq->answer) }}</textarea>
            <x-error name="answer" />
        </div>
        <label class="flex items-center gap-3 text-sm"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $faq->is_active)) class="h-4 w-4 accent-red-600">Visible on storefront</label>
    </x-admin.form-section>
    <div class="flex justify-end gap-3"><a href="{{ route('admin.faqs.index') }}" class="btn-ghost">Cancel</a><button class="btn-primary">Save FAQ</button></div>
</form>
@endsection
