@extends('layouts.app')
@section('title','Orders')
@section('content')

<style>
.changed-row { background: #fffbeb !important; transition: background .3s; }
.save-bar {
    position: fixed; bottom:0; left:0; right:0;
    background: #1a56db; color:#fff;
    padding:14px 24px; z-index:999;
    display:none; align-items:center; justify-content:space-between;
    box-shadow: 0 -4px 20px rgba(0,0,0,.15);
}
.save-bar.show { display:flex; }
.next-status-btn {
    font-size:.72rem; padding:3px 10px; border-radius:20px;
    border:none; cursor:pointer; white-space:nowrap;
    font-weight:600; transition:all .2s;
}
.next-status-btn:hover { opacity:.85; transform:translateY(-1px); }
</style>

<div class="page-header">
    <div>
        <h1 class="page-title">Orders</h1>
        <p class="page-subtitle">Booking to Delivery</p>
    </div>
    <div class="d-flex gap-2">
        <button id="saveAllBtn" class="btn btn-success d-none" onclick="saveAllChanges()">
            <i class="bi bi-check-circle-fill me-1"></i>Save All <span id="changeCount" class="badge bg-white text-success ms-1">0</span>
        </button>
        <a href="{{ route('orders.create') }}" class="btn btn-crm">
            <i class="bi bi-plus-lg me-1"></i>New Order
        </a>
    </div>
</div>

{{-- Pipeline Stats --}}
<div class="row g-2 mb-4">
    <div class="col-6 col-md">
        <a href="{{ route('orders.index') }}?status=china_warehouse" class="text-decoration-none">
            <div class="stat-card stat-primary text-center">
                <div class="stat-value">{{ $stats['china_warehouse'] ?? 0 }}</div>
                <div class="stat-label">China WH</div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md">
        <a href="{{ route('orders.index') }}?status=in_transit" class="text-decoration-none">
            <div class="stat-card stat-info text-center">
                <div class="stat-value">{{ $stats['in_transit'] ?? 0 }}</div>
                <div class="stat-label">In Transit</div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md">
        <a href="{{ route('orders.index') }}?status=customs_clearance" class="text-decoration-none">
            <div class="stat-card stat-warning text-center">
                <div class="stat-value">{{ $stats['customs'] ?? 0 }}</div>
                <div class="stat-label">Customs</div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md">
        <a href="{{ route('orders.index') }}?status=karachi_warehouse" class="text-decoration-none">
            <div class="stat-card stat-success text-center">
                <div class="stat-value">{{ $stats['karachi_warehouse'] ?? 0 }}</div>
                <div class="stat-label">Karachi WH</div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md">
        <a href="{{ route('orders.index') }}?status=payments" class="text-decoration-none">
            <div class="stat-card stat-warning text-center">
                <div class="stat-value">{{ $stats['payments'] ?? 0 }}</div>
                <div class="stat-label">💰 Payment</div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md">
        <a href="{{ route('orders.index') }}?status=last_mile_delivery" class="text-decoration-none">
            <div class="stat-card stat-primary text-center">
                <div class="stat-value">{{ $stats['last_mile'] ?? 0 }}</div>
                <div class="stat-label">Last Mile</div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md">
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
            <div class="col-md-3">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="search" class="form-control border-start-0 ps-0"
                           placeholder="Order #, customer, tracking..." value="{{ request('search') }}">
                </div>
            </div>
            <div class="col-md-2">
                <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}" placeholder="Date From">
            </div>
            <div class="col-md-2">
                <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}" placeholder="Date To">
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
                    <option value="payments" {{ request('status')==='payments'?'selected':'' }}>💰 Payments</option>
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
            <div class="col-md-4 d-flex gap-2">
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
                    <th class="py-3">CN Tracking</th>
                    <th class="py-3">Speedaf / TCS</th>
                    <th class="py-3">Amount</th>
                    <th class="py-3">Status</th>
                    <th class="py-3">Next Step</th>
                    <th class="py-3">Actions</th>
                </tr>
            </thead>
            <tbody>
            @forelse($orders as $order)
            @php
                $firstItem   = $order->items->first();
                $cnTracking  = $firstItem->china_tracking_number ?? null;
                $spdTracking = $firstItem->speedaf_tracking_number ?? null;
                $firstItemId = $firstItem->id ?? null;
                $totalItems  = $order->items->count();
                $nextStatus  = $order->next_status;
                $nextLabel   = $order->next_status_label;
                $showLastMile = $order->status === 'last_mile_delivery';
            @endphp
            <tr id="row-{{ $order->id }}"
                data-order-id="{{ $order->id }}"
                data-status="{{ $order->status }}"
                data-first-item-id="{{ $firstItemId }}"
                data-ship-type="{{ $order->shipment_type }}">

                {{-- Order # --}}
                <td class="px-3 py-3">
                    <div class="fw-600" style="color:#0f172a;">{{ $order->order_number }}</div>
                    <div style="font-size:.7rem;color:#94a3b8;">{{ $order->created_at->format('d M Y') }}</div>
                    @if($totalItems > 1)
                    <span style="font-size:.68rem;color:#3b82f6;">{{ $totalItems }} items</span>
                    @endif
                    <div style="font-size:.68rem;color:#94a3b8;">{{ $order->type_icon }} {{ ucfirst($order->shipment_type) }}</div>
                </td>

                {{-- Customer --}}
                <td class="py-3">
                    <div class="fw-600">{{ $order->customer->name }}</div>
                    <div style="font-size:.72rem;color:#94a3b8;">{{ $order->customer->mobile }}</div>
                </td>

                {{-- CN Tracking --}}
                <td class="py-3">
                    @if($cnTracking)
                    <code style="background:#f1f5f9;padding:2px 7px;border-radius:4px;font-size:.75rem;color:#334155;">{{ $cnTracking }}</code>
                    @if($totalItems > 1)
                    <div style="font-size:.68rem;color:#94a3b8;">+{{ $totalItems - 1 }} more</div>
                    @endif
                    @else
                    <span style="color:#cbd5e1;">—</span>
                    @endif
                </td>

                {{-- Speedaf / TCS --}}
                <td class="py-3">
                    {{-- Speedaf tracking --}}
                    @if($spdTracking)
                    <div>
                        <span style="font-size:.68rem;color:#94a3b8;">SPD:</span>
                        <code style="background:#eff6ff;color:#1a56db;padding:2px 6px;border-radius:4px;font-size:.75rem;">{{ $spdTracking }}</code>
                    </div>
                    @elseif(in_array($order->status, ['china_warehouse','tracking_generated']))
                    <div class="d-flex gap-1">
                        <input type="text" id="spd-{{ $order->id }}"
                               class="form-control form-control-sm"
                               placeholder="SPD tracking" style="height:26px;font-size:.72rem;width:120px;"
                               oninput="markSpdChanged({{ $order->id }})">
                        <button onclick="addToSave({{ $order->id }}, 'tracking')"
                                class="btn btn-sm btn-outline-primary py-0 px-1"
                                style="font-size:.7rem;height:26px;">Set</button>
                        <button onclick="autoSpd({{ $order->id }})"
                                class="btn btn-sm btn-primary py-0 px-1"
                                style="font-size:.7rem;height:26px;">AUTO</button>
                    </div>
                    @endif

                    {{-- TCS tracking for Last Mile --}}
                    @if($order->tcs_tracking_number)
                    <div class="mt-1">
                        <span style="font-size:.68rem;color:#94a3b8;">TCS:</span>
                        <code style="background:#f0fdf4;color:#10b981;padding:2px 6px;border-radius:4px;font-size:.75rem;">{{ $order->tcs_tracking_number }}</code>
                    </div>
                    @endif
                </td>

                {{-- Amount --}}
                <td class="py-3">
                    <div class="fw-600" style="color:#1a56db;">PKR {{ number_format($order->total_amount) }}</div>
                    <div style="font-size:.7rem;color:#94a3b8;">{{ number_format($order->total_weight_kg,1) }} kg</div>
                    @if($order->payment_received)
                    <span style="font-size:.68rem;color:#10b981;font-weight:600;">✓ Paid</span>
                    @endif
                </td>

                {{-- Current Status --}}
                <td class="py-3">
                    <span class="badge bg-{{ $order->status_color }}">{{ $order->status_label }}</span>
                </td>

                {{-- Next Step Button --}}
                <td class="py-3">
                    @if($nextStatus && $order->status !== 'delivered' && $order->status !== 'cancelled')
                    @php
                        $btnColor = match($nextStatus) {
                            'payments'           => '#f59e0b',
                            'last_mile_delivery' => '#8b5cf6',
                            'delivered'          => '#10b981',
                            'karachi_warehouse'  => '#10b981',
                            default              => '#1a56db',
                        };
                    @endphp
                    <button onclick="triggerNextStatus({{ $order->id }}, '{{ $nextStatus }}')"
                            class="next-status-btn"
                            style="background:{{ $btnColor }}20;color:{{ $btnColor }};border:1px solid {{ $btnColor }}40;"
                            id="nextBtn-{{ $order->id }}">
                        {{ $nextLabel }}
                    </button>
                    @else
                    <span style="font-size:.75rem;color:#cbd5e1;">—</span>
                    @endif
                </td>

                {{-- Actions --}}
                <td class="py-3">
                    <div class="d-flex gap-1">
                        <a href="{{ route('orders.show', $order) }}" class="btn btn-sm btn-outline-primary py-1 px-2">
                            <i class="bi bi-eye" style="font-size:.8rem;"></i>
                        </a>
                        <a href="{{ route('orders.edit', $order) }}" class="btn btn-sm btn-outline-secondary py-1 px-2">
                            <i class="bi bi-pencil" style="font-size:.8rem;"></i>
                        </a>
                        <button onclick="confirmDelete({{ $order->id }}, '{{ $order->order_number }}')"
                                class="btn btn-sm btn-outline-danger py-1 px-2" title="Delete">
                            <i class="bi bi-trash3" style="font-size:.8rem;"></i>
                        </button>
                        @if($order->canGenerateInvoice())
                        <a href="{{ route('orders.invoice', $order) }}" class="btn btn-sm btn-outline-success py-1 px-2"
                           onclick="return confirm('Generate invoice?')" title="Generate Invoice">
                            <i class="bi bi-file-earmark-plus" style="font-size:.8rem;"></i>
                        </a>
                        @elseif($order->invoice_id)
                        <a href="{{ route('invoices.show', $order->invoice_id) }}" class="btn btn-sm btn-outline-success py-1 px-2">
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
        <div style="font-size:.82rem;color:#94a3b8;">{{ $orders->total() }} orders</div>
        {{ $orders->withQueryString()->links('pagination::bootstrap-5') }}
    </div>
    @endif
</div>

{{-- Fixed Save Bar --}}
<div class="save-bar" id="saveBar">
    <div>
        <div style="font-weight:700;" id="saveBarText">Changes pending...</div>
        <div style="font-size:.75rem;opacity:.8;">Click Save to apply all changes</div>
    </div>
    <div class="d-flex gap-2">
        <button onclick="discardAll()" class="btn btn-sm" style="background:rgba(255,255,255,.2);color:#fff;border:1px solid rgba(255,255,255,.3);">
            Discard
        </button>
        <button onclick="saveAllChanges()" class="btn btn-sm btn-light fw-600" id="saveBtn" style="color:#1a56db;">
            <i class="bi bi-check-circle-fill me-1"></i>Save All
        </button>
    </div>
</div>

{{-- Payment Modal --}}
<div class="modal fade" id="paymentModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:400px;">
        <div class="modal-content" style="border-radius:16px;border:none;box-shadow:0 20px 60px rgba(0,0,0,.15);">
            <div class="modal-header border-0 px-4 pt-4 pb-0" style="background:#fef3c7;border-radius:16px 16px 0 0;">
                <h6 class="modal-title fw-600">💰 Mark Payment Received</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4 py-4">
                <p style="font-size:.85rem;color:#475569;">Confirm payment received for this order? It will move to <strong>Payment</strong> status.</p>
                <div class="p-3 rounded-3" style="background:#f0fdf4;border:1px solid #bbf7d0;" id="paymentOrderInfo"></div>
                <div class="mt-3">
                    <label class="form-label fw-600" style="font-size:.82rem;">Payment Notes (optional)</label>
                    <textarea id="paymentNotes" class="form-control" rows="2" placeholder="e.g. Received via JazzCash..."></textarea>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-warning fw-600" onclick="confirmPayment()">
                    <i class="bi bi-cash-coin me-1"></i>Confirm Payment
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Last Mile Modal --}}
<div class="modal fade" id="lastMileModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:420px;">
        <div class="modal-content" style="border-radius:16px;border:none;box-shadow:0 20px 60px rgba(0,0,0,.15);">
            <div class="modal-header border-0 px-4 pt-4 pb-0" style="background:#f5f3ff;border-radius:16px 16px 0 0;">
                <h6 class="modal-title fw-600">🚚 Send for Last Mile Delivery</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4 py-4">
                <div class="p-3 rounded-3 mb-3" style="background:#eff6ff;border:1px solid #bfdbfe;" id="lastMileOrderInfo"></div>
                <div class="mb-3">
                    <label class="form-label fw-600" style="font-size:.82rem;">Courier <span class="text-danger">*</span></label>
                    <select id="lmCourier" class="form-select">
                        <option value="TCS">TCS Courier</option>
                        <option value="Leopards">Leopards Courier</option>
                        <option value="Trax">Trax</option>
                        <option value="Rider">Rider</option>
                        <option value="Swyft">Swyft</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                <div>
                    <label class="form-label fw-600" style="font-size:.82rem;">Courier Tracking # <span class="text-danger">*</span></label>
                    <input type="text" id="lmTracking" class="form-control" placeholder="Enter tracking number">
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button class="btn fw-600" style="background:#8b5cf6;color:#fff;" onclick="confirmLastMile()">
                    <i class="bi bi-truck me-1"></i>Dispatch Order
                </button>
            </div>
        </div>
    </div>
