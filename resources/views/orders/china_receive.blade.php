{{-- resources/views/orders/china_receive.blade.php --}}
{{-- This modal/page opens when marking China Warehouse --}}
@extends('layouts.app')
@section('title', 'China Warehouse Receipt — '.$order->order_number)
@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">🏭 China Warehouse Receipt</h1>
        <p class="page-subtitle">{{ $order->order_number }} — {{ $order->customer->name }} — Fill details before confirming receipt</p>
    </div>
    <a href="{{ route('orders.show', $order) }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Back
    </a>
</div>

{{-- Alert --}}
<div class="alert d-flex align-items-center gap-3 mb-4" style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:12px;padding:14px 18px;">
    <div style="font-size:1.5rem;">📦</div>
    <div>
        <strong>Parcel China Warehouse pe receive ho raha hai</strong>
        <div style="font-size:.83rem;color:#1e40af;">Har item ka weight, dimensions aur rate fill karein — phir status China Warehouse ho jaega</div>
    </div>
</div>

<form action="{{ route('orders.china.confirm', $order) }}" method="POST">
@csrf

{{-- Global Rate --}}
<div class="card mb-4">
    <div class="card-header py-3 px-4">
        <h6 class="mb-0 fw-600">💰 Default Rate (Apply to all items)</h6>
    </div>
    <div class="card-body px-4 py-4">
        <div class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label fw-600">Rate per KG (PKR)</label>
                <input type="number" id="globalRate" class="form-control" placeholder="e.g. 550"
                       step="0.01" oninput="applyGlobalRate()">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-600">Rate per Piece (PKR)</label>
                <input type="number" id="globalRatePiece" class="form-control" placeholder="e.g. 100"
                       step="0.01">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-600">Shipment Type</label>
                <div class="form-control-plaintext fw-600">
                    {{ $order->shipment_type === 'air' ? '✈️ Air Cargo' : '🚢 Sea Cargo' }}
                </div>
            </div>
            <div class="col-md-3">
                <button type="button" class="btn btn-outline-primary w-100" onclick="applyGlobalRate()">
                    Apply to All Items
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Items --}}
<div class="card mb-4">
    <div class="card-header py-3 px-4">
        <h6 class="mb-0 fw-600">📦 Items — Weight & Dimensions</h6>
    </div>
    <div class="card-body p-0">
        @foreach($order->items as $i => $item)
        <div class="border-bottom px-4 py-4 {{ $i % 2 == 0 ? '' : '' }}" style="background:{{ $i % 2 == 0 ? '#fff' : '#fafafa' }}">
            {{-- Item Header --}}
            <div class="d-flex align-items-center gap-3 mb-3">
                <div style="width:36px;height:36px;border-radius:8px;background:var(--crm-primary);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.85rem;flex-shrink:0;">
                    {{ $i + 1 }}
                </div>
                <div>
                    <div class="fw-600">{{ $item->product_name }}</div>
                    @if($item->china_tracking_number)
                    <div style="font-size:.75rem;color:var(--crm-muted);">CN: {{ $item->china_tracking_number }}</div>
                    @endif
                </div>
                <div class="ms-auto">
                    <span class="badge bg-secondary">Qty: {{ $item->quantity }}</span>
                </div>
            </div>

            <div class="row g-3">
                {{-- Actual Weight --}}
                <div class="col-6 col-md-2">
                    <label class="form-label fw-600" style="font-size:.78rem;">Actual Weight (kg)</label>
                    <input type="number" name="items[{{ $item->id }}][actual_weight_kg]"
                           class="form-control form-control-sm actual-weight item-{{ $item->id }}"
                           value="{{ $item->actual_weight_kg ?? $item->weight_kg ?? 0 }}"
                           step="0.01" min="0"
                           oninput="calcChargeable({{ $item->id }})">
                </div>

                {{-- Dimensions --}}
                <div class="col-6 col-md-3">
                    <label class="form-label fw-600" style="font-size:.78rem;">L × W × H (cm)</label>
                    <div class="d-flex gap-1">
                        <input type="number" name="items[{{ $item->id }}][length_cm]"
                               class="form-control form-control-sm dim-l-{{ $item->id }}"
                               value="{{ $item->length_cm ?? '' }}" placeholder="L" step="0.1"
                               oninput="calcCbmAndChargeable({{ $item->id }})">
                        <input type="number" name="items[{{ $item->id }}][width_cm]"
                               class="form-control form-control-sm dim-w-{{ $item->id }}"
                               value="{{ $item->width_cm ?? '' }}" placeholder="W" step="0.1"
                               oninput="calcCbmAndChargeable({{ $item->id }})">
                        <input type="number" name="items[{{ $item->id }}][height_cm]"
                               class="form-control form-control-sm dim-h-{{ $item->id }}"
                               value="{{ $item->height_cm ?? '' }}" placeholder="H" step="0.1"
                               oninput="calcCbmAndChargeable({{ $item->id }})">
                    </div>
                </div>

                {{-- CBM (auto) --}}
                <div class="col-6 col-md-2">
                    <label class="form-label fw-600" style="font-size:.78rem;">CBM (auto)</label>
                    <input type="number" name="items[{{ $item->id }}][cbm]"
                           id="cbm-{{ $item->id }}"
                           class="form-control form-control-sm"
                           value="{{ $item->cbm ?? 0 }}" step="0.001" readonly
                           style="background:#f0f7ff;color:var(--crm-primary);">
                </div>

                {{-- Chargeable Weight --}}
                <div class="col-6 col-md-2">
                    <label class="form-label fw-600" style="font-size:.78rem;">
                        Chargeable Wt (kg)
                        <i class="bi bi-info-circle text-muted" title="Max of Actual vs Volumetric (L×W×H/6000×1000)"></i>
                    </label>
                    <input type="number" name="items[{{ $item->id }}][chargeable_weight_kg]"
                           id="chargeable-{{ $item->id }}"
                           class="form-control form-control-sm chargeable-weight item-{{ $item->id }}"
                           value="{{ $item->chargeable_weight_kg ?? $item->weight_kg ?? 0 }}"
                           step="0.01" min="0"
                           oninput="calcFreight({{ $item->id }})"
                           style="font-weight:600;">
                </div>

                {{-- Rate per KG --}}
                <div class="col-6 col-md-2">
                    <label class="form-label fw-600" style="font-size:.78rem;">Rate/kg (PKR)</label>
                    <input type="number" name="items[{{ $item->id }}][rate_per_kg]"
                           id="rate-{{ $item->id }}"
                           class="form-control form-control-sm item-rate"
                           value="{{ $item->rate_per_kg ?? $order->rate_per_kg ?? 0 }}"
                           step="0.01" min="0"
                           oninput="calcFreight({{ $item->id }})">
                </div>

                {{-- Freight Amount --}}
                <div class="col-6 col-md-1">
                    <label class="form-label fw-600" style="font-size:.78rem;">Freight</label>
                    <input type="number" name="items[{{ $item->id }}][freight_amount]"
                           id="freight-{{ $item->id }}"
                           class="form-control form-control-sm freight-amount"
                           value="{{ $item->freight_amount ?? 0 }}"
                           step="0.01" readonly
                           style="background:#f0fff4;color:#065f46;font-weight:600;">
                </div>
            </div>

            {{-- Notes --}}
            <div class="mt-2">
                <input type="text" name="items[{{ $item->id }}][notes]"
                       class="form-control form-control-sm"
                       value="{{ $item->notes ?? '' }}"
                       placeholder="Notes for this item (optional)...">
            </div>
        </div>
        @endforeach

        {{-- Grand Total --}}
        <div class="px-4 py-3" style="background:#f0f7ff;border-top:2px solid var(--crm-primary);">
            <div class="row g-3 align-items-center">
                <div class="col-md-3">
                    <div style="font-size:.78rem;color:var(--crm-muted);">Total Actual Weight</div>
                    <div class="fw-700" id="totalActual" style="font-size:1.1rem;">0 kg</div>
                </div>
                <div class="col-md-3">
                    <div style="font-size:.78rem;color:var(--crm-muted);">Total Chargeable Weight</div>
                    <div class="fw-700" id="totalChargeable" style="font-size:1.1rem;color:var(--crm-primary);">0 kg</div>
                </div>
                <div class="col-md-3">
                    <div style="font-size:.78rem;color:var(--crm-muted);">Total CBM</div>
                    <div class="fw-700" id="totalCbm" style="font-size:1.1rem;">0 m³</div>
                </div>
                <div class="col-md-3">
                    <div style="font-size:.78rem;color:var(--crm-muted);">Total Freight Amount</div>
                    <div class="fw-700" id="totalFreight" style="font-size:1.3rem;color:#065f46;">PKR 0</div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Notes --}}
