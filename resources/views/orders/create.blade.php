@extends('layouts.app')
@section('title','New Order')
@section('content')

<div class="page-header">
    <div><h1 class="page-title">New Order</h1><p class="page-subtitle">Create shipment order</p></div>
    <a href="{{ route('orders.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<form action="{{ route('orders.store') }}" method="POST" id="orderForm">
@csrf
<input type="hidden" name="customer_id" id="selectedCustomerId">
<input type="hidden" name="is_new_customer" id="isNewCustomer" value="0">
<input type="hidden" name="rate_per_kg" id="rate_per_kg_hidden" value="0">
<input type="hidden" name="rate_per_cbm" value="0">
<input type="hidden" name="customs_charges" value="0">
<input type="hidden" name="handling_charges" value="0">
<input type="hidden" name="delivery_charges" value="0">
<input type="hidden" name="origin_city" value="China">
<input type="hidden" name="destination_city" value="Pakistan">

<div class="row g-3">
<div class="col-lg-8">

{{-- STEP 1: SALES PERSON --}}
<div class="card mb-3" style="border:2px solid #2563eb;border-radius:12px;overflow:hidden;">
    <div class="card-header py-2 px-4" style="background:#2563eb;">
        <h6 class="mb-0 fw-700 text-white" style="font-size:.82rem;"><i class="bi bi-person-badge-fill me-2"></i>Step 1 — Sales Person</h6>
    </div>
    <div class="card-body px-4 py-3">
        <select name="assigned_to" class="form-select form-select-sm" required>
            @foreach($employees as $emp)
            <option value="{{ $emp->id }}" {{ $emp->id === auth()->id() ? 'selected' : '' }}>
                {{ $emp->name }}{{ $emp->id === auth()->id() ? ' (me)' : '' }} — {{ ucfirst($emp->role ?? 'staff') }}
            </option>
            @endforeach
        </select>
    </div>
</div>

{{-- STEP 2: CUSTOMER --}}
<div class="card mb-3" style="border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;">
    <div class="card-header py-2 px-4" style="background:#f8fafc;">
        <h6 class="mb-0 fw-600" style="font-size:.82rem;">Step 2 — Customer</h6>
    </div>
    <div class="card-body px-4 py-3">
        <div class="d-flex gap-2 mb-3">
            <button type="button" id="btn-existing" onclick="setMode('existing')"
                style="flex:1;padding:8px;border-radius:8px;border:2px solid #2563eb;background:#eff6ff;cursor:pointer;font-weight:600;font-size:.78rem;">
                <i class="bi bi-person-check-fill d-block mb-1" style="font-size:1rem;color:#2563eb;"></i>Existing
            </button>
            <button type="button" id="btn-new" onclick="setMode('new')"
                style="flex:1;padding:8px;border-radius:8px;border:2px solid #e2e8f0;background:#fff;cursor:pointer;font-weight:600;font-size:.78rem;">
                <i class="bi bi-person-plus-fill d-block mb-1" style="font-size:1rem;color:#10b981;"></i>New Customer
            </button>
        </div>

        {{-- Existing --}}
        <div id="existingSection">
            <div class="input-group input-group-sm mb-2">
                <span class="input-group-text border-end-0"><i class="bi bi-search" style="font-size:.75rem;color:#94a3b8;"></i></span>
                <input type="text" id="customerSearch" class="form-control border-start-0" placeholder="Name, mobile..." autocomplete="off" oninput="searchCustomers(this.value)">
            </div>
            <div id="customerDropdown" style="display:none;border:1px solid #e2e8f0;border-radius:8px;background:#fff;box-shadow:0 8px 24px rgba(0,0,0,.1);max-height:200px;overflow-y:auto;position:relative;z-index:100;"></div>
            <div id="selectedCard" style="display:none;background:#f0f7ff;border:1.5px solid #bfdbfe;border-radius:8px;padding:10px 14px;margin-top:6px;align-items:center;gap:10px;">
                <div id="selAvatar" style="width:32px;height:32px;border-radius:8px;background:#2563eb;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.75rem;flex-shrink:0;">?</div>
                <div style="flex:1;"><div id="selName" class="fw-600" style="font-size:.83rem;"></div><div id="selInfo" style="font-size:.72rem;color:#64748b;"></div></div>
                <button type="button" onclick="clearCustomer()" style="background:none;border:none;color:#94a3b8;cursor:pointer;">x</button>
            </div>
        </div>

        {{-- New Customer --}}
        <div id="newSection" style="display:none;">
            <div class="row g-2">
                <div class="col-md-6">
                    <label class="form-label mb-1" style="font-size:.75rem;font-weight:700;">Full Name *</label>
                    <input type="text" name="new_customer[name]" id="nc_name" class="form-control form-control-sm" placeholder="Customer name">
                </div>
                <div class="col-md-6">
                    <label class="form-label mb-1" style="font-size:.75rem;font-weight:700;">Mobile *</label>
                    <input type="text" name="new_customer[mobile]" id="nc_mobile" class="form-control form-control-sm" placeholder="03XX-XXXXXXX">
                </div>
                <div class="col-md-6">
                    <label class="form-label mb-1" style="font-size:.75rem;font-weight:700;">WhatsApp</label>
                    <input type="text" name="new_customer[whatsapp]" class="form-control form-control-sm" placeholder="Same as mobile">
                </div>
                <div class="col-md-6">
                    <label class="form-label mb-1" style="font-size:.75rem;font-weight:700;">City</label>
                    <select name="new_customer[city]" class="form-select form-select-sm">
                        <option value="">Select city</option>
                        <option>Karachi</option><option>Lahore</option><option>Islamabad</option>
                        <option>Rawalpindi</option><option>Faisalabad</option><option>Multan</option>
                        <option>Peshawar</option><option>Quetta</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label mb-1" style="font-size:.75rem;font-weight:700;">Address</label>
                    <input type="text" name="new_customer[address]" class="form-control form-control-sm" placeholder="Street address, area...">
                </div>
                <div class="col-md-6">
                    <label class="form-label mb-1" style="font-size:.75rem;font-weight:700;">Company</label>
                    <input type="text" name="new_customer[company_name]" class="form-control form-control-sm" placeholder="Optional">
                </div>
                <div class="col-md-6">
                    <label class="form-label mb-1" style="font-size:.75rem;font-weight:700;">Email</label>
                    <input type="email" name="new_customer[email]" class="form-control form-control-sm" placeholder="Optional">
                </div>
            </div>
        </div>
    </div>
