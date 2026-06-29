@extends('layouts.app')
@section('title','By Sea Orders')
@section('content')

<style>
.next-btn { font-size:.72rem;padding:5px 14px;border-radius:20px;font-weight:600;cursor:pointer;border:none;white-space:nowrap; }
.del-btn  { width:26px;height:26px;border-radius:6px;border:1px solid rgba(239,68,68,.3);background:rgba(239,68,68,.06);color:#ef4444;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:.75rem; }
</style>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="bi bi-water me-2" style="color:#0ea5e9;"></i>By Sea Orders</h1>
        <p class="page-subtitle">Sea cargo shipment management</p>
    </div>
    <a href="{{ route('sea.create') }}" class="btn btn-crm btn-sm">
        <i class="bi bi-plus me-1"></i>New Sea Order
    </a>
</div>

{{-- Pipeline Stats --}}
<div class="d-flex gap-2 mb-4 overflow-auto pb-1">
    @php
    $allCount = array_sum($stats);
    $isAll = !request('status');
    @endphp
    <a href="{{ route('sea.index') }}"
       style="display:inline-flex;flex-direction:column;align-items:center;padding:8px 12px;border-radius:10px;text-decoration:none;min-width:70px;flex:1;
       background:{{ $isAll ? '#0f172a' : '#f8fafc' }};border:1.5px solid {{ $isAll ? '#0f172a' : 'transparent' }};">
        <span style="font-size:1.3rem;font-weight:800;color:{{ $isAll ? '#fff' : '#0f172a' }};line-height:1;">{{ $allCount }}</span>
        <span style="font-size:.6rem;font-weight:700;color:{{ $isAll ? 'rgba(255,255,255,.7)' : '#94a3b8' }};text-transform:uppercase;margin-top:2px;">All</span>
    </a>
    @php
    $seaColors = ['pending'=>'#94a3b8','booking_confirmed'=>'#0ea5e9','loading_port'=>'#6366f1','vessel_departed'=>'#8b5cf6','in_transit'=>'#3b82f6','arrived_port'=>'#10b981','customs_clearance'=>'#f59e0b','khi_warehouse'=>'#10b981','payment_received'=>'#f97316','delivered'=>'#059669'];
    $seaLabels = ['pending'=>'Pending','booking_confirmed'=>'Booked','loading_port'=>'Loading','vessel_departed'=>'Departed','in_transit'=>'Transit','arrived_port'=>'Arrived','customs_clearance'=>'Customs','khi_warehouse'=>'KHI WH','payment_received'=>'Payment','delivered'=>'Delivered'];
    @endphp
    @foreach($stats as $status => $count)
    @php $color = $seaColors[$status] ?? '#94a3b8'; $isActive = request('status')===$status; @endphp
    <a href="{{ route('sea.index') }}?status={{ $status }}"
       style="display:inline-flex;flex-direction:column;align-items:center;padding:8px 6px;border-radius:10px;text-decoration:none;min-width:66px;flex:1;
       background:{{ $isActive ? $color : ($count>0 ? $color.'15' : '#f8fafc') }};
       border:1.5px solid {{ $isActive ? $color : 'transparent' }};
       box-shadow:{{ $isActive ? '0 3px 10px '.$color.'40' : 'none' }};">
        <span style="font-size:1.2rem;font-weight:800;color:{{ $isActive ? '#fff' : ($count>0 ? $color : '#cbd5e1') }};line-height:1;">{{ $count }}</span>
        <span style="font-size:.55rem;font-weight:700;color:{{ $isActive ? 'rgba(255,255,255,.85)' : '#94a3b8' }};text-transform:uppercase;margin-top:2px;">{{ $seaLabels[$status]??$status }}</span>
    </a>
    @endforeach
</div>

{{-- Filters --}}
<div class="card mb-3 p-3">
    <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
        <div class="input-group" style="width:220px;">
            <span class="input-group-text border-end-0 bg-white" style="height:34px;"><i class="bi bi-search" style="font-size:.75rem;color:#94a3b8;"></i></span>
            <input type="text" name="search" class="form-control border-start-0" placeholder="Order #, customer, BL#, container..." value="{{ request('search') }}" style="height:34px;font-size:.78rem;">
        </div>
        <select name="status" class="form-select" style="width:150px;height:34px;font-size:.78rem;">
            <option value="">All Status</option>
            @foreach($statuses as $k=>$v)
            <option value="{{ $k }}" {{ request('status')===$k?'selected':'' }}>{{ $v['label'] }}</option>
            @endforeach
        </select>
        @if(auth()->user()->canViewAllData())
        <select name="employee_id" class="form-select" style="width:140px;height:34px;font-size:.78rem;">
            <option value="">All Staff</option>
            @foreach($employees as $emp)
            <option value="{{ $emp->id }}" {{ request('employee_id')==$emp->id?'selected':'' }}>{{ $emp->name }}</option>
            @endforeach
        </select>
        @endif
        <button type="submit" class="btn btn-crm" style="height:34px;font-size:.78rem;">Filter</button>
        <a href="{{ route('sea.index') }}" class="btn btn-outline-secondary" style="height:34px;font-size:.78rem;display:flex;align-items:center;"><i class="bi bi-x"></i></a>
    </form>
</div>

{{-- Orders --}}
@forelse($orders as $order)
@php
$seaStatus = $order->sea_status ?? 'pending';
$sc = $seaColors[$seaStatus] ?? '#94a3b8';
$nextSt = \App\Http\Controllers\SeaOrderController::nextSeaStatus($seaStatus);
$nextLabel = $nextSt ? ($seaLabels[$nextSt] ?? $nextSt) : null;
$firstItem = $order->items->first();
@endphp
<div style="background:#fff;border-radius:12px;margin-bottom:8px;overflow:hidden;box-shadow:0 1px 4px rgba(0,0,0,.05);border:1px solid #f1f5f9;" id="sea-row-{{ $order->id }}">
    <div style="display:flex;">
        <div style="width:4px;background:{{ $sc }};flex-shrink:0;"></div>
        <div style="flex:1;padding:12px 16px;">

            <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;flex-wrap:wrap;">
                <span style="font-weight:800;font-size:.88rem;color:#0f172a;">{{ $order->order_number }}</span>
                <span style="font-size:.7rem;font-weight:700;padding:3px 9px;border-radius:5px;background:{{ $sc }};color:#fff;">{{ $statuses[$seaStatus]['label'] ?? $seaStatus }}</span>
                <span style="font-size:.65rem;font-weight:700;padding:2px 7px;border-radius:4px;background:rgba(14,165,233,.1);color:#0ea5e9;"><i class="bi bi-water me-1"></i>SEA</span>
                @if($order->payment_received)<span style="font-size:.65rem;font-weight:700;padding:2px 7px;border-radius:4px;background:rgba(16,185,129,.1);color:#10b981;"><i class="bi bi-check-circle-fill me-1"></i>Paid</span>@endif

                <div style="margin-left:auto;display:flex;gap:5px;">
                    @if($nextSt && $seaStatus !== 'delivered')
                    <button onclick="seaTriggerNext({{ $order->id }},'{{ $nextSt }}')"
                            id="seaNextBtn-{{ $order->id }}"
                            class="next-btn"
                            style="background:{{ $sc }};color:#fff;box-shadow:0 2px 6px {{ $sc }}40;">
                        <i class="bi bi-arrow-right-circle me-1"></i>{{ $nextLabel }}
                    </button>
                    @endif
                    <a href="{{ route('sea.show', $order) }}" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size:.75rem;height:26px;display:flex;align-items:center;"><i class="bi bi-eye"></i></a>
                </div>
            </div>

            <div style="display:flex;flex-wrap:wrap;gap:16px;align-items:center;">
                <div style="min-width:120px;">
                    <div style="font-size:.65rem;color:#94a3b8;font-weight:600;text-transform:uppercase;margin-bottom:1px;">Customer</div>
                    <div style="font-weight:700;font-size:.82rem;color:#0f172a;">{{ $order->customer->name }}</div>
                    <div style="font-size:.7rem;color:#94a3b8;">{{ $order->customer->mobile }}</div>
                </div>
                <div style="min-width:120px;flex:1;">
                    <div style="font-size:.65rem;color:#94a3b8;font-weight:600;text-transform:uppercase;margin-bottom:1px;">Goods</div>
                    <div style="font-size:.78rem;color:#334155;">{{ $order->items->pluck('product_name')->take(2)->implode(', ') }}@if($order->items->count()>2) +{{ $order->items->count()-2 }}@endif</div>
                </div>
                @if($order->container_number || $order->bl_number)
                <div>
                    <div style="font-size:.65rem;color:#94a3b8;font-weight:600;text-transform:uppercase;margin-bottom:2px;">References</div>
                    @if($order->container_number)<code style="font-size:.7rem;background:#f0f9ff;color:#0ea5e9;padding:1px 6px;border-radius:3px;display:block;">CNT: {{ $order->container_number }}</code>@endif
                    @if($order->bl_number)<code style="font-size:.7rem;background:#f0f9ff;color:#0ea5e9;padding:1px 6px;border-radius:3px;">BL: {{ $order->bl_number }}</code>@endif
                </div>
                @endif
                @if($order->total_cbm > 0 || $order->eta_date)
                <div>
                    <div style="font-size:.65rem;color:#94a3b8;font-weight:600;text-transform:uppercase;margin-bottom:1px;">CBM / ETA</div>
                    @if($order->total_cbm>0)<div style="font-size:.78rem;font-weight:600;color:#0f172a;">{{ number_format($order->total_cbm,2) }} CBM</div>@endif
                    @if($order->eta_date)<div style="font-size:.7rem;color:#94a3b8;">ETA: {{ \Carbon\Carbon::parse($order->eta_date)->format('d M Y') }}</div>@endif
                </div>
                @endif
                <div style="text-align:right;flex-shrink:0;">
                    @if($order->total_amount>0)<div style="font-weight:800;font-size:.9rem;color:#ff8300;">PKR {{ number_format($order->total_amount) }}</div>@endif
                    <div style="font-size:.68rem;color:#cbd5e1;">{{ $order->created_at->format('d M Y') }}</div>
                </div>
            </div>
        </div>
    </div>
</div>
@empty
<div class="card text-center py-5">
    <i class="bi bi-water" style="font-size:2.5rem;color:#e2e8f0;display:block;margin-bottom:10px;"></i>
    <div style="color:#94a3b8;font-size:.88rem;">No sea orders found</div>
    <div class="mt-3"><a href="{{ route('sea.create') }}" class="btn btn-crm btn-sm">Create First Sea Order</a></div>
</div>
@endforelse

@if($orders->hasPages())
<div class="d-flex justify-content-between align-items-center mt-3">
    <div style="font-size:.78rem;color:#94a3b8;">{{ $orders->total() }} sea orders</div>
    {{ $orders->withQueryString()->links('pagination::bootstrap-5') }}
</div>
@endif

{{-- Payment Modal --}}
<div class="modal fade" id="seaPayModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:380px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header border-0 px-4 pt-4 pb-2"><h6 class="modal-title fw-700">Payment Collected</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body px-4 py-3">
                <textarea id="seaPayNotes" class="form-control" rows="2" placeholder="Payment notes..."></textarea>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-warning btn-sm fw-600" onclick="seaConfirmPayment()"><i class="bi bi-cash-coin me-1"></i>Confirm</button>
            </div>
        </div>
    </div>
</div>

{{-- Booking Modal --}}
<div class="modal fade" id="seaBookingModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:480px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header border-0 px-4 pt-4 pb-2" style="background:rgba(14,165,233,.05);border-radius:16px 16px 0 0;">
                <h6 class="modal-title fw-700">Booking Confirmed — Enter Details</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4 py-3">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-600" style="font-size:.78rem;">Total CBM *</label>
                        <input type="number" id="sea_cbm" class="form-control" placeholder="0.00" step="0.01">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-600" style="font-size:.78rem;">Rate per CBM (PKR) *</label>
                        <input type="number" id="sea_rate_cbm" class="form-control" placeholder="0">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-600" style="font-size:.78rem;">Container Number</label>
                        <input type="text" id="sea_container" class="form-control" placeholder="ABCD1234567">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-600" style="font-size:.78rem;">BL Number</label>
                        <input type="text" id="sea_bl" class="form-control" placeholder="BL number">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-600" style="font-size:.78rem;">Vessel Name</label>
                        <input type="text" id="sea_vessel" class="form-control" placeholder="Vessel name">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-600" style="font-size:.78rem;">Speedaf Tracking</label>
                        <input type="text" id="sea_spd" class="form-control" placeholder="SPD-SEA-2026-0001">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-600" style="font-size:.78rem;">ETD</label>
                        <input type="date" id="sea_etd" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-600" style="font-size:.78rem;">ETA</label>
                        <input type="date" id="sea_eta" class="form-control">
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-sm fw-600" style="background:#0ea5e9;color:#fff;" onclick="seaConfirmBooking()">
                    <i class="bi bi-check-circle me-1"></i>Confirm Booking
                </button>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
let seaActiveId = null;

function seaTriggerNext(orderId, nextStatus) {
    seaActiveId = orderId;
    if (nextStatus === 'booking_confirmed') {
        // Auto generate SPD
        document.getElementById('sea_spd').value = 'SPD-SEA-' + new Date().getFullYear() + '-' + String(Math.floor(Math.random()*9000)+1000);
        new bootstrap.Modal(document.getElementById('seaBookingModal')).show();
    } else if (nextStatus === 'payment_received') {
        new bootstrap.Modal(document.getElementById('seaPayModal')).show();
    } else {
        const btn = document.getElementById('seaNextBtn-' + orderId);
        if (btn) { btn.disabled=true; btn.textContent='Saving...'; }
        seaDoUpdate(orderId, nextStatus, {});
    }
}

function seaConfirmBooking() {
    const cbm = document.getElementById('sea_cbm').value;
    const rate = document.getElementById('sea_rate_cbm').value;
    if (!cbm || cbm<=0) { alert('CBM daalo!'); return; }
    if (!rate || rate<=0) { alert('Rate daalo!'); return; }
    bootstrap.Modal.getInstance(document.getElementById('seaBookingModal'))?.hide();
    seaDoUpdate(seaActiveId, 'booking_confirmed', {
        total_cbm: cbm, rate_per_cbm: rate,
        container_number: document.getElementById('sea_container').value,
        bl_number: document.getElementById('sea_bl').value,
        vessel_name: document.getElementById('sea_vessel').value,
        speedaf_tracking_number: document.getElementById('sea_spd').value,
        etd_date: document.getElementById('sea_etd').value,
        eta_date: document.getElementById('sea_eta').value,
        notes: 'Booking confirmed. CBM: '+cbm+' @ PKR '+rate+'/CBM',
    });
}

function seaConfirmPayment() {
    bootstrap.Modal.getInstance(document.getElementById('seaPayModal'))?.hide();
    seaDoUpdate(seaActiveId, 'payment_received', { notes: document.getElementById('seaPayNotes').value });
}

function seaDoUpdate(orderId, status, extra) {
    $.ajax({
        url: '/sea/'+orderId+'/status', method: 'PATCH',
        data: Object.assign({ status: status }, extra),
        success: function(res) {
            if (res.success) {
                document.getElementById('sea-row-'+orderId).style.background='rgba(16,185,129,.05)';
                setTimeout(() => location.reload(), 400);
            } else { alert(res.error || 'Failed!'); }
        },
        error: function(xhr) { alert(xhr.responseJSON?.error || 'Failed!'); }
    });
}
</script>
@endpush
