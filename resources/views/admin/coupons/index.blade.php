@extends('layouts.admin')
@section('title', 'Coupons')
@section('content')
<x-admin.page-header title="Coupons" subtitle="Discount codes for the storefront.">
    <x-slot:actions><a href="{{ route('admin.coupons.create') }}" class="btn-primary btn-sm"><i data-lucide="plus" class="h-4 w-4"></i>New coupon</a></x-slot:actions>
</x-admin.page-header>
@include('admin.orders._errors')
<x-admin.table :headers="['Code', 'Discount', 'Min order|right', 'Usage', 'Valid', 'Status', '']" :empty="$coupons->isEmpty()" empty-text="No coupons found.">
    <x-slot:toolbar><form method="GET" class="flex flex-wrap gap-3"><input type="search" name="q" value="{{ request('q') }}" placeholder="Search code" class="field !w-56" aria-label="Search">
        <select name="status" class="field !w-40" aria-label="Status"><option value="">All</option>@foreach (['active', 'inactive', 'expired'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>@endforeach</select>
        <button class="btn-primary btn-sm">Filter</button><a href="{{ route('admin.coupons.index') }}" class="btn-ghost btn-sm">Reset</a></form></x-slot:toolbar>
    @foreach ($coupons as $c)
        <tr>
            <td class="font-mono font-semibold">{{ $c->code }}</td>
            <td>{{ $c->type === 'percent' ? rtrim(rtrim(number_format($c->value, 2), '0'), '.').'%' : money($c->value) }}@if($c->max_discount)<div class="text-xs text-muted">max {{ money($c->max_discount) }}</div>@endif</td>
            <td class="text-right">{{ $c->min_order ? money($c->min_order) : '-' }}</td>
            <td>{{ $c->used_count }} / {{ $c->usage_limit ?? '∞' }}</td>
            <td class="whitespace-nowrap text-xs text-muted">{{ $c->starts_at?->format('d M Y') ?? 'Now' }} → {{ $c->expires_at?->format('d M Y') ?? 'No expiry' }}</td>
            <td>@if($c->expires_at && $c->expires_at->isPast())<x-badge color="red">Expired</x-badge>@else<x-status-badge :status="$c->is_active ? 'active' : 'inactive'" />@endif</td>
            <td class="whitespace-nowrap text-right">
                <form method="POST" action="{{ route('admin.coupons.toggle', $c) }}" class="inline">@csrf<button class="btn-dark btn-sm">{{ $c->is_active ? 'Disable' : 'Enable' }}</button></form>
                <a href="{{ route('admin.coupons.edit', $c) }}" class="btn-dark btn-sm">Edit</a>
                <x-admin.confirm-delete :action="route('admin.coupons.destroy', $c)" title="Delete coupon?" text="Coupons used on orders are deactivated instead." icon-only /></td>
        </tr>
    @endforeach
    <x-slot:footer>{{ $coupons->links() }}</x-slot:footer>
</x-admin.table>
@endsection