</div>


{{-- Delete Modal --}}
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:380px;">
        <div class="modal-content" style="border-radius:16px;border:none;box-shadow:0 20px 60px rgba(0,0,0,.15);">
            <div class="modal-body px-4 py-4 text-center">
                <div style="width:52px;height:52px;border-radius:14px;background:rgba(239,68,68,.1);display:flex;align-items:center;justify-content:center;margin:0 auto 14px;">
                    <i class="bi bi-trash3-fill" style="font-size:1.3rem;color:#ef4444;"></i>
                </div>
                <h6 class="fw-700 mb-2">Delete Order?</h6>
                <p style="font-size:.83rem;color:#64748b;">Are you sure you want to delete <strong id="delOrderNum"></strong>? This cannot be undone.</p>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0 justify-content-center gap-2">
                <button class="btn btn-outline-secondary btn-sm px-4" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-danger btn-sm px-4 fw-600" id="doDeleteBtn">Delete</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
let delOrderId = null;

function confirmDelete(id, num) {
    delOrderId = id;
    document.getElementById('delOrderNum').textContent = num;
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
}

document.getElementById('doDeleteBtn').onclick = function() {
    const btn = document.getElementById('doDeleteBtn');
    const modalEl = document.getElementById('deleteModal');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Deleting...';
    $.ajax({
        url: '/orders/' + delOrderId,
        method: 'DELETE',
        complete: function() {
            btn.disabled = false;
            btn.innerHTML = 'Delete';
        },
        success: function() {
            // Hide modal completely
            bootstrap.Modal.getInstance(modalEl)?.hide();
            modalEl.classList.remove('show');
            modalEl.style.display = 'none';
            document.querySelector('.modal-backdrop')?.remove();
            document.body.classList.remove('modal-open');
            document.body.style.removeProperty('overflow');
            document.body.style.removeProperty('padding-right');

            // Remove row
            const row = document.getElementById('row-' + delOrderId);
            if (row) { row.style.opacity='0'; row.style.transition='opacity .3s'; setTimeout(()=>row.remove(),300); }
            delOrderId = null;
        },
        error: function(xhr) {
            alert(xhr.responseJSON?.message || 'Cannot delete!');
        }
    });
};
</script>
@endpush
@endsection

