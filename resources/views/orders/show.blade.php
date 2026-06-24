@extends('layouts.app')
@section('title', $order->order_number)
@section('content')

<div class="page-header">
    <div>
        <div class="d-flex align-items-center gap-3">
            <h1 class="page-title mb-0">{{ $order->order_number }}</h1>
            <span class="badge bg-{{ $order->status_color }} fs-6">{{ $order->status_label }}</span>
            <span class="badge" style="background:rgba(26,86,219,.1);color:var(--crm-primary);">{{ $order->type_icon }} {{ ucfirst($order->shipment_type) }}</span>
        </div>
        <p class="page-subtitle">{{ $order->customer->name }} • {{ $order->created_at->format('d M Y') }}</p>
    </div>
    <div class="d-flex gap-2">
        @if($order->canGenerateInvoice())
        <a href="{{ route('orders.invoice', $order) }}" class="btn btn-success btn-sm"
           onclick="return confirm('Generate auto invoice from this order?')">
            <i class="bi bi-file-earmark-plus me-1"></i>Generate Invoice
        </a>
        @elseif($order->invoice_id)
        <a href="{{ route('invoices.show', $order->invoice_id) }}" class="btn btn-outline-success btn-sm">
            <i class="bi bi-receipt me-1"></i>View Invoice
        </a>
        @endif
        <a href="{{ route('orders.edit', $order) }}" class="btn btn-crm btn-sm">
            <i class="bi bi-pencil me-1"></i>Edit Order
        </a>
    </div>
</div>

{{-- Progress Tracker --}}
<div class="card mb-4">
    <div class="card-body px-4 py-4">
        @php
        $steps = [
            ['pending','Booked','clock'],
            ['china_warehouse','China Warehouse','building'],
            ['in_transit','In Transit','airplane'],
            ['customs','Customs','shield-check'],
            ['karachi_warehouse','Karachi Warehouse','house'],
            ['out_for_delivery','Out for Delivery','truck'],
            ['delivered','Delivered','check-circle'],
        ];
        $currentStep = $order->status_step;
        @endphp
        <div class="track-steps">
            @foreach($steps as $i => [$key,$label,$icon])
            @php $stepNum = $i+1; $done = $stepNum < $currentStep; $active = $stepNum === $currentStep; @endphp
            <div class="track-step {{ $done?'done':($active?'active':'') }}">
                <div class="track-step-icon">
                    @if($done)<i class="bi bi-check-lg"></i>
                    @else<i class="bi bi-{{ $icon }}"></i>@endif
                </div>
                <div class="track-step-label d-none d-md-block">{{ $label }}</div>
            </div>
            @endforeach
        </div>
    </div>
</div>

{{-- Key Dates --}}
@if($order->china_received_date || $order->karachi_received_date || $order->departure_date)
<div class="card mb-4">
    <div class="card-body px-4 py-3">
        <div class="row g-3 text-center">
            @foreach([
                ['📦 Order Created', $order->order_date ?? $order->created_at],
                ['🏭 China Received', $order->china_received_date],
                ['✈ Departed', $order->departure_date],
                ['🏢 Karachi Arrived', $order->karachi_received_date],
                ['✅ Delivered', $order->delivery_date],
            ] as [$label,$date])
            <div class="col">
                <div style="font-size:.72rem;color:var(--crm-muted);">{{ $label }}</div>
                <div class="fw-600" style="font-size:.85rem;">
                    {{ $date ? \Carbon\Carbon::parse($date)->format('d M Y') : '—' }}
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>
@endif

