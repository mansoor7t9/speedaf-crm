{{-- resources/views/orders/create.blade.php --}}
@extends('layouts.app')
@section('title','New Order')
@section('content')
<div class="page-header">
    <div><h1 class="page-title">New Order</h1><p class="page-subtitle">Create a new shipment order</p></div>
    <a href="{{ route('orders.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<form action="{{ route('orders.store') }}" method="POST" id="orderForm">
@csrf
<div class="row g-4">
<div class="col-lg-8">

    {{-- Order Info --}}
    <div class="card mb-4">
        <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600"><i class="bi bi-box-seam me-2 text-primary"></i>Order Information</h6></div>
        <div class="card-body px-4 py-4">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-600">Customer <span class="text-danger">*</span></label>
                    <select name="customer_id" class="form-select select2" required>
                        <option value="">— Select Customer —</option>
                        @foreach($customers as $c)
                        <option value="{{ $c->id }}">{{ $c->name }} ({{ $c->mobile }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-600">Shipment Type <span class="text-danger">*</span></label>
                    <div class="d-flex gap-2">
                        <label class="flex-fill p-3 border rounded-3 text-center" style="cursor:pointer;" id="lbl-air" onclick="setType('air',this)">
                            <input type="radio" name="shipment_type" value="air" checked style="display:none;">
                            <div style="font-size:1.5rem;">✈</div>
                            <div class="fw-600" style="font-size:.82rem;">Air Cargo</div>
                        </label>
                        <label class="flex-fill p-3 border rounded-3 text-center" style="cursor:pointer;" id="lbl-sea" onclick="setType('sea',this)">
                            <input type="radio" name="shipment_type" value="sea" style="display:none;">
                            <div style="font-size:1.5rem;">🚢</div>
                            <div class="fw-600" style="font-size:.82rem;">Sea Cargo</div>
                        </label>
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-600">Origin City (China)</label>
                    <select name="origin_city" class="form-select select2" required>
                        @foreach(['Guangzhou','Shenzhen','Shanghai','Yiwu','Beijing','Ningbo','Hangzhou','Dongguan','Chengdu','Fuzhou'] as $c)
                        <option>{{ $c }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-600">Destination City</label>
                    <select name="destination_city" class="form-select">
                        @foreach(['Karachi','Lahore','Islamabad','Rawalpindi','Faisalabad','Multan'] as $c)
                        <option>{{ $c }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label fw-600">Cargo Description</label>
                    <textarea name="cargo_description" class="form-control" rows="2" placeholder="Mobile accessories, garments, electronics..."></textarea>
                </div>
                <div class="col-12">
                    <label class="form-label fw-600">Special Instructions</label>
                    <textarea name="special_instructions" class="form-control" rows="2" placeholder="Handle with care, fragile items..."></textarea>
                </div>
            </div>
        </div>
    </div>

    {{-- China Tracking Numbers (Items) --}}
    <div class="card mb-4">
        <div class="card-header py-3 px-4 d-flex justify-content-between align-items-center">
            <h6 class="mb-0 fw-600"><i class="bi bi-list-ol me-2 text-primary"></i>Goods / China Tracking Numbers</h6>
            <button type="button" class="btn btn-sm btn-outline-primary" onclick="addItem()">
                <i class="bi bi-plus-lg me-1"></i>Add Item
            </button>
        </div>
        <div class="card-body p-0">
            {{-- Header --}}
            <div class="px-4 py-2 border-bottom d-none d-md-flex" style="background:#f8fafc;font-size:.75rem;font-weight:600;color:var(--crm-muted);text-transform:uppercase;letter-spacing:.5px;">
                <div style="flex:2;">Product Name</div>
                <div style="flex:2;">CN Tracking #</div>
                <div style="flex:1;text-align:center;">Qty</div>
                <div style="flex:1;text-align:center;">Weight (kg)</div>
                <div style="flex:1;text-align:center;">L×W×H (cm)</div>
                <div style="width:36px;"></div>
            </div>
            <div id="itemsContainer">
                {{-- Default first item --}}
                <div class="order-item d-flex flex-wrap gap-2 px-4 py-3 border-bottom" data-index="0">
                    <div style="flex:2;min-width:150px;">
                        <input type="text" name="items[0][product_name]" class="form-control form-control-sm" placeholder="Product name" required>
                    </div>
                    <div style="flex:2;min-width:130px;">
                        <input type="text" name="items[0][china_tracking_number]" class="form-control form-control-sm" placeholder="CN tracking number">
                    </div>
                    <div style="flex:1;min-width:60px;">
                        <input type="number" name="items[0][quantity]" class="form-control form-control-sm text-center" value="1" min="1">
                    </div>
                    <div style="flex:1;min-width:80px;">
                        <input type="number" name="items[0][weight_kg]" class="form-control form-control-sm text-center weight-input" value="0" min="0" step="0.01" oninput="calcTotal()">
                    </div>
                    <div style="flex:1;min-width:130px;">
                        <div class="d-flex gap-1">
                            <input type="number" name="items[0][length_cm]" class="form-control form-control-sm text-center dim-input" placeholder="L" oninput="calcCbm(this)">
                            <input type="number" name="items[0][width_cm]"  class="form-control form-control-sm text-center dim-input" placeholder="W" oninput="calcCbm(this)">
                            <input type="number" name="items[0][height_cm]" class="form-control form-control-sm text-center dim-input" placeholder="H" oninput="calcCbm(this)">
                        </div>
                    </div>
                    <div style="width:36px;text-align:center;">
                        <button type="button" class="btn btn-sm btn-outline-danger p-1" onclick="removeItem(this)" style="width:28px;height:28px;"><i class="bi bi-x"></i></button>
                    </div>
                    <div class="w-100">
                        <input type="text" name="items[0][notes]" class="form-control form-control-sm" placeholder="Notes (optional)...">
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

<div class="col-lg-4">
    {{-- Rates & Charges --}}
    <div class="card mb-4">
        <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">💰 Rates & Charges</h6></div>
        <div class="card-body px-4 py-4">
            <div id="airRate" class="mb-3">
                <label class="form-label fw-600">Rate per KG (PKR)</label>
                <input type="number" name="rate_per_kg" class="form-control" value="0" min="0" step="0.01" oninput="calcTotal()">
            </div>
            <div id="seaRate" class="mb-3 d-none">
                <label class="form-label fw-600">Rate per CBM (PKR)</label>
                <input type="number" name="rate_per_cbm" class="form-control" value="0" min="0" step="0.01" oninput="calcTotal()">
            </div>
            <div class="mb-3">
                <label class="form-label fw-600">Customs Charges</label>
                <input type="number" name="customs_charges" class="form-control extra-charge" value="0" min="0" step="0.01" oninput="calcTotal()">
            </div>
            <div class="mb-3">
                <label class="form-label fw-600">Handling Charges</label>
                <input type="number" name="handling_charges" class="form-control extra-charge" value="0" min="0" step="0.01" oninput="calcTotal()">
            </div>
            <div class="mb-3">
                <label class="form-label fw-600">Delivery Charges</label>
                <input type="number" name="delivery_charges" class="form-control extra-charge" value="0" min="0" step="0.01" oninput="calcTotal()">
            </div>
            <div class="mb-3">
                <label class="form-label fw-600">Additional Charges</label>
                <input type="number" name="additional_charges" class="form-control extra-charge" value="0" min="0" step="0.01" oninput="calcTotal()">
                <input type="text" name="additional_charges_note" class="form-control mt-1" placeholder="Note for additional charges...">
            </div>
        </div>
    </div>

    {{-- Live Summary --}}
    <div class="card mb-4" style="border:2px solid var(--crm-primary);">
        <div class="card-header py-3 px-4" style="background:var(--crm-primary);">
            <h6 class="mb-0 fw-600 text-white">📊 Order Summary</h6>
        </div>
        <div class="card-body px-4 py-3">
            <div class="d-flex justify-content-between mb-2" style="font-size:.85rem;">
                <span>Total Weight</span>
                <span class="fw-600" id="totalWeight">0 kg</span>
            </div>
            <div class="d-flex justify-content-between mb-2" style="font-size:.85rem;">
                <span>Freight Amount</span>
                <span class="fw-600" id="freightAmt">PKR 0</span>
            </div>
            <div class="d-flex justify-content-between mb-2" style="font-size:.85rem;">
                <span>Extra Charges</span>
                <span class="fw-600" id="extraAmt">PKR 0</span>
            </div>
            <hr>
            <div class="d-flex justify-content-between">
                <span class="fw-600">TOTAL</span>
                <span class="fw-600 fs-5" id="totalAmt" style="color:var(--crm-primary);">PKR 0</span>
            </div>
        </div>
    </div>

    <div class="mb-3">
        <label class="form-label fw-600">Assigned To</label>
        <select name="assigned_to" class="form-select select2">
            <option value="">— Unassigned —</option>
            @foreach($employees as $emp)
            <option value="{{ $emp->id }}">{{ $emp->name }}</option>
            @endforeach
        </select>
    </div>

    <div class="d-grid gap-2">
        <button type="submit" class="btn btn-crm btn-lg"><i class="bi bi-check-circle-fill me-2"></i>Create Order</button>
        <a href="{{ route('orders.index') }}" class="btn btn-outline-secondary">Cancel</a>
    </div>
</div>
</div>
</form>
@endsection

@push('scripts')
<script>
let idx = 1;
function setType(type, el) {
    ['air','sea'].forEach(t => {
        const lbl = document.getElementById('lbl-'+t);
        lbl.style.borderColor = ''; lbl.style.background = '';
    });
    el.style.borderColor = 'var(--crm-primary)'; el.style.background = 'rgba(26,86,219,.04)';
    el.querySelector('input').checked = true;
    document.getElementById('airRate').classList.toggle('d-none', type !== 'air');
    document.getElementById('seaRate').classList.toggle('d-none', type !== 'sea');
    calcTotal();
}

function addItem() {
    const i = idx++;
    document.getElementById('itemsContainer').insertAdjacentHTML('beforeend', `
    <div class="order-item d-flex flex-wrap gap-2 px-4 py-3 border-bottom" data-index="${i}">
        <div style="flex:2;min-width:150px;"><input type="text" name="items[${i}][product_name]" class="form-control form-control-sm" placeholder="Product name" required></div>
        <div style="flex:2;min-width:130px;"><input type="text" name="items[${i}][china_tracking_number]" class="form-control form-control-sm" placeholder="CN tracking number"></div>
        <div style="flex:1;min-width:60px;"><input type="number" name="items[${i}][quantity]" class="form-control form-control-sm text-center" value="1" min="1"></div>
        <div style="flex:1;min-width:80px;"><input type="number" name="items[${i}][weight_kg]" class="form-control form-control-sm text-center weight-input" value="0" min="0" step="0.01" oninput="calcTotal()"></div>
        <div style="flex:1;min-width:130px;">
            <div class="d-flex gap-1">
                <input type="number" name="items[${i}][length_cm]" class="form-control form-control-sm text-center dim-input" placeholder="L" oninput="calcCbm(this)">
                <input type="number" name="items[${i}][width_cm]"  class="form-control form-control-sm text-center dim-input" placeholder="W" oninput="calcCbm(this)">
                <input type="number" name="items[${i}][height_cm]" class="form-control form-control-sm text-center dim-input" placeholder="H" oninput="calcCbm(this)">
            </div>
        </div>
        <div style="width:36px;text-align:center;">
            <button type="button" class="btn btn-sm btn-outline-danger p-1" onclick="removeItem(this)" style="width:28px;height:28px;"><i class="bi bi-x"></i></button>
        </div>
        <div class="w-100"><input type="text" name="items[${i}][notes]" class="form-control form-control-sm" placeholder="Notes..."></div>
    </div>`);
}

function removeItem(btn) {
    const items = document.querySelectorAll('.order-item');
    if (items.length <= 1) { alert('At least one item required!'); return; }
    btn.closest('.order-item').remove();
    calcTotal();
}

function calcCbm(input) { calcTotal(); }

function calcTotal() {
    const totalWeight = [...document.querySelectorAll('.weight-input')].reduce((s,el) => s+(parseFloat(el.value)||0), 0);
    const type = document.querySelector('[name="shipment_type"]:checked').value;
    const rateKg  = parseFloat(document.querySelector('[name="rate_per_kg"]')?.value) || 0;
    const rateCbm = parseFloat(document.querySelector('[name="rate_per_cbm"]')?.value) || 0;
    const freight = type === 'air' ? totalWeight * rateKg : 0;
    const extra = [...document.querySelectorAll('.extra-charge')].reduce((s,el) => s+(parseFloat(el.value)||0), 0);
    const total = freight + extra;

    document.getElementById('totalWeight').textContent = totalWeight.toFixed(2) + ' kg';
    document.getElementById('freightAmt').textContent  = 'PKR ' + freight.toLocaleString('en-PK');
    document.getElementById('extraAmt').textContent    = 'PKR ' + extra.toLocaleString('en-PK');
    document.getElementById('totalAmt').textContent    = 'PKR ' + total.toLocaleString('en-PK');
}

// Init
document.getElementById('lbl-air').style.borderColor = 'var(--crm-primary)';
document.getElementById('lbl-air').style.background = 'rgba(26,86,219,.04)';
</script>
@endpush
