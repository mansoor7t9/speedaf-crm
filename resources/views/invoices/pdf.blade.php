<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Invoice {{ $invoice->invoice_number }}</title>
@php
    // Letterhead (letter pad) mode
    $lh = false; $lhData = null; $lhFile = null;
    $mTop = 45; $mBottom = 25; $mX = 12;
    // 1) Uploaded letterhead from settings (if enabled)
    if (($settings->letterhead_enabled ?? false) && !empty($settings->letterhead_path)) {
        $try = storage_path('app/public/' . $settings->letterhead_path);
        if (file_exists($try)) $lhFile = $try;
    }
    // 2) Fallback: bundled default letterhead (always active)
    if (!$lhFile) {
        $try = public_path('letterheads/default-letterhead.png');
        if (file_exists($try)) $lhFile = $try;
    }
    if ($lhFile) {
        $lh = true;
        $lhExt = strtolower(pathinfo($lhFile, PATHINFO_EXTENSION));
        $lhMime = in_array($lhExt, ['jpg','jpeg']) ? 'image/jpeg' : 'image/png';
        $lhData = 'data:' . $lhMime . ';base64,' . base64_encode(file_get_contents($lhFile));
        $mTop    = (int)($settings->letterhead_margin_top ?? 45);
        $mBottom = (int)($settings->letterhead_margin_bottom ?? 25);
        $mX      = (int)($settings->letterhead_margin_x ?? 12);
    }
