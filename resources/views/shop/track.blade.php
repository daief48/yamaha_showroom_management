@extends('layouts.app')
@section('title', 'Track your order')
@section('content')
<div class="container-x max-w-3xl py-12">
    <x-breadcrumb :items="['Track order' => null]" />
    <h1 class="mt-4 font-display text-3xl font-bold uppercase sm:text-4xl">Track your order</h1>
    <p class="mt-2 text-sm text-muted">Enter your order number and the phone number or email used at checkout.</p>

    <form method="POST" action="{{ route('orders.track.lookup') }}" class="card mt-8 grid gap-4 p-6 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
        @csrf
        <x-input name="order_no" label="Order number" :value="old('order_no')" placeholder="APX-20260101-ABC123" required />
        <x-input name="contact" label="Phone or email" :value="old('contact')" required />
        <button class="btn-primary">Track</button>
    </form>

    @if ($searched && ! $order)
        <x-empty-state class="mt-8" icon="search-x" title="No matching order" text="Check the order number and the phone/email you used when ordering." />
    @endif

    @if ($order)
        <div class="card mt-8 p-6" data-reveal>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div><p class="text-xs uppercase tracking-widest text-muted">Order</p><p class="font-display text-xl font-bold">{{ $order->order_no }}</p></div>
                <x-status-badge :status="$order->status" />
            </div>
            @if ($order->tracking_no)<p class="mt-3 text-sm"><span class="text-muted">Tracking no:</span> <span class="font-mono font-semibold">{{ $order->tracking_no }}</span></p>@endif
            <div class="mt-8">@include('shop.partials.timeline', ['order' => $order])</div>
            <div class="mt-8 border-t border-white/10 pt-5 text-sm">
                <p class="font-semibold">{{ $order->items->count() }} item(s) · {{ money($order->total) }} · {{ $order->payment_method->label() }} ({{ $order->payment_status->label() }})</p>
                <ul class="mt-2 space-y-1 text-muted">@foreach ($order->items as $i)<li>{{ $i->qty }} × {{ $i->name }}</li>@endforeach</ul>
                <p class="mt-3 text-muted">Ships to {{ $order->district ?: $order->city }}</p>
            </div>
        </div>
    @endif
</div>
@endsection
