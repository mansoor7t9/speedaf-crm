@extends('layouts.app')
@section('title', 'Edit Customer')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Edit Customer</h1>
        <p class="page-subtitle">{{ $customer->customer_code }} — {{ $customer->name }}</p>
    </div>
    <a href="{{ route('customers.show', $customer) }}" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Back
    </a>
</div>

<form action="{{ route('customers.update', $customer) }}" method="POST">
@csrf @method('PUT')

@if($errors->any())
<div class="alert alert-danger" style="border-radius:12px;">
    <strong><i class="bi bi-exclamation-triangle-fill me-1"></i>Please fix the following:</strong>
    <ul class="mb-0 mt-1">
        @foreach($errors->all() as $error)
        <li>{{ $error }}</li>
        @endforeach
    </ul>
</div>
@endif

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-header py-3 px-4">
                <h6 class="mb-0 fw-600"><i class="bi bi-person-fill me-2 text-primary"></i>Personal Information</h6>
            </div>
            <div class="card-body px-4 py-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-600">Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" value="{{ old('name', $customer->name) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-600">Company Name</label>
                        <input type="text" name="company_name" class="form-control" value="{{ old('company_name', $customer->company_name) }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-600">Mobile Number <span class="text-danger">*</span></label>
                        <input type="text" name="mobile" class="form-control" value="{{ old('mobile', $customer->mobile) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-600">WhatsApp Number</label>
                        <input type="text" name="whatsapp" class="form-control" value="{{ old('whatsapp', $customer->whatsapp) }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-600">Email Address</label>
                        <input type="email" name="email" class="form-control" value="{{ old('email', $customer->email) }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-600">City</label>
                        <select name="city" class="form-select select2">
                            <option value="">— Select City —</option>
                            @foreach(['Karachi','Lahore','Islamabad','Rawalpindi','Faisalabad','Multan','Peshawar','Quetta','Sialkot','Gujranwala','Hyderabad','Sukkur','Other'] as $city)
                            <option value="{{ $city }}" {{ old('city', $customer->city)==$city?'selected':'' }}>{{ $city }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-600">Full Address</label>
                        <textarea name="address" class="form-control" rows="2">{{ old('address', $customer->address) }}</textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-600">Notes</label>
                        <textarea name="notes" class="form-control" rows="3">{{ old('notes', $customer->notes) }}</textarea>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card mb-4">
            <div class="card-header py-3 px-4">
                <h6 class="mb-0 fw-600"><i class="bi bi-gear-fill me-2 text-primary"></i>Service & Account</h6>
            </div>
            <div class="card-body px-4 py-4">
                <div class="mb-3">
                    <label class="form-label fw-600">Service Type <span class="text-danger">*</span></label>
                    <select name="service_type" class="form-select" required>
                        <option value="air_cargo" {{ old('service_type',$customer->service_type)=='air_cargo'?'selected':'' }}>✈ Air Cargo</option>
                        <option value="sea_cargo" {{ old('service_type',$customer->service_type)=='sea_cargo'?'selected':'' }}>🚢 Sea Cargo</option>
                        <option value="both" {{ old('service_type',$customer->service_type)=='both'?'selected':'' }}>✈🚢 Both</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-600">Lead Source <span class="text-danger">*</span></label>
                    <select name="source" class="form-select" required>
                        @foreach(['facebook'=>'📘 Facebook','website'=>'🌐 Website','whatsapp'=>'📱 WhatsApp','referral'=>'🤝 Referral','tiktok'=>'🎵 TikTok','other'=>'📌 Other'] as $v=>$l)
                        <option value="{{ $v }}" {{ old('source',$customer->source)==$v?'selected':'' }}>{{ $l }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-600">Assigned To</label>
                    <select name="assigned_to" class="form-select select2">
                        <option value="">— Unassigned —</option>
                        @foreach($employees as $emp)
                        <option value="{{ $emp->id }}" {{ old('assigned_to',$customer->assigned_to)==$emp->id?'selected':'' }}>{{ $emp->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-600">Status</label>
                    <select name="status" class="form-select" required>
                        <option value="active" {{ old('status',$customer->status)=='active'?'selected':'' }}>Active</option>
                        <option value="inactive" {{ old('status',$customer->status)=='inactive'?'selected':'' }}>Inactive</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="d-grid gap-2">
            <button type="submit" class="btn btn-crm btn-lg">
                <i class="bi bi-check-circle-fill me-2"></i>Update Customer
            </button>
            <a href="{{ route('customers.show', $customer) }}" class="btn btn-outline-secondary">Cancel</a>
        </div>
    </div>
</div>
</form>
@endsection
