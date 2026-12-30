@extends('mobile.layout')
@section('title','Orders')
@section('topbar-title','Orders')
@section('topbar-sub', $orders->total() . ' total shipments')

@section('topbar-extra')
<div style="padding:10px 20px 0;display:flex;gap-8px;overflow-x:auto;padding-bottom:12px;gap:8px;">
    @foreach([
        [null,'All',$stats['total']??0],
        ['pending','Pending',$stats['pending']??0],
        ['shipment_inbound','Inbound',$stats['shipment_inbound']??0],
        ['khi_warehouse','KHI WH',$stats['khi_warehouse']??0],
        ['delivered','Done',$stats['delivered']??0],
    ] as [$val,$lbl,$cnt])
    <a href="{{ route('mobile.orders') }}?status={{ $val }}"
       style="flex-shrink:0;padding:5px 12px;border-radius:20px;font-size:.72rem;font-weight:700;text-decoration:none;white-space:nowrap;
       background:{{ request('status')===$val ? 'rgba(255,255,255,.9)' : 'rgba(255,255,255,.2)' }};
       color:{{ request('status')===$val ? '#ff8300' : 'rgba(255,255,255,.85)' }};">
        {{ $lbl }} ({{ $cnt }})
    </a>
    @endforeach
</div>
@endsection

@section('content')

{{-- Search --}}
<form method="GET" action="{{ route('mobile.orders') }}" style="margin-bottom:14px;">
    <input type="hidden" name="status" value="{{ request('status') }}">
    <div class="search-wrap">
        <i class="bi bi-search"></i>
        <input type="text" name="search" class="form-control search-input"
               placeholder="Order #, customer, tracking..."
               value="{{ request('search') }}">
    </div>
</form>

{{-- Orders List --}}
@forelse($orders as $order)
@php
$colors = [
    'pending'               => '#94a3b8',
    'shipment_inbound'      => '#ff9d33',
    'clearance_in_process'  => '#0ea5e9',
    'delivery_to_airport'   => '#8b5cf6',
    'flight_departed'       => '#6366f1',
    'flight_arrived'        => '#0891b2',
    'customs'               => '#f59e0b',
    'khi_warehouse'         => '#10b981',
    'payment_received'      => '#f59e0b',
    'departed_for_tcs'      => '#8b5cf6',
    'delivered'             => '#10b981',
];
$color = $colors[$order->status] ?? '#64748b';
$firstItem = $order->items->first();
@endphp

