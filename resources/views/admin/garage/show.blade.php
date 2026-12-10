@extends('layouts.admin')
@section('title', $bike->display_name)
@section('content')
<x-admin.page-header :title="$bike->display_name" :subtitle="'Owner: '.$bike->user?->name">
    <x-slot:actions><a href="{{ route('admin.garage.edit', $bike) }}" class="btn-primary btn-sm">Edit</a><a href="{{ route('admin.garage.index') }}" class="btn-dark btn-sm">Back</a></x-slot:actions>
</x-admin.page-header>
<div class="grid gap-6 lg:grid-cols-2">
    <div class="admin-card p-5 text-sm"><dl class="grid grid-cols-[140px_1fr] gap-y-2">
        <dt class="text-muted">Owner</dt><dd>@if($bike->user && auth()->user()->hasPermission('customers.manage'))<a class="text-brand-500 hover:underline" href="{{ route('admin.customers.show', $bike->user) }}">{{ $bike->user->name }}</a>@else{{ $bike->user?->name }}@endif</dd>
        <dt class="text-muted">Brand / model</dt><dd>{{ $bike->brand }} {{ $bike->model }}</dd><dt class="text-muted">Year</dt><dd>{{ $bike->year ?: '-' }}</dd>
        <dt class="text-muted">Registration</dt><dd>{{ $bike->reg_no ?: '-' }}</dd><dt class="text-muted">Colour</dt><dd>{{ $bike->color ?: '-' }}</dd>
        <dt class="text-muted">Odometer</dt><dd>{{ $bike->odometer !== null ? number_format($bike->odometer).' km' : '-' }}</dd><dt class="text-muted">Notes</dt><dd>{{ $bike->notes ?: '-' }}</dd></dl></div>
    <div class="admin-card overflow-hidden"><div class="border-b border-white/8 px-5 py-4 font-display font-semibold">Service history</div>
        @forelse ($bike->serviceBookings as $s)<div class="flex items-center justify-between border-b border-white/5 px-5 py-3 text-sm last:border-0"><div>@can('bookings.manage')<a href="{{ route('admin.service-bookings.show', $s) }}" class="font-semibold hover:text-brand-500">{{ $s->booking_no }}</a>@else<span class="font-semibold">{{ $s->booking_no }}</span>@endcan<div class="text-xs text-muted">{{ $s->service?->name }} · {{ $s->scheduled_date->format('d M Y') }}</div></div><x-status-badge :status="$s->service_status" /></div>
        @empty<p class="px-5 py-8 text-center text-sm text-muted">No service history.</p>@endforelse</div>
</div>
@endsection
