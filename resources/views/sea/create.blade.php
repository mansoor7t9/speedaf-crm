@extends('layouts.app')
@section('title','New Sea Order')
@section('content')

<div class="page-header">
    <div><h1 class="page-title"><i class="bi bi-water me-2" style="color:#0ea5e9;"></i>New Sea Order</h1></div>
    <a href="{{ route('sea.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<form action="{{ route('sea.store') }}" method="POST" id="seaForm">
@csrf
<input type="hidden" name="customer_id" id="selectedCustomerId">
<input type="hidden" name="is_new_customer" id="isNewCustomer" value="0">
<input type="hidden" name="assigned_to" id="assignedToInput" value="{{ auth()->id() }}">

<div class="row g-3">
<div class="col-lg-8">

{{-- Customer --}}
<div class="card mb-3" style="border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;">
    <div class="card-header py-2 px-4" style="background:#f8fafc;">
        <h6 class="mb-0 fw-600" style="font-size:.82rem;">Customer</h6>
    </div>
    <div class="card-body px-4 py-3">
        <div class="d-flex gap-2 mb-3">
            <button type="button" id="btn-existing" onclick="setMode('existing')"
                style="flex:1;padding:8px;border-radius:8px;border:2px solid #ff8300;background:#fff7ed;cursor:pointer;font-weight:600;font-size:.78rem;">
                <i class="bi bi-person-check-fill d-block mb-1" style="font-size:1rem;color:#ff8300;"></i>Existing
            </button>
            <button type="button" id="btn-new" onclick="setMode('new')"
                style="flex:1;padding:8px;border-radius:8px;border:2px solid #e2e8f0;background:#fff;cursor:pointer;font-weight:600;font-size:.78rem;">
                <i class="bi bi-person-plus-fill d-block mb-1" style="font-size:1rem;color:#10b981;"></i>New Customer
            </button>
        </div>
        <div id="existingSection">
            <div class="input-group input-group-sm mb-2">
                <span class="input-group-text border-end-0"><i class="bi bi-search" style="font-size:.75rem;color:#94a3b8;"></i></span>
                <input type="text" id="customerSearch" class="form-control border-start-0" placeholder="Name, mobile..." oninput="searchCustomers(this.value)">
            </div>
            <div id="customerDropdown" style="display:none;border:1px solid #e2e8f0;border-radius:8px;background:#fff;box-shadow:0 8px 24px rgba(0,0,0,.1);max-height:200px;overflow-y:auto;z-index:100;position:relative;"></div>
            <div id="selectedCard" style="display:none;background:#fff7ed;border:1.5px solid #fed7aa;border-radius:8px;padding:10px 14px;margin-top:6px;align-items:center;gap:10px;">
                <div id="selAvatar" style="width:32px;height:32px;border-radius:8px;background:#ff8300;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.75rem;flex-shrink:0;">?</div>
                <div style="flex:1;"><div id="selName" class="fw-600" style="font-size:.83rem;"></div><div id="selInfo" style="font-size:.72rem;color:#64748b;"></div></div>
                <button type="button" onclick="clearCustomer()" style="background:none;border:none;color:#94a3b8;cursor:pointer;font-size:1.1rem;">x</button>
            </div>
        </div>
        <div id="newSection" style="display:none;">
            <div class="row g-2">
                <div class="col-md-6"><label class="form-label mb-1" style="font-size:.75rem;font-weight:700;">Full Name *</label><input type="text" name="new_customer[name]" id="nc_name" class="form-control form-control-sm" placeholder="Customer name"></div>
                <div class="col-md-6"><label class="form-label mb-1" style="font-size:.75rem;font-weight:700;">Mobile *</label><input type="text" name="new_customer[mobile]" id="nc_mobile" class="form-control form-control-sm" placeholder="03XX-XXXXXXX"></div>
                <div class="col-md-6"><label class="form-label mb-1" style="font-size:.75rem;font-weight:700;">City</label>
                    <select name="new_customer[city]" class="form-select form-select-sm"><option value="">Select</option><option>Karachi</option><option>Lahore</option><option>Islamabad</option><option>Rawalpindi</option><option>Faisalabad</option><option>Multan</option></select>
                </div>
                <div class="col-md-6"><label class="form-label mb-1" style="font-size:.75rem;font-weight:700;">Company</label><input type="text" name="new_customer[company_name]" class="form-control form-control-sm" placeholder="Optional"></div>
            </div>
        </div>
    </div>
</div>

