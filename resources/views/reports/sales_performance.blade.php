@extends('layouts.app')
@section('title','Sales Performance')
@section('content')

<style>
.perf-card {
    background: rgba(255,255,255,0.75);
    backdrop-filter: blur(20px);
    border: 1px solid rgba(255,255,255,0.6);
    border-radius: 16px;
    box-shadow: 0 4px 24px rgba(15,23,42,.06);
    overflow: hidden;
    margin-bottom: 20px;
}
.perf-header {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 16px 20px;
    border-bottom: 1px solid rgba(241,245,249,0.8);
    background: rgba(248,250,252,0.5);
}
.emp-avatar {
    width: 40px; height: 40px;
    border-radius: 11px;
    display: flex; align-items: center; justify-content: center;
    font-weight: 800; font-size: .85rem; color: #fff;
    flex-shrink: 0;
}
.perf-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0;
}
.perf-section {
    padding: 16px 20px;
}
.perf-section:first-child {
    border-right: 1px solid rgba(241,245,249,0.8);
}
.section-title {
    font-size: .65rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 1.5px;
    margin-bottom: 12px;
    display: flex;
    align-items: center;
    gap: 6px;
}
.stat-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 5px 0;
    border-bottom: 1px solid rgba(241,245,249,0.6);
    font-size: .78rem;
}
.stat-row:last-child { border-bottom: none; }
.stat-label { color: #64748b; }
.stat-val { font-weight: 700; color: #0f172a; }
.stat-val.green  { color: #10b981; }
.stat-val.blue   { color: #2563eb; }
.stat-val.purple { color: #8b5cf6; }
.stat-val.orange { color: #f59e0b; }
.perf-footer {
    padding: 12px 20px;
    background: rgba(248,250,252,0.4);
    border-top: 1px solid rgba(241,245,249,0.8);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
}
.total-chip {
    padding: 4px 14px;
    border-radius: 20px;
    font-size: .72rem;
    font-weight: 700;
}
.rank-badge {
    width: 28px; height: 28px;
    border-radius: 8px;
    display: flex; align-items: center; justify-content: center;
    font-size: .78rem; font-weight: 800;
    flex-shrink: 0;
}
</style>

<div class="page-header">
    <div>
        <h1 class="page-title">Sales Performance</h1>
        <p class="page-subtitle">Air & Sea cargo breakdown per sales person</p>
    </div>
</div>

{{-- Date Filter --}}
<div class="card mb-4">
    <div class="card-body py-3 px-4">
        <form method="GET" class="d-flex align-items-center gap-2 flex-wrap">
            <span style="font-size:.68rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:1px;">Period</span>

            <a href="?date_from={{ now()->format('Y-m-d') }}&date_to={{ now()->format('Y-m-d') }}"
               class="btn btn-sm btn-outline-secondary" style="font-size:.72rem;padding:3px 12px;border-radius:20px;">Today</a>
            <a href="?date_from={{ now()->startOfWeek()->format('Y-m-d') }}&date_to={{ now()->format('Y-m-d') }}"
               class="btn btn-sm btn-outline-secondary" style="font-size:.72rem;padding:3px 12px;border-radius:20px;">This Week</a>
            <a href="?date_from={{ now()->startOfMonth()->format('Y-m-d') }}&date_to={{ now()->format('Y-m-d') }}"
               class="btn btn-sm {{ str_contains($dateLabel,'Month') ? 'btn-primary' : 'btn-outline-secondary' }}" style="font-size:.72rem;padding:3px 12px;border-radius:20px;">This Month</a>
            <a href="?date_from={{ now()->subMonth()->startOfMonth()->format('Y-m-d') }}&date_to={{ now()->subMonth()->endOfMonth()->format('Y-m-d') }}"
               class="btn btn-sm btn-outline-secondary" style="font-size:.72rem;padding:3px 12px;border-radius:20px;">Last Month</a>
            <a href="?date_from={{ now()->startOfYear()->format('Y-m-d') }}&date_to={{ now()->format('Y-m-d') }}"
               class="btn btn-sm btn-outline-secondary" style="font-size:.72rem;padding:3px 12px;border-radius:20px;">This Year</a>
            <a href="?range=all"
               class="btn btn-sm {{ $isAllTime ? 'btn-primary' : 'btn-outline-secondary' }}" style="font-size:.72rem;padding:3px 12px;border-radius:20px;">All Time</a>

            <div style="width:1px;height:22px;background:#e2e8f0;margin:0 2px;"></div>

            <input type="date" name="date_from" value="{{ $dateFrom }}" class="form-control form-control-sm" style="width:130px;height:30px;">
            <span style="font-size:.75rem;color:#94a3b8;">to</span>
            <input type="date" name="date_to" value="{{ $dateTo }}" class="form-control form-control-sm" style="width:130px;height:30px;">
            <button type="submit" class="btn btn-crm btn-sm" style="height:30px;padding:0 14px;font-size:.72rem;">Apply</button>

            <div class="ms-auto" style="font-size:.78rem;color:#2563eb;font-weight:600;">
                <i class="bi bi-calendar3 me-1"></i>{{ $dateLabel }}
            </div>
        </form>
    </div>
</div>

{{-- Grand Summary --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="kpi-card">
            <div class="kpi-icon" style="background:rgba(37,99,235,.1);color:#2563eb;">
                <i class="bi bi-airplane-fill"></i>
            </div>
            <div class="kpi-value">{{ $grandTotals['air_count'] }}</div>
            <div class="kpi-label">Air Shipments</div>
            <div class="kpi-sub" style="color:#2563eb;">{{ number_format($grandTotals['air_kg'],1) }} kg</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kpi-card">
            <div class="kpi-icon" style="background:rgba(14,165,233,.1);color:#0ea5e9;">
                <i class="bi bi-water"></i>
            </div>
            <div class="kpi-value">{{ $grandTotals['sea_count'] }}</div>
            <div class="kpi-label">Sea Shipments</div>
            <div class="kpi-sub" style="color:#0ea5e9;">{{ number_format($grandTotals['sea_cbm'],2) }} CBM</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kpi-card">
            <div class="kpi-icon" style="background:rgba(37,99,235,.1);color:#2563eb;">
                <i class="bi bi-currency-rupee"></i>
            </div>
            <div class="kpi-value" style="font-size:1.2rem;">{{ number_format($grandTotals['total_amount']/1000,0) }}K</div>
            <div class="kpi-label">Total Revenue</div>
            <div class="kpi-sub">PKR</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kpi-card">
            <div class="kpi-icon" style="background:rgba(16,185,129,.1);color:#10b981;">
                <i class="bi bi-graph-up-arrow"></i>
            </div>
            <div class="kpi-value" style="font-size:1.2rem;">{{ number_format($grandTotals['total_profit']/1000,0) }}K</div>
            <div class="kpi-label">Total Freight Profit</div>
            <div class="kpi-sub">PKR</div>
        </div>
    </div>
</div>

@php $colors = ['#2563eb','#10b981','#f59e0b','#8b5cf6','#ef4444','#0ea5e9','#ec4899','#14b8a6']; @endphp

{{-- No data --}}
@if(empty($salesData))
<div class="card">
    <div class="text-center py-5" style="color:#94a3b8;">
        <i class="bi bi-bar-chart" style="font-size:2.5rem;display:block;margin-bottom:10px;color:#e2e8f0;"></i>
        No sales data for this period
    </div>
</div>
@else

{{-- Employee Cards --}}
<div class="row g-3">
@foreach($salesData as $i => $data)
@php
    $emp   = $data['employee'];
    $air   = $data['air'];
    $sea   = $data['sea'];
    $total = $data['total'];
    $color = $colors[$i % count($colors)];
    $medals = ['🥇','🥈','🥉'];
@endphp
<div class="col-lg-6">
    <div class="perf-card">

        {{-- Header --}}
        <div class="perf-header">
            {{-- Rank --}}
            <div class="rank-badge" style="background:{{ $color }}18;color:{{ $color }};">
                @if($i < 3) {{ $medals[$i] }} @else <span style="font-size:.72rem;">{{ $i+1 }}</span> @endif
            </div>
            {{-- Avatar --}}
            <div class="emp-avatar" style="background:{{ $color }};">
                {{ strtoupper(substr($emp->name,0,2)) }}
            </div>
            {{-- Name --}}
            <div style="flex:1;">
                <div style="font-weight:700;font-size:.88rem;color:#0f172a;">{{ $emp->name }}</div>
                <div style="font-size:.7rem;color:#94a3b8;">{{ $emp->role_label ?? ucfirst($emp->role) }}</div>
            </div>
            {{-- Total orders badge --}}
            <div class="text-end">
                <div style="font-weight:800;font-size:1.1rem;color:{{ $color }};">{{ $total['orders'] }}</div>
                <div style="font-size:.65rem;color:#94a3b8;text-transform:uppercase;letter-spacing:.5px;">Orders</div>
            </div>
        </div>

        {{-- Stats Grid --}}
        <div class="perf-grid">

            {{-- AIR --}}
            <div class="perf-section">
                <div class="section-title" style="color:#2563eb;">
                    <i class="bi bi-airplane-fill"></i> Air Cargo
                </div>
                <div class="stat-row">
                    <span class="stat-label">Shipments</span>
                    <span class="stat-val blue">{{ $air['count'] }}</span>
                </div>
                <div class="stat-row">
                    <span class="stat-label">Total Weight</span>
                    <span class="stat-val">{{ number_format($air['kg'],2) }} kg</span>
                </div>
                <div class="stat-row">
                    <span class="stat-label">Total Amount</span>
                    <span class="stat-val blue">PKR {{ number_format($air['amount']) }}</span>
                </div>
                <div class="stat-row">
                    <span class="stat-label">Freight Profit</span>
                    <span class="stat-val green">PKR {{ number_format($air['profit']) }}</span>
                </div>
                <div class="stat-row">
                    <span class="stat-label">Delivered</span>
                    <span class="stat-val" style="color:#10b981;">{{ $air['delivered'] }}</span>
                </div>
            </div>

            {{-- SEA --}}
            <div class="perf-section">
                <div class="section-title" style="color:#0ea5e9;">
                    <i class="bi bi-water"></i> Sea Cargo
                </div>
                <div class="stat-row">
                    <span class="stat-label">Shipments</span>
                    <span class="stat-val" style="color:#0ea5e9;">{{ $sea['count'] }}</span>
                </div>
                <div class="stat-row">
                    <span class="stat-label">Total CBM</span>
                    <span class="stat-val">{{ number_format($sea['cbm'],3) }} m³</span>
                </div>
                <div class="stat-row">
                    <span class="stat-label">Total Weight</span>
                    <span class="stat-val">{{ number_format($sea['kg'],2) }} kg</span>
                </div>
                <div class="stat-row">
                    <span class="stat-label">Total Amount</span>
                    <span class="stat-val" style="color:#0ea5e9;">PKR {{ number_format($sea['amount']) }}</span>
                </div>
                <div class="stat-row">
                    <span class="stat-label">Freight Profit</span>
                    <span class="stat-val green">PKR {{ number_format($sea['profit']) }}</span>
                </div>
                <div class="stat-row">
                    <span class="stat-label">Delivered</span>
                    <span class="stat-val" style="color:#10b981;">{{ $sea['delivered'] }}</span>
                </div>
            </div>
        </div>

        {{-- Footer Totals --}}
        <div class="perf-footer">
            <div class="d-flex gap-2 flex-wrap">
                <span class="total-chip" style="background:rgba(37,99,235,.1);color:#2563eb;">
                    Total: PKR {{ number_format($total['amount']) }}
                </span>
                <span class="total-chip" style="background:rgba(16,185,129,.1);color:#10b981;">
                    Profit: PKR {{ number_format($total['profit']) }}
                </span>
            </div>
            {{-- Revenue bar --}}
            <div style="flex:1;max-width:140px;">
                @php $maxAmt = max(1, collect($salesData)->max(fn($d) => $d['total']['amount'])); @endphp
                <div style="height:6px;background:#f1f5f9;border-radius:3px;overflow:hidden;">
                    <div style="height:100%;width:{{ round($total['amount']/$maxAmt*100) }}%;background:linear-gradient(90deg,{{ $color }},{{ $color }}99);border-radius:3px;"></div>
                </div>
                <div style="font-size:.65rem;color:#94a3b8;margin-top:3px;text-align:right;">
                    {{ round($total['amount']/$maxAmt*100) }}% of top
                </div>
            </div>
        </div>
    </div>
</div>
@endforeach
</div>

{{-- Grand Total Row --}}
<div class="card mt-2" style="border:2px solid rgba(37,99,235,.2);">
    <div class="card-body px-4 py-3">
        <div class="d-flex flex-wrap gap-4 align-items-center">
            <div style="font-size:.72rem;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:1px;">Grand Total</div>
            <div class="d-flex gap-4 flex-wrap">
                <div>
                    <div style="font-size:.65rem;color:#94a3b8;">Air Shipments</div>
                    <div style="font-weight:800;color:#2563eb;">{{ $grandTotals['air_count'] }} orders · {{ number_format($grandTotals['air_kg'],1) }} kg</div>
                </div>
                <div>
                    <div style="font-size:.65rem;color:#94a3b8;">Sea Shipments</div>
                    <div style="font-weight:800;color:#0ea5e9;">{{ $grandTotals['sea_count'] }} orders · {{ number_format($grandTotals['sea_cbm'],2) }} CBM</div>
                </div>
                <div>
                    <div style="font-size:.65rem;color:#94a3b8;">Total Revenue</div>
                    <div style="font-weight:800;color:#2563eb;">PKR {{ number_format($grandTotals['total_amount']) }}</div>
                </div>
                <div>
                    <div style="font-size:.65rem;color:#94a3b8;">Total Freight Profit</div>
                    <div style="font-weight:800;color:#10b981;">PKR {{ number_format($grandTotals['total_profit']) }}</div>
                </div>
            </div>
        </div>
    </div>
</div>
@endif

@endsection
