@extends('layouts.app')
@section('title', 'My orders')
@section('content')
<div class="container-x py-10">
    <x-breadcrumb :items="['My orders' => null]" />
    <h1 class="mt-4 font-display text-3xl font-bold uppercase sm:text-4xl">My orders</h1>
    @if ($orders->isEmpty())
        <x-empty-state class="mt-8" icon="package" title="No orders yet" text="Your spare-parts orders will appear here." action-label="Shop spare parts" :action-url="route('parts.index')" />
    @else
        <div class="mt-8 space-y-4">
            @foreach ($orders as $o)
                <a href="{{ route('orders.show', $o) }}" class="card card-hover flex flex-wrap items-center justify-between gap-4 p-5">
                    <div><p class="font-display font-bold">{{ $o->order_no }}</p><p class="text-xs text-muted">{{ $o->placed_at?->format('d M Y') }} · {{ $o->items_count }} item(s)</p></div>
                    <div class="flex items-center gap-3"><x-status-badge :status="$o->status" /><x-status-badge :status="$o->payment_status" /><span class="font-display text-lg font-bold">{{ money($o->total) }}</span></div>
                </a>
            @endforeach
        </div>
        <div class="mt-8">{{ $orders->links() }}</div>
    @endif
</div>
@endsection
