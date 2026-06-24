{{-- resources/views/orders/edit.blade.php --}}
@extends('layouts.app')
@section('title','Edit Order')
@section('content')
<div class="page-header">
    <div><h1 class="page-title">Edit Order</h1><p class="page-subtitle">{{ $order->order_number }}</p></div>
    <a href="{{ route('orders.show', $order) }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>
<form action="{{ route('orders.update', $order) }}" method="POST">
@csrf @method('PUT')
<div class="row g-4">
<div class="col-lg-8">
  <div class="card mb-4">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">Order Details</h6></div>
    <div class="card-body px-4 py-4">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label fw-600">Customer</label>
          <select name="customer_id" class="form-select select2" required>
            @foreach($customers as $c)
            <option value="{{ $c->id }}" {{ old('customer_id',$order->customer_id)==$c->id?'selected':'' }}>{{ $c->name }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-600">Shipment Type</label>
          <select name="shipment_type" class="form-select">
            <option value="air" {{ $order->shipment_type==='air'?'selected':'' }}>✈ Air Cargo</option>
            <option value="sea" {{ $order->shipment_type==='sea'?'selected':'' }}>🚢 Sea Cargo</option>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-600">Origin City</label>
          <select name="origin_city" class="form-select select2" required>
            @foreach(['Guangzhou','Shenzhen','Shanghai','Yiwu','Beijing','Ningbo','Hangzhou','Dongguan','Chengdu'] as $c)
            <option {{ old('origin_city',$order->origin_city)===$c?'selected':'' }}>{{ $c }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label fw-600">Destination City</label>
          <select name="destination_city" class="form-select">
            @foreach(['Karachi','Lahore','Islamabad','Rawalpindi','Faisalabad','Multan'] as $c)
            <option {{ old('destination_city',$order->destination_city)===$c?'selected':'' }}>{{ $c }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-12">
          <label class="form-label fw-600">Cargo Description</label>
          <textarea name="cargo_description" class="form-control" rows="2">{{ old('cargo_description',$order->cargo_description) }}</textarea>
        </div>
      </div>
    </div>
  </div>
  <div class="card">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">Rates & Charges</h6></div>
    <div class="card-body px-4 py-4">
      <div class="row g-3">
        <div class="col-md-4"><label class="form-label fw-600">Rate per KG</label><input type="number" step="0.01" name="rate_per_kg" class="form-control" value="{{ old('rate_per_kg',$order->rate_per_kg) }}"></div>
        <div class="col-md-4"><label class="form-label fw-600">Rate per CBM</label><input type="number" step="0.01" name="rate_per_cbm" class="form-control" value="{{ old('rate_per_cbm',$order->rate_per_cbm) }}"></div>
        <div class="col-md-4"><label class="form-label fw-600">Customs Charges</label><input type="number" step="0.01" name="customs_charges" class="form-control" value="{{ old('customs_charges',$order->customs_charges) }}"></div>
        <div class="col-md-4"><label class="form-label fw-600">Handling Charges</label><input type="number" step="0.01" name="handling_charges" class="form-control" value="{{ old('handling_charges',$order->handling_charges) }}"></div>
        <div class="col-md-4"><label class="form-label fw-600">Delivery Charges</label><input type="number" step="0.01" name="delivery_charges" class="form-control" value="{{ old('delivery_charges',$order->delivery_charges) }}"></div>
        <div class="col-md-4"><label class="form-label fw-600">Additional Charges</label><input type="number" step="0.01" name="additional_charges" class="form-control" value="{{ old('additional_charges',$order->additional_charges) }}"></div>
        <div class="col-12"><label class="form-label fw-600">Departure Date</label><input type="date" name="departure_date" class="form-control" value="{{ old('departure_date',$order->departure_date?->format('Y-m-d')) }}"></div>
        <div class="col-12"><label class="form-label fw-600">Estimated Arrival</label><input type="date" name="estimated_arrival" class="form-control" value="{{ old('estimated_arrival',$order->estimated_arrival?->format('Y-m-d')) }}"></div>
      </div>
    </div>
  </div>
</div>
<div class="col-lg-4">
  <div class="card mb-4">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">Assignment</h6></div>
    <div class="card-body px-4 py-4">
      <label class="form-label fw-600">Assigned To</label>
      <select name="assigned_to" class="form-select select2">
        <option value="">— Unassigned —</option>
        @foreach($employees as $emp)
        <option value="{{ $emp->id }}" {{ old('assigned_to',$order->assigned_to)==$emp->id?'selected':'' }}>{{ $emp->name }}</option>
        @endforeach
      </select>
    </div>
  </div>
  <div class="d-grid gap-2">
    <button type="submit" class="btn btn-crm btn-lg"><i class="bi bi-check-circle-fill me-2"></i>Update Order</button>
    <a href="{{ route('orders.show', $order) }}" class="btn btn-outline-secondary">Cancel</a>
  </div>
</div>
</div>
</form>
@endsection
