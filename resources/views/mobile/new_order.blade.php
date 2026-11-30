@extends('mobile.layout')
@section('title','New Order')
@section('topbar-title','New Order')
@section('topbar-sub','Create shipment order')

@section('content')

<form action="{{ route('orders.store') }}" method="POST" id="mobileOrderForm">
@csrf
<input type="hidden" name="customer_id" id="selectedCustomerId">
<input type="hidden" name="is_new_customer" id="isNewCustomer" value="0">
<input type="hidden" name="rate_per_kg" value="0">
<input type="hidden" name="rate_per_cbm" value="0">
<input type="hidden" name="customs_charges" value="0">
<input type="hidden" name="handling_charges" value="0">
<input type="hidden" name="delivery_charges" value="0">
<input type="hidden" name="additional_charges" value="0">
<input type="hidden" name="origin_city" value="China">
<input type="hidden" name="destination_city" value="Pakistan">
<input type="hidden" name="shipment_type" id="shipmentTypeInput" value="air">

{{-- STEP 1: SALES PERSON --}}
<div class="card" style="padding:16px;">
    <div style="font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:1px;margin-bottom:10px;">
        <i class="bi bi-1-circle-fill me-1" style="color:#ff8300;"></i> Sales Person
    </div>
    <select name="assigned_to" class="form-select" required>
        @foreach($employees as $emp)
        <option value="{{ $emp->id }}" {{ $emp->id === auth()->id() ? 'selected' : '' }}>
            {{ $emp->name }}{{ $emp->id === auth()->id() ? ' (me)' : '' }}
        </option>
        @endforeach
    </select>
</div>

{{-- STEP 2: CUSTOMER --}}
<div class="card" style="padding:16px;">
    <div style="font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:1px;margin-bottom:12px;">
        <i class="bi bi-2-circle-fill me-1" style="color:#ff8300;"></i> Customer
    </div>

    {{-- Toggle --}}
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:16px;">
        <button type="button" id="btn-existing" onclick="setMode('existing')"
            style="padding:12px;border-radius:10px;border:2px solid #ff8300;background:#fff7ed;font-weight:700;font-size:.82rem;cursor:pointer;">
            <i class="bi bi-person-check-fill" style="color:#ff8300;display:block;font-size:1.2rem;margin-bottom:4px;"></i>
            Existing
        </button>
        <button type="button" id="btn-new" onclick="setMode('new')"
            style="padding:12px;border-radius:10px;border:2px solid #e2e8f0;background:#fff;font-weight:700;font-size:.82rem;cursor:pointer;">
            <i class="bi bi-person-plus-fill" style="color:#10b981;display:block;font-size:1.2rem;margin-bottom:4px;"></i>
            New
        </button>
    </div>

    {{-- Existing Search --}}
    <div id="existingSection">
        <div class="search-wrap" style="margin-bottom:10px;">
            <i class="bi bi-search"></i>
            <input type="text" id="customerSearch" class="form-control search-input"
                   placeholder="Name, mobile..." autocomplete="off"
                   oninput="searchCustomers(this.value)">
        </div>
        <div id="customerDropdown" style="display:none;border:1.5px solid #e2e8f0;border-radius:10px;background:#fff;max-height:220px;overflow-y:auto;position:relative;z-index:999;box-shadow:0 8px 24px rgba(0,0,0,.12);"></div>
        <div id="selectedCard" style="display:none;background:#fff7ed;border:2px solid #fed7aa;border-radius:10px;padding:12px 14px;align-items:center;gap:10px;">
            <div id="selAvatar" style="width:36px;height:36px;border-radius:9px;background:#ff8300;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;flex-shrink:0;font-size:.85rem;">?</div>
            <div style="flex:1;">
                <div id="selName" style="font-weight:700;font-size:.88rem;"></div>
                <div id="selInfo" style="font-size:.72rem;color:#64748b;"></div>
            </div>
            <button type="button" onclick="clearCustomer()" style="background:none;border:none;color:#94a3b8;font-size:1.3rem;cursor:pointer;padding:0;">×</button>
        </div>
    </div>

    {{-- New Customer --}}
    <div id="newSection" style="display:none;">
        <div class="form-group">
            <label class="form-label">Full Name *</label>
            <input type="text" name="new_customer[name]" id="nc_name" class="form-control" placeholder="Customer name">
        </div>
        <div class="form-group">
            <label class="form-label">Mobile *</label>
            <input type="tel" name="new_customer[mobile]" id="nc_mobile" class="form-control" placeholder="03XX-XXXXXXX">
        </div>
        <div class="form-group">
            <label class="form-label">WhatsApp</label>
            <input type="tel" name="new_customer[whatsapp]" class="form-control" placeholder="Same as mobile">
        </div>
        <div class="form-group">
            <label class="form-label">City</label>
            <select name="new_customer[city]" class="form-select">
                <option value="">Select city</option>
                <option>Karachi</option><option>Lahore</option><option>Islamabad</option>
                <option>Rawalpindi</option><option>Faisalabad</option><option>Multan</option>
                <option>Peshawar</option><option>Quetta</option>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Address</label>
            <input type="text" name="new_customer[address]" class="form-control" placeholder="Street address, area...">
        </div>
    </div>
