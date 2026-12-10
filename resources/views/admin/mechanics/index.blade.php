@extends('layouts.admin')
@section('title', 'Mechanics')
@section('content')
<x-admin.page-header title="Mechanics" subtitle="Workshop team and current workload.">
    <x-slot:actions><a href="{{ route('admin.mechanics.create') }}" class="btn-primary btn-sm"><i data-lucide="plus" class="h-4 w-4"></i>Add mechanic</a></x-slot:actions>
</x-admin.page-header>
@include('admin.orders._errors')
<x-admin.table :headers="['Mechanic', 'Specialty', 'Today|right', 'Upcoming|right', 'In progress|right', 'Completed|right', 'Status', '']" :empty="$mechanics->isEmpty()" empty-text="No mechanics yet.">
    <x-slot:toolbar><form method="GET" class="flex gap-3"><input type="search" name="q" value="{{ request('q') }}" placeholder="Search mechanics" class="field !w-64" aria-label="Search"><button class="btn-primary btn-sm">Search</button></form></x-slot:toolbar>
    @foreach ($mechanics as $m)
        <tr>
            <td class="font-semibold">{{ $m->name }}<div class="text-xs font-normal text-muted">{{ $m->phone }} {{ $m->email }}</div></td>
            <td class="text-muted">{{ $m->specialty ?: '-' }}</td>
            <td class="text-right">{{ $m->today_count }}</td><td class="text-right">{{ $m->upcoming_count }}</td><td class="text-right">{{ $m->active_jobs }}</td><td class="text-right">{{ $m->completed_count }}</td>
            <td><x-status-badge :status="$m->is_active ? 'active' : 'inactive'" /></td>
            <td class="whitespace-nowrap text-right"><a href="{{ route('admin.mechanics.edit', $m) }}" class="btn-dark btn-sm">Edit</a><x-admin.confirm-delete :action="route('admin.mechanics.destroy', $m)" title="Delete mechanic?" text="Mechanics with bookings are deactivated instead." icon-only /></td>
        </tr>
    @endforeach
    <x-slot:footer>{{ $mechanics->links() }}</x-slot:footer>
</x-admin.table>
@endsection
