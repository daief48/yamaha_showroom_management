@extends('layouts.app')
@section('main_class', 'pt-24')
@php
    $nav = [
        ['customer.dashboard', 'layout-dashboard', 'Overview', 'customer.dashboard'],
        ['customer.orders.index', 'shopping-bag', 'My Orders', 'customer.orders.*'],
        ['customer.bike-bookings.index', 'calendar-check', 'Bike Bookings', 'customer.bike-bookings.*'],
        ['customer.test-rides.index', 'gauge', 'Test Rides', 'customer.test-rides.*'],
        ['customer.services.index', 'wrench', 'Service Appointments', 'customer.services.*'],
        ['customer.service-history', 'history', 'Service History', 'customer.service-history'],
        ['garage.index', 'warehouse', 'My Garage', 'garage.*'],
        ['addresses.index', 'map-pin', 'Addresses', 'addresses.*'],
        ['customer.reviews.index', 'star', 'My Reviews', 'customer.reviews.*'],
        ['customer.notifications.index', 'bell', 'Notifications', 'customer.notifications.*'],
        ['customer.profile', 'user-round', 'Profile', 'customer.profile*'],
    ];
    $unreadCount = auth()->user()->unreadNotifications()->count();
@endphp
@section('content')
<section class="pb-20">
    <div class="container-x">
        <div class="mb-8 flex flex-wrap items-center gap-4">
            <span class="flex h-14 w-14 items-center justify-center overflow-hidden rounded-full bg-brand-500 font-display text-lg font-bold">
                @if (auth()->user()->avatar_url)<img src="{{ auth()->user()->avatar_url }}" alt="" class="h-full w-full object-cover">@else{{ auth()->user()->initials }}@endif
            </span>
            <div>
                <p class="eyebrow">My account</p>
                <h1 class="font-display text-2xl font-bold">{{ auth()->user()->name }}</h1>
            </div>
        </div>
        <div class="grid gap-8 lg:grid-cols-[260px_1fr]">
            <aside>
                <nav class="-mx-4 flex gap-2 overflow-x-auto px-4 pb-2 lg:mx-0 lg:flex-col lg:gap-1 lg:overflow-visible lg:px-0 lg:pb-0 lg:glass lg:rounded-card lg:p-3" aria-label="Account">
                    @foreach ($nav as [$route, $icon, $label, $match])
                        @php $active = request()->routeIs($match); @endphp
                        <a href="{{ route($route) }}" @if($active) aria-current="page" @endif
                           class="flex shrink-0 items-center gap-3 whitespace-nowrap rounded-xl px-4 py-2.5 text-sm font-medium transition {{ $active ? 'bg-brand-500 text-white' : 'border border-white/10 text-white/70 hover:bg-white/5 hover:text-white lg:border-transparent' }}">
                            <i data-lucide="{{ $icon }}" class="h-4 w-4"></i>{{ $label }}
                            @if ($route === 'customer.notifications.index' && $unreadCount)<span class="ml-auto rounded-full bg-white px-2 text-[11px] font-bold text-brand-600">{{ $unreadCount }}</span>@endif
                        </a>
                    @endforeach
                    <form method="POST" action="{{ route('logout') }}" class="hidden lg:block">@csrf
                        <button class="flex w-full items-center gap-3 rounded-xl px-4 py-2.5 text-sm font-medium text-white/70 transition hover:bg-white/5 hover:text-white"><i data-lucide="log-out" class="h-4 w-4"></i>Sign out</button>
                    </form>
                </nav>
            </aside>
            <div class="min-w-0">@yield('customer_content')</div>
        </div>
    </div>
</section>
@endsection
