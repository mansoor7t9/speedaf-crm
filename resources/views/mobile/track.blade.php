@extends('mobile.layout')
@section('title','Track')
@section('topbar-title','Track Shipment')
@section('topbar-sub','Order # ya tracking number daalo')

@section('content')

{{-- Search --}}
<form action="{{ route('mobile.track') }}" method="GET" style="margin-bottom:14px;">
    <div style="display:flex;gap:8px;">
        <div class="search-wrap" style="flex:1;">
            <i class="bi bi-search"></i>
            <input type="text" name="q" class="form-control search-input"
                   value="{{ $q }}" placeholder="SPD-ORD-2026-001..."
                   autofocus style="border-radius:12px;">
        </div>
        <button type="submit" style="background:#1e40af;color:#fff;border:none;border-radius:12px;padding:0 16px;font-weight:700;font-size:.85rem;cursor:pointer;">
            <i class="bi bi-search"></i>
        </button>
    </div>
</form>

@if($q && !$order)
<div style="background:rgba(239,68,68,.08);border:1px solid rgba(239,68,68,.2);border-radius:12px;padding:12px 14px;color:#dc2626;font-size:.82rem;margin-bottom:14px;">
    <i class="bi bi-exclamation-circle me-1"></i>Koi shipment nahi mili: <strong>{{ $q }}</strong>
</div>
@endif

@if($order)

{{-- Status Header --}}
@php
$colors = ['pending'=>'#94a3b8','shipment_inbound'=>'#3b82f6','clearance_in_process'=>'#0ea5e9','delivery_to_airport'=>'#8b5cf6','flight_departed'=>'#6366f1','customs'=>'#f59e0b','khi_warehouse'=>'#10b981','payment_received'=>'#f59e0b','departed_for_tcs'=>'#8b5cf6','delivered'=>'#10b981'];
$color = $colors[$order->status] ?? '#64748b';
@endphp

<div style="background:linear-gradient(135deg,#1e40af,{{ $color }});border-radius:14px;padding:16px;color:#fff;margin-bottom:12px;">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;">
        <div>
            <div style="font-size:.68rem;opacity:.75;margin-bottom:2px;">Shipment Found</div>
            <div style="font-size:1.1rem;font-weight:800;">{{ $order->order_number }}</div>
            <div style="font-size:.78rem;opacity:.85;">{{ $order->customer->name }}</div>
        </div>
        <div style="text-align:right;">
            <span style="background:rgba(255,255,255,.2);padding:4px 10px;border-radius:20px;font-size:.72rem;font-weight:700;">
                {{ $order->status_label }}
            </span>
            @if($order->payment_received)
            <div style="font-size:.65rem;opacity:.85;margin-top:4px;"><i class="bi bi-check-circle-fill me-1"></i>Paid</div>
            @endif
        </div>
    </div>
</div>

{{-- Pipeline --}}
<div style="background:#fff;border-radius:14px;padding:14px;margin-bottom:12px;box-shadow:0 2px 8px rgba(0,0,0,.05);overflow-x:auto;">
    @php
    $steps = [['pending','Pending'],['shipment_inbound','Inbound'],['clearance_in_process','Clearance'],['delivery_to_airport','Airport'],['flight_departed','Departed'],['customs','Customs'],['khi_warehouse','KHI'],['payment_received','Payment'],['departed_for_tcs','TCS'],['delivered','Delivered']];
    $cur = $order->status_step;
    @endphp
    <div style="display:flex;min-width:500px;">
    @foreach($steps as $i => [$k,$l])
    @php $d=$i+1<$cur; $a=$i+1===$cur; @endphp
    <div style="flex:1;text-align:center;position:relative;">
        @if($i>0)<div style="position:absolute;top:10px;left:0;right:50%;height:2px;background:{{ $d?'#1e40af':'#f1f5f9' }};"></div>@endif
        @if($i<9)<div style="position:absolute;top:10px;left:50%;right:0;height:2px;background:{{ $d?'#1e40af':'#f1f5f9' }};"></div>@endif
        <div style="width:20px;height:20px;border-radius:50%;margin:0 auto 4px;display:flex;align-items:center;justify-content:center;position:relative;z-index:1;
            border:2px solid {{ $d?'#1e40af':($a?'#1e40af':'#e2e8f0') }};
            background:{{ $d?'#1e40af':($a?'#eff6ff':'#fff') }};">
            @if($d)<i class="bi bi-check" style="color:#fff;font-size:.55rem;"></i>
            @elseif($a)<div style="width:6px;height:6px;border-radius:50%;background:#1e40af;"></div>
            @else<div style="width:5px;height:5px;border-radius:50%;background:#e2e8f0;"></div>@endif
        </div>
        <div style="font-size:.52rem;font-weight:{{ $a?700:500 }};color:{{ $a?'#1e40af':($d?'#475569':'#94a3b8') }};">{{ $l }}</div>
    </div>
    @endforeach
    </div>
</div>

