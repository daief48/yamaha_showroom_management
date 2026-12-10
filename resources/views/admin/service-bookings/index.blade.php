@extends('layouts.admin')
@section('title', 'Service bookings')
@section('content')
<x-admin.page-header title="Service bookings" :subtitle="$todayCount.' appointment(s) scheduled today'">
    <x-slot:actions><a href="{{ route('admin.service-bookings.schedule') }}" class="btn-primary btn-sm"><i data-lucide="calendar-days" class="h-4 w-4"></i>Today's schedule</a></x-slot:actions>
</x-admin.page-header>
@include('admin.orders._errors')
<x-admin.table :headers="['Booking', 'Customer', 'Service', 'Date & slot', 'Mechanic', 'Booking', 'Work status', '']" :empty="$bookings->isEmpty()" empty-text="No service bookings match your filters.">
    <x-slot:toolbar>
        <form method="GET" class="grid w-full gap-3 sm:grid-cols-2 lg:grid-cols-6">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Booking no, customer" class="field" aria-label="Search">
            <select name="status" class="field" aria-label="Booking status"><option value="">All bookings</option>@foreach ($statuses as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select>
            <select name="service_status" class="field" aria-label="Work status"><option value="">All work status</option>@foreach ($serviceStatuses as $k => $v)<option value="{{ $k }}" @selected(request('service_status') === $k)>{{ $v }}</option>@endforeach</select>
            <select name="mechanic" class="field" aria-label="Mechanic"><option value="">All mechanics</option>@foreach ($mechanics as $m)<option value="{{ $m->id }}" @selected(request('mechanic') == $m->id)>{{ $m->name }}</option>@endforeach</select>
            <input type="date" name="date" value="{{ request('date') }}" class="field" aria-label="Date">
            <div class="flex gap-2"><button class="btn-primary btn-sm">Filter</button><a href="{{ route('admin.service-bookings.index') }}" class="btn-ghost btn-sm">Reset</a></div>
        </form>
    </x-slot:toolbar>
    @foreach ($bookings as $b)
        <tr>
            <td><a href="{{ route('admin.service-bookings.show', $b) }}" class="font-semibold hover:text-brand-500">{{ $b->booking_no }}</a></td>
            <td>{{ $b->user?->name }}<div class="text-xs text-muted">{{ $b->customerBike?->display_name }}</div></td>
            <td>{{ $b->service?->name }}</td>
            <td class="whitespace-nowrap">{{ $b->scheduled_date->format('d M Y') }}<div class="text-xs text-muted">{{ \App\Services\SlotService::label((string) $b->time_slot) }}</div></td>
            <td>{{ $b->mechanic?->name ?? '-' }}</td>
            <td><x-status-badge :status="$b->status" /></td>
            <td><x-status-badge :status="$b->service_status" /></td>
            <td class="text-right"><a href="{{ route('admin.service-bookings.show', $b) }}" class="btn-dark btn-sm">Open</a></td>
        </tr>
    @endforeach
    <x-slot:footer>{{ $bookings->links() }}</x-slot:footer>
</x-admin.table>
@endsection