<div style="background:#fff;border-radius:14px;margin-bottom:10px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,.05);border-left:4px solid {{ $color }};">

    {{-- Header --}}
    <div style="padding:12px 14px 8px;display:flex;align-items:flex-start;justify-content:space-between;gap:8px;">
        <div style="flex:1;min-width:0;">
            <div style="font-weight:800;font-size:.88rem;color:#0f172a;">{{ $order->order_number }}</div>
            <div style="font-size:.75rem;color:#64748b;margin-top:1px;">{{ $order->customer->name }}</div>
        </div>
        <div style="text-align:right;flex-shrink:0;">
            <span style="background:{{ $color }}18;color:{{ $color }};padding:3px 8px;border-radius:20px;font-size:.65rem;font-weight:700;display:inline-block;">
                {{ $order->shipment_type==='sea' ? \App\Http\Controllers\TrackingApiController::seaStatusLabel(\App\Http\Controllers\TrackingApiController::resolveSeaStaffKey($order)) : $order->status_label }}
            </span>
            <div style="font-size:.68rem;color:#94a3b8;margin-top:3px;">{{ $order->created_at->format('d M') }}</div>
        </div>
    </div>

    <div style="padding:0 14px 10px;font-size:12px">Transit days · {{ $order->card_days ?? '—' }} &nbsp; <a download href="{{ route('orders.invoice-pdf',['order'=>$order,'document'=>'arrival']) }}" title="Warehouse arrival slip (PDF)"><i class="bi bi-box-arrow-in-down"></i> Inbound slip</a></div>
        {{-- Details --}}
    <div style="padding:0 14px 10px;display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
        <span style="background:{{ $order->shipment_type==='air'?'rgba(255,131,0,.08)':'rgba(14,165,233,.08)' }};
                     color:{{ $order->shipment_type==='air'?'#2563eb':'#0ea5e9' }};
                     padding:2px 8px;border-radius:6px;font-size:.68rem;font-weight:700;">
            <i class="bi bi-{{ $order->shipment_type==='air'?'airplane':'water' }} me-1"></i>
            {{ strtoupper($order->shipment_type) }}
        </span>
        @if($firstItem)
        <span style="font-size:.72rem;color:#475569;font-weight:500;">{{ $firstItem->product_name }}</span>
        @if($order->items->count() > 1)
        <span style="font-size:.68rem;color:#94a3b8;">+{{ $order->items->count()-1 }} more</span>
        @endif
        @endif
        @if($order->total_weight_kg > 0)
        <span style="font-size:.7rem;color:#64748b;font-weight:600;">{{ number_format($order->total_weight_kg,1) }} kg</span>
        @endif
    </div>

    {{-- Tracking --}}
    @if($order->speedaf_tracking_number || $firstItem?->china_tracking_number)
    <div style="padding:6px 14px;background:#f8fafc;border-top:1px solid #f1f5f9;display:flex;gap:10px;flex-wrap:wrap;">
        @if($firstItem?->china_tracking_number)
        <div style="font-size:.68rem;">
            <span style="color:#94a3b8;">CN:</span>
            <code style="background:#f1f5f9;color:#334155;padding:1px 5px;border-radius:3px;font-size:.68rem;">{{ $firstItem->china_tracking_number }}</code>
        </div>
        @endif
        @if($order->speedaf_tracking_number)
        <div style="font-size:.68rem;">
            <span style="color:#94a3b8;">SPD:</span>
            <code style="background:#fff7ed;color:#2563eb;padding:1px 5px;border-radius:3px;font-size:.68rem;">{{ $order->speedaf_tracking_number }}</code>
        </div>
        @endif
    </div>
    @endif

    {{-- Footer --}}
    <div style="padding:8px 14px;border-top:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;">
        <div style="font-weight:800;color:#ff8300;font-size:.88rem;">
            @if($order->total_amount > 0) PKR {{ number_format($order->total_amount) }} @else <span style="color:#cbd5e1;font-weight:400;font-size:.78rem;">No amount</span> @endif
        </div>
        <div style="display:flex;gap:6px;">
            <a href="{{ route('mobile.track') }}?q={{ $order->order_number }}"
               style="background:#fff7ed;color:#ff8300;border:none;border-radius:8px;padding:6px 12px;font-size:.72rem;font-weight:700;text-decoration:none;">
                <i class="bi bi-geo-alt me-1"></i>Track
            </a>
            <a href="{{ route('orders.show', $order) }}"
               style="background:#f1f5f9;color:#475569;border:none;border-radius:8px;padding:6px 12px;font-size:.72rem;font-weight:700;text-decoration:none;">
                <i class="bi bi-eye me-1"></i>View
            </a>
        </div>
    </div>

</div>
@empty
<div style="background:#fff;border-radius:14px;padding:40px 20px;text-align:center;box-shadow:0 2px 8px rgba(0,0,0,.05);">
    <i class="bi bi-box-seam" style="font-size:2.5rem;color:#e2e8f0;display:block;margin-bottom:12px;"></i>
    <div style="font-weight:700;color:#0f172a;margin-bottom:4px;">No orders found</div>
    <div style="font-size:.82rem;color:#94a3b8;margin-bottom:16px;">Create your first order</div>
    <a href="{{ route('mobile.new-order') }}" class="btn btn-primary" style="width:auto;display:inline-block;padding:10px 24px;">
        <i class="bi bi-plus me-1"></i>New Order
    </a>
</div>
@endforelse

{{-- Pagination --}}
@if($orders->hasPages())
<div style="display:flex;justify-content:space-between;align-items:center;padding:4px 0;">
    @if($orders->onFirstPage())
    <span style="color:#cbd5e1;font-size:.78rem;">Previous</span>
    @else
    <a href="{{ $orders->previousPageUrl() }}" style="color:#ff8300;font-size:.78rem;font-weight:600;text-decoration:none;">← Previous</a>
    @endif
    <span style="font-size:.75rem;color:#94a3b8;">Page {{ $orders->currentPage() }} of {{ $orders->lastPage() }}</span>
    @if($orders->hasMorePages())
    <a href="{{ $orders->nextPageUrl() }}" style="color:#ff8300;font-size:.78rem;font-weight:600;text-decoration:none;">Next →</a>
    @else
    <span style="color:#cbd5e1;font-size:.78rem;">Next</span>
    @endif
</div>
@endif

@endsection
