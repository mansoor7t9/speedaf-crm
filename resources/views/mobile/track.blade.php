@extends('mobile.layout')
@section('title','Track')
@section('topbar-title','Track Shipment')
@section('topbar-sub','Order # ya tracking number daalo')

@section('content')

{{-- Search Bar --}}
<form action="{{ route('mobile.track') }}" method="GET" style="margin-bottom:16px;">
    <div style="display:flex;gap:8px;">
        <div style="flex:1;position:relative;">
            <i class="bi bi-search" style="position:absolute;left:14px;top:50%;transform:translateY(-50%);color:#94a3b8;font-size:.95rem;"></i>
            <input type="text" name="q" value="{{ $q }}"
                   placeholder="Order # ya tracking number..."
                   style="width:100%;padding:13px 14px 13px 40px;border:1.5px solid #e2e8f0;border-radius:12px;font-size:.88rem;font-family:inherit;outline:none;background:#fff;">
        </div>
        <button type="submit" style="background:#ff8300;color:#fff;border:none;border-radius:12px;width:48px;cursor:pointer;flex-shrink:0;">
            <i class="bi bi-arrow-right" style="font-size:1.1rem;"></i>
        </button>
    </div>
</form>

@if($q && !$order)
<div style="background:#fff1f2;border:1.5px solid #fecdd3;border-radius:12px;padding:14px 16px;display:flex;align-items:center;gap:10px;margin-bottom:14px;">
    <i class="bi bi-exclamation-circle-fill" style="color:#ef4444;font-size:1.1rem;flex-shrink:0;"></i>
    <div>
        <div style="font-weight:700;font-size:.82rem;color:#dc2626;">Shipment Nahi Mili</div>
        <div style="font-size:.75rem;color:#f87171;margin-top:1px;">"{{ $q }}" se koi record nahi mila</div>
    </div>
</div>
@endif

@if($order)
@php
$statusColors = [
    'pending'               => ['bg'=>'#f1f5f9','text'=>'#64748b','dot'=>'#cbd5e1'],
    'shipment_inbound'      => ['bg'=>'#fff7ed','text'=>'#2563eb','dot'=>'#ff9d33'],
    'clearance_in_process'  => ['bg'=>'#f0f9ff','text'=>'#0284c7','dot'=>'#0ea5e9'],
    'delivery_to_airport'   => ['bg'=>'#faf5ff','text'=>'#7c3aed','dot'=>'#8b5cf6'],
    'flight_departed'       => ['bg'=>'#eef2ff','text'=>'#4338ca','dot'=>'#6366f1'],
    'flight_arrived'        => ['bg'=>'#ecfeff','text'=>'#0e7490','dot'=>'#0891b2'],
    'customs'               => ['bg'=>'#fffbeb','text'=>'#d97706','dot'=>'#f59e0b'],
    'khi_warehouse'         => ['bg'=>'#f0fdf4','text'=>'#15803d','dot'=>'#22c55e'],
    'payment_received'      => ['bg'=>'#fffbeb','text'=>'#b45309','dot'=>'#f59e0b'],
    'departed_for_tcs'      => ['bg'=>'#faf5ff','text'=>'#6d28d9','dot'=>'#8b5cf6'],
    'delivered'             => ['bg'=>'#f0fdf4','text'=>'#166534','dot'=>'#10b981'],
];
$sc = $statusColors[$order->status] ?? ['bg'=>'#f1f5f9','text'=>'#64748b','dot'=>'#94a3b8'];
$cur = $order->status_step;
@endphp

