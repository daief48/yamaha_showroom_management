@extends('layouts.admin')
@section('title', 'Payment #'.$payment->id)
@section('content')
<x-admin.page-header :title="'Payment #'.$payment->id" :subtitle="$payment->method?->label().' - '.money($payment->amount)">
    <x-slot:actions><x-status-badge :status="$payment->status" /><a href="{{ route('admin.payments.index') }}" class="btn-dark btn-sm">Back</a></x-slot:actions>
</x-admin.page-header>
@include('admin.orders._errors')
<div class="grid gap-6 lg:grid-cols-2">
    <div class="admin-card space-y-3 p-5 text-sm">
        <h2 class="font-display font-semibold">Details</h2>
        <dl class="grid grid-cols-[140px_1fr] gap-y-2">
            <dt class="text-muted">Order</dt><dd>@if($payment->order)<a class="text-brand-500 hover:underline" href="{{ route('admin.orders.show', $payment->order) }}">{{ $payment->order->order_no }}</a>@endif</dd>
            <dt class="text-muted">Customer</dt><dd>{{ $payment->order?->name }}</dd>
            <dt class="text-muted">Method</dt><dd>{{ $payment->method?->label() }}</dd>
            <dt class="text-muted">Amount</dt><dd>{{ money($payment->amount, 2) }}</dd>
            <dt class="text-muted">Refunded</dt><dd>{{ money($payment->refunded_amount, 2) }}</dd>
            <dt class="text-muted">Transaction ID</dt><dd class="break-all font-mono text-xs">{{ $payment->tran_id ?: '-' }}</dd>
            <dt class="text-muted">Validation ID</dt><dd class="break-all font-mono text-xs">{{ $payment->val_id ?: '-' }}</dd>
            <dt class="text-muted">Verified at</dt><dd>{{ $payment->verified_at?->format('d M Y, H:i') ?? 'Not verified' }}</dd>
            <dt class="text-muted">Created</dt><dd>{{ $payment->created_at->format('d M Y, H:i') }}</dd>
        </dl>
        <div class="flex flex-wrap gap-3 border-t border-white/8 pt-4">
            @if ($payment->method?->value !== 'cod' && $payment->status->value !== 'paid' && $payment->status->value !== 'refunded')
                <form method="POST" action="{{ route('admin.payments.verify', $payment) }}">@csrf<button class="btn-primary btn-sm"><i data-lucide="shield-check" class="h-4 w-4"></i>Re-verify with gateway</button></form>
            @endif
            @if ($payment->method?->value === 'cod' && $payment->status->value !== 'paid' && $payment->order && in_array($payment->order->status->value, ['shipped', 'delivered']))
                <form method="POST" action="{{ route('admin.payments.mark-cod', $payment) }}" onsubmit="return confirm('Confirm that the cash has been collected?')">@csrf<button class="btn-primary btn-sm"><i data-lucide="banknote" class="h-4 w-4"></i>Mark cash received</button></form>
            @endif
        </div>
    </div>
    <div class="admin-card p-5">
        <h2 class="mb-3 font-display font-semibold">Gateway response</h2>
        @if ($payment->gateway_response)
            <pre class="max-h-96 overflow-auto rounded-xl bg-ink-800 p-4 text-xs text-white/80">{{ json_encode($payment->gateway_response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
        @else
            <p class="text-sm text-muted">No gateway response recorded.</p>
        @endif
        @if ($payment->refunds->isNotEmpty())
            <h3 class="mb-2 mt-6 text-xs font-semibold uppercase tracking-wider text-muted">Refunds</h3>
            @foreach ($payment->refunds as $r)<div class="flex justify-between border-b border-white/5 py-2 text-sm"><span>{{ money($r->amount, 2) }} - {{ $r->reason }}</span><span class="text-muted">{{ ucfirst($r->status) }}</span></div>@endforeach
        @endif
    </div>
</div>
@endsection
