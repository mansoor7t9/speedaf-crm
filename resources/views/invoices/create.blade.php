@extends('layouts.app')
@section('title','New Invoice')
@section('content')

<div class="page-header">
    <div><h1 class="page-title">New Invoice</h1><p class="page-subtitle">Create a professional invoice for your customer</p></div>
    <a href="{{ route('invoices.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<form action="{{ route('invoices.store') }}" method="POST" id="invoiceForm">
@csrf
<div class="row g-4">

{{-- LEFT: Main Invoice --}}
<div class="col-lg-8">

    {{-- Customer & Details --}}
    <div class="card mb-4">
        <div class="card-header py-3 px-4">
            <h6 class="mb-0 fw-600"><i class="bi bi-receipt me-2 text-primary"></i>Invoice Details</h6>
        </div>
        <div class="card-body px-4 py-4">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-600">Customer <span class="text-danger">*</span></label>
                    <select name="customer_id" class="form-select select2" required>
                        <option value="">— Select Customer —</option>
                        @foreach($customers as $c)
                        <option value="{{ $c->id }}" {{ isset($selectedCustomer) && $selectedCustomer->id == $c->id ? 'selected' : '' }}>
                            {{ $c->name }} ({{ $c->mobile }})
                        </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-600">Link to Shipment</label>
                    <select name="shipment_id" class="form-select select2">
                        <option value="">— None —</option>
                        @foreach($shipments as $s)
                        <option value="{{ $s->id }}" {{ isset($selectedShipment) && $selectedShipment->id == $s->id ? 'selected' : '' }}>
                            {{ $s->tracking_number }} — {{ $s->customer->name }}
                        </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-600">Invoice Date <span class="text-danger">*</span></label>
                    <input type="date" name="invoice_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-600">Due Date</label>
                    <input type="date" name="due_date" class="form-control"
                           value="{{ now()->addDays($settings->default_due_days)->format('Y-m-d') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-600">Status</label>
                    <select name="status" class="form-select">
                        <option value="draft">📝 Draft</option>
                        <option value="sent">📤 Send to Customer</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    {{-- Line Items --}}
    <div class="card mb-4">
        <div class="card-header py-3 px-4 d-flex justify-content-between align-items-center">
            <h6 class="mb-0 fw-600"><i class="bi bi-list-ul me-2 text-primary"></i>Invoice Items</h6>
            <button type="button" class="btn btn-sm btn-outline-primary" onclick="addItem()">
                <i class="bi bi-plus-lg me-1"></i>Add Item
            </button>
        </div>
        <div class="card-body p-0">
            {{-- Header --}}
            <div class="d-none d-md-flex px-4 py-2 border-bottom" style="background:#f8fafc;font-size:.75rem;font-weight:600;color:var(--crm-muted);text-transform:uppercase;letter-spacing:.5px;">
                <div style="flex:3;">Description</div>
                <div style="flex:.8;text-align:center;">Qty</div>
                <div style="flex:.8;text-align:center;">Unit</div>
                <div style="flex:1.2;text-align:right;">Unit Price</div>
                <div style="flex:1.2;text-align:right;">Total</div>
                <div style="width:40px;"></div>
            </div>

            {{-- Items Container --}}
            <div id="itemsContainer">
                @if(!empty($prefillItems))
                    @foreach($prefillItems as $i => $item)
                    <div class="invoice-item d-flex align-items-center gap-2 px-4 py-3 border-bottom" data-index="{{ $i }}">
                        <div style="flex:3;">
                            <input type="text" name="items[{{ $i }}][description]" class="form-control form-control-sm"
                                   placeholder="Description" value="{{ $item['description'] }}" required>
                        </div>
                        <div style="flex:.8;">
                            <input type="number" name="items[{{ $i }}][quantity]" class="form-control form-control-sm qty-input text-center"
                                   value="1" min="0" step="0.001" oninput="calcRow(this)">
                        </div>
                        <div style="flex:.8;">
                            <select name="items[{{ $i }}][unit]" class="form-select form-select-sm">
                                <option>pcs</option><option>kg</option><option>cbm</option><option>set</option><option>lot</option>
                            </select>
                        </div>
                        <div style="flex:1.2;">
                            <input type="number" name="items[{{ $i }}][unit_price]" class="form-control form-control-sm price-input text-end"
                                   value="{{ $item['unit_price'] }}" min="0" step="0.01" oninput="calcRow(this)">
                        </div>
                        <div style="flex:1.2;">
                            <input type="number" name="items[{{ $i }}][total]" class="form-control form-control-sm row-total text-end fw-600"
                                   value="{{ $item['unit_price'] }}" readonly style="background:#f0f7ff;color:var(--crm-primary);">
                        </div>
                        <div style="width:40px;text-align:center;">
                            <button type="button" class="btn btn-sm btn-outline-danger p-1" onclick="removeItem(this)" style="width:28px;height:28px;">
                                <i class="bi bi-x"></i>
                            </button>
                        </div>
                    </div>
                    @endforeach
                @else
                    <div class="invoice-item d-flex align-items-center gap-2 px-4 py-3 border-bottom" data-index="0">
                        <div style="flex:3;">
                            <input type="text" name="items[0][description]" class="form-control form-control-sm"
                                   placeholder="e.g. Air Cargo Charges - Guangzhou to Karachi" required>
                        </div>
                        <div style="flex:.8;">
                            <input type="number" name="items[0][quantity]" class="form-control form-control-sm qty-input text-center"
                                   value="1" min="0" step="0.001" oninput="calcRow(this)">
                        </div>
                        <div style="flex:.8;">
                            <select name="items[0][unit]" class="form-select form-select-sm">
                                <option>pcs</option><option>kg</option><option>cbm</option><option>set</option><option>lot</option>
                            </select>
                        </div>
                        <div style="flex:1.2;">
                            <input type="number" name="items[0][unit_price]" class="form-control form-control-sm price-input text-end"
                                   value="0" min="0" step="0.01" oninput="calcRow(this)">
                        </div>
                        <div style="flex:1.2;">
                            <input type="number" name="items[0][total]" class="form-control form-control-sm row-total text-end fw-600"
                                   value="0" readonly style="background:#f0f7ff;color:var(--crm-primary);">
                        </div>
                        <div style="width:40px;text-align:center;">
                            <button type="button" class="btn btn-sm btn-outline-danger p-1" onclick="removeItem(this)" style="width:28px;height:28px;">
                                <i class="bi bi-x"></i>
                            </button>
                        </div>
                    </div>
                @endif
            </div>

            {{-- Quick add buttons --}}
            <div class="px-4 py-3 d-flex flex-wrap gap-2">
                <span style="font-size:.78rem;color:var(--crm-muted);align-self:center;">Quick Add:</span>
                @foreach(['Air Cargo Charges','Sea Cargo Charges','Customs Clearance','Handling Charges','Delivery Charges','Documentation Charges','Storage Charges'] as $item)
                <button type="button" class="btn btn-outline-secondary btn-sm" style="font-size:.75rem;"
                        onclick="quickAdd('{{ $item }}')">+ {{ $item }}</button>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Notes & Terms --}}
    <div class="card">
        <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">Notes & Terms</h6></div>
        <div class="card-body px-4 py-4">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-600">Notes to Customer</label>
                    <textarea name="notes" class="form-control" rows="3"
                              placeholder="Thank you for your business!">{{ $settings->default_notes }}</textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-600">Terms & Conditions</label>
                    <textarea name="terms" class="form-control" rows="3">{{ $settings->default_terms }}</textarea>
                </div>
            </div>
        </div>
    </div>

