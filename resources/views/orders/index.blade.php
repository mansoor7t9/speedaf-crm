@extends('layouts.app')
@section('title','Orders')
@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Orders</h1>
        <p class="page-subtitle">Track complete shipment lifecycle — Booking to Delivery</p>
    </div>
    <a href="{{ route('orders.create') }}" class="btn btn-crm">
        <i class="bi bi-plus-lg me-1"></i>New Order
    </a>
</div>

{{-- Pipeline Stats --}}
<div class="row g-2 mb-4">
    <div class="col-6 col-md-2">
        <a href="{{ route('orders.index') }}?status=china_warehouse" class="text-decoration-none">
            <div class="stat-card stat-primary text-center">
                <div class="stat-icon mx-auto"><i class="bi bi-building-fill"></i></div>
                <div class="stat-value" style="font-size:1.5rem;">{{ $stats['china_warehouse'] ?? 0 }}</div>
                <div class="stat-label" style="font-size:.72rem;">China WH</div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-2">
        <a href="{{ route('orders.index') }}?status=in_transit" class="text-decoration-none">
            <div class="stat-card stat-info text-center">
                <div class="stat-icon mx-auto"><i class="bi bi-airplane-fill"></i></div>
                <div class="stat-value" style="font-size:1.5rem;">{{ $stats['in_transit'] ?? 0 }}</div>
                <div class="stat-label" style="font-size:.72rem;">In Transit</div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-2">
        <a href="{{ route('orders.index') }}?status=customs_clearance" class="text-decoration-none">
            <div class="stat-card stat-warning text-center">
                <div class="stat-icon mx-auto"><i class="bi bi-shield-check"></i></div>
                <div class="stat-value" style="font-size:1.5rem;">{{ $stats['customs'] ?? 0 }}</div>
                <div class="stat-label" style="font-size:.72rem;">Customs</div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-2">
        <a href="{{ route('orders.index') }}?status=karachi_warehouse" class="text-decoration-none">
            <div class="stat-card stat-success text-center">
                <div class="stat-icon mx-auto"><i class="bi bi-house-fill"></i></div>
                <div class="stat-value" style="font-size:1.5rem;">{{ $stats['karachi_warehouse'] ?? 0 }}</div>
                <div class="stat-label" style="font-size:.72rem;">Karachi WH</div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-2">
        <a href="{{ route('orders.index') }}?status=last_mile_delivery" class="text-decoration-none">
            <div class="stat-card stat-primary text-center">
                <div class="stat-icon mx-auto"><i class="bi bi-truck-fill"></i></div>
                <div class="stat-value" style="font-size:1.5rem;">{{ $stats['last_mile'] ?? 0 }}</div>
                <div class="stat-label" style="font-size:.72rem;">Last Mile</div>
            </div>
        </a>
    </div>
    <div class="col-6 col-md-2">
        <a href="{{ route('orders.index') }}?status=delivered" class="text-decoration-none">
            <div class="stat-card stat-success text-center">
                <div class="stat-icon mx-auto"><i class="bi bi-check-circle-fill"></i></div>
                <div class="stat-value" style="font-size:1.5rem;">{{ $stats['delivered'] ?? 0 }}</div>
                <div class="stat-label" style="font-size:.72rem;">Delivered</div>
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
                           placeholder="Order number, customer, China tracking..." value="{{ request('search') }}">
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
                    <option value="karachi_warehouse" {{ request('status')==='karachi_warehouse'?'selected':'' }}>Karachi Warehouse</option>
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
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Order #</th>
                    <th>Customer</th>
                    <th>Type</th>
                    <th>Items</th>
                    <th>Weight</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Invoice</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            @forelse($orders as $order)
            <tr>
                <td>
                    <div class="fw-600" style="font-size:.85rem;">{{ $order->order_number }}</div>
                    <div style="font-size:.72rem;color:var(--crm-muted);">{{ $order->created_at->format('d M Y') }}</div>
                </td>
                <td>
                    <div class="fw-600" style="font-size:.83rem;">{{ $order->customer->name }}</div>
                    <div style="font-size:.72rem;color:var(--crm-muted);">{{ $order->customer->mobile }}</div>
                </td>
                <td>
                    <span class="badge" style="background:rgba(26,86,219,.1);color:var(--crm-primary);">
                        {{ $order->type_icon }} {{ ucfirst($order->shipment_type) }}
                    </span>
                </td>
                <td>
                    <div style="font-size:.82rem;font-weight:600;">{{ $order->items->count() }} items</div>
                    @foreach($order->items->take(2) as $item)
                    <div style="font-size:.72rem;color:var(--crm-muted);">{{ $item->china_tracking_number ?? 'No CN' }}</div>
                    @endforeach
                </td>
                <td style="font-size:.83rem;">
                    <div class="fw-600">{{ number_format($order->total_weight_kg, 2) }} kg</div>
                </td>
                <td class="fw-600" style="color:var(--crm-primary);">
                    PKR {{ number_format($order->total_amount) }}
                </td>
                <td>
                    <span class="badge bg-{{ $order->status_color }}" style="cursor:pointer;"
                          onclick="openStatusModal({{ $order->id }}, '{{ $order->status }}')">
                        {{ $order->status_label }}
                    </span>
                </td>
                <td>
                    @if($order->invoice_id)
                        <a href="{{ route('invoices.show', $order->invoice_id) }}" class="btn btn-sm btn-outline-success">
                            <i class="bi bi-receipt"></i>
                        </a>
                    @elseif($order->canGenerateInvoice())
                        <a href="{{ route('orders.invoice', $order) }}" class="btn btn-sm btn-crm"
                           onclick="return confirm('Generate invoice?')">
                            <i class="bi bi-file-earmark-plus"></i>
                        </a>
                    @else
                        <span style="font-size:.75rem;color:var(--crm-muted);">—</span>
                    @endif
                </td>
                <td>
                    <div class="d-flex gap-1">
                        <a href="{{ route('orders.show', $order) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
                        <a href="{{ route('orders.edit', $order) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="9" class="text-center py-5" style="color:var(--crm-muted);">
                    <i class="bi bi-box-seam" style="font-size:2.5rem;display:block;margin-bottom:10px;color:#cbd5e1;"></i>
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
        <div style="font-size:.82rem;color:var(--crm-muted);">{{ $orders->total() }} orders total</div>
        {{ $orders->withQueryString()->links('pagination::bootstrap-5') }}
    </div>
    @endif