</div>

{{-- STEP 3: SHIPMENT TYPE --}}
<div class="card mb-3" style="border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;">
    <div class="card-header py-2 px-4" style="background:#f8fafc;">
        <h6 class="mb-0 fw-600" style="font-size:.82rem;">Step 3 — Shipment Type</h6>
    </div>
    <div class="card-body px-4 py-3">
        <div class="d-flex gap-2">
            <label id="lbl-air" onclick="setShipType('air',this)"
                style="flex:1;max-width:130px;padding:10px;border-radius:8px;border:2px solid #2563eb;background:#eff6ff;cursor:pointer;text-align:center;font-weight:600;font-size:.8rem;">
                <input type="radio" name="shipment_type" value="air" checked style="display:none;">
                <i class="bi bi-airplane-fill d-block mb-1" style="font-size:1.1rem;color:#2563eb;"></i>Air Cargo
            </label>
            <label id="lbl-sea" onclick="setShipType('sea',this)"
                style="flex:1;max-width:130px;padding:10px;border-radius:8px;border:2px solid #e2e8f0;background:#fff;cursor:pointer;text-align:center;font-weight:600;font-size:.8rem;">
                <input type="radio" name="shipment_type" value="sea" style="display:none;">
                <i class="bi bi-water d-block mb-1" style="font-size:1.1rem;color:#0ea5e9;"></i>Sea Cargo
            </label>
        </div>
    </div>
</div>