{{-- Cargo Details --}}
<div class="card mb-3" style="border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;">
    <div class="card-header py-2 px-4" style="background:#f8fafc;">
        <h6 class="mb-0 fw-600" style="font-size:.82rem;"><i class="bi bi-water me-2" style="color:#0ea5e9;"></i>Sea Cargo Details</h6>
    </div>
    <div class="card-body px-4 py-3">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label mb-1" style="font-size:.75rem;font-weight:700;">China Warehouse</label>
                <select name="origin_city" class="form-select form-select-sm">
                    <option>Yiwu</option>
                    <option>Foshan</option>
                    <option>Guangzhou</option>
                    <option>Shenzhen</option>
                    <option>Shanghai</option>
                    <option>Ningbo</option>
                    <option>Tianjin</option>
                    <option>Qingdao</option>
                    <option>Dongguan</option>
                    <option>Hangzhou</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label mb-1" style="font-size:.75rem;font-weight:700;">Destination Port</label>
                <select name="destination_city" class="form-select form-select-sm">
                    <option>Karachi</option>
                    <option>Port Qasim</option>
                </select>
            </div>
            <div class="col-12">
                <label class="form-label mb-1" style="font-size:.75rem;font-weight:700;">Cargo Description</label>
                <textarea name="cargo_description" class="form-control form-control-sm" rows="2" placeholder="e.g. Garments, Machinery parts..."></textarea>
            </div>
        </div>
    </div>
</div>

{{-- Items --}}
<div class="card mb-3" style="border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;">
    <div class="card-header py-2 px-4 d-flex justify-content-between align-items-center" style="background:#f8fafc;">
        <h6 class="mb-0 fw-600" style="font-size:.82rem;">Goods & CN Tracking</h6>
        <button type="button" onclick="addItem()" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size:.75rem;"><i class="bi bi-plus me-1"></i>Add</button>
    </div>
    <div class="card-body p-0">
        <div class="d-none d-md-flex px-4 py-1 border-bottom" style="background:#fafafa;font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;gap:8px;">
            <div style="flex:3;">Product / Goods</div>
            <div style="flex:2;">CN Tracking</div>
            <div style="width:28px;"></div>
        </div>
        <div id="itemsContainer">
            <div class="d-flex gap-2 align-items-center px-4 py-2 border-bottom item-row">
                <div style="flex:3;min-width:140px;"><input type="text" name="items[0][product_name]" class="form-control form-control-sm" placeholder="Product name" required></div>
                <div style="flex:2;min-width:120px;"><input type="text" name="items[0][china_tracking_number]" class="form-control form-control-sm" placeholder="CN tracking"></div>
                <input type="hidden" name="items[0][quantity]" value="1">
                <input type="hidden" name="items[0][weight_kg]" value="0">
                <div style="width:28px;"><button type="button" onclick="removeItem(this)" style="width:26px;height:26px;border-radius:6px;border:1px solid #fca5a5;background:#fff;color:#ef4444;cursor:pointer;"><i class="bi bi-x" style="font-size:.8rem;"></i></button></div>
            </div>
        </div>
        <div class="px-4 py-2" style="background:#fafafa;border-top:1px solid #f1f5f9;">
            <div class="d-flex flex-wrap gap-1">
                <span style="font-size:.68rem;color:#94a3b8;font-weight:600;">Quick:</span>
                @foreach(['Garments','Electronics','Machinery','Cosmetics','Textiles','Toys','Furniture'] as $item)
                <button type="button" onclick="addItem('{{ $item }}')" style="font-size:.68rem;padding:2px 8px;border-radius:20px;border:1px solid #e2e8f0;background:#fff;color:#475569;cursor:pointer;">+ {{ $item }}</button>
                @endforeach
            </div>
        </div>
    </div>
</div>

</div>

