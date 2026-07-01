@extends('layouts.app')
@section('title','Smart Alerts')
@section('content')

<style>
.alert-card {
    background: #fff;
    border: 1px solid #f1f5f9;
    border-radius: 14px;
    overflow: hidden;
    transition: all .2s;
    margin-bottom: 10px;
}
.alert-card:hover { transform: translateY(-1px); box-shadow: 0 8px 24px rgba(0,0,0,.08); }
.alert-card.critical { border-left: 4px solid #ef4444; }
.alert-card.warning  { border-left: 4px solid #f59e0b; }
.alert-badge-critical { background: rgba(239,68,68,.1); color: #dc2626; padding: 3px 10px; border-radius: 20px; font-size: .68rem; font-weight: 700; }
.alert-badge-warning  { background: rgba(245,158,11,.1); color: #d97706; padding: 3px 10px; border-radius: 20px; font-size: .68rem; font-weight: 700; }
.days-badge { font-size: 1.5rem; font-weight: 800; line-height: 1; }
</style>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="bi bi-bell-fill me-2" style="color:#ff8300;"></i>Smart Alerts</h1>
        <p class="page-subtitle">Orders and queries stuck on same status for too long</p>
    </div>
    <div class="d-flex gap-2 align-items-center">
        <span style="font-size:.78rem;color:#64748b;">Show stuck for:</span>
        @foreach([1,2,3,5,7] as $d)
        <a href="?days={{ $d }}"
           style="font-size:.72rem;padding:5px 12px;border-radius:20px;text-decoration:none;font-weight:700;
           background:{{ $threshold==$d?'#ff8300':'#fff' }};color:{{ $threshold==$d?'#fff':'#64748b' }};
           border:1.5px solid {{ $threshold==$d?'#ff8300':'#e2e8f0' }};">{{ $d }}d+</a>
        @endforeach
    </div>
</div>

{{-- Summary Stats --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <a href="?days={{ $threshold }}&filter=critical" style="text-decoration:none;">
        <div class="card" style="border-radius:14px;padding:16px;border:1.5px solid {{ request('filter')==='critical'?'#ef4444':'#f1f5f9' }};">
            <div style="display:flex;align-items:center;gap:10px;">
                <div style="width:36px;height:36px;border-radius:10px;background:rgba(239,68,68,.1);display:flex;align-items:center;justify-content:center;">
                    <i class="bi bi-exclamation-triangle-fill" style="color:#ef4444;"></i>
                </div>
                <div>
                    <div style="font-size:1.3rem;font-weight:800;color:#ef4444;">{{ $stats['critical'] }}</div>
                    <div style="font-size:.65rem;color:#94a3b8;font-weight:700;text-transform:uppercase;">Critical 5d+</div>
                </div>
            </div>
        </div>
        </a>
    </div>
    <div class="col-6 col-md-3">
        <a href="?days={{ $threshold }}&filter=warning" style="text-decoration:none;">
        <div class="card" style="border-radius:14px;padding:16px;border:1.5px solid {{ request('filter')==='warning'?'#f59e0b':'#f1f5f9' }};">
            <div style="display:flex;align-items:center;gap:10px;">
                <div style="width:36px;height:36px;border-radius:10px;background:rgba(245,158,11,.1);display:flex;align-items:center;justify-content:center;">
                    <i class="bi bi-clock-history" style="color:#f59e0b;"></i>
                </div>
                <div>
                    <div style="font-size:1.3rem;font-weight:800;color:#f59e0b;">{{ $stats['warning'] }}</div>
                    <div style="font-size:.65rem;color:#94a3b8;font-weight:700;text-transform:uppercase;">Warning</div>
                </div>
            </div>
        </div>
        </a>
    </div>
    <div class="col-6 col-md-3">
        <a href="?days={{ $threshold }}&filter=air" style="text-decoration:none;">
        <div class="card" style="border-radius:14px;padding:16px;border:1.5px solid {{ request('filter')==='air'?'#ff8300':'#f1f5f9' }};">
            <div style="display:flex;align-items:center;gap:10px;">
                <div style="width:36px;height:36px;border-radius:10px;background:rgba(255,131,0,.1);display:flex;align-items:center;justify-content:center;">
                    <i class="bi bi-airplane-fill" style="color:#ff8300;"></i>
                </div>
                <div>
                    <div style="font-size:1.3rem;font-weight:800;color:#ff8300;">{{ $stats['air_count'] }}</div>
                    <div style="font-size:.65rem;color:#94a3b8;font-weight:700;text-transform:uppercase;">Air Orders</div>
                </div>
            </div>
        </div>
        </a>
    </div>
    <div class="col-6 col-md-3">
        <a href="?days={{ $threshold }}&filter=sea" style="text-decoration:none;">
        <div class="card" style="border-radius:14px;padding:16px;border:1.5px solid {{ request('filter')==='sea'?'#0ea5e9':'#f1f5f9' }};">
            <div style="display:flex;align-items:center;gap:10px;">
                <div style="width:36px;height:36px;border-radius:10px;background:rgba(14,165,233,.1);display:flex;align-items:center;justify-content:center;">
                    <i class="bi bi-water" style="color:#0ea5e9;"></i>
                </div>
                <div>
                    <div style="font-size:1.3rem;font-weight:800;color:#0ea5e9;">{{ $stats['sea_count'] }}</div>
                    <div style="font-size:.65rem;color:#94a3b8;font-weight:700;text-transform:uppercase;">Sea Orders</div>
                </div>
            </div>
        </div>
        </a>
    </div>
    @if(request('filter'))
    <div class="col-12">
        <a href="?days={{ $threshold }}" style="font-size:.75rem;color:#ff8300;font-weight:600;text-decoration:none;">
            <i class="bi bi-x-circle me-1"></i>Clear filter
        </a>
    </div>
    @endif
</div>

@if($allStuck->isEmpty())
<div class="card" style="border:1px solid #f1f5f9;border-radius:16px;">
    <div class="card-body text-center py-5">
        <i class="bi bi-check-circle-fill" style="font-size:2.5rem;color:#10b981;display:block;margin-bottom:12px;"></i>
        <div class="fw-600" style="font-size:1.1rem;color:#0f172a;">All Clear!</div>
        <div style="color:#64748b;font-size:.85rem;margin-top:4px;">Nothing stuck for {{ $threshold }}+ days</div>
    </div>
</div>
@else

@if(in_array(request('filter'), ['air','sea']))
{{-- Filtered by module - show all together --}}
<div style="font-size:.65rem;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:1.5px;margin-bottom:10px;">
    <i class="bi bi-list-ul me-1"></i>{{ ucfirst(request('filter')) }} Orders — {{ $allStuck->count() }} Stuck
</div>
@foreach($allStuck as $item)
@php $cardType = $item->days_stuck >= 5 ? 'critical' : 'warning'; @endphp
@include('alerts._card', ['item' => $item, 'type' => $cardType])
@endforeach
@else
{{-- Critical --}}
@if($critical->count() > 0)
<div style="font-size:.65rem;font-weight:700;color:#ef4444;text-transform:uppercase;letter-spacing:1.5px;margin-bottom:10px;">
    <i class="bi bi-exclamation-triangle-fill me-1"></i>Critical — 5+ Days Stuck
</div>
@foreach($critical as $item)
@include('alerts._card', ['item' => $item, 'type' => 'critical'])
@endforeach
@endif

{{-- Warning --}}
@if($warning->count() > 0)
<div style="font-size:.65rem;font-weight:700;color:#f59e0b;text-transform:uppercase;letter-spacing:1.5px;margin:20px 0 10px;">
    <i class="bi bi-clock-history me-1"></i>Warning — 2-4 Days Stuck
</div>
@foreach($warning as $item)
@include('alerts._card', ['item' => $item, 'type' => 'warning'])
@endforeach
@endif
@endif

@endif

@endsection
