@extends('layouts.admin')
@section('title', 'Bike bookings')
@section('content')
<x-admin.page-header title="Bike bookings" subtitle="Customer bike reservations." />
<x-admin.table :headers="['Booking', 'Customer', 'Bike', 'Paid|right', 'Status', '']" :empty="$bookings->isEmpty()" empty-text="No bike bookings found.">
    <x-slot:toolbar>
        <form method="GET" class="flex w-full flex-wrap items-center gap-3">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Booking no, customer, bike…" class="field !w-60">
            <select name="status" class="field !w-40"><option value="">All statuses</option>@foreach ($statuses as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>@endforeach</select>
            <input type="date" name="from" value="{{ request('from') }}" class="field !w-40" aria-label="From">
            <input type="date" name="to" value="{{ request('to') }}" class="field !w-40" aria-label="To">
            <button class="btn-dark btn-sm">Filter</button>
            @if (request()->hasAny(['q', 'status', 'from', 'to']))<a href="{{ route('admin.bike-bookings.index') }}" class="text-xs text-muted hover:text-white">Reset</a>@endif
        </form>
    </x-slot:toolbar>
    @foreach ($bookings as $b)
        <tr>
            <td><a href="{{ route('admin.bike-bookings.show', $b) }}" class="font-medium hover:text-brand-400">{{ $b->booking_no }}</a><div class="text-xs text-muted">{{ $b->created_at?->format('d M Y') }}</div></td>
            <td>{{ $b->user?->name ?? '—' }}<div class="text-xs text-muted">{{ $b->user?->email }}</div></td>
            <td>{{ $b->bike?->full_name ?? 'Deleted bike' }}<div class="text-xs text-muted">{{ $b->color }}</div></td>
            <td class="text-right">{{ money($b->amount_paid) }}</td>
            <td><x-status-badge :status="$b->status" /></td>
            <td class="text-right"><a href="{{ route('admin.bike-bookings.show', $b) }}" class="btn-dark btn-sm">Manage</a></td>
        </tr>
    @endforeach
    <x-slot:footer><x-pagination :paginator="$bookings" /></x-slot:footer>
</x-admin.table>
@endsection