{{-- Hero Card --}}
<div style="background:linear-gradient(135deg,#1e3a8a 0%,#e67600 100%);border-radius:18px;padding:20px;margin-bottom:14px;position:relative;overflow:hidden;">
    {{-- bg decoration --}}
    <div style="position:absolute;right:-20px;top:-20px;width:100px;height:100px;border-radius:50%;background:rgba(255,255,255,.06);"></div>
    <div style="position:absolute;right:30px;bottom:-30px;width:80px;height:80px;border-radius:50%;background:rgba(255,255,255,.04);"></div>

    <div style="position:relative;z-index:1;">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:14px;">
            <div>
                <div style="font-size:.65rem;color:rgba(255,255,255,.6);font-weight:600;text-transform:uppercase;letter-spacing:.8px;margin-bottom:3px;">Order Number</div>
                <div style="font-size:1.2rem;font-weight:800;color:#fff;">{{ $order->order_number }}</div>
            </div>
            <div style="background:rgba(255,255,255,.15);backdrop-filter:blur(8px);border-radius:20px;padding:4px 12px;">
                <span style="font-size:.7rem;font-weight:700;color:#fff;">
                    <i class="bi bi-{{ $order->shipment_type==='air'?'airplane':'water' }} me-1"></i>
                    {{ strtoupper($order->shipment_type) }}
                </span>
            </div>
        </div>

        {{-- Current Status Highlight --}}
        <div style="background:rgba(255,255,255,.12);border-radius:12px;padding:12px 14px;margin-bottom:14px;border:1px solid rgba(255,255,255,.15);">
            <div style="font-size:.62rem;color:rgba(255,255,255,.6);font-weight:600;text-transform:uppercase;letter-spacing:.8px;margin-bottom:5px;">Current Status</div>
            <div style="display:flex;align-items:center;gap:8px;">
                <div style="width:10px;height:10px;border-radius:50%;background:#4ade80;box-shadow:0 0 0 3px rgba(74,222,128,.3);flex-shrink:0;"></div>
                <div style="font-size:1rem;font-weight:800;color:#fff;">{{ $order->status_label }}</div>
            </div>
        </div>

        {{-- Customer + Amount --}}
        <div style="display:flex;justify-content:space-between;align-items:center;">
            <div>
                <div style="font-size:.62rem;color:rgba(255,255,255,.5);margin-bottom:1px;">Customer</div>
                <div style="font-size:.85rem;font-weight:700;color:#fff;">{{ $order->customer->name }}</div>
            </div>
            @if($order->total_amount > 0)
            <div style="text-align:right;">
                <div style="font-size:.62rem;color:rgba(255,255,255,.5);margin-bottom:1px;">Total</div>
                <div style="font-size:.9rem;font-weight:800;color:#fff;">PKR {{ number_format($order->total_amount) }}</div>
            </div>
            @endif
        </div>
    </div>
</div>

{{-- Progress Steps --}}
<div style="background:#fff;border-radius:16px;padding:16px;margin-bottom:14px;box-shadow:0 2px 10px rgba(0,0,0,.06);">
    <div style="font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.8px;margin-bottom:14px;">Shipment Progress</div>
    <div style="overflow-x:auto;padding-bottom:4px;">
        <div style="display:flex;min-width:560px;">
        @php
        $steps = [['pending','Pending'],['shipment_inbound','Inbound'],['clearance_in_process','Clearance'],['delivery_to_airport','Airport'],['flight_departed','Departed'],['flight_arrived','Arrived'],['customs','Customs'],['khi_warehouse','KHI WH'],['payment_received','Payment'],['departed_for_tcs','TCS'],['delivered','Delivered']];
        @endphp
        @foreach($steps as $i => [$k,$l])
        @php $done=$i+1<$cur; $active=$i+1===$cur; @endphp
        <div style="flex:1;text-align:center;position:relative;">
            @if($i>0)<div style="position:absolute;top:12px;left:0;right:50%;height:2.5px;background:{{ $done?'linear-gradient(90deg,#e67600,#ff9d33)':'#f1f5f9' }};border-radius:2px;"></div>@endif
            @if($i<9)<div style="position:absolute;top:12px;left:50%;right:0;height:2.5px;background:{{ $done?'linear-gradient(90deg,#ff9d33,#e67600)':'#f1f5f9' }};border-radius:2px;"></div>@endif

            @if($active)
            {{-- Active --}}
            <div style="width:26px;height:26px;border-radius:50%;margin:0 auto 5px;display:flex;align-items:center;justify-content:center;position:relative;z-index:1;background:#e67600;box-shadow:0 0 0 4px rgba(230,118,0,.15),0 0 0 7px rgba(230,118,0,.06);">
                <div style="width:8px;height:8px;border-radius:50%;background:#fff;"></div>
            </div>
            @elseif($done)
            {{-- Done --}}
            <div style="width:26px;height:26px;border-radius:50%;margin:0 auto 5px;display:flex;align-items:center;justify-content:center;position:relative;z-index:1;background:#e67600;">
                <i class="bi bi-check" style="color:#fff;font-size:.7rem;font-weight:900;"></i>
            </div>
            @else
            {{-- Upcoming --}}
            <div style="width:26px;height:26px;border-radius:50%;margin:0 auto 5px;display:flex;align-items:center;justify-content:center;position:relative;z-index:1;background:#f8fafc;border:2px solid #e2e8f0;">
                <div style="width:6px;height:6px;border-radius:50%;background:#e2e8f0;"></div>
            </div>
            @endif

            <div style="font-size:.52rem;font-weight:{{ $active?800:($done?600:400) }};color:{{ $active?'#e67600':($done?'#334155':'#cbd5e1') }};line-height:1.2;">{{ $l }}</div>
        </div>
        @endforeach
        </div>
    </div>
