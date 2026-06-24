@extends('layouts.app')
@section('title', $order->order_number)
@section('content')

<div class="page-header">
    <div>
        <div class="d-flex align-items-center gap-3 flex-wrap">
            <h1 class="page-title mb-0">{{ $order->order_number }}</h1>
            <span class="badge bg-{{ $order->status_color }} fs-6">{{ $order->status_label }}</span>
            <span class="badge" style="background:rgba(26,86,219,.1);color:var(--crm-primary);">{{ $order->type_icon }} {{ ucfirst($order->shipment_type) }}</span>
            @if($order->payment_received)<span class="badge bg-success">💰 Payment Received</span>@endif
        </div>
        <p class="page-subtitle">{{ $order->customer->name }} • {{ $order->created_at->format('d M Y') }}</p>
    </div>
    <div class="d-flex gap-2">
        @if($order->canGenerateInvoice())
        <a href="{{ route('orders.invoice', $order) }}" class="btn btn-success btn-sm" onclick="return confirm('Generate auto invoice?')"><i class="bi bi-file-earmark-plus me-1"></i>Generate Invoice</a>
        @elseif($order->invoice_id)
        <a href="{{ route('invoices.show', $order->invoice_id) }}" class="btn btn-outline-success btn-sm"><i class="bi bi-receipt me-1"></i>View Invoice</a>
        @endif
        @if($order->status === 'pending')
        <a href="{{ route('orders.china.form', $order) }}" class="btn btn-warning btn-sm">
            <i class="bi bi-building me-1"></i>🏭 Receive at China WH
        </a>
        @endif
        <a href="{{ route('orders.edit', $order) }}" class="btn btn-crm btn-sm"><i class="bi bi-pencil me-1"></i>Edit</a>
    </div>
</div>

{{-- 8-STEP TRACKER --}}
<div class="card mb-4">
    <div class="card-body px-4 py-4">
        @php
        $steps = [
            ['pending','📋','Booked'],
            ['china_warehouse','🏭','China\nWarehouse'],
            ['tracking_generated','🏷️','Tracking\nGenerated'],
            ['in_transit','✈️','Cargo\nDeparted'],
            ['customs_clearance','🛃','Customs'],
            ['karachi_warehouse','🏢','Karachi\nWarehouse'],
            ['last_mile_delivery','🚚','Last Mile\nDelivery'],
            ['delivered','✅','Delivered'],
        ];
        $currentStep = $order->status_step;
        @endphp
        <div style="display:flex;align-items:flex-start;overflow-x:auto;padding-bottom:4px;">
            @foreach($steps as $i => [$key,$emoji,$label])
            @php $stepNum=$i+1; $done=$stepNum<$currentStep; $active=$stepNum===$currentStep; @endphp
            <div style="flex:1;min-width:75px;text-align:center;position:relative;">
                @if($i>0)<div style="position:absolute;top:18px;left:0;right:50%;height:3px;background:{{ $done?'var(--crm-primary)':'#e2e8f0' }};z-index:0;"></div>@endif
                @if($i<count($steps)-1)<div style="position:absolute;top:18px;left:50%;right:0;height:3px;background:{{ $done?'var(--crm-primary)':'#e2e8f0' }};z-index:0;"></div>@endif
                <div style="width:38px;height:38px;border-radius:50%;margin:0 auto 6px;display:flex;align-items:center;justify-content:center;position:relative;z-index:1;border:3px solid {{ $done?'var(--crm-primary)':($active?'var(--crm-primary)':'#e2e8f0') }};background:{{ $done?'var(--crm-primary)':'#fff' }};">
                    @if($done)<span style="color:#fff;font-weight:700;">✓</span>
                    @else<span style="font-size:.85rem;{{ $active?'':'filter:grayscale(1);opacity:.5;' }}">{{ $emoji }}</span>@endif
                </div>
                <div style="font-size:.62rem;font-weight:{{ $active?700:500 }};color:{{ $active?'var(--crm-primary)':($done?'#475569':'#94a3b8') }};white-space:pre-line;line-height:1.3;">{{ $label }}</div>
            </div>
            @endforeach
        </div>
    </div>
</div>

