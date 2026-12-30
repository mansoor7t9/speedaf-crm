<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Waybill {{ $waybillNo }}</title>
<style>
body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; margin: 0; padding: 24px; }
.header { background: #ff8300; color: #fff; padding: 16px 20px; border-radius: 8px; margin-bottom: 16px; }
.header .title { font-size: 18px; font-weight: bold; }
.header .sub { font-size: 10px; opacity: .9; margin-top: 2px; }
table.info { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
table.info td { padding: 6px 8px; vertical-align: top; width: 25%; }
.lbl { font-size: 8px; color: #94a3b8; text-transform: uppercase; }
.val { font-size: 11px; font-weight: bold; color: #0f172a; margin-top: 1px; }
.section-title { font-size: 12px; font-weight: bold; color: #0f172a; background: #f8fafc; padding: 6px 10px; border-radius: 6px; margin: 14px 0 8px; }
table.data { width: 100%; border-collapse: collapse; }
table.data th { background: #f8fafc; font-size: 8px; text-transform: uppercase; color: #94a3b8; padding: 6px 8px; text-align: left; border-bottom: 1px solid #e2e8f0; }
table.data td { padding: 6px 8px; font-size: 10px; border-bottom: 1px solid #f1f5f9; }
.status-pill { background: #fff7ed; color: #c2410c; padding: 2px 8px; border-radius: 4px; font-size: 10px; }
</style>
</head>
<body>

<div class="header">
    <div class="title">Waybill No. {{ $waybillNo }}</div>
    <div class="sub">{{ $order->order_number }} &middot; {{ strtoupper($order->shipment_type) }} FREIGHT &middot; Generated {{ now()->format('d M Y, h:i A') }}</div>
</div>

@php
$statusLabel = $order->shipment_type==='sea' ? \App\Http\Controllers\TrackingApiController::seaStatusLabel(\App\Http\Controllers\TrackingApiController::resolveSeaStaffKey($order)) : $order->status_label;
$totalCharges = ($order->freight_amount ?? 0) + ($order->customs_charges ?? 0) + ($order->handling_charges ?? 0) + ($order->delivery_charges ?? 0) + ($order->additional_charges ?? 0);
@endphp

<table class="info">
    <tr>
        <td><div class="lbl">Waybill No.</div><div class="val">{{ $waybillNo }}</div></td>
        <td><div class="lbl">Customer Waybill No.</div><div class="val">{{ $order->tcs_tracking_number ?: '—' }}</div></td>
        <td><div class="lbl">Status</div><div class="val"><span class="status-pill">{{ $statusLabel }}</span></div></td>
        <td><div class="lbl">Weight / Qty</div><div class="val">{{ number_format($order->total_weight_kg ?? $order->weight_kg ?? 0, 2) }} kg / {{ $order->total_pieces ?: $order->items->count() }}</div></td>
    </tr>
</table>

<div class="section-title">Shipping Information</div>
<table class="info">
    <tr>
        <td><div class="lbl">Name</div><div class="val">{{ $order->shipper_name ?? '—' }}</div></td>
        <td><div class="lbl">Telephone</div><div class="val">{{ $order->shipper_phone ?? '—' }}</div></td>
        <td colspan="2"><div class="lbl">Origin</div><div class="val">China / {{ $order->origin_city ?: '—' }}</div></td>
    </tr>
</table>

<div class="section-title">Receiver Details</div>
<table class="info">
    <tr>
        <td><div class="lbl">Name</div><div class="val">{{ $order->customer->name ?? '—' }}</div></td>
        <td><div class="lbl">Telephone</div><div class="val">{{ $order->customer->mobile ?? '—' }}</div></td>
        <td colspan="2"><div class="lbl">Address</div><div class="val">{{ $order->customer->address ?? '—' }}, {{ $order->customer->city ?? '' }}</div></td>
    </tr>
</table>

<div class="section-title">Scan Record</div>
<table class="data">
    <thead>
        <tr><th>#</th><th>Site</th><th>Time</th><th>Record</th><th>Source</th></tr>
    </thead>
    <tbody>
        @forelse($order->history->sortByDesc('created_at')->values() as $i => $h)
        <tr>
            <td>{{ $i+1 }}</td>
            <td>{{ $h->location ?: ($order->branch->name ?? '—') }}</td>
            <td>{{ $h->created_at?->format('Y-m-d H:i:s') }}</td>
            <td>{{ ucwords(str_replace('_',' ', $h->new_status ?? '')) }}</td>
            <td>{{ $h->changedBy?->name ? strtoupper($h->changedBy->name) : 'SYSTEM' }}</td>
        </tr>
        @empty
        <tr><td colspan="5">No scan records yet</td></tr>
        @endforelse
    </tbody>
</table>

@if(!empty($print))
<script>window.addEventListener('load',()=>window.print());</script>
@endif
</body>
</html>