</div>

{{-- Tracking Numbers --}}
<div style="background:#fff;border-radius:16px;overflow:hidden;margin-bottom:14px;box-shadow:0 2px 10px rgba(0,0,0,.06);">
    <div style="padding:12px 16px;border-bottom:1px solid #f8fafc;display:flex;align-items:center;gap:8px;">
        <i class="bi bi-upc-scan" style="color:#e67600;"></i>
        <span style="font-size:.72rem;font-weight:700;color:#0f172a;text-transform:uppercase;letter-spacing:.5px;">Goods & Tracking</span>
    </div>
    @foreach($order->items as $item)
    @php $spd = $item->speedaf_tracking_number ?? $order->speedaf_tracking_number; @endphp
    <div style="padding:12px 16px;border-bottom:1px solid #f8fafc;">
        <div style="font-weight:700;font-size:.83rem;color:#0f172a;margin-bottom:6px;">{{ $item->product_name }}</div>
        <div style="display:flex;flex-direction:column;gap:4px;">
            @if($item->china_tracking_number)
            <div style="display:flex;align-items:center;gap:6px;">
                <span style="font-size:.62rem;font-weight:700;color:#94a3b8;background:#f8fafc;padding:1px 5px;border-radius:4px;flex-shrink:0;">CN</span>
                <code style="font-size:.75rem;color:#334155;background:#f1f5f9;padding:2px 8px;border-radius:6px;">{{ $item->china_tracking_number }}</code>
            </div>
            @endif
            @if($spd)
            <div style="display:flex;align-items:center;gap:6px;">
                <span style="font-size:.62rem;font-weight:700;color:#e67600;background:#fff7ed;padding:1px 5px;border-radius:4px;flex-shrink:0;">SPD</span>
                <code style="font-size:.75rem;color:#e67600;background:#fff7ed;padding:2px 8px;border-radius:6px;">{{ $spd }}</code>
            </div>
            @endif
            @if($item->weight_kg > 0)
            <div style="font-size:.7rem;color:#94a3b8;">{{ number_format($item->weight_kg,2) }} kg</div>
            @endif
        </div>
    </div>
    @endforeach
    @if($order->tcs_tracking_number)
    <div style="padding:10px 16px;background:#f0fdf4;border-top:1px solid #dcfce7;display:flex;align-items:center;gap:8px;">
        <span style="font-size:.62rem;font-weight:700;color:#15803d;background:#dcfce7;padding:1px 6px;border-radius:4px;">{{ $order->local_courier ?? 'Courier' }}</span>
        <code style="font-size:.78rem;color:#15803d;font-weight:700;">{{ $order->tcs_tracking_number }}</code>
    </div>
    @endif
</div>

{{-- Info Grid --}}
<div style="background:#fff;border-radius:16px;padding:14px 16px;margin-bottom:14px;box-shadow:0 2px 10px rgba(0,0,0,.06);">
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
        <div>
            <div style="font-size:.6rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.5px;margin-bottom:3px;">Customer</div>
            <div style="font-size:.82rem;font-weight:700;color:#0f172a;">{{ $order->customer->name }}</div>
            <div style="font-size:.72rem;color:#64748b;">{{ $order->customer->mobile }}</div>
        </div>
        <div>
            <div style="font-size:.6rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.5px;margin-bottom:3px;">Sales Person</div>
            <div style="font-size:.82rem;font-weight:700;color:#0f172a;">{{ $order->assignedTo?->name ?? '—' }}</div>
            <div style="font-size:.72rem;color:#64748b;">{{ ucfirst($order->assignedTo?->role ?? '') }}</div>
        </div>
        <div>
            <div style="font-size:.6rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.5px;margin-bottom:3px;">Amount</div>
            <div style="font-size:.9rem;font-weight:800;color:#e67600;">PKR {{ number_format($order->total_amount) }}</div>
        </div>
        <div>
            <div style="font-size:.6rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.5px;margin-bottom:3px;">Payment</div>
            @if($order->payment_received)
            <div style="display:inline-flex;align-items:center;gap:4px;background:#f0fdf4;border-radius:20px;padding:3px 10px;">
                <div style="width:6px;height:6px;border-radius:50%;background:#10b981;"></div>
                <span style="font-size:.72rem;font-weight:700;color:#15803d;">Received</span>
            </div>
            @else
            <div style="display:inline-flex;align-items:center;gap:4px;background:#fffbeb;border-radius:20px;padding:3px 10px;">
                <div style="width:6px;height:6px;border-radius:50%;background:#f59e0b;"></div>
                <span style="font-size:.72rem;font-weight:700;color:#b45309;">Pending</span>
            </div>
            @endif
        </div>
    </div>
