@extends('layouts.app')
@section('title','Edit Inquiry')
@section('content')
<div class="page-header">
    <div><h1 class="page-title">Edit Inquiry</h1><p class="page-subtitle">{{ $inquiry->inquiry_number }}</p></div>
    <a href="{{ route('inquiries.show', $inquiry) }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>
<form action="{{ route('inquiries.update', $inquiry) }}" method="POST">
@csrf @method('PUT')
<div class="row g-4">
<div class="col-lg-8">
  <div class="card mb-4">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">Inquiry Details</h6></div>
    <div class="card-body px-4 py-4">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label fw-600">Customer <span class="text-danger">*</span></label>
          <select name="customer_id" class="form-select select2" required>
            @foreach($customers as $c)
            <option value="{{ $c->id }}" {{ old('customer_id',$inquiry->customer_id)==$c->id?'selected':'' }}>{{ $c->name }} ({{ $c->mobile }})</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-600">Service Type</label>
          <select name="service_type" class="form-select">
            <option value="air_cargo" {{ old('service_type',$inquiry->service_type)=='air_cargo'?'selected':'' }}>✈ Air Cargo</option>
            <option value="sea_cargo" {{ old('service_type',$inquiry->service_type)=='sea_cargo'?'selected':'' }}>🚢 Sea Cargo</option>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-600">Origin City</label>
          <select name="origin_city" class="form-select select2">
            @foreach(['Guangzhou','Shenzhen','Shanghai','Yiwu','Beijing','Ningbo','Hangzhou','Dongguan','Fuzhou','Chengdu'] as $city)
            <option {{ old('origin_city',$inquiry->origin_city)==$city?'selected':'' }}>{{ $city }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-600">Destination City</label>
          <select name="destination_city" class="form-select select2">
            @foreach(['Karachi','Lahore','Islamabad','Rawalpindi','Faisalabad','Multan','Peshawar','Quetta'] as $city)
            <option {{ old('destination_city',$inquiry->destination_city)==$city?'selected':'' }}>{{ $city }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-600">Est. Weight (kg)</label>
          <input type="number" step="0.01" name="estimated_weight" class="form-control" value="{{ old('estimated_weight',$inquiry->estimated_weight) }}">
        </div>
        <div class="col-md-6">
          <label class="form-label fw-600">Est. Volume (CBM)</label>
          <input type="number" step="0.001" name="estimated_cbm" class="form-control" value="{{ old('estimated_cbm',$inquiry->estimated_cbm) }}">
        </div>
        <div class="col-12">
          <label class="form-label fw-600">Cargo Description</label>
          <textarea name="cargo_description" class="form-control" rows="3">{{ old('cargo_description',$inquiry->cargo_description) }}</textarea>
        </div>
        <div class="col-12">
          <label class="form-label fw-600">Lost Reason</label>
          <textarea name="lost_reason" class="form-control" rows="2" placeholder="If lost, explain why...">{{ old('lost_reason',$inquiry->lost_reason) }}</textarea>
        </div>
      </div>
    </div>
  </div>
</div>
<div class="col-lg-4">
  <div class="card mb-4">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">Assignment & Follow-up</h6></div>
    <div class="card-body px-4 py-4">
      <div class="mb-3">
        <label class="form-label fw-600">Priority</label>
        <select name="priority" class="form-select">
          <option value="high" {{ old('priority',$inquiry->priority)=='high'?'selected':'' }}>🔴 High</option>
          <option value="medium" {{ old('priority',$inquiry->priority)=='medium'?'selected':'' }}>🟡 Medium</option>
          <option value="low" {{ old('priority',$inquiry->priority)=='low'?'selected':'' }}>🟢 Low</option>
        </select>
      </div>
      <div class="mb-3">
        <label class="form-label fw-600">Assign To</label>
        <select name="assigned_to" class="form-select select2">
          <option value="">— Unassigned —</option>
          @foreach($employees as $emp)
          <option value="{{ $emp->id }}" {{ old('assigned_to',$inquiry->assigned_to)==$emp->id?'selected':'' }}>{{ $emp->name }}</option>
          @endforeach
        </select>
      </div>
      <hr>
      <div class="mb-3">
        <label class="form-label fw-600">Follow-up Date</label>
        <input type="date" name="follow_up_date" class="form-control" value="{{ old('follow_up_date', $inquiry->follow_up_date?->format('Y-m-d')) }}">
      </div>
      <div class="mb-3">
        <label class="form-label fw-600">Follow-up Time</label>
        <input type="time" name="follow_up_time" class="form-control" value="{{ old('follow_up_time', $inquiry->follow_up_time) }}">
      </div>
      <div>
        <label class="form-label fw-600">Follow-up Notes</label>
        <textarea name="follow_up_notes" class="form-control" rows="2">{{ old('follow_up_notes',$inquiry->follow_up_notes) }}</textarea>
      </div>
    </div>
  </div>
  <div class="d-grid gap-2">
    <button type="submit" class="btn btn-crm btn-lg"><i class="bi bi-check-circle-fill me-2"></i>Update Inquiry</button>
    <a href="{{ route('inquiries.show', $inquiry) }}" class="btn btn-outline-secondary">Cancel</a>
  </div>
</div>
</div>
</form>
@endsection