{{-- Key Dates --}}
<div class="card mb-4">
    <div class="card-body px-4 py-3">
        <div class="row g-2 text-center">
            @foreach([['Order Date',$order->order_date??$order->created_at,'📋'],['China Received',$order->china_received_date,'🏭'],['Cargo Departed',$order->departure_date,'✈️'],['Customs',$order->customs_clearance_date??null,'🛃'],['Karachi Arrived',$order->karachi_received_date,'🏢'],['Delivered',$order->delivery_date,'✅']] as [$lbl,$date,$ico])
            <div class="col-4 col-md-2">
                <div style="font-size:1.2rem;">{{ $ico }}</div>
                <div style="font-size:.62rem;color:var(--crm-muted);">{{ $lbl }}</div>
                <div class="fw-600" style="font-size:.72rem;">{{ $date?\Carbon\Carbon::parse($date)->format('d M Y'):'—' }}</div>
            </div>
            @endforeach
        </div>
        @if($order->flight_number || $order->tcs_tracking_number)
        <hr class="my-2">
        <div class="d-flex flex-wrap gap-4 justify-content-center" style="font-size:.83rem;">
            @if($order->flight_number)<div><span style="color:var(--crm-muted);">✈️ Flight: </span><strong>{{ $order->flight_number }}</strong></div>@endif
            @if($order->tcs_tracking_number)<div><span style="color:var(--crm-muted);">🚚 {{ $order->local_courier??'TCS' }}: </span><strong style="color:var(--crm-primary);">{{ $order->tcs_tracking_number }}</strong></div>@endif
        </div>
        @endif
    </div>
</div>

<div class="row g-4">
<div class="col-lg-8">

    {{-- Items --}}
    <div class="card mb-4">
        <div class="card-header py-3 px-4 d-flex justify-content-between">
            <h6 class="mb-0 fw-600">📦 Items & Tracking ({{ $order->items->count() }})</h6>
            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#addItemModal"><i class="bi bi-plus me-1"></i>Add Item</button>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0" style="font-size:.82rem;">
                    <thead><tr><th>Product</th><th>CN Tracking</th><th>Speedaf Tracking</th><th>Wt</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    @foreach($order->items as $item)
                    <tr>
                        <td><div class="fw-600">{{ $item->product_name }}</div><div style="font-size:.72rem;color:var(--crm-muted);">Qty: {{ $item->quantity }}</div></td>
                        <td>@if($item->china_tracking_number)<code style="background:#f1f5f9;padding:2px 6px;border-radius:4px;font-size:.75rem;">{{ $item->china_tracking_number }}</code>@else<span class="text-muted">—</span>@endif</td>
                        <td>
                            @if($item->speedaf_tracking_number)
                            <code style="background:#eff6ff;color:var(--crm-primary);padding:2px 6px;border-radius:4px;font-size:.75rem;">{{ $item->speedaf_tracking_number }}</code>
                            @else
                            <div class="d-flex gap-1">
                                <input type="text" id="trk-{{ $item->id }}" class="form-control form-control-sm" placeholder="Tracking #" style="width:110px;">
                                <button class="btn btn-sm btn-outline-primary py-0 px-1" style="font-size:.72rem;" onclick="assignTracking({{ $order->id }},{{ $item->id }})">Set</button>
                                <button class="btn btn-sm btn-primary py-0 px-1" style="font-size:.72rem;" onclick="assignAutoTracking({{ $order->id }},{{ $item->id }})">AUTO</button>
                            </div>
                            @endif
                        </td>
                        <td>{{ $item->weight_kg }} kg</td>
                        <td><span style="font-size:.72rem;">{{ $item->status_label }}</span></td>
                        <td><button class="btn btn-sm btn-outline-danger py-0 px-1" onclick="removeItem({{ $order->id }},{{ $item->id }})"><i class="bi bi-trash" style="font-size:.72rem;"></i></button></td>
                    </tr>
                    @endforeach
                    </tbody>
                    <tfoot style="background:#f8fafc;"><tr><td colspan="3" class="fw-600 px-3 py-2">TOTAL WEIGHT</td><td class="fw-600 py-2">{{ number_format($order->total_weight_kg,2) }} kg</td><td colspan="2"></td></tr></tfoot>
                </table>
            </div>
        </div>
    </div>

    {{-- History --}}
    <div class="card">
        <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">📋 Complete Shipment Journey</h6></div>
        <div class="card-body px-4 py-4">
            @forelse($order->history as $h)
            <div class="d-flex gap-3" style="margin-bottom:{{ !$loop->last?'16px':'0' }};">
                <div style="width:32px;flex-shrink:0;text-align:center;position:relative;">
                    <div style="width:12px;height:12px;border-radius:50%;margin:4px auto;background:{{ in_array($h->new_status,['delivered','karachi_warehouse'])?'#10b981':($h->new_status==='cancelled'?'#ef4444':'var(--crm-primary)') }};position:relative;z-index:1;"></div>
                    @if(!$loop->last)<div style="position:absolute;top:20px;bottom:-16px;left:50%;width:2px;background:#e2e8f0;transform:translateX(-50%);"></div>@endif
                </div>
                <div class="flex-grow-1 pb-2">
                    <div class="fw-600" style="font-size:.85rem;">{{ str_replace('_',' ',ucwords($h->new_status??'','_')) }}
                        @if($h->old_status && $h->old_status !== $h->new_status)<span style="font-size:.72rem;color:var(--crm-muted);font-weight:400;"> ← {{ str_replace('_',' ',ucwords($h->old_status??'','_')) }}</span>@endif
                    </div>
                    @if($h->location)<div style="font-size:.78rem;margin-top:2px;"><i class="bi bi-geo-alt me-1 text-primary"></i>{{ $h->location }}</div>@endif
                    @if($h->tracking_number)<div style="font-size:.78rem;margin-top:2px;"><i class="bi bi-tag me-1 text-info"></i>{{ $h->courier_name??'' }} Tracking: <strong>{{ $h->tracking_number }}</strong></div>@endif
                    @if($h->notes)<div style="font-size:.78rem;color:var(--crm-muted);margin-top:2px;">{{ $h->notes }}</div>@endif
                    <div style="font-size:.72rem;color:#94a3b8;margin-top:3px;">{{ $h->changedBy?->name??'System' }} • {{ \Carbon\Carbon::parse($h->created_at)->format('d M Y, h:i A') }}</div>
                </div>
            </div>
            @empty
            <div style="color:var(--crm-muted);text-align:center;">No history yet</div>
            @endforelse
        </div>
    </div>
