@extends('mobile.layout')
@section('title','Dashboard')
@section('topbar-title','Speedaf CRM')
@section('topbar-sub', now()->format('d M Y'))
@section('content')

{{-- KPI Summary --}}
<div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:14px;">

    <div style="background:linear-gradient(135deg,#ff8300,#ffb347);border-radius:14px;padding:14px;color:#fff;grid-column:span 2;display:flex;justify-content:space-between;align-items:center;">
        <div>
            <div style="font-size:.62rem;font-weight:700;opacity:.75;text-transform:uppercase;letter-spacing:.8px;">Total Shipments</div>
            <div style="font-size:2.4rem;font-weight:800;line-height:1;">{{ $kpi['total_orders'] }}</div>
            <div style="font-size:.72rem;opacity:.8;margin-top:2px;">{{ $kpi['active_orders'] }} active</div>
        </div>
        <div style="text-align:right;">
            <div style="font-size:.6rem;opacity:.7;text-transform:uppercase;margin-bottom:3px;">Collected</div>
            <div style="font-size:1.1rem;font-weight:800;">PKR {{ number_format($kpi['collected']/1000,0) }}K</div>
            <div style="font-size:.6rem;opacity:.7;text-transform:uppercase;margin-top:6px;margin-bottom:3px;">Outstanding</div>
            <div style="font-size:1rem;font-weight:800;color:#fef3c7;">PKR {{ number_format($kpi['outstanding']/1000,0) }}K</div>
        </div>
    </div>

    <a href="{{ route('sea.index') }}" style="background:#fff;border-radius:14px;padding:14px;box-shadow:0 2px 8px rgba(0,0,0,.06);text-decoration:none;display:block;">
        <div style="display:flex;align-items:center;gap:6px;margin-bottom:6px;">
            <i class="bi bi-airplane-fill" style="color:#ff8300;font-size:.9rem;"></i>
            <span style="font-size:.6rem;font-weight:700;color:#94a3b8;text-transform:uppercase;">By Air</span>
        </div>
        <div style="font-size:1.5rem;font-weight:800;color:#ff8300;">{{ $airStats['total'] }}</div>
        <div style="font-size:.68rem;color:#94a3b8;">{{ $airStats['active'] }} active</div>
        <div style="font-size:.72rem;font-weight:700;color:#10b981;margin-top:4px;">PKR {{ number_format($kpi['air_invoiced']/1000,0) }}K</div>
    </a>

    <a href="{{ route('sea.index') }}" style="background:#fff;border-radius:14px;padding:14px;box-shadow:0 2px 8px rgba(0,0,0,.06);text-decoration:none;display:block;">
        <div style="display:flex;align-items:center;gap:6px;margin-bottom:6px;">
            <i class="bi bi-water" style="color:#0ea5e9;font-size:.9rem;"></i>
            <span style="font-size:.6rem;font-weight:700;color:#94a3b8;text-transform:uppercase;">By Sea</span>
        </div>
        <div style="font-size:1.5rem;font-weight:800;color:#0ea5e9;">{{ $seaStats['total'] }}</div>
        <div style="font-size:.68rem;color:#94a3b8;">{{ $seaStats['active'] }} active</div>
        <div style="font-size:.72rem;font-weight:700;color:#10b981;margin-top:4px;">PKR {{ number_format($kpi['sea_invoiced']/1000,0) }}K</div>
    </a>
</div>

{{-- Quick Actions --}}
<div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:14px;">
    <a href="{{ route('mobile.new-order') }}" style="background:#ff8300;color:#fff;border-radius:12px;padding:12px;text-decoration:none;display:flex;align-items:center;gap:8px;font-weight:700;font-size:.82rem;box-shadow:0 4px 12px rgba(255,131,0,.3);">
        <i class="bi bi-plus-circle-fill" style="font-size:1.1rem;"></i>New Order
    </a>
    <a href="{{ route('mobile.track') }}" style="background:#fff;color:#ff8300;border:2px solid #ff8300;border-radius:12px;padding:12px;text-decoration:none;display:flex;align-items:center;gap:8px;font-weight:700;font-size:.82rem;">
        <i class="bi bi-geo-alt-fill" style="font-size:1.1rem;"></i>Track
    </a>