</div>

{{-- Timeline --}}
@if($order->history->count() > 0)
<div style="background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 2px 10px rgba(0,0,0,.06);">
    <div style="padding:12px 16px;border-bottom:1px solid #f8fafc;display:flex;align-items:center;gap:8px;">
        <i class="bi bi-clock-history" style="color:#e67600;"></i>
        <span style="font-size:.72rem;font-weight:700;color:#0f172a;text-transform:uppercase;letter-spacing:.5px;">Timeline</span>
    </div>
    <div style="padding:14px 16px;">
    @foreach($order->history as $h)
    @php
        $isFirst  = $loop->first;
        $isLast   = $loop->last;
        $isCurrent = $loop->first; // latest history = current status
    @endphp
    <div style="display:flex;gap:12px;{{ !$isLast ? 'margin-bottom:16px;' : '' }}">
        {{-- Line + Dot --}}
        <div style="display:flex;flex-direction:column;align-items:center;flex-shrink:0;width:20px;">
            <div style="width:{{ $isCurrent?'14px':'10px' }};height:{{ $isCurrent?'14px':'10px' }};border-radius:50%;
                background:{{ $isCurrent?'#e67600':($h->new_status==='delivered'?'#10b981':'#cbd5e1') }};
                {{ $isCurrent?'box-shadow:0 0 0 3px rgba(230,118,0,.15);margin-top:2px;':'margin-top:4px;' }}
                flex-shrink:0;"></div>
            @if(!$isLast)
            <div style="width:1.5px;flex:1;background:#f1f5f9;margin:4px 0;min-height:16px;"></div>
            @endif
        </div>
        {{-- Content --}}
        <div style="flex:1;padding-bottom:{{ !$isLast?'0':'0' }};">
            @if($isCurrent)
            {{-- Current highlighted --}}
            <div style="background:#fff7ed;border:1.5px solid #fed7aa;border-radius:10px;padding:10px 12px;">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;">
                    <div>
                        <div style="font-weight:800;font-size:.83rem;color:#e67600;">{{ ucwords(str_replace('_',' ',$h->new_status??'')) }}</div>
                        @if($h->notes)<div style="font-size:.72rem;color:#ff9d33;margin-top:2px;">{{ $h->notes }}</div>@endif
                    </div>
                    <span style="background:#e67600;color:#fff;font-size:.58rem;font-weight:700;padding:2px 8px;border-radius:20px;flex-shrink:0;margin-left:6px;">Current</span>
                </div>
                <div style="font-size:.65rem;color:#ffb347;margin-top:5px;">
                    <i class="bi bi-clock me-1"></i>{{ \Carbon\Carbon::parse($h->created_at)->format('d M Y, H:i') }}
                </div>
            </div>
            @else
            {{-- Past status --}}
            <div style="padding-top:2px;">
                <div style="font-weight:600;font-size:.78rem;color:#475569;">{{ ucwords(str_replace('_',' ',$h->new_status??'')) }}</div>
                @if($h->notes)<div style="font-size:.7rem;color:#94a3b8;margin-top:1px;">{{ Str::limit($h->notes,50) }}</div>@endif
                <div style="font-size:.65rem;color:#cbd5e1;margin-top:2px;">{{ \Carbon\Carbon::parse($h->created_at)->format('d M Y, H:i') }}</div>
            </div>
            @endif
        </div>
    </div>
    @endforeach
    </div>
</div>
@endif

@endif

{{-- Empty State --}}
@if(!$q)
<div style="background:#fff;border-radius:16px;padding:40px 24px;text-align:center;box-shadow:0 2px 10px rgba(0,0,0,.06);">
    <div style="width:60px;height:60px;background:#fff7ed;border-radius:18px;display:flex;align-items:center;justify-content:center;margin:0 auto 14px;">
        <i class="bi bi-geo-alt-fill" style="font-size:1.6rem;color:#e67600;"></i>
    </div>
    <div style="font-weight:800;font-size:.95rem;color:#0f172a;margin-bottom:5px;">Shipment Track Karo</div>
    <div style="font-size:.78rem;color:#94a3b8;line-height:1.5;">Order number, Speedaf tracking ya<br>China tracking number daalo</div>
</div>
@endif

@endsection
