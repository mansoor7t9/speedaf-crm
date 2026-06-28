@extends('mobile.layout')
@section('title','Dashboard')
@section('topbar-title','Speedaf CRM')
@section('topbar-sub', now()->format('d M Y'))
@section('content')

{{-- KPI Cards --}}
<div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:14px;">

    <div style="background:linear-gradient(135deg,#ff8300,#ffb347);border-radius:14px;padding:14px;color:#fff;grid-column:span 2;">
        <div style="font-size:.62rem;font-weight:700;opacity:.8;text-transform:uppercase;letter-spacing:.8px;margin-bottom:4px;">Total Orders</div>
        <div style="font-size:2.2rem;font-weight:800;line-height:1;">{{ $kpi['total_orders'] }}</div>
        <div style="font-size:.72rem;opacity:.8;margin-top:2px;">{{ $kpi['active_orders'] }} active shipments</div>
    </div>

    <div style="background:#fff;border-radius:14px;padding:14px;box-shadow:0 2px 8px rgba(0,0,0,.06);">
        <div style="font-size:.6rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.5px;margin-bottom:6px;">Total Invoiced</div>
        <div style="font-size:1.2rem;font-weight:800;color:#ff8300;line-height:1;">PKR</div>
        <div style="font-size:1rem;font-weight:800;color:#ff8300;">{{ number_format($kpi['total_invoiced']) }}</div>
    </div>

    <div style="background:#fff;border-radius:14px;padding:14px;box-shadow:0 2px 8px rgba(0,0,0,.06);">
        <div style="font-size:.6rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.5px;margin-bottom:6px;">Outstanding</div>
        <div style="font-size:1.2rem;font-weight:800;color:#ef4444;line-height:1;">PKR</div>
        <div style="font-size:1rem;font-weight:800;color:#ef4444;">{{ number_format($kpi['outstanding']) }}</div>
    </div>

    <div style="background:#fff;border-radius:14px;padding:14px;box-shadow:0 2px 8px rgba(0,0,0,.06);grid-column:span 2;">
        <div style="font-size:.6rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.5px;margin-bottom:6px;"><i class="bi bi-check-circle-fill me-1" style="color:#10b981;"></i>Total Collected</div>
        <div style="font-size:1.3rem;font-weight:800;color:#10b981;">PKR {{ number_format($kpi['collected']) }}</div>
    </div>

</div>

{{-- Quick Actions --}}
<div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:14px;">
    <a href="{{ route('mobile.new-order') }}" style="background:#ff8300;color:#fff;border-radius:12px;padding:14px;text-decoration:none;display:flex;align-items:center;gap:8px;font-weight:700;font-size:.85rem;box-shadow:0 4px 12px rgba(255,131,0,.3);">
        <i class="bi bi-plus-circle-fill" style="font-size:1.2rem;"></i>New Order
    </a>
    <a href="{{ route('mobile.track') }}" style="background:#fff;color:#ff8300;border:2px solid #ff8300;border-radius:12px;padding:14px;text-decoration:none;display:flex;align-items:center;gap:8px;font-weight:700;font-size:.85rem;">
        <i class="bi bi-geo-alt-fill" style="font-size:1.2rem;"></i>Track
    </a>
</div>

{{-- Status Pipeline --}}
<div style="background:#fff;border-radius:14px;padding:14px;margin-bottom:14px;box-shadow:0 2px 8px rgba(0,0,0,.06);">
    <div style="font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:1px;margin-bottom:12px;">Shipment Pipeline</div>
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px;">
        @php
        $pipeline = [
            ['Pending',   $stats['pending'],  '#94a3b8', 'bi-clock',          'pending'],
            ['Inbound',   $stats['inbound'],  '#ff8300', 'bi-box-seam',       'shipment_inbound'],
            ['In Transit',$stats['transit'],  '#6366f1', 'bi-airplane',       'flight_departed'],
            ['Customs',   $stats['customs'],  '#f59e0b', 'bi-shield-check',   'customs'],
            ['KHI WH',    $stats['khi'],      '#10b981', 'bi-building',       'khi_warehouse'],
            ['Payment',   $stats['payment'],  '#f97316', 'bi-cash-coin',      'payment_received'],
            ['TCS',       $stats['tcs'],      '#8b5cf6', 'bi-truck',          'departed_for_tcs'],
            ['Delivered', $stats['delivered'],'#10b981', 'bi-check-circle',   'delivered'],
        ];
        @endphp
        @foreach($pipeline as [$label,$count,$color,$icon,$status])
        <a href="{{ route('mobile.orders') }}?status={{ $status }}" style="text-decoration:none;">
            <div style="
                background:{{ $count > 0 ? $color : '#f8fafc' }};
                border-radius:10px;padding:10px 8px;text-align:center;
                box-shadow:{{ $count > 0 ? '0 3px 10px '.$color.'40' : 'none' }};
                transition:all .2s;
            ">
                <i class="bi {{ $icon }}" style="font-size:1rem;color:{{ $count > 0 ? '#fff' : '#cbd5e1' }};display:block;margin-bottom:4px;"></i>
                <div style="font-size:1.3rem;font-weight:800;color:{{ $count > 0 ? '#fff' : '#cbd5e1' }};line-height:1;">{{ $count }}</div>
                <div style="font-size:.58rem;font-weight:700;color:{{ $count > 0 ? 'rgba(255,255,255,.85)' : '#cbd5e1' }};text-transform:uppercase;letter-spacing:.3px;margin-top:3px;">{{ $label }}</div>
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
    $sc=['pending'=>'#94a3b8','shipment_inbound'=>'#ff8300','clearance_in_process'=>'#0ea5e9','delivery_to_airport'=>'#8b5cf6','flight_departed'=>'#6366f1','customs'=>'#f59e0b','khi_warehouse'=>'#10b981','payment_received'=>'#f97316','departed_for_tcs'=>'#8b5cf6','delivered'=>'#10b981'];
    $col=$sc[$order->status]??'#94a3b8';
    @endphp
    <a href="{{ route('mobile.track') }}?q={{ $order->order_number }}" style="display:flex;align-items:center;gap:10px;padding:11px 14px;border-bottom:1px solid #f8fafc;text-decoration:none;">
        <div style="width:4px;height:38px;border-radius:4px;background:{{ $col }};flex-shrink:0;"></div>
        <div style="flex:1;min-width:0;">
            <div style="font-weight:700;font-size:.82rem;color:#0f172a;">{{ $order->order_number }}</div>
            <div style="font-size:.72rem;color:#94a3b8;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $order->customer->name }}</div>
        </div>
        <div style="text-align:right;flex-shrink:0;">
            <span style="font-size:.65rem;font-weight:700;padding:2px 7px;border-radius:4px;background:{{ $col }};color:#fff;">{{ $order->status_label }}</span>
            @if($order->total_amount > 0)
            <div style="font-size:.7rem;color:#ff8300;font-weight:700;margin-top:2px;">PKR {{ number_format($order->total_amount) }}</div>
            @endif
        </div>
    </a>
    @empty
    <div style="padding:24px;text-align:center;color:#94a3b8;font-size:.82rem;">No orders yet</div>
    @endforelse
</div>

@endsection