</div>

{{-- By Air Pipeline --}}
<div style="background:#fff;border-radius:14px;padding:14px;margin-bottom:12px;box-shadow:0 2px 8px rgba(0,0,0,.06);">
    <div style="display:flex;align-items:center;gap:6px;margin-bottom:10px;">
        <i class="bi bi-airplane-fill" style="color:#ff8300;font-size:.8rem;"></i>
        <span style="font-size:.62rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:1px;">By Air Pipeline</span>
    </div>
    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:6px;">
        @php
        $airPipe = [
            ['Pending',  $airStats['pending'],  '#94a3b8', 'bi-clock',         'pending'],
            ['Inbound',  $airStats['inbound'],  '#ff8300', 'bi-box-seam',      'shipment_inbound'],
            ['Transit',  $airStats['transit'],  '#6366f1', 'bi-airplane',      'flight_departed'],
            ['Customs',  $airStats['customs'],  '#f59e0b', 'bi-shield-check',  'customs'],
            ['KHI WH',   $airStats['khi'],      '#10b981', 'bi-building',      'khi_warehouse'],
            ['Payment',  $airStats['payment'],  '#f97316', 'bi-cash-coin',     'payment_received'],
            ['TCS',      $airStats['tcs'],      '#8b5cf6', 'bi-truck',         'departed_for_tcs'],
            ['Delivered',$airStats['delivered'],'#059669', 'bi-check-circle',  'delivered'],
        ];
        @endphp
        @foreach($airPipe as [$label,$count,$color,$icon,$status])
        <a href="{{ route('orders.index') }}?status={{ $status }}" style="text-decoration:none;">
            <div style="background:{{ $color }};border-radius:8px;padding:8px 4px;text-align:center;box-shadow:0 2px 6px {{ $color }}40;">
                <i class="bi {{ $icon }}" style="font-size:.75rem;color:#fff;display:block;margin-bottom:3px;"></i>
                <div style="font-size:1.1rem;font-weight:800;color:#fff;line-height:1;">{{ $count }}</div>
                <div style="font-size:.5rem;font-weight:700;color:rgba(255,255,255,.85);text-transform:uppercase;margin-top:2px;">{{ $label }}</div>
            </div>
        </a>
        @endforeach
    </div>
</div>

{{-- By Sea Pipeline --}}
<div style="background:#fff;border-radius:14px;padding:14px;margin-bottom:12px;box-shadow:0 2px 8px rgba(0,0,0,.06);">
    <div style="display:flex;align-items:center;gap:6px;margin-bottom:10px;">
        <i class="bi bi-water" style="color:#0ea5e9;font-size:.8rem;"></i>
        <span style="font-size:.62rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:1px;">By Sea Pipeline</span>
    </div>
    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:6px;">
        @php
        $seaPipe = [
            ['Pickup',    $seaStats['pending'],      '#94a3b8', 'bi-clock',         'pending'],
            ['Picked up', $seaStats['inbound'],      '#ff8300', 'bi-box-seam',      'inbound'],
            ['Departed',  $seaStats['loading'],      '#6366f1', 'bi-ship',          'loading'],
            ['Arrived',  $seaStats['arrived'],      '#10b981', 'bi-anchor',        'arrived'],
            ['PK Customs', $seaStats['customs'],      '#f59e0b', 'bi-shield-check',  'customs'],
            ['KHI WH',   $seaStats['khi_warehouse'],'#10b981', 'bi-building',     'khi_warehouse'],
            ['Last Mile',$seaStats['last_mile'],    '#8b5cf6', 'bi-truck',         'last_mile'],
            ['Delivered',$seaStats['delivered'],    '#059669', 'bi-check-circle',  'delivered'],
        ];
        @endphp
        @foreach($seaPipe as [$label,$count,$color,$icon,$status])
        <a href="{{ route('sea.index') }}?status={{ $status }}" style="text-decoration:none;">
            <div style="background:{{ $color }};border-radius:8px;padding:8px 4px;text-align:center;box-shadow:0 2px 6px {{ $color }}40;">
                <i class="bi {{ $icon }}" style="font-size:.75rem;color:#fff;display:block;margin-bottom:3px;"></i>
                <div style="font-size:1.1rem;font-weight:800;color:#fff;line-height:1;">{{ $count }}</div>
                <div style="font-size:.5rem;font-weight:700;color:rgba(255,255,255,.85);text-transform:uppercase;margin-top:2px;">{{ $label }}</div>
            </div>
        </a>
        @endforeach
    </div>
