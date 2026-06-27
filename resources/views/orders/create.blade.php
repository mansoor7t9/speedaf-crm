@extends('layouts.app')
@section('title','New Order')
@section('content')

<style>
/* Customer selector */
.customer-mode-btn {
    flex: 1;
    padding: 12px;
    border-radius: 10px;
    border: 2px solid #e2e8f0;
    background: #fff;
    cursor: pointer;
    transition: all .2s;
    text-align: center;
}
.customer-mode-btn.active {
    border-color: var(--crm-primary);
    background: #eff6ff;
    color: var(--crm-primary);
}
.customer-mode-btn .mode-icon {
    font-size: 1.4rem;
    display: block;
    margin-bottom: 4px;
}
.customer-mode-btn .mode-label {
    font-size: .78rem;
    font-weight: 600;
}

/* Customer search */
.customer-search-wrap { position: relative; }
.customer-dropdown {
    position: absolute;
    top: 100%;
    left: 0; right: 0;
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    box-shadow: 0 8px 24px rgba(0,0,0,.1);
    z-index: 999;
    max-height: 260px;
    overflow-y: auto;
    display: none;
}
.customer-dropdown.show { display: block; }
.customer-option {
    padding: 10px 14px;
    cursor: pointer;
    border-bottom: 1px solid #f8fafc;
    transition: background .15s;
}
.customer-option:hover { background: #f8fafc; }
.customer-option:last-child { border-bottom: none; }
.customer-option .co-name { font-weight: 600; font-size: .85rem; }
.customer-option .co-info { font-size: .72rem; color: #94a3b8; }

/* Selected customer card */
.selected-customer-card {
    background: #f0f7ff;
    border: 2px solid #bfdbfe;
    border-radius: 10px;
    padding: 12px 16px;
    display: none;
}
.selected-customer-card.show { display: flex; }

/* Item rows */
.item-row { background: #fff; border-bottom: 1px solid #f1f5f9; padding: 12px 20px; }
.item-row:last-child { border-bottom: none; }
</style>

<div class="page-header">
    <div>
        <h1 class="page-title">New Order</h1>
        <p class="page-subtitle">Create a shipment order for existing or new customer</p>
    </div>
    <a href="{{ route('orders.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Back
    </a>
</div>

<form action="{{ route('orders.store') }}" method="POST" id="orderForm">
@csrf

{{-- Hidden customer fields --}}
<input type="hidden" name="customer_id" id="selectedCustomerId">
<input type="hidden" name="is_new_customer" id="isNewCustomer" value="0">

<div class="row g-4">
<div class="col-lg-8">

    {{-- ═══════════════════════
         STEP 1: CUSTOMER
    ═══════════════════════ --}}
    <div class="card mb-4" style="border:1px solid #f1f5f9;border-radius:16px;overflow:hidden;">
        <div class="card-header py-3 px-4" style="background:#f8fafc;border-bottom:1px solid #f1f5f9;">
            <div class="d-flex align-items-center gap-2">
                <div style="width:24px;height:24px;border-radius:6px;background:var(--crm-primary);color:#fff;display:flex;align-items:center;justify-content:center;font-size:.75rem;font-weight:700;">1</div>
                <h6 class="mb-0 fw-600">Customer</h6>
            </div>
        </div>
        <div class="card-body px-4 py-4">

            {{-- Mode Toggle --}}
            <div class="d-flex gap-2 mb-4">
                <button type="button" class="customer-mode-btn active" id="btn-existing" onclick="setMode('existing')">
                    <span class="mode-icon"><i class="bi bi-person-check-fill" style="color:var(--crm-primary);"></i></span>
                    <span class="mode-label">Existing Customer</span>
                </button>
                <button type="button" class="customer-mode-btn" id="btn-new" onclick="setMode('new')">
                    <span class="mode-icon"><i class="bi bi-person-plus-fill" style="color:#10b981;"></i></span>
                    <span class="mode-label">New Customer</span>
                </button>
            </div>

            {{-- EXISTING CUSTOMER SEARCH --}}
            <div id="existingSection">
                <label class="form-label fw-600" style="font-size:.82rem;">Search Customer</label>
                <div class="customer-search-wrap">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0">
                            <i class="bi bi-search text-muted" style="font-size:.85rem;"></i>
                        </span>
                        <input type="text" id="customerSearch" class="form-control border-start-0 ps-0"
                               placeholder="Type name, mobile or company..."
                               autocomplete="off"
                               oninput="searchCustomers(this.value)">
                    </div>
                    <div class="customer-dropdown" id="customerDropdown">
                        @foreach($customers as $c)
                        <div class="customer-option" onclick="selectCustomer({{ $c->id }}, '{{ addslashes($c->name) }}', '{{ $c->mobile }}', '{{ addslashes($c->company_name ?? '') }}')">
                            <div class="co-name">{{ $c->name }}</div>
                            <div class="co-info">
                                {{ $c->mobile }}
                                @if($c->company_name) · {{ $c->company_name }}@endif
                                @if($c->city) · {{ $c->city }}@endif
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>

                {{-- Selected customer display --}}
                <div class="selected-customer-card mt-3" id="selectedCard" style="display:none;">
                    <div style="width:40px;height:40px;border-radius:10px;background:var(--crm-primary);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.9rem;flex-shrink:0;" id="selAvatar">?</div>
                    <div style="flex:1;margin-left:12px;">
                        <div style="font-weight:700;font-size:.9rem;" id="selName">—</div>
                        <div style="font-size:.78rem;color:#64748b;" id="selInfo">—</div>
                    </div>
                    <button type="button" onclick="clearCustomer()" style="background:none;border:none;color:#94a3b8;cursor:pointer;font-size:1.2rem;">×</button>
                </div>

                @if($customers->isEmpty())
                <div class="mt-2 p-3 rounded-3" style="background:#fef3c7;border:1px solid #fcd34d;font-size:.8rem;color:#92400e;">
                    <i class="bi bi-exclamation-triangle me-1"></i>
                    No customers yet. <a href="#" onclick="setMode('new');return false;" style="color:#92400e;font-weight:700;">Create a new customer</a> below.
                </div>
                @endif
            </div>

            {{-- NEW CUSTOMER FORM --}}
            <div id="newSection" style="display:none;">
                <div class="p-3 rounded-3 mb-3" style="background:#f0fdf4;border:1px solid #bbf7d0;font-size:.8rem;color:#14532d;">
                    <i class="bi bi-info-circle me-1"></i>
                    Customer will be automatically created and added when order is saved.
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-600" style="font-size:.82rem;">Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="new_customer[name]" id="nc_name" class="form-control" placeholder="Customer full name">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-600" style="font-size:.82rem;">Mobile <span class="text-danger">*</span></label>
                        <input type="text" name="new_customer[mobile]" id="nc_mobile" class="form-control" placeholder="03XX-XXXXXXX">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-600" style="font-size:.82rem;">WhatsApp</label>
                        <input type="text" name="new_customer[whatsapp]" class="form-control" placeholder="Same as mobile?">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-600" style="font-size:.82rem;">Company Name</label>
                        <input type="text" name="new_customer[company_name]" class="form-control" placeholder="Optional">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-600" style="font-size:.82rem;">City</label>
                        <select name="new_customer[city]" class="form-select">
                            <option value="">— Select City —</option>
                            @foreach(['Karachi','Lahore','Islamabad','Rawalpindi','Faisalabad','Multan','Peshawar','Quetta','Sialkot','Gujranwala','Hyderabad'] as $city)
                            <option>{{ $city }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-600" style="font-size:.82rem;">Email</label>
                        <input type="email" name="new_customer[email]" class="form-control" placeholder="Optional">
                    </div>
                </div>
            </div>

        </div>
    </div>

    {{-- ═══════════════════════
         STEP 2: SHIPMENT INFO
    ═══════════════════════ --}}
    <div class="card mb-4" style="border:1px solid #f1f5f9;border-radius:16px;overflow:hidden;">
        <div class="card-header py-3 px-4" style="background:#f8fafc;border-bottom:1px solid #f1f5f9;">
            <div class="d-flex align-items-center gap-2">
                <div style="width:24px;height:24px;border-radius:6px;background:var(--crm-primary);color:#fff;display:flex;align-items:center;justify-content:center;font-size:.75rem;font-weight:700;">2</div>
                <h6 class="mb-0 fw-600">Shipment Details</h6>
            </div>
        </div>
        <div class="card-body px-4 py-4">
            <div class="row g-3">
                {{-- Shipment Type --}}
                <div class="col-12">
                    <label class="form-label fw-600" style="font-size:.82rem;">Shipment Type <span class="text-danger">*</span></label>
                    <div class="d-flex gap-2">
                        <label class="customer-mode-btn active" id="lbl-air" style="max-width:160px;" onclick="setShipType('air',this)">
                            <input type="radio" name="shipment_type" value="air" checked style="display:none;">
                            <span class="mode-icon">✈️</span>
                            <span class="mode-label">Air Cargo</span>
                        </label>
                        <label class="customer-mode-btn" id="lbl-sea" style="max-width:160px;" onclick="setShipType('sea',this)">
                            <input type="radio" name="shipment_type" value="sea" style="display:none;">
                            <span class="mode-icon">🚢</span>
                            <span class="mode-label">Sea Cargo</span>
                        </label>
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-600" style="font-size:.82rem;">Origin City (China) <span class="text-danger">*</span></label>
                    <select name="origin_city" class="form-select" required>
                        @foreach(['Guangzhou','Shenzhen','Shanghai','Yiwu','Beijing','Ningbo','Hangzhou','Dongguan','Chengdu','Fuzhou'] as $c)
                        <option>{{ $c }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-600" style="font-size:.82rem;">Destination City</label>
                    <select name="destination_city" class="form-select">
                        @foreach(['Karachi','Lahore','Islamabad','Rawalpindi','Faisalabad','Multan','Peshawar','Quetta'] as $c)
                        <option>{{ $c }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label fw-600" style="font-size:.82rem;">Cargo Description</label>
                    <textarea name="cargo_description" class="form-control" rows="2" placeholder="e.g. Mobile accessories, Garments, Electronics..."></textarea>
                </div>
                <div class="col-12">
                    <label class="form-label fw-600" style="font-size:.82rem;">Special Instructions</label>
                    <textarea name="special_instructions" class="form-control" rows="2" placeholder="Handle with care, fragile items..."></textarea>
                </div>
            </div>
        </div>
    </div>

    {{-- ═══════════════════════
         STEP 3: ITEMS
    ═══════════════════════ --}}
    <div class="card mb-4" style="border:1px solid #f1f5f9;border-radius:16px;overflow:hidden;">
        <div class="card-header py-3 px-4 d-flex justify-content-between align-items-center" style="background:#f8fafc;border-bottom:1px solid #f1f5f9;">
            <div class="d-flex align-items-center gap-2">
                <div style="width:24px;height:24px;border-radius:6px;background:var(--crm-primary);color:#fff;display:flex;align-items:center;justify-content:center;font-size:.75rem;font-weight:700;">3</div>
                <h6 class="mb-0 fw-600">Items & China Tracking Numbers</h6>
            </div>
            <button type="button" class="btn btn-sm btn-outline-primary" onclick="addItem()" style="font-size:.78rem;">
                <i class="bi bi-plus me-1"></i>Add Item
            </button>
        </div>

        {{-- Column headers --}}
        <div class="d-none d-md-flex px-5 py-2 border-bottom" style="background:#fafafa;font-size:.68rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.5px;gap:8px;">
            <div style="flex:3;">Product / Goods</div>
            <div style="flex:2;">CN Tracking #</div>
            <div style="flex:.8;text-align:center;">Qty</div>
            <div style="flex:.8;text-align:center;">Weight</div>
            <div style="width:32px;"></div>
        </div>

        <div id="itemsContainer">
            <div class="item-row d-flex flex-wrap gap-2 align-items-start" data-index="0">
                <div style="flex:3;min-width:140px;">
                    <input type="text" name="items[0][product_name]" class="form-control form-control-sm"
                           placeholder="e.g. Mobile Cases, Fabric, Electronics" required>
                </div>
                <div style="flex:2;min-width:120px;">
                    <input type="text" name="items[0][china_tracking_number]" class="form-control form-control-sm"
                           placeholder="CN tracking number">
                </div>
                <div style="flex:.8;min-width:60px;">
                    <input type="number" name="items[0][quantity]" class="form-control form-control-sm text-center" value="1" min="1">
                </div>
                <div style="flex:.8;min-width:70px;">
                    <input type="number" name="items[0][weight_kg]" class="form-control form-control-sm text-center weight-inp"
                           value="0" step="0.01" oninput="calcTotal()">
                </div>
                <div style="width:32px;">
                    <button type="button" onclick="removeItem(this)"
                            style="width:28px;height:30px;border-radius:6px;border:1px solid #fca5a5;background:#fff;color:#ef4444;cursor:pointer;display:flex;align-items:center;justify-content:center;">
                        <i class="bi bi-x" style="font-size:.85rem;"></i>
                    </button>
                </div>
                <div class="w-100 mt-1">
                    <input type="text" name="items[0][notes]" class="form-control form-control-sm"
                           placeholder="Notes (optional)..." style="font-size:.78rem;">
                </div>
            </div>
        </div>

        {{-- Quick add --}}
        <div class="px-4 py-3" style="background:#fafafa;border-top:1px solid #f1f5f9;">
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <span style="font-size:.72rem;color:#94a3b8;font-weight:600;">QUICK ADD:</span>
                @foreach(['Mobile Accessories','Garments / Fabric','Electronics','Cosmetics','Toys','Household Items','Auto Parts'] as $cat)
                <button type="button" onclick="addItem('{{ $cat }}')"
                        style="font-size:.72rem;padding:3px 10px;border-radius:20px;border:1px solid #e2e8f0;background:#fff;color:#475569;cursor:pointer;transition:all .15s;"
                        onmouseover="this.style.borderColor='var(--crm-primary)';this.style.color='var(--crm-primary)'"
                        onmouseout="this.style.borderColor='#e2e8f0';this.style.color='#475569'">
                    + {{ $cat }}
                </button>
                @endforeach
            </div>
        </div>
    </div>

</div>

{{-- RIGHT SIDEBAR --}}
<div class="col-lg-4">

    {{-- Rate & Charges --}}
    <div class="card mb-4" style="border:2px solid var(--crm-primary);border-radius:16px;overflow:hidden;">
        <div class="card-header py-3 px-4" style="background:var(--crm-primary);">
            <h6 class="mb-0 fw-600 text-white">💰 Rates & Charges</h6>
        </div>
        <div class="card-body px-4 py-4">
            <div id="airRateSection" class="mb-3">
                <label class="form-label fw-600" style="font-size:.82rem;">Rate per KG (PKR)</label>
                <input type="number" name="rate_per_kg" class="form-control" value="0" step="0.01" oninput="calcTotal()">
            </div>
            <div id="seaRateSection" class="mb-3 d-none">
                <label class="form-label fw-600" style="font-size:.82rem;">Rate per CBM (PKR)</label>
                <input type="number" name="rate_per_cbm" class="form-control" value="0" step="0.01" oninput="calcTotal()">
            </div>
            <div class="mb-3">
                <label class="form-label fw-600" style="font-size:.82rem;">Customs Charges</label>
                <input type="number" name="customs_charges" class="form-control extra-charge" value="0" step="0.01" oninput="calcTotal()">
            </div>
            <div class="mb-3">
                <label class="form-label fw-600" style="font-size:.82rem;">Handling Charges</label>
                <input type="number" name="handling_charges" class="form-control extra-charge" value="0" step="0.01" oninput="calcTotal()">
            </div>
            <div class="mb-3">
                <label class="form-label fw-600" style="font-size:.82rem;">Delivery Charges</label>
                <input type="number" name="delivery_charges" class="form-control extra-charge" value="0" step="0.01" oninput="calcTotal()">
            </div>
            <div class="mb-2">
                <label class="form-label fw-600" style="font-size:.82rem;">Additional Charges</label>
                <input type="number" name="additional_charges" class="form-control extra-charge" value="0" step="0.01" oninput="calcTotal()">
                <input type="text" name="additional_charges_note" class="form-control mt-1" style="font-size:.78rem;" placeholder="Note for additional charges...">
            </div>
        </div>
    </div>

    {{-- Live Summary --}}
    <div class="card mb-4" style="border:1px solid #f1f5f9;border-radius:16px;overflow:hidden;">
        <div class="card-body px-4 py-4">
            <div style="font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:1px;margin-bottom:14px;">ORDER SUMMARY</div>
            @foreach([
                ['Total Weight','#totalWeight','—'],
                ['Freight Amount','#freightAmt','PKR 0'],
                ['Extra Charges','#extraAmt','PKR 0'],
            ] as [$l,$id,$def])
            <div class="d-flex justify-content-between py-2" style="border-bottom:1px solid #f8fafc;font-size:.82rem;">
                <span style="color:#64748b;">{{ $l }}</span>
                <span class="fw-600" id="{{ ltrim($id,'#') }}">{{ $def }}</span>
            </div>
            @endforeach
            <div class="d-flex justify-content-between pt-3 mt-1">
                <span style="font-weight:700;font-size:.9rem;">TOTAL</span>
                <span style="font-weight:800;font-size:1.3rem;color:var(--crm-primary);" id="totalAmt">PKR 0</span>
            </div>
        </div>
    </div>

    {{-- Sales Person --}}
    <div class="card mb-4" style="border:2px solid #2563eb;border-radius:16px;overflow:hidden;">
        <div class="card-header py-3 px-4" style="background:#2563eb;">
            <h6 class="mb-0 fw-700 text-white" style="font-size:.85rem;">
                <i class="bi bi-person-badge-fill me-2"></i>Sales Person
            </h6>
        </div>
        <div class="card-body px-4 py-3">
            <select name="assigned_to" class="form-select" required>
                @foreach($employees as $emp)
                <option value="{{ $emp->id }}" {{ $emp->id === auth()->id() ? 'selected' : '' }}>
                    {{ $emp->name }}{{ $emp->id === auth()->id() ? ' (me)' : '' }} — {{ ucfirst($emp->role ?? 'staff') }}
                </option>
                @endforeach
            </select>
            <div class="mt-2" style="font-size:.72rem;color:#64748b;">
                <i class="bi bi-info-circle me-1"></i>Is order ki sales is person ke record mein jayegi
            </div>
        </div>
    </div>

    <div class="d-grid gap-2">
        <button type="submit" class="btn btn-crm btn-lg" id="submitBtn">
            <i class="bi bi-check-circle-fill me-2"></i>Create Order
        </button>
        <a href="{{ route('orders.index') }}" class="btn btn-outline-secondary">Cancel</a>
    </div>

</div>
</div>
</form>

@endsection

@push('scripts')
<script>
let itemIdx = 1;
let currentMode = 'existing';

// ── Customer Mode ──────────────────────────────────
function setMode(mode) {
    currentMode = mode;
    document.getElementById('existingSection').style.display = mode === 'existing' ? 'block' : 'none';
    document.getElementById('newSection').style.display      = mode === 'new'      ? 'block' : 'none';
    document.getElementById('btn-existing').classList.toggle('active', mode === 'existing');
    document.getElementById('btn-new').classList.toggle('active', mode === 'new');
    document.getElementById('isNewCustomer').value = mode === 'new' ? '1' : '0';
    if (mode === 'new') {
        document.getElementById('selectedCustomerId').value = '';
        clearCustomer();
    }
}

// ── Customer Search ────────────────────────────────
const allCustomers = @json($customers->map(fn($c) => ['id'=>$c->id,'name'=>$c->name,'mobile'=>$c->mobile,'company'=>$c->company_name,'city'=>$c->city]));

function searchCustomers(q) {
    const dd = document.getElementById('customerDropdown');
    if (!q.trim()) { dd.classList.remove('show'); return; }
    const filtered = allCustomers.filter(c =>
        c.name.toLowerCase().includes(q.toLowerCase()) ||
        (c.mobile && c.mobile.includes(q)) ||
        (c.company && c.company.toLowerCase().includes(q.toLowerCase()))
    );
    dd.innerHTML = filtered.length
        ? filtered.map(c => `
            <div class="customer-option" onclick="selectCustomer(${c.id},'${c.name.replace(/'/g,"\\'")}','${c.mobile}','${(c.company||'').replace(/'/g,"\\'")}')">
                <div class="co-name">${c.name}</div>
                <div class="co-info">${c.mobile}${c.company?' · '+c.company:''}${c.city?' · '+c.city:''}</div>
            </div>`).join('')
        : '<div class="customer-option" style="color:#94a3b8;font-size:.82rem;pointer-events:none;">No customers found — <a href="#" onclick="setMode(\'new\');return false;" style="color:var(--crm-primary);">Create new</a></div>';
    dd.classList.add('show');
}

function selectCustomer(id, name, mobile, company) {
    document.getElementById('selectedCustomerId').value = id;
    document.getElementById('customerSearch').value = name;
    document.getElementById('customerDropdown').classList.remove('show');

    const card = document.getElementById('selectedCard');
    document.getElementById('selAvatar').textContent = name.substring(0,2).toUpperCase();
    document.getElementById('selName').textContent = name;
    document.getElementById('selInfo').textContent = mobile + (company ? ' · ' + company : '');
    card.style.display = 'flex';
}

function clearCustomer() {
    document.getElementById('selectedCustomerId').value = '';
    document.getElementById('customerSearch').value = '';
    document.getElementById('selectedCard').style.display = 'none';
}

// Close dropdown on outside click
document.addEventListener('click', e => {
    if (!e.target.closest('.customer-search-wrap'))
        document.getElementById('customerDropdown').classList.remove('show');
});

// ── Shipment Type ──────────────────────────────────
function setShipType(type, el) {
    document.querySelectorAll('#lbl-air,#lbl-sea').forEach(l => l.classList.remove('active'));
    el.classList.add('active');
    el.querySelector('input').checked = true;
    document.getElementById('airRateSection').classList.toggle('d-none', type !== 'air');
    document.getElementById('seaRateSection').classList.toggle('d-none', type !== 'sea');
    calcTotal();
}

// ── Items ──────────────────────────────────────────
function addItem(name = '') {
    const i = itemIdx++;
    const html = `
    <div class="item-row d-flex flex-wrap gap-2 align-items-start" data-index="${i}">
        <div style="flex:3;min-width:140px;">
            <input type="text" name="items[${i}][product_name]" class="form-control form-control-sm"
                   placeholder="Product / goods name" value="${name}" required>
        </div>
        <div style="flex:2;min-width:120px;">
            <input type="text" name="items[${i}][china_tracking_number]" class="form-control form-control-sm"
                   placeholder="CN tracking #">
        </div>
        <div style="flex:.8;min-width:60px;">
            <input type="number" name="items[${i}][quantity]" class="form-control form-control-sm text-center" value="1" min="1">
        </div>
        <div style="flex:.8;min-width:70px;">
            <input type="number" name="items[${i}][weight_kg]" class="form-control form-control-sm text-center weight-inp"
                   value="0" step="0.01" oninput="calcTotal()">
        </div>
        <div style="width:32px;">
            <button type="button" onclick="removeItem(this)"
                    style="width:28px;height:30px;border-radius:6px;border:1px solid #fca5a5;background:#fff;color:#ef4444;cursor:pointer;display:flex;align-items:center;justify-content:center;">
                <i class="bi bi-x" style="font-size:.85rem;"></i>
            </button>
        </div>
        <div class="w-100 mt-1">
            <input type="text" name="items[${i}][notes]" class="form-control form-control-sm"
                   placeholder="Notes (optional)..." style="font-size:.78rem;">
        </div>
    </div>`;
    document.getElementById('itemsContainer').insertAdjacentHTML('beforeend', html);
}

function removeItem(btn) {
    const rows = document.querySelectorAll('.item-row');
    if (rows.length <= 1) { alert('At least one item required!'); return; }
    btn.closest('.item-row').remove();
    calcTotal();
}

// ── Totals ─────────────────────────────────────────
function calcTotal() {
    const totalWt = [...document.querySelectorAll('.weight-inp')].reduce((s,el) => s+(parseFloat(el.value)||0), 0);
    const type    = document.querySelector('[name="shipment_type"]:checked')?.value || 'air';
    const rateKg  = parseFloat(document.querySelector('[name="rate_per_kg"]')?.value) || 0;
    const freight = type === 'air' ? totalWt * rateKg : 0;
    const extra   = [...document.querySelectorAll('.extra-charge')].reduce((s,el) => s+(parseFloat(el.value)||0), 0);
    const total   = freight + extra;

    document.getElementById('totalWeight').textContent = totalWt.toFixed(2) + ' kg';
    document.getElementById('freightAmt').textContent  = 'PKR ' + freight.toLocaleString('en-PK');
    document.getElementById('extraAmt').textContent    = 'PKR ' + extra.toLocaleString('en-PK');
    document.getElementById('totalAmt').textContent    = 'PKR ' + total.toLocaleString('en-PK');
}

// ── Form Validation ────────────────────────────────
document.getElementById('orderForm').addEventListener('submit', function(e) {
    if (currentMode === 'existing' && !document.getElementById('selectedCustomerId').value) {
        e.preventDefault();
        alert('Please select a customer or create a new one!');
        document.getElementById('customerSearch').focus();
        return;
    }
    if (currentMode === 'new') {
        const name   = document.getElementById('nc_name').value.trim();
        const mobile = document.getElementById('nc_mobile').value.trim();
        if (!name || !mobile) {
            e.preventDefault();
            alert('Please enter customer name and mobile!');
            return;
        }
    }
    document.getElementById('submitBtn').disabled = true;
    document.getElementById('submitBtn').innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Creating...';
});

// Init
calcTotal();
document.getElementById('lbl-air').classList.add('active');
</script>
@endpush
