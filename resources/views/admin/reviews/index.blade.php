@extends('layouts.admin')
@section('title', 'Reviews')
@section('content')
<x-admin.page-header title="Reviews" :subtitle="$pendingCount.' awaiting moderation'" />
@include('admin.orders._errors')
<div class="admin-card mb-6 p-4">
    <form method="GET" class="flex flex-wrap gap-3">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Search reviews" class="field !w-64" aria-label="Search">
        <select name="status" class="field !w-40" aria-label="Status"><option value="">All</option><option value="pending" @selected(request('status') === 'pending')>Pending</option><option value="approved" @selected(request('status') === 'approved')>Approved</option></select>
        <select name="rating" class="field !w-36" aria-label="Rating"><option value="">Any rating</option>@for ($i = 5; $i >= 1; $i--)<option value="{{ $i }}" @selected(request('rating') == $i)>{{ $i }} star{{ $i > 1 ? 's' : '' }}</option>@endfor</select>
        <select name="type" class="field !w-36" aria-label="Type"><option value="">Bikes & parts</option><option value="bike" @selected(request('type') === 'bike')>Bikes</option><option value="product" @selected(request('type') === 'product')>Parts</option></select>
        <button class="btn-primary btn-sm">Filter</button><a href="{{ route('admin.reviews.index') }}" class="btn-ghost btn-sm">Reset</a>
    </form>
</div>
<div class="space-y-4">
    @forelse ($reviews as $r)
        <div class="admin-card p-5" x-data="{ reply: false }">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <div class="flex flex-wrap items-center gap-3"><x-rating :value="$r->rating" /><x-status-badge :status="$r->is_approved ? 'approved' : 'pending'" /></div>
                    <p class="mt-2 font-semibold">{{ $r->title ?: 'Untitled review' }}</p>
                    <p class="text-xs text-muted">{{ $r->user?->name }} on {{ $r->reviewable?->name ?? 'a removed item' }} ({{ $r->reviewable_type }}) · {{ $r->created_at->format('d M Y') }}</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    @if (! $r->is_approved)<form method="POST" action="{{ route('admin.reviews.approve', $r) }}">@csrf<button class="btn-primary btn-sm">Approve</button></form>
                    @else<form method="POST" action="{{ route('admin.reviews.reject', $r) }}">@csrf<button class="btn-dark btn-sm">Unpublish</button></form>@endif
                    <button type="button" class="btn-ghost btn-sm" @click="reply = !reply">{{ $r->admin_reply ? 'Edit reply' : 'Reply' }}</button>
                    <x-admin.confirm-delete :action="route('admin.reviews.destroy', $r)" title="Delete review?" icon-only />
                </div>
            </div>
            @if ($r->body)<p class="mt-3 text-sm text-white/80">{{ $r->body }}</p>@endif
            @if ($r->admin_reply)<div class="mt-3 rounded-xl border border-white/8 bg-white/[0.03] p-3 text-sm"><span class="text-xs font-semibold uppercase tracking-wider text-brand-500">Store reply</span><p class="mt-1 text-white/80">{{ $r->admin_reply }}</p></div>@endif
            <form x-show="reply" x-cloak method="POST" action="{{ route('admin.reviews.reply', $r) }}" class="mt-3 space-y-2">@csrf
                <textarea name="admin_reply" rows="2" maxlength="1000" class="field" placeholder="Write a public reply (leave empty to remove)">{{ $r->admin_reply }}</textarea><button class="btn-primary btn-sm">Save reply</button></form>
        </div>
    @empty
        <x-empty-state icon="star" title="No reviews found" text="Reviews matching your filters will appear here." />
    @endforelse
</div>
<div class="mt-6">{{ $reviews->links() }}</div>
@endsection