<div class="card mb-4">
    <div class="card-body px-4 py-3">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label fw-600">Receipt Notes</label>
                <textarea name="china_receipt_notes" class="form-control" rows="2"
                          placeholder="Any notes about this receipt..."></textarea>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-600">Received By</label>
                <input type="text" name="received_by" class="form-control"
                       placeholder="Staff name who received the parcel">
            </div>
        </div>
    </div>
</div>

{{-- Submit --}}
<div class="d-flex gap-3">
    <button type="submit" class="btn btn-crm btn-lg">
        <i class="bi bi-check-circle-fill me-2"></i>Confirm China Warehouse Receipt
    </button>
    <a href="{{ route('orders.show', $order) }}" class="btn btn-outline-secondary btn-lg">Cancel</a>
</div>

</form>
@endsection

@push('scripts')
<script>
const itemIds = @json($order->items->pluck('id')->toArray());

function calcCbmAndChargeable(id) {
    const l = parseFloat(document.querySelector(`.dim-l-${id}`)?.value) || 0;
    const w = parseFloat(document.querySelector(`.dim-w-${id}`)?.value) || 0;
    const h = parseFloat(document.querySelector(`.dim-h-${id}`)?.value) || 0;

    if (l && w && h) {
        const cbm = (l * w * h) / 1000000;
        document.getElementById(`cbm-${id}`).value = cbm.toFixed(3);

        // Volumetric weight (CBM × 167 for air, or L×W×H/6000 in kg)
        const volWeight = (l * w * h) / 6000;
        const actualWeight = parseFloat(document.querySelector(`.actual-weight.item-${id}`)?.value) || 0;
        const chargeable = Math.max(actualWeight, volWeight);
        document.getElementById(`chargeable-${id}`).value = chargeable.toFixed(2);
    }
    calcFreight(id);
    updateTotals();
}