</div>

{{-- RIGHT: Summary --}}
<div class="col-lg-4">

    {{-- Live Total Card --}}
    <div class="card mb-4" style="border:2px solid var(--crm-primary);position:sticky;top:80px;">
        <div class="card-header py-3 px-4" style="background:var(--crm-primary);">
            <h6 class="mb-0 fw-600 text-white">💰 Invoice Summary</h6>
        </div>
        <div class="card-body px-4 py-4">
            <div class="d-flex justify-content-between mb-2" style="font-size:.85rem;">
                <span>Subtotal</span>
                <span class="fw-600" id="subtotalDisplay">{{ $settings->currency_symbol }} 0</span>
            </div>

            {{-- Discount --}}
            <div class="d-flex align-items-center gap-2 mb-2">
                <span style="font-size:.85rem;flex:1;">Discount</span>
                <select name="discount_type" class="form-select form-select-sm" style="width:90px;" onchange="calcTotal()">
                    <option value="fixed">PKR</option>
                    <option value="percentage">%</option>
                </select>
                <input type="number" name="discount_value" class="form-control form-control-sm" style="width:90px;"
                       value="0" min="0" step="0.01" oninput="calcTotal()">
            </div>

            @if($settings->tax_enabled)
            <div class="d-flex justify-content-between mb-2" style="font-size:.85rem;">
                <span>{{ $settings->tax_label }} ({{ $settings->tax_percentage }}%)</span>
                <span class="fw-600" id="taxDisplay">{{ $settings->currency_symbol }} 0</span>
            </div>
            <input type="hidden" name="tax_percentage" value="{{ $settings->tax_percentage }}">
            @else
            <input type="hidden" name="tax_percentage" value="0">
            @endif

            <div class="d-flex align-items-center gap-2 mb-3" style="font-size:.85rem;">
                <span>Custom Tax</span>
                <input type="number" name="tax_percentage" class="form-control form-control-sm" style="width:70px;"
                       value="{{ $settings->tax_percentage }}" min="0" max="100" step="0.1" oninput="calcTotal()">
                <span>%</span>
            </div>

            <hr>
            <div class="d-flex justify-content-between mb-1">
                <span class="fw-600">TOTAL</span>
                <span class="fw-600 fs-4" id="totalDisplay" style="color:var(--crm-primary);">{{ $settings->currency_symbol }} 0</span>
            </div>
            <div style="font-size:.72rem;color:var(--crm-muted);text-align:right;" id="totalWords"></div>
        </div>
    </div>

    <div class="d-grid gap-2">
        <button type="submit" class="btn btn-crm btn-lg">
            <i class="bi bi-check-circle-fill me-2"></i>Create Invoice
        </button>
        <button type="submit" name="status" value="sent" class="btn btn-outline-primary">
            <i class="bi bi-send me-2"></i>Create & Mark Sent
        </button>
        <a href="{{ route('invoices.index') }}" class="btn btn-outline-secondary">Cancel</a>
    </div>

