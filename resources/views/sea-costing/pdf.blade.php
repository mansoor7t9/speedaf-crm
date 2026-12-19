<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<style>
body { font-family: Arial, Helvetica, sans-serif; font-size: 11px; color: #1e293b; padding: 20px; }
.header { background: #ff8300; color: #fff; padding: 16px 20px; border-radius: 6px; margin-bottom: 16px; }
.header h1 { margin: 0; font-size: 18px; }
.header p { margin: 2px 0 0; font-size: 11px; opacity: .9; }
table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
th { background: #fff7ed; color: #c2410c; font-size: 9px; text-transform: uppercase; padding: 6px 8px; text-align: left; }
td { padding: 6px 8px; border-bottom: 1px solid #f1f5f9; font-size: 10px; }
.section-title { font-size: 12px; font-weight: bold; color: #0f172a; margin: 14px 0 6px; }
.total-box { background: #fff7ed; border-radius: 6px; padding: 12px 16px; text-align: right; margin-top: 10px; }
.total-box .amount { font-size: 20px; font-weight: bold; color: #c2410c; }
.info-grid td { border: none; padding: 3px 8px 3px 0; }
</style>
</head>
<body>

<div class="header">
    <h1>{{ $s->company_name ?? 'China Pakistan Logistics Experts' }}</h1>
    <p>Sea Freight Quotation — {{ $q->query_id }}</p>
</div>

<table class="info-grid">
    <tr>
        <td><strong>Customer:</strong> {{ $q->customer_name }}</td>
        <td><strong>Date:</strong> {{ now()->format('d M Y') }}</td>
    </tr>
    <tr>
        <td><strong>Route:</strong> {{ $q->origin_city }} → {{ $q->destination_city }}</td>
        <td><strong>Phone:</strong> {{ $q->customer_mobile }}</td>
    </tr>
</table>

<div class="section-title">Goods Details</div>
<table>
    <thead><tr><th>Goods Name</th><th>Qty</th><th>Purpose</th><th>Gross Weight</th><th>CBM</th></tr></thead>
    <tbody>
        @foreach($q->items as $item)
        <tr>
            <td>{{ $item->goods_name }}</td>
            <td>{{ $item->quantity ?: $item->pieces ?: '—' }}</td>
            <td>{{ $item->purpose_of_use ?? '—' }}</td>
            <td>{{ number_format($item->gross_weight,2) }} kg</td>
            <td>{{ number_format($item->cbm,3) }} m³</td>
        </tr>
        @endforeach
    </tbody>
</table>

<div class="section-title">Quotation Summary</div>
<table>
    <thead><tr><th>Service Type</th><th style="text-align:right;">Price (PKR)</th></tr></thead>
    <tbody>
        @if($q->quotation_ddp_price)
        <tr><td>DDP — Delivered Duty Paid (Door Delivery)</td><td style="text-align:right;">{{ number_format($q->quotation_ddp_price,2) }}</td></tr>
        @endif
        @if($q->quotation_warehouse_price)
        <tr><td>Karachi Warehouse Delivery</td><td style="text-align:right;">{{ number_format($q->quotation_warehouse_price,2) }}</td></tr>
        @endif
        @if($q->quotation_freight_only_price)
        <tr><td>Freight Only</td><td style="text-align:right;">{{ number_format($q->quotation_freight_only_price,2) }}</td></tr>
        @endif
    </tbody>
</table>

@if($q->selected_quotation_type)
<div class="total-box">
    <div style="font-size:10px;color:#94a3b8;">Recommended Option</div>
    <div class="amount">PKR {{ number_format($q->{'quotation_'.$q->selected_quotation_type.'_price'},2) }}</div>
</div>
@endif

<p style="margin-top:24px;font-size:9px;color:#94a3b8;">This quotation is valid for 7 days from the date of issue. Final charges may vary subject to actual weight/CBM verification and customs assessment at the time of shipment.</p>

</body>
</html>
