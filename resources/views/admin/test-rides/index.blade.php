@extends('layouts.admin')
@section('title', 'Test rides')
@section('content')
<x-admin.page-header title="Test ride bookings" subtitle="Review, confirm and complete customer test rides." />
<x-admin.table :headers="['Customer', 'Bike', 'Date', 'Status', '']" :empty="$rides->isEmpty()" empty-text="No test ride bookings found.">
    <x-slot:toolbar>
        <form method="GET" class="flex w-full flex-wrap items-center gap-3">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Name, phone, bike…" class="field !w-56">
            <select name="status" class="field !w-40"><option value="">All statuses</option>@foreach ($statuses as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>@endforeach</select>
            <input type="date" name="date" value="{{ request('date') }}" class="field !w-44" aria-label="Preferred date">
            <button class="btn-dark btn-sm">Filter</button>
            @if (request()->hasAny(['q', 'status', 'date']))<a href="{{ route('admin.test-rides.index') }}" class="text-xs text-muted hover:text-white">Reset</a>@endif
        </form>
    </x-slot:toolbar>
    @foreach ($rides as $r)
        <tr>
            <td><a href="{{ route('admin.test-rides.show', $r) }}" class="font-medium hover:text-brand-400">{{ $r->name }}</a><div class="text-xs text-muted">{{ $r->phone }}</div></td>
            <td>{{ $r->bike?->full_name ?? 'Deleted bike' }}</td>
            <td>{{ $r->preferred_date?->format('d M Y') }}<div class="text-xs text-muted">{{ $r->time_slot }}</div></td>
            <td><x-status-badge :status="$r->status" /></td>
            <td class="text-right"><a href="{{ route('admin.test-rides.show', $r) }}" class="btn-dark btn-sm">Manage</a></td>
        </tr>
    @endforeach
    <x-slot:footer><x-pagination :paginator="$rides" /></x-slot:footer>
</x-admin.table>
@endsection
