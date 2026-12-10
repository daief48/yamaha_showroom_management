@extends('customer.layout')
@section('title', 'Test Rides')
@section('customer_content')
<h2 class="mb-6 font-display text-xl font-semibold">Test rides</h2>
@if ($rides->isEmpty())
    <x-empty-state icon="gauge" title="No test rides booked" text="Feel the bike before you buy it." action-label="Browse bikes" :action-url="url('/bikes')" />
@else
    <div class="space-y-3">
        @foreach ($rides as $r)
            <div class="card flex flex-wrap items-center justify-between gap-4 p-5">
                <div><p class="font-display font-semibold">{{ $r->bike?->name ?? 'Bike' }}</p><p class="text-xs text-muted">{{ $r->preferred_date->format('D, d M Y') }} · {{ $r->time_slot }}</p></div>
                <div class="flex items-center gap-3">
                    <x-status-badge :status="$r->status" />
                    @if (in_array($r->status->value ?? $r->status, ['pending', 'confirmed']))
                        <form method="POST" action="{{ url('/test-ride/'.$r->id) }}" onsubmit="return confirm('Cancel this test ride?')">@csrf @method('DELETE')<button class="btn-ghost btn-sm text-red-400">Cancel</button></form>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
    <div class="mt-8"><x-pagination :paginator="$rides" /></div>
@endif
@endsection
