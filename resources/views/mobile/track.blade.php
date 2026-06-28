@extends('mobile.layout')
@section('title','Track')
@section('topbar-title','Track Shipment')
@section('topbar-sub','Search by order or tracking number')
@section('content')

{{-- Search --}}
<div class="card" style="padding:16px;">
    <form action="{{ route('mobile.track') }}" method="GET">
        <div class="search-wrap" style="margin-bottom:12px;">
            <i class="bi bi-search"></i>
            <input type="text" name="q" class="form-control search-input"
                   value="{{ $q }}" placeholder="Order #, SPD tracking, CN tracking..."
                   autofocus>
        </div>
        <button type="submit" class="btn btn-primary">Search</button>
    </form>
</div>

@if($q && !$order)
<div class="alert alert-danger">
    <i class="bi bi-exclamation-circle me-2"></i>No shipment found for: <strong>{{ $q }}</strong>
</div>
@endif

@if($order)
{{-- Order Header --}}
<div class="card" style="background:linear-gradient(135deg,#1e40af,#3b82f6);color:#fff;padding:20px;">
    <div style="font-size:.7rem;opacity:.8;margin-bottom:4px;">Shipment Found</div>
    <div style="font-size:1.2rem;font-weight:800;">{{ $order->order_number }}</div>
    <div style="font-size:.82rem;opacity:.85;margin-top:2px;">{{ $order->customer->name }}</div>
    <div style="margin-top:10px;">
        <span style="background:rgba(255,255,255,.2);padding:4px 12px;border-radius:20px;font-size:.78rem;font-weight:700;">
            {{ $order->status_label }}
        </span>
    </div>
</div>

{{-- Pipeline --}}
<div class="card" style="padding:16px;">
    <div style="font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:1px;margin-bottom:12px;">Shipment Progress</div>
    @php
    $steps = [
        ['pending','Pending'],['shipment_inbound','Inbound'],
        ['clearance_in_process','Clearance'],['delivery_to_airport','To Airport'],
        ['flight_departed','Departed'],['customs','Customs'],
        ['khi_warehouse','KHI WH'],['payment_received','Payment'],
        ['departed_for_tcs','TCS'],['delivered','Delivered'],
    ];
    $currentStep = $order->status_step;
    @endphp
    <div style="display:flex;overflow-x:auto;padding-bottom:4px;">
    @foreach($steps as $i => [$key,$label])
    @php $done=$i+1<$currentStep; $active=$i+1===$currentStep; @endphp
    <div style="flex:1;min-width:58px;text-align:center;position:relative;">
        @if($i>0)<div style="position:absolute;top:11px;left:0;right:50%;height:2px;background:{{ $done?'#1e40af':'#e2e8f0' }};"></div>@endif
        @if($i<count($steps)-1)<div style="position:absolute;top:11px;left:50%;right:0;height:2px;background:{{ $done?'#1e40af':'#e2e8f0' }};"></div>@endif
        <div style="width:22px;height:22px;border-radius:50%;margin:0 auto 4px;display:flex;align-items:center;justify-content:center;position:relative;z-index:1;
            border:2px solid {{ $done?'#1e40af':($active?'#1e40af':'#e2e8f0') }};
            background:{{ $done?'#1e40af':($active?'#eff6ff':'#fff') }};">
            @if($done)<i class="bi bi-check" style="color:#fff;font-size:.6rem;"></i>
            @elseif($active)<div style="width:7px;height:7px;border-radius:50%;background:#1e40af;"></div>
            @else<div style="width:6px;height:6px;border-radius:50%;background:#e2e8f0;"></div>@endif
        </div>
        <div style="font-size:.55rem;font-weight:{{ $active?700:500 }};color:{{ $active?'#1e40af':($done?'#334155':'#94a3b8') }};">{{ $label }}</div>
    </div>
    @endforeach
    </div>
</div>

{{-- Tracking Numbers --}}
<div class="card">
    <div class="card-title">Tracking Numbers</div>
    @foreach($order->items as $item)
    <div style="padding:12px 16px;border-bottom:1px solid #f8fafc;">
        <div style="font-weight:600;font-size:.83rem;margin-bottom:4px;">{{ $item->product_name }}</div>
        @if($item->china_tracking_number)
        <div style="font-size:.72rem;color:#64748b;">CN: <code style="background:#f1f5f9;padding:1px 6px;border-radius:4px;">{{ $item->china_tracking_number }}</code></div>
        @endif
        @php $spd = $item->speedaf_tracking_number ?? $order->speedaf_tracking_number; @endphp
        @if($spd)
        <div style="font-size:.72rem;color:#1e40af;margin-top:2px;">SPD: <code style="background:#eff6ff;padding:1px 6px;border-radius:4px;">{{ $spd }}</code></div>
        @endif
        @if($item->weight_kg > 0)
        <div style="font-size:.7rem;color:#94a3b8;margin-top:2px;">{{ number_format($item->weight_kg,2) }} kg</div>
        @endif
    </div>
    @endforeach
    @if($order->tcs_tracking_number)
    <div style="padding:12px 16px;background:rgba(16,185,129,.05);">
        <div style="font-size:.72rem;font-weight:700;color:#10b981;">{{ $order->local_courier ?? 'Courier' }} Tracking</div>
        <code style="font-size:.82rem;color:#10b981;">{{ $order->tcs_tracking_number }}</code>
    </div>
    @endif
</div>

{{-- Timeline --}}
@if($order->history->count() > 0)
<div class="card">
    <div class="card-title">Timeline</div>
    <div style="padding:12px 16px;">
    @foreach($order->history as $h)
    <div class="track-step">
        <div>
            <div class="track-dot" style="background:{{ $h->new_status==='delivered'?'#10b981':($h->new_status==='cancelled'?'#ef4444':'#1e40af') }};"></div>
            @if(!$loop->last)<div class="track-line"></div>@endif
        </div>
        <div style="flex:1;padding-bottom:8px;">
            <div style="font-weight:600;font-size:.82rem;">{{ ucwords(str_replace('_',' ',$h->new_status ?? '')) }}</div>
            @if($h->notes)<div style="font-size:.72rem;color:#64748b;margin-top:2px;">{{ $h->notes }}</div>@endif
            <div style="font-size:.68rem;color:#94a3b8;margin-top:2px;">{{ \Carbon\Carbon::parse($h->created_at)->format('d M Y, H:i') }}</div>
        </div>
    </div>
    @endforeach
    </div>
</div>
@endif

{{-- Payment --}}
<div class="card" style="padding:16px;">
    <div style="display:flex;justify-content:space-between;align-items:center;">
        <div>
            <div style="font-size:.7rem;color:#94a3b8;font-weight:700;text-transform:uppercase;letter-spacing:.5px;">Total Amount</div>
            <div style="font-size:1.4rem;font-weight:800;color:#1e40af;">PKR {{ number_format($order->total_amount) }}</div>
        </div>
        <div style="text-align:right;">
            @if($order->payment_received)
            <span style="background:rgba(16,185,129,.1);color:#10b981;padding:6px 14px;border-radius:20px;font-weight:700;font-size:.78rem;">
                <i class="bi bi-check-circle-fill me-1"></i>Paid
            </span>
            @else
            <span style="background:rgba(245,158,11,.1);color:#d97706;padding:6px 14px;border-radius:20px;font-weight:700;font-size:.78rem;">
                <i class="bi bi-clock me-1"></i>Pending
            </span>
            @endif
        </div>
    </div>
</div>
@endif

@endsection