{{-- STEP 4: ITEMS --}}
<div class="card mb-3" style="border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;">
    <div class="card-header py-2 px-4 d-flex justify-content-between align-items-center" style="background:#f8fafc;">
        <h6 class="mb-0 fw-600" style="font-size:.82rem;">Step 4 — Items & CN Tracking</h6>
        <button type="button" onclick="addItem()" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size:.75rem;"><i class="bi bi-plus me-1"></i>Add</button>
    </div>
    <div class="card-body p-0">
        <div class="d-none d-md-flex px-4 py-1 border-bottom" style="background:#fafafa;font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.5px;gap:8px;">
            <div style="flex:3;">Product / Goods</div>
            <div style="flex:2;">CN Tracking #</div>
            <div style="flex:1;text-align:center;">Weight (kg)</div>
            <div style="width:28px;"></div>
        </div>
        <div id="itemsContainer">
            <div class="d-flex flex-wrap gap-2 align-items-center px-4 py-2 border-bottom item-row">
                <div style="flex:3;min-width:130px;"><input type="text" name="items[0][product_name]" class="form-control form-control-sm" placeholder="Product name" required></div>
                <div style="flex:2;min-width:110px;"><input type="text" name="items[0][china_tracking_number]" class="form-control form-control-sm" placeholder="CN tracking"></div>
                <div style="flex:1;min-width:70px;"><input type="number" name="items[0][weight_kg]" class="form-control form-control-sm text-center weight-inp" value="0" step="0.01" oninput="calcTotal()"></div>
                <input type="hidden" name="items[0][quantity]" value="1">
                <div style="width:28px;"><button type="button" onclick="removeItem(this)" style="width:26px;height:26px;border-radius:6px;border:1px solid #fca5a5;background:#fff;color:#ef4444;cursor:pointer;display:flex;align-items:center;justify-content:center;"><i class="bi bi-x" style="font-size:.8rem;"></i></button></div>
            </div>
        </div>
        <div class="px-4 py-2" style="background:#fafafa;border-top:1px solid #f1f5f9;">
            <div class="d-flex flex-wrap gap-1 align-items-center">
                <span style="font-size:.68rem;color:#94a3b8;font-weight:600;">Quick:</span>
                <button type="button" onclick="addItem('Mobile Accessories')" style="font-size:.68rem;padding:2px 8px;border-radius:20px;border:1px solid #e2e8f0;background:#fff;color:#475569;cursor:pointer;">+ Mobile</button>
                <button type="button" onclick="addItem('Garments')" style="font-size:.68rem;padding:2px 8px;border-radius:20px;border:1px solid #e2e8f0;background:#fff;color:#475569;cursor:pointer;">+ Garments</button>
                <button type="button" onclick="addItem('Electronics')" style="font-size:.68rem;padding:2px 8px;border-radius:20px;border:1px solid #e2e8f0;background:#fff;color:#475569;cursor:pointer;">+ Electronics</button>
                <button type="button" onclick="addItem('Cosmetics')" style="font-size:.68rem;padding:2px 8px;border-radius:20px;border:1px solid #e2e8f0;background:#fff;color:#475569;cursor:pointer;">+ Cosmetics</button>
            </div>
        </div>
    </div>
</div>

</div>

{{-- RIGHT SIDEBAR --}}
<div class="col-lg-4">

{{-- Rates --}}
<div class="card mb-3" style="border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;">
    <div class="card-header py-2 px-4" style="background:#f8fafc;">
        <h6 class="mb-0 fw-600" style="font-size:.82rem;">Rates & Charges</h6>
    </div>
    <div class="card-body px-4 py-3">
        <div class="mb-3">
            <label class="form-label mb-1" style="font-size:.75rem;font-weight:700;">Selling Price / KG (PKR)</label>
            <input type="number" name="selling_price_per_kg" class="form-control form-control-sm" value="0" step="0.01" oninput="calcProfitLoss()">
        </div>
        <div class="mb-3">
            <label class="form-label mb-1" style="font-size:.75rem;font-weight:700;">Cost Price / KG (PKR)</label>
            <input type="number" name="cost_price_per_kg" class="form-control form-control-sm" value="0" step="0.01" oninput="calcProfitLoss()">
        </div>
        <div class="mb-2">
            <label class="form-label mb-1" style="font-size:.75rem;font-weight:700;">Additional Charges (PKR)</label>
            <input type="number" name="additional_charges" class="form-control form-control-sm extra-charge" value="0" step="0.01" oninput="calcTotal()">
            <input type="text" name="additional_charges_note" class="form-control form-control-sm mt-1" placeholder="Note...">
        </div>
        <div class="p-2 rounded-3 mt-2" id="profitBox" style="display:none;">
            <div class="d-flex justify-content-between" style="font-size:.78rem;">
                <span style="color:#64748b;">Profit per KG</span>
                <span class="fw-700" id="profitPerKg">PKR 0</span>
            </div>
        </div>
    </div>
</div>

{{-- Summary --}}
<div class="card mb-3" style="border:1px solid #e2e8f0;border-radius:12px;">
    <div class="card-body px-4 py-3">
        <div style="font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:1px;margin-bottom:10px;">Summary</div>
        <div class="d-flex justify-content-between py-1 border-bottom" style="font-size:.78rem;"><span style="color:#64748b;">Weight</span><span class="fw-600" id="totalWeight">0 kg</span></div>
        <div class="d-flex justify-content-between py-1 border-bottom" style="font-size:.78rem;"><span style="color:#64748b;">Freight</span><span class="fw-600" id="freightAmt">PKR 0</span></div>
        <div class="d-flex justify-content-between py-1 border-bottom" style="font-size:.78rem;"><span style="color:#64748b;">Extra</span><span class="fw-600" id="extraAmt">PKR 0</span></div>
        <div class="d-flex justify-content-between pt-2">
            <span style="font-weight:700;font-size:.82rem;">Total</span>
            <span style="font-weight:800;font-size:1.1rem;color:#2563eb;" id="totalAmt">PKR 0</span>
        </div>
    </div>
