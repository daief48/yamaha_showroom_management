@extends('customer.layout')
@section('title', 'Edit review')
@section('customer_content')
<form method="POST" action="{{ route('customer.reviews.update', $review) }}" class="card space-y-5 p-6" x-data="{ r: {{ (int) old('rating', $review->rating) }} }">
    @csrf @method('PUT')
    <h2 class="font-display text-lg font-semibold">Edit review for {{ $review->reviewable?->name ?? 'item' }}</h2>
    <div>
        <x-label for="rating" required>Rating</x-label>
        <input type="hidden" name="rating" :value="r">
        <div class="mt-2 flex gap-1">
            @for ($i = 1; $i <= 5; $i++)
                <button type="button" @click="r = {{ $i }}" class="transition hover:scale-110" aria-label="{{ $i }} stars"><i data-lucide="star" class="h-7 w-7" :class="r >= {{ $i }} ? 'fill-amber-400 text-amber-400' : 'text-white/20'"></i></button>
            @endfor
        </div>
        <x-error name="rating" />
    </div>
    <x-input name="title" label="Title" :value="$review->title" />
    <x-textarea name="body" label="Your review" :value="$review->body" rows="5" required />
    <div class="flex gap-3"><button class="btn-primary">Save review</button><a href="{{ route('customer.reviews.index') }}" class="btn-ghost">Cancel</a></div>
</form>
@endsection
