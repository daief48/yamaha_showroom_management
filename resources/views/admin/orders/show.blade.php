@extends('layouts.admin')
@section('title', 'Order '.$order->order_no)
@section('content')
<x-admin.page-header :title="'Order '.$order->order_no" :subtitle="'Placed '.optional($order->placed_at)->format('d M Y, H:i')">
    <x-slot:actions>
        <x-status-badge :status="$order->status" /><x-status-badge :status="$order->payment_status" />
        <a href="{{ route('admin.orders.invoice', $order) }}" target="_blank" class="btn-ghost btn-sm"><i data-lucide="file-text" class="h-4 w-4"></i>Invoice PDF</a>
        <a href="{{ route('admin.orders.index') }}" class="btn-dark btn-sm">Back</a>
    </x-slot:actions>
</x-admin.page-header>
@include('admin.orders._errors')

<div class="grid gap-6 xl:grid-cols-[1fr_380px]">
    <div class="space-y-6">
        <div class="admin-card overflow-hidden">
            <div class="border-b border-white/8 px-5 py-4 font-display font-semibold">Items</div>
            <table class="w-full text-left text-sm">
                <thead class="text-[11px] uppercase tracking-[0.15em] text-muted"><tr><th class="px-5 py-3">Product</th><th class="px-5 py-3 text-right">Price</th><th class="px-5 py-3 text-right">Qty</th><th class="px-5 py-3 text-right">Total</th></tr></thead>
                <tbody class="divide-y divide-white/5">
                @foreach ($order->items as $item)
                    <tr><td class="px-5 py-3">{{ $item->name }}<div class="text-xs text-muted">{{ $item->sku }}</div></td><td class="px-5 py-3 text-right">{{ money($item->price) }}</td><td class="px-5 py-3 text-right">{{ $item->qty }}</td><td class="px-5 py-3 text-right font-semibold">{{ money($item->total) }}</td></tr>
                @endforeach
                </tbody>
            </table>
            <dl class="space-y-2 border-t border-white/8 p-5 text-sm">
                <div class="flex justify-between"><dt class="text-muted">Subtotal</dt><dd>{{ money($order->subtotal) }}</dd></div>
                <div class="flex justify-between"><dt class="text-muted">Discount @if($order->coupon_code)<span class="text-xs">({{ $order->coupon_code }})</span>@endif</dt><dd>- {{ money($order->discount) }}</dd></div>
                <div class="flex justify-between"><dt class="text-muted">Delivery ({{ $order->delivery_zone === 'dhaka' ? 'Dhaka' : 'Outside Dhaka' }})</dt><dd>{{ money($order->delivery_charge) }}</dd></div>
                <div class="flex justify-between border-t border-white/8 pt-3 font-display text-lg font-bold"><dt>Total</dt><dd>{{ money($order->total) }}</dd></div>
            </dl>
        </div>

        <div class="admin-card p-5">
            <h2 class="mb-4 font-display font-semibold">Payments</h2>
            @forelse ($order->payments as $p)
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-white/5 py-3 last:border-0">
                    <div><a href="{{ route('admin.payments.show', $p) }}" class="font-semibold hover:text-brand-500">{{ $p->method?->label() }} - {{ money($p->amount) }}</a><div class="text-xs text-muted">{{ $p->tran_id ?: 'No transaction id' }} @if($p->verified_at)· verified {{ $p->verified_at->format('d M, H:i') }}@endif</div></div>
                    <x-status-badge :status="$p->status" />
                </div>
            @empty
                <p class="text-sm text-muted">No payment records yet.</p>
            @endforelse
            @if ($order->payment_method?->value === 'cod' && $order->payment_status?->value !== 'paid' && in_array($order->status->value, ['shipped', 'delivered']))
                @can('payments.manage')
                <form method="POST" action="{{ route('admin.orders.mark-cod', $order) }}" class="mt-4">@csrf<button class="btn-primary btn-sm"><i data-lucide="banknote" class="h-4 w-4"></i>Mark COD cash received</button></form>
                @endcan
            @endif
            @if ($order->refunds->isNotEmpty())
                <h3 class="mb-2 mt-6 text-xs font-semibold uppercase tracking-wider text-muted">Refunds</h3>
                @foreach ($order->refunds as $r)
                    <div class="flex justify-between border-b border-white/5 py-2 text-sm last:border-0"><span>{{ money($r->amount) }} <span class="text-muted">- {{ $r->reason }}</span></span><x-status-badge :status="$r->status === 'completed' ? 'paid' : $r->status" :label="ucfirst($r->status)" /></div>
                @endforeach
            @endif
        </div>

        <div class="admin-card p-5">
            <h2 class="mb-4 font-display font-semibold">Timeline</h2>
            <ol class="relative space-y-5 border-l border-white/10 pl-6">
                @forelse ($order->histories as $h)
                    <li class="relative"><span class="absolute -left-[31px] top-1 h-3 w-3 rounded-full bg-brand-500 ring-4 ring-ink-900"></span>
                        <div class="flex flex-wrap items-center gap-2"><x-status-badge :status="$h->status" /><span class="text-xs text-muted">{{ $h->created_at->format('d M Y, H:i') }} @if($h->user)· {{ $h->user->name }}@endif</span></div>
                        @if ($h->note)<p class="mt-1 text-sm text-white/70">{{ $h->note }}</p>@endif
                    </li>
                @empty
                    <li class="text-sm text-muted">No history yet.</li>
                @endforelse
            </ol>
        </div>
    </div>

    <div class="space-y-6">
        <div class="admin-card p-5 text-sm">
            <h2 class="mb-3 font-display font-semibold">Customer</h2>
            <p class="font-semibold">{{ $order->name }}</p>
            <p class="text-muted">{{ $order->phone }}</p><p class="text-muted">{{ $order->email }}</p>
            <p class="mt-3 text-white/80">{{ $order->full_address }}</p>
            @if ($order->user && auth()->user()->hasPermission('customers.manage') && $order->user->isCustomer())<a href="{{ route('admin.customers.show', $order->user) }}" class="mt-3 inline-block text-brand-500 hover:underline">View customer profile</a>@endif
            @if ($order->tracking_no)<p class="mt-3"><span class="text-muted">Tracking:</span> <span class="font-mono">{{ $order->tracking_no }}</span></p>@endif
        </div>

        <div class="admin-card p-5" x-data="{ s: '{{ $nextStatuses[0]->value ?? '' }}' }">
            <h2 class="mb-3 font-display font-semibold">Update status</h2>
            @if ($nextStatuses)
                <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="space-y-3">
                    @csrf
                    <select name="status" class="field" x-model="s" aria-label="New status">@foreach ($nextStatuses as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach</select>
                    <div x-show="s === 'shipped'" x-cloak><input type="text" name="tracking_no" value="{{ old('tracking_no', $order->tracking_no) }}" placeholder="Tracking number" class="field" :required="s === 'shipped'"></div>
                    <textarea name="note" rows="2" class="field" placeholder="Note (visible in timeline and sent to customer)">{{ old('note') }}</textarea>
                    <button class="btn-primary btn-sm btn-block">Update status</button>
                </form>
            @else
                <p class="text-sm text-muted">This order is {{ strtolower($order->status->label()) }}; no further status changes are available.</p>
            @endif
        </div>

        @if ($refundable > 0)
        <div class="admin-card p-5">
            <h2 class="mb-1 font-display font-semibold">Refund</h2>
            <p class="mb-3 text-xs text-muted">Refundable balance: {{ money($refundable, 2) }}</p>
            <form method="POST" action="{{ route('admin.orders.refund', $order) }}" class="space-y-3">
                @csrf
                <input type="number" step="0.01" min="0.01" max="{{ $refundable }}" name="amount" value="{{ old('amount', $refundable) }}" class="field" required aria-label="Amount">
                <input type="text" name="reason" value="{{ old('reason') }}" placeholder="Reason" class="field" required maxlength="255">
                <button class="btn-dark btn-sm btn-block !text-red-400" onclick="return confirm('Record this refund?')">Process refund</button>
            </form>
        </div>
        @endif

        <div class="admin-card p-5">
            <h2 class="mb-3 font-display font-semibold">Internal notes</h2>
            @if ($order->notes)<pre class="mb-3 whitespace-pre-wrap font-sans text-sm text-white/70">{{ $order->notes }}</pre>@endif
            <form method="POST" action="{{ route('admin.orders.note', $order) }}" class="space-y-3">@csrf
                <textarea name="note" rows="2" class="field" placeholder="Add a note" required></textarea>
                <button class="btn-ghost btn-sm">Add note</button>
            </form>
        </div>
    </div>
</div>
@endsection
