@extends('layouts.app')
@section('title', 'Order '.$order->order_no)
@section('content')
<div class="container-x py-10">
    <x-breadcrumb :items="['My orders' => route('orders.index'), $order->order_no => null]" />
    <div class="mt-4 flex flex-wrap items-center justify-between gap-4">
        <h1 class="font-display text-3xl font-bold uppercase">Order {{ $order->order_no }}</h1>
        <div class="flex flex-wrap items-center gap-3">
            <x-status-badge :status="$order->status" /><x-status-badge :status="$order->payment_status" />
        </div>
    </div>
    <p class="mt-1 text-sm text-muted">Placed {{ $order->placed_at?->format('d M Y, h:i A') }} · {{ $order->payment_method->label() }}</p>

    @if ($canRetry)
        <div class="mt-6 flex flex-wrap items-center justify-between gap-4 rounded-card border border-amber-500/30 bg-amber-500/10 p-5">
            <div><p class="font-semibold text-amber-200">Payment {{ $order->payment_status->value === 'failed' ? 'failed' : 'pending' }}</p><p class="text-sm text-amber-100/70">Complete payment of {{ money($order->total) }} to confirm your order.</p></div>
            @if ($canPayOnline)
                <form method="POST" action="{{ route('orders.pay', $order) }}">@csrf<button class="btn-primary">Retry payment</button></form>
            @else
                <span class="text-sm text-amber-100/70">Online payment is currently unavailable — please contact us.</span>
            @endif
        </div>
    @endif

    <div class="mt-8 grid gap-8 lg:grid-cols-[1fr_380px]">
        <div class="space-y-8">
            <section class="card p-6">
                <h2 class="font-display text-lg font-bold uppercase">Items</h2>
                <ul class="mt-4 divide-y divide-white/8">
                    @foreach ($order->items as $item)
                        <li class="flex items-center gap-4 py-3">
                            <img src="{{ $item->product?->thumbnail_url ?? asset('images/placeholder.svg') }}" alt="" class="h-16 w-16 rounded-lg bg-ink-800 object-cover">
                            <div class="min-w-0 flex-1">
                                @if ($item->product && ! $item->product->trashed())<a href="{{ route('parts.show', $item->product) }}" class="font-medium hover:text-brand-400">{{ $item->name }}</a>@else<span class="font-medium">{{ $item->name }}</span>@endif
                                <p class="text-xs text-muted">SKU {{ $item->sku }} · {{ money($item->price) }} × {{ $item->qty }}</p>
                            </div>
                            <p class="font-semibold">{{ money($item->total) }}</p>
                        </li>
                    @endforeach
                </ul>
            </section>
            <section class="card p-6"><h2 class="mb-6 font-display text-lg font-bold uppercase">Progress</h2>
                @if ($order->tracking_no)<p class="mb-5 text-sm"><span class="text-muted">Tracking no:</span> <span class="font-mono font-semibold">{{ $order->tracking_no }}</span></p>@endif
                @include('shop.partials.timeline', ['order' => $order])
            </section>
        </div>

        <aside class="space-y-5">
            <div class="card p-6 text-sm">
                <h2 class="font-display text-lg font-bold uppercase">Summary</h2>
                <dl class="mt-4 space-y-2">
                    <div class="flex justify-between"><dt class="text-muted">Subtotal</dt><dd>{{ money($order->subtotal) }}</dd></div>
                    @if ((float) $order->discount > 0)<div class="flex justify-between text-green-400"><dt>Discount {{ $order->coupon_code ? '('.$order->coupon_code.')' : '' }}</dt><dd>− {{ money($order->discount) }}</dd></div>@endif
                    <div class="flex justify-between"><dt class="text-muted">Delivery</dt><dd>{{ (float) $order->delivery_charge > 0 ? money($order->delivery_charge) : 'Free' }}</dd></div>
                    <div class="flex justify-between border-t border-white/10 pt-3 font-display text-xl font-bold"><dt>Total</dt><dd>{{ money($order->total) }}</dd></div>
                </dl>
                @if ($order->refunds->isNotEmpty())<p class="mt-3 text-orange-300">Refunded: {{ money($order->refunds->sum('amount')) }}</p>@endif
            </div>
            <div class="card p-6 text-sm">
                <h2 class="font-display text-lg font-bold uppercase">Delivery address</h2>
                <p class="mt-3 font-semibold">{{ $order->name }}</p><p class="text-muted">{{ $order->phone }}</p><p class="text-muted">{{ $order->full_address }}</p>
            </div>
            <div class="flex flex-col gap-3">
                <a href="{{ route('orders.invoice', $order) }}" class="btn-ghost"><i data-lucide="download" class="h-4 w-4"></i> Download invoice (PDF)</a>
                @if ($order->can_cancel && $order->user_id === auth()->id())
                    <x-modal name="cancel-order" title="Cancel this order?">
                        <form method="POST" action="{{ route('orders.cancel', $order) }}" class="space-y-4">
                            @csrf
                            <p class="text-sm text-muted">Items will be returned to stock. This cannot be undone.</p>
                            <x-input name="reason" label="Reason (optional)" />
                            <div class="flex justify-end gap-3"><button type="button" class="btn-ghost" @click="$dispatch('close-modal','cancel-order')">Keep order</button><button class="btn-primary">Cancel order</button></div>
                        </form>
                    </x-modal>
                    <button type="button" class="btn-ghost text-red-400" @click="$dispatch('open-modal','cancel-order')">Cancel order</button>
                @endif
            </div>
        </aside>
    </div>
</div>
@endsection
