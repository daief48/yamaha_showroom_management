@extends('customer.layout')
@section('title', 'My Dashboard')
@section('customer_content')
<div class="space-y-8">
    <div class="grid grid-cols-2 gap-4 xl:grid-cols-5" data-reveal-group>
        @foreach ([
            ['Active orders', $activeOrders, 'shopping-bag', route('customer.orders.index')],
            ['Upcoming services', $upcoming->count(), 'wrench', route('customer.services.index')],
            ['Bikes in garage', $garageCount, 'warehouse', route('garage.index')],
            ['Wishlist', $wishlistCount, 'heart', url('/wishlist')],
            ['Unread alerts', $unread, 'bell', route('customer.notifications.index')],
        ] as [$label, $val, $icon, $href])
            <a href="{{ $href }}" class="card card-hover p-5">
                <i data-lucide="{{ $icon }}" class="h-5 w-5 text-brand-400"></i>
                <p class="mt-4 font-display text-3xl font-bold" data-counter="{{ $val }}">{{ $val }}</p>
                <p class="mt-1 text-xs text-muted">{{ $label }}</p>
            </a>
        @endforeach
    </div>

    <div class="card p-6">
        <h2 class="font-display text-lg font-semibold">Quick actions</h2>
        <div class="mt-4 flex flex-wrap gap-3">
            <a href="{{ route('service.book') }}" class="btn-primary btn-sm"><i data-lucide="wrench" class="h-4 w-4"></i> Book a service</a>
            <a href="{{ route('garage.create') }}" class="btn-ghost btn-sm"><i data-lucide="plus" class="h-4 w-4"></i> Add a bike</a>
            <a href="{{ url('/bikes') }}" class="btn-ghost btn-sm"><i data-lucide="bike" class="h-4 w-4"></i> Browse bikes</a>
            <a href="{{ url('/parts') }}" class="btn-ghost btn-sm"><i data-lucide="cog" class="h-4 w-4"></i> Shop parts</a>
            <a href="{{ route('addresses.create') }}" class="btn-ghost btn-sm"><i data-lucide="map-pin" class="h-4 w-4"></i> Add address</a>
        </div>
    </div>

    <div class="grid gap-6 xl:grid-cols-2">
        <div class="card p-6">
            <div class="flex items-center justify-between"><h2 class="font-display text-lg font-semibold">Upcoming appointments</h2><a href="{{ route('customer.services.index') }}" class="text-xs text-brand-400 hover:underline">View all</a></div>
            <div class="mt-4 space-y-3">
                @forelse ($upcoming->take(4) as $b)
                    <a href="{{ route('customer.services.show', $b) }}" class="flex items-center justify-between gap-3 rounded-xl border border-white/10 p-4 transition hover:bg-white/5">
                        <div><p class="font-medium">{{ $b->service->name }}</p><p class="text-xs text-muted">{{ $b->scheduled_date->format('D, d M Y') }} · {{ \App\Services\SlotService::label((string) $b->time_slot) }}</p></div>
                        <x-status-badge :status="$b->status" />
                    </a>
                @empty
                    <p class="text-sm text-muted">No upcoming appointments. <a href="{{ route('service.book') }}" class="text-brand-400 hover:underline">Book one</a>.</p>
                @endforelse
            </div>
        </div>
        <div class="card p-6">
            <div class="flex items-center justify-between"><h2 class="font-display text-lg font-semibold">Recent orders</h2><a href="{{ route('customer.orders.index') }}" class="text-xs text-brand-400 hover:underline">View all</a></div>
            <div class="mt-4 space-y-3">
                @forelse ($recentOrders as $o)
                    <a href="{{ url('/orders/'.$o->order_no) }}" class="flex items-center justify-between gap-3 rounded-xl border border-white/10 p-4 transition hover:bg-white/5">
                        <div><p class="font-medium">{{ $o->order_no }}</p><p class="text-xs text-muted">{{ $o->created_at->format('d M Y') }} · {{ money($o->total) }}</p></div>
                        <x-status-badge :status="$o->status" />
                    </a>
                @empty
                    <p class="text-sm text-muted">No orders yet. <a href="{{ url('/parts') }}" class="text-brand-400 hover:underline">Shop spare parts</a>.</p>
                @endforelse
            </div>
        </div>
    </div>

    @if ($testRides->isNotEmpty())
        <div class="card p-6">
            <h2 class="font-display text-lg font-semibold">Upcoming test rides</h2>
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                @foreach ($testRides as $t)
                    <div class="rounded-xl border border-white/10 p-4"><p class="font-medium">{{ $t->bike?->name ?? 'Bike' }}</p><p class="text-xs text-muted">{{ $t->preferred_date->format('d M Y') }} · {{ $t->time_slot }}</p></div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="card p-6">
        <div class="flex items-center justify-between"><h2 class="font-display text-lg font-semibold">Recent activity</h2><a href="{{ route('customer.notifications.index') }}" class="text-xs text-brand-400 hover:underline">All notifications</a></div>
        <ul class="mt-4 divide-y divide-white/10">
            @forelse ($activity as $n)
                <li class="flex items-start gap-3 py-3">
                    <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $n->is_read ? 'bg-white/20' : 'bg-brand-500' }}"></span>
                    <div class="min-w-0"><p class="text-sm font-medium">{{ $n->title }}</p><p class="truncate text-xs text-muted">{{ $n->body }}</p></div>
                    <span class="ml-auto shrink-0 text-xs text-muted">{{ $n->created_at->diffForHumans(null, true, true) }}</span>
                </li>
            @empty
                <li class="py-3 text-sm text-muted">Nothing yet - your orders, bookings and service updates will appear here.</li>
            @endforelse
        </ul>
    </div>
</div>
@endsection