</div>

<div class="col-lg-4">

    {{-- Status Update Panel --}}
    <div class="card mb-4" style="border:2px solid var(--crm-primary);">
        <div class="card-header py-3 px-4" style="background:var(--crm-primary);"><h6 class="mb-0 fw-600 text-white">🔄 Update Status</h6></div>
        <div class="card-body px-4 py-4">
            <div class="text-center mb-3 p-3 rounded-3" style="background:#f8fafc;">
                <div class="fw-600" style="font-size:.9rem;">{{ $order->status_label }}</div>
                <div style="font-size:.72rem;color:var(--crm-muted);">Current Status</div>
            </div>
            <div class="mb-3">
                <label class="form-label fw-600" style="font-size:.82rem;">New Status</label>
                <select id="newStatus" class="form-select form-select-sm" onchange="toggleFields()">
                    <option value="pending">⏳ Pending</option>
                    <option value="china_warehouse">🏭 Received in China Warehouse</option>
                    <option value="tracking_generated">🏷️ Tracking Number Generated</option>
                    <option value="in_transit">✈️ Cargo Flight Departed</option>
                    <option value="customs_clearance">🛃 Customs Clearance</option>
                    <option value="karachi_warehouse">🏢 Arrived Karachi Warehouse</option>
                    <option value="last_mile_delivery">🚚 Last Mile Delivery</option>
                    <option value="delivered">✅ Delivered</option>
                    <option value="cancelled">❌ Cancelled</option>
                </select>
            </div>
            <div id="flightField" class="mb-3 d-none">
                <label class="form-label fw-600" style="font-size:.82rem;">✈️ Flight Number</label>
                <input type="text" id="flightNum" class="form-control form-control-sm" placeholder="e.g. PK-301">
            </div>
            <div id="tcsField" class="mb-3 d-none">
                <label class="form-label fw-600" style="font-size:.82rem;">🚚 Courier Tracking # <span class="text-danger">*</span></label>
                <input type="text" id="tcsNum" class="form-control form-control-sm mb-1" placeholder="TCS tracking number">
                <select id="courierSel" class="form-select form-select-sm">
                    <option>TCS</option><option>Leopards</option><option>Trax</option><option>Rider</option><option>Swyft</option><option>Other</option>
                </select>
                @if(!$order->payment_received)
                <div class="mt-2 p-2 rounded" style="background:#fef3c7;border:1px solid #fcd34d;font-size:.75rem;color:#92400e;">
                    ⚠️ Payment required first. <a href="#" onclick="markPayment(event)" class="fw-600" style="color:#92400e;">Mark Received</a>
                </div>
                @endif
            </div>
            <div class="mb-3">
                <label class="form-label fw-600" style="font-size:.82rem;">📍 Location</label>
                <input type="text" id="statusLoc" class="form-control form-control-sm" placeholder="e.g. Karachi Port">
            </div>
            <div class="mb-3">
                <label class="form-label fw-600" style="font-size:.82rem;">📝 Notes</label>
                <textarea id="statusNotes" class="form-control form-control-sm" rows="2"></textarea>
            </div>
            <button class="btn btn-crm w-100" id="updateBtn" onclick="submitUpdate()">Update Status</button>
            <div id="statusErr" class="alert alert-danger mt-2 d-none" style="font-size:.8rem;border-radius:8px;padding:8px 12px;"></div>
        </div>
    </div>

    {{-- Payment --}}
    @if(!$order->payment_received && in_array($order->status,['karachi_warehouse']))
    <div class="card mb-4" style="border:2px solid #f59e0b;">
        <div class="card-header py-3 px-4" style="background:#f59e0b;"><h6 class="mb-0 fw-600 text-white">💰 Collect Payment</h6></div>
        <div class="card-body px-4 py-3">
            <p style="font-size:.83rem;">Receive payment to enable Last Mile Delivery.</p>
            <textarea id="payNotes" class="form-control form-control-sm mb-2" rows="2" placeholder="Payment notes..."></textarea>
            <button class="btn btn-warning w-100 fw-600" onclick="markPayment(event)"><i class="bi bi-cash-coin me-1"></i>Mark Payment Received</button>
        </div>
    </div>
    @elseif($order->payment_received)
    <div class="card mb-4" style="border:2px solid #10b981;">
        <div class="card-body px-4 py-3 text-center">
            <div style="font-size:1.5rem;">💰</div>
            <div class="fw-600 text-success">Payment Received</div>
            @if($order->payment_received_at)<div style="font-size:.75rem;color:var(--crm-muted);">{{ $order->payment_received_at->format('d M Y, H:i') }}</div>@endif
        </div>
    </div>
    @endif

    {{-- Charges --}}
    <div class="card mb-4">
        <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">💰 Charges</h6></div>
        <div class="card-body px-4 py-3">
            @foreach([['Rate/kg','PKR '.number_format($order->rate_per_kg)],['Weight',number_format($order->total_weight_kg,2).' kg'],['Freight','PKR '.number_format($order->freight_amount)],['Customs','PKR '.number_format($order->customs_charges)],['Handling','PKR '.number_format($order->handling_charges)],['Delivery','PKR '.number_format($order->delivery_charges)]] as [$l,$v])
            <div class="d-flex justify-content-between py-2 border-bottom" style="font-size:.82rem;"><span style="color:var(--crm-muted);">{{ $l }}</span><span class="fw-600">{{ $v }}</span></div>
            @endforeach
            <div class="d-flex justify-content-between py-3"><span class="fw-700">TOTAL</span><span class="fw-700" style="color:var(--crm-primary);font-size:1.1rem;">PKR {{ number_format($order->total_amount) }}</span></div>
            @if($order->canGenerateInvoice())
            <a href="{{ route('orders.invoice',$order) }}" class="btn btn-success w-100" onclick="return confirm('Generate invoice?')"><i class="bi bi-file-earmark-plus me-2"></i>Generate Invoice</a>
            @elseif($order->invoice_id)
            <a href="{{ route('invoices.show',$order->invoice_id) }}" class="btn btn-outline-success w-100"><i class="bi bi-receipt me-2"></i>View Invoice</a>
            @endif
        </div>
    </div>

    {{-- Customer --}}
    <div class="card">
        <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">👤 Customer</h6></div>
        <div class="card-body px-4 py-3">
            <div class="d-flex align-items-center gap-3 mb-3">
                <img src="https://ui-avatars.com/api/?name={{ urlencode($order->customer->name) }}&background=1a56db&color=fff&size=40" style="width:40px;height:40px;border-radius:10px;">
                <div><a href="{{ route('customers.show',$order->customer) }}" class="fw-600 text-decoration-none">{{ $order->customer->name }}</a><div style="font-size:.75rem;color:var(--crm-muted);">{{ $order->customer->mobile }}</div></div>
            </div>
            @if($order->customer->whatsapp)
            <a href="https://wa.me/{{ preg_replace('/\D/','',$order->customer->whatsapp) }}" target="_blank" class="btn btn-sm w-100" style="background:#25d366;color:#fff;border:none;"><i class="bi bi-whatsapp me-1"></i>WhatsApp</a>
            @endif
        </div>
    </div>
