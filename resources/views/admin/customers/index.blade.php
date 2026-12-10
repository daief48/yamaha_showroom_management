@extends('layouts.admin')
@section('title', 'Customers')
@section('content')
<x-admin.page-header title="Customers" subtitle="Registered customers and their activity." />
@include('admin.orders._errors')
<x-admin.table :headers="['Customer', 'Phone', 'Orders|right', 'Bookings|right', 'Bikes|right', 'Spend|right', 'Joined', 'Status', '']" :empty="$customers->isEmpty()" empty-text="No customers found.">
    <x-slot:toolbar>
        <form method="GET" class="flex flex-wrap gap-3"><input type="search" name="q" value="{{ request('q') }}" placeholder="Name, email or phone" class="field !w-64" aria-label="Search">
            <select name="status" class="field !w-40" aria-label="Status"><option value="">Any status</option><option value="active" @selected(request('status') === 'active')>Active</option><option value="inactive" @selected(request('status') === 'inactive')>Inactive</option></select>
            <button class="btn-primary btn-sm">Filter</button><a href="{{ route('admin.customers.index') }}" class="btn-ghost btn-sm">Reset</a></form>
    </x-slot:toolbar>
    @foreach ($customers as $c)
        <tr>
            <td><a href="{{ route('admin.customers.show', $c) }}" class="font-semibold hover:text-brand-500">{{ $c->name }}</a><div class="text-xs text-muted">{{ $c->email }}</div></td>
            <td class="text-muted">{{ $c->phone ?: '-' }}</td>
            <td class="text-right">{{ $c->orders_count }}</td><td class="text-right">{{ $c->service_bookings_count }}</td><td class="text-right">{{ $c->customer_bikes_count }}</td>
            <td class="text-right font-semibold">{{ money($c->spend ?? 0) }}</td>
            <td class="whitespace-nowrap text-muted">{{ $c->created_at->format('d M Y') }}</td>
            <td><x-status-badge :status="$c->is_active ? 'active' : 'inactive'" /></td>
            <td class="whitespace-nowrap text-right"><a href="{{ route('admin.customers.show', $c) }}" class="btn-dark btn-sm">View</a></td>
        </tr>
    @endforeach
    <x-slot:footer>{{ $customers->links() }}</x-slot:footer>
</x-admin.table>
@endsection
