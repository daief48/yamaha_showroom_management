<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Invoice {{ $order->order_no }}</title>
@php
    $fmt = fn ($n) => 'BDT '.number_format((float) $n, 2);
    $date = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('d M Y') : '—';
    $dateTime = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('d M Y, h:i A') : '—';

    $issued = $order->placed_at ?? $order->created_at;
    $isPaid = $order->payment_status->value === 'paid';

    // Money actually settled against this order.
    $paid = (float) $order->payments->filter(fn ($p) => $p->status->value === 'paid')->sum('amount');
    $total = (float) $order->total;
    if ($isPaid && $paid <= 0) {
        $paid = $total; // e.g. COD marked paid without a gateway payment row
    }
    $balance = max($total - $paid, 0);

    // Compact status timeline — only the stages that actually happened.
    $timeline = collect([
        ['Placed', $order->placed_at ?? $order->created_at],
        ['Confirmed', $order->confirmed_at],
        ['Shipped', $order->shipped_at],
        ['Delivered', $order->delivered_at],
        ['Cancelled', $order->cancelled_at],
    ])->filter(fn ($row) => $row[1]);
@endphp
<style>
    * { font-family: "DejaVu Sans", sans-serif; }
    @page { margin: 34px 38px 92px 38px; }
    html, body { margin: 0; padding: 0; }
    body { font-size: 11px; color: #1f2937; line-height: 1.45; }

    .muted { color: #6b7280; }
    .small { font-size: 9.5px; }
    .r { text-align: right; }
    .b { font-weight: bold; }
    .upper { text-transform: uppercase; letter-spacing: .5px; }

    table { width: 100%; border-collapse: collapse; }

    /* ---------- Masthead ---------- */
    .mast td { vertical-align: top; }
    .brand { font-size: 23px; font-weight: bold; color: #e10600; letter-spacing: .5px; }
    .brand-sub { color: #6b7280; font-size: 10px; margin-top: 2px; }
    .company-meta { color: #4b5563; font-size: 10px; margin-top: 8px; }

    .doc-badge { background: #0f172a; color: #ffffff; padding: 12px 16px; }
    .doc-badge .title { font-size: 20px; font-weight: bold; letter-spacing: 3px; }
    .doc-badge .line { font-size: 10px; color: #cbd5e1; margin-top: 3px; }
    .doc-badge .line b { color: #ffffff; }

    .rule { height: 3px; background: #e10600; font-size: 0; line-height: 0; margin: 16px 0 0; }
    .rule-soft { height: 1px; background: #e5e7eb; font-size: 0; line-height: 0; }

    /* ---------- Info panels ---------- */
    .panels { margin-top: 20px; }
    .panels td { vertical-align: top; width: 50%; }
    .panel-label { font-size: 9px; font-weight: bold; color: #e10600; letter-spacing: 1px; text-transform: uppercase; margin-bottom: 5px; }
    .party-name { font-size: 13px; font-weight: bold; color: #111827; }

    .kv td { padding: 2px 0; font-size: 10px; }
    .kv td.k { color: #6b7280; width: 42%; }
    .kv td.v { color: #1f2937; font-weight: bold; }

    /* ---------- Status pills ---------- */
    .pill { display: inline-block; padding: 2px 9px; border-radius: 10px; font-size: 9px; font-weight: bold; text-transform: uppercase; letter-spacing: .5px; }
    .pill-paid { background: #dcfce7; color: #15803d; }
    .pill-due { background: #fef3c7; color: #b45309; }
    .pill-neutral { background: #e5e7eb; color: #374151; }

    /* ---------- Items ---------- */
    .items { margin-top: 22px; }
    .items thead th { background: #0f172a; color: #ffffff; text-align: left; padding: 9px 10px; font-size: 9px; text-transform: uppercase; letter-spacing: .5px; }
    .items tbody td { padding: 9px 10px; border-bottom: 1px solid #eef0f2; font-size: 10.5px; vertical-align: top; }
    .items tbody tr.alt td { background: #fafafa; }
    .items .itemname { font-weight: bold; color: #111827; }

    /* ---------- Totals ---------- */
    .totbox { margin-top: 16px; }
    .totbox .spacer { width: 55%; }
    .totals td { padding: 5px 10px; font-size: 10.5px; }
    .totals tr.sub td { border-bottom: 1px solid #eef0f2; }
    .totals tr.grand td { background: #0f172a; color: #ffffff; font-size: 13px; font-weight: bold; }
    .totals tr.paid td { color: #15803d; }
    .totals tr.bal td { font-weight: bold; }
    .totals tr.bal td.v { color: #b45309; }

    /* ---------- Sections ---------- */
    .section-title { font-size: 10px; font-weight: bold; color: #111827; text-transform: uppercase; letter-spacing: .8px; margin: 26px 0 8px; }
    .mini { width: 100%; }
    .mini th { text-align: left; color: #6b7280; font-size: 9px; text-transform: uppercase; letter-spacing: .5px; padding: 4px 8px; border-bottom: 1px solid #e5e7eb; }
    .mini td { padding: 6px 8px; font-size: 10px; border-bottom: 1px solid #f1f2f4; }

    .notebox { margin-top: 20px; border: 1px solid #e5e7eb; border-left: 3px solid #e10600; background: #fafafa; padding: 10px 12px; font-size: 10px; }

    /* ---------- Fixed footer ---------- */
    .footer { position: fixed; bottom: -70px; left: 0; right: 0; height: 74px; }
    .footer .note { color: #4b5563; font-size: 9px; text-align: center; }
    .footer .bar { border-top: 1px solid #e5e7eb; margin-top: 8px; padding-top: 6px; color: #9ca3af; font-size: 8.5px; }
    .footer .bar td { color: #9ca3af; font-size: 8.5px; }
    .pageno:after { content: counter(page) " / " counter(pages); }
</style>
</head>
<body>

{{-- ===================== Masthead ===================== --}}
@php
    $logoFile = public_path('images/logo.png');
    $logoDataUri = is_file($logoFile) ? 'data:image/png;base64,'.base64_encode(file_get_contents($logoFile)) : null;
@endphp
<table class="mast">
    <tr>
        <td style="width:58%">
            @if ($logoDataUri)
                <img src="{{ $logoDataUri }}" alt="{{ $company['name'] }}" style="height:52px; width:auto; margin-bottom:6px;">
            @endif
            <div class="brand">{{ strtoupper($company['name']) }}</div>
            @if (!empty($company['tagline']))
                <div class="brand-sub">{{ $company['tagline'] }}@if(!empty($company['established'])) · Est. {{ $company['established'] }}@endif</div>
            @endif
            <div class="company-meta">
                @if (!empty($company['address'])){{ $company['address'] }}<br>@endif
                @if (!empty($company['phone'])){{ $company['phone'] }}@endif
                @if (!empty($company['email'])) &nbsp;·&nbsp; {{ $company['email'] }}@endif
                @if (!empty($company['bin']))<br>BIN: {{ $company['bin'] }}@endif
            </div>
        </td>
        <td style="width:42%" class="r">
            <table>
                <tr><td class="doc-badge">
                    <div class="title">INVOICE</div>
                    <div class="line">No. <b>{{ $order->order_no }}</b></div>
                    <div class="line">Issued <b>{{ $date($issued) }}</b></div>
                </td></tr>
            </table>
        </td>
    </tr>
</table>
<div class="rule"></div>

{{-- ===================== Bill-to + details ===================== --}}
<table class="panels">
    <tr>
        <td style="padding-right:18px">
            <div class="panel-label">Billed &amp; shipped to</div>
            <div class="party-name">{{ $order->name }}</div>
            <div class="muted" style="margin-top:4px">
                {{ $order->full_address ?: '—' }}<br>
                Phone: {{ $order->phone }}@if($order->email)<br>{{ $order->email }}@endif
            </div>
        </td>
        <td style="padding-left:18px">
            <div class="panel-label">Invoice details</div>
            <table class="kv">
                <tr><td class="k">Order number</td><td class="v">{{ $order->order_no }}</td></tr>
                <tr><td class="k">Order date</td><td class="v">{{ $date($issued) }}</td></tr>
                <tr><td class="k">Payment method</td><td class="v">{{ $order->payment_method->label() }}</td></tr>
                <tr><td class="k">Payment status</td><td class="v">
                    <span class="pill {{ $isPaid ? 'pill-paid' : 'pill-due' }}">{{ $order->payment_status->label() }}</span>
                </td></tr>
                <tr><td class="k">Order status</td><td class="v"><span class="pill pill-neutral">{{ $order->status->label() }}</span></td></tr>
                @if ($order->tracking_no)
                    <tr><td class="k">Tracking no.</td><td class="v">{{ $order->tracking_no }}</td></tr>
                @endif
            </table>
        </td>
    </tr>
</table>

{{-- ===================== Items ===================== --}}
<table class="items">
    <thead>
        <tr>
            <th style="width:4%">#</th>
            <th style="width:46%">Item</th>
            <th style="width:16%">SKU</th>
            <th style="width:14%" class="r">Unit price</th>
            <th style="width:6%" class="r">Qty</th>
            <th style="width:14%" class="r">Amount</th>
        </tr>
    </thead>
    <tbody>
    @foreach ($order->items as $i => $item)
        <tr class="{{ $i % 2 ? 'alt' : '' }}">
            <td>{{ $i + 1 }}</td>
            <td><span class="itemname">{{ $item->name }}</span></td>
            <td class="muted">{{ $item->sku ?: '—' }}</td>
            <td class="r">{{ $fmt($item->price) }}</td>
            <td class="r">{{ $item->qty }}</td>
            <td class="r b">{{ $fmt($item->total) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>

{{-- ===================== Totals ===================== --}}
<table class="totbox">
    <tr>
        <td class="spacer">&nbsp;</td>
        <td>
            <table class="totals">
                <tr class="sub"><td>Subtotal</td><td class="r">{{ $fmt($order->subtotal) }}</td></tr>
                @if ((float) $order->discount > 0)
                    <tr class="sub"><td>Discount @if($order->coupon_code)<span class="muted small">({{ $order->coupon_code }})</span>@endif</td><td class="r">− {{ $fmt($order->discount) }}</td></tr>
                @endif
                <tr class="sub"><td>Delivery @if($order->delivery_zone)<span class="muted small">({{ ucfirst($order->delivery_zone) }})</span>@endif</td><td class="r">{{ $fmt($order->delivery_charge) }}</td></tr>
                <tr class="grand"><td>Grand total</td><td class="r">{{ $fmt($order->total) }}</td></tr>
                <tr class="paid"><td>Amount paid</td><td class="r">{{ $fmt($paid) }}</td></tr>
                <tr class="bal"><td>Balance due</td><td class="r v">{{ $fmt($balance) }}</td></tr>
            </table>
        </td>
    </tr>
</table>

{{-- ===================== Payment history ===================== --}}
@if ($order->payments->isNotEmpty())
    <div class="section-title">Payment history</div>
    <table class="mini">
        <thead>
            <tr>
                <th style="width:20%">Date</th>
                <th style="width:22%">Method</th>
                <th style="width:30%">Transaction</th>
                <th style="width:14%">Status</th>
                <th style="width:14%" class="r">Amount</th>
            </tr>
        </thead>
        <tbody>
        @foreach ($order->payments as $p)
            <tr>
                <td>{{ $dateTime($p->verified_at ?? $p->created_at) }}</td>
                <td>{{ $p->method->label() }}</td>
                <td class="muted">{{ $p->tran_id ?: '—' }}</td>
                <td>{{ $p->status->label() }}</td>
                <td class="r">{{ $fmt($p->amount) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endif

{{-- ===================== Timeline ===================== --}}
@if ($timeline->count() > 1)
    <div class="section-title">Order timeline</div>
    <table class="mini">
        <tbody>
        @foreach ($timeline as $row)
            <tr><td style="width:26%" class="b">{{ $row[0] }}</td><td class="muted">{{ $dateTime($row[1]) }}</td></tr>
        @endforeach
        </tbody>
    </table>
@endif

{{-- ===================== Notes ===================== --}}
@if ($order->notes)
    <div class="notebox"><span class="b">Notes:</span> {{ $order->notes }}</div>
@endif

{{-- ===================== Fixed footer (every page) ===================== --}}
<div class="footer">
    @if (!empty($company['footer']))
        <div class="note">{{ $company['footer'] }}</div>
    @endif
    <table class="bar">
        <tr>
            <td style="width:50%">{{ $company['name'] }}@if(!empty($company['bin'])) · BIN {{ $company['bin'] }}@endif</td>
            <td style="width:50%" class="r">Computer-generated invoice — no signature required · Page <span class="pageno"></span></td>
        </tr>
    </table>
</div>

</body>
</html>
