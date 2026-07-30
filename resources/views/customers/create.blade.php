@extends('layouts.app')
@section('title', 'Add Customer')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Add New Customer</h1>
        <p class="page-subtitle">Fill in the customer details below</p>
    </div>
    <a href="{{ route('customers.index') }}" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Back
    </a>
</div>

<form action="{{ route('customers.store') }}" method="POST">
@csrf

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

        {{-- Personal Info --}}
        <div class="card mb-4">
            <div class="card-header py-3 px-4">
                <h6 class="mb-0 fw-600"><i class="bi bi-person-fill me-2 text-primary"></i>Personal Information</h6>
            </div>
            <div class="card-body px-4 py-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-600">Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                               value="{{ old('name') }}" placeholder="e.g. Ahmed Raza" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-600">Company Name</label>
                        <input type="text" name="company_name" class="form-control"
                               value="{{ old('company_name') }}" placeholder="e.g. Ahmed Imports Pvt Ltd">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-600">Mobile Number <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-phone"></i></span>
                            <input type="text" name="mobile" class="form-control @error('mobile') is-invalid @enderror"
                                   value="{{ old('mobile') }}" placeholder="03001234567" required>
                        </div>
                        @error('mobile')<div class="text-danger" style="font-size:.8rem;margin-top:4px;">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-600">WhatsApp Number</label>
                        <div class="input-group">
                            <span class="input-group-text" style="color:#25d366;"><i class="bi bi-whatsapp"></i></span>
                            <input type="text" name="whatsapp" class="form-control"
                                   value="{{ old('whatsapp') }}" placeholder="03001234567">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-600">Email Address</label>
                        <input type="email" name="email" class="form-control"
                               value="{{ old('email') }}" placeholder="customer@email.com">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-600">City</label>
                        <select name="city" class="form-select select2">
                            <option value="">— Select City —</option>
                            @foreach(['Karachi','Lahore','Islamabad','Rawalpindi','Faisalabad','Multan','Peshawar','Quetta','Sialkot','Gujranwala','Hyderabad','Sukkur','Other'] as $city)
                            <option value="{{ $city }}" {{ old('city')==$city?'selected':'' }}>{{ $city }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-600">Full Address</label>
                        <textarea name="address" class="form-control" rows="2" placeholder="Street, area, city...">{{ old('address') }}</textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-600">Notes</label>
                        <textarea name="notes" class="form-control" rows="3" placeholder="Any additional notes about this customer...">{{ old('notes') }}</textarea>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <div class="col-lg-4">

        {{-- Service & Source --}}
        <div class="card mb-4">
            <div class="card-header py-3 px-4">
                <h6 class="mb-0 fw-600"><i class="bi bi-gear-fill me-2 text-primary"></i>Service Details</h6>
            </div>
            <div class="card-body px-4 py-4">
                <div class="mb-3">
                    <label class="form-label fw-600">Service Type <span class="text-danger">*</span></label>
                    <div class="d-flex flex-column gap-2">
                        <label class="d-flex align-items-center gap-2 p-3 rounded-3 border cursor-pointer"
                               style="cursor:pointer;{{ old('service_type','air_cargo')=='air_cargo' ? 'border-color:var(--crm-primary)!important;background:rgba(26,86,219,.04);' : '' }}"
                               id="lbl-air" onclick="selectService('air_cargo',this)">
                            <input type="radio" name="service_type" value="air_cargo" {{ old('service_type','air_cargo')=='air_cargo'?'checked':'' }} style="display:none;">
                            <div style="width:36px;height:36px;border-radius:8px;background:rgba(26,86,219,.1);color:var(--crm-primary);display:flex;align-items:center;justify-content:center;">✈</div>
                            <div><div class="fw-600" style="font-size:.85rem;">Air Cargo</div><div style="font-size:.72rem;color:var(--crm-muted);">3–7 days delivery</div></div>
                        </label>
                        <label class="d-flex align-items-center gap-2 p-3 rounded-3 border cursor-pointer"
                               style="cursor:pointer;{{ old('service_type')=='sea_cargo' ? 'border-color:var(--crm-primary)!important;background:rgba(26,86,219,.04);' : '' }}"
                               id="lbl-sea" onclick="selectService('sea_cargo',this)">
                            <input type="radio" name="service_type" value="sea_cargo" {{ old('service_type')=='sea_cargo'?'checked':'' }} style="display:none;">
                            <div style="width:36px;height:36px;border-radius:8px;background:rgba(14,165,233,.1);color:var(--crm-secondary);display:flex;align-items:center;justify-content:center;">🚢</div>
                            <div><div class="fw-600" style="font-size:.85rem;">Sea Cargo</div><div style="font-size:.72rem;color:var(--crm-muted);">25–35 days delivery</div></div>
                        </label>
                        <label class="d-flex align-items-center gap-2 p-3 rounded-3 border cursor-pointer"
                               style="cursor:pointer;{{ old('service_type')=='both' ? 'border-color:var(--crm-primary)!important;background:rgba(26,86,219,.04);' : '' }}"
                               id="lbl-both" onclick="selectService('both',this)">
                            <input type="radio" name="service_type" value="both" {{ old('service_type')=='both'?'checked':'' }} style="display:none;">
                            <div style="width:36px;height:36px;border-radius:8px;background:rgba(139,92,246,.1);color:#8b5cf6;display:flex;align-items:center;justify-content:center;">✈🚢</div>
                            <div><div class="fw-600" style="font-size:.85rem;">Both Services</div><div style="font-size:.72rem;color:var(--crm-muted);">Air & Sea as needed</div></div>
                        </label>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-600">Lead Source <span class="text-danger">*</span></label>
                    <select name="source" class="form-select @error('source') is-invalid @enderror" required>
                        <option value="">— Select Source —</option>
                        <option value="online" {{ old('source')=='online'?'selected':'' }}>🌐 Online</option>
                        <option value="offline" {{ old('source')=='offline'?'selected':'' }}>🏬 Offline Market</option>
                    </select>
                </div>

                <div>
                    <label class="form-label fw-600">Sales Person</label>
                    <select name="assigned_to" class="form-select select2">
                        <option value="">— Unassigned —</option>
                        @foreach($employees as $emp)
                        <option value="{{ $emp->id }}" {{ old('assigned_to')==$emp->id?'selected':'' }}>{{ $emp->name }}</option>
                        @endforeach
                    </select>
                    @if($employees->isEmpty())
                    <div style="font-size:.72rem;color:#94a3b8;margin-top:6px;">No sales persons found in your branch yet.</div>
                    @endif
                </div>
            </div>
        </div>

        <div class="d-grid gap-2">
            <button type="submit" class="btn btn-crm btn-lg">
                <i class="bi bi-check-circle-fill me-2"></i>Save Customer
            </button>
            <a href="{{ route('customers.index') }}" class="btn btn-outline-secondary">Cancel</a>
        </div>

    </div>
</div>
</form>
@endsection

@push('scripts')
<script>
function selectService(val, el) {
    document.querySelectorAll('[id^="lbl-"]').forEach(l => {
        l.style.borderColor = ''; l.style.background = '';
    });
    el.style.borderColor = 'var(--crm-primary)';
    el.style.background = 'rgba(26,86,219,.04)';
    el.querySelector('input').checked = true;
}
</script>
@endpush