@push('scripts')
<script>
let pendingChanges = {};
let activeOrderId  = null;
let activeOrderNum = '';

// ── Trigger Next Status ────────────────────────────
function triggerNextStatus(orderId, nextStatus) {
    const row = document.getElementById('row-' + orderId);
    activeOrderId  = orderId;
    activeOrderNum = row?.querySelector('.fw-600')?.textContent?.trim() || 'Order #' + orderId;

    if (nextStatus === 'payments') {
        // Show payment modal
        document.getElementById('paymentOrderInfo').innerHTML =
            '<strong>' + activeOrderNum + '</strong> — Confirm payment received?';
        new bootstrap.Modal(document.getElementById('paymentModal')).show();

    } else if (nextStatus === 'last_mile_delivery') {
        // Show last mile modal
        document.getElementById('lastMileOrderInfo').innerHTML =
            '<strong>' + activeOrderNum + '</strong>';
        document.getElementById('lmTracking').value = '';
        document.getElementById('lmCourier').value  = 'TCS';
        new bootstrap.Modal(document.getElementById('lastMileModal')).show();

    } else {
        // Direct status change (no extra input needed)
        const btn = document.getElementById('nextBtn-' + orderId);
        if (btn) { btn.disabled = true; btn.textContent = 'Saving...'; }

        $.ajax({
            url: '/orders/' + orderId + '/status',
            method: 'PATCH',
            data: { status: nextStatus, notes: 'Status updated from orders list' },
            success: function(res) {
                if (res.success) {
                    const row = document.getElementById('row-' + orderId);
                    row.style.background = '#f0fdf4';
                    setTimeout(() => location.reload(), 500);
                } else {
                    alert(res.error || 'Failed!');
                    if (btn) { btn.disabled = false; }
                }
            },
            error: function(xhr) {
                alert(xhr.responseJSON?.error || 'Failed!');
                if (btn) { btn.disabled = false; }
            }
        });
    }
}

