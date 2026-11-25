@extends('layouts.app')
@section('title','New Sea Order')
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
.warehouse-btn { flex: 1; padding: 16px 10px; border-radius: 12px; border: 2px solid #e2e8f0; background: #fff; cursor: pointer; font-weight: 700; font-size: .85rem; transition: all .15s; text-align: center; }
.warehouse-btn.selected { border-color: #0ea5e9; background: #f0f9ff; box-shadow: 0 3px 10px rgba(14,165,233,.15); }
</style>

<div class="page-header">
    <div><h1 class="page-title"><i class="bi bi-water me-2" style="color:#0ea5e9;"></i>New Sea Order</h1><p class="page-subtitle">Create a China → Pakistan sea shipment</p></div>
    <a href="{{ route('sea.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<form action="{{ route('sea.store') }}" method="POST" id="seaForm">
@csrf
<input type="hidden" name="customer_id" id="selectedCustomerId">
<input type="hidden" name="is_new_customer" id="isNewCustomer" value="0">
<input type="hidden" name="origin_city" id="warehouseInput" value="Yiwu">
<input type="hidden" name="destination_city" value="Pakistan">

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

{{-- STEP 3: WAREHOUSE & CARGO --}}
<div class="card step-card">
    <div class="step-header" style="background:linear-gradient(135deg,#0ea5e9,#0284c7);">
        <div class="step-num">3</div>
        <h6 class="step-title"><i class="bi bi-building-fill me-1"></i>Warehouse & Cargo Details</h6>
    </div>
    <div class="card-body px-4 py-3" style="background:#fffdfb;">
        <label class="field-label">Which China warehouse will receive the goods? *</label>
        <div class="d-flex gap-3 mb-3">
            <button type="button" id="wh-yiwu" onclick="selectWarehouse('Yiwu')" class="warehouse-btn selected">
                <i class="bi bi-building d-block mb-1" style="font-size:1.2rem;color:#0ea5e9;"></i>Yiwu
            </button>
            <button type="button" id="wh-foshan" onclick="selectWarehouse('Foshan')" class="warehouse-btn">
                <i class="bi bi-building d-block mb-1" style="font-size:1.2rem;color:#0ea5e9;"></i>Foshan
            </button>
        </div>
        <label class="field-label">Inbound date *</label>
        <input type="date" name="inbound_date" class="form-control mb-3" value="{{ now()->format('Y-m-d') }}" required style="max-width:220px;">
        <label class="field-label">Cargo Description</label>
        <textarea name="cargo_description" class="form-control" rows="2" placeholder="e.g. Garments, Machinery parts..."></textarea>
    </div>
</div>

{{-- SHIPPING INFORMATION (Sender / Shipper details in China) --}}
<div class="card step-card">
    <div class="step-header"><i class="bi bi-box-seam"></i> Shipping Information (Sender)</div>
    <div class="row g-3 p-3">
        <div class="col-md-6">
            <label class="field-label">Shipper Name</label>
            <input type="text" name="shipper_name" class="form-control" placeholder="e.g. Fan Danping">
        </div>
        <div class="col-md-6">
            <label class="field-label">Shipper Telephone</label>
            <input type="text" name="shipper_phone" class="form-control" placeholder="e.g. 13560129365">
        </div>
        <div class="col-md-6">
            <label class="field-label">Shipper E-mail (optional)</label>
            <input type="email" name="shipper_email" class="form-control" placeholder="e.g. sender@example.com">
        </div>
        <div class="col-md-6">
            <label class="field-label">Shipper Address</label>
            <input type="text" name="shipper_address" class="form-control" placeholder="Full pickup address in China">
        </div>
    </div>
</div>

{{-- STEP 4: ITEMS & CN TRACKING --}}
<div class="card step-card">
    <div class="step-header d-flex justify-content-between align-items-center" style="background:linear-gradient(135deg,#8b5cf6,#7c3aed);">
        <div style="display:flex;align-items:center;gap:10px;">
            <div class="step-num">4</div>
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
                <div style="flex:3;min-width:140px;"><input type="text" name="items[0][product_name]" class="form-control form-control-sm" placeholder="Product name" required></div>
                <div style="flex:2;min-width:120px;"><input type="text" name="items[0][china_tracking_number]" class="form-control form-control-sm" placeholder="CN tracking number"></div>
                <input type="hidden" name="items[0][quantity]" value="1">
                <input type="hidden" name="items[0][weight_kg]" value="0">
                <div style="width:28px;"><button type="button" onclick="removeItem(this)" style="width:26px;height:26px;border-radius:6px;border:1px solid #fca5a5;background:#fff;color:#ef4444;cursor:pointer;display:flex;align-items:center;justify-content:center;"><i class="bi bi-x" style="font-size:.8rem;"></i></button></div>
            </div>
        </div>
        <div class="px-4 py-2" style="background:#fafafa;border-top:1px solid #f1f5f9;">
            <div class="d-flex flex-wrap gap-1 align-items-center">
                <span style="font-size:.68rem;color:#94a3b8;font-weight:600;">Quick add:</span>
                @foreach(['Garments','Electronics','Machinery','Cosmetics','Textiles','Toys','Furniture'] as $item)
                <button type="button" onclick="addItem('{{ $item }}')" style="font-size:.68rem;padding:2px 10px;border-radius:20px;border:1px solid #e2e8f0;background:#fff;color:#475569;cursor:pointer;">+ {{ $item }}</button>
                @endforeach
            </div>
        </div>
    </div>
</div>

</div>

{{-- RIGHT SIDEBAR --}}
<div class="col-lg-4">
    <div class="card mb-3" style="border-radius:16px;border:none;background:linear-gradient(135deg,rgba(14,165,233,.06),rgba(14,165,233,.02));box-shadow:0 2px 12px rgba(15,23,42,.05);">
        <div class="card-body px-4 py-4 text-center">
            <i class="bi bi-info-circle-fill" style="font-size:1.6rem;color:#0ea5e9;display:block;margin-bottom:8px;"></i>
            <div style="font-size:.85rem;font-weight:700;color:#0f172a;margin-bottom:6px;">CBM & Rates Later</div>
            <div style="font-size:.76rem;color:#64748b;line-height:1.6;">CBM, gross weight, cost/selling price, aur carton count inbound ke waqt enter honge jab shipment mark ho.</div>
        </div>
    </div>

    <div class="d-grid gap-2">
        <button type="submit" class="btn fw-700" id="submitBtn" style="background:linear-gradient(135deg,#ff8300,#e67600);color:#fff;padding:12px;border:none;border-radius:8px;font-size:.92rem;box-shadow:0 4px 14px rgba(255,131,0,.35);">
            <i class="bi bi-check-circle-fill me-2"></i>Create Sea Order
        </button>
        <a href="{{ route('sea.index') }}" class="btn btn-outline-secondary btn-sm">Cancel</a>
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
    return ['id'=>$c->id,'name'=>$c->name,'mobile'=>$c->mobile,'company'=>$c->company_name];
})->values()->toJson(JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
@endphp
const allCustomers = {!! $customerJson !!};

function updateSalesAvatar() {
    const sel = document.getElementById('assignedToSelect');
    const opt = sel.options[sel.selectedIndex];
    document.getElementById('salesAvatar').textContent = opt.getAttribute('data-initials') || '?';
}

function selectWarehouse(name) {
    document.getElementById('warehouseInput').value = name;
    document.getElementById('wh-yiwu').classList.toggle('selected', name === 'Yiwu');
    document.getElementById('wh-foshan').classList.toggle('selected', name === 'Foshan');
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

document.getElementById('seaForm').addEventListener('submit', function(e) {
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
