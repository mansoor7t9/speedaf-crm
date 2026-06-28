@extends('layouts.app')
@section('title','Shipment Alerts')
@section('content')

<style>
.alert-card {
    background: rgba(255,255,255,0.75);
    backdrop-filter: blur(16px);
    border-radius: 14px;
    overflow: hidden;
    transition: all .2s;
    margin-bottom: 12px;
}
.alert-card:hover { transform: translateY(-1px); box-shadow: 0 8px 24px rgba(0,0,0,.08); }
.alert-card.critical { border-left: 4px solid #ef4444; }
.alert-card.warning  { border-left: 4px solid #f59e0b; }
.alert-badge-critical { background: rgba(239,68,68,.1); color: #dc2626; padding: 3px 10px; border-radius: 20px; font-size: .72rem; font-weight: 700; }
.alert-badge-warning  { background: rgba(245,158,11,.1); color: #d97706; padding: 3px 10px; border-radius: 20px; font-size: .72rem; font-weight: 700; }
.days-badge { font-size: 1.4rem; font-weight: 800; line-height: 1; }
</style>

<div class="page-header">
    <div>
        <h1 class="page-title">Shipment Alerts</h1>
        <p class="page-subtitle">Shipments stuck on same status for too long</p>
    </div>
    {{-- Threshold filter --}}
    <div class="d-flex gap-2 align-items-center">
        <span style="font-size:.78rem;color:#64748b;">Show stuck for:</span>
        @foreach([1,2,3,5,7] as $d)
        <a href="?days={{ $d }}"
           class="btn btn-sm {{ $threshold == $d ? 'btn-primary' : 'btn-outline-secondary' }}"
           style="font-size:.75rem;padding:4px 12px;border-radius:20px;">{{ $d }}d+</a>
        @endforeach
    </div>
</div>

{{-- Summary Stats --}}
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="kpi-card">
            <div class="kpi-icon" style="background:rgba(239,68,68,.1);color:#ef4444;">
                <i class="bi bi-exclamation-triangle-fill"></i>
            </div>
            <div class="kpi-value" style="color:#ef4444;">{{ $stats['critical'] }}</div>
            <div class="kpi-label">Critical (5+ days)</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="kpi-card">
            <div class="kpi-icon" style="background:rgba(245,158,11,.1);color:#f59e0b;">
                <i class="bi bi-clock-history"></i>
            </div>
            <div class="kpi-value" style="color:#f59e0b;">{{ $stats['warning'] }}</div>
            <div class="kpi-label">Warning (2-4 days)</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="kpi-card">
            <div class="kpi-icon" style="background:rgba(37,99,235,.1);color:#2563eb;">
                <i class="bi bi-list-check"></i>
            </div>
            <div class="kpi-value">{{ $stats['total'] }}</div>
            <div class="kpi-label">Total Stuck Orders</div>
        </div>
    </div>
</div>

@if($stuckOrders->isEmpty())
<div class="card" style="border:1px solid #f1f5f9;border-radius:16px;">
    <div class="card-body text-center py-5">
        <i class="bi bi-check-circle-fill" style="font-size:2.5rem;color:#10b981;display:block;margin-bottom:12px;"></i>
        <div class="fw-600" style="font-size:1.1rem;color:#0f172a;">All Clear!</div>
        <div style="color:#64748b;font-size:.85rem;margin-top:4px;">No shipments stuck for {{ $threshold }}+ days</div>
    </div>
</div>
@else

{{-- Critical --}}
@if($critical->count() > 0)
<div style="font-size:.65rem;font-weight:700;color:#ef4444;text-transform:uppercase;letter-spacing:1.5px;margin-bottom:10px;">
    <i class="bi bi-exclamation-triangle-fill me-1"></i>Critical — 5+ Days Stuck
</div>
@foreach($critical as $order)
@include('alerts._card', ['order' => $order, 'type' => 'critical'])
@endforeach
@endif

{{-- Warning --}}
@if($warning->count() > 0)
<div style="font-size:.65rem;font-weight:700;color:#f59e0b;text-transform:uppercase;letter-spacing:1.5px;margin:20px 0 10px;">
    <i class="bi bi-clock-history me-1"></i>Warning — 2-4 Days Stuck
</div>
@foreach($warning as $order)
@include('alerts._card', ['order' => $order, 'type' => 'warning'])
@endforeach
@endif

@endif

@endsection
