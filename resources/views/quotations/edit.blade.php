@extends('layouts.app')
@section('title','Edit Quotation')
@section('content')
<div class="page-header">
    <div><h1 class="page-title">Edit Quotation</h1><p class="page-subtitle">{{ $quotation->quotation_number }}</p></div>
    <a href="{{ route('quotations.show', $quotation) }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>
<form action="{{ route('quotations.update', $quotation) }}" method="POST">
@csrf @method('PUT')
<div class="row g-4">
<div class="col-lg-8">
  <div class="card mb-4">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">Quotation Details</h6></div>
    <div class="card-body px-4 py-4">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label fw-600">Service Type</label>
          <select name="service_type" class="form-select">
            <option value="air_cargo" {{ old('service_type',$quotation->service_type)==='air_cargo'?'selected':'' }}>✈ Air Cargo</option>
            <option value="sea_cargo" {{ old('service_type',$quotation->service_type)==='sea_cargo'?'selected':'' }}>🚢 Sea Cargo</option>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-600">Transit Days</label>
          <input type="number" name="transit_days" class="form-control" value="{{ old('transit_days',$quotation->transit_days) }}">
        </div>
        <div class="col-md-6">
          <label class="form-label fw-600">Origin City</label>
          <select name="origin_city" class="form-select select2" required>
            @foreach(['Guangzhou','Shenzhen','Shanghai','Yiwu','Beijing','Ningbo','Hangzhou','Dongguan','Chengdu'] as $c)
            <option {{ old('origin_city',$quotation->origin_city)===$c?'selected':'' }}>{{ $c }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-600">Destination City</label>
          <select name="destination_city" class="form-select select2" required>
            @foreach(['Karachi','Lahore','Islamabad','Rawalpindi','Faisalabad','Multan','Peshawar','Quetta'] as $c)
            <option {{ old('destination_city',$quotation->destination_city)===$c?'selected':'' }}>{{ $c }}</option>
            @endforeach
          </select>
        </div>
      </div>
    </div>
  </div>
  <div class="card mb-4">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">Cost Breakdown (PKR)</h6></div>
    <div class="card-body px-4 py-4">
      <div class="row g-3">
        <div class="col-md-4"><label class="form-label fw-600">Freight Charges</label><input type="number" step="0.01" name="freight_charges" class="form-control costField" value="{{ old('freight_charges',$quotation->freight_charges) }}" required oninput="calcTotal()"></div>
        <div class="col-md-4"><label class="form-label fw-600">Customs Charges</label><input type="number" step="0.01" name="customs_charges" class="form-control costField" value="{{ old('customs_charges',$quotation->customs_charges) }}" oninput="calcTotal()"></div>
        <div class="col-md-4"><label class="form-label fw-600">Handling Charges</label><input type="number" step="0.01" name="handling_charges" class="form-control costField" value="{{ old('handling_charges',$quotation->handling_charges) }}" oninput="calcTotal()"></div>
        <div class="col-md-4"><label class="form-label fw-600">Delivery Charges</label><input type="number" step="0.01" name="delivery_charges" class="form-control costField" value="{{ old('delivery_charges',$quotation->delivery_charges) }}" oninput="calcTotal()"></div>
        <div class="col-md-4"><label class="form-label fw-600">Other Charges</label><input type="number" step="0.01" name="other_charges" class="form-control costField" value="{{ old('other_charges',$quotation->other_charges) }}" oninput="calcTotal()"></div>
        <div class="col-md-4"><label class="form-label fw-600">Discount</label><input type="number" step="0.01" name="discount" class="form-control costField" value="{{ old('discount',$quotation->discount) }}" oninput="calcTotal()"></div>
        <div class="col-12">
          <div class="d-flex align-items-center justify-content-between p-3 rounded-3" style="background:#f0f7ff;">
            <span class="fw-600">Total</span>
            <span class="fw-600 fs-5" id="totalDisplay" style="color:var(--crm-primary);">PKR {{ number_format($quotation->total_amount) }}</span>
          </div>
        </div>
      </div>
    </div>
  </div>
  <div class="card">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">Terms & Notes</h6></div>
    <div class="card-body px-4 py-4">
      <div class="mb-3">
        <label class="form-label fw-600">Terms & Conditions</label>
        <textarea name="terms_conditions" class="form-control" rows="5">{{ old('terms_conditions',$quotation->terms_conditions) }}</textarea>
      </div>
      <div>
        <label class="form-label fw-600">Notes</label>
        <textarea name="notes" class="form-control" rows="2">{{ old('notes',$quotation->notes) }}</textarea>
      </div>
    </div>
  </div>
</div>
<div class="col-lg-4">
  <div class="card mb-4">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">Settings</h6></div>
    <div class="card-body px-4 py-4">
      <div class="mb-3">
        <label class="form-label fw-600">Status</label>
        <select name="status" class="form-select">
          @foreach(['draft'=>'Draft','sent'=>'Sent','accepted'=>'Accepted','rejected'=>'Rejected','expired'=>'Expired'] as $v=>$l)
          <option value="{{ $v }}" {{ old('status',$quotation->status)===$v?'selected':'' }}>{{ $l }}</option>
          @endforeach
        </select>
      </div>
      <div>
        <label class="form-label fw-600">Validity Date</label>
        <input type="date" name="validity_date" class="form-control" value="{{ old('validity_date',$quotation->validity_date?->format('Y-m-d')) }}">
      </div>
    </div>
  </div>
  <div class="d-grid gap-2">
    <button type="submit" class="btn btn-crm btn-lg"><i class="bi bi-check-circle-fill me-2"></i>Update Quotation</button>
    <a href="{{ route('quotations.show', $quotation) }}" class="btn btn-outline-secondary">Cancel</a>
  </div>
</div>
</div>
</form>
@endsection
@push('scripts')
<script>
function calcTotal() {
    const disc = parseFloat(document.querySelector('[name="discount"]').value)||0;
    const sub  = [...document.querySelectorAll('.costField')].filter(f=>f.name!=='discount').reduce((s,f)=>s+(parseFloat(f.value)||0),0);
    document.getElementById('totalDisplay').textContent = 'PKR ' + Math.max(0,sub-disc).toLocaleString('en-PK');
}
</script>
@endpush