</div>
</div>

{{-- Add Item Modal --}}
<div class="modal fade" id="addItemModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:460px;">
        <div class="modal-content" style="border-radius:16px;border:none;box-shadow:0 20px 60px rgba(0,0,0,.15);">
            <div class="modal-header border-0 px-4 pt-4 pb-0"><h6 class="modal-title fw-600">Add Item</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body px-4 py-3">
                <div class="mb-3"><label class="form-label fw-600">Product Name <span class="text-danger">*</span></label><input type="text" id="ni_p" class="form-control" placeholder="e.g. Mobile Cases"></div>
                <div class="mb-3"><label class="form-label fw-600">China Tracking #</label><input type="text" id="ni_cn" class="form-control" placeholder="CN tracking number"></div>
                <div class="row g-2 mb-3">
                    <div class="col-4"><label class="form-label fw-600">Qty</label><input type="number" id="ni_q" class="form-control" value="1"></div>
                    <div class="col-4"><label class="form-label fw-600">Weight kg</label><input type="number" id="ni_w" class="form-control" value="0" step="0.01"></div>
                    <div class="col-4"><label class="form-label fw-600">CBM</label><input type="number" id="ni_cbm" class="form-control" value="0" step="0.001"></div>
                </div>
                <div><label class="form-label fw-600">Notes</label><textarea id="ni_n" class="form-control" rows="2"></textarea></div>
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
function toggleFields() {
    const s = document.getElementById('newStatus').value;
    document.getElementById('flightField').classList.toggle('d-none', s !== 'in_transit');
    document.getElementById('tcsField').classList.toggle('d-none', s !== 'last_mile_delivery');
}

