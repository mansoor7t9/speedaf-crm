@extends('layouts.app')
@section('title','Edit Order — '.$order->order_number)
@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Edit Order</h1>
        <p class="page-subtitle">{{ $order->order_number }} — {{ $order->customer->name }}</p>
    </div>
    <a href="{{ route('orders.show', $order) }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Back
    </a>
</div>

<form action="{{ route('orders.update', $order) }}" method="POST">
@csrf @method('PUT')

<div class="row g-4">
<div class="col-lg-8">

    {{-- Order Info --}}
    <div class="card mb-4">
        <div class="card-header py-3 px-4">
            <h6 class="mb-0 fw-600"><i class="bi bi-box-seam me-2 text-primary"></i>Order Information</h6>
        </div>
        <div class="card-body px-4 py-4">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-600">Customer</label>
                    <select name="customer_id" class="form-select select2" required>
                        @foreach($customers as $c)
                        <option value="{{ $c->id }}" {{ $order->customer_id == $c->id ? 'selected' : '' }}>
                            {{ $c->name }}{{ $c->company_name ? ' — ' . $c->company_name : '' }} ({{ $c->mobile }})
                        </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-600">Shipment Type</label>
                    <select name="shipment_type" class="form-select">
                        <option value="air" {{ $order->shipment_type === 'air' ? 'selected' : '' }}>✈️ Air Cargo</option>
                        <option value="sea" {{ $order->shipment_type === 'sea' ? 'selected' : '' }}>🚢 Sea Cargo</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-600">Origin City (China)</label>
                    <select name="origin_city" class="form-select">
                        @foreach(['Guangzhou','Shenzhen','Shanghai','Yiwu','Beijing','Ningbo','Hangzhou','Dongguan','Chengdu','Fuzhou'] as $c)
                        <option {{ $order->origin_city === $c ? 'selected' : '' }}>{{ $c }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-600">Destination City</label>
                    <select name="destination_city" class="form-select">
                        @foreach(['Karachi','Lahore','Islamabad','Rawalpindi','Faisalabad','Multan','Peshawar','Quetta'] as $c)
                        <option {{ $order->destination_city === $c ? 'selected' : '' }}>{{ $c }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-600">📅 Inbound Date</label>
                    <input type="date" name="inbound_date" class="form-control"
                           value="{{ old('inbound_date', $order->inbound_date?->format('Y-m-d')) }}">
                    <div class="form-text">Expected date goods arrive in Pakistan</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-600">✈️ Flight / Vessel Number</label>
                    <input type="text" name="flight_number" class="form-control"
                           value="{{ old('flight_number', $order->flight_number) }}"
                           placeholder="e.g. PK-301 or COSCO-2024">
                </div>
                <div class="col-12">
                    <label class="form-label fw-600">Cargo Description</label>
                    <textarea name="cargo_description" class="form-control" rows="2">{{ old('cargo_description', $order->cargo_description) }}</textarea>
                </div>
                <div class="col-12">
                    <label class="form-label fw-600">Special Instructions</label>
                    <textarea name="special_instructions" class="form-control" rows="2">{{ old('special_instructions', $order->special_instructions) }}</textarea>
                </div>
            </div>
        </div>
    </div>

    {{-- Shipping Information (Sender) --}}
    <div class="card mb-4">
        <div class="card-header py-3 px-4">
            <h6 class="mb-0 fw-600"><i class="bi bi-box-seam me-2 text-primary"></i>Shipping Information (Sender)</h6>
        </div>
        <div class="card-body px-4 py-3">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-600">Shipper Name</label>
                    <input type="text" name="shipper_name" class="form-control" value="{{ old('shipper_name', $order->shipper_name) }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-600">Shipper Telephone</label>
                    <input type="text" name="shipper_phone" class="form-control" value="{{ old('shipper_phone', $order->shipper_phone) }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-600">Shipper E-mail</label>
                    <input type="email" name="shipper_email" class="form-control" value="{{ old('shipper_email', $order->shipper_email) }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-600">Shipper Address</label>
                    <input type="text" name="shipper_address" class="form-control" value="{{ old('shipper_address', $order->shipper_address) }}">
                </div>
            </div>
        </div>
    </div>

    {{-- Items with Weight & Rate --}}
    <div class="card mb-4">
        <div class="card-header py-3 px-4 d-flex justify-content-between align-items-center">
            <h6 class="mb-0 fw-600"><i class="bi bi-list-ol me-2 text-primary"></i>Items — Tracking & Weight</h6>
            <button type="button" class="btn btn-sm btn-outline-primary" onclick="addItem()">
                <i class="bi bi-plus me-1"></i>Add Item
            </button>
        </div>
        <div class="card-body p-0">
            {{-- Header --}}
            <div class="px-4 py-2 border-bottom d-none d-md-flex" style="background:#f8fafc;font-size:.72rem;font-weight:700;color:var(--crm-muted);text-transform:uppercase;letter-spacing:.5px;">
                <div style="flex:2.5;">Product Name</div>
                <div style="flex:2;">CN Tracking #</div>
                <div style="flex:1;text-align:center;">Qty</div>
                <div style="flex:1;text-align:center;">Weight (kg)</div>
                <div style="flex:1;text-align:center;">Rate/kg</div>
                <div style="flex:1;text-align:center;">Freight</div>
                <div style="width:36px;"></div>
            </div>

            <div id="itemsContainer">
            @foreach($order->items as $i => $item)
            <div class="order-item border-bottom px-4 py-3" data-index="{{ $i }}">
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    <div style="flex:2.5;min-width:130px;">
                        <input type="text" name="items[{{ $item->id }}][product_name]"
                               class="form-control form-control-sm"
                               value="{{ $item->product_name }}" placeholder="Product name" required>
                    </div>
                    <div style="flex:2;min-width:120px;">
                        <input type="text" name="items[{{ $item->id }}][china_tracking_number]"
                               class="form-control form-control-sm"
                               value="{{ $item->china_tracking_number }}" placeholder="CN tracking">
                    </div>
                    <div style="flex:1;min-width:55px;">
                        <input type="number" name="items[{{ $item->id }}][quantity]"
                               class="form-control form-control-sm text-center"
                               value="{{ $item->quantity }}" min="1">
                    </div>
                    <div style="flex:1;min-width:75px;">
                        <input type="number" name="items[{{ $item->id }}][weight_kg]"
                               class="form-control form-control-sm text-center weight-inp"
                               value="{{ $item->weight_kg ?? 0 }}" step="0.01"
                               oninput="calcFreight(this)">
                    </div>
                    <div style="flex:1;min-width:75px;">
                        <input type="number" name="items[{{ $item->id }}][rate_per_kg]"
                               class="form-control form-control-sm text-center rate-inp"
                               value="{{ $item->rate_per_kg ?? $order->rate_per_kg ?? 0 }}" step="0.01"
                               oninput="calcFreight(this)">
                    </div>
                    <div style="flex:1;min-width:75px;">
                        <input type="number" name="items[{{ $item->id }}][freight_amount]"
                               class="form-control form-control-sm text-center freight-inp"
                               value="{{ $item->freight_amount ?? 0 }}" step="0.01" readonly
                               style="background:#f0fff4;color:#065f46;font-weight:600;">
                    </div>
                    <div style="width:36px;text-align:center;">
                        <button type="button" class="btn btn-outline-danger btn-sm p-1"
                                onclick="removeItem(this)" style="width:28px;height:28px;">
                            <i class="bi bi-x" style="font-size:.8rem;"></i>
                        </button>
                    </div>
                </div>
                <div class="mt-2">
                    <input type="text" name="items[{{ $item->id }}][notes]"
                           class="form-control form-control-sm"
                           value="{{ $item->notes }}" placeholder="Notes (optional)">
                </div>
                @if($item->speedaf_tracking_number)
                <div class="mt-1">
                    <span style="font-size:.72rem;color:var(--crm-muted);">Speedaf: </span>
                    <code style="font-size:.72rem;background:#eff6ff;color:var(--crm-primary);padding:1px 5px;border-radius:3px;">{{ $item->speedaf_tracking_number }}</code>
                </div>
                @endif
            </div>
            @endforeach
            </div>

            {{-- Global rate apply --}}
            <div class="px-4 py-3 border-top" style="background:#f8fafc;">
                <div class="d-flex align-items-center gap-3 flex-wrap">
                    <span style="font-size:.8rem;color:var(--crm-muted);">Apply rate to all:</span>
                    <input type="number" id="globalRate" class="form-control form-control-sm"
                           style="width:120px;" placeholder="Rate per kg" step="0.01">
                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="applyGlobalRate()">
                        Apply to All Items
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Charges --}}
    <div class="card">
        <div class="card-header py-3 px-4">
            <h6 class="mb-0 fw-600">💰 Additional Charges</h6>
        </div>
        <div class="card-body px-4 py-4">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label fw-600">Customs Charges</label>
                    <input type="number" name="customs_charges" class="form-control extra-charge"
                           value="{{ old('customs_charges', $order->customs_charges) }}"
                           step="0.01" oninput="calcTotal()">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-600">Handling Charges</label>
                    <input type="number" name="handling_charges" class="form-control extra-charge"
                           value="{{ old('handling_charges', $order->handling_charges) }}"
                           step="0.01" oninput="calcTotal()">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-600">Delivery Charges</label>
                    <input type="number" name="delivery_charges" class="form-control extra-charge"
                           value="{{ old('delivery_charges', $order->delivery_charges) }}"
                           step="0.01" oninput="calcTotal()">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-600">Additional</label>
                    <input type="number" name="additional_charges" class="form-control extra-charge"
                           value="{{ old('additional_charges', $order->additional_charges) }}"
                           step="0.01" oninput="calcTotal()">
                </div>
                <div class="col-12">
                    <label class="form-label fw-600">Additional Charges Note</label>
                    <input type="text" name="additional_charges_note" class="form-control"
                           value="{{ old('additional_charges_note', $order->additional_charges_note) }}"
                           placeholder="e.g. Insurance, Repacking charges...">
                </div>
            </div>
        </div>
    </div>

