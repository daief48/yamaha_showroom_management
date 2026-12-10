@extends('customer.layout')
@section('title', 'My Reviews')
@section('customer_content')
<h2 class="mb-6 font-display text-xl font-semibold">My reviews</h2>
@if ($reviews->isEmpty())
    <x-empty-state icon="star" title="No reviews yet" text="Share your experience on any bike or spare part you own." action-label="Browse bikes" :action-url="url('/bikes')" />
@else
    <div class="space-y-4">
        @foreach ($reviews as $r)
            <div class="card p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-xs text-muted">{{ $r->reviewable?->name ?? 'Item removed' }} · {{ $r->created_at->format('d M Y') }}</p>
                        <x-rating :value="$r->rating" />
                        @if ($r->title)<p class="mt-2 font-semibold">{{ $r->title }}</p>@endif
                    </div>
                    <x-badge :color="$r->is_approved ? 'green' : 'amber'">{{ $r->is_approved ? 'Published' : 'Awaiting approval' }}</x-badge>
                </div>
                <p class="mt-2 text-sm text-white/80">{{ $r->body }}</p>
                <div class="mt-4 flex gap-2">
                    <a href="{{ route('customer.reviews.edit', $r) }}" class="btn-ghost btn-sm">Edit</a>
                    <x-admin.confirm-delete :action="route('customer.reviews.destroy', $r)" title="Delete review?" text="This cannot be undone." label="Delete" />
                </div>
            </div>
        @endforeach
    </div>
    <div class="mt-8"><x-pagination :paginator="$reviews" /></div>
@endif
@endsection
