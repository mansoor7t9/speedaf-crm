{{-- ================================================================
   resources/views/inquiries/create.blade.php
================================================================ --}}
@extends('layouts.app')
@section('title','New Inquiry')
@section('content')
<div class="page-header">
    <div><h1 class="page-title">New Inquiry</h1><p class="page-subtitle">Log a new customer inquiry or lead</p></div>
    <a href="{{ route('inquiries.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>
<form action="{{ route('inquiries.store') }}" method="POST">
@csrf
<div class="row g-4">
<div class="col-lg-8">
  <div class="card mb-4">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600"><i class="bi bi-chat-dots-fill me-2 text-primary"></i>Inquiry Details</h6></div>
    <div class="card-body px-4 py-4">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label fw-600">Customer <span class="text-danger">*</span></label>
          <select name="customer_id" class="form-select select2" required>
            <option value="">— Select Customer —</option>
            @foreach($customers as $c)
            <option value="{{ $c->id }}" {{ (old('customer_id', request('customer_id'))==$c->id)?'selected':'' }}>{{ $c->name }} ({{ $c->mobile }})</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-600">Service Type <span class="text-danger">*</span></label>
          <select name="service_type" class="form-select" required>
            <option value="air_cargo" {{ old('service_type')=='air_cargo'?'selected':'' }}>✈ Air Cargo</option>
            <option value="sea_cargo" {{ old('service_type')=='sea_cargo'?'selected':'' }}>🚢 Sea Cargo</option>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-600">Origin City (China)</label>
          <select name="origin_city" class="form-select select2">
            <option value="">— Select City —</option>
            @foreach(['Guangzhou','Shenzhen','Shanghai','Yiwu','Beijing','Ningbo','Hangzhou','Dongguan','Fuzhou','Chengdu','Wuhan','Tianjin'] as $city)
            <option value="{{ $city }}" {{ old('origin_city')==$city?'selected':'' }}>{{ $city }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-600">Destination City (Pakistan)</label>
          <select name="destination_city" class="form-select select2">
            <option value="">— Select City —</option>
            @foreach(['Karachi','Lahore','Islamabad','Rawalpindi','Faisalabad','Multan','Peshawar','Quetta','Sialkot','Gujranwala'] as $city)
            <option value="{{ $city }}" {{ old('destination_city')==$city?'selected':'' }}>{{ $city }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-600">Est. Weight (kg)</label>
          <input type="number" step="0.01" name="estimated_weight" class="form-control" value="{{ old('estimated_weight') }}" placeholder="0.00">
        </div>
        <div class="col-md-6">
          <label class="form-label fw-600">Est. Volume (CBM)</label>
          <input type="number" step="0.001" name="estimated_cbm" class="form-control" value="{{ old('estimated_cbm') }}" placeholder="0.000">
        </div>
        <div class="col-12">
          <label class="form-label fw-600">Cargo Description</label>
          <textarea name="cargo_description" class="form-control" rows="3" placeholder="Describe the goods (electronics, garments, machinery...)">{{ old('cargo_description') }}</textarea>
        </div>
      </div>
    </div>
  </div>
</div>
<div class="col-lg-4">
  <div class="card mb-4">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600"><i class="bi bi-sliders me-2 text-primary"></i>Assignment & Tracking</h6></div>
    <div class="card-body px-4 py-4">
      <div class="mb-3">
        <label class="form-label fw-600">Status <span class="text-danger">*</span></label>
        <select name="status" class="form-select" required>
          <option value="new_lead" {{ old('status','new_lead')=='new_lead'?'selected':'' }}>New Lead</option>
          <option value="follow_up" {{ old('status')=='follow_up'?'selected':'' }}>Follow Up</option>
          <option value="quotation_sent" {{ old('status')=='quotation_sent'?'selected':'' }}>Quotation Sent</option>
          <option value="negotiation" {{ old('status')=='negotiation'?'selected':'' }}>Negotiation</option>
          <option value="confirmed" {{ old('status')=='confirmed'?'selected':'' }}>Confirmed</option>
        </select>
      </div>
      <div class="mb-3">
        <label class="form-label fw-600">Priority</label>
        <select name="priority" class="form-select">
          <option value="medium" {{ old('priority','medium')=='medium'?'selected':'' }}>🟡 Medium</option>
          <option value="high" {{ old('priority')=='high'?'selected':'' }}>🔴 High</option>
          <option value="low" {{ old('priority')=='low'?'selected':'' }}>🟢 Low</option>
        </select>
      </div>
      <div class="mb-3">
        <label class="form-label fw-600">Assign To</label>
        <select name="assigned_to" class="form-select select2">
          <option value="">— Unassigned —</option>
          @foreach($employees as $emp)
          <option value="{{ $emp->id }}" {{ old('assigned_to')==$emp->id?'selected':'' }}>{{ $emp->name }}</option>
          @endforeach
        </select>
      </div>
      <hr>
      <div class="mb-3">
        <label class="form-label fw-600">Follow-up Date</label>
        <input type="date" name="follow_up_date" class="form-control" value="{{ old('follow_up_date') }}">
      </div>
      <div class="mb-3">
        <label class="form-label fw-600">Follow-up Time</label>
        <input type="time" name="follow_up_time" class="form-control" value="{{ old('follow_up_time') }}">
      </div>
      <div class="mb-3">
        <label class="form-label fw-600">Follow-up Notes</label>
        <textarea name="follow_up_notes" class="form-control" rows="2" placeholder="Reminder notes...">{{ old('follow_up_notes') }}</textarea>
      </div>
    </div>
  </div>
  <div class="d-grid gap-2">
    <button type="submit" class="btn btn-crm btn-lg"><i class="bi bi-check-circle-fill me-2"></i>Save Inquiry</button>
    <a href="{{ route('inquiries.index') }}" class="btn btn-outline-secondary">Cancel</a>
  </div>
</div>
</div>
</form>
@endsection
