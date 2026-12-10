@extends('layouts.admin')
@section('title', 'Workshop schedule')
@section('content')
<x-admin.page-header :title="'Schedule - '.$date->format('l, d M Y')" :subtitle="$total.' appointment(s), '.$unassigned.' without a mechanic'">
    <x-slot:actions>
        <a href="{{ route('admin.service-bookings.schedule', ['date' => $date->copy()->subDay()->toDateString()]) }}" class="btn-dark btn-sm" aria-label="Previous day"><i data-lucide="chevron-left" class="h-4 w-4"></i></a>
        <form method="GET" class="flex gap-2"><input type="date" name="date" value="{{ $date->toDateString() }}" class="field !py-2" aria-label="Date" onchange="this.form.submit()"></form>
        <a href="{{ route('admin.service-bookings.schedule', ['date' => $date->copy()->addDay()->toDateString()]) }}" class="btn-dark btn-sm" aria-label="Next day"><i data-lucide="chevron-right" class="h-4 w-4"></i></a>
        <a href="{{ route('admin.service-bookings.index') }}" class="btn-ghost btn-sm">All bookings</a>
    </x-slot:actions>
</x-admin.page-header>
<div class="grid gap-6 xl:grid-cols-[1fr_320px]">
    <div class="space-y-4">
        @forelse ($bySlot as $slot => $items)
            <div class="admin-card overflow-hidden">
                <div class="border-b border-white/8 bg-white/[0.02] px-5 py-3 font-display font-semibold">{{ \App\Services\SlotService::label((string) $slot) }} <span class="ml-2 text-xs text-muted">{{ $items->count() }} booking(s)</span></div>
                @foreach ($items as $b)
                    <a href="{{ route('admin.service-bookings.show', $b) }}" class="flex flex-wrap items-center justify-between gap-3 border-b border-white/5 px-5 py-3 text-sm transition last:border-0 hover:bg-white/[0.03]">
                        <div><span class="font-semibold">{{ $b->service?->name }}</span><div class="text-xs text-muted">{{ $b->booking_no }} · {{ $b->user?->name }} · {{ $b->customerBike?->display_name ?? 'No bike' }}</div></div>
                        <div class="flex items-center gap-3"><span class="text-xs {{ $b->mechanic ? 'text-white/70' : 'text-amber-400' }}">{{ $b->mechanic?->name ?? 'Unassigned' }}</span><x-status-badge :status="$b->status" /><x-status-badge :status="$b->service_status" /></div>
                    </a>
                @endforeach
            </div>
        @empty
            <x-empty-state icon="calendar-x" title="Nothing scheduled" text="There are no appointments on this date." />
        @endforelse
    </div>
    <div class="admin-card h-fit p-5">
        <h2 class="mb-3 font-display font-semibold">Mechanic load</h2>
        @forelse ($mechanics as $m)
            <div class="flex justify-between border-b border-white/5 py-2 text-sm last:border-0"><span>{{ $m->name }}</span><span class="text-muted">{{ ($byMechanic[$m->id] ?? collect())->count() }} job(s)</span></div>
        @empty
            <p class="text-sm text-muted">No active mechanics.</p>
        @endforelse
    </div>
</div>
@endsection