function submitUpdate() {
    const btn = document.getElementById('updateBtn');
    const err = document.getElementById('statusErr');
    err.classList.add('d-none');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Updating...';
    $.ajax({
        url: '/orders/{{ $order->id }}/status',
        method: 'PATCH',
        data: {
            status: document.getElementById('newStatus').value,
            notes:  document.getElementById('statusNotes').value,
            location: document.getElementById('statusLoc').value,
            flight_number: document.getElementById('flightNum')?.value||'',
            tcs_tracking_number: document.getElementById('tcsNum')?.value||'',
            local_courier: document.getElementById('courierSel')?.value||'TCS',
        },
        success: () => location.reload(),
        error: (xhr) => {
            err.textContent = xhr.responseJSON?.error || 'Failed!';
            err.classList.remove('d-none');
            btn.disabled = false;
            btn.innerHTML = 'Update Status';
        }
    });
}

function assignTracking(oid, iid) {
    const t = document.getElementById('trk-'+iid).value.trim();
    if (!t) { alert('Enter tracking number!'); return; }
    doAssign(oid, iid, t);
}
function assignAutoTracking(oid, iid) {
    if (!confirm('Auto-generate Speedaf tracking?')) return;
    doAssign(oid, iid, 'AUTO');
}
function doAssign(oid, iid, t) {
    $.ajax({
        url: `/orders/${oid}/items/${iid}/tracking`,
        method: 'PATCH',
        data: { speedaf_tracking_number: t },
        success: (r) => { alert(r.all_have_tracking ? `✅ ${r.tracking}\nAll items tracked! Status: ${r.new_status}` : `✅ ${r.tracking}`); location.reload(); },
        error: () => alert('Failed!')
    });
}

function markPayment(e) {
    e.preventDefault();
    if (!confirm('Mark payment received?')) return;
    $.ajax({
        url: '/orders/{{ $order->id }}/payment',
        method: 'POST',
        data: { payment_notes: document.getElementById('payNotes')?.value||'' },
        success: (r) => { alert('✅ ' + r.message); location.reload(); },
        error: () => alert('Failed!')
    });
}

function addItem() {
    const p = document.getElementById('ni_p').value.trim();
    if (!p) { alert('Product name required!'); return; }
    $.ajax({
        url: '/orders/{{ $order->id }}/items',
        method: 'POST',
        data: { product_name:p, china_tracking_number:document.getElementById('ni_cn').value, quantity:document.getElementById('ni_q').value, weight_kg:document.getElementById('ni_w').value, cbm:document.getElementById('ni_cbm').value, notes:document.getElementById('ni_n').value },
        success: () => location.reload(),
        error: () => alert('Failed!')
    });
}

function removeItem(oid, iid) {
    if (!confirm('Remove this item?')) return;
    $.ajax({ url:`/orders/${oid}/items/${iid}`, method:'DELETE', success:()=>location.reload(), error:()=>alert('Failed!') });
}

document.getElementById('newStatus').value = '{{ $order->status }}';
toggleFields();
</script>
@endpush