{{-- Sidebar --}}
<div class="col-lg-4">
    {{-- Sales Person Card --}}
    <div class="card mb-3" style="border:2px solid #ff8300;border-radius:12px;overflow:hidden;">
        <div class="card-header py-2 px-4" style="background:#ff8300;">
            <h6 class="mb-0 fw-700 text-white" style="font-size:.82rem;"><i class="bi bi-person-badge-fill me-2"></i>Sales Person</h6>
        </div>
        <div class="card-body px-4 py-3" id="salesPersonDisplay">
            <div class="d-flex align-items-center gap-3">
                <div style="width:38px;height:38px;border-radius:10px;background:linear-gradient(135deg,#ff8300,#ffb347);display:flex;align-items:center;justify-content:center;color:#fff;font-weight:800;font-size:.85rem;flex-shrink:0;">
                    {{ strtoupper(substr(auth()->user()->name,0,2)) }}
                </div>
                <div style="flex:1;">
                    <div style="font-weight:700;font-size:.85rem;color:#0f172a;" id="spName">{{ auth()->user()->name }} (me)</div>
                    <div style="font-size:.72rem;color:#94a3b8;" id="spRole">{{ ucfirst(auth()->user()->role) }}</div>
                </div>
                <button type="button" onclick="openSalesPersonModal()" style="background:#fff7ed;border:1px solid #fed7aa;color:#ff8300;border-radius:8px;padding:4px 10px;font-size:.72rem;font-weight:600;cursor:pointer;">Change</button>
            </div>
        </div>
    </div>

    <div class="card mb-3" style="border:1px solid #e2e8f0;border-radius:12px;background:#fff7ed;">
        <div class="card-body px-4 py-3">
            <div style="font-size:.7rem;color:#64748b;line-height:1.8;">
                <i class="bi bi-info-circle me-1" style="color:#ff8300;"></i>
                Following details will be entered when shipment is marked <strong>Inbound:</strong>
                <ul style="margin:6px 0 0 16px;padding:0;font-size:.72rem;color:#94a3b8;">
                    <li>CBM (Cubic Meters)</li>
                    <li>Gross Weight</li>
                    <li>Cost &amp; Selling Price</li>
                    <li>Total Number of Cartons</li>
                </ul>
            </div>
        </div>
    </div>

    <div class="d-grid gap-2">
        <button type="submit" class="btn fw-600" id="submitBtn"
            style="background:linear-gradient(135deg,#ff8300,#e67600);color:#fff;padding:12px;border:none;border-radius:8px;font-size:.92rem;box-shadow:0 4px 14px rgba(255,131,0,.35);">
            <i class="bi bi-check-circle-fill me-2"></i>Create Sea Order
        </button>
        <a href="{{ route('sea.index') }}" class="btn btn-outline-secondary btn-sm">Cancel</a>
    </div>
</div>
</div>
</form>

{{-- Sales Person Modal --}}
<div class="modal fade" id="salesPersonModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:400px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header border-0 px-4 pt-4 pb-2" style="background:#fff7ed;border-radius:16px 16px 0 0;">
                <h6 class="modal-title fw-700">Select Sales Person</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4 py-3">
                @foreach($employees as $emp)
                <div onclick="selectSalesPerson({{ $emp->id }},'{{ $emp->name }}','{{ ucfirst($emp->role) }}')"
                     style="display:flex;align-items:center;gap:12px;padding:10px 12px;border-radius:10px;cursor:pointer;border:2px solid #f1f5f9;margin-bottom:8px;transition:all .15s;"
                     class="sp-option"
                     id="sp-{{ $emp->id }}"
                     onmouseover="this.style.borderColor='#ff8300';this.style.background='#fff7ed'"
                     onmouseout="this.style.borderColor='#f1f5f9';this.style.background='#fff'">
                    <div style="width:36px;height:36px;border-radius:9px;background:linear-gradient(135deg,#ff8300,#ffb347);display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;flex-shrink:0;">
                        {{ strtoupper(substr($emp->name,0,2)) }}
                    </div>
                    <div>
                        <div style="font-weight:700;font-size:.85rem;color:#0f172a;">{{ $emp->name }} {{ $emp->id === auth()->id() ? '(me)' : '' }}</div>
                        <div style="font-size:.72rem;color:#94a3b8;">{{ ucfirst($emp->role) }}</div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
let itemIdx = 1;
let currentMode = 'existing';
@php
$customerJson = $customers->map(function($c) {
    return ['id'=>$c->id,'name'=>$c->name,'mobile'=>$c->mobile,'company'=>$c->company_name];
})->values()->toJson();
@endphp
const allCustomers = {!! $customerJson !!};

function openSalesPersonModal() {
    new bootstrap.Modal(document.getElementById('salesPersonModal')).show();
}

function selectSalesPerson(id, name, role) {
    document.getElementById('assignedToInput').value = id;
    document.getElementById('spName').textContent = name + (id == {{ auth()->id() }} ? ' (me)' : '');
    document.getElementById('spRole').textContent = role;
    bootstrap.Modal.getInstance(document.getElementById('salesPersonModal'))?.hide();
}