</div>

<div class="col-lg-4">

    {{-- Sales Person --}}
    <div class="card mb-4" style="border:2px solid var(--crm-primary);">
        <div class="card-header py-3 px-4" style="background:var(--crm-primary);">
            <h6 class="mb-0 fw-600 text-white">👤 Sales Person</h6>
        </div>
        <div class="card-body px-4 py-4">
            <label class="form-label fw-600">Assigned Sales Person</label>
            <select name="assigned_to" class="form-select select2">
                <option value="">— Unassigned —</option>
                @foreach($employees as $emp)
                <option value="{{ $emp->id }}" {{ $order->assigned_to == $emp->id ? 'selected' : '' }}>
                    {{ $emp->name }}
                    @if($emp->role) ({{ ucfirst($emp->role) }}) @endif
                </option>
                @endforeach
            </select>
            <div class="form-text mt-1">Sales person ke naam se reports filter hon gi</div>
        </div>
    </div>

    {{-- Rate & profit per KG: Bill, Total Cost and Profit work themselves out --}}
    @php
        $pCw   = (float) ($order->total_chargeable_weight ?: $order->total_weight_kg);
        $pSell = (float) ($order->selling_price_per_kg ?: $order->rate_per_kg);
        $pCost = (float) $order->cost_price_per_kg;
    @endphp
    <div class="card mb-4">
        <div class="card-header py-3 px-4">
            <h6 class="mb-0 fw-600">💰 Rate & Profit (per KG)</h6>
        </div>
        <div class="card-body px-4 py-3">
            <div class="row g-2">
                <div class="col-4">
                    <label class="form-label fw-600" style="font-size:.74rem;">C.W (KG)</label>
                    <input type="number" step="0.01" min="0" name="pricing[cw]" id="pCw" class="form-control form-control-sm pricing-inp" value="{{ $pCw ?: '' }}">
                </div>
                <div class="col-4">
                    <label class="form-label fw-600" style="font-size:.74rem;">Sell / KG</label>
                    <input type="number" step="0.01" min="0" name="pricing[sell]" id="pSell" class="form-control form-control-sm pricing-inp" value="{{ $pSell ?: '' }}">
                </div>
                <div class="col-4">
                    <label class="form-label fw-600" style="font-size:.74rem;">Cost / KG</label>
                    <input type="number" step="0.01" min="0" name="pricing[cost]" id="pCost" class="form-control form-control-sm pricing-inp" value="{{ $pCost ?: '' }}">
                </div>
            </div>
            <div class="d-flex justify-content-between pt-3 pb-1" style="font-size:.83rem;">
                <span style="color:var(--crm-muted);">Total Bill</span><span class="fw-600" id="pBill">—</span>
            </div>
            <div class="d-flex justify-content-between py-1" style="font-size:.83rem;">
                <span style="color:var(--crm-muted);">Total Cost</span><span class="fw-600" id="pTotalCost">—</span>
            </div>
            <div class="d-flex justify-content-between py-1" style="font-size:.83rem;">
                <span style="color:var(--crm-muted);">Profit</span><span class="fw-700" id="pProfit">—</span>
            </div>
            <div class="form-text">Bill = C.W × Sell/KG · Cost = C.W × Cost/KG · Profit = Bill − Cost</div>
        </div>
    </div>

    {{-- Live Summary --}}
    <div class="card mb-4">
        <div class="card-header py-3 px-4">
            <h6 class="mb-0 fw-600">📊 Order Summary</h6>
        </div>
        <div class="card-body px-4 py-3">
            <div class="d-flex justify-content-between py-2 border-bottom" style="font-size:.83rem;">
                <span style="color:var(--crm-muted);">Total Weight</span>
                <span class="fw-600" id="summaryWeight">{{ number_format($order->total_weight_kg, 2) }} kg</span>
            </div>
            <div class="d-flex justify-content-between py-2 border-bottom" style="font-size:.83rem;">
                <span style="color:var(--crm-muted);">Freight Amount</span>
                <span class="fw-600" id="summaryFreight">PKR {{ number_format($order->freight_amount) }}</span>
            </div>
            <div class="d-flex justify-content-between py-2 border-bottom" style="font-size:.83rem;">
                <span style="color:var(--crm-muted);">Extra Charges</span>
                <span class="fw-600" id="summaryExtra">PKR {{ number_format(($order->customs_charges ?? 0) + ($order->handling_charges ?? 0) + ($order->delivery_charges ?? 0) + ($order->additional_charges ?? 0)) }}</span>
            </div>
            <div class="d-flex justify-content-between py-3">
                <span class="fw-700">TOTAL</span>
                <span class="fw-700 fs-5" id="summaryTotal" style="color:var(--crm-primary);">
                    PKR {{ number_format($order->total_amount) }}
                </span>
            </div>
        </div>
    </div>

    {{-- Status Info --}}
    <div class="card mb-4">
        <div class="card-body px-4 py-3 text-center">
            <div style="font-size:.75rem;color:var(--crm-muted);">Current Status</div>
            <span class="badge bg-{{ $order->status_color }} mt-1 fs-6">{{ $order->status_label }}</span>
            <div style="font-size:.72rem;color:var(--crm-muted);margin-top:6px;">
                Order: {{ $order->order_date?->format('d M Y') ?? '—' }}
            </div>
        </div>
    </div>

    <div class="d-grid gap-2">
        <button type="submit" class="btn btn-crm btn-lg">
            <i class="bi bi-check-circle-fill me-2"></i>Update Order
        </button>
        <a href="{{ route('orders.show', $order) }}" class="btn btn-outline-secondary">Cancel</a>
    </div>

