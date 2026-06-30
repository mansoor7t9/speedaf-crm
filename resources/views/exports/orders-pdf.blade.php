<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<style>
@page { margin: 18px 14px; }
* { margin:0;padding:0;box-sizing:border-box; }
body { font-family: Helvetica, Arial, sans-serif; font-size: 7.5px; color: #1e293b; }

.header { border-bottom: 2px solid #ff8300; padding-bottom: 8px; margin-bottom: 10px; }
.header-top { display: flex; justify-content: space-between; align-items: flex-start; }
.brand { font-size: 13px; font-weight: bold; color: #ff8300; }
.brand-sub { font-size: 7px; color: #94a3b8; margin-top: 1px; }
.title { font-size: 11px; font-weight: bold; color: #0f172a; margin-top: 4px; }
.meta { text-align: right; font-size: 7px; color: #64748b; line-height: 1.5; }
.meta strong { color: #0f172a; }

.filters-row { display: flex; gap: 14px; margin-top: 6px; font-size: 6.5px; color: #64748b; }
.filters-row span { background: #fff7ed; padding: 2px 7px; border-radius: 3px; color: #c2410c; font-weight: bold; }

table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
thead tr { background: #0f172a; }
thead th { padding: 5px 3px; text-align: left; font-size: 6.3px; font-weight: bold; color: #fff; text-transform: uppercase; letter-spacing: .2px; }
tbody tr { border-bottom: 1px solid #f1f5f9; }
tbody tr:nth-child(even) { background: #fafafa; }
tbody td { padding: 4px 3px; font-size: 6.8px; vertical-align: top; }
.order-num { font-weight: bold; color: #0f172a; }
.status-pill { display: inline-block; padding: 1px 5px; border-radius: 8px; font-size: 6px; font-weight: bold; background: #fff7ed; color: #c2410c; }
.paid-yes { color: #10b981; font-weight: bold; }
.paid-no { color: #ef4444; }
.profit-pos { color: #10b981; font-weight: bold; }
.profit-neg { color: #ef4444; font-weight: bold; }

.total-row { background: #fff7ed !important; border-top: 2px solid #ff8300; }
.total-row td { padding: 6px 3px; font-size: 7.5px; font-weight: bold; color: #0f172a; }

.footer { position: fixed; bottom: -10px; left: 0; right: 0; text-align: center; font-size: 6px; color: #cbd5e1; border-top: 1px solid #f1f5f9; padding-top: 4px; }
.small-text { font-size: 6.3px; color: #94a3b8; }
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
    @if($status !== 'All')
    <div class="filters-row">
        <span>Status: {{ ucwords(str_replace('_',' ',$status)) }}</span>
    </div>
    @endif
</div>

@if($type === 'air')
<table>
    <thead>
        <tr>
            <th style="width:4%;">#</th>
            <th style="width:9%;">Order #</th>
            <th style="width:6%;">Date</th>
            <th style="width:10%;">Customer</th>
            <th style="width:8%;">Sales Person</th>
            <th style="width:8%;">Status</th>
            <th style="width:12%;">Goods</th>
            <th style="width:9%;">CN Tracking</th>
            <th style="width:9%;">SPD/TCS</th>
            <th style="width:6%;">Weight</th>
            @if($includeProfit)
            <th style="width:6%;">Sell/kg</th>
            <th style="width:6%;">Cost/kg</th>
            @endif
            <th style="width:7%;">Total</th>
            @if($includeProfit)
            <th style="width:6%;">Profit</th>
            @endif
            <th style="width:4%;">Paid</th>
        </tr>
    </thead>
    <tbody>
    @php $totalWeight=0;$totalAmount=0;$totalProfit=0; @endphp
    @foreach($orders as $i => $order)
    @php
    $goods = $order->items->pluck('product_name')->implode(', ');
    $cn    = $order->items->pluck('china_tracking_number')->filter()->implode(', ');
    $totalWeight += $order->total_weight_kg ?? 0;
    $totalAmount += $order->total_amount ?? 0;
    $totalProfit += $order->profit_amount ?? 0;
    @endphp
    <tr>
        <td>{{ $i+1 }}</td>
        <td class="order-num">{{ $order->order_number }}</td>
        <td>{{ $order->created_at->format('d/m/y') }}</td>
        <td>{{ $order->customer->name }}<br><span class="small-text">{{ $order->customer->mobile }}</span></td>
        <td>{{ $order->assignedTo?->name ?? '—' }}</td>
        <td><span class="status-pill">{{ $order->status_label }}</span></td>
        <td>{{ \Illuminate\Support\Str::limit($goods, 40) }}</td>
        <td>{{ $cn ?: '—' }}</td>
        <td>{{ $order->speedaf_tracking_number ?? $order->tcs_tracking_number ?? '—' }}</td>
        <td>{{ number_format($order->total_weight_kg ?? 0,1) }}kg</td>
        @if($includeProfit)
        <td>{{ number_format($order->selling_price_per_kg ?? $order->rate_per_kg ?? 0) }}</td>
        <td>{{ number_format($order->cost_price_per_kg ?? 0) }}</td>
        @endif
        <td><strong>{{ number_format($order->total_amount ?? 0) }}</strong></td>
        @if($includeProfit)
        <td class="{{ ($order->profit_amount??0)>0?'profit-pos':'profit-neg' }}">{{ number_format($order->profit_amount ?? 0) }}</td>
        @endif
        <td class="{{ $order->payment_received?'paid-yes':'paid-no' }}">{{ $order->payment_received?'Y':'N' }}</td>
    </tr>
    @endforeach
    <tr class="total-row">
        <td colspan="9">GRAND TOTAL ({{ $orders->count() }} orders)</td>
        <td>{{ number_format($totalWeight,1) }}kg</td>
        @if($includeProfit)<td colspan="2"></td>@endif
        <td>PKR {{ number_format($totalAmount) }}</td>
        @if($includeProfit)<td class="profit-pos">{{ number_format($totalProfit) }}</td>@endif
        <td></td>
    </tr>
    </tbody>
</table>
@else
<table>
    <thead>
        <tr>
            <th style="width:4%;">#</th>
            <th style="width:9%;">Order #</th>
            <th style="width:6%;">Date</th>
            <th style="width:10%;">Customer</th>
            <th style="width:8%;">Sales Person</th>
            <th style="width:8%;">Status</th>
            <th style="width:10%;">Goods</th>
            <th style="width:8%;">Container</th>
            <th style="width:6%;">CBM</th>
            <th style="width:6%;">Weight</th>
            @if($includeProfit)
            <th style="width:5%;">Sell/kg</th>
            <th style="width:5%;">Cost/kg</th>
            @endif
            <th style="width:6%;">Total</th>
            @if($includeProfit)
            <th style="width:5%;">Profit</th>
            @endif
            <th style="width:4%;">Paid</th>
        </tr>
    </thead>
    <tbody>
    @php $totalCbm=0;$totalWeight=0;$totalAmount=0;$totalProfit=0; @endphp
    @foreach($orders as $i => $order)
    @php
    $goods = $order->items->pluck('product_name')->implode(', ');
    $totalCbm    += $order->total_cbm ?? 0;
    $totalWeight += $order->total_weight_kg ?? 0;
    $totalAmount += $order->total_amount ?? 0;
    $totalProfit += $order->profit_amount ?? 0;
    @endphp
    <tr>
        <td>{{ $i+1 }}</td>
        <td class="order-num">{{ $order->order_number }}</td>
        <td>{{ $order->created_at->format('d/m/y') }}</td>
        <td>{{ $order->customer->name }}<br><span class="small-text">{{ $order->customer->mobile }}</span></td>
        <td>{{ $order->assignedTo?->name ?? '—' }}</td>
        <td><span class="status-pill">{{ ucwords(str_replace('_',' ',$order->sea_status ?? 'pending')) }}</span></td>
        <td>{{ \Illuminate\Support\Str::limit($goods, 35) }}</td>
        <td>{{ $order->container_number ?? '—' }}@if($order->vessel_name)<br><span class="small-text">{{ $order->vessel_name }}</span>@endif</td>
        <td>{{ number_format($order->total_cbm ?? 0,2) }}</td>
        <td>{{ number_format($order->total_weight_kg ?? 0,1) }}kg</td>
        @if($includeProfit)
        <td>{{ number_format($order->selling_price_per_kg ?? $order->rate_per_kg ?? 0) }}</td>
        <td>{{ number_format($order->cost_price_per_kg ?? 0) }}</td>
        @endif
        <td><strong>{{ number_format($order->total_amount ?? 0) }}</strong></td>
        @if($includeProfit)
        <td class="{{ ($order->profit_amount??0)>0?'profit-pos':'profit-neg' }}">{{ number_format($order->profit_amount ?? 0) }}</td>
        @endif
        <td class="{{ $order->payment_received?'paid-yes':'paid-no' }}">{{ $order->payment_received?'Y':'N' }}</td>
    </tr>
    @endforeach
    <tr class="total-row">
        <td colspan="8">GRAND TOTAL ({{ $orders->count() }} orders)</td>
        <td>{{ number_format($totalCbm,2) }}</td>
        <td>{{ number_format($totalWeight,1) }}kg</td>
        @if($includeProfit)<td colspan="2"></td>@endif
        <td>PKR {{ number_format($totalAmount) }}</td>
        @if($includeProfit)<td class="profit-pos">{{ number_format($totalProfit) }}</td>@endif
        <td></td>
    </tr>
    </tbody>
</table>
@endif

<div class="footer">Speedaf Logistics CRM &nbsp;&middot;&nbsp; Confidential Report</div>

</body>
</html>