</div>

<div class="d-grid gap-2">
    <button type="submit" class="btn btn-crm" id="submitBtn">
        <i class="bi bi-check-circle-fill me-2"></i>Create Order
    </button>
    <a href="{{ route('orders.index') }}" class="btn btn-outline-secondary btn-sm">Cancel</a>
</div>

</div>
</div>
</form>

@endsection

@push('scripts')
<script>
let itemIdx = 1;
let currentMode = 'existing';
@php
$customerJson = $customers->map(function($c) {
    return ['id'=>$c->id,'name'=>$c->name,'mobile'=>$c->mobile,'company'=>$c->company_name,'city'=>$c->city];
})->values()->toJson();
@endphp
const allCustomers = {!! $customerJson !!};

function setMode(mode) {
    currentMode = mode;
    document.getElementById('existingSection').style.display = mode === 'existing' ? 'block' : 'none';
    document.getElementById('newSection').style.display      = mode === 'new'      ? 'block' : 'none';
    document.getElementById('isNewCustomer').value = mode === 'new' ? '1' : '0';
    document.getElementById('btn-existing').style.borderColor = mode === 'existing' ? '#2563eb' : '#e2e8f0';
    document.getElementById('btn-existing').style.background  = mode === 'existing' ? '#eff6ff' : '#fff';
    document.getElementById('btn-new').style.borderColor = mode === 'new' ? '#10b981' : '#e2e8f0';
    document.getElementById('btn-new').style.background  = mode === 'new' ? '#f0fdf4' : '#fff';
    if (mode === 'new') clearCustomer();
}