</div>

{{-- STEP 3: SHIPMENT TYPE --}}
<div class="card" style="padding:16px;">
    <div style="font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:1px;margin-bottom:12px;">
        <i class="bi bi-3-circle-fill me-1" style="color:#ff8300;"></i> Shipment Type
    </div>
    <div style="display:grid;grid-template-columns:1fr;gap:10px;">
        <label id="lbl-air" onclick="setShipType('air')"
            style="padding:16px;border-radius:12px;border:2px solid #ff8300;background:#fff7ed;cursor:pointer;text-align:center;font-weight:700;font-size:.88rem;">
            <input type="radio" name="shipment_type" value="air" checked style="display:none;">
            <i class="bi bi-airplane-fill" style="font-size:1.5rem;color:#ff8300;display:block;margin-bottom:6px;"></i>
            Air Cargo
        </label>
        <label id="lbl-sea" onclick="setShipType('sea')"
            style="display:none;padding:16px;border-radius:12px;border:2px solid #e2e8f0;background:#fff;cursor:pointer;text-align:center;font-weight:700;font-size:.88rem;">
            <input type="radio" name="shipment_type" value="sea" style="display:none;">
            <i class="bi bi-water" style="font-size:1.5rem;color:#0ea5e9;display:block;margin-bottom:6px;"></i>
            Sea Cargo
        </label>
    </div>
</div>

{{-- STEP 4: ITEMS --}}
<div class="card" style="padding:0 0 12px;">
    <div style="padding:14px 16px 10px;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid #f1f5f9;">
        <div style="font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:1px;">
            <i class="bi bi-4-circle-fill me-1" style="color:#ff8300;"></i> Goods & CN Tracking
        </div>
        <button type="button" onclick="addItem()"
            style="background:#fff7ed;color:#ff8300;border:none;border-radius:8px;padding:6px 12px;font-size:.78rem;font-weight:700;cursor:pointer;">
            <i class="bi bi-plus me-1"></i>Add
        </button>
    </div>

    <div id="itemsContainer">
        <div class="item-row" style="padding:14px 16px;border-bottom:1px solid #f8fafc;">
            <div class="form-group" style="margin-bottom:10px;">
                <label class="form-label">Product / Goods Name *</label>
                <input type="text" name="items[0][product_name]" class="form-control" placeholder="e.g. Mobile Cases, Garments" required>
            </div>
            <div class="form-group" style="margin-bottom:0;">
                <label class="form-label">China Tracking Number</label>
                <input type="text" name="items[0][china_tracking_number]" class="form-control" placeholder="CN tracking number">
            </div>
            <input type="hidden" name="items[0][quantity]" value="1">
            <input type="hidden" name="items[0][weight_kg]" value="0">
        </div>
    </div>

    {{-- Quick Add --}}
    <div style="padding:10px 16px 0;">
        <div style="font-size:.68rem;color:#94a3b8;font-weight:600;margin-bottom:8px;">Quick Add:</div>
        <div style="display:flex;flex-wrap:wrap;gap:8px;">
            @foreach(['Mobile Accessories','Garments','Electronics','Cosmetics','Auto Parts'] as $item)
            <button type="button" onclick="addItem('{{ $item }}')"
                style="font-size:.72rem;padding:6px 12px;border-radius:20px;border:1.5px solid #e2e8f0;background:#fff;color:#475569;cursor:pointer;font-weight:600;">
                + {{ $item }}
            </button>
            @endforeach
        </div>
    </div>
</div>

{{-- SUBMIT --}}
<button type="submit" class="btn btn-primary" id="submitBtn" style="margin-bottom:8px;">
    <i class="bi bi-check-circle-fill me-2"></i>Create Order
</button>
<a href="{{ route('mobile.dashboard') }}" class="btn btn-outline">Cancel</a>

</form>

@endsection