</div>
</div>
</form>
@endsection

@push('scripts')
<script>
let newItemIndex = 9000; // High number to avoid conflicts with existing IDs

function calcFreight(input) {
    const row = input.closest('.order-item');
    const weight  = parseFloat(row.querySelector('.weight-inp')?.value) || 0;
    const rate    = parseFloat(row.querySelector('.rate-inp')?.value)   || 0;
    const freight = weight * rate;
    const freightEl = row.querySelector('.freight-inp');
    if (freightEl) freightEl.value = freight.toFixed(2);
    calcTotal();
}

function applyGlobalRate() {
    const rate = parseFloat(document.getElementById('globalRate').value) || 0;
    if (!rate) { alert('Please enter a rate first!'); return; }
    document.querySelectorAll('.rate-inp').forEach(el => {
        el.value = rate;
        calcFreight(el);
    });
    calcTotal();
}

function calcPricing() {
    const cw = parseFloat(document.getElementById('pCw')?.value) || 0;
    const sell = parseFloat(document.getElementById('pSell')?.value) || 0;
    const cost = parseFloat(document.getElementById('pCost')?.value) || 0;
    const bill = cw * sell, totalCost = cw * cost, profit = bill - totalCost;
    const pkr = n => 'PKR ' + Math.round(n).toLocaleString('en-PK');
    document.getElementById('pBill').textContent = bill ? pkr(bill) : '—';
    document.getElementById('pTotalCost').textContent = totalCost ? pkr(totalCost) : '—';
    const pe = document.getElementById('pProfit');
    pe.textContent = (bill && totalCost) ? pkr(profit) : '—';
    pe.style.color = (bill && totalCost && profit < 0) ? '#dc2626' : '#059669';
    return bill;
}

