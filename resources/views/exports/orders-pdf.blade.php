<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<style>
* { margin:0;padding:0;box-sizing:border-box; }
body { font-family: DejaVu Sans, sans-serif; font-size: 8px; color: #1e293b; }
.header { background: #ff8300; color: #fff; padding: 10px 14px; margin-bottom: 10px; display: flex; justify-content: space-between; align-items: center; }
.header h1 { font-size: 14px; font-weight: bold; }
.header p { font-size: 8px; opacity: .85; margin-top: 2px; }
.meta { font-size: 7.5px; text-align: right; }
table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
thead tr { background: #ff8300; color: #fff; }
thead th { padding: 5px 4px; text-align: left; font-size: 7px; font-weight: bold; border: 1px solid #e67600; white-space: nowrap; }
tbody tr:nth-child(even) { background: #fff7ed; }
tbody tr:nth-child(odd) { background: #ffffff; }
tbody td { padding: 4px 4px; border: 1px solid #e2e8f0; font-size: 7px; vertical-align: top; }
.badge { display: inline-block; padding: 1px 5px; border-radius: 3px; font-size: 6px; font-weight: bold; }
.paid { color: #10b981; font-weight: bold; }
.unpaid { color: #ef4444; }
.total-row { background: #fff7ed !important; font-weight: bold; }
.total-row td { border-top: 2px solid #ff8300; font-size: 7.5px; }
.footer { text-align: center; font-size: 7px; color: #94a3b8; margin-top: 8px; }
</style>
</head>
<body>

<div class="header">
    <div>
        <h1>{{ $title }}</h1>
        <p>Status: {{ ucwords(str_replace('_',' ',$status)) }} &nbsp;|&nbsp; Total: {{ $orders->count() }} shipments &nbsp;|&nbsp; Generated: {{ now()->format('d M Y, H:i') }}</p>
    </div>
    <div class="meta">
        <div>Speedaf Logistics</div>
        <div>China to Pakistan</div>
    </div>
</div>

@if($type === 'air')
<table>
    <thead>
        <tr>
            <th>#</th>
            <th>Order #</th>
            <th>Date</th>
            <th>Customer</th>
            <th>Company</th>
            <th>Mobile</th>
            <th>Sales Person</th>
            <th>Status</th>
            <th>Goods</th>
            <th>CN Tracking</th>
            <th>SPD Tracking</th>
            <th>TCS</th>
            <th>Weight (kg)</th>
            <th>Sell/kg</th>
            <th>Cost/kg</th>
            <th>Freight (PKR)</th>
            <th>Total (PKR)</th>
            <th>Profit</th>
            <th>Inbound</th>
            <th>Paid</th>
        </tr>
    </thead>
    <tbody>
    @php $totalWeight=0;$totalAmount=0;$totalProfit=0; @endphp
    @foreach($orders as $i => $order)
    @php
    $goods = $order->items->pluck('product_name')->implode(', ');
    $cn    = $order->items->pluck('china_tracking_number')->filter()->implode(', ');
    $totalWeight += $order->total_weight_kg;
    $totalAmount += $order->total_amount;
    $totalProfit += $order->profit_amount;
    @endphp
    <tr>
        <td>{{ $i+1 }}</td>
        <td><strong>{{ $order->order_number }}</strong></td>
        <td>{{ $order->created_at->format('d M Y') }}</td>
        <td>{{ $order->customer->name }}</td>
        <td>{{ $order->customer->company_name ?? '—' }}</td>
        <td>{{ $order->customer->mobile }}</td>
        <td>{{ $order->assignedTo?->name ?? '—' }}</td>
        <td>{{ $order->status_label }}</td>
        <td>{{ $goods }}</td>
        <td>{{ $cn ?: '—' }}</td>
        <td>{{ $order->speedaf_tracking_number ?? '—' }}</td>
        <td>{{ $order->tcs_tracking_number ?? '—' }}</td>
        <td>{{ number_format($order->total_weight_kg,2) }}</td>
        <td>{{ number_format($order->selling_price_per_kg ?? $order->rate_per_kg ?? 0) }}</td>
        <td>{{ number_format($order->cost_price_per_kg ?? 0) }}</td>
        <td>{{ number_format($order->freight_amount ?? 0) }}</td>
        <td><strong>{{ number_format($order->total_amount) }}</strong></td>
        <td style="color:{{ ($order->profit_amount??0)>0?'#10b981':'#ef4444' }}">{{ number_format($order->profit_amount ?? 0) }}</td>
        <td>{{ $order->inbound_date ? \Carbon\Carbon::parse($order->inbound_date)->format('d M Y') : '—' }}</td>
        <td class="{{ $order->payment_received?'paid':'unpaid' }}">{{ $order->payment_received?'Yes':'No' }}</td>
    </tr>
    @endforeach
    <tr class="total-row">
        <td colspan="12"><strong>GRAND TOTAL ({{ $orders->count() }} orders)</strong></td>
        <td><strong>{{ number_format($totalWeight,2) }} kg</strong></td>
        <td></td><td></td><td></td>
        <td><strong>PKR {{ number_format($totalAmount) }}</strong></td>
        <td style="color:#10b981"><strong>PKR {{ number_format($totalProfit) }}</strong></td>
        <td colspan="2"></td>
    </tr>
    </tbody>
</table>
@else
<table>
    <thead>
        <tr>
            <th>#</th>
            <th>Order #</th>
            <th>Date</th>
            <th>Customer</th>
            <th>Company</th>
            <th>Mobile</th>
            <th>Sales Person</th>
            <th>Status</th>
            <th>Goods</th>
            <th>CN Tracking</th>
            <th>Container #</th>
            <th>Vessel</th>
            <th>CBM</th>
            <th>Weight (kg)</th>
            <th>Sell/kg</th>
            <th>Cost/kg</th>
            <th>Freight (PKR)</th>
            <th>Total (PKR)</th>
            <th>Profit</th>
            <th>ETA</th>
            <th>Paid</th>
        </tr>
    </thead>
    <tbody>
    @php $totalCbm=0;$totalWeight=0;$totalAmount=0;$totalProfit=0; @endphp
    @foreach($orders as $i => $order)
    @php
    $goods = $order->items->pluck('product_name')->implode(', ');
    $cn    = $order->items->pluck('china_tracking_number')->filter()->implode(', ');
    $totalCbm    += $order->total_cbm;
    $totalWeight += $order->total_weight_kg;
    $totalAmount += $order->total_amount;
    $totalProfit += $order->profit_amount;
    @endphp
    <tr>
        <td>{{ $i+1 }}</td>
        <td><strong>{{ $order->order_number }}</strong></td>
        <td>{{ $order->created_at->format('d M Y') }}</td>
        <td>{{ $order->customer->name }}</td>
        <td>{{ $order->customer->company_name ?? '—' }}</td>
        <td>{{ $order->customer->mobile }}</td>
        <td>{{ $order->assignedTo?->name ?? '—' }}</td>
        <td>{{ ucwords(str_replace('_',' ',$order->sea_status ?? 'pending')) }}</td>
        <td>{{ $goods }}</td>
        <td>{{ $cn ?: '—' }}</td>
        <td>{{ $order->container_number ?? '—' }}</td>
        <td>{{ $order->vessel_name ?? '—' }}</td>
        <td>{{ number_format($order->total_cbm ?? 0,3) }}</td>
        <td>{{ number_format($order->total_weight_kg ?? 0,2) }}</td>
        <td>{{ number_format($order->selling_price_per_kg ?? $order->rate_per_kg ?? 0) }}</td>
        <td>{{ number_format($order->cost_price_per_kg ?? 0) }}</td>
        <td>{{ number_format($order->freight_amount ?? 0) }}</td>
        <td><strong>{{ number_format($order->total_amount ?? 0) }}</strong></td>
        <td style="color:{{ ($order->profit_amount??0)>0?'#10b981':'#ef4444' }}">{{ number_format($order->profit_amount ?? 0) }}</td>
        <td>{{ $order->eta_date ? \Carbon\Carbon::parse($order->eta_date)->format('d M Y') : '—' }}</td>
        <td class="{{ $order->payment_received?'paid':'unpaid' }}">{{ $order->payment_received?'Yes':'No' }}</td>
    </tr>
    @endforeach
    <tr class="total-row">
        <td colspan="12"><strong>GRAND TOTAL ({{ $orders->count() }} orders)</strong></td>
        <td><strong>{{ number_format($totalCbm,3) }} CBM</strong></td>
        <td><strong>{{ number_format($totalWeight,2) }} kg</strong></td>
        <td></td><td></td><td></td>
        <td><strong>PKR {{ number_format($totalAmount) }}</strong></td>
        <td style="color:#10b981"><strong>PKR {{ number_format($totalProfit) }}</strong></td>
        <td colspan="2"></td>
    </tr>
    </tbody>
</table>
@endif

<div class="footer">Speedaf Logistics CRM &nbsp;|&nbsp; Report generated on {{ now()->format('d M Y H:i') }} &nbsp;|&nbsp; Confidential</div>
</body>
</html>