// ── Confirm Payment ────────────────────────────────
function confirmPayment() {
    const notes = document.getElementById('paymentNotes').value;
    const modal = bootstrap.Modal.getInstance(document.getElementById('paymentModal'));

    $.ajax({
        url: '/orders/' + activeOrderId + '/status',
        method: 'PATCH',
        data: { status: 'payments', notes: 'Payment received. ' + notes },
        success: function(res) {
            modal.hide();
            if (res.success) {
                document.getElementById('row-' + activeOrderId).style.background = '#f0fdf4';
                setTimeout(() => location.reload(), 500);
            } else {
                alert(res.error || 'Failed!');
            }
        },
        error: (xhr) => { modal.hide(); alert(xhr.responseJSON?.error || 'Failed!'); }
    });
}

// ── Confirm Last Mile ──────────────────────────────
function confirmLastMile() {
    const tracking = document.getElementById('lmTracking').value.trim();
    const courier  = document.getElementById('lmCourier').value;
    const modal    = bootstrap.Modal.getInstance(document.getElementById('lastMileModal'));

    if (!tracking) {
        document.getElementById('lmTracking').focus();
        document.getElementById('lmTracking').style.borderColor = '#ef4444';
        return;
    }

    $.ajax({
        url: '/orders/' + activeOrderId + '/status',
        method: 'PATCH',
        data: {
            status:               'last_mile_delivery',
            tcs_tracking_number:  tracking,
            local_courier:        courier,
            notes:                courier + ' tracking: ' + tracking,
        },
        success: function(res) {
            modal.hide();
            if (res.success) {
                document.getElementById('row-' + activeOrderId).style.background = '#f5f3ff';
                setTimeout(() => location.reload(), 500);
            } else {
                alert(res.error || 'Failed!');
            }
        },
        error: (xhr) => { modal.hide(); alert(xhr.responseJSON?.error || 'Failed!'); }
    });
}