<div class="row g-4">
<div class="col-lg-8">

    {{-- Items Table --}}
    <div class="card mb-4">
        <div class="card-header py-3 px-4 d-flex justify-content-between align-items-center">
            <h6 class="mb-0 fw-600">📦 Goods & Tracking Numbers ({{ $order->items->count() }} items)</h6>
            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#addItemModal">
                <i class="bi bi-plus me-1"></i>Add Item
            </button>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0" style="font-size:.83rem;">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>CN Tracking</th>
                            <th>Speedaf Tracking</th>
                            <th>Weight</th>
                            <th>CBM</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach($order->items as $item)
                    <tr>
                        <td>
                            <div class="fw-600">{{ $item->product_name }}</div>
                            @if($item->notes)<div style="font-size:.72rem;color:var(--crm-muted);">{{ $item->notes }}</div>@endif
                        </td>
                        <td>
                            @if($item->china_tracking_number)
                            <code style="font-size:.78rem;background:#f1f5f9;padding:2px 6px;border-radius:4px;">{{ $item->china_tracking_number }}</code>
                            @else<span style="color:var(--crm-muted);">—</span>@endif
                        </td>
                        <td>
                            @if($item->speedaf_tracking_number)
                            <code style="font-size:.78rem;background:#eff6ff;color:var(--crm-primary);padding:2px 6px;border-radius:4px;">{{ $item->speedaf_tracking_number }}</code>
                            @else
                            <button class="btn btn-xs btn-outline-primary" style="font-size:.72rem;padding:2px 8px;"
                                    onclick="assignTracking({{ $order->id }}, {{ $item->id }})">
                                <i class="bi bi-plus me-1"></i>Assign
                            </button>
                            @endif
                        </td>
                        <td>{{ $item->weight_kg }} kg</td>
                        <td>{{ $item->cbm ?? '—' }}</td>
                        <td>
                            <span style="font-size:.75rem;">{{ $item->status_label }}</span>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-outline-danger" style="padding:2px 6px;"
                                    onclick="removeItem({{ $order->id }}, {{ $item->id }})">
                                <i class="bi bi-trash" style="font-size:.75rem;"></i>
                            </button>
                        </td>
                    </tr>
                    @endforeach
                    </tbody>
                    <tfoot style="background:#f8fafc;">
                        <tr>
                            <td colspan="3" class="fw-600 px-3">TOTALS</td>
                            <td class="fw-600">{{ $order->total_weight_kg }} kg</td>
                            <td class="fw-600">{{ $order->total_cbm }} m³</td>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    {{-- History Timeline --}}
    <div class="card">
        <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">📋 Order History</h6></div>
        <div class="card-body px-4 py-3">
            @forelse($order->history as $h)
            <div class="d-flex gap-3 mb-3">
                <div style="width:32px;flex-shrink:0;text-align:center;">
                    <div style="width:10px;height:10px;border-radius:50%;background:var(--crm-primary);margin:4px auto;"></div>
                </div>
                <div class="flex-grow-1 pb-2">
                    <div class="fw-600" style="font-size:.83rem;">{{ str_replace('_',' ',ucwords($h->new_status,'_')) }}</div>
                    @if($h->location)<div style="font-size:.78rem;"><i class="bi bi-geo-alt me-1 text-primary"></i>{{ $h->location }}</div>@endif
                    @if($h->notes)<div style="font-size:.78rem;color:var(--crm-muted);">{{ $h->notes }}</div>@endif
                    <div style="font-size:.72rem;color:var(--crm-muted);">{{ $h->changedBy?->name }} • {{ \Carbon\Carbon::parse($h->created_at)->format('d M Y, H:i') }}</div>
                </div>
            </div>
            @empty
            <div style="color:var(--crm-muted);font-size:.85rem;">No history yet</div>
            @endforelse
        </div>
    </div>

</div>

<div class="col-lg-4">
    {{-- Order Summary --}}
    <div class="card mb-4">
        <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">💰 Charges Breakdown</h6></div>
        <div class="card-body px-4 py-3">
            @foreach([
                ['Rate per KG', 'PKR '.number_format($order->rate_per_kg)],
                ['Total Weight', number_format($order->total_weight_kg,2).' kg'],
                ['Freight Amount', 'PKR '.number_format($order->freight_amount)],
                ['Customs', 'PKR '.number_format($order->customs_charges)],
                ['Handling', 'PKR '.number_format($order->handling_charges)],
                ['Delivery', 'PKR '.number_format($order->delivery_charges)],
            ] as [$l,$v])
            <div class="d-flex justify-content-between py-2 border-bottom" style="font-size:.83rem;">
                <span style="color:var(--crm-muted);">{{ $l }}</span>
                <span class="fw-600">{{ $v }}</span>
            </div>
            @endforeach
            @if($order->additional_charges > 0)
            <div class="d-flex justify-content-between py-2 border-bottom" style="font-size:.83rem;">
                <span style="color:var(--crm-muted);">{{ $order->additional_charges_note ?? 'Additional' }}</span>
                <span class="fw-600">PKR {{ number_format($order->additional_charges) }}</span>
            </div>
            @endif
            <div class="d-flex justify-content-between py-3" style="font-size:1rem;">
                <span class="fw-700">TOTAL</span>
                <span class="fw-700" style="color:var(--crm-primary);">PKR {{ number_format($order->total_amount) }}</span>
            </div>

            @if($order->canGenerateInvoice())
            <a href="{{ route('orders.invoice', $order) }}" class="btn btn-success w-100"
               onclick="return confirm('Generate auto invoice?')">
                <i class="bi bi-file-earmark-plus me-2"></i>Generate Invoice Now
            </a>
            @elseif($order->invoice_id)
            <a href="{{ route('invoices.show', $order->invoice_id) }}" class="btn btn-outline-success w-100">
                <i class="bi bi-receipt me-2"></i>View Invoice
            </a>
            @else
            <div class="alert alert-info mt-2" style="font-size:.8rem;border-radius:8px;">
                <i class="bi bi-info-circle me-1"></i>
                Invoice can be generated when order reaches <strong>Karachi Warehouse</strong>.
            </div>
            @endif
        </div>
    </div>

    {{-- Quick Status Update --}}
    <div class="card mb-4">
        <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">🔄 Update Status</h6></div>
        <div class="card-body px-4 py-3">
            <select id="qs" class="form-select form-select-sm mb-2">
                @foreach(['pending'=>'Pending','china_warehouse'=>'🏭 China Warehouse','in_transit'=>'✈ In Transit','customs'=>'🛃 Customs','karachi_warehouse'=>'🏢 Karachi Warehouse','out_for_delivery'=>'🚚 Out for Delivery','delivered'=>'✅ Delivered','cancelled'=>'❌ Cancelled'] as $v=>$l)
                <option value="{{ $v }}" {{ $order->status===$v?'selected':'' }}>{{ $l }}</option>
                @endforeach
            </select>
            <input type="text" id="qloc" class="form-control form-control-sm mb-2" placeholder="Location (optional)">
            <textarea id="qn" class="form-control form-control-sm mb-2" rows="2" placeholder="Notes..."></textarea>
            <button class="btn btn-crm btn-sm w-100" onclick="quickStatus()">Update Status</button>
        </div>
    </div>

    {{-- Customer Info --}}
    <div class="card">
        <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">👤 Customer</h6></div>
        <div class="card-body px-4 py-3">
            <div class="d-flex align-items-center gap-3 mb-3">
                <img src="https://ui-avatars.com/api/?name={{ urlencode($order->customer->name) }}&background=1a56db&color=fff&size=40" style="width:40px;height:40px;border-radius:10px;">
                <div>
                    <a href="{{ route('customers.show', $order->customer) }}" class="fw-600 text-decoration-none">{{ $order->customer->name }}</a>
                    <div style="font-size:.75rem;color:var(--crm-muted);">{{ $order->customer->mobile }}</div>
                </div>
            </div>
            @if($order->customer->whatsapp)
            <a href="https://wa.me/{{ preg_replace('/\D/','',$order->customer->whatsapp) }}" target="_blank"
               class="btn btn-sm w-100" style="background:#25d366;color:#fff;border:none;">
                <i class="bi bi-whatsapp me-1"></i>WhatsApp
            </a>
            @endif
        </div>
    </div>
