<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<style>
@page { margin: 16px 14px; }
* { margin:0;padding:0;box-sizing:border-box; }
body { font-family: Helvetica, Arial, sans-serif; font-size: 8px; color: #1e293b; }

.header { border-bottom: 2px solid #ff8300; padding-bottom: 8px; margin-bottom: 10px; }
.header-top { display: flex; justify-content: space-between; align-items: flex-start; }
.brand { font-size: 14px; font-weight: bold; color: #ff8300; }
.brand-sub { font-size: 7.5px; color: #94a3b8; margin-top: 1px; }
.title { font-size: 12px; font-weight: bold; color: #0f172a; margin-top: 4px; }
.meta { text-align: right; font-size: 7.5px; color: #64748b; line-height: 1.6; }
.meta strong { color: #0f172a; }

.filters-row { display: flex; gap: 8px; margin-top: 6px; font-size: 7px; color: #64748b; flex-wrap: wrap; }
.filters-row span { background: #fff7ed; padding: 2px 8px; border-radius: 3px; color: #c2410c; font-weight: bold; }

table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
thead tr { background: #0f172a; }
thead th { padding: 6px 4px; text-align: left; font-size: 7px; font-weight: bold; color: #fff; text-transform: uppercase; letter-spacing: .2px; white-space: nowrap; }
tbody tr { border-bottom: 1px solid #f1f5f9; }
tbody tr:nth-child(even) { background: #fafafa; }
tbody td { padding: 5px 4px; font-size: 7.5px; vertical-align: top; }
.order-num { font-weight: bold; color: #0f172a; }
.status-pill { display: inline-block; padding: 1px 6px; border-radius: 8px; font-size: 6.5px; font-weight: bold; background: #fff7ed; color: #c2410c; white-space: nowrap; }
.paid-yes { color: #10b981; font-weight: bold; }
.paid-no { color: #ef4444; }
.profit-pos { color: #10b981; font-weight: bold; }
.profit-neg { color: #ef4444; font-weight: bold; }

.total-row { background: #fff7ed !important; border-top: 2px solid #ff8300; }
.total-row td { padding: 7px 4px; font-size: 8px; font-weight: bold; color: #0f172a; }

.footer { text-align: center; font-size: 6.5px; color: #cbd5e1; margin-top: 10px; border-top: 1px solid #f1f5f9; padding-top: 6px; }
.small-text { font-size: 6.8px; color: #94a3b8; }
</style>
</head>
<body>

<div class="header">
    <div class="header-top">
        <div>
            <div class="brand">SPEEDAF LOGISTICS</div>
            <div class="brand-sub">China to Pakistan Import Management</div>
            <div class="title">{{ $title }}</div>
        </div>
        <div class="meta">
            <div>Generated: <strong>{{ now()->format('d M Y, H:i') }}</strong></div>
            <div>Total Records: <strong>{{ $orders->count() }}</strong></div>
        </div>
    </div>
    @if($status !== 'All' || $customerName || $employeeName)
    <div class="filters-row">
        @if($status !== 'All')<span>Status: {{ ucwords(str_replace('_',' ',$status)) }}</span>@endif
        @if($customerName)<span>Customer: {{ $customerName }}</span>@endif
        @if($employeeName)<span>Sales Person: {{ $employeeName }}</span>@endif
        @if(!empty($containerNumber))<span>Container: {{ $containerNumber }}</span>@endif
    </div>
    @endif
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
            <th>TCS Tracking</th>
            <th>Weight</th>
            @if($includeCost)
            <th>Sell/kg</th>
            <th>Cost/kg</th>
            @endif
            <th>Freight</th>
            <th>Total</th>
            @if($includeProfit)
            <th>Profit</th>
            @endif
            <th>Inbound</th>
            <th>Paid</th>
        </tr>
    </thead>
    <tbody>
    @php $totalWeight=0;$totalAmount=0;$totalProfit=0;$totalFreight=0; @endphp
    @foreach($orders as $i => $order)
    @php
    $goods = $order->items->pluck('product_name')->implode(', ');
    $cn    = $order->items->pluck('china_tracking_number')->filter()->implode(', ');
    $totalWeight  += $order->total_weight_kg ?? 0;
    $totalAmount  += $order->total_amount ?? 0;
    $totalProfit  += $order->profit_amount ?? 0;
    $totalFreight += $order->freight_amount ?? 0;
    @endphp
    <tr>
        <td>{{ $i+1 }}</td>
        <td class="order-num">{{ $order->order_number }}</td>
        <td>{{ $order->created_at->format('d M Y') }}</td>
        <td>{{ $order->customer->name }}</td>
        <td>{{ $order->customer->company_name ?? '—' }}</td>
        <td>{{ $order->customer->mobile }}</td>
        <td>{{ $order->assignedTo?->name ?? '—' }}</td>
        <td><span class="status-pill">{{ $order->status_label }}</span></td>
        <td>{{ $goods }}</td>
        <td>{{ $cn ?: '—' }}</td>
        <td>{{ $order->speedaf_tracking_number ?? '—' }}</td>
        <td>{{ $order->tcs_tracking_number ?? '—' }}</td>
        <td>{{ number_format($order->total_weight_kg ?? 0,2) }} kg</td>
        @if($includeCost)
        <td>{{ number_format($order->selling_price_per_kg ?? $order->rate_per_kg ?? 0) }}</td>
        <td>{{ number_format($order->cost_price_per_kg ?? 0) }}</td>
        @endif
        <td>{{ number_format($order->freight_amount ?? 0) }}</td>
        <td><strong>{{ number_format($order->total_amount ?? 0) }}</strong></td>
        @if($includeProfit)
        <td class="{{ ($order->profit_amount??0)>0?'profit-pos':'profit-neg' }}">{{ number_format($order->profit_amount ?? 0) }}</td>
        @endif
        <td>{{ $order->inbound_date ? \Carbon\Carbon::parse($order->inbound_date)->format('d M Y') : '—' }}</td>
        <td class="{{ $order->payment_received?'paid-yes':'paid-no' }}">{{ $order->payment_received?'Yes':'No' }}</td>
    </tr>
    @endforeach
    <tr class="total-row">
        <td colspan="12">GRAND TOTAL ({{ $orders->count() }} orders)</td>
        <td>{{ number_format($totalWeight,2) }} kg</td>
        @if($includeCost)<td colspan="2"></td>@endif
        <td>{{ number_format($totalFreight) }}</td>
        <td>PKR {{ number_format($totalAmount) }}</td>
        @if($includeProfit)<td class="profit-pos">{{ number_format($totalProfit) }}</td>@endif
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
            <th>Weight</th>
            @if($includeCost)
            <th>Sell/kg</th>
            <th>Cost/kg</th>
            @endif
            <th>Freight</th>
            <th>Total</th>
            @if($includeProfit)
            <th>Profit</th>
            @endif
            <th>ETA</th>
            <th>Paid</th>
        </tr>
    </thead>
    <tbody>
    @php $totalCbm=0;$totalWeight=0;$totalAmount=0;$totalProfit=0;$totalFreight=0; @endphp
    @foreach($orders as $i => $order)
    @php
    $goods = $order->items->pluck('product_name')->implode(', ');
    $cn    = $order->items->pluck('china_tracking_number')->filter()->implode(', ');
    $totalCbm     += $order->total_cbm ?? 0;
    $totalWeight  += $order->total_weight_kg ?? 0;
    $totalAmount  += $order->total_amount ?? 0;
    $totalProfit  += $order->profit_amount ?? 0;
    $totalFreight += $order->freight_amount ?? 0;
    @endphp
    <tr>
        <td>{{ $i+1 }}</td>
        <td class="order-num">{{ $order->order_number }}</td>
        <td>{{ $order->created_at->format('d M Y') }}</td>
        <td>{{ $order->customer->name }}</td>
        <td>{{ $order->customer->company_name ?? '—' }}</td>
        <td>{{ $order->customer->mobile }}</td>
        <td>{{ $order->assignedTo?->name ?? '—' }}</td>
        <td><span class="status-pill">{{ ucwords(str_replace('_',' ',$order->sea_status ?? 'pending')) }}</span></td>
        <td>{{ $goods }}</td>
        <td>{{ $cn ?: '—' }}</td>
        <td>{{ $order->container_number ?? '—' }}</td>
        <td>{{ $order->vessel_name ?? '—' }}</td>
        <td>{{ number_format($order->total_cbm ?? 0,3) }}</td>
        <td>{{ number_format($order->total_weight_kg ?? 0,2) }} kg</td>
        @if($includeCost)
        <td>{{ number_format($order->selling_price_per_kg ?? $order->rate_per_kg ?? 0) }}</td>
        <td>{{ number_format($order->cost_price_per_kg ?? 0) }}</td>
        @endif
        <td>{{ number_format($order->freight_amount ?? 0) }}</td>
        <td><strong>{{ number_format($order->total_amount ?? 0) }}</strong></td>
        @if($includeProfit)
        <td class="{{ ($order->profit_amount??0)>0?'profit-pos':'profit-neg' }}">{{ number_format($order->profit_amount ?? 0) }}</td>
        @endif
        <td>{{ $order->eta_date ? \Carbon\Carbon::parse($order->eta_date)->format('d M Y') : '—' }}</td>
        <td class="{{ $order->payment_received?'paid-yes':'paid-no' }}">{{ $order->payment_received?'Yes':'No' }}</td>
    </tr>
    @endforeach
    <tr class="total-row">
        <td colspan="12">GRAND TOTAL ({{ $orders->count() }} orders)</td>
        <td>{{ number_format($totalCbm,3) }}</td>
        <td>{{ number_format($totalWeight,2) }} kg</td>
        @if($includeCost)<td colspan="2"></td>@endif
        <td>{{ number_format($totalFreight) }}</td>
        <td>PKR {{ number_format($totalAmount) }}</td>
        @if($includeProfit)<td class="profit-pos">{{ number_format($totalProfit) }}</td>@endif
        <td colspan="2"></td>
    </tr>
    </tbody>
</table>
@endif

<div class="footer">Speedaf Logistics CRM &nbsp;&middot;&nbsp; Confidential Report &nbsp;&middot;&nbsp; Generated {{ now()->format('d M Y H:i') }}</div>

</body>
</html>
