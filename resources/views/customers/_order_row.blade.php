@php
$statusColors=['pending'=>'#94a3b8','shipment_inbound'=>'#ff8300','clearance_in_process'=>'#0ea5e9','delivery_to_airport'=>'#8b5cf6','flight_departed'=>'#6366f1','flight_arrived'=>'#0891b2','customs'=>'#f59e0b','khi_warehouse'=>'#10b981','payment_received'=>'#f97316','departed_for_tcs'=>'#8b5cf6','delivered'=>'#10b981','cancelled'=>'#ef4444'];
$sc = $statusColors[$order->status] ?? '#94a3b8';
$items = $order->items;
@endphp
<a href="{{ route('orders.show', $order) }}"
   style="display:flex;align-items:center;gap:12px;padding:12px 16px;border-bottom:1px solid #f8fafc;text-decoration:none;border-left:3px solid {{ $sc }};transition:background .1s;"
   onmouseover="this.style.background='#fafafa'" onmouseout="this.style.background=''">
    <div style="flex-shrink:0;width:36px;height:36px;border-radius:9px;background:{{ $sc }}15;display:flex;align-items:center;justify-content:center;">
        <i class="bi bi-{{ $order->shipment_type==='air'?'airplane':'water' }}" style="color:{{ $sc }};font-size:.85rem;"></i>
    </div>
    <div style="flex:1;min-width:0;">
        <div style="display:flex;align-items:center;gap:6px;margin-bottom:2px;">
            <span style="font-weight:700;font-size:.82rem;color:#0f172a;">{{ $order->order_number }}</span>
            <span style="font-size:.65rem;font-weight:700;padding:1px 7px;border-radius:4px;background:{{ $sc }};color:#fff;">{{ $order->status_label }}</span>
            @if($order->payment_received)<span style="font-size:.65rem;font-weight:700;padding:1px 7px;border-radius:4px;background:rgba(16,185,129,.1);color:#10b981;">Paid</span>@endif
        </div>
        <div style="font-size:.73rem;color:#94a3b8;">
            {{ $items->pluck('product_name')->take(2)->implode(', ') }}
            @if($items->count()>2) <span>+{{ $items->count()-2 }}</span>@endif
        </div>
    </div>
    <div style="text-align:right;flex-shrink:0;">
        @if($order->total_amount>0)<div style="font-weight:700;font-size:.82rem;color:#ff8300;">PKR {{ number_format($order->total_amount) }}</div>@endif
        <div style="font-size:.68rem;color:#cbd5e1;">{{ $order->created_at->format('d M Y') }}</div>
    </div>
</a>
