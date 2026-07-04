<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<style>
@page { margin: 18px 16px; }
* { margin:0;padding:0;box-sizing:border-box; }
body { font-family: Helvetica, Arial, sans-serif; font-size: 8px; color: #1e293b; }

/* Header */
.header { background: linear-gradient(135deg, #ff8300, #ff6600); padding: 18px 20px; border-radius: 8px; margin-bottom: 14px; color: #fff; }
.header-top { display: flex; justify-content: space-between; align-items: flex-start; }
.brand { font-size: 16px; font-weight: bold; letter-spacing: .5px; }
.brand-sub { font-size: 8px; opacity: .85; margin-top: 2px; }
.site-name { font-size: 20px; font-weight: bold; margin-top: 8px; }
.site-meta { font-size: 8px; opacity: .9; margin-top: 3px; }
.badge-row { margin-top: 6px; }
.hbadge { display:inline-block; background: rgba(255,255,255,.2); padding: 2px 9px; border-radius: 10px; font-size: 7px; font-weight: bold; margin-right: 5px; }
.gen-date { text-align: right; font-size: 7.5px; opacity: .9; }

/* Summary cards */
.summary-row { display: flex; gap: 8px; margin-bottom: 14px; }
.sum-card { flex: 1; background: #f8fafc; border: 1px solid #f1f5f9; border-radius: 8px; padding: 10px 12px; }
.sum-card.highlight { background: #fff7ed; border-color: #ffd8ad; }
.sum-label { font-size: 6.5px; color: #94a3b8; text-transform: uppercase; font-weight: bold; letter-spacing: .3px; }
.sum-value { font-size: 14px; font-weight: bold; color: #0f172a; margin-top: 3px; }
.sum-value.green { color: #10b981; }
.sum-value.orange { color: #ff8300; }
.sum-value.red { color: #ef4444; }

/* Section headers */
.section-title { display: flex; align-items: center; gap: 6px; font-size: 10px; font-weight: bold; color: #0f172a; margin: 14px 0 8px; padding-bottom: 4px; border-bottom: 2px solid #ff8300; }
.section-title .icon-box { width: 14px; height: 14px; background: #ff8300; border-radius: 3px; display: inline-block; }
.section-title.sea .icon-box { background: #0ea5e9; }
.section-title.sea { border-bottom-color: #0ea5e9; }

/* Tables */
table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
thead tr { background: #0f172a; }
thead th { padding: 6px 5px; text-align: left; font-size: 7px; font-weight: bold; color: #fff; text-transform: uppercase; letter-spacing: .2px; white-space: nowrap; }
tbody tr { border-bottom: 1px solid #f1f5f9; }
tbody tr:nth-child(even) { background: #fafafa; }
tbody td { padding: 5px; font-size: 7.5px; vertical-align: top; }
.order-num { font-weight: bold; color: #0f172a; }
.profit-pos { color: #10b981; font-weight: bold; }
.profit-neg { color: #ef4444; font-weight: bold; }
.track-code { background: #fff7ed; color: #c2410c; padding: 1px 5px; border-radius: 3px; font-size: 6.5px; }

/* Footer */
.footer { text-align: center; font-size: 6.5px; color: #cbd5e1; margin-top: 14px; border-top: 1px solid #f1f5f9; padding-top: 8px; }
.small-empty { text-align: center; padding: 12px; color: #94a3b8; font-size: 7.5px; }
</style>
</head>
<body>

<div class="header">
    <div class="header-top">
        <div>
            <div class="brand">SPEEDAF LOGISTICS</div>
            <div class="brand-sub">China ↔ Pakistan Cargo Solutions</div>
            <div class="site-name">{{ $branch->name }}</div>
            <div class="site-meta">{{ $branch->city }}, Pakistan @if($branch->manager_name) &nbsp;·&nbsp; Managed by {{ $branch->manager_name }} @endif</div>
            <div class="badge-row">
                <span class="hbadge">{{ strtoupper($branch->code) }}</span>
                @if($branch->ownership_type === 'franchise')<span class="hbadge">FRANCHISE</span>@endif
                @if($branch->type !== 'branch')<span class="hbadge">{{ strtoupper(str_replace('_',' ',$branch->type)) }}</span>@endif
            </div>
        </div>
        <div class="gen-date">
            <div>SITE PERFORMANCE REPORT</div>
            <div style="margin-top:2px;">{{ now()->format('d M Y, H:i') }}</div>
        </div>
    </div>
</div>

{{-- Summary --}}
<div class="summary-row">
    <div class="sum-card highlight">
        <div class="sum-label">Total Orders</div>
        <div class="sum-value orange">{{ $stats['total_orders'] }}</div>
    </div>
    <div class="sum-card">
        <div class="sum-label">Total Revenue</div>
        <div class="sum-value">Rs. {{ number_format($stats['total_revenue']) }}</div>
    </div>
    <div class="sum-card">
        <div class="sum-label">Total Profit</div>
        <div class="sum-value {{ $stats['total_profit']>=0?'green':'red' }}">Rs. {{ number_format($stats['total_profit']) }}</div>
    </div>
    <div class="sum-card">
        <div class="sum-label">Total Expenses</div>
        <div class="sum-value red">Rs. {{ number_format($stats['total_expenses']) }}</div>
    </div>
    <div class="sum-card highlight">
        <div class="sum-label">Net Profit</div>
        <div class="sum-value {{ $stats['net_profit']>=0?'green':'red' }}">Rs. {{ number_format($stats['net_profit']) }}</div>
    </div>
    <div class="sum-card">
        <div class="sum-label">Customers</div>
        <div class="sum-value">{{ $stats['customers'] }}</div>
    </div>
    <div class="sum-card">
        <div class="sum-label">Staff</div>
        <div class="sum-value">{{ $stats['employees_count'] }}</div>
    </div>
</div>

{{-- Air Orders --}}
<div class="section-title"><span class="icon-box"></span>Air Cargo Orders ({{ $allAirOrders->count() }})</div>
<table>
    <thead>
        <tr>
            <th>Order #</th><th>Date</th><th>Customer</th><th>Sales Person</th>
            <th>China Tracking</th><th>Rate/KG</th><th>Weight</th><th>Amount</th><th>Profit</th>
        </tr>
    </thead>
    <tbody>
        @forelse($allAirOrders as $o)
        <tr>
            <td class="order-num">{{ $o->order_number }}</td>
            <td>{{ $o->created_at->format('d M Y') }}</td>
            <td>{{ $o->customer->name ?? 'Deleted' }}</td>
            <td>{{ $o->assignedTo->name ?? '—' }}</td>
            <td>
                @foreach($o->items->pluck('china_tracking_number')->filter() as $tn)
                <span class="track-code">{{ $tn }}</span>
                @endforeach
            </td>
            <td>Rs. {{ number_format($o->rate_per_kg,0) }}</td>
            <td>{{ number_format($o->total_weight_kg ?? 0,1) }} kg</td>
            <td>Rs. {{ number_format($o->total_amount) }}</td>
            <td class="{{ ($o->profit_amount ?? 0) >= 0 ? 'profit-pos' : 'profit-neg' }}">Rs. {{ number_format($o->profit_amount ?? 0) }}</td>
        </tr>
        @empty
        <tr><td colspan="9" class="small-empty">No air orders for this site</td></tr>
        @endforelse
    </tbody>
</table>

{{-- Sea Orders --}}
<div class="section-title sea"><span class="icon-box"></span>Sea Cargo Orders ({{ $allSeaOrders->count() }})</div>
<table>
    <thead>
        <tr>
            <th>Order #</th><th>Date</th><th>Customer</th><th>Sales Person</th>
            <th>China Tracking</th><th>Rate/CBM</th><th>CBM</th><th>Amount</th><th>Profit</th>
        </tr>
    </thead>
    <tbody>
        @forelse($allSeaOrders as $o)
        <tr>
            <td class="order-num">{{ $o->order_number }}</td>
            <td>{{ $o->created_at->format('d M Y') }}</td>
            <td>{{ $o->customer->name ?? 'Deleted' }}</td>
            <td>{{ $o->assignedTo->name ?? '—' }}</td>
            <td>
                @foreach($o->items->pluck('china_tracking_number')->filter() as $tn)
                <span class="track-code">{{ $tn }}</span>
                @endforeach
            </td>
            <td>Rs. {{ number_format($o->rate_per_cbm,0) }}</td>
            <td>{{ number_format($o->total_cbm ?? 0,2) }}</td>
            <td>Rs. {{ number_format($o->total_amount) }}</td>
            <td class="{{ ($o->profit_amount ?? 0) >= 0 ? 'profit-pos' : 'profit-neg' }}">Rs. {{ number_format($o->profit_amount ?? 0) }}</td>
        </tr>
        @empty
        <tr><td colspan="9" class="small-empty">No sea orders for this site</td></tr>
        @endforelse
    </tbody>
</table>

{{-- Employees --}}
<div class="section-title"><span class="icon-box"></span>Staff ({{ $employees->count() }})</div>
<table>
    <thead><tr><th>Name</th><th>Role</th><th>Email</th><th>Phone</th></tr></thead>
    <tbody>
        @forelse($employees as $e)
        <tr>
            <td class="order-num">{{ $e->name }}</td>
            <td>{{ ucfirst(str_replace('_',' ',$e->role)) }}</td>
            <td>{{ $e->email }}</td>
            <td>{{ $e->phone ?? '—' }}</td>
        </tr>
        @empty
        <tr><td colspan="4" class="small-empty">No staff assigned</td></tr>
        @endforelse
    </tbody>
</table>

{{-- Expenses --}}
<div class="section-title"><span class="icon-box"></span>Expenses ({{ $expenses->count() }})</div>
<table>
    <thead><tr><th>Date</th><th>Category</th><th>Amount</th><th>Status</th><th>Submitted By</th></tr></thead>
    <tbody>
        @forelse($expenses as $ex)
        <tr>
            <td>{{ \Carbon\Carbon::parse($ex->expense_date)->format('d M Y') }}</td>
            <td>{{ $ex->category ?? ucfirst($ex->type) }}</td>
            <td>Rs. {{ number_format($ex->amount) }}</td>
            <td>{{ ucfirst($ex->status) }}</td>
            <td>{{ $ex->createdBy->name ?? '—' }}</td>
        </tr>
        @empty
        <tr><td colspan="5" class="small-empty">No expenses recorded</td></tr>
        @endforelse
    </tbody>
</table>

<div class="footer">
    Speedaf Logistics — Confidential Site Performance Report — Generated by CRM System
</div>

</body>
</html>