function searchCustomers(q) {
    const dd = document.getElementById('customerDropdown');
    if (!q.trim()) { dd.style.display = 'none'; return; }
    const filtered = allCustomers.filter(c =>
        c.name.toLowerCase().includes(q.toLowerCase()) ||
        (c.mobile && c.mobile.includes(q)) ||
        (c.company && c.company.toLowerCase().includes(q.toLowerCase()))
    );
    if (!filtered.length) { dd.style.display = 'none'; return; }
    dd.innerHTML = filtered.map(c =>
        '<div onclick="selectCustomer(' + c.id + ',\'' + c.name.replace(/\'/g,"\\'") + '\',\'' + c.mobile + '\',\'' + (c.company||'').replace(/\'/g,"\\'") + '\')" style="padding:8px 14px;cursor:pointer;border-bottom:1px solid #f8fafc;font-size:.8rem;" onmouseover="this.style.background=\'#f8fafc\'" onmouseout="this.style.background=\'#fff\'">' +
        '<div style="font-weight:600;">' + c.name + '</div>' +
        '<div style="font-size:.7rem;color:#94a3b8;">' + c.mobile + (c.company ? ' - ' + c.company : '') + '</div>' +
        '</div>'
    ).join('');
    dd.style.display = 'block';
}

function selectCustomer(id, name, mobile, company) {
    document.getElementById('selectedCustomerId').value = id;
    document.getElementById('customerSearch').value = name;
    document.getElementById('customerDropdown').style.display = 'none';
    document.getElementById('selAvatar').textContent = name.substring(0,2).toUpperCase();
    document.getElementById('selName').textContent = name;
    document.getElementById('selInfo').textContent = mobile + (company ? ' - ' + company : '');
    document.getElementById('selectedCard').style.display = 'flex';
}

function clearCustomer() {
    document.getElementById('selectedCustomerId').value = '';
    document.getElementById('customerSearch').value = '';
    document.getElementById('selectedCard').style.display = 'none';
}

document.addEventListener('click', e => {
    if (!e.target.closest('#customerSearch') && !e.target.closest('#customerDropdown'))
        document.getElementById('customerDropdown').style.display = 'none';
});

function setShipType(type, el) {
    document.getElementById('lbl-air').style.borderColor = type === 'air' ? '#2563eb' : '#e2e8f0';
    document.getElementById('lbl-air').style.background  = type === 'air' ? '#eff6ff' : '#fff';
    document.getElementById('lbl-sea').style.borderColor = type === 'sea' ? '#2563eb' : '#e2e8f0';
    document.getElementById('lbl-sea').style.background  = type === 'sea' ? '#eff6ff' : '#fff';
    el.querySelector('input').checked = true;
    calcTotal();
}

function addItem(name) {
    name = name || '';
    const i = itemIdx++;
    const html = '<div class="d-flex flex-wrap gap-2 align-items-center px-4 py-2 border-bottom item-row">' +
        '<div style="flex:3;min-width:130px;"><input type="text" name="items[' + i + '][product_name]" class="form-control form-control-sm" placeholder="Product name" value="' + name + '" required></div>' +
        '<div style="flex:2;min-width:110px;"><input type="text" name="items[' + i + '][china_tracking_number]" class="form-control form-control-sm" placeholder="CN tracking"></div>' +
        '<div style="flex:1;min-width:70px;"><input type="number" name="items[' + i + '][weight_kg]" class="form-control form-control-sm text-center weight-inp" value="0" step="0.01" oninput="calcTotal()"></div>' +
        '<input type="hidden" name="items[' + i + '][quantity]" value="1">' +
        '<div style="width:28px;"><button type="button" onclick="removeItem(this)" style="width:26px;height:26px;border-radius:6px;border:1px solid #fca5a5;background:#fff;color:#ef4444;cursor:pointer;display:flex;align-items:center;justify-content:center;"><i class="bi bi-x" style="font-size:.8rem;"></i></button></div>' +
        '</div>';
    document.getElementById('itemsContainer').insertAdjacentHTML('beforeend', html);
}

function removeItem(btn) {
    if (document.querySelectorAll('.item-row').length <= 1) { alert('At least one item required!'); return; }
    btn.closest('.item-row').remove();
    calcTotal();
}

function calcProfitLoss() {
    const selling = parseFloat(document.querySelector('[name="selling_price_per_kg"]')?.value) || 0;
    const cost    = parseFloat(document.querySelector('[name="cost_price_per_kg"]')?.value)    || 0;
    const profit  = selling - cost;
    document.getElementById('rate_per_kg_hidden').value = selling;
    const box = document.getElementById('profitBox');
    const el  = document.getElementById('profitPerKg');
    if (box && (selling > 0 || cost > 0)) {
        box.style.display     = 'block';
        box.style.background  = profit >= 0 ? 'rgba(16,185,129,.08)' : 'rgba(239,68,68,.08)';
        box.style.borderRadius = '8px';
        box.style.border      = '1px solid ' + (profit >= 0 ? 'rgba(16,185,129,.3)' : 'rgba(239,68,68,.3)');
        el.textContent = 'PKR ' + Math.abs(profit).toLocaleString() + (profit >= 0 ? ' profit' : ' loss');
        el.style.color = profit >= 0 ? '#10b981' : '#ef4444';
    }
    calcTotal();
}

function calcTotal() {
    const totalWt = Array.from(document.querySelectorAll('.weight-inp')).reduce((s,el) => s+(parseFloat(el.value)||0), 0);
    const rateKg  = parseFloat(document.getElementById('rate_per_kg_hidden')?.value) || parseFloat(document.querySelector('[name="selling_price_per_kg"]')?.value) || 0;
    const freight = totalWt * rateKg;
    const extra   = Array.from(document.querySelectorAll('.extra-charge')).reduce((s,el) => s+(parseFloat(el.value)||0), 0);
    document.getElementById('totalWeight').textContent = totalWt.toFixed(2) + ' kg';
    document.getElementById('freightAmt').textContent  = 'PKR ' + freight.toLocaleString();
    document.getElementById('extraAmt').textContent    = 'PKR ' + extra.toLocaleString();
    document.getElementById('totalAmt').textContent    = 'PKR ' + (freight+extra).toLocaleString();
}

document.getElementById('orderForm').addEventListener('submit', function(e) {
    if (currentMode === 'existing' && !document.getElementById('selectedCustomerId').value) {
        e.preventDefault(); alert('Please select a customer!'); return;
    }
    if (currentMode === 'new') {
        if (!document.getElementById('nc_name').value.trim() || !document.getElementById('nc_mobile').value.trim()) {
            e.preventDefault(); alert('Please enter customer name and mobile!'); return;
        }
    }
    document.getElementById('submitBtn').disabled = true;
    document.getElementById('submitBtn').innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Creating...';
});

calcTotal();
</script>
@endpush
