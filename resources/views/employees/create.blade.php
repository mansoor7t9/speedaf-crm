@extends('layouts.app')
@section('title', 'Add Employee')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Add New Employee</h1>
        <p class="page-subtitle">Employee Code: <strong style="color:#ff8300;">{{ $nextCode }}</strong></p>
    </div>
    <a href="{{ route('employees.index') }}" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Back
    </a>
</div>

<form action="{{ route('employees.store') }}" method="POST" enctype="multipart/form-data" id="empForm">
@csrf

<div class="row g-4">
<div class="col-lg-8">

    {{-- Basic Information --}}
    <div class="card mb-4" style="border-radius:14px;overflow:hidden;">
        <div class="card-header py-3 px-4" style="background:#fff7ed;">
            <h6 class="mb-0 fw-700"><i class="bi bi-person-badge-fill me-2" style="color:#ff8300;"></i>Basic Information</h6>
        </div>
        <div class="card-body px-4 py-4">
            <div class="row g-3">
                <div class="col-md-3 text-center">
                    <label class="form-label fw-600 d-block" style="font-size:.8rem;">Profile Picture</label>
                    <div style="width:90px;height:90px;border-radius:50%;background:#f1f5f9;margin:0 auto 8px;display:flex;align-items:center;justify-content:center;overflow:hidden;border:2px dashed #cbd5e1;" id="photoPreview">
                        <i class="bi bi-camera-fill" style="font-size:1.5rem;color:#94a3b8;"></i>
                    </div>
                    <input type="file" name="profile_photo" id="photoInput" accept="image/*" class="form-control form-control-sm" onchange="previewPhoto(event)">
                </div>
                <div class="col-md-9">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-600">Full Name *</label>
                            <input type="text" name="name" class="form-control" placeholder="e.g. Ahmed Raza" required value="{{ old('name') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-600">Father Name</label>
                            <input type="text" name="father_name" class="form-control" placeholder="Father's name" value="{{ old('father_name') }}">
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-600">CNIC / National ID</label>
                    <input type="text" name="cnic" class="form-control" placeholder="42101-1234567-1" value="{{ old('cnic') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-600">Date of Birth</label>
                    <input type="date" name="date_of_birth" class="form-control" value="{{ old('date_of_birth') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-600">Gender</label>
                    <select name="gender" class="form-select">
                        <option value="">Select</option>
                        <option value="male">Male</option>
                        <option value="female">Female</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-600">Blood Group</label>
                    <select name="blood_group" class="form-select">
                        <option value="">Select</option>
                        @foreach(['A+','A-','B+','B-','O+','O-','AB+','AB-'] as $bg)
                        <option value="{{ $bg }}">{{ $bg }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
    </div>

    {{-- Contact Information --}}
    <div class="card mb-4" style="border-radius:14px;overflow:hidden;">
        <div class="card-header py-3 px-4" style="background:#f8fafc;">
            <h6 class="mb-0 fw-700"><i class="bi bi-telephone-fill me-2" style="color:#ff8300;"></i>Contact Information</h6>
        </div>
        <div class="card-body px-4 py-4">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-600">Mobile Number</label>
                    <input type="text" name="mobile" class="form-control" placeholder="03XX-XXXXXXX" value="{{ old('mobile') }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-600">WhatsApp Number</label>
                    <input type="text" name="whatsapp_number" class="form-control" placeholder="03XX-XXXXXXX" value="{{ old('whatsapp_number') }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-600">Official Email *</label>
                    <input type="email" name="email" class="form-control" placeholder="name@speedaf.pk" required value="{{ old('email') }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-600">Personal Email</label>
                    <input type="email" name="personal_email" class="form-control" placeholder="personal@email.com" value="{{ old('personal_email') }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-600">Current Address</label>
                    <textarea name="current_address" class="form-control" rows="2">{{ old('current_address') }}</textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-600">Permanent Address</label>
                    <textarea name="permanent_address" class="form-control" rows="2">{{ old('permanent_address') }}</textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-600">Emergency Contact Name</label>
                    <input type="text" name="emergency_contact_name" class="form-control" placeholder="Name" value="{{ old('emergency_contact_name') }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-600">Emergency Contact Number</label>
                    <input type="text" name="emergency_contact_number" class="form-control" placeholder="03XX-XXXXXXX" value="{{ old('emergency_contact_number') }}">
                </div>
            </div>
        </div>
    </div>

    {{-- Job Information --}}
    <div class="card mb-4" style="border-radius:14px;overflow:hidden;">
        <div class="card-header py-3 px-4" style="background:#fff7ed;">
            <h6 class="mb-0 fw-700"><i class="bi bi-briefcase-fill me-2" style="color:#ff8300;"></i>Job Information</h6>
        </div>
        <div class="card-body px-4 py-4">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-600">Department</label>
                    <select name="department" class="form-select">
                        <option value="">Select</option>
                        <option value="sales">Sales</option>
                        <option value="operations">Operations</option>
                        <option value="costing">Costing</option>
                        <option value="accounts">Accounts</option>
                        <option value="customer_support">Customer Support</option>
                        <option value="management">Management</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-600">Designation</label>
                    <input type="text" name="designation" class="form-control" placeholder="e.g. Sales Executive" value="{{ old('designation') }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-600">Reporting Manager</label>
                    <select name="reporting_manager_id" class="form-select">
                        <option value="">— None —</option>
                        @foreach($managers as $mgr)
                        <option value="{{ $mgr->id }}">{{ $mgr->name }} ({{ ucfirst(str_replace('_',' ',$mgr->role)) }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-600">Employment Type</label>
                    <select name="employment_type" class="form-select">
                        <option value="full_time">Full Time</option>
                        <option value="part_time">Part Time</option>
                        <option value="contract">Contract</option>
                        <option value="intern">Intern</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-600">Joining Date</label>
                    <input type="date" name="joining_date" class="form-control" value="{{ old('joining_date', now()->format('Y-m-d')) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-600">Probation End Date</label>
                    <input type="date" name="probation_end_date" class="form-control" value="{{ old('probation_end_date') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-600">Employee Status</label>
                    <select name="employee_status" class="form-select">
                        <option value="active">Active</option>
                        <option value="on_leave">On Leave</option>
                        <option value="suspended">Suspended</option>
                        <option value="resigned">Resigned</option>
                        <option value="terminated">Terminated</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    {{-- Login Information --}}
    <div class="card mb-4" style="border-radius:14px;overflow:hidden;">
        <div class="card-header py-3 px-4" style="background:#f8fafc;">
            <h6 class="mb-0 fw-700"><i class="bi bi-key-fill me-2" style="color:#ff8300;"></i>Login Information</h6>
        </div>
        <div class="card-body px-4 py-4">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-600">Username</label>
                    <input type="text" name="username" class="form-control" placeholder="e.g. ahmed.raza" value="{{ old('username') }}">
                </div>
                <div class="col-md-6"></div>
                <div class="col-md-6">
                    <label class="form-label fw-600">Password *</label>
                    <input type="password" name="password" class="form-control" required minlength="8">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-600">Confirm Password *</label>
                    <input type="password" name="password_confirmation" class="form-control" required minlength="8">
                </div>
                <div class="col-12">
                    <div class="form-check" style="background:#f8fafc;padding:10px 14px;border-radius:8px;">
                        <input type="checkbox" name="force_password_change" id="fpc" class="form-check-input" value="1">
                        <label class="form-check-label fw-600" for="fpc" style="font-size:.85rem;">Force password change on first login</label>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

<div class="col-lg-4">

    {{-- Role & Permissions --}}
    <div class="card mb-4" style="border-radius:14px;overflow:hidden;border:2px solid #ff8300;">
        <div class="card-header py-3 px-4" style="background:#ff8300;">
            <h6 class="mb-0 fw-700 text-white"><i class="bi bi-shield-lock-fill me-2"></i>Role & Permissions</h6>
        </div>
        <div class="card-body px-4 py-4">
            <label class="form-label fw-600">Role *</label>
            <select name="role" id="roleSelect" class="form-select mb-2" required onchange="toggleSalesSection()">
                <optgroup label="Admin">
                    <option value="admin">Admin</option>
                </optgroup>
                <optgroup label="Sales">
                    <option value="sales_manager">Sales Manager</option>
                    <option value="sales_executive" selected>Sales Executive (assigned parcels only)</option>
                </optgroup>
                <optgroup label="Operations">
                    <option value="operations_manager">Operations Manager</option>
                    <option value="operations_executive">Operations Executive</option>
                </optgroup>
                <optgroup label="Other">
                    <option value="customer_service">Customer Service Agent</option>
                    <option value="costing_team">Costing Team</option>
                    <option value="accounts">Accounts</option>
                    <option value="viewer">Viewer</option>
                    <option value="office_boy">Office Boy</option>
                </optgroup>
            </select>
            <div style="font-size:.72rem;color:#94a3b8;">Determines what this employee can access in the system.</div>
        </div>
    </div>

    {{-- Sales Assignment --}}
    <div class="card mb-4" style="border-radius:14px;overflow:hidden;" id="salesSection">
        <div class="card-header py-3 px-4" style="background:#fff7ed;">
            <h6 class="mb-0 fw-700"><i class="bi bi-graph-up-arrow me-2" style="color:#ff8300;"></i>Sales Assignment</h6>
        </div>
        <div class="card-body px-4 py-4">
            <div class="mb-3">
                <label class="form-label fw-600" style="font-size:.82rem;">Sales Team</label>
                <input type="text" name="sales_team" class="form-control" placeholder="e.g. Team Alpha">
            </div>
            <div class="mb-3">
                <label class="form-label fw-600" style="font-size:.82rem;">Sales Manager</label>
                <select name="sales_manager_id" class="form-select">
                    <option value="">— None —</option>
                    @foreach($managers as $mgr)
                    <option value="{{ $mgr->id }}">{{ $mgr->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="row g-2 mb-3">
                <div class="col-6">
                    <label class="form-label fw-600" style="font-size:.82rem;">Monthly Target (PKR)</label>
                    <input type="number" name="monthly_target" class="form-control" placeholder="0">
                </div>
                <div class="col-6">
                    <label class="form-label fw-600" style="font-size:.82rem;">Commission %</label>
                    <input type="number" name="commission_percent" class="form-control" placeholder="0" step="0.1" max="100">
                </div>
            </div>
            <div class="mb-3">
                <div class="form-check" style="background:#f8fafc;padding:10px 14px;border-radius:8px;">
                    <input type="checkbox" name="lead_auto_assignment" id="laa" class="form-check-input" value="1">
                    <label class="form-check-label fw-600" for="laa" style="font-size:.82rem;">Lead Auto Assignment</label>
                </div>
            </div>
            <div>
                <label class="form-label fw-600" style="font-size:.82rem;">Can View</label>
                <select name="sales_visibility" class="form-select">
                    <option value="own">Only Own Sales</option>
                    <option value="team">Team Sales</option>
                    <option value="all">All Sales</option>
                </select>
            </div>
        </div>
    </div>

    <button type="submit" class="btn btn-crm w-100" style="padding:14px;font-size:.95rem;">
        <i class="bi bi-check-circle-fill me-2"></i>Create Employee
    </button>

</div>
</div>

</form>
@endsection

@push('scripts')
<script>
function previewPhoto(e) {
    const file = e.target.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = function(ev) {
        document.getElementById('photoPreview').innerHTML = `<img src="${ev.target.result}" style="width:100%;height:100%;object-fit:cover;">`;
    };
    reader.readAsDataURL(file);
}

function toggleSalesSection() {
    const role = document.getElementById('roleSelect').value;
    const salesRoles = ['sales_manager', 'sales_executive'];
    document.getElementById('salesSection').style.display = salesRoles.includes(role) ? 'block' : 'none';
}
toggleSalesSection();
</script>
@endpush
