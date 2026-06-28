@extends('mobile.layout')
@section('title','Dashboard')
@section('topbar-title','Dashboard')
@section('topbar-sub', now()->format('d M Y'))
@section('content')

{{-- Stats Grid --}}
<div class="stat-grid">
    <div class="stat-item">
        <div class="stat-num" style="color:#1e40af;">{{ $stats['total'] }}</div>
        <div class="stat-lbl">Total</div>
    </div>
    <div class="stat-item">
        <div class="stat-num" style="color:#f59e0b;">{{ $stats['pending'] }}</div>
        <div class="stat-lbl">Pending</div>
    </div>
    <div class="stat-item">
        <div class="stat-num" style="color:#3b82f6;">{{ $stats['inbound'] }}</div>
        <div class="stat-lbl">Inbound</div>
    </div>
    <div class="stat-item">
        <div class="stat-num" style="color:#0ea5e9;">{{ $stats['transit'] }}</div>
        <div class="stat-lbl">Transit</div>
    </div>
    <div class="stat-item">
        <div class="stat-num" style="color:#f59e0b;">{{ $stats['customs'] }}</div>
        <div class="stat-lbl">Customs</div>
    </div>
    <div class="stat-item">
        <div class="stat-num" style="color:#10b981;">{{ $stats['khi'] }}</div>
        <div class="stat-lbl">KHI WH</div>
    </div>
    <div class="stat-item">
        <div class="stat-num" style="color:#f59e0b;">{{ $stats['payment'] }}</div>
        <div class="stat-lbl">Payment</div>
    </div>
    <div class="stat-item">
        <div class="stat-num" style="color:#8b5cf6;">{{ $stats['tcs'] }}</div>
        <div class="stat-lbl">TCS</div>
    </div>
    <div class="stat-item">
        <div class="stat-num" style="color:#10b981;">{{ $stats['delivered'] }}</div>
        <div class="stat-lbl">Delivered</div>
    </div>
</div>

{{-- Quick Actions --}}
<div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:14px;">
    <a href="{{ route('mobile.new-order') }}" class="btn btn-primary" style="display:flex;align-items:center;justify-content:center;gap:8px;padding:14px;">
        <i class="bi bi-plus-lg" style="font-size:1.1rem;"></i>New Order
    </a>
    <a href="{{ route('mobile.track') }}" class="btn btn-outline" style="display:flex;align-items:center;justify-content:center;gap:8px;padding:14px;">
        <i class="bi bi-geo-alt" style="font-size:1.1rem;"></i>Track
    </a>
</div>

{{-- Recent Orders --}}
<div class="card">
    <div class="card-title">Recent Orders</div>
    @forelse($recentOrders as $order)
    @php
        $colors = ['pending'=>'#94a3b8','shipment_inbound'=>'#3b82f6','customs'=>'#f59e0b','khi_warehouse'=>'#10b981','payment_received'=>'#f59e0b','departed_for_tcs'=>'#8b5cf6','delivered'=>'#10b981'];
        $color  = $colors[$order->status] ?? '#64748b';
    @endphp
    <a href="{{ route('tracking.search') }}?q={{ $order->order_number }}" class="order-item">
        <div class="order-icon" style="background:{{ $color }}18;color:{{ $color }};">
            <i class="bi bi-{{ $order->shipment_type==='air'?'airplane':'water' }}"></i>
        </div>
        <div style="flex:1;min-width:0;">
            <div class="order-num">{{ $order->order_number }}</div>
            <div class="order-cust">{{ $order->customer->name }}</div>
        </div>
        <div style="text-align:right;flex-shrink:0;">
            <span class="badge" style="background:{{ $color }}18;color:{{ $color }};">{{ $order->status_label }}</span>
            <div style="font-size:.7rem;color:#94a3b8;margin-top:3px;">PKR {{ number_format($order->total_amount) }}</div>
        </div>
    </a>
    @empty
    <div style="padding:24px;text-align:center;color:#94a3b8;font-size:.83rem;">No orders yet</div>
    @endforelse
    <a href="{{ route('orders.index') }}" style="display:block;padding:12px;text-align:center;font-size:.78rem;color:#1e40af;font-weight:600;text-decoration:none;border-top:1px solid #f1f5f9;">
        View All Orders <i class="bi bi-arrow-right ms-1"></i>
    </a>
</div>

@endsection
