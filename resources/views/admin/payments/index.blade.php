@extends('layouts.admin')
@section('title', 'Payments')
@section('content')
<x-admin.page-header title="Payments" :subtitle="'Total collected: '.money($totalPaid)">
    <x-slot:actions><a href="{{ route('admin.payments.refunds') }}" class="btn-ghost btn-sm"><i data-lucide="undo-2" class="h-4 w-4"></i>Refunds</a></x-slot:actions>
</x-admin.page-header>
@include('admin.orders._errors')
<x-admin.table :headers="['Order', 'Method', 'Amount|right', 'Status', 'Transaction', 'Date', '']" :empty="$payments->isEmpty()" empty-text="No payments found.">
    <x-slot:toolbar>
        <form method="GET" class="grid w-full gap-3 sm:grid-cols-2 lg:grid-cols-6">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Order no, tran id, name" class="field lg:col-span-2" aria-label="Search">
            <select name="status" class="field" aria-label="Status"><option value="">All statuses</option>@foreach ($statuses as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select>
            <select name="method" class="field" aria-label="Method"><option value="">All methods</option>@foreach ($methods as $k => $v)<option value="{{ $k }}" @selected(request('method') === $k)>{{ $v }}</option>@endforeach</select>
            <input type="date" name="from" value="{{ request('from') }}" class="field" aria-label="From"><input type="date" name="to" value="{{ request('to') }}" class="field" aria-label="To">
            <div class="flex gap-2"><button class="btn-primary btn-sm">Filter</button><a href="{{ route('admin.payments.index') }}" class="btn-ghost btn-sm">Reset</a></div>
        </form>
    </x-slot:toolbar>
    @foreach ($payments as $p)
        <tr>
            <td>@if($p->order)<a href="{{ route('admin.payments.show', $p) }}" class="font-semibold hover:text-brand-500">{{ $p->order->order_no }}</a><div class="text-xs text-muted">{{ $p->order->name }}</div>@endif</td>
            <td>{{ $p->method?->label() }}</td>
            <td class="text-right font-semibold">{{ money($p->amount) }}@if($p->refunded_amount > 0)<div class="text-xs text-muted">refunded {{ money($p->refunded_amount) }}</div>@endif</td>
            <td><x-status-badge :status="$p->status" /></td>
            <td class="font-mono text-xs text-muted">{{ $p->tran_id ?: '-' }}</td>
            <td class="whitespace-nowrap text-muted">{{ $p->created_at->format('d M Y, H:i') }}</td>
            <td class="text-right"><a href="{{ route('admin.payments.show', $p) }}" class="btn-dark btn-sm">Details</a></td>
        </tr>
    @endforeach
    <x-slot:footer>{{ $payments->links() }}</x-slot:footer>
</x-admin.table>
@endsection
