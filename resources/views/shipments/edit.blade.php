@extends('layouts.app')
@section('title','Edit Shipment')
@section('content')
<div class="page-header">
    <div><h1 class="page-title">Edit Shipment</h1><p class="page-subtitle">{{ $shipment->tracking_number }}</p></div>
    <a href="{{ route('shipments.show', $shipment) }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>
<form action="{{ route('shipments.update', $shipment) }}" method="POST">
@csrf @method('PUT')
<div class="row g-4">
<div class="col-lg-8">
  <div class="card mb-4">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">Shipment Details</h6></div>
    <div class="card-body px-4 py-4">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label fw-600">Customer</label>
          <select name="customer_id" class="form-select select2" required>
            @foreach($customers as $c)
            <option value="{{ $c->id }}" {{ old('customer_id',$shipment->customer_id)==$c->id?'selected':'' }}>{{ $c->name }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-600">Linked Quotation</label>
          <select name="quotation_id" class="form-select select2">
            <option value="">— None —</option>
            @foreach($quotations as $qt)
            <option value="{{ $qt->id }}" {{ old('quotation_id',$shipment->quotation_id)==$qt->id?'selected':'' }}>{{ $qt->quotation_number }} — {{ $qt->customer->name }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-600">Origin City (China)</label>
          <select name="origin_city" class="form-select select2">
            @foreach(['Guangzhou','Shenzhen','Shanghai','Yiwu','Beijing','Ningbo','Hangzhou','Dongguan','Chengdu'] as $c)
            <option {{ old('origin_city',$shipment->origin_city)===$c?'selected':'' }}>{{ $c }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-600">Destination City (Pakistan)</label>
          <select name="destination_city" class="form-select select2">
            @foreach(['Karachi','Lahore','Islamabad','Rawalpindi','Faisalabad','Multan','Peshawar','Quetta'] as $c)
            <option {{ old('destination_city',$shipment->destination_city)===$c?'selected':'' }}>{{ $c }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-12">
          <label class="form-label fw-600">Cargo Description</label>
          <textarea name="cargo_description" class="form-control" rows="2">{{ old('cargo_description',$shipment->cargo_description) }}</textarea>
        </div>
        <div class="col-md-4">
          <label class="form-label fw-600">Weight (kg)</label>
          <input type="number" step="0.01" name="weight_kg" class="form-control" value="{{ old('weight_kg',$shipment->weight_kg) }}">
        </div>
        <div class="col-md-4">
          <label class="form-label fw-600">Volume (CBM)</label>
          <input type="number" step="0.001" name="cbm" class="form-control" value="{{ old('cbm',$shipment->cbm) }}">
        </div>
        <div class="col-md-4">
          <label class="form-label fw-600">Pieces</label>
          <input type="number" name="pieces" class="form-control" value="{{ old('pieces',$shipment->pieces) }}">
        </div>
        <div class="col-md-6">
          <label class="form-label fw-600">Departure Date</label>
          <input type="date" name="departure_date" class="form-control" value="{{ old('departure_date',$shipment->departure_date?->format('Y-m-d')) }}">
        </div>
        <div class="col-md-6">
          <label class="form-label fw-600">Estimated Arrival</label>
          <input type="date" name="estimated_arrival" class="form-control" value="{{ old('estimated_arrival',$shipment->estimated_arrival?->format('Y-m-d')) }}">
        </div>
        <div class="col-md-6">
          <label class="form-label fw-600">Actual Arrival</label>
          <input type="date" name="actual_arrival" class="form-control" value="{{ old('actual_arrival',$shipment->actual_arrival?->format('Y-m-d')) }}">
        </div>
        <div class="col-md-6">
          <label class="form-label fw-600">Delivery Date</label>
          <input type="date" name="delivery_date" class="form-control" value="{{ old('delivery_date',$shipment->delivery_date?->format('Y-m-d')) }}">
        </div>
      </div>
    </div>
  </div>
  <div class="card">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">Cost Breakdown (PKR)</h6></div>
    <div class="card-body px-4 py-4">
      <div class="row g-3">
        <div class="col-md-3"><label class="form-label fw-600">Freight</label><input type="number" step="0.01" name="freight_cost" class="form-control costField" value="{{ old('freight_cost',$shipment->freight_cost) }}" oninput="calcTotal()"></div>
        <div class="col-md-3"><label class="form-label fw-600">Customs</label><input type="number" step="0.01" name="customs_cost" class="form-control costField" value="{{ old('customs_cost',$shipment->customs_cost) }}" oninput="calcTotal()"></div>
        <div class="col-md-3"><label class="form-label fw-600">Handling</label><input type="number" step="0.01" name="handling_cost" class="form-control costField" value="{{ old('handling_cost',$shipment->handling_cost) }}" oninput="calcTotal()"></div>
        <div class="col-md-3"><label class="form-label fw-600">Delivery</label><input type="number" step="0.01" name="delivery_cost" class="form-control costField" value="{{ old('delivery_cost',$shipment->delivery_cost) }}" oninput="calcTotal()"></div>
        <div class="col-12">
          <div class="d-flex align-items-center justify-content-between p-3 rounded-3" style="background:#f0f7ff;">
            <span class="fw-600">Total Cost</span>
            <span class="fw-600 fs-5" id="totalCostDisplay" style="color:var(--crm-primary);">PKR {{ number_format($shipment->total_cost) }}</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<div class="col-lg-4">
  <div class="card mb-4">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">Assignment</h6></div>
    <div class="card-body px-4 py-4">
      <div class="mb-3">
        <label class="form-label fw-600">Assigned To</label>
        <select name="assigned_to" class="form-select select2">
          <option value="">— Unassigned —</option>
          @foreach($employees as $emp)
          <option value="{{ $emp->id }}" {{ old('assigned_to',$shipment->assigned_to)==$emp->id?'selected':'' }}>{{ $emp->name }}</option>
          @endforeach
        </select>
      </div>
      <div class="alert alert-info" style="font-size:.82rem;border-radius:10px;">
        <i class="bi bi-info-circle me-1"></i>
        To update shipment status, use the <strong>Update Status</strong> button on the detail page.
      </div>
    </div>
  </div>
  <div class="d-grid gap-2">
    <button type="submit" class="btn btn-crm btn-lg"><i class="bi bi-check-circle-fill me-2"></i>Update Shipment</button>
    <a href="{{ route('shipments.show', $shipment) }}" class="btn btn-outline-secondary">Cancel</a>
  </div>
</div>
</div>
</form>
@endsection
@push('scripts')
<script>
function calcTotal() {
    const total = [...document.querySelectorAll('.costField')].reduce((s,el) => s + (parseFloat(el.value)||0), 0);
    document.getElementById('totalCostDisplay').textContent = 'PKR ' + total.toLocaleString('en-PK');
}
</script>
@endpush
