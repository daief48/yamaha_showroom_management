@extends('layouts.admin')
@section('title', 'Notifications')
@section('content')
<x-admin.page-header title="Notifications" :subtitle="$unreadCount.' unread'">
    <x-slot:actions>
        <a href="{{ route('admin.notifications.index', request('unread') ? [] : ['unread' => 1]) }}" class="btn-ghost btn-sm">{{ request('unread') ? 'Show all' : 'Unread only' }}</a>
        @if ($unreadCount)<form method="POST" action="{{ route('admin.notifications.read-all') }}">@csrf<button class="btn-dark btn-sm"><i data-lucide="check-check" class="h-4 w-4"></i>Mark all read</button></form>@endif
    </x-slot:actions>
</x-admin.page-header>
<div class="grid gap-6 {{ $canBroadcast ? 'xl:grid-cols-3' : '' }}">
    <div class="xl:col-span-2">
        <div class="admin-card divide-y divide-white/5">
            @forelse ($notifications as $n)
                <div class="flex items-start gap-4 p-5 {{ $n->read_at ? '' : 'bg-white/[0.03]' }}">
                    <span class="mt-2 h-2 w-2 shrink-0 rounded-full {{ $n->read_at ? 'bg-white/15' : 'bg-brand-500' }}"></span>
                    <div class="min-w-0 flex-1">
                        <p class="font-medium">{{ $n->title }}</p>
                        @if ($n->body)<p class="mt-0.5 text-sm text-muted">{{ $n->body }}</p>@endif
                        <p class="mt-1 text-xs text-white/30">{{ $n->created_at?->diffForHumans() }}</p>
                    </div>
                    <div class="flex shrink-0 items-center gap-1">
                        @if ($n->url)<a href="{{ $n->url }}" class="flex h-9 w-9 items-center justify-center rounded-lg text-muted hover:bg-white/5 hover:text-white" aria-label="Open"><i data-lucide="external-link" class="h-4 w-4"></i></a>@endif
                        @unless ($n->read_at)<form method="POST" action="{{ route('admin.notifications.read', $n) }}">@csrf<button class="flex h-9 w-9 items-center justify-center rounded-lg text-muted hover:bg-white/5 hover:text-white" aria-label="Mark read"><i data-lucide="check" class="h-4 w-4"></i></button></form>@endunless
                        <x-admin.confirm-delete :action="route('admin.notifications.destroy', $n)" title="Delete notification?" icon-only />
                    </div>
                </div>
            @empty
                <div class="py-16 text-center text-muted"><i data-lucide="bell-off" class="mx-auto mb-3 h-8 w-8"></i>{{ request('unread') ? 'No unread notifications.' : "You're all caught up." }}</div>
            @endforelse
        </div>
        <div class="mt-4">{{ $notifications->links() }}</div>
    </div>

    @if ($canBroadcast)
        <form method="POST" action="{{ route('admin.notifications.broadcast') }}" class="admin-card h-fit space-y-4 p-6" x-data="{ audience: '{{ old('audience', 'all') }}' }">
            @csrf
            <h2 class="font-display text-lg font-semibold">Send notification</h2>
            <div>
                <x-label for="audience">Recipients</x-label>
                <select name="audience" id="audience" class="field" x-model="audience"><option value="all">All customers</option><option value="one">One customer (by email)</option></select>
                <x-error name="audience" />
            </div>
            <div x-show="audience === 'one'" x-cloak><x-input type="email" name="email" label="Customer email" /></div>
            <x-input name="title" label="Title" required />
            <x-textarea name="body" label="Message" rows="4" />
            <x-input name="url" label="Link (optional)" hint="e.g. /bikes or https://..." />
            <label class="flex items-center gap-3 text-sm"><input type="checkbox" name="send_email" value="1" class="h-4 w-4 accent-red-600">Also send by email</label>
            <button class="btn-primary btn-block">Send</button>
            <p class="text-xs text-muted">Delivery runs on the queue; make sure a queue worker is running.</p>
        </form>
    @endif
</div>
@endsection