@endphp
<style>
@page { size: A4 portrait; margin: {{ $lh ? "{$mTop}mm {$mX}mm {$mBottom}mm {$mX}mm" : '0' }}; }
@if($lh)
.letterhead-bg { position: fixed; top: -{{ $mTop }}mm; left: -{{ $mX }}mm; width: 210mm; height: 297mm; z-index: -2; }
.lh-titlebar { display:table; width:100%; border-bottom:2px solid #ff8300; padding-bottom:6px; margin-bottom:8px; }
.lh-title-left { display:table-cell; vertical-align:bottom; font-size:15px; font-weight:bold; color:#0f172a; letter-spacing:1px; }
.lh-title-right { display:table-cell; vertical-align:bottom; text-align:right; font-size:9px; color:#475569; }
.items, .totals { padding-left:0; padding-right:0; }
.payment { padding-left:10px; padding-right:10px; }
@endif
* { margin:0; padding:0; box-sizing:border-box; }
body { font-family: DejaVu Sans, sans-serif; font-size:9px; color:#1e293b; position:relative; }

/* Watermark */
.watermark {
    position: fixed;
    top: 35%;
    left: 8%;
    width: 84%;
    text-align: center;
    font-size: 62px;
    font-weight: bold;
    color: rgba(255,131,0,0.07);
    transform: rotate(-32deg);
    z-index: 0;
    letter-spacing: 4px;
}

.content { position:relative; z-index:1; }

.header { background:#ff8300; padding:16px 26px; color:#fff; display:table; width:100%; }
.header-left { display:table-cell; vertical-align:middle; width:55%; }
.header-right { display:table-cell; vertical-align:middle; text-align:right; }
.co-name { font-size:16px; font-weight:bold; margin-bottom:2px; }
.co-info { font-size:7.5px; color:rgba(255,255,255,.85); line-height:1.6; }
.inv-badge { background:rgba(255,255,255,.18); border-radius:6px; padding:6px 14px; display:inline-block; }
.inv-title { font-size:13px; font-weight:bold; }
.inv-num { font-size:10px; color:rgba(255,255,255,.9); }
.site-badge { background:rgba(0,0,0,.2); border-radius:4px; padding:2px 9px; display:inline-block; font-size:7.5px; font-weight:bold; margin-top:6px; letter-spacing:.5px; }

.top-row { display:table; width:100%; }
.bill { display:table-cell; width:35%; vertical-align:top; padding:12px 18px; background:#fafafa; border-right:1px solid #f1f5f9; }
.order-info { display:table-cell; width:30%; vertical-align:top; padding:12px 18px; background:#fff7ed; border-right:1px solid #f1f5f9; }
.inv-meta { display:table-cell; width:35%; vertical-align:top; padding:12px 18px; background:#fafafa; }

.label { font-size:6.5px; font-weight:bold; text-transform:uppercase; letter-spacing:1px; color:#94a3b8; margin-bottom:4px; }
.cust-name { font-size:11px; font-weight:bold; margin-bottom:2px; color:#0f172a; }
.cust-info { font-size:7.5px; color:#64748b; line-height:1.6; }
.drow { display:table; width:100%; margin-bottom:3px; }
.dl { display:table-cell; color:#94a3b8; font-size:7.5px; width:70px; }
.dv { display:table-cell; font-weight:bold; font-size:7.5px; color:#1e293b; }
.track-code { font-family: DejaVu Sans Mono, monospace; font-size:7px; background:#fff; padding:1px 5px; border-radius:3px; border:1px solid #fed7aa; }

.items { padding:12px 26px; }
table { width:100%; border-collapse:collapse; }
th { padding:6px 6px; font-size:7px; text-transform:uppercase; color:#fff; font-weight:bold; background:#0f172a; letter-spacing:.3px; }
td { padding:5px 6px; border-bottom:1px solid #f1f5f9; font-size:8px; }
tr:nth-child(even) td { background:#fafafa; }
.tr { text-align:right; }
.tc { text-align:center; }
.mono { font-family: DejaVu Sans Mono, monospace; font-size:7.2px; }

.totals { display:table; width:100%; padding:0 26px 12px; }
.totals-space { display:table-cell; width:52%; vertical-align:top; }
.totals-box { display:table-cell; width:48%; vertical-align:top; }
.trow { display:table; width:100%; margin-bottom:4px; }
.tlabel { display:table-cell; font-size:8.5px; color:#64748b; }
.tvalue { display:table-cell; font-size:8.5px; font-weight:bold; text-align:right; }
.grand { display:table; width:100%; border-top:2px solid #ff8300; padding-top:5px; margin-top:5px; }
.glabel { display:table-cell; font-size:13px; font-weight:bold; color:#ff8300; }
.gvalue { display:table-cell; font-size:13px; font-weight:bold; color:#ff8300; text-align:right; }
.balance-box { background:#fee2e2; border:1px solid #fca5a5; border-radius:6px; padding:7px 11px; margin-top:7px; }
.balance-label { font-size:8px; color:#991b1b; font-weight:bold; }
.balance-value { font-size:13px; font-weight:bold; color:#dc2626; }
.paid-box { background:#d1fae5; border:1px solid #6ee7b7; border-radius:6px; padding:7px 11px; margin-top:7px; text-align:center; }
.paid-text { font-size:11px; font-weight:bold; color:#065f46; }

.payment { background:#fafafa; border-top:1px solid #e2e8f0; padding:10px 26px; }
.pay-title { font-size:6.5px; font-weight:bold; text-transform:uppercase; color:#94a3b8; margin-bottom:5px; }
.pay-item { font-size:8px; color:#475569; margin-bottom:2px; }

.footer { text-align:center; font-size:7px; color:#94a3b8; padding:7px 26px; border-top:1px solid #e2e8f0; }
</style>
</head>
<body>

@if($lh)
<img class="letterhead-bg" src="{{ $lhData }}">
@else
<div class="watermark">SPEEDAF<br>{{ $siteCode ?? 'HQ' }}</div>
@endif

<div class="content">

@if($lh)
<div class="lh-titlebar">
    <div class="lh-title-left">INVOICE</div>
    <div class="lh-title-right">
        <b>{{ $invoice->invoice_number }}</b> &nbsp;|&nbsp; Site: {{ $siteCode ?? 'HQ' }}
    </div>
</div>
@else
<div class="header">
    <div class="header-left">
        <div class="co-name">{{ $settings->company_name }}</div>
        <div class="co-info">
            {{ $settings->company_address }}, {{ $settings->company_city }}<br>
            {{ $settings->company_phone }} &nbsp;|&nbsp; {{ $settings->company_email }}
        </div>
    </div>
    <div class="header-right">
        <div class="inv-badge">
            <div class="inv-title">INVOICE</div>
            <div class="inv-num">{{ $invoice->invoice_number }}</div>
        </div>
        <div class="site-badge">SITE: {{ $siteCode ?? 'HQ' }}</div>
    </div>
</div>
@endif

<div class="top-row">
    <div class="bill">
        <div class="label">Bill To</div>
        <div class="cust-name">{{ $invoice->customer?->name ?? 'N/A' }}</div>
        <div class="cust-info">
            {{ $invoice->customer?->company_name }}<br>
            {{ $invoice->customer?->mobile }}<br>
            {{ $invoice->customer?->city }}
        </div>
    </div>

    <div class="order-info">
        <div class="label">Shipment Details</div>
        @if($invoice->order)
        <div class="drow"><div class="dl">Order #:</div><div class="dv">{{ $invoice->order->order_number }}</div></div>
        <div class="drow"><div class="dl">Type:</div><div class="dv">{{ strtoupper($invoice->order->shipment_type ?? '') }}</div></div>
        @if($invoice->order->shipment_type === 'sea')
        @if($invoice->order->container_number)<div class="drow"><div class="dl">Container:</div><div class="dv">{{ $invoice->order->container_number }}</div></div>@endif
        @if($invoice->order->total_cbm)<div class="drow"><div class="dl">CBM:</div><div class="dv">{{ number_format($invoice->order->total_cbm,3) }}</div></div>@endif
        @else
        @if($invoice->order->speedaf_tracking_number)<div class="drow"><div class="dl">SPD #:</div><div class="dv"><span class="track-code">{{ $invoice->order->speedaf_tracking_number }}</span></div></div>@endif
        @endif
        @if($invoice->order->total_weight_kg)<div class="drow"><div class="dl">Weight:</div><div class="dv">{{ number_format($invoice->order->total_weight_kg,2) }} kg</div></div>@endif
        @else
        <div style="font-size:7.5px;color:#cbd5e1;">No order linked</div>
        @endif
    </div>

    <div class="inv-meta">
        <div class="label">Invoice Details</div>
        <div class="drow"><div class="dl">Date:</div><div class="dv">{{ $invoice->invoice_date->format('d M Y') }}</div></div>
        <div class="drow"><div class="dl">Due:</div><div class="dv">{{ $invoice->due_date?->format('d M Y') ?? 'N/A' }}</div></div>
        <div class="drow"><div class="dl">Currency:</div><div class="dv">{{ $invoice->currency }}</div></div>
        @if($invoice->order?->assignedTo)
        <div class="drow"><div class="dl">Sales:</div><div class="dv">{{ $invoice->order->assignedTo->name }}</div></div>
        @endif
    </div>
</div>

<div class="items">
    <table>
        <thead>
            <tr>
                <th style="width:5%;">Sr</th>
                <th style="width:26%;">Description</th>
                <th style="width:17%;">Tracking</th>
                <th class="tc" style="width:9%;">Qty</th>
                <th class="tc" style="width:13%;">Term</th>
                <th class="tr" style="width:14%;">Price</th>
                <th class="tr" style="width:16%;">Total</th>
            </tr>
        </thead>
        <tbody>
        @foreach($invoice->items as $i => $item)
        <tr>
            <td>{{ $i + 1 }}</td>
            <td>{{ $item->description }}</td>
            <td>
                @if($item->tracking_number)
                <span class="track-code mono">{{ $item->tracking_number }}</span>
                @else<span style="color:#cbd5e1;">—</span>@endif
            </td>
            <td class="tc mono">{{ number_format($item->quantity, 0) }}</td>
            <td class="tc">
                <span style="font-size:6.8px;font-weight:bold;padding:1px 6px;border-radius:4px;background:{{ ($item->pricing_basis ?? 'kg')==='piece'?'rgba(139,92,246,.1)':'rgba(14,165,233,.1)' }};color:{{ ($item->pricing_basis ?? 'kg')==='piece'?'#8b5cf6':'#0ea5e9' }};">
                    {{ ($item->pricing_basis ?? 'kg')==='piece' ? 'Per Piece' : 'Per KG' }}
                </span>
            </td>
            <td class="tr mono">{{ $invoice->currency_symbol }} {{ number_format($item->unit_price, 2) }}</td>
            <td class="tr mono" style="font-weight:bold;">{{ $invoice->currency_symbol }} {{ number_format($item->total, 2) }}</td>
        </tr>
        @endforeach
        </tbody>
    </table>
</div>

<div class="totals">
    <div class="totals-space">
        @if($invoice->notes)
        <div class="label" style="margin-bottom:5px;">Notes</div>
        <div style="font-size:8px;color:#475569;">{{ $invoice->notes }}</div>
        @endif
    </div>
    <div class="totals-box">
        <div class="trow"><div class="tlabel">Subtotal:</div><div class="tvalue">{{ $invoice->currency_symbol }} {{ number_format($invoice->subtotal ?? $invoice->total_amount, 2) }}</div></div>
        @if(($invoice->discount_amount ?? 0) > 0)
        <div class="trow"><div class="tlabel">Discount:</div><div class="tvalue" style="color:#10b981;">- {{ $invoice->currency_symbol }} {{ number_format($invoice->discount_amount, 2) }}</div></div>
        @endif
        <div class="grand">
            <div class="glabel">TOTAL:</div>
            <div class="gvalue">{{ $invoice->currency_symbol }} {{ number_format($invoice->total_amount, 2) }}</div>
        </div>
        @if(($invoice->paid_amount ?? 0) > 0)
        <div class="trow" style="margin-top:5px;"><div class="tlabel" style="color:#10b981;">Paid:</div><div class="tvalue" style="color:#10b981;">{{ $invoice->currency_symbol }} {{ number_format($invoice->paid_amount, 2) }}</div></div>
        @endif
        @if(($invoice->balance_due ?? 0) > 0)
        <div class="balance-box">
            <div class="balance-label">BALANCE DUE</div>
            <div class="balance-value">{{ $invoice->currency_symbol }} {{ number_format($invoice->balance_due, 2) }}</div>
        </div>
        @else
        <div class="paid-box">
            <div class="paid-text">FULLY PAID</div>
        </div>
        @endif
    </div>
</div>

@if($settings->bank_name)
<div class="payment">
    <div class="pay-title">Bank Payment Details</div>
    <div class="pay-item">Bank: {{ $settings->bank_name }}</div>
    @if($settings->account_title)<div class="pay-item">Account Title: {{ $settings->account_title }}</div>@endif
    @if($settings->account_number)<div class="pay-item">Account No: <span class="mono">{{ $settings->account_number }}</span></div>@endif
</div>
@endif

@if(!$lh)
<div class="footer">
    {{ $settings->company_name }} &nbsp;|&nbsp; {{ $settings->company_email }} &nbsp;|&nbsp; Generated: {{ now()->format('d M Y H:i') }} &nbsp;|&nbsp; {{ $invoice->invoice_number }} &nbsp;|&nbsp; Site: {{ $siteCode ?? 'HQ' }}
</div>
@else
<div style="text-align:right; font-size:6.5px; color:#94a3b8; padding-top:6px;">
    Generated: {{ now()->format('d M Y H:i') }} &nbsp;|&nbsp; {{ $invoice->invoice_number }}
</div>
@endif

</div>

</body>
</html>
