@extends('customer.layout')
@section('title', 'My Orders')
@section('customer_content')
<h2 class="mb-6 font-display text-xl font-semibold">My orders</h2>
@if ($orders->isEmpty())
    <x-empty-state icon="shopping-bag" title="No orders yet" text="Your spare-parts orders will show up here." action-label="Shop spare parts" :action-url="url('/parts')" />
@else
    <div class="space-y-3">
        @foreach ($orders as $o)
            <a href="{{ url('/orders/'.$o->order_no) }}" class="card card-hover flex flex-wrap items-center justify-between gap-4 p-5">
                <div><p class="font-display font-semibold">{{ $o->order_no }}</p><p class="text-xs text-muted">{{ $o->created_at->format('d M Y') }} · {{ $o->items_count }} {{ Str::plural('item', $o->items_count) }}</p></div>
                <div class="flex items-center gap-4"><x-status-badge :status="$o->status" /><x-status-badge :status="$o->payment_status" /><span class="font-display font-semibold">{{ money($o->total) }}</span></div>
            </a>
        @endforeach
    </div>
    <div class="mt-8"><x-pagination :paginator="$orders" /></div>
@endif
@endsection
