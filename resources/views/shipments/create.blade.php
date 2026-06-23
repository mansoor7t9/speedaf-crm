{{-- resources/views/shipments/create.blade.php --}}
@extends('layouts.app')
@section('title','New Shipment')
@section('content')
<div class="page-header">
    <div><h1 class="page-title">New Shipment</h1><p class="page-subtitle">Create a new cargo shipment record</p></div>
    <a href="{{ route('shipments.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>
<form action="{{ route('shipments.store') }}" method="POST">
@csrf
<div class="row g-4">
<div class="col-lg-8">
  <div class="card mb-4">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600"><i class="bi bi-truck-front-fill me-2 text-primary"></i>Shipment Details</h6></div>
    <div class="card-body px-4 py-4">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label fw-600">Shipment Type <span class="text-danger">*</span></label>
          <div class="d-flex gap-2">
            <label class="flex-fill p-3 border rounded-3 text-center" style="cursor:pointer;" id="lbl-air" onclick="setShipType('air',this)">
              <input type="radio" name="shipment_type" value="air" {{ old('shipment_type','air')==='air'?'checked':'' }} style="display:none;">
              <div style="font-size:1.5rem;">✈</div>
              <div class="fw-600" style="font-size:.82rem;">Air Cargo</div>
            </label>
            <label class="flex-fill p-3 border rounded-3 text-center" style="cursor:pointer;" id="lbl-sea" onclick="setShipType('sea',this)">
              <input type="radio" name="shipment_type" value="sea" {{ old('shipment_type')==='sea'?'checked':'' }} style="display:none;">
              <div style="font-size:1.5rem;">🚢</div>
              <div class="fw-600" style="font-size:.82rem;">Sea Cargo</div>
            </label>
          </div>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-600">Customer <span class="text-danger">*</span></label>
          <select name="customer_id" class="form-select select2" required>
            <option value="">— Select Customer —</option>
            @foreach($customers as $c)
            <option value="{{ $c->id }}" {{ old('customer_id')==$c->id?'selected':'' }}>{{ $c->name }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-600">Origin City (China)</label>
          <select name="origin_city" class="form-select select2" required>
            @foreach(['Guangzhou','Shenzhen','Shanghai','Yiwu','Beijing','Ningbo','Hangzhou','Dongguan','Chengdu'] as $c)
            <option {{ old('origin_city')===$c?'selected':'' }}>{{ $c }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-600">Destination City (Pakistan)</label>
          <select name="destination_city" class="form-select select2" required>
            @foreach(['Karachi','Lahore','Islamabad','Rawalpindi','Faisalabad','Multan','Peshawar','Quetta'] as $c)
            <option {{ old('destination_city')===$c?'selected':'' }}>{{ $c }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-12">
          <label class="form-label fw-600">Cargo Description</label>
          <textarea name="cargo_description" class="form-control" rows="2" placeholder="Mobile accessories, garments...">{{ old('cargo_description') }}</textarea>
        </div>
        <div class="col-md-4">
          <label class="form-label fw-600">Weight (kg)</label>
          <input type="number" step="0.01" name="weight_kg" class="form-control" value="{{ old('weight_kg') }}" placeholder="0.00">
        </div>
        <div class="col-md-4">
          <label class="form-label fw-600">Volume (CBM)</label>
          <input type="number" step="0.001" name="cbm" class="form-control" value="{{ old('cbm') }}" placeholder="0.000">
        </div>
        <div class="col-md-4">
          <label class="form-label fw-600">Pieces / Cartons</label>
          <input type="number" name="pieces" class="form-control" value="{{ old('pieces') }}" placeholder="0">
        </div>
        <div class="col-md-6">
          <label class="form-label fw-600">Departure Date</label>
          <input type="date" name="departure_date" class="form-control" value="{{ old('departure_date') }}">
        </div>
        <div class="col-md-6">
          <label class="form-label fw-600">Estimated Arrival</label>
          <input type="date" name="estimated_arrival" class="form-control" value="{{ old('estimated_arrival') }}">
        </div>
      </div>
    </div>
  </div>

  {{-- Costs --}}
  <div class="card">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600"><i class="bi bi-currency-rupee me-2 text-success"></i>Cost Breakdown (PKR)</h6></div>
    <div class="card-body px-4 py-4">
      <div class="row g-3">
        <div class="col-md-3"><label class="form-label fw-600">Freight Cost</label><input type="number" step="0.01" name="freight_cost" class="form-control costField" value="{{ old('freight_cost',0) }}" onchange="calcTotal()"></div>
        <div class="col-md-3"><label class="form-label fw-600">Customs Cost</label><input type="number" step="0.01" name="customs_cost" class="form-control costField" value="{{ old('customs_cost',0) }}" onchange="calcTotal()"></div>
        <div class="col-md-3"><label class="form-label fw-600">Handling Cost</label><input type="number" step="0.01" name="handling_cost" class="form-control costField" value="{{ old('handling_cost',0) }}" onchange="calcTotal()"></div>
        <div class="col-md-3"><label class="form-label fw-600">Delivery Cost</label><input type="number" step="0.01" name="delivery_cost" class="form-control costField" value="{{ old('delivery_cost',0) }}" onchange="calcTotal()"></div>
        <div class="col-12">
          <div class="d-flex align-items-center justify-content-between p-3 rounded-3" style="background:#f0f7ff;">
            <span class="fw-600">Total Cost</span>
            <span class="fw-600 fs-5" id="totalCostDisplay" style="color:var(--crm-primary);">PKR 0</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="col-lg-4">
  <div class="card mb-4">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">Status & Assignment</h6></div>
    <div class="card-body px-4 py-4">
      <div class="mb-3">
        <label class="form-label fw-600">Initial Status</label>
        <select name="status" class="form-select">
          <option value="pending">Pending</option>
          <option value="in_warehouse">In Warehouse</option>
          <option value="in_transit">In Transit</option>
        </select>
      </div>
      <div class="mb-3">
        <label class="form-label fw-600">Linked Quotation</label>
        <select name="quotation_id" class="form-select select2">
          <option value="">— None —</option>
          @foreach($quotations as $qt)
          <option value="{{ $qt->id }}" {{ old('quotation_id')==$qt->id?'selected':'' }}>{{ $qt->quotation_number }} ({{ $qt->customer->name }})</option>
          @endforeach
        </select>
      </div>
      <div>
        <label class="form-label fw-600">Assigned To</label>
        <select name="assigned_to" class="form-select select2">
          <option value="">— Unassigned —</option>
          @foreach($employees as $emp)
          <option value="{{ $emp->id }}" {{ old('assigned_to')==$emp->id?'selected':'' }}>{{ $emp->name }}</option>
          @endforeach
        </select>
      </div>
    </div>
  </div>
  <div class="d-grid gap-2">
    <button type="submit" class="btn btn-crm btn-lg"><i class="bi bi-check-circle-fill me-2"></i>Create Shipment</button>
    <a href="{{ route('shipments.index') }}" class="btn btn-outline-secondary">Cancel</a>
  </div>
</div>
</div>
</form>
@endsection
@push('scripts')
<script>
function setShipType(val, el) {
    document.querySelectorAll('[id^="lbl-"]').forEach(l => { l.style.borderColor=''; l.style.background=''; });
    el.style.borderColor='var(--crm-primary)'; el.style.background='rgba(26,86,219,.04)';
    el.querySelector('input').checked=true;
}
function calcTotal() {
    const total = [...document.querySelectorAll('.costField')].reduce((s,el) => s + (parseFloat(el.value)||0), 0);
    document.getElementById('totalCostDisplay').textContent = 'PKR ' + total.toLocaleString('en-PK');
}
// Init
document.getElementById('lbl-air').style.borderColor='var(--crm-primary)';
document.getElementById('lbl-air').style.background='rgba(26,86,219,.04)';
calcTotal();
document.querySelectorAll('.costField').forEach(el => el.addEventListener('input', calcTotal));
</script>
@endpush
