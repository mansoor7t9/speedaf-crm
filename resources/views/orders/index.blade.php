@extends('layouts.app')
@section('title','Orders')
@section('content')

<style>
.changed-row { background: #fffbeb !important; }
.save-bar {
    position: fixed;
    bottom: 0; left: 0; right: 0;
    background: #1a56db;
    color: #fff;
    padding: 14px 24px;
    z-index: 999;
    display: none;
    align-items: center;
    justify-content: space-between;
    box-shadow: 0 -4px 20px rgba(0,0,0,.15);
}
.save-bar.show { display: flex; }
.order-status-sel { font-size:.75rem; height:28px; padding:2px 6px; border-color:#e2e8f0; min-width:140px; }
.order-status-sel.changed { border-color:#f59e0b !important; background:#fffbeb; }
.trk-input { font-size:.75rem; height:28px; width:140px; }
.trk-input.changed { border-color:#10b981 !important; background:#f0fdf4; }
</style>

<div class="page-header">
    <div>
        <h1 class="page-title">Orders</h1>
        <p class="page-subtitle">Booking to Delivery</p>
    </div>
    <div class="d-flex gap-2">
        <button id="saveAllBtn" class="btn btn-success d-none" onclick="saveAllChanges()">
            <i class="bi bi-check-circle-fill me-1"></i>Save All Changes <span id="changeCount" class="badge bg-white text-success ms-1">0</span>
        </button>
        <a href="{{ route('orders.create') }}" class="btn btn-crm">
            <i class="bi bi-plus-lg me-1"></i>New Order
        </a>
    </div>
</div>

{{-- Stats --}}
<div class="row g-2 mb-4">
    <div class="col-6 col-md-2">
        <a href="{{ route('orders.index') }}?status=china_warehouse" class="text-decoration-none">
            <div class="stat-card stat-primary text-center">
                <div class="stat-value">{{ $stats['china_warehouse'] ?? 0 }}</div>
                <div class="stat-label">China WH</div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-2">
        <a href="{{ route('orders.index') }}?status=in_transit" class="text-decoration-none">
            <div class="stat-card stat-info text-center">
                <div class="stat-value">{{ $stats['in_transit'] ?? 0 }}</div>
                <div class="stat-label">In Transit</div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-2">
        <a href="{{ route('orders.index') }}?status=customs_clearance" class="text-decoration-none">
            <div class="stat-card stat-warning text-center">
                <div class="stat-value">{{ $stats['customs'] ?? 0 }}</div>
                <div class="stat-label">Customs</div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-2">
        <a href="{{ route('orders.index') }}?status=karachi_warehouse" class="text-decoration-none">
            <div class="stat-card stat-success text-center">
                <div class="stat-value">{{ $stats['karachi_warehouse'] ?? 0 }}</div>
                <div class="stat-label">Karachi WH</div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-2">
        <a href="{{ route('orders.index') }}?status=last_mile_delivery" class="text-decoration-none">
            <div class="stat-card stat-primary text-center">
                <div class="stat-value">{{ $stats['last_mile'] ?? 0 }}</div>
                <div class="stat-label">Last Mile</div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-2">
        <a href="{{ route('orders.index') }}?status=delivered" class="text-decoration-none">
            <div class="stat-card stat-success text-center">
                <div class="stat-value">{{ $stats['delivered'] ?? 0 }}</div>
                <div class="stat-label">Delivered</div>
            </div>
        </a>
    </div>
</div>

{{-- Filters --}}
<div class="card mb-4">
    <div class="card-body py-3 px-4">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="search" class="form-control border-start-0 ps-0"
                           placeholder="Order #, customer, CN tracking..." value="{{ request('search') }}">
                </div>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select">
                    <option value="">All Status</option>
                    <option value="pending" {{ request('status')==='pending'?'selected':'' }}>Pending</option>
                    <option value="china_warehouse" {{ request('status')==='china_warehouse'?'selected':'' }}>China WH</option>
                    <option value="tracking_generated" {{ request('status')==='tracking_generated'?'selected':'' }}>Tracking Generated</option>
                    <option value="in_transit" {{ request('status')==='in_transit'?'selected':'' }}>In Transit</option>
                    <option value="customs_clearance" {{ request('status')==='customs_clearance'?'selected':'' }}>Customs</option>
                    <option value="karachi_warehouse" {{ request('status')==='karachi_warehouse'?'selected':'' }}>Karachi WH</option>
                    <option value="last_mile_delivery" {{ request('status')==='last_mile_delivery'?'selected':'' }}>Last Mile</option>
                    <option value="delivered" {{ request('status')==='delivered'?'selected':'' }}>Delivered</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="shipment_type" class="form-select">
                    <option value="">All Types</option>
                    <option value="air" {{ request('shipment_type')==='air'?'selected':'' }}>Air</option>
                    <option value="sea" {{ request('shipment_type')==='sea'?'selected':'' }}>Sea</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-crm flex-fill">Filter</button>
                <a href="{{ route('orders.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

{{-- Orders Table --}}
<div class="card" style="margin-bottom:80px;">
    <div class="table-responsive">
        <table class="table table-hover mb-0" style="font-size:.82rem;">
            <thead>
                <tr style="background:#f8fafc;">
                    <th class="px-3 py-3">Order #</th>
                    <th class="py-3">Customer</th>
                    <th class="py-3">Type</th>
                    <th class="py-3">CN Tracking</th>
                    <th class="py-3">Speedaf Tracking</th>
                    <th class="py-3">Amount</th>
                    <th class="py-3">Status</th>
                    <th class="py-3">Actions</th>
                </tr>
            </thead>
            <tbody>
            @forelse($orders as $order)
            @php
                $firstItem   = $order->items->first();
                $cnTracking  = $firstItem->china_tracking_number ?? null;
                $spdTracking = $firstItem->speedaf_tracking_number ?? null;
                $totalItems  = $order->items->count();
                $firstItemId = $firstItem->id ?? null;
            @endphp
            <tr id="row-{{ $order->id }}"
                data-order-id="{{ $order->id }}"
                data-original-status="{{ $order->status }}"
                data-first-item-id="{{ $firstItemId }}">

                {{-- Order # --}}
                <td class="px-3 py-3">
                    <div class="fw-600" style="color:#0f172a;">{{ $order->order_number }}</div>
                    <div style="font-size:.7rem;color:#94a3b8;">{{ $order->created_at->format('d M Y') }}</div>
                    @if($totalItems > 1)
                    <div style="font-size:.7rem;color:#3b82f6;">{{ $totalItems }} items</div>
                    @endif
                </td>

                {{-- Customer --}}
                <td class="py-3">
                    <div class="fw-600">{{ $order->customer->name }}</div>
                    <div style="font-size:.72rem;color:#94a3b8;">{{ $order->customer->mobile }}</div>
                </td>

                {{-- Type --}}
                <td class="py-3">
                    <span class="badge" style="background:{{ $order->shipment_type==='air'?'#eff6ff':'#f0fdf4' }};color:{{ $order->shipment_type==='air'?'#1a56db':'#10b981' }};">
                        {{ $order->type_icon }} {{ ucfirst($order->shipment_type) }}
                    </span>
                </td>

                {{-- CN Tracking --}}
                <td class="py-3">
                    @if($cnTracking)
                    <code style="background:#f1f5f9;padding:2px 7px;border-radius:4px;font-size:.75rem;color:#334155;">{{ $cnTracking }}</code>
                    @if($totalItems > 1)
                    <div style="font-size:.68rem;color:#94a3b8;margin-top:2px;">+{{ $totalItems - 1 }} more</div>
                    @endif
                    @else
                    <span style="color:#cbd5e1;font-size:.78rem;">—</span>
                    @endif
                </td>

                {{-- Speedaf Tracking --}}
                <td class="py-3">
                    @if($spdTracking)
                    <code style="background:#eff6ff;color:#1a56db;padding:2px 7px;border-radius:4px;font-size:.75rem;">{{ $spdTracking }}</code>
                    @else
                    <div class="d-flex gap-1 align-items-center">
                        <input type="text"
                               id="spd-{{ $order->id }}"
                               class="form-control form-control-sm trk-input"
                               placeholder="SPD tracking..."
                               data-order-id="{{ $order->id }}"
                               oninput="markChanged({{ $order->id }}, 'tracking')">
                        <button onclick="autoTracking({{ $order->id }}, '{{ $order->shipment_type }}')"
                                class="btn btn-sm btn-outline-primary py-0 px-2"
                                style="font-size:.72rem;height:28px;white-space:nowrap;">
                            AUTO
                        </button>
                    </div>
                    @endif
                </td>

                {{-- Amount --}}
                <td class="py-3">
                    <div class="fw-600" style="color:#1a56db;">PKR {{ number_format($order->total_amount) }}</div>
                    <div style="font-size:.7rem;color:#94a3b8;">{{ number_format($order->total_weight_kg, 1) }} kg</div>
                </td>

                {{-- Status dropdown --}}
                <td class="py-3">
                    <div>
                        <span class="badge bg-{{ $order->status_color }} mb-1 d-block" style="font-size:.7rem;">{{ $order->status_label }}</span>
                        <select id="status-{{ $order->id }}"
                                class="form-select order-status-sel"
                                data-order-id="{{ $order->id }}"
                                data-original="{{ $order->status }}"
                                onchange="markChanged({{ $order->id }}, 'status')">
                            <option value="">— Change —</option>
                            <option value="pending">⏳ Pending</option>
                            <option value="china_warehouse">🏭 China WH</option>
                            <option value="tracking_generated">🏷️ Tracking Generated</option>
                            <option value="in_transit">✈️ In Transit</option>
                            <option value="customs_clearance">🛃 Customs</option>
                            <option value="karachi_warehouse">🏢 Karachi WH</option>
                            <option value="last_mile_delivery">🚚 Last Mile</option>
                            <option value="delivered">✅ Delivered</option>
                            <option value="cancelled">❌ Cancelled</option>
                        </select>
                    </div>
                    {{-- TCS field (shows when last mile selected) --}}
                    <div id="tcs-wrap-{{ $order->id }}" class="mt-1 d-none">
                        <input type="text" id="tcs-{{ $order->id }}"
                               class="form-control form-control-sm trk-input"
                               placeholder="TCS/Courier tracking #"
                               style="width:100%;">
                        <select id="courier-{{ $order->id }}" class="form-select form-select-sm mt-1" style="font-size:.72rem;height:26px;padding:2px 4px;">
                            <option>TCS</option><option>Leopards</option><option>Trax</option><option>Rider</option>
                        </select>
                    </div>
                </td>

                {{-- Actions --}}
                <td class="py-3">
                    <div class="d-flex gap-1">
                        <a href="{{ route('orders.show', $order) }}"
                           class="btn btn-sm btn-outline-primary py-1 px-2" title="View">
                            <i class="bi bi-eye" style="font-size:.8rem;"></i>
                        </a>
                        <a href="{{ route('orders.edit', $order) }}"
                           class="btn btn-sm btn-outline-secondary py-1 px-2" title="Edit">
                            <i class="bi bi-pencil" style="font-size:.8rem;"></i>
                        </a>
                        @if($order->canGenerateInvoice())
                        <a href="{{ route('orders.invoice', $order) }}"
                           class="btn btn-sm btn-outline-success py-1 px-2" title="Invoice"
                           onclick="return confirm('Generate invoice?')">
                            <i class="bi bi-file-earmark-plus" style="font-size:.8rem;"></i>
                        </a>
                        @elseif($order->invoice_id)
                        <a href="{{ route('invoices.show', $order->invoice_id) }}"
                           class="btn btn-sm btn-outline-success py-1 px-2" title="Invoice">
                            <i class="bi bi-receipt" style="font-size:.8rem;"></i>
                        </a>
                        @endif
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="8" class="text-center py-5" style="color:#94a3b8;">
                    <i class="bi bi-box-seam" style="font-size:2.5rem;display:block;margin-bottom:10px;color:#e2e8f0;"></i>
                    No orders yet
                    <div class="mt-2"><a href="{{ route('orders.create') }}" class="btn btn-crm btn-sm">Create First Order</a></div>
                </td>
            </tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($orders->hasPages())
    <div class="card-footer bg-white border-top d-flex justify-content-between align-items-center px-4 py-3">
        <div style="font-size:.82rem;color:#94a3b8;">{{ $orders->total() }} orders total</div>
        {{ $orders->withQueryString()->links('pagination::bootstrap-5') }}
    </div>
    @endif
</div>

{{-- Fixed Save Bar --}}
<div class="save-bar" id="saveBar">
    <div class="d-flex align-items-center gap-3">
        <i class="bi bi-pencil-square" style="font-size:1.2rem;"></i>
        <div>
            <div style="font-weight:700;font-size:.9rem;" id="changeText">Changes pending...</div>
            <div style="font-size:.75rem;opacity:.8;">Click Save to apply all changes at once</div>
        </div>
    </div>
    <div class="d-flex gap-2">
        <button onclick="discardChanges()" class="btn btn-sm" style="background:rgba(255,255,255,.2);color:#fff;border:1px solid rgba(255,255,255,.3);">
            <i class="bi bi-x me-1"></i>Discard
        </button>
        <button onclick="saveAllChanges()" class="btn btn-sm btn-light fw-600" id="saveBtn" style="color:#1a56db;">
            <i class="bi bi-check-circle-fill me-1"></i>Save All Changes
        </button>
    </div>
</div>

@endsection

@push('scripts')
<script>
// Track all pending changes
const pendingChanges = {};
let changeCount = 0;

// ── Mark a row as changed ──────────────────────────
function markChanged(orderId, type) {
    const statusSel = document.getElementById('status-' + orderId);
    const trkInput  = document.getElementById('spd-' + orderId);
    const row       = document.getElementById('row-' + orderId);

    if (!pendingChanges[orderId]) {
        pendingChanges[orderId] = {};
        changeCount++;
    }

    if (type === 'status') {
        const newStatus = statusSel.value;
        pendingChanges[orderId].status = newStatus;
        statusSel.classList.toggle('changed', !!newStatus);

        // Show/hide TCS field
        const tcsWrap = document.getElementById('tcs-wrap-' + orderId);
        if (tcsWrap) tcsWrap.classList.toggle('d-none', newStatus !== 'last_mile_delivery');
    }

    if (type === 'tracking') {
        pendingChanges[orderId].tracking = trkInput?.value;
        trkInput?.classList.toggle('changed', !!trkInput?.value);
    }

    // Highlight row
    row.classList.add('changed-row');

    // Show save bar
    updateSaveBar();
}

function updateSaveBar() {
    const total = Object.keys(pendingChanges).filter(id => {
        const c = pendingChanges[id];
        return (c.status && c.status !== '') || (c.tracking && c.tracking !== '') || c.autoTracking;
    }).length;

    if (total > 0) {
        document.getElementById('saveBar').classList.add('show');
        document.getElementById('saveAllBtn').classList.remove('d-none');
        document.getElementById('changeCount').textContent = total;
        document.getElementById('changeText').textContent = total + ' order' + (total > 1 ? 's' : '') + ' with pending changes';
    } else {
        document.getElementById('saveBar').classList.remove('show');
        document.getElementById('saveAllBtn').classList.add('d-none');
    }
}

// ── Auto tracking ──────────────────────────────────
function autoTracking(orderId, shipType) {
    const prefix  = shipType === 'air' ? 'SPD-AIR' : 'SPD-SEA';
    const year    = new Date().getFullYear();
    const randNum = String(Math.floor(Math.random() * 9000) + 1000);
    const tracking = prefix + '-' + year + '-' + randNum;

    const input = document.getElementById('spd-' + orderId);
    if (input) {
        input.value = tracking;
        markChanged(orderId, 'tracking');
    }

    if (!pendingChanges[orderId]) pendingChanges[orderId] = {};
    pendingChanges[orderId].tracking     = tracking;
    pendingChanges[orderId].autoTracking = true;

    updateSaveBar();
}

// ── Save All Changes ───────────────────────────────
async function saveAllChanges() {
    const btn = document.getElementById('saveBtn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Saving...';

    const orderIds = Object.keys(pendingChanges);
    let saved = 0, failed = 0, errors = [];

    for (const orderId of orderIds) {
        const changes = pendingChanges[orderId];
        const row = document.getElementById('row-' + orderId);
        const firstItemId = row?.dataset.firstItemId;

        // Save status change
        if (changes.status) {
            const tcsNum     = document.getElementById('tcs-' + orderId)?.value || '';
            const courierVal = document.getElementById('courier-' + orderId)?.value || 'TCS';

            if (changes.status === 'last_mile_delivery' && !tcsNum) {
                errors.push('Order ' + orderId + ': TCS tracking required for Last Mile!');
                failed++;
                continue;
            }

            try {
                const res = await $.ajax({
                    url: '/orders/' + orderId + '/status',
                    method: 'PATCH',
                    data: {
                        status:               changes.status,
                        tcs_tracking_number:  tcsNum,
                        local_courier:        courierVal,
                        notes:                'Bulk update from orders list',
                    }
                });
                if (res.success) saved++;
                else { errors.push('Order ' + orderId + ': ' + (res.error || 'Failed')); failed++; }
            } catch(e) {
                errors.push('Order ' + orderId + ': ' + (e.responseJSON?.error || 'Failed'));
                failed++;
            }
        }

        // Save speedaf tracking
        if (changes.tracking && firstItemId && firstItemId !== 'null') {
            try {
                const res = await $.ajax({
                    url: '/orders/' + orderId + '/items/' + firstItemId + '/tracking',
                    method: 'PATCH',
                    data: { speedaf_tracking_number: changes.tracking }
                });
                if (res.success) saved++;
                else { errors.push('Tracking ' + orderId + ': Failed'); failed++; }
            } catch(e) {
                errors.push('Tracking ' + orderId + ': Failed');
                failed++;
            }
        }
    }

    // Show result
    if (errors.length > 0) {
        alert('Some errors:\n' + errors.join('\n'));
    }

    if (saved > 0) {
        // Green flash before reload
        document.querySelectorAll('.changed-row').forEach(r => r.style.background = '#dcfce7');
        setTimeout(() => location.reload(), 600);
    } else {
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i>Save All Changes';
    }
}

// ── Discard Changes ────────────────────────────────
function discardChanges() {
    if (!confirm('Discard all pending changes?')) return;
    location.reload();
}
</script>
@endpush
