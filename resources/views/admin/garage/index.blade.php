@extends('layouts.admin')
@section('title', 'Customer garage')
@section('content')
<x-admin.page-header title="Customer garage" subtitle="Bikes registered by customers." />
@include('admin.orders._errors')
<x-admin.table :headers="['Bike', 'Owner', 'Reg. no', 'Odometer|right', 'Services|right', '']" :empty="$bikes->isEmpty()" empty-text="No bikes found.">
    <x-slot:toolbar><form method="GET" class="flex gap-3"><input type="search" name="q" value="{{ request('q') }}" placeholder="Brand, model, reg no, owner" class="field !w-72" aria-label="Search"><button class="btn-primary btn-sm">Search</button><a href="{{ route('admin.garage.index') }}" class="btn-ghost btn-sm">Reset</a></form></x-slot:toolbar>
    @foreach ($bikes as $b)
        <tr>
            <td><a href="{{ route('admin.garage.show', $b) }}" class="font-semibold hover:text-brand-500">{{ $b->display_name }}</a><div class="text-xs text-muted">{{ $b->color }}</div></td>
            <td>{{ $b->user?->name }}<div class="text-xs text-muted">{{ $b->user?->phone }}</div></td>
            <td class="font-mono text-xs">{{ $b->reg_no ?: '-' }}</td>
            <td class="text-right">{{ $b->odometer !== null ? number_format($b->odometer).' km' : '-' }}</td>
            <td class="text-right">{{ $b->service_bookings_count }}</td>
            <td class="whitespace-nowrap text-right"><a href="{{ route('admin.garage.show', $b) }}" class="btn-dark btn-sm">View</a> <a href="{{ route('admin.garage.edit', $b) }}" class="btn-dark btn-sm">Edit</a>
                <x-admin.confirm-delete :action="route('admin.garage.destroy', $b)" title="Remove this bike?" text="It will be removed from the owner's garage." icon-only /></td>
        </tr>
    @endforeach
    <x-slot:footer>{{ $bikes->links() }}</x-slot:footer>
</x-admin.table>
@endsection
