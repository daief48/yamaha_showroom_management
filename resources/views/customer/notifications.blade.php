@extends('customer.layout')
@section('title', 'Notifications')
@section('customer_content')
<div class="mb-6 flex items-center justify-between">
    <h2 class="font-display text-xl font-semibold">Notifications @if($unread)<span class="ml-2 rounded-full bg-brand-500 px-2 py-0.5 text-xs">{{ $unread }} new</span>@endif</h2>
    @if ($unread)<form method="POST" action="{{ route('customer.notifications.read-all') }}">@csrf<button class="btn-ghost btn-sm">Mark all as read</button></form>@endif
</div>
@if ($notifications->isEmpty())
    <x-empty-state icon="bell" title="You're all caught up" text="Order, booking and service updates will appear here." />
@else
    <div class="card divide-y divide-white/10">
        @foreach ($notifications as $n)
            <div class="flex items-start gap-4 p-5 {{ $n->is_read ? '' : 'bg-brand-500/5' }}">
                <span class="mt-2 h-2 w-2 shrink-0 rounded-full {{ $n->is_read ? 'bg-white/20' : 'bg-brand-500' }}"></span>
                <div class="min-w-0 flex-1">
                    <p class="font-medium">{{ $n->title }}</p>
                    @if ($n->body)<p class="mt-1 text-sm text-muted">{{ $n->body }}</p>@endif
                    <p class="mt-1 text-[11px] text-muted">{{ $n->created_at->diffForHumans() }}</p>
                </div>
                <div class="flex shrink-0 gap-2">
                    @if ($n->url)<form method="POST" action="{{ route('customer.notifications.read', $n) }}">@csrf<input type="hidden" name="go" value="1"><button class="btn-ghost btn-sm">Open</button></form>@endif
                    @unless ($n->is_read)<form method="POST" action="{{ route('customer.notifications.read', $n) }}">@csrf<button class="btn-ghost btn-sm">Mark read</button></form>@endunless
                </div>
            </div>
        @endforeach
    </div>
    <div class="mt-8"><x-pagination :paginator="$notifications" /></div>
@endif
@endsection
