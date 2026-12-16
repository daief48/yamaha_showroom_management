@extends('customer.layout')
@section('title', 'Bike Bookings')
@section('customer_content')
<h2 class="mb-6 font-display text-xl font-semibold">Bike bookings</h2>
@if ($bookings->isEmpty())
    <x-empty-state icon="calendar-check" title="No bike bookings" text="Reserve your next bike with a token amount." action-label="Browse bikes" :action-url="url('/bikes')" />
@else
    <div class="space-y-3">
        @foreach ($bookings as $b)
            <div class="card flex flex-wrap items-center justify-between gap-4 p-5">
                <div>
                    <p class="font-display font-semibold">{{ $b->bike?->name ?? 'Bike' }}</p>
                    <p class="text-xs text-muted">{{ $b->booking_no }} · {{ $b->created_at->format('d M Y') }}@if($b->color) · {{ $b->color }}@endif · Paid {{ money($b->amount_paid) }}</p>
                </div>
                <div class="flex items-center gap-3">
                    <x-status-badge :status="$b->status" />
                    <a href="{{ route('customer.bike-bookings.invoice', $b) }}" class="btn-ghost btn-sm">Invoice</a>
                    @if ($b->bike)<a href="{{ url('/bikes/'.$b->bike->slug) }}" class="btn-ghost btn-sm">View bike</a>@endif
                    @if ($b->status === \App\Enums\BookingStatus::Pending)
                        <form method="POST" action="{{ route('customer.bike-bookings.cancel', $b) }}" onsubmit="return confirm('Cancel this booking?')">@csrf @method('PATCH')<button class="btn-ghost btn-sm text-red-400">Cancel</button></form>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
    <div class="mt-8"><x-pagination :paginator="$bookings" /></div>
@endif
@endsection
