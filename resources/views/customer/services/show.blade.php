@extends('customer.layout')
@section('title', 'Service '.$booking->booking_no)
@php
    $cancelled = $booking->service_status === \App\Enums\ServiceStatus::Cancelled;
    $currentIdx = collect($steps)->search(fn ($s) => $s === $booking->service_status);
    $currentIdx = $currentIdx === false ? -1 : $currentIdx;
@endphp
@section('customer_content')
<div class="space-y-6">
    <div class="card p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="eyebrow">{{ $booking->booking_no }}</p>
                <h2 class="mt-1 font-display text-2xl font-bold">{{ $booking->service->name }}</h2>
                <p class="mt-1 text-sm text-muted">{{ $booking->scheduled_date->format('l, d M Y') }} · {{ \App\Services\SlotService::label((string) $booking->time_slot) }}</p>
            </div>
            <div class="flex items-center gap-2"><x-status-badge :status="$booking->status" /><x-status-badge :status="$booking->service_status" /></div>
        </div>
        <dl class="mt-6 grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
            <div><dt class="text-xs text-muted">Bike</dt><dd>{{ $booking->customerBike?->display_name ?? '-' }}</dd></div>
            <div><dt class="text-xs text-muted">Mechanic</dt><dd>{{ $booking->mechanic?->name ?? 'To be assigned' }}</dd></div>
            <div><dt class="text-xs text-muted">Estimated cost</dt><dd>{{ money($booking->estimated_cost) }} <span class="text-[10px] uppercase text-muted">estimate</span></dd></div>
            <div><dt class="text-xs text-muted">Final cost</dt><dd class="font-semibold">{{ $booking->final_cost !== null ? money($booking->final_cost) : 'Pending completion' }}</dd></div>
        </dl>
        @if ($booking->notes)<p class="mt-5 rounded-xl bg-white/5 p-4 text-sm"><span class="text-xs text-muted">Your notes</span><br>{{ $booking->notes }}</p>@endif
        @if ($booking->progress_notes)<p class="mt-3 rounded-xl bg-brand-500/10 p-4 text-sm"><span class="text-xs text-muted">Workshop note</span><br>{{ $booking->progress_notes }}</p>@endif
        @if ($canCancel)
            <form method="POST" action="{{ route('customer.services.cancel', $booking) }}" class="mt-5" onsubmit="return confirm('Cancel this appointment?')">@csrf @method('PATCH')<button class="btn-ghost btn-sm text-red-400">Cancel appointment</button></form>
        @endif
    </div>

    <div class="card p-6">
        <h3 class="font-display text-lg font-semibold">Progress tracker</h3>
        @if ($cancelled)
            <p class="mt-4 rounded-xl bg-red-500/10 p-4 text-sm text-red-300">This appointment was {{ $booking->status->label() }}.</p>
        @else
            <ol class="mt-6 grid gap-4 sm:grid-cols-5" data-reveal-group>
                @foreach ($steps as $i => $s)
                    @php $done = $i <= $currentIdx; $now = $i === $currentIdx; @endphp
                    <li class="relative flex items-center gap-3 sm:flex-col sm:text-center">
                        <span class="relative z-10 flex h-10 w-10 shrink-0 items-center justify-center rounded-full border-2 transition {{ $done ? 'border-brand-500 bg-brand-500 text-white' : 'border-white/15 text-muted' }} {{ $now ? 'shadow-glow' : '' }}">
                            @if ($now)<span class="absolute inset-0 animate-ping rounded-full bg-brand-500/40 motion-reduce:hidden"></span>@endif
                            <i data-lucide="{{ $done ? 'check' : 'circle' }}" class="relative h-4 w-4"></i>
                        </span>
                        @unless ($loop->last)<span class="absolute left-5 top-10 hidden h-full w-0.5 sm:hidden {{ $done && $i < $currentIdx ? 'bg-brand-500' : 'bg-white/10' }}"></span>
                        <span class="absolute left-[calc(50%+1.5rem)] top-5 hidden h-0.5 w-[calc(100%-2rem)] sm:block {{ $i < $currentIdx ? 'bg-brand-500' : 'bg-white/10' }}"></span>@endunless
                        <span class="text-sm {{ $done ? 'font-semibold text-white' : 'text-muted' }}">{{ $s->label() }}</span>
                    </li>
                @endforeach
            </ol>
        @endif

        <h4 class="mt-8 text-sm font-semibold text-white/80">Timeline</h4>
        <ul class="mt-3 space-y-4 border-l border-white/10 pl-5">
            @foreach ($booking->histories as $h)
                <li class="relative">
                    <span class="absolute -left-[26px] top-1 h-2.5 w-2.5 rounded-full bg-brand-500"></span>
                    <p class="text-sm font-medium">{{ $h->status->label() }}</p>
                    @if ($h->note)<p class="text-xs text-muted">{{ $h->note }}</p>@endif
                    <p class="text-[11px] text-muted">{{ $h->created_at->format('d M Y, g:i A') }}</p>
                </li>
            @endforeach
        </ul>
    </div>
</div>
@endsection
