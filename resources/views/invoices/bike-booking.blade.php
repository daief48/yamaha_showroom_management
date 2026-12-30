<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Booking {{ $booking->booking_no }}</title>
@php
    $fmt = fn ($n) => 'BDT '.number_format((float) $n, 2);
    $date = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('d M Y') : '—';

    $bike = $booking->bike;
    $unit = 0.0;
    if ($bike) {
        $unit = (float) ($bike->discount_price ?? 0) > 0 ? (float) $bike->discount_price : (float) $bike->price;
    }
    $paid = (float) $booking->amount_paid;
    $balance = max($unit - $paid, 0);
    $fullyPaid = $unit > 0 && $balance <= 0;

    $bikeName = $bike ? trim(($bike->brand?->name ?? '').' '.$bike->name) : 'Bike (removed)';
    $specs = $bike ? collect([
        $bike->model_year ? 'Model '.$bike->model_year : null,
        $bike->condition ? ucfirst(is_object($bike->condition) ? $bike->condition->value : $bike->condition) : null,
        $booking->color ? 'Colour: '.$booking->color : null,
    ])->filter()->implode('  ·  ') : ($booking->color ? 'Colour: '.$booking->color : '');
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

    table { width: 100%; border-collapse: collapse; }

    .mast td { vertical-align: top; }
    .brand { font-size: 23px; font-weight: bold; color: #e10600; letter-spacing: .5px; }
    .brand-sub { color: #6b7280; font-size: 10px; margin-top: 2px; }
    .company-meta { color: #4b5563; font-size: 10px; margin-top: 8px; }

    .doc-badge { background: #0f172a; color: #ffffff; padding: 12px 16px; }
    .doc-badge .title { font-size: 17px; font-weight: bold; letter-spacing: 2px; }
    .doc-badge .line { font-size: 10px; color: #cbd5e1; margin-top: 3px; }
    .doc-badge .line b { color: #ffffff; }

    .rule { height: 3px; background: #e10600; font-size: 0; line-height: 0; margin: 16px 0 0; }

    .panels { margin-top: 20px; }
    .panels td { vertical-align: top; width: 50%; }
    .panel-label { font-size: 9px; font-weight: bold; color: #e10600; letter-spacing: 1px; text-transform: uppercase; margin-bottom: 5px; }
    .party-name { font-size: 13px; font-weight: bold; color: #111827; }

    .kv td { padding: 2px 0; font-size: 10px; }
    .kv td.k { color: #6b7280; width: 42%; }
    .kv td.v { color: #1f2937; font-weight: bold; }

    .pill { display: inline-block; padding: 2px 9px; border-radius: 10px; font-size: 9px; font-weight: bold; text-transform: uppercase; letter-spacing: .5px; }
    .pill-paid { background: #dcfce7; color: #15803d; }
    .pill-due { background: #fef3c7; color: #b45309; }
    .pill-neutral { background: #e5e7eb; color: #374151; }

    .items { margin-top: 22px; }
    .items thead th { background: #0f172a; color: #ffffff; text-align: left; padding: 9px 10px; font-size: 9px; text-transform: uppercase; letter-spacing: .5px; }
    .items tbody td { padding: 10px; border-bottom: 1px solid #eef0f2; font-size: 10.5px; vertical-align: top; }
    .items .itemname { font-weight: bold; color: #111827; font-size: 11.5px; }
    .items .itemspec { color: #6b7280; font-size: 9.5px; margin-top: 3px; }

    .totbox { margin-top: 16px; }
    .totbox .spacer { width: 55%; }
    .totals td { padding: 5px 10px; font-size: 10.5px; }
    .totals tr.sub td { border-bottom: 1px solid #eef0f2; }
    .totals tr.grand td { background: #0f172a; color: #ffffff; font-size: 13px; font-weight: bold; }
    .totals tr.paid td { color: #15803d; }
    .totals tr.bal td { font-weight: bold; }
    .totals tr.bal td.v { color: #b45309; }

    .notebox { margin-top: 20px; border: 1px solid #e5e7eb; border-left: 3px solid #e10600; background: #fafafa; padding: 10px 12px; font-size: 10px; }

    .footer { position: fixed; bottom: -70px; left: 0; right: 0; height: 74px; }
    .footer .note { color: #4b5563; font-size: 9px; text-align: center; }
    .footer .bar { border-top: 1px solid #e5e7eb; margin-top: 8px; padding-top: 6px; }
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
                    <div class="title">BOOKING INVOICE</div>
                    <div class="line">No. <b>{{ $booking->booking_no }}</b></div>
                    <div class="line">Issued <b>{{ $date($booking->created_at) }}</b></div>
                </td></tr>
            </table>
        </td>
    </tr>
</table>
<div class="rule"></div>

{{-- ===================== Customer + details ===================== --}}
<table class="panels">
    <tr>
        <td style="padding-right:18px">
            <div class="panel-label">Booked by</div>
            <div class="party-name">{{ $booking->user?->name ?? $booking->name ?? 'Customer' }}</div>
            <div class="muted" style="margin-top:4px">
                @if ($booking->user?->phone)Phone: {{ $booking->user->phone }}<br>@endif
                @if ($booking->user?->email){{ $booking->user->email }}@endif
            </div>
        </td>
        <td style="padding-left:18px">
            <div class="panel-label">Booking details</div>
            <table class="kv">
                <tr><td class="k">Booking number</td><td class="v">{{ $booking->booking_no }}</td></tr>
                <tr><td class="k">Booking date</td><td class="v">{{ $date($booking->created_at) }}</td></tr>
                <tr><td class="k">Booking status</td><td class="v"><span class="pill pill-neutral">{{ $booking->status->label() }}</span></td></tr>
                <tr><td class="k">Payment</td><td class="v">
                    <span class="pill {{ $fullyPaid ? 'pill-paid' : 'pill-due' }}">{{ $fullyPaid ? 'Fully paid' : 'Advance paid' }}</span>
                </td></tr>
            </table>
        </td>
    </tr>
</table>

{{-- ===================== Reserved unit ===================== --}}
<table class="items">
    <thead>
        <tr>
            <th style="width:4%">#</th>
            <th style="width:62%">Reserved motorcycle</th>
            <th style="width:16%">SKU</th>
            <th style="width:18%" class="r">Price</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>1</td>
            <td>
                <div class="itemname">{{ $bikeName }}</div>
                @if ($specs)<div class="itemspec">{{ $specs }}</div>@endif
            </td>
            <td class="muted">{{ $bike?->sku ?: '—' }}</td>
            <td class="r b">{{ $fmt($unit) }}</td>
        </tr>
    </tbody>
</table>

{{-- ===================== Totals ===================== --}}
<table class="totbox">
    <tr>
        <td class="spacer">&nbsp;</td>
        <td>
            <table class="totals">
                <tr class="grand"><td>Bike price</td><td class="r">{{ $fmt($unit) }}</td></tr>
                <tr class="paid"><td>Advance / booking amount paid</td><td class="r">{{ $fmt($paid) }}</td></tr>
                <tr class="bal"><td>Balance due on delivery</td><td class="r v">{{ $fmt($balance) }}</td></tr>
            </table>
        </td>
    </tr>
</table>

{{-- ===================== Notes ===================== --}}
@if ($booking->notes)
    <div class="notebox"><span class="b">Notes:</span> {!! nl2br(e($booking->notes)) !!}</div>
@endif

<div class="notebox" style="border-left-color:#0f172a">
    <span class="b">Please note:</span> This document confirms a motorcycle reservation. The balance shown above is payable at
    the time of delivery/handover. Final on-road price may vary with registration, tax-token and accessory charges as applicable.
</div>

{{-- ===================== Fixed footer ===================== --}}
<div class="footer">
    @if (!empty($company['footer']))
        <div class="note">{{ $company['footer'] }}</div>
    @endif
    <table class="bar">
        <tr>
            <td style="width:50%">{{ $company['name'] }}@if(!empty($company['bin'])) · BIN {{ $company['bin'] }}@endif</td>
            <td style="width:50%" class="r">Computer-generated document — no signature required · Page <span class="pageno"></span></td>
        </tr>
    </table>
</div>

</body>
</html>
