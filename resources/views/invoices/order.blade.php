<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Invoice {{ $order->order_no }}</title>
@php $fmt = fn ($n) => 'BDT '.number_format((float) $n, 2); @endphp
<style>
    * { font-family: DejaVu Sans, sans-serif; }
    body { font-size: 11px; color: #1a1a1a; margin: 0; }
    .head { border-bottom: 3px solid #e10600; padding-bottom: 14px; margin-bottom: 18px; }
    .brand { font-size: 24px; font-weight: bold; color: #e10600; letter-spacing: 1px; }
    .muted { color: #666; }
    table { width: 100%; border-collapse: collapse; }
    .meta td { vertical-align: top; padding: 0; }
    .items th { background: #111; color: #fff; text-align: left; padding: 8px; font-size: 10px; text-transform: uppercase; }
    .items td { padding: 8px; border-bottom: 1px solid #e5e5e5; }
    .r { text-align: right; }
    .totals { width: 45%; margin-left: 55%; margin-top: 14px; }
    .totals td { padding: 5px 8px; }
    .grand td { background: #f5f5f5; font-size: 13px; font-weight: bold; border-top: 2px solid #e10600; }
    .stamp { display: inline-block; padding: 3px 10px; border: 2px solid; font-weight: bold; text-transform: uppercase; font-size: 11px; }
    .paid { color: #15803d; border-color: #15803d; } .unpaid { color: #b45309; border-color: #b45309; }
    .foot { margin-top: 36px; text-align: center; color: #888; font-size: 10px; border-top: 1px solid #ddd; padding-top: 10px; }
</style>
</head>
<body>
<div class="head">
    <table><tr>
        <td><div class="brand">{{ strtoupper($company['name']) }}</div>
            <div class="muted">{{ $company['address'] }}<br>{{ $company['phone'] }} {{ $company['email'] ? ' | '.$company['email'] : '' }}</div></td>
        <td class="r"><div style="font-size:20px;font-weight:bold">INVOICE</div>
            <div class="muted">#{{ $order->order_no }}</div>
            <div class="muted">Date: {{ ($order->placed_at ?? $order->created_at)->format('d M Y') }}</div></td>
    </tr></table>
</div>

<table class="meta"><tr>
    <td style="width:50%"><strong>Billed / Shipped to</strong><br>{{ $order->name }}<br>{{ $order->full_address }}<br>Phone: {{ $order->phone }}@if($order->email)<br>{{ $order->email }}@endif</td>
    <td class="r"><strong>Payment</strong><br>{{ $order->payment_method->label() }}<br>
        <span class="stamp {{ $order->payment_status->value === 'paid' ? 'paid' : 'unpaid' }}">{{ $order->payment_status->label() }}</span><br>
        <span class="muted">Order status: {{ $order->status->label() }}</span>
        @if($order->tracking_no)<br><span class="muted">Tracking: {{ $order->tracking_no }}</span>@endif</td>
</tr></table>

<table class="items" style="margin-top:20px">
    <thead><tr><th style="width:5%">#</th><th>Item</th><th>SKU</th><th class="r">Price</th><th class="r">Qty</th><th class="r">Total</th></tr></thead>
    <tbody>
    @foreach ($order->items as $i => $item)
        <tr><td>{{ $i + 1 }}</td><td>{{ $item->name }}</td><td class="muted">{{ $item->sku }}</td><td class="r">{{ $fmt($item->price) }}</td><td class="r">{{ $item->qty }}</td><td class="r">{{ $fmt($item->total) }}</td></tr>
    @endforeach
    </tbody>
</table>

<table class="totals">
    <tr><td>Subtotal</td><td class="r">{{ $fmt($order->subtotal) }}</td></tr>
    @if ((float) $order->discount > 0)<tr><td>Discount @if($order->coupon_code)({{ $order->coupon_code }})@endif</td><td class="r">- {{ $fmt($order->discount) }}</td></tr>@endif
    <tr><td>Delivery ({{ ucfirst($order->delivery_zone ?? '') }})</td><td class="r">{{ $fmt($order->delivery_charge) }}</td></tr>
    <tr class="grand"><td>Total</td><td class="r">{{ $fmt($order->total) }}</td></tr>
</table>

@if($order->notes)<p class="muted" style="margin-top:20px"><strong>Notes:</strong> {{ $order->notes }}</p>@endif
<div class="foot">Thank you for riding with {{ $company['name'] }}. This is a computer-generated invoice and needs no signature.</div>
</body>
</html>
