@extends('layouts.app')
@section('title','Orders')
@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Orders</h1>
        <p class="page-subtitle">Booking to Delivery</p>
    </div>
    <a href="{{ route('orders.create') }}" class="btn btn-crm">
        <i class="bi bi-plus-lg me-1"></i>New Order
    </a>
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
                    <option value="china_warehouse" {{ request('status')==='china_warehouse'?'selected':'' }}>China Warehouse</option>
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
<div class="card">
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
                $firstItem    = $order->items->first();
                $cnTracking   = $firstItem->china_tracking_number ?? null;
                $spdTracking  = $firstItem->speedaf_tracking_number ?? null;
                $totalItems   = $order->items->count();
            @endphp
            <tr id="order-row-{{ $order->id }}">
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
                    <div>
                        <code style="background:#f1f5f9;padding:2px 7px;border-radius:4px;font-size:.75rem;color:#334155;">{{ $cnTracking }}</code>
                        @if($totalItems > 1)
                        <div style="font-size:.68rem;color:#94a3b8;margin-top:2px;">+{{ $totalItems - 1 }} more</div>
                        @endif
                    </div>
                    @else
                    <span style="color:#cbd5e1;font-size:.78rem;">No CN tracking</span>
                    @endif
                </td>

                {{-- Speedaf Tracking --}}
                <td class="py-3">
                    @if($spdTracking)
                    <code style="background:#eff6ff;color:#1a56db;padding:2px 7px;border-radius:4px;font-size:.75rem;">{{ $spdTracking }}</code>
                    @else
                    <div class="d-flex gap-1 align-items-center" style="min-width:160px;">
                        <input type="text" id="spd-{{ $order->id }}"
                               class="form-control form-control-sm"
                               placeholder="Enter SPD tracking"
                               style="font-size:.75rem;height:28px;">
                        <button onclick="assignSpdTracking({{ $order->id }}, {{ $firstItem->id ?? 'null' }})"
                                class="btn btn-sm btn-outline-primary py-0 px-2"
                                style="font-size:.72rem;height:28px;white-space:nowrap;">
                            Set
                        </button>
                        <button onclick="assignAutoTracking({{ $order->id }}, {{ $firstItem->id ?? 'null' }}, '{{ $order->shipment_type }}')"
                                class="btn btn-sm btn-primary py-0 px-2"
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

                {{-- Status (inline change) --}}
                <td class="py-3">
                    <div class="d-flex flex-column gap-1">
                        <span class="badge bg-{{ $order->status_color }}" style="font-size:.72rem;">{{ $order->status_label }}</span>
                        <select id="status-{{ $order->id }}" class="form-select form-select-sm"
                                style="font-size:.72rem;height:26px;padding:2px 6px;border-color:#e2e8f0;"
                                onchange="quickStatusChange({{ $order->id }}, this.value)">
                            <option value="">Change status...</option>
                            <option value="pending" {{ $order->status==='pending'?'selected':'' }}>⏳ Pending</option>
                            <option value="china_warehouse" {{ $order->status==='china_warehouse'?'selected':'' }}>🏭 China WH</option>
                            <option value="tracking_generated" {{ $order->status==='tracking_generated'?'selected':'' }}>🏷️ Tracking Generated</option>
                            <option value="in_transit" {{ $order->status==='in_transit'?'selected':'' }}>✈️ In Transit</option>
                            <option value="customs_clearance" {{ $order->status==='customs_clearance'?'selected':'' }}>🛃 Customs</option>
                            <option value="karachi_warehouse" {{ $order->status==='karachi_warehouse'?'selected':'' }}>🏢 Karachi WH</option>
                            <option value="last_mile_delivery" {{ $order->status==='last_mile_delivery'?'selected':'' }}>🚚 Last Mile</option>
                            <option value="delivered" {{ $order->status==='delivered'?'selected':'' }}>✅ Delivered</option>
                            <option value="cancelled" {{ $order->status==='cancelled'?'selected':'' }}>❌ Cancelled</option>
                        </select>
                    </div>
                </td>

                {{-- Actions --}}
                <td class="py-3">
                    <div class="d-flex gap-1 align-items-center">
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
                           class="btn btn-sm btn-outline-success py-1 px-2" title="Generate Invoice"
                           onclick="return confirm('Generate invoice?')">
                            <i class="bi bi-file-earmark-plus" style="font-size:.8rem;"></i>
                        </a>
                        @elseif($order->invoice_id)
                        <a href="{{ route('invoices.show', $order->invoice_id) }}"
                           class="btn btn-sm btn-outline-success py-1 px-2" title="View Invoice">
                            <i class="bi bi-receipt" style="font-size:.8rem;"></i>
                        </a>
                        @endif
                    </div>
                </td>
            </tr>

            {{-- Last Mile needs TCS --}}
            @if($order->status === 'last_mile_delivery' && !$order->tcs_tracking_number)
            <tr style="background:#fff7ed;">
                <td colspan="8" class="px-3 py-2" style="border-top:none;">
                    <div class="d-flex align-items-center gap-3">
                        <span style="font-size:.75rem;color:#92400e;font-weight:600;"><i class="bi bi-exclamation-triangle me-1"></i>TCS tracking required:</span>
                        <input type="text" id="tcs-{{ $order->id }}" class="form-control form-control-sm" style="width:180px;font-size:.75rem;" placeholder="TCS tracking number">
                        <select id="courier-{{ $order->id }}" class="form-select form-select-sm" style="width:120px;font-size:.75rem;">
                            <option>TCS</option><option>Leopards</option><option>Trax</option><option>Rider</option>
                        </select>
                        <button onclick="saveTcsTracking({{ $order->id }})" class="btn btn-sm btn-warning py-0 px-3" style="font-size:.75rem;">Save</button>
                    </div>
                </td>
            </tr>
            @endif

            @empty
            <tr>
                <td colspan="8" class="text-center py-5" style="color:#94a3b8;">
                    <i class="bi bi-box-seam" style="font-size:2.5rem;display:block;margin-bottom:10px;color:#e2e8f0;"></i>
                    No orders yet
                    <div class="mt-2">
                        <a href="{{ route('orders.create') }}" class="btn btn-crm btn-sm">Create First Order</a>
                    </div>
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

