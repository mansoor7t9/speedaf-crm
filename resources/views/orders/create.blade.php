@extends('layouts.app')
@section('title','New Order')
@section('content')

<style>
.step-card { border-radius: 16px; overflow: hidden; border: none; box-shadow: 0 2px 12px rgba(15,23,42,.06); margin-bottom: 16px; }
.step-header { padding: 14px 22px; display: flex; align-items: center; gap: 10px; }
.step-num { width: 26px; height: 26px; border-radius: 8px; background: rgba(255,255,255,.25); color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: .8rem; flex-shrink: 0; }
.step-title { color: #fff; font-weight: 700; font-size: .88rem; margin: 0; }
.mode-btn { flex: 1; padding: 14px 10px; border-radius: 12px; border: 2px solid #e2e8f0; background: #fff; cursor: pointer; font-weight: 700; font-size: .82rem; transition: all .15s; text-align: center; }
.mode-btn.active-existing { border-color: #ff8300; background: #fff7ed; box-shadow: 0 3px 10px rgba(255,131,0,.15); }
.mode-btn.active-new { border-color: #10b981; background: #f0fdf4; box-shadow: 0 3px 10px rgba(16,185,129,.15); }
.field-label { font-size: .74rem; font-weight: 700; color: #475569; margin-bottom: 4px; display: block; }
.sales-avatar { width: 40px; height: 40px; border-radius: 10px; background: linear-gradient(135deg,#ff8300,#ffb347); display: flex; align-items: center; justify-content: center; color: #fff; font-weight: 800; font-size: .85rem; flex-shrink: 0; }
</style>

<div class="page-header">
    <div><h1 class="page-title">New Air Order</h1><p class="page-subtitle">Create a China → Pakistan air shipment</p></div>
    <a href="{{ route('orders.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<form action="{{ route('orders.store') }}" method="POST" id="orderForm">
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
<input type="hidden" name="shipment_type" value="air">

<div class="row g-3">
<div class="col-lg-8">

{{-- STEP 1: SALES PERSON --}}
<div class="card step-card">
    <div class="step-header" style="background:linear-gradient(135deg,#ff8300,#ff6600);">
        <div class="step-num">1</div>
        <h6 class="step-title"><i class="bi bi-person-badge-fill me-1"></i>Sales Person</h6>
    </div>
    <div class="card-body px-4 py-3" style="background:#fffdfb;">
        <div style="display:flex;align-items:center;gap:12px;">
            <div class="sales-avatar" id="salesAvatar">{{ strtoupper(substr(auth()->user()->name,0,2)) }}</div>
            <div style="flex:1;">
                <select name="assigned_to" id="assignedToSelect" class="form-select" required onchange="updateSalesAvatar()">
                    @foreach($employees as $emp)
                    <option value="{{ $emp->id }}" data-initials="{{ strtoupper(substr($emp->name,0,2)) }}" {{ $emp->id === auth()->id() ? 'selected' : '' }}>
                        {{ $emp->name }}{{ $emp->id === auth()->id() ? ' (Me)' : '' }} — {{ ucfirst(str_replace('_',' ',$emp->role ?? 'staff')) }}
                    </option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>
</div>

{{-- STEP 2: CUSTOMER --}}
<div class="card step-card">
    <div class="step-header" style="background:linear-gradient(135deg,#6366f1,#4f46e5);">
        <div class="step-num">2</div>
        <h6 class="step-title"><i class="bi bi-person-lines-fill me-1"></i>Customer</h6>
    </div>
    <div class="card-body px-4 py-3" style="background:#fffdfb;">
        <div class="d-flex gap-3 mb-3">
            <button type="button" id="btn-existing" onclick="setMode('existing')" class="mode-btn active-existing">
                <i class="bi bi-person-check-fill d-block mb-1" style="font-size:1.2rem;color:#ff8300;"></i>Existing Customer
            </button>
            <button type="button" id="btn-new" onclick="setMode('new')" class="mode-btn">
                <i class="bi bi-person-plus-fill d-block mb-1" style="font-size:1.2rem;color:#10b981;"></i>New Customer
            </button>
        </div>

        <div id="existingSection">
            <div class="input-group mb-2">
                <span class="input-group-text border-end-0 bg-white"><i class="bi bi-search" style="font-size:.8rem;color:#94a3b8;"></i></span>
                <input type="text" id="customerSearch" class="form-control border-start-0" placeholder="Search by name, mobile, or company..." autocomplete="off" oninput="searchCustomers(this.value)">
            </div>
            <div id="customerDropdown" style="display:none;border:1px solid #e2e8f0;border-radius:10px;background:#fff;box-shadow:0 8px 24px rgba(0,0,0,.12);max-height:220px;overflow-y:auto;z-index:100;position:relative;"></div>
            <div id="selectedCard" style="display:none;background:#fff7ed;border:1.5px solid #ffd8ad;border-radius:10px;padding:12px 16px;margin-top:8px;align-items:center;gap:12px;">
                <div id="selAvatar" style="width:38px;height:38px;border-radius:10px;background:#ff8300;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:.8rem;flex-shrink:0;">?</div>
                <div style="flex:1;"><div id="selName" class="fw-700" style="font-size:.85rem;"></div><div id="selInfo" style="font-size:.74rem;color:#94a3b8;"></div></div>
                <button type="button" onclick="clearCustomer()" style="background:none;border:none;color:#94a3b8;cursor:pointer;font-size:1.2rem;">&times;</button>
            </div>
        </div>

        <div id="newSection" style="display:none;">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="field-label">Full Name *</label>
                    <input type="text" name="new_customer[name]" id="nc_name" class="form-control" placeholder="Customer full name">
                </div>
                <div class="col-md-6">
                    <label class="field-label">Mobile Number *</label>
                    <input type="text" name="new_customer[mobile]" id="nc_mobile" class="form-control" placeholder="03XX-XXXXXXX">
                </div>
                <div class="col-md-6">
                    <label class="field-label">WhatsApp Number</label>
                    <input type="text" name="new_customer[whatsapp]" class="form-control" placeholder="Same as mobile if blank">
                </div>
                <div class="col-md-6">
                    <label class="field-label">City</label>
                    <select name="new_customer[city]" class="form-select">
                        <option value="">Select city</option>
                        @foreach(['Karachi','Lahore','Islamabad','Rawalpindi','Faisalabad','Multan','Peshawar','Quetta','Sialkot','Gujranwala','Hyderabad','Sukkur','Bahawalpur','Sargodha','Sheikhupura','Jhang','Rahim Yar Khan','Gujrat','Kasur','Mardan','Mingora','Dera Ghazi Khan','Sahiwal','Nawabshah','Okara','Mirpur Khas','Chiniot','Kamoke','Burewala','Jhelum','Sadiqabad','Khanewal','Hafizabad','Kohat','Muzaffargarh','Khanpur','Gojra','Bahawalnagar','Muridke','Pakpattan','Abbottabad','Mianwali','Chishtian','Dadu','Mandi Bahauddin','Ahmedpur East','Kamalia','Khairpur','Attock','Vehari','Jaranwala','Muzaffarabad','Gilgit','Turbat','Larkana','Nowshera','Chakwal','Jacobabad','Shikarpur','Kot Addu'] as $city)
                        <option value="{{ $city }}">{{ $city }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="field-label">Lead Source</label>
                    <select name="new_customer[source]" class="form-select">
                        <option value="online">🌐 Online</option>
                        <option value="offline">🏬 Offline Market</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="field-label">Sales Person</label>
                    <input type="text" class="form-control" value="Same as Step 1 above" disabled style="background:#f8fafc;font-size:.8rem;color:#94a3b8;">
                </div>
                <div class="col-12">
                    <label class="field-label">Address</label>
                    <input type="text" name="new_customer[address]" class="form-control" placeholder="Street address, area...">
                </div>
                <div class="col-md-6">
                    <label class="field-label">Company Name</label>
                    <input type="text" name="new_customer[company_name]" class="form-control" placeholder="Optional">
                </div>
                <div class="col-md-6">
                    <label class="field-label">Email</label>
                    <input type="email" name="new_customer[email]" class="form-control" placeholder="Optional">
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Shipping Information (Sender) — optional --}}
<div class="card step-card">
    <div class="step-header" style="background:linear-gradient(135deg,#64748b,#475569);">
        <h6 class="step-title" style="color:#fff;margin:0;"><i class="bi bi-box-seam me-1"></i>Shipping Information (Sender) — Optional</h6>
    </div>
    <div class="card-body px-4 py-3" style="background:#fffdfb;">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="field-label">Shipper Name</label>
                <input type="text" name="shipper_name" class="form-control" placeholder="Sender's name in China">
            </div>
            <div class="col-md-6">
                <label class="field-label">Shipper Telephone</label>
                <input type="text" name="shipper_phone" class="form-control" placeholder="Sender's phone number">
            </div>
            <div class="col-md-6">
                <label class="field-label">Shipper E-mail</label>
                <input type="email" name="shipper_email" class="form-control" placeholder="Optional">
            </div>
            <div class="col-md-6">
                <label class="field-label">Shipper Address</label>
                <input type="text" name="shipper_address" class="form-control" placeholder="Pickup address in China">
            </div>
        </div>
    </div>
</div>

{{-- STEP 3: ITEMS & CN TRACKING --}}
<div class="card step-card">
    <div class="step-header d-flex justify-content-between align-items-center" style="background:linear-gradient(135deg,#0ea5e9,#0284c7);">
        <div style="display:flex;align-items:center;gap:10px;">
            <div class="step-num">3</div>
            <h6 class="step-title"><i class="bi bi-box-seam-fill me-1"></i>Goods & China Tracking</h6>
        </div>
        <button type="button" onclick="addItem()" class="btn btn-sm py-1 px-3" style="background:rgba(255,255,255,.2);color:#fff;border:none;font-weight:600;font-size:.75rem;"><i class="bi bi-plus me-1"></i>Add Item</button>
    </div>
    <div class="card-body p-0" style="background:#fffdfb;">
        <div class="d-none d-md-flex px-4 py-2 border-bottom" style="background:#fafafa;font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.5px;gap:8px;">
            <div style="flex:3;">Product / Goods Name</div>
            <div style="flex:2;">CN Tracking Number</div>
            <div style="width:28px;"></div>
        </div>
        <div id="itemsContainer">
            <div class="d-flex gap-2 align-items-center px-4 py-2 border-bottom item-row">
                <div style="flex:3;min-width:140px;"><input type="text" name="items[0][product_name]" class="form-control form-control-sm" placeholder="e.g. Mobile Cases, Garments" required></div>
                <div style="flex:2;min-width:120px;"><input type="text" name="items[0][china_tracking_number]" class="form-control form-control-sm" placeholder="CN tracking number"></div>
                <input type="hidden" name="items[0][quantity]" value="1">
                <input type="hidden" name="items[0][weight_kg]" value="0">
                <div style="width:28px;"><button type="button" onclick="removeItem(this)" style="width:26px;height:26px;border-radius:6px;border:1px solid #fca5a5;background:#fff;color:#ef4444;cursor:pointer;display:flex;align-items:center;justify-content:center;"><i class="bi bi-x" style="font-size:.8rem;"></i></button></div>
            </div>
        </div>
        <div class="px-4 py-2" style="background:#fafafa;border-top:1px solid #f1f5f9;">
            <div class="d-flex flex-wrap gap-1 align-items-center">
                <span style="font-size:.68rem;color:#94a3b8;font-weight:600;">Quick add:</span>
                <button type="button" onclick="addItem('Mobile Accessories')" style="font-size:.68rem;padding:2px 10px;border-radius:20px;border:1px solid #e2e8f0;background:#fff;color:#475569;cursor:pointer;">+ Mobile</button>
                <button type="button" onclick="addItem('Garments')" style="font-size:.68rem;padding:2px 10px;border-radius:20px;border:1px solid #e2e8f0;background:#fff;color:#475569;cursor:pointer;">+ Garments</button>
                <button type="button" onclick="addItem('Electronics')" style="font-size:.68rem;padding:2px 10px;border-radius:20px;border:1px solid #e2e8f0;background:#fff;color:#475569;cursor:pointer;">+ Electronics</button>
                <button type="button" onclick="addItem('Cosmetics')" style="font-size:.68rem;padding:2px 10px;border-radius:20px;border:1px solid #e2e8f0;background:#fff;color:#475569;cursor:pointer;">+ Cosmetics</button>
                <button type="button" onclick="addItem('Auto Parts')" style="font-size:.68rem;padding:2px 10px;border-radius:20px;border:1px solid #e2e8f0;background:#fff;color:#475569;cursor:pointer;">+ Auto Parts</button>
            </div>
        </div>
    </div>
</div>

</div>

{{-- RIGHT SIDEBAR --}}
<div class="col-lg-4">
    <div class="card mb-3" style="border-radius:16px;border:none;background:linear-gradient(135deg,rgba(255,131,0,.06),rgba(255,131,0,.02));box-shadow:0 2px 12px rgba(15,23,42,.05);">
        <div class="card-body px-4 py-4 text-center">
            <i class="bi bi-info-circle-fill" style="font-size:1.6rem;color:#ff8300;display:block;margin-bottom:8px;"></i>
            <div style="font-size:.85rem;font-weight:700;color:#0f172a;margin-bottom:6px;">Weight & Rates Later</div>
            <div style="font-size:.76rem;color:#64748b;line-height:1.6;">Weight, rates, Speedaf tracking number, aur charges inbound ke waqt enter honge jab parcel China warehouse mein receive ho.</div>
        </div>
    </div>

    <div class="d-grid gap-2">
        <button type="submit" class="btn btn-crm" id="submitBtn" style="padding:12px;font-weight:700;">
            <i class="bi bi-check-circle-fill me-2"></i>Create Air Order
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
})->values()->toJson(JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
@endphp
const allCustomers = {!! $customerJson !!};

function updateSalesAvatar() {
    const sel = document.getElementById('assignedToSelect');
    const opt = sel.options[sel.selectedIndex];
    document.getElementById('salesAvatar').textContent = opt.getAttribute('data-initials') || '?';
}

function setMode(mode) {
    currentMode = mode;
    document.getElementById('existingSection').style.display = mode === 'existing' ? 'block' : 'none';
    document.getElementById('newSection').style.display      = mode === 'new'      ? 'block' : 'none';
    document.getElementById('isNewCustomer').value = mode === 'new' ? '1' : '0';
    document.getElementById('btn-existing').classList.toggle('active-existing', mode === 'existing');
    document.getElementById('btn-new').classList.toggle('active-new', mode === 'new');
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
        '<div onclick="selectCustomer(' + c.id + ',\'' + c.name.replace(/\'/g,"\\'") + '\',\'' + c.mobile + '\',\'' + (c.company||'').replace(/\'/g,"\\'") + '\')" style="padding:9px 16px;cursor:pointer;border-bottom:1px solid #f8fafc;font-size:.82rem;" onmouseover="this.style.background=\'#fff7ed\'" onmouseout="this.style.background=\'#fff\'">' +
        '<div style="font-weight:700;">' + c.name + '</div>' +
        '<div style="font-size:.72rem;color:#94a3b8;">' + c.mobile + (c.company ? ' - ' + c.company : '') + '</div>' +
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

function addItem(name) {
    name = name || '';
    const i = itemIdx++;
    const html = '<div class="d-flex gap-2 align-items-center px-4 py-2 border-bottom item-row">' +
        '<div style="flex:3;min-width:140px;"><input type="text" name="items[' + i + '][product_name]" class="form-control form-control-sm" placeholder="Product name" value="' + name + '" required></div>' +
        '<div style="flex:2;min-width:120px;"><input type="text" name="items[' + i + '][china_tracking_number]" class="form-control form-control-sm" placeholder="CN tracking"></div>' +
        '<input type="hidden" name="items[' + i + '][quantity]" value="1">' +
        '<input type="hidden" name="items[' + i + '][weight_kg]" value="0">' +
        '<div style="width:28px;"><button type="button" onclick="removeItem(this)" style="width:26px;height:26px;border-radius:6px;border:1px solid #fca5a5;background:#fff;color:#ef4444;cursor:pointer;display:flex;align-items:center;justify-content:center;"><i class="bi bi-x" style="font-size:.8rem;"></i></button></div>' +
        '</div>';
    document.getElementById('itemsContainer').insertAdjacentHTML('beforeend', html);
}

function removeItem(btn) {
    if (document.querySelectorAll('.item-row').length <= 1) { alert('At least one item required!'); return; }
    btn.closest('.item-row').remove();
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
</script>
@endpush