{{-- Items & Tracking --}}
<div style="background:#fff;border-radius:14px;margin-bottom:12px;box-shadow:0 2px 8px rgba(0,0,0,.05);overflow:hidden;">
    <div style="padding:10px 14px;font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.8px;border-bottom:1px solid #f8fafc;">
        Goods & Tracking
    </div>
    @foreach($order->items as $item)
    @php $spd = $item->speedaf_tracking_number ?? $order->speedaf_tracking_number; @endphp
    <div style="padding:10px 14px;border-bottom:1px solid #f8fafc;">
        <div style="font-weight:700;font-size:.82rem;color:#0f172a;margin-bottom:4px;">{{ $item->product_name }}</div>
        <div style="display:flex;flex-wrap:wrap;gap:6px;">
            @if($item->china_tracking_number)
            <span style="font-size:.68rem;"><span style="color:#94a3b8;">CN:</span> <code style="background:#f1f5f9;color:#334155;padding:1px 6px;border-radius:4px;">{{ $item->china_tracking_number }}</code></span>
            @endif
            @if($spd)
            <span style="font-size:.68rem;"><span style="color:#94a3b8;">SPD:</span> <code style="background:#eff6ff;color:#1e40af;padding:1px 6px;border-radius:4px;">{{ $spd }}</code></span>
            @endif
            @if($item->weight_kg > 0)
            <span style="font-size:.68rem;color:#64748b;font-weight:600;">{{ number_format($item->weight_kg,2) }} kg</span>
            @endif
        </div>
    </div>
    @endforeach
    @if($order->tcs_tracking_number)
    <div style="padding:10px 14px;background:rgba(16,185,129,.04);">
        <span style="font-size:.68rem;color:#94a3b8;">{{ $order->local_courier ?? 'Courier' }}:</span>
        <code style="font-size:.75rem;color:#10b981;background:rgba(16,185,129,.08);padding:1px 6px;border-radius:4px;">{{ $order->tcs_tracking_number }}</code>
    </div>
    @endif
</div>

{{-- Info Row --}}
<div style="background:#fff;border-radius:14px;margin-bottom:12px;box-shadow:0 2px 8px rgba(0,0,0,.05);padding:12px 14px;">
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
        <div>
            <div style="font-size:.62rem;color:#94a3b8;font-weight:700;text-transform:uppercase;margin-bottom:2px;">Customer</div>
            <div style="font-size:.82rem;font-weight:600;">{{ $order->customer->name }}</div>
            <div style="font-size:.72rem;color:#64748b;">{{ $order->customer->mobile }}</div>
        </div>
        <div>
            <div style="font-size:.62rem;color:#94a3b8;font-weight:700;text-transform:uppercase;margin-bottom:2px;">Sales Person</div>
            <div style="font-size:.82rem;font-weight:600;">{{ $order->assignedTo?->name ?? '—' }}</div>
            <div style="font-size:.72rem;color:#64748b;">{{ ucfirst($order->assignedTo?->role ?? '') }}</div>
        </div>
        <div>
            <div style="font-size:.62rem;color:#94a3b8;font-weight:700;text-transform:uppercase;margin-bottom:2px;">Amount</div>
            <div style="font-size:.88rem;font-weight:800;color:#1e40af;">PKR {{ number_format($order->total_amount) }}</div>
        </div>
        <div>
            <div style="font-size:.62rem;color:#94a3b8;font-weight:700;text-transform:uppercase;margin-bottom:2px;">Payment</div>
            @if($order->payment_received)
            <div style="font-size:.78rem;font-weight:700;color:#10b981;"><i class="bi bi-check-circle-fill me-1"></i>Received</div>
            @else
            <div style="font-size:.78rem;font-weight:700;color:#f59e0b;"><i class="bi bi-clock me-1"></i>Pending</div>
            @endif
        </div>
    </div>
</div>

{{-- Timeline --}}
@if($order->history->count() > 0)
<div style="background:#fff;border-radius:14px;box-shadow:0 2px 8px rgba(0,0,0,.05);overflow:hidden;">
    <div style="padding:10px 14px;font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.8px;border-bottom:1px solid #f8fafc;">
        Timeline
    </div>
    <div style="padding:12px 14px;">
    @foreach($order->history as $h)
    <div style="display:flex;gap:10px;margin-bottom:{{ $loop->last?'0':'14px' }};">
        <div style="display:flex;flex-direction:column;align-items:center;flex-shrink:0;">
            <div style="width:10px;height:10px;border-radius:50%;background:{{ $h->new_status==='delivered'?'#10b981':'#1e40af' }};margin-top:3px;"></div>
            @if(!$loop->last)<div style="width:1px;flex:1;background:#f1f5f9;margin:3px 0;min-height:14px;"></div>@endif
        </div>
        <div style="flex:1;">
            <div style="font-weight:700;font-size:.78rem;color:#0f172a;">{{ ucwords(str_replace('_',' ',$h->new_status??'')) }}</div>
            @if($h->notes)<div style="font-size:.7rem;color:#64748b;margin-top:1px;">{{ Str::limit($h->notes,60) }}</div>@endif
            <div style="font-size:.65rem;color:#94a3b8;margin-top:1px;">{{ \Carbon\Carbon::parse($h->created_at)->format('d M Y, H:i') }}</div>
        </div>
    </div>
    @endforeach
    </div>
</div>
@endif

@endif

{{-- Empty state --}}
@if(!$q)
<div style="background:#fff;border-radius:14px;padding:32px 20px;text-align:center;box-shadow:0 2px 8px rgba(0,0,0,.05);">
    <i class="bi bi-geo-alt" style="font-size:2.5rem;color:#e2e8f0;display:block;margin-bottom:10px;"></i>
    <div style="font-weight:700;color:#0f172a;margin-bottom:4px;">Shipment Track Karo</div>
    <div style="font-size:.78rem;color:#94a3b8;">Order number ya tracking number upar daalo</div>
</div>
@endif

@endsection