function setMode(mode) {
    currentMode = mode;
    document.getElementById('existingSection').style.display = mode==='existing'?'block':'none';
    document.getElementById('newSection').style.display      = mode==='new'?'block':'none';
    document.getElementById('isNewCustomer').value = mode==='new'?'1':'0';
    document.getElementById('btn-existing').style.borderColor = mode==='existing'?'#ff8300':'#e2e8f0';
    document.getElementById('btn-existing').style.background  = mode==='existing'?'#fff7ed':'#fff';
    document.getElementById('btn-new').style.borderColor = mode==='new'?'#10b981':'#e2e8f0';
    document.getElementById('btn-new').style.background  = mode==='new'?'#f0fdf4':'#fff';
    if (mode==='new') clearCustomer();
}

function searchCustomers(q) {
    const dd = document.getElementById('customerDropdown');
    if (!q.trim()) { dd.style.display='none'; return; }
    const res = allCustomers.filter(c => c.name.toLowerCase().includes(q.toLowerCase()) || (c.mobile&&c.mobile.includes(q)));
    if (!res.length) { dd.style.display='none'; return; }
    dd.innerHTML = res.map(c =>
        '<div onclick="selectCustomer('+c.id+',\''+c.name.replace(/\'/g,"\\'")+'\',\''+c.mobile+'\',\''+(c.company||'').replace(/\'/g,"\\'")+'\''+')" style="padding:8px 14px;cursor:pointer;border-bottom:1px solid #f8fafc;font-size:.8rem;">'+
        '<div style="font-weight:600;">'+c.name+'</div><div style="font-size:.7rem;color:#94a3b8;">'+c.mobile+'</div></div>'
    ).join('');
    dd.style.display='block';
}

function selectCustomer(id,name,mobile,company) {
    document.getElementById('selectedCustomerId').value=id;
    document.getElementById('customerSearch').value=name;
    document.getElementById('customerDropdown').style.display='none';
    document.getElementById('selAvatar').textContent=name.substring(0,2).toUpperCase();
    document.getElementById('selName').textContent=name;
    document.getElementById('selInfo').textContent=mobile+(company?' · '+company:'');
    document.getElementById('selectedCard').style.display='flex';
}

function clearCustomer() {
    document.getElementById('selectedCustomerId').value='';
    document.getElementById('customerSearch').value='';
    document.getElementById('selectedCard').style.display='none';
}

document.addEventListener('click',e=>{
    if(!e.target.closest('#customerSearch')&&!e.target.closest('#customerDropdown'))
        document.getElementById('customerDropdown').style.display='none';
});

function addItem(name) {
    name=name||''; const i=itemIdx++;
    document.getElementById('itemsContainer').insertAdjacentHTML('beforeend',
        '<div class="d-flex gap-2 align-items-center px-4 py-2 border-bottom item-row">'+
        '<div style="flex:3;min-width:140px;"><input type="text" name="items['+i+'][product_name]" class="form-control form-control-sm" placeholder="Product" value="'+name+'" required></div>'+
        '<div style="flex:2;min-width:120px;"><input type="text" name="items['+i+'][china_tracking_number]" class="form-control form-control-sm" placeholder="CN tracking"></div>'+
        '<input type="hidden" name="items['+i+'][quantity]" value="1"><input type="hidden" name="items['+i+'][weight_kg]" value="0">'+
        '<div style="width:28px;"><button type="button" onclick="removeItem(this)" style="width:26px;height:26px;border-radius:6px;border:1px solid #fca5a5;background:#fff;color:#ef4444;cursor:pointer;"><i class="bi bi-x" style="font-size:.8rem;"></i></button></div>'+
        '</div>');
}

function removeItem(btn) {
    if (document.querySelectorAll('.item-row').length<=1) { alert('At least one item!'); return; }
    btn.closest('.item-row').remove();
}

document.getElementById('seaForm').addEventListener('submit',function(e){
    if (currentMode==='existing'&&!document.getElementById('selectedCustomerId').value) { e.preventDefault();alert('Please select a customer!');return; }
    if (currentMode==='new'&&(!document.getElementById('nc_name').value.trim()||!document.getElementById('nc_mobile').value.trim())) { e.preventDefault();alert('Please enter customer name and mobile!');return; }
    const btn=document.getElementById('submitBtn'); btn.disabled=true; btn.innerHTML='<span class="spinner-border spinner-border-sm me-2"></span>Creating...';
});
</script>
@endpush
