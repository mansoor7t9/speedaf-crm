@extends('layouts.app')
@section('title','Track Shipment')
@section('content')

<style>
.track-hero {
    background: linear-gradient(135deg, #1e40af 0%, #0ea5e9 100%);
    border-radius: 20px;
    padding: 48px 40px;
    text-align: center;
    margin-bottom: 32px;
    position: relative;
    overflow: hidden;
}
.track-hero::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -10%;
    width: 400px;
    height: 400px;
    border-radius: 50%;
    background: rgba(255,255,255,.06);
}
.track-hero::after {
    content: '';
    position: absolute;
    bottom: -30%;
    left: -5%;
    width: 300px;
    height: 300px;
    border-radius: 50%;
    background: rgba(255,255,255,.04);
}
.track-input-wrap {
    max-width: 600px;
    margin: 24px auto 0;
    position: relative;
    z-index: 1;
}
.track-input {
    width: 100%;
    padding: 16px 160px 16px 20px;
    border-radius: 14px;
    border: none;
    font-size: 1rem;
    box-shadow: 0 8px 32px rgba(0,0,0,.15);
    outline: none;
}
.track-btn {
    position: absolute;
    right: 6px;
    top: 6px;
    bottom: 6px;
    padding: 0 24px;
    background: #1e40af;
    color: #fff;
    border: none;
    border-radius: 10px;
    font-weight: 700;
    font-size: .9rem;
    cursor: pointer;
    transition: all .2s;
}
.track-btn:hover { background: #1d3faa; }
.search-hint {
    font-size: .8rem;
    color: rgba(255,255,255,.7);
    margin-top: 12px;
}
.recent-card {
    background: rgba(255,255,255,0.75);
    backdrop-filter: blur(16px);
    border: 1px solid rgba(255,255,255,0.6);
    border-radius: 14px;
    padding: 20px;
    cursor: pointer;
    transition: all .2s;
    text-decoration: none;
    display: block;
}
.recent-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(0,0,0,.08);
}
</style>

<div class="track-hero">
    <div style="position:relative;z-index:1;">
        <div style="font-size:.75rem;font-weight:700;color:rgba(255,255,255,.7);text-transform:uppercase;letter-spacing:2px;margin-bottom:10px;">
            <i class="bi bi-geo-alt-fill me-1"></i>Shipment Tracking
        </div>
        <h1 style="font-size:2rem;font-weight:800;color:#fff;margin-bottom:6px;">Track Your Parcel</h1>
        <p style="color:rgba(255,255,255,.8);font-size:.95rem;">Enter order number, tracking number or goods name</p>

        <div class="track-input-wrap">
            <form action="{{ route('tracking.search') }}" method="GET">
                <input type="text" name="q" class="track-input"
                       placeholder="SPD-ORD-2026-001, SPD-AIR-2026-0001, Mobile Cases..."
                       value="{{ old('q') }}" autofocus>
                <button type="submit" class="track-btn">
                    <i class="bi bi-search me-1"></i>Track
                </button>
            </form>
            <div class="search-hint">
                Search by: Order # &nbsp;·&nbsp; China Tracking &nbsp;·&nbsp; Speedaf Tracking &nbsp;·&nbsp; TCS # &nbsp;·&nbsp; Goods Name
            </div>
        </div>
    </div>
</div>

@if(session('error'))
<div class="alert alert-danger alert-dismissible fade show" style="border-radius:12px;">
    <i class="bi bi-exclamation-circle me-2"></i>{{ session('error') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif

{{-- Recent Shipments --}}
@php
$recent = \App\Models\Order::with('customer')
    ->whereNotIn('status',['pending','delivered','cancelled'])
    ->latest()->limit(6)->get();
@endphp

@if($recent->count() > 0)
<div style="font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:1.5px;margin-bottom:14px;">
    Active Shipments
</div>
<div class="row g-3">
    @foreach($recent as $order)
    <div class="col-md-6 col-lg-4">
        <a href="{{ route('tracking.search') }}?q={{ $order->order_number }}" class="recent-card">
            <div class="d-flex align-items-center gap-3 mb-3">
                <div style="width:38px;height:38px;border-radius:10px;background:{{ $order->shipment_type==='air'?'rgba(37,99,235,.1)':'rgba(14,165,233,.1)' }};color:{{ $order->shipment_type==='air'?'#2563eb':'#0ea5e9' }};display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                    <i class="bi bi-{{ $order->shipment_type==='air'?'airplane-fill':'water' }}"></i>
                </div>
                <div style="flex:1;min-width:0;">
                    <div style="font-weight:700;font-size:.85rem;color:#0f172a;">{{ $order->order_number }}</div>
                    <div style="font-size:.75rem;color:#64748b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $order->customer->name }}</div>
                </div>
                <span class="badge bg-{{ $order->status_color }}" style="font-size:.65rem;">{{ $order->status_label }}</span>
            </div>
            @if($order->speedaf_tracking_number)
            <div style="font-size:.72rem;color:#94a3b8;">
                <i class="bi bi-upc-scan me-1"></i>
                <code style="background:#eff6ff;color:#2563eb;padding:1px 6px;border-radius:3px;font-size:.72rem;">{{ $order->speedaf_tracking_number }}</code>
            </div>
            @endif
        </a>
    </div>
    @endforeach
</div>
@endif

@endsection