@endsection

@push('scripts')
<script>
// ── Quick Status Change ────────────────────────────
function quickStatusChange(orderId, newStatus) {
    if (!newStatus) return;

    // Last Mile needs TCS
    if (newStatus === 'last_mile_delivery') {
        const tcs = document.getElementById('tcs-' + orderId)?.value?.trim();
        if (!tcs) {
            alert('Please enter TCS tracking number first!');
            document.getElementById('status-' + orderId).value = '';
            return;
        }
    }

    // Payment check for last mile
    if (newStatus === 'last_mile_delivery') {
        if (!confirm('Is payment received? This will move to Last Mile Delivery.')) {
            document.getElementById('status-' + orderId).value = '';
            return;
        }
    }

    const tcsVal     = document.getElementById('tcs-' + orderId)?.value || '';
    const courierVal = document.getElementById('courier-' + orderId)?.value || 'TCS';

    const sel = document.getElementById('status-' + orderId);
    sel.disabled = true;

    $.ajax({
        url: '/orders/' + orderId + '/status',
        method: 'PATCH',
        data: {
            status:               newStatus,
            tcs_tracking_number:  tcsVal,
            local_courier:        courierVal,
            notes:                'Status updated from orders list',
        },
        success: function(res) {
            if (res.success) {
                // Show success flash
                const row = document.getElementById('order-row-' + orderId);
                row.style.background = '#f0fdf4';
                setTimeout(() => location.reload(), 800);
            } else {
                alert(res.error || 'Failed!');
                sel.disabled = false;
                sel.value = '';
            }
        },
        error: function(xhr) {
            alert(xhr.responseJSON?.error || 'Failed to update status!');
            sel.disabled = false;
            sel.value = '';
        }
    });
}

// ── Assign Speedaf Tracking ────────────────────────
function assignSpdTracking(orderId, itemId) {
    if (!itemId) { alert('No item found!'); return; }
    const tracking = document.getElementById('spd-' + orderId).value.trim();
    if (!tracking) { alert('Enter tracking number!'); return; }
    doAssignTracking(orderId, itemId, tracking);
}

function assignAutoTracking(orderId, itemId, type) {
    if (!itemId) { alert('No item found!'); return; }
    if (!confirm('Auto-generate Speedaf tracking number?')) return;
    doAssignTracking(orderId, itemId, 'AUTO');
}

function doAssignTracking(orderId, itemId, tracking) {
    $.ajax({
        url: '/orders/' + orderId + '/items/' + itemId + '/tracking',
        method: 'PATCH',
        data: { speedaf_tracking_number: tracking },
        success: function(res) {
            if (res.success) {
                if (res.all_have_tracking) {
                    alert('Tracking assigned: ' + res.tracking + '\nStatus: ' + res.new_status);
                } else {
                    alert('Tracking assigned: ' + res.tracking);
                }
                location.reload();
            }
        },
        error: () => alert('Failed!')
    });
}

// ── Save TCS Tracking ──────────────────────────────
function saveTcsTracking(orderId) {
    const tcs     = document.getElementById('tcs-' + orderId)?.value?.trim();
    const courier = document.getElementById('courier-' + orderId)?.value || 'TCS';
    if (!tcs) { alert('Enter TCS tracking number!'); return; }
    $.ajax({
        url: '/orders/' + orderId + '/status',
        method: 'PATCH',
        data: { status: 'last_mile_delivery', tcs_tracking_number: tcs, local_courier: courier, notes: 'TCS tracking added' },
        success: () => location.reload(),
        error: (xhr) => alert(xhr.responseJSON?.error || 'Failed!')
    });
}
</script>
@endpush
