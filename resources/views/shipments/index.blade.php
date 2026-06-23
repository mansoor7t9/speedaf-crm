{{-- resources/views/shipments/index.blade.php --}}
@extends('layouts.app')
@section('title','Shipments')
@section('content')
<div class="page-header">
    <div><h1 class="page-title">Shipments</h1><p class="page-subtitle">Track all air & sea cargo shipments</p></div>
    <a href="{{ route('shipments.create') }}" class="btn btn-crm"><i class="bi bi-plus-lg me-1"></i>New Shipment</a>
</div>

{{-- Status Filter Pills --}}
<div class="d-flex flex-wrap gap-2 mb-4">
    @foreach([
        '' => ['All','dark'],
        'pending' => ['Pending','secondary'],
        'in_warehouse' => ['In Warehouse','primary'],
        'in_transit' => ['In Transit','info'],
        'customs_clearance' => ['Customs','warning'],
        'out_for_delivery' => ['Out for Delivery','primary'],
        'delivered' => ['Delivered','success'],
        'cancelled' => ['Cancelled','danger'],
    ] as $key => [$label, $color])
    <a href="{{ route('shipments.index') }}?status={{ $key }}&shipment_type={{ request('shipment_type') }}"
       class="btn btn-sm {{ request('status')===$key ? 'btn-'.$color : 'btn-outline-'.$color }}">
       {{ $label }}
    </a>
    @endforeach
</div>

<div class="card mb-4">
    <div class="card-body py-3 px-4">
        <form method="GET" class="row g-2 align-items-end">
            <input type="hidden" name="status" value="{{ request('status') }}">
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="search" class="form-control border-start-0 ps-0" placeholder="Tracking number or customer..." value="{{ request('search') }}">
                </div>
            </div>
            <div class="col-md-2">
                <select name="shipment_type" class="form-select">
                    <option value="">All Types</option>
                    <option value="air" {{ request('shipment_type')=='air'?'selected':'' }}>✈ Air</option>
                    <option value="sea" {{ request('shipment_type')=='sea'?'selected':'' }}>🚢 Sea</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-crm flex-fill">Filter</button>
                <a href="{{ route('shipments.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr>
                <th>Tracking #</th><th>Customer</th><th>Type</th>
                <th>Route</th><th>Weight/CBM</th><th>Cost</th>
                <th>ETA</th><th>Status</th><th>Actions</th>
            </tr></thead>
            <tbody>
            @forelse($shipments as $ship)
            <tr>
                <td><div class="fw-600" style="font-size:.82rem;">{{ $ship->tracking_number }}</div><div style="font-size:.72rem;color:var(--crm-muted);">{{ $ship->created_at->format('d M Y') }}</div></td>
                <td><div class="fw-600" style="font-size:.83rem;">{{ $ship->customer->name }}</div><div style="font-size:.72rem;color:var(--crm-muted);">{{ $ship->customer->mobile }}</div></td>
                <td>
                    @if($ship->shipment_type==='air')
                    <span class="badge" style="background:rgba(26,86,219,.12);color:var(--crm-primary);">✈ Air</span>
                    @else
                    <span class="badge" style="background:rgba(14,165,233,.12);color:var(--crm-secondary);">🚢 Sea</span>
                    @endif
                </td>
                <td style="font-size:.82rem;">{{ $ship->origin_city }}<i class="bi bi-arrow-right mx-1 text-muted"></i>{{ $ship->destination_city }}</td>
                <td style="font-size:.82rem;">
                    @if($ship->weight_kg)<div>{{ $ship->weight_kg }} kg</div>@endif
                    @if($ship->cbm)<div style="color:var(--crm-muted);">{{ $ship->cbm }} m³</div>@endif
                </td>
                <td style="font-size:.83rem;font-weight:600;">PKR {{ number_format($ship->total_cost) }}</td>
                <td style="font-size:.8rem;">
                    @if($ship->estimated_arrival)
                    <div>{{ $ship->estimated_arrival->format('d M') }}</div>
                    <div style="color:{{ $ship->estimated_arrival->isPast() && $ship->status !== 'delivered' ? '#ef4444' : 'var(--crm-muted)' }};font-size:.72rem;">
                        {{ $ship->estimated_arrival->isPast() && $ship->status !== 'delivered' ? '⚠ Overdue' : $ship->estimated_arrival->diffForHumans() }}
                    </div>
                    @else<span style="color:var(--crm-muted);">—</span>@endif
                </td>
                <td>
                    <span class="badge bg-{{ $ship->status_color }}" style="cursor:pointer;" onclick="openShipStatusModal({{ $ship->id }}, '{{ $ship->status }}')">
                        {{ $ship->status_label }}
                    </span>
                </td>
                <td>
                    <div class="d-flex gap-1">
                        <a href="{{ route('shipments.show', $ship) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
                        <a href="{{ route('shipments.edit', $ship) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
                        @if(auth()->user()->isAdmin())
                        <form action="{{ route('shipments.destroy', $ship) }}" method="POST" onsubmit="return confirm('Delete?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                        @endif
                    </div>
                </td>
            </tr>
            @empty
            <tr><td colspan="9" class="text-center py-5" style="color:var(--crm-muted);">
                <i class="bi bi-truck" style="font-size:2.5rem;display:block;margin-bottom:10px;color:#cbd5e1;"></i>No shipments found
            </td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($shipments->hasPages())
    <div class="card-footer bg-white border-top d-flex justify-content-between align-items-center px-4 py-3">
        <div style="font-size:.82rem;color:var(--crm-muted);">Showing {{ $shipments->firstItem() }}–{{ $shipments->lastItem() }} of {{ $shipments->total() }}</div>
        {{ $shipments->withQueryString()->links('pagination::bootstrap-5') }}
    </div>
    @endif