function calcTotal() {
    let totalWeight = 0, totalFreight = 0;
    document.querySelectorAll('.weight-inp').forEach(el  => totalWeight  += parseFloat(el.value) || 0);
    document.querySelectorAll('.freight-inp').forEach(el => totalFreight += parseFloat(el.value) || 0);
    const pricedBill = calcPricing();
    if (pricedBill > 0) totalFreight = pricedBill;
    const extra = [...document.querySelectorAll('.extra-charge')].reduce((s, el) => s + (parseFloat(el.value) || 0), 0);
    const total = totalFreight + extra;

    document.getElementById('summaryWeight').textContent  = totalWeight.toFixed(2) + ' kg';
    document.getElementById('summaryFreight').textContent = 'PKR ' + totalFreight.toLocaleString('en-PK');
    document.getElementById('summaryExtra').textContent   = 'PKR ' + extra.toLocaleString('en-PK');
    document.getElementById('summaryTotal').textContent   = 'PKR ' + total.toLocaleString('en-PK');
}

function addItem() {
    const i = newItemIndex++;
    const html = `
    <div class="order-item border-bottom px-4 py-3" data-index="${i}">
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <div style="flex:2.5;min-width:130px;">
                <input type="text" name="new_items[${i}][product_name]" class="form-control form-control-sm" placeholder="Product name" required>
            </div>
            <div style="flex:2;min-width:120px;">
                <input type="text" name="new_items[${i}][china_tracking_number]" class="form-control form-control-sm" placeholder="CN tracking">
            </div>
            <div style="flex:1;min-width:55px;">
                <input type="number" name="new_items[${i}][quantity]" class="form-control form-control-sm text-center" value="1" min="1">
            </div>
            <div style="flex:1;min-width:75px;">
                <input type="number" name="new_items[${i}][weight_kg]" class="form-control form-control-sm text-center weight-inp" value="0" step="0.01" oninput="calcFreight(this)">
            </div>
            <div style="flex:1;min-width:75px;">
                <input type="number" name="new_items[${i}][rate_per_kg]" class="form-control form-control-sm text-center rate-inp" value="${document.getElementById('globalRate').value || 0}" step="0.01" oninput="calcFreight(this)">
            </div>
            <div style="flex:1;min-width:75px;">
                <input type="number" name="new_items[${i}][freight_amount]" class="form-control form-control-sm text-center freight-inp" value="0" readonly style="background:#f0fff4;color:#065f46;font-weight:600;">
            </div>
            <div style="width:36px;text-align:center;">
                <button type="button" class="btn btn-outline-danger btn-sm p-1" onclick="removeItem(this)" style="width:28px;height:28px;">
                    <i class="bi bi-x" style="font-size:.8rem;"></i>
                </button>
            </div>
        </div>
        <div class="mt-2">
            <input type="text" name="new_items[${i}][notes]" class="form-control form-control-sm" placeholder="Notes (optional)">
        </div>
    </div>`;
    document.getElementById('itemsContainer').insertAdjacentHTML('beforeend', html);
}

function removeItem(btn) {
    const items = document.querySelectorAll('.order-item');
    if (items.length <= 1) { alert('At least one item required!'); return; }
    btn.closest('.order-item').remove();
    calcTotal();
}

// Init
calcTotal();
document.querySelectorAll('.extra-charge').forEach(el => el.addEventListener('input', calcTotal));
document.querySelectorAll('.pricing-inp').forEach(el => el.addEventListener('input', calcTotal));
</script>
@endpush