</div>
</div>

{{-- Add Item Modal --}}
<div class="modal fade" id="addItemModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:500px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header border-0 px-4 pt-4 pb-0">
                <h6 class="modal-title fw-600">Add New Item / Tracking</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4 py-3">
                <div class="mb-3"><label class="form-label fw-600">Product Name <span class="text-danger">*</span></label><input type="text" id="ni_product" class="form-control" placeholder="e.g. Mobile Cases"></div>
                <div class="mb-3"><label class="form-label fw-600">China Tracking Number</label><input type="text" id="ni_cn_tracking" class="form-control" placeholder="CN tracking number"></div>
                <div class="row g-2 mb-3">
                    <div class="col-6"><label class="form-label fw-600">Quantity</label><input type="number" id="ni_qty" class="form-control" value="1" min="1"></div>
                    <div class="col-6"><label class="form-label fw-600">Weight (kg)</label><input type="number" id="ni_weight" class="form-control" value="0" min="0" step="0.01"></div>
                </div>
                <div class="mb-3"><label class="form-label fw-600">Notes</label><textarea id="ni_notes" class="form-control" rows="2"></textarea></div>
            </div>
            <div class="modal-footer border-0 px-4 pt-0 pb-4">
                <button class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-crm" onclick="addItem()">Add Item</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function quickStatus() {
    $.ajax({
        url: '/orders/{{ $order->id }}/status',
        method: 'PATCH',
        data: { status: document.getElementById('qs').value, location: document.getElementById('qloc').value, notes: document.getElementById('qn').value },
        success: () => location.reload(),
        error: () => alert('Failed!')
    });
}

function addItem() {
    const data = {
        product_name: document.getElementById('ni_product').value,
        china_tracking_number: document.getElementById('ni_cn_tracking').value,
        quantity: document.getElementById('ni_qty').value,
        weight_kg: document.getElementById('ni_weight').value,
        notes: document.getElementById('ni_notes').value,
    };
    if (!data.product_name) { alert('Product name required!'); return; }
    $.ajax({
        url: '/orders/{{ $order->id }}/items',
        method: 'POST',
        data: data,
        success: () => location.reload(),
        error: () => alert('Failed to add item!')
    });
}

function assignTracking(orderId, itemId) {
    const tracking = prompt('Enter Speedaf tracking number or type AUTO:');
    if (!tracking) return;
    $.ajax({
        url: `/orders/${orderId}/items/${itemId}/tracking`,
        method: 'PATCH',
        data: { speedaf_tracking_number: tracking },
        success: () => location.reload(),
        error: () => alert('Failed!')
    });
}

function removeItem(orderId, itemId) {
    if (!confirm('Remove this item?')) return;
    $.ajax({
        url: `/orders/${orderId}/items/${itemId}`,
        method: 'DELETE',
        success: () => location.reload(),
        error: () => alert('Failed!')
    });
}
</script>
@endpush