</div>

{{-- Status Update Modal --}}
<div class="modal fade" id="shipStatusModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:420px;">
        <div class="modal-content" style="border-radius:16px;border:none;box-shadow:0 20px 60px rgba(0,0,0,.15);">
            <div class="modal-header border-0 px-4 pt-4 pb-0">
                <h6 class="modal-title fw-600">Update Shipment Status</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4 py-3">
                <div class="mb-3">
                    <label class="form-label fw-600">New Status</label>
                    <select id="shipNewStatus" class="form-select">
                        <option value="pending">Pending</option>
                        <option value="in_warehouse">In Warehouse</option>
                        <option value="in_transit">In Transit</option>
                        <option value="customs_clearance">Customs Clearance</option>
                        <option value="out_for_delivery">Out for Delivery</option>
                        <option value="delivered">Delivered</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-600">Current Location</label>
                    <input type="text" id="shipLocation" class="form-control" placeholder="e.g. Karachi Port, Custom Yard">
                </div>
                <div>
                    <label class="form-label fw-600">Notes</label>
                    <textarea id="shipNotes" class="form-control" rows="2" placeholder="Optional update notes..."></textarea>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pt-0 pb-4">
                <button class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-crm" id="saveShipStatus">Update</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
let currentShipId = null;
function openShipStatusModal(id, current) {
    currentShipId = id;
    document.getElementById('shipNewStatus').value = current;
    document.getElementById('shipNotes').value = '';
    document.getElementById('shipLocation').value = '';
    new bootstrap.Modal(document.getElementById('shipStatusModal')).show();
}
document.getElementById('saveShipStatus').addEventListener('click', function() {
    this.disabled = true; this.textContent = 'Saving...';
    $.ajax({
        url: `/shipments/${currentShipId}/status`,
        method: 'PATCH',
        data: {
            status: document.getElementById('shipNewStatus').value,
            notes: document.getElementById('shipNotes').value,
            location: document.getElementById('shipLocation').value,
        },
        success: () => location.reload(),
        error: () => { this.disabled = false; this.textContent = 'Update'; alert('Error!'); }
    });
});
</script>
@endpush
