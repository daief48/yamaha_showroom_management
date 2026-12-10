@extends('layouts.admin')
@section('title', 'Refunds')
@section('content')
<x-admin.page-header title="Refunds" :subtitle="'Pending payout: '.money($pendingTotal)">
    <x-slot:actions><a href="{{ route('admin.payments.index') }}" class="btn-dark btn-sm">Payments</a></x-slot:actions>
</x-admin.page-header>
@include('admin.orders._errors')
<x-admin.table :headers="['Order', 'Amount|right', 'Reason', 'Status', 'Processed by', 'Date', '']" :empty="$refunds->isEmpty()" empty-text="No refunds yet.">
    <x-slot:toolbar>
        <form method="GET" class="flex gap-3"><select name="status" class="field" aria-label="Status" onchange="this.form.submit()"><option value="">All statuses</option>@foreach (['pending', 'completed', 'failed'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>@endforeach</select></form>
    </x-slot:toolbar>
    @foreach ($refunds as $r)
        <tr>
            <td>@if($r->order)<a href="{{ route('admin.orders.show', $r->order) }}" class="font-semibold hover:text-brand-500">{{ $r->order->order_no }}</a><div class="text-xs text-muted">{{ $r->order->name }}</div>@endif</td>
            <td class="text-right font-semibold">{{ money($r->amount, 2) }}</td>
            <td class="text-muted">{{ $r->reason ?: '-' }}</td>
            <td><x-status-badge :status="$r->status === 'completed' ? 'paid' : $r->status" :label="ucfirst($r->status)" /></td>
            <td class="text-muted">{{ $r->processor?->name ?? '-' }}</td>
            <td class="whitespace-nowrap text-muted">{{ ($r->refunded_at ?? $r->created_at)->format('d M Y, H:i') }}</td>
            <td class="text-right">@if ($r->status === 'pending')<form method="POST" action="{{ route('admin.payments.refunds.process', $r) }}" onsubmit="return confirm('Mark this refund as paid out?')">@csrf<button class="btn-primary btn-sm">Process</button></form>@endif</td>
        </tr>
    @endforeach
    <x-slot:footer>{{ $refunds->links() }}</x-slot:footer>
</x-admin.table>
@endsection