// ── SPD Tracking ───────────────────────────────────
let spdPending = {};

function markSpdChanged(orderId) {
    spdPending[orderId] = true;
    showSaveBar();
}

function addToSave(orderId, type) {
    if (!pendingChanges[orderId]) pendingChanges[orderId] = {};
    if (type === 'tracking') {
        pendingChanges[orderId].tracking = document.getElementById('spd-' + orderId)?.value?.trim();
    }
    showSaveBar();
}

function autoSpd(orderId) {
    const row      = document.getElementById('row-' + orderId);
    const shipType = row?.dataset.shipType || 'air';
    const prefix   = shipType === 'air' ? 'SPD-AIR' : 'SPD-SEA';
    const year     = new Date().getFullYear();
    const num      = String(Math.floor(Math.random()*9000)+1000);
    const tracking = prefix + '-' + year + '-' + num;

    const input = document.getElementById('spd-' + orderId);
    if (input) input.value = tracking;

    if (!pendingChanges[orderId]) pendingChanges[orderId] = {};
    pendingChanges[orderId].tracking = tracking;
    showSaveBar();
}

// ── Save Bar ───────────────────────────────────────
function showSaveBar() {
    const total = Object.keys(pendingChanges).filter(id =>
        pendingChanges[id].tracking
    ).length;

    if (total > 0) {
        document.getElementById('saveBar').classList.add('show');
        document.getElementById('saveAllBtn').classList.remove('d-none');
        document.getElementById('changeCount').textContent = total;
        document.getElementById('saveBarText').textContent = total + ' tracking number' + (total > 1 ? 's' : '') + ' to save';
    }
}

async function saveAllChanges() {
    const btn = document.getElementById('saveBtn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Saving...';

    let saved = 0;
    for (const orderId of Object.keys(pendingChanges)) {
        const changes    = pendingChanges[orderId];
        const row        = document.getElementById('row-' + orderId);
        const firstItemId = row?.dataset.firstItemId;

        if (changes.tracking && firstItemId && firstItemId !== 'null') {
            try {
                const res = await $.ajax({
                    url: '/orders/' + orderId + '/items/' + firstItemId + '/tracking',
                    method: 'PATCH',
                    data: { speedaf_tracking_number: changes.tracking }
                });
                if (res.success) saved++;
            } catch(e) {}
        }
    }

    if (saved > 0) {
        document.querySelectorAll('tr[id^="row-"]').forEach(r => {
            if (pendingChanges[r.dataset.orderId]) r.style.background = '#dcfce7';
        });
        setTimeout(() => location.reload(), 600);
    } else {
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i>Save All';
    }
}

function discardAll() {
    if (confirm('Discard all pending changes?')) location.reload();
}
</script>
@endpush