</div>

{{-- Status Modal --}}
<div class="modal fade" id="statusModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:420px;">
        <div class="modal-content" style="border-radius:16px;border:none;box-shadow:0 20px 60px rgba(0,0,0,.15);">
            <div class="modal-header border-0 px-4 pt-4 pb-0">
                <h6 class="modal-title fw-600">Update Order Status</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4 py-3">
                <div class="mb-3">
                    <label class="form-label fw-600">New Status</label>
                    <select id="newStatus" class="form-select">
                        <option value="pending">Pending</option>
                        <option value="china_warehouse">China Warehouse</option>
                        <option value="tracking_generated">Tracking Generated</option>
                        <option value="in_transit">In Transit</option>
                        <option value="customs_clearance">Customs Clearance</option>
                        <option value="karachi_warehouse">Karachi Warehouse</option>
                        <option value="last_mile_delivery">Last Mile Delivery</option>
                        <option value="delivered">Delivered</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-600">Location</label>
                    <input type="text" id="statusLocation" class="form-control" placeholder="Optional">
                </div>
                <div>
                    <label class="form-label fw-600">Notes</label>
                    <textarea id="statusNotes" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pt-0 pb-4">
                <button class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-crm" id="saveStatus">Update</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
let currentOrderId = null;
function openStatusModal(id, current) {
    currentOrderId = id;
    document.getElementById('newStatus').value = current;
    document.getElementById('statusNotes').value = '';
    document.getElementById('statusLocation').value = '';
    new bootstrap.Modal(document.getElementById('statusModal')).show();
}
document.getElementById('saveStatus').addEventListener('click', function() {
    this.disabled = true;
    this.textContent = 'Saving...';
    const btn = this;
    $.ajax({
        url: '/orders/' + currentOrderId + '/status',
        method: 'PATCH',
        data: {
            status: document.getElementById('newStatus').value,
            notes: document.getElementById('statusNotes').value,
            location: document.getElementById('statusLocation').value,
        },
        success: () => location.reload(),
        error: () => { btn.disabled = false; btn.textContent = 'Update'; alert('Error!'); }
    });
});
</script>
@endpush
