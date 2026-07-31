@extends('layouts.app')
@section('title', 'New Sea Costing Query')
@section('content')

<style>
.step-card { border-radius:16px; overflow:hidden; border:none; box-shadow:0 2px 12px rgba(15,23,42,.06); margin-bottom:16px; }
.step-header { padding:14px 22px; display:flex; align-items:center; gap:10px; background:linear-gradient(135deg,#ff8300,#ff9d33); color:#fff; font-weight:700; font-size:.9rem; }
.field-label { font-size:.74rem; font-weight:700; color:#475569; margin-bottom:4px; display:block; }
.goods-row { background:#f8fafc; border-radius:10px; padding:12px; margin-bottom:8px; }
</style>

<div class="page-header mb-3">
    <div>
        <h1 class="page-title mb-0">New Sea Costing Query</h1>
        <p class="page-subtitle mb-0">Auto Query ID will be generated on save</p>
    </div>
    <a href="{{ route('sea-costing.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

@if($errors->any())
<div class="alert alert-danger" style="border-radius:12px;">
    <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
</div>
@endif

<form method="POST" action="{{ route('sea-costing.store') }}">
@csrf

<div class="card step-card">
    <div class="step-header"><i class="bi bi-person-lines-fill"></i> Customer Details</div>
    <div class="row g-3 p-3">
        <div class="col-md-4">
            <label class="field-label">Existing Customer (optional)</label>
            <select name="customer_id" id="customerSelect" class="form-select" onchange="fillCustomer()">
                <option value="">— New / Manual Entry —</option>
                @foreach($customers as $c)
                <option value="{{ $c->id }}" data-name="{{ $c->name }}" data-mobile="{{ $c->mobile }}" data-email="{{ $c->email }}">{{ $c->name }} ({{ $c->customer_code }})</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label class="field-label">Customer Name <span class="text-danger">*</span></label>
            <input type="text" name="customer_name" id="cName" class="form-control" required>
        </div>
        <div class="col-md-4">
            <label class="field-label">Telephone <span class="text-danger">*</span></label>
            <input type="text" name="customer_mobile" id="cMobile" class="form-control" required>
        </div>
        <div class="col-md-4">
            <label class="field-label">E-mail</label>
            <input type="email" name="customer_email" id="cEmail" class="form-control">
        </div>
        <div class="col-md-4">
            <label class="field-label">Origin (China)</label>
            <input type="text" name="origin_city" class="form-control" value="Guangzhou">
        </div>
        <div class="col-md-4">
            <label class="field-label">Destination</label>
            <input type="text" name="destination_city" class="form-control" value="Karachi">
        </div>
    </div>
</div>

<div class="card step-card">
    <div class="step-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-box-seam-fill"></i> Goods Details</span>
        <button type="button" onclick="addGoodsRow()" class="btn btn-sm py-1 px-3" style="background:rgba(255,255,255,.2);color:#fff;border:none;font-weight:600;font-size:.75rem;"><i class="bi bi-plus me-1"></i>Add Item</button>
    </div>
    <div class="p-3" id="goodsWrap">
        <div class="goods-row row g-2 align-items-end">
            <div class="col-md-3"><label class="field-label">Goods Name</label><input type="text" name="items[0][goods_name]" class="form-control form-control-sm" required></div>
            <div class="col-md-1"><label class="field-label">Pcs</label><input type="number" name="items[0][pieces]" class="form-control form-control-sm"></div>
            <div class="col-md-2"><label class="field-label">Cartons</label><input type="number" name="items[0][cartons]" class="form-control form-control-sm"></div>
            <div class="col-md-2"><label class="field-label">Gross Wt (kg)</label><input type="number" step="0.01" name="items[0][gross_weight]" class="form-control form-control-sm"></div>
            <div class="col-md-2"><label class="field-label">CBM</label><input type="number" step="0.001" name="items[0][cbm]" class="form-control form-control-sm"></div>
            <div class="col-md-2"><label class="field-label">Value (PKR)</label><input type="number" step="0.01" name="items[0][value]" class="form-control form-control-sm"></div>
        </div>
    </div>
</div>

<div class="card step-card">
    <div class="step-header"><i class="bi bi-paperclip"></i> Documents &amp; Notes</div>
    <div class="row g-3 p-3">
        <div class="col-12">
            <label class="field-label">Notes</label>
            <textarea name="notes" class="form-control" rows="2"></textarea>
        </div>
    </div>
</div>

<button type="submit" class="btn w-100" style="background:#ff8300;color:#fff;font-weight:700;border-radius:12px;padding:14px;font-size:.9rem;"><i class="bi bi-check-lg me-2"></i>Create Costing Query</button>
</form>

@endsection

@push('scripts')
<script>
let rowIdx = 1;
function addGoodsRow() {
    const wrap = document.getElementById('goodsWrap');
    const div = document.createElement('div');
    div.className = 'goods-row row g-2 align-items-end';
    div.innerHTML = `
        <div class="col-md-3"><label class="field-label">Goods Name</label><input type="text" name="items[${rowIdx}][goods_name]" class="form-control form-control-sm"></div>
        <div class="col-md-1"><label class="field-label">Pcs</label><input type="number" name="items[${rowIdx}][pieces]" class="form-control form-control-sm"></div>
        <div class="col-md-2"><label class="field-label">Cartons</label><input type="number" name="items[${rowIdx}][cartons]" class="form-control form-control-sm"></div>
        <div class="col-md-2"><label class="field-label">Gross Wt (kg)</label><input type="number" step="0.01" name="items[${rowIdx}][gross_weight]" class="form-control form-control-sm"></div>
        <div class="col-md-2"><label class="field-label">CBM</label><input type="number" step="0.001" name="items[${rowIdx}][cbm]" class="form-control form-control-sm"></div>
        <div class="col-md-1"><label class="field-label">Value</label><input type="number" step="0.01" name="items[${rowIdx}][value]" class="form-control form-control-sm"></div>
        <div class="col-md-1"><button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('.goods-row').remove()"><i class="bi bi-trash"></i></button></div>
    `;
    wrap.appendChild(div);
    rowIdx++;
}
function fillCustomer() {
    const sel = document.getElementById('customerSelect');
    const opt = sel.options[sel.selectedIndex];
    if (!opt.value) return;
    document.getElementById('cName').value = opt.dataset.name || '';
    document.getElementById('cMobile').value = opt.dataset.mobile || '';
    document.getElementById('cEmail').value = opt.dataset.email || '';
}
</script>
@endpush