</div>

{{-- Recent Orders --}}
<div style="background:#fff;border-radius:14px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,.06);">
    <div style="padding:12px 16px;border-bottom:1px solid #f8fafc;display:flex;justify-content:space-between;align-items:center;">
        <span style="font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:1px;">Recent Orders</span>
        <a href="{{ route('mobile.orders') }}" style="font-size:.72rem;color:#ff8300;font-weight:700;text-decoration:none;">View All</a>
    </div>
    @forelse($recentOrders as $order)
    @php
    $isAir = $order->shipment_type === 'air';
    $sc=['pending'=>'#94a3b8','shipment_inbound'=>'#ff8300','clearance_in_process'=>'#0ea5e9','delivery_to_airport'=>'#8b5cf6','flight_departed'=>'#6366f1','customs'=>'#f59e0b','khi_warehouse'=>'#10b981','payment_received'=>'#f97316','departed_for_tcs'=>'#8b5cf6','delivered'=>'#10b981'];
    $seaColors=['pending'=>'#94a3b8','inbound'=>'#ff8300','loading'=>'#6366f1','arrived'=>'#10b981','customs'=>'#f59e0b','khi_warehouse'=>'#10b981','last_mile'=>'#8b5cf6','delivered'=>'#059669'];
    $col = $isAir ? ($sc[$order->status]??'#94a3b8') : ($seaColors[$order->sea_status??'pending']??'#94a3b8');
    $statusLabel = $isAir ? $order->status_label : ucwords(str_replace('_',' ',$order->sea_status??'pending'));
    @endphp
    <a href="{{ route('mobile.track') }}?q={{ $order->order_number }}" style="display:flex;align-items:center;gap:10px;padding:10px 14px;border-bottom:1px solid #f8fafc;text-decoration:none;">
        <div style="width:3px;height:36px;border-radius:4px;background:{{ $col }};flex-shrink:0;"></div>
        <div style="width:20px;height:20px;border-radius:5px;background:{{ $isAir?'rgba(255,131,0,.1)':'rgba(14,165,233,.1)' }};display:flex;align-items:center;justify-content:center;flex-shrink:0;">
            <i class="bi bi-{{ $isAir?'airplane-fill':'water' }}" style="font-size:.6rem;color:{{ $isAir?'#ff8300':'#0ea5e9' }};"></i>
        </div>
        <div style="flex:1;min-width:0;">
            <div style="font-weight:700;font-size:.8rem;color:#0f172a;">{{ $order->order_number }}</div>
            <div style="font-size:.7rem;color:#94a3b8;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $order->customer->name }}</div>
        </div>
        <div style="text-align:right;flex-shrink:0;">
            <span style="font-size:.62rem;font-weight:700;padding:2px 6px;border-radius:4px;background:{{ $col }};color:#fff;">{{ $statusLabel }}</span>
            @if($order->total_amount > 0)
            <div style="font-size:.68rem;color:#ff8300;font-weight:700;margin-top:2px;">PKR {{ number_format($order->total_amount) }}</div>
            @endif
        </div>
    </a>
    @empty
    <div style="padding:24px;text-align:center;color:#94a3b8;font-size:.82rem;">No orders yet</div>
    @endforelse
</div>

@endsection
