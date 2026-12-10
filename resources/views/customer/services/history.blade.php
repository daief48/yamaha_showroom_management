@extends('customer.layout')
@section('title', 'Service History')
@section('customer_content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3"><h2 class="font-display text-xl font-semibold">Service history</h2><p class="text-sm text-muted">Total spent: <span class="font-semibold text-white">{{ money($totalSpent) }}</span></p></div>
@if ($bookings->isEmpty())
    <x-empty-state icon="history" title="No completed services yet" text="Completed services and their invoices will be listed here." />
@else
    <div class="space-y-3">
        @foreach ($bookings as $b)
            <a href="{{ route('customer.services.show', $b) }}" class="card card-hover flex flex-wrap items-center justify-between gap-4 p-5">
                <div><p class="font-display font-semibold">{{ $b->service->name }}</p><p class="text-xs text-muted">{{ $b->scheduled_date->format('d M Y') }} · {{ $b->customerBike?->display_name ?? 'Bike not specified' }} · {{ $b->booking_no }}</p></div>
                <div class="flex items-center gap-4"><x-status-badge :status="$b->service_status" /><span class="font-display font-semibold">{{ money($b->final_cost ?? $b->estimated_cost) }}</span></div>
            </a>
        @endforeach
    </div>
    <div class="mt-8"><x-pagination :paginator="$bookings" /></div>
@endif
@endsection
