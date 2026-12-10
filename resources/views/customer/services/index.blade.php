@extends('customer.layout')
@section('title', 'Service Appointments')
@section('customer_content')
<div class="mb-6 flex items-center justify-between"><h2 class="font-display text-xl font-semibold">Service appointments</h2><a href="{{ route('service.book') }}" class="btn-primary btn-sm"><i data-lucide="plus" class="h-4 w-4"></i> Book a service</a></div>
@if ($bookings->isEmpty())
    <x-empty-state icon="wrench" title="No appointments" text="Book a slot at our workshop in under a minute." action-label="Book a service" :action-url="route('service.book')" />
@else
    <div class="space-y-3">
        @foreach ($bookings as $b)
            <a href="{{ route('customer.services.show', $b) }}" class="card card-hover flex flex-wrap items-center justify-between gap-4 p-5">
                <div>
                    <p class="font-display font-semibold">{{ $b->service->name }}</p>
                    <p class="text-xs text-muted">{{ $b->booking_no }} · {{ $b->scheduled_date->format('D, d M Y') }} · {{ \App\Services\SlotService::label((string) $b->time_slot) }}@if($b->customerBike) · {{ $b->customerBike->display_name }}@endif</p>
                </div>
                <div class="flex items-center gap-3"><x-status-badge :status="$b->status" /><x-status-badge :status="$b->service_status" /></div>
            </a>
        @endforeach
    </div>
    <div class="mt-8"><x-pagination :paginator="$bookings" /></div>
@endif
@endsection
