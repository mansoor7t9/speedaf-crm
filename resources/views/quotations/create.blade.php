@extends('layouts.app')
@section('title','New Quotation')
@section('content')
<div class="page-header">
    <div><h1 class="page-title">New Quotation</h1><p class="page-subtitle">Generate a professional quotation for the customer</p></div>
    <a href="{{ route('quotations.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<form action="{{ route('quotations.store') }}" method="POST">
@csrf
<div class="row g-4">
<div class="col-lg-8">

  {{-- Basic Info --}}
  <div class="card mb-4">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600"><i class="bi bi-file-earmark-text-fill me-2 text-primary"></i>Quotation Details</h6></div>
    <div class="card-body px-4 py-4">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label fw-600">Customer <span class="text-danger">*</span></label>
          <select name="customer_id" class="form-select select2" required>
            <option value="">— Select Customer —</option>
            @foreach($customers as $c)
            <option value="{{ $c->id }}" {{ (old('customer_id', isset($inquiry) ? $inquiry->customer_id : ''))==$c->id?'selected':'' }}>{{ $c->name }} ({{ $c->mobile }})</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-600">Linked Inquiry</label>
          <select name="inquiry_id" class="form-select select2">
            <option value="">— None —</option>
            @foreach($inquiries as $inq)
            <option value="{{ $inq->id }}" {{ (old('inquiry_id', isset($inquiry) ? $inquiry->id : ''))==$inq->id?'selected':'' }}>{{ $inq->inquiry_number }} — {{ $inq->customer->name }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-600">Service Type <span class="text-danger">*</span></label>
          <select name="service_type" id="serviceType" class="form-select" required onchange="toggleServiceFields()">
            <option value="air_cargo" {{ (old('service_type', isset($inquiry) ? $inquiry->service_type : ''))==='air_cargo'?'selected':'' }}>✈ Air Cargo</option>
            <option value="sea_cargo" {{ (old('service_type', isset($inquiry) ? $inquiry->service_type : ''))==='sea_cargo'?'selected':'' }}>🚢 Sea Cargo</option>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-600">Transit Days</label>
          <input type="number" name="transit_days" class="form-control" value="{{ old('transit_days', isset($inquiry) ? '' : '') }}" placeholder="e.g. 5">
        </div>
        <div class="col-md-6">
          <label class="form-label fw-600">Origin City (China)</label>
          <select name="origin_city" class="form-select select2" required>
            @foreach(['Guangzhou','Shenzhen','Shanghai','Yiwu','Beijing','Ningbo','Hangzhou','Dongguan','Chengdu'] as $c)
            <option {{ old('origin_city', isset($inquiry) ? $inquiry->origin_city : '')===$c?'selected':'' }}>{{ $c }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-600">Destination City (Pakistan)</label>
          <select name="destination_city" class="form-select select2" required>
            @foreach(['Karachi','Lahore','Islamabad','Rawalpindi','Faisalabad','Multan','Peshawar','Quetta'] as $c)
            <option {{ old('destination_city', isset($inquiry) ? $inquiry->destination_city : '')===$c?'selected':'' }}>{{ $c }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-12">
          <label class="form-label fw-600">Cargo Description</label>
          <textarea name="cargo_description" class="form-control" rows="2" placeholder="Electronics, garments, machinery...">{{ old('cargo_description', isset($inquiry) ? $inquiry->cargo_description : '') }}</textarea>
        </div>

        {{-- Air Cargo Fields --}}
        <div id="airFields" class="col-12">
          <div class="p-3 rounded-3" style="background:#f0f7ff;border:1px solid #bfdbfe;">
            <div class="fw-600 mb-3" style="font-size:.85rem;color:var(--crm-primary);">✈ Air Cargo Pricing</div>
            <div class="row g-3">
              <div class="col-md-4">
                <label class="form-label fw-600">Actual Weight (kg)</label>
                <input type="number" step="0.01" name="weight_kg" class="form-control" value="{{ old('weight_kg') }}" oninput="calcChargeableWeight()">
              </div>
              <div class="col-md-4">
                <label class="form-label fw-600">Chargeable Weight (kg)</label>
                <input type="number" step="0.01" name="chargeable_weight" id="chargeableWeight" class="form-control" value="{{ old('chargeable_weight') }}" placeholder="Auto or manual">
              </div>
              <div class="col-md-4">
                <label class="form-label fw-600">Rate / kg (PKR)</label>
                <input type="number" step="0.01" name="rate_per_kg" class="form-control" value="{{ old('rate_per_kg') }}" oninput="calcFreight()">
              </div>
            </div>
          </div>
        </div>

        {{-- Sea Cargo Fields --}}
        <div id="seaFields" class="col-12 d-none">
          <div class="p-3 rounded-3" style="background:#f0fbff;border:1px solid #bae6fd;">
            <div class="fw-600 mb-3" style="font-size:.85rem;color:var(--crm-secondary);">🚢 Sea Cargo Pricing</div>
            <div class="row g-3">
              <div class="col-md-4">
                <label class="form-label fw-600">Volume (CBM)</label>
                <input type="number" step="0.001" name="cbm" class="form-control" value="{{ old('cbm') }}" oninput="calcFreight()">
              </div>
              <div class="col-md-4">
                <label class="form-label fw-600">Rate / CBM (PKR)</label>
                <input type="number" step="0.01" name="rate_per_cbm" class="form-control" value="{{ old('rate_per_cbm') }}" oninput="calcFreight()">
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  {{-- Cost Breakdown --}}
  <div class="card mb-4">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600"><i class="bi bi-calculator me-2 text-success"></i>Cost Breakdown (PKR)</h6></div>
    <div class="card-body px-4 py-4">
      <div class="row g-3">
        <div class="col-md-6"><label class="form-label fw-600">Freight Charges <span class="text-danger">*</span></label><input type="number" step="0.01" name="freight_charges" id="freightCharges" class="form-control costField" value="{{ old('freight_charges',0) }}" required oninput="calcTotal()"></div>
        <div class="col-md-6"><label class="form-label fw-600">Customs Charges</label><input type="number" step="0.01" name="customs_charges" class="form-control costField" value="{{ old('customs_charges',0) }}" oninput="calcTotal()"></div>
        <div class="col-md-6"><label class="form-label fw-600">Handling Charges</label><input type="number" step="0.01" name="handling_charges" class="form-control costField" value="{{ old('handling_charges',0) }}" oninput="calcTotal()"></div>
        <div class="col-md-6"><label class="form-label fw-600">Delivery Charges</label><input type="number" step="0.01" name="delivery_charges" class="form-control costField" value="{{ old('delivery_charges',0) }}" oninput="calcTotal()"></div>
        <div class="col-md-6"><label class="form-label fw-600">Other Charges</label><input type="number" step="0.01" name="other_charges" class="form-control costField" value="{{ old('other_charges',0) }}" oninput="calcTotal()"></div>
        <div class="col-md-6"><label class="form-label fw-600">Discount</label><input type="number" step="0.01" name="discount" class="form-control costField" value="{{ old('discount',0) }}" oninput="calcTotal()"></div>
        <div class="col-12">
          <div class="d-flex align-items-center justify-content-between p-4 rounded-3" style="background:linear-gradient(135deg,var(--crm-primary),var(--crm-secondary));color:#fff;">
            <div><div style="font-size:.8rem;opacity:.8;">TOTAL QUOTATION AMOUNT</div><div style="font-size:.72rem;opacity:.6;">All charges minus discount</div></div>
            <div class="fw-600" style="font-size:1.5rem;" id="totalDisplay">PKR 0</div>
          </div>
        </div>
      </div>
    </div>
  </div>

  {{-- Terms --}}
  <div class="card">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">Terms & Notes</h6></div>
    <div class="card-body px-4 py-4">
      <div class="mb-3">
        <label class="form-label fw-600">Terms & Conditions</label>
        <textarea name="terms_conditions" class="form-control" rows="4" placeholder="Payment terms, conditions, exclusions...">{{ old('terms_conditions', "1. Rates are subject to change without prior notice.\n2. Transit time is approximate and may vary due to customs or weather conditions.\n3. Insurance is not included unless specifically mentioned.\n4. This quotation is valid for the mentioned validity period only.\n5. All disputes shall be subject to Karachi jurisdiction.") }}</textarea>
      </div>
      <div>
        <label class="form-label fw-600">Internal Notes</label>
        <textarea name="notes" class="form-control" rows="2" placeholder="Notes visible to staff only...">{{ old('notes') }}</textarea>
      </div>
    </div>
  </div>

</div>
<div class="col-lg-4">
  <div class="card mb-4">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">Quotation Settings</h6></div>
    <div class="card-body px-4 py-4">
      <div class="mb-3">
        <label class="form-label fw-600">Status</label>
        <select name="status" class="form-select">
          <option value="draft" {{ old('status','draft')==='draft'?'selected':'' }}>Draft</option>
          <option value="sent" {{ old('status')==='sent'?'selected':'' }}>Sent to Customer</option>
        </select>
      </div>
      <div class="mb-3">
        <label class="form-label fw-600">Validity Date</label>
        <input type="date" name="validity_date" class="form-control" value="{{ old('validity_date', now()->addDays(7)->format('Y-m-d')) }}">
      </div>
    </div>
  </div>

  {{-- Live Preview --}}
  <div class="card mb-4" style="border:2px solid var(--crm-primary);">
    <div class="card-header py-3 px-4" style="background:var(--crm-primary);">
      <h6 class="mb-0 fw-600 text-white">💰 Live Total</h6>
    </div>
    <div class="card-body px-4 py-4 text-center">
      <div style="font-size:2rem;font-weight:800;color:var(--crm-primary);" id="bigTotal">PKR 0</div>
      <div style="font-size:.75rem;color:var(--crm-muted);margin-top:4px;">Total Quotation Amount</div>
    </div>
  </div>

  <div class="d-grid gap-2">
    <button type="submit" class="btn btn-crm btn-lg"><i class="bi bi-check-circle-fill me-2"></i>Save Quotation</button>
    <a href="{{ route('quotations.index') }}" class="btn btn-outline-secondary">Cancel</a>
  </div>
</div>
</div>
</form>
@endsection

@push('scripts')
<script>
function toggleServiceFields() {
    const type = document.getElementById('serviceType').value;
    document.getElementById('airFields').classList.toggle('d-none', type !== 'air_cargo');
    document.getElementById('seaFields').classList.toggle('d-none', type !== 'sea_cargo');
}

function calcFreight() {
    const type = document.getElementById('serviceType').value;
    let freight = 0;
    if (type === 'air_cargo') {
        const cw = parseFloat(document.getElementById('chargeableWeight').value) || 0;
        const rate = parseFloat(document.querySelector('[name="rate_per_kg"]').value) || 0;
        freight = cw * rate;
    } else {
        const cbm  = parseFloat(document.querySelector('[name="cbm"]').value) || 0;
        const rate = parseFloat(document.querySelector('[name="rate_per_cbm"]').value) || 0;
        freight = cbm * rate;
    }
    document.getElementById('freightCharges').value = freight.toFixed(2);
    calcTotal();
}

function calcTotal() {
    const fields = [...document.querySelectorAll('.costField')];
    const discount = parseFloat(document.querySelector('[name="discount"]').value) || 0;
    const subtotal = fields.filter(f => f.name !== 'discount').reduce((s, f) => s + (parseFloat(f.value)||0), 0);
    const total = Math.max(0, subtotal - discount);
    const fmt = 'PKR ' + total.toLocaleString('en-PK', {minimumFractionDigits:0});
    document.getElementById('totalDisplay').textContent = fmt;
    document.getElementById('bigTotal').textContent = fmt;
}

toggleServiceFields();
calcTotal();
document.querySelectorAll('.costField').forEach(el => el.addEventListener('input', calcTotal));
</script>
@endpush