@push('scripts')
<script>
let itemIdx = 1;
let currentMode = 'existing';
@php
$customerJson = $customers->map(function($c) {
    return ['id'=>$c->id,'name'=>$c->name,'mobile'=>$c->mobile,'company'=>$c->company_name];
})->values()->toJson(JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
@endphp
const allCustomers = {!! $customerJson !!};

function setMode(mode) {
    currentMode = mode;
    document.getElementById('existingSection').style.display = mode === 'existing' ? 'block' : 'none';
    document.getElementById('newSection').style.display      = mode === 'new'      ? 'block' : 'none';
    document.getElementById('isNewCustomer').value = mode === 'new' ? '1' : '0';

    const eb = document.getElementById('btn-existing');
    const nb = document.getElementById('btn-new');
    eb.style.borderColor = mode === 'existing' ? '#ff8300' : '#e2e8f0';
    eb.style.background  = mode === 'existing' ? '#fff7ed' : '#fff';
    nb.style.borderColor = mode === 'new' ? '#10b981' : '#e2e8f0';
    nb.style.background  = mode === 'new' ? '#f0fdf4' : '#fff';
    if (mode === 'new') clearCustomer();
}

function searchCustomers(q) {
    const dd = document.getElementById('customerDropdown');
    if (!q.trim()) { dd.style.display='none'; return; }
    const res = allCustomers.filter(c =>
        c.name.toLowerCase().includes(q.toLowerCase()) ||
        (c.mobile && c.mobile.includes(q))
    );
    if (!res.length) { dd.style.display='none'; return; }
    dd.innerHTML = res.map(c =>
        '<div onclick="selectCustomer(' + c.id + ',\'' + c.name.replace(/\'/g,"\\'") + '\',\'' + c.mobile + '\',\'' + (c.company||'').replace(/\'/g,"\\'") + '\')" style="padding:12px 14px;border-bottom:1px solid #f8fafc;font-size:.85rem;">' +
        '<div style="font-weight:600;">' + c.name + '</div>' +
        '<div style="font-size:.75rem;color:#94a3b8;">' + c.mobile + '</div></div>'
    ).join('');
    dd.style.display = 'block';
}

function selectCustomer(id, name, mobile, company) {
    document.getElementById('selectedCustomerId').value = id;
    document.getElementById('customerSearch').value = name;
    document.getElementById('customerDropdown').style.display = 'none';
    document.getElementById('selAvatar').textContent = name.substring(0,2).toUpperCase();
    document.getElementById('selName').textContent = name;
    document.getElementById('selInfo').textContent = mobile + (company ? ' · ' + company : '');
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

function setShipType(type) {
    document.getElementById('shipmentTypeInput').value = type;
    document.getElementById('lbl-air').style.borderColor = type==='air' ? '#ff8300' : '#e2e8f0';
    document.getElementById('lbl-air').style.background  = type==='air' ? '#fff7ed' : '#fff';
    document.getElementById('lbl-sea').style.borderColor = type==='sea' ? '#ff8300' : '#e2e8f0';
    document.getElementById('lbl-sea').style.background  = type==='sea' ? '#fff7ed' : '#fff';
    document.getElementById('lbl-air').querySelector('input').checked = type==='air';
    document.getElementById('lbl-sea').querySelector('input').checked = type==='sea';
}

function addItem(name) {
    name = name || '';
    const i = itemIdx++;
    const html = '<div class="item-row" style="padding:14px 16px;border-bottom:1px solid #f8fafc;position:relative;">' +
        '<button type="button" onclick="removeItem(this)" style="position:absolute;top:12px;right:12px;background:rgba(239,68,68,.1);border:none;border-radius:6px;color:#ef4444;width:28px;height:28px;cursor:pointer;font-size:1rem;">×</button>' +
        '<div class="form-group" style="margin-bottom:10px;">' +
        '<label class="form-label">Product / Goods Name *</label>' +
        '<input type="text" name="items[' + i + '][product_name]" class="form-control" placeholder="Product name" value="' + name + '" required>' +
        '</div>' +
        '<div class="form-group" style="margin-bottom:0;">' +
        '<label class="form-label">China Tracking Number</label>' +
        '<input type="text" name="items[' + i + '][china_tracking_number]" class="form-control" placeholder="CN tracking">' +
        '</div>' +
        '<input type="hidden" name="items[' + i + '][quantity]" value="1">' +
        '<input type="hidden" name="items[' + i + '][weight_kg]" value="0">' +
        '</div>';
    document.getElementById('itemsContainer').insertAdjacentHTML('beforeend', html);
}

function removeItem(btn) {
    if (document.querySelectorAll('.item-row').length <= 1) { alert('At least one item required!'); return; }
    btn.closest('.item-row').remove();
}

document.getElementById('mobileOrderForm').addEventListener('submit', function(e) {
    if (currentMode === 'existing' && !document.getElementById('selectedCustomerId').value) {
        e.preventDefault(); alert('Please select a customer!'); return;
    }
    if (currentMode === 'new') {
        const n = document.getElementById('nc_name').value.trim();
        const m = document.getElementById('nc_mobile').value.trim();
        if (!n || !m) { e.preventDefault(); alert('Please enter customer name and mobile!'); return; }
    }
    const btn = document.getElementById('submitBtn');
    btn.disabled = true;
    btn.innerHTML = '<span style="display:inline-block;width:16px;height:16px;border:2px solid rgba(255,255,255,.3);border-top-color:#fff;border-radius:50%;animation:spin .8s linear infinite;margin-right:8px;vertical-align:middle;"></span>Creating...';
});
</script>
<style>
@keyframes spin { to { transform: rotate(360deg); } }
</style>
@endpush