function calcChargeable(id) {
    const l = parseFloat(document.querySelector(`.dim-l-${id}`)?.value) || 0;
    const w = parseFloat(document.querySelector(`.dim-w-${id}`)?.value) || 0;
    const h = parseFloat(document.querySelector(`.dim-h-${id}`)?.value) || 0;
    const actual = parseFloat(document.querySelector(`.actual-weight.item-${id}`)?.value) || 0;

    if (l && w && h) {
        const volWeight = (l * w * h) / 6000;
        const chargeable = Math.max(actual, volWeight);
        document.getElementById(`chargeable-${id}`).value = chargeable.toFixed(2);
    } else {
        document.getElementById(`chargeable-${id}`).value = actual.toFixed(2);
    }
    calcFreight(id);
    updateTotals();
}

function calcFreight(id) {
    const chargeable = parseFloat(document.getElementById(`chargeable-${id}`)?.value) || 0;
    const rate       = parseFloat(document.getElementById(`rate-${id}`)?.value) || 0;
    const freight    = chargeable * rate;
    document.getElementById(`freight-${id}`).value = freight.toFixed(2);
    updateTotals();
}

function applyGlobalRate() {
    const rate = parseFloat(document.getElementById('globalRate').value) || 0;
    itemIds.forEach(id => {
        const rateEl = document.getElementById(`rate-${id}`);
        if (rateEl && rate > 0) {
            rateEl.value = rate;
            calcFreight(id);
        }
    });
    updateTotals();
}

function updateTotals() {
    let totalActual = 0, totalChargeable = 0, totalCbm = 0, totalFreight = 0;

    itemIds.forEach(id => {
        totalActual     += parseFloat(document.querySelector(`.actual-weight.item-${id}`)?.value) || 0;
        totalChargeable += parseFloat(document.getElementById(`chargeable-${id}`)?.value) || 0;
        totalCbm        += parseFloat(document.getElementById(`cbm-${id}`)?.value) || 0;
        totalFreight    += parseFloat(document.getElementById(`freight-${id}`)?.value) || 0;
    });

    document.getElementById('totalActual').textContent    = totalActual.toFixed(2) + ' kg';
    document.getElementById('totalChargeable').textContent = totalChargeable.toFixed(2) + ' kg';
    document.getElementById('totalCbm').textContent       = totalCbm.toFixed(3) + ' m³';
    document.getElementById('totalFreight').textContent   = 'PKR ' + totalFreight.toLocaleString('en-PK', {minimumFractionDigits:0});
}

// Init
updateTotals();
</script>
@endpush