</div>
</div>
</form>
@endsection

@push('scripts')
<script>
let itemIndex = {{ !empty($prefillItems) ? count($prefillItems) : 1 }};
const currSymbol = '{{ $settings->currency_symbol }}';

function addItem(description = '', price = 0) {
    const i = itemIndex++;
    const html = `
    <div class="invoice-item d-flex align-items-center gap-2 px-4 py-3 border-bottom" data-index="${i}">
        <div style="flex:3;">
            <input type="text" name="items[${i}][description]" class="form-control form-control-sm"
                   placeholder="Item description..." value="${description}" required>
        </div>
        <div style="flex:.8;">
            <input type="number" name="items[${i}][quantity]" class="form-control form-control-sm qty-input text-center"
                   value="1" min="0" step="0.001" oninput="calcRow(this)">
        </div>
        <div style="flex:.8;">
            <select name="items[${i}][unit]" class="form-select form-select-sm">
                <option>pcs</option><option>kg</option><option>cbm</option><option>set</option><option>lot</option>
            </select>
        </div>
        <div style="flex:1.2;">
            <input type="number" name="items[${i}][unit_price]" class="form-control form-control-sm price-input text-end"
                   value="${price}" min="0" step="0.01" oninput="calcRow(this)">
        </div>
        <div style="flex:1.2;">
            <input type="number" name="items[${i}][total]" class="form-control form-control-sm row-total text-end fw-600"
                   value="${price}" readonly style="background:#f0f7ff;color:var(--crm-primary);">
        </div>
        <div style="width:40px;text-align:center;">
            <button type="button" class="btn btn-sm btn-outline-danger p-1" onclick="removeItem(this)" style="width:28px;height:28px;">
                <i class="bi bi-x"></i>
            </button>
        </div>
    </div>`;
    document.getElementById('itemsContainer').insertAdjacentHTML('beforeend', html);
    calcTotal();
}

function quickAdd(name) { addItem(name, 0); }

function removeItem(btn) {
    const items = document.querySelectorAll('.invoice-item');
    if (items.length <= 1) { alert('At least one item required!'); return; }
    btn.closest('.invoice-item').remove();
    calcTotal();
}

function calcRow(input) {
    const row = input.closest('.invoice-item');
    const qty   = parseFloat(row.querySelector('.qty-input').value)   || 0;
    const price = parseFloat(row.querySelector('.price-input').value) || 0;
    row.querySelector('.row-total').value = (qty * price).toFixed(2);
    calcTotal();
}

function calcTotal() {
    const subtotal = [...document.querySelectorAll('.row-total')].reduce((s, el) => s + (parseFloat(el.value) || 0), 0);
    const discType = document.querySelector('[name="discount_type"]').value;
    const discVal  = parseFloat(document.querySelector('[name="discount_value"]').value) || 0;
    const discount = discType === 'percentage' ? (subtotal * discVal / 100) : discVal;
    const taxPct   = parseFloat(document.querySelector('[name="tax_percentage"]')?.value) || 0;
    const tax      = (subtotal - discount) * taxPct / 100;
    const total    = subtotal - discount + tax;

    document.getElementById('subtotalDisplay').textContent = currSymbol + ' ' + subtotal.toLocaleString('en-PK', {minimumFractionDigits:0});
    document.getElementById('totalDisplay').textContent    = currSymbol + ' ' + total.toLocaleString('en-PK', {minimumFractionDigits:0});
    if (document.getElementById('taxDisplay')) {
        document.getElementById('taxDisplay').textContent = currSymbol + ' ' + tax.toLocaleString('en-PK', {minimumFractionDigits:0});
    }
}

// Init
calcTotal();
document.querySelectorAll('[name="discount_value"],[name="tax_percentage"]').forEach(el => el.addEventListener('input', calcTotal));
</script>
@endpush
