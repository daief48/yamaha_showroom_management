@extends('layouts.admin')
@section('title', 'Booking '.$booking->booking_no)
@section('content')
<x-admin.page-header :title="'Booking '.$booking->booking_no" :subtitle="$booking->bike?->full_name">
    <x-slot:actions>
        <a href="{{ route('admin.bike-bookings.invoice', $booking) }}" target="_blank" class="btn-ghost btn-sm"><i data-lucide="file-text" class="h-4 w-4"></i>Invoice PDF</a>
        <a href="{{ route('admin.bike-bookings.index') }}" class="btn-ghost btn-sm"><i data-lucide="arrow-left" class="h-4 w-4"></i>Back</a>
    </x-slot:actions>
</x-admin.page-header>
<div class="grid gap-6 lg:grid-cols-3">
    <section class="admin-card p-6 lg:col-span-2">
        <div class="mb-5 flex items-center justify-between"><h2 class="font-display text-lg font-semibold">Details</h2><x-status-badge :status="$booking->status" /></div>
        <dl class="grid gap-5 text-sm sm:grid-cols-2">
            <div><dt class="label">Customer</dt><dd>{{ $booking->user?->name }}<div class="text-xs text-muted">{{ $booking->user?->email }} {{ $booking->user?->phone }}</div></dd></div>
            <div><dt class="label">Bike</dt><dd>{{ $booking->bike?->full_name ?? 'Deleted bike' }}@if ($booking->bike)<div class="text-xs text-muted">{{ money($booking->bike->final_price) }} · {{ $booking->bike->stock }} in stock</div>@endif</dd></div>
            <div><dt class="label">Color</dt><dd>{{ $booking->color ?: '—' }}</dd></div>
            <div><dt class="label">Amount paid</dt><dd>{{ money($booking->amount_paid) }}</dd></div>
            <div><dt class="label">Booked on</dt><dd>{{ $booking->created_at?->format('d M Y, H:i') }}</dd></div>
            <div class="sm:col-span-2"><dt class="label">Notes</dt><dd class="whitespace-pre-line text-muted">{{ $booking->notes ?: '—' }}</dd></div>
        </dl>
    </section>
    <section class="admin-card h-fit p-6">
        <h2 class="mb-4 font-display text-lg font-semibold">Update status</h2>
        @if ($next)
            <form method="POST" action="{{ route('admin.bike-bookings.status', $booking) }}" class="space-y-4">
                @csrf @method('PATCH')
                <div><x-label for="status">New status</x-label><select name="status" id="status" class="field" required>@foreach ($next as $s)<option value="{{ $s }}">{{ \App\Enums\BookingStatus::from($s)->label() }}</option>@endforeach</select><x-error name="status" /></div>
                <p class="text-xs text-muted">Marking a booking <strong>Completed</strong> records the sale and removes one unit from bike stock.</p>
                <div><x-label for="admin_note">Note to customer (optional)</x-label><textarea name="admin_note" id="admin_note" rows="3" class="field" maxlength="500">{{ old('admin_note') }}</textarea><x-error name="admin_note" /></div>
                <button class="btn-primary btn-block">Update &amp; notify customer</button>
            </form>
        @else
            <p class="text-sm text-muted">This booking is {{ $booking->status->label() }} — no further changes.</p>
        @endif
    </section>
</div>
@endsection
