@extends('layouts.admin')
@section('title', 'Booking '.$booking->booking_no)
@section('content')
<x-admin.page-header :title="'Booking '.$booking->booking_no" :subtitle="$booking->service?->name.' - '.$booking->scheduled_date->format('d M Y').', '.\App\Services\SlotService::label((string) $booking->time_slot)">
    <x-slot:actions><x-status-badge :status="$booking->status" /><x-status-badge :status="$booking->service_status" /><a href="{{ route('admin.service-bookings.index') }}" class="btn-dark btn-sm">Back</a></x-slot:actions>
</x-admin.page-header>
@include('admin.orders._errors')
<div class="grid gap-6 xl:grid-cols-[1fr_380px]">
    <div class="space-y-6">
        <div class="admin-card grid gap-6 p-5 text-sm sm:grid-cols-3">
            <div><h2 class="mb-2 font-display font-semibold">Customer</h2><p class="font-semibold">{{ $booking->user?->name }}</p><p class="text-muted">{{ $booking->user?->phone }}</p><p class="text-muted">{{ $booking->user?->email }}</p></div>
            <div><h2 class="mb-2 font-display font-semibold">Bike</h2>@if ($booking->customerBike)<p class="font-semibold">{{ $booking->customerBike->display_name }}</p><p class="text-muted">Reg: {{ $booking->customerBike->reg_no ?: '-' }}</p><p class="text-muted">Odometer: {{ $booking->customerBike->odometer !== null ? number_format($booking->customerBike->odometer).' km' : '-' }}</p>@else<p class="text-muted">Not specified</p>@endif</div>
            <div><h2 class="mb-2 font-display font-semibold">Service</h2><p class="font-semibold">{{ $booking->service?->name }}</p><p class="text-muted">Estimated: {{ money($booking->estimated_cost) }}</p><p class="text-muted">Final: {{ $booking->final_cost !== null ? money($booking->final_cost) : '-' }}</p><p class="text-muted">Mechanic: {{ $booking->mechanic?->name ?? 'Unassigned' }}</p></div>
            @if ($booking->notes)<div class="sm:col-span-3"><h2 class="mb-1 font-display font-semibold">Customer notes</h2><p class="text-white/70">{{ $booking->notes }}</p></div>@endif
            @if ($booking->progress_notes)<div class="sm:col-span-3"><h2 class="mb-1 font-display font-semibold">Latest progress note</h2><p class="text-white/70">{{ $booking->progress_notes }}</p></div>@endif
        </div>
        <div class="admin-card p-5">
            <h2 class="mb-4 font-display font-semibold">Timeline</h2>
            <ol class="relative space-y-5 border-l border-white/10 pl-6">
                @forelse ($booking->histories as $h)
                    <li class="relative"><span class="absolute -left-[31px] top-1 h-3 w-3 rounded-full bg-brand-500 ring-4 ring-ink-900"></span>
                        <div class="flex flex-wrap items-center gap-2"><x-status-badge :status="$h->status" /><span class="text-xs text-muted">{{ $h->created_at->format('d M Y, H:i') }} @if($h->user)· {{ $h->user->name }}@endif</span></div>
                        @if ($h->note)<p class="mt-1 text-sm text-white/70">{{ $h->note }}</p>@endif
                    </li>
                @empty<li class="text-sm text-muted">No history yet.</li>@endforelse
            </ol>
        </div>
    </div>
    <div class="space-y-6">
        @if ($booking->status->value === 'pending')
            <div class="admin-card space-y-3 p-5">
                <h2 class="font-display font-semibold">Review request</h2>
                <form method="POST" action="{{ route('admin.service-bookings.confirm', $booking) }}">@csrf<button class="btn-primary btn-sm btn-block">Confirm booking</button></form>
                <form method="POST" action="{{ route('admin.service-bookings.reject', $booking) }}" class="space-y-2 border-t border-white/8 pt-3">@csrf
                    <textarea name="note" rows="2" class="field" placeholder="Reason for rejecting (sent to customer)" required></textarea>
                    <button class="btn-dark btn-sm btn-block !text-red-400">Reject booking</button></form>
            </div>
        @endif
        @if (in_array($booking->status->value, ['pending', 'confirmed']))
            <div class="admin-card p-5">
                <h2 class="mb-3 font-display font-semibold">Assign mechanic</h2>
                <form method="POST" action="{{ route('admin.service-bookings.assign', $booking) }}" class="space-y-3">@csrf
                    <select name="mechanic_id" class="field" required aria-label="Mechanic">
                        <option value="">Choose a mechanic</option>
                        @foreach ($mechanics as $m)<option value="{{ $m->id }}" @selected($booking->mechanic_id === $m->id) @disabled($m->slot_busy && $booking->mechanic_id !== $m->id)>{{ $m->name }}{{ $m->specialty ? ' ('.$m->specialty.')' : '' }} - {{ $m->slot_busy ? 'busy this slot' : 'free' }}, {{ $m->day_load }} job(s) that day</option>@endforeach
                    </select>
                    <button class="btn-primary btn-sm btn-block">Assign</button>
                </form>
            </div>
        @endif
        @if ($booking->status->value === 'confirmed' || $booking->status->value === 'completed')
            <div class="admin-card p-5">
                <h2 class="mb-3 font-display font-semibold">Update progress</h2>
                <form method="POST" action="{{ route('admin.service-bookings.progress', $booking) }}" class="space-y-3">@csrf
                    <select name="service_status" class="field" aria-label="Work status">
                        <option value="{{ $booking->service_status->value }}">{{ $booking->service_status->label() }} (current)</option>
                        @foreach ($nextStatuses as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach
                    </select>
                    <textarea name="progress_notes" rows="3" class="field" placeholder="Progress note (shown to customer)">{{ old('progress_notes') }}</textarea>
                    <input type="number" step="0.01" min="0" name="final_cost" value="{{ old('final_cost', $booking->final_cost) }}" class="field" placeholder="Final cost (BDT)" aria-label="Final cost">
                    <button class="btn-primary btn-sm btn-block">Save &amp; notify customer</button>
                </form>
            </div>
        @endif
        @if ($canCancel)
            <div class="admin-card p-5"><form method="POST" action="{{ route('admin.service-bookings.cancel', $booking) }}" class="space-y-2">@csrf
                <input type="text" name="note" class="field" placeholder="Cancellation reason (optional)">
                <button class="btn-dark btn-sm btn-block !text-red-400" onclick="return confirm('Cancel this booking?')">Cancel booking</button></form></div>
        @endif
    </div>
</div>
@endsection
