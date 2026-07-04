@extends('layouts.app')
@section('title','New Complaint')
@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="bi bi-headset me-2" style="color:#ff8300;"></i>Register New Complaint</h1>
        <p class="page-subtitle">Log a customer complaint or issue</p>
    </div>
    <a href="{{ route('complaints.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<form action="{{ route('complaints.store') }}" method="POST">
@csrf
<div class="row g-3">
<div class="col-lg-7">

{{-- Customer Details --}}
<div class="card mb-3" style="border-radius:14px;overflow:hidden;">
    <div class="card-header py-2 px-4" style="background:#f8fafc;">
        <h6 class="mb-0 fw-600" style="font-size:.82rem;"><i class="bi bi-person-vcard-fill me-2" style="color:#ff8300;"></i>Customer Details</h6>
    </div>
    <div class="card-body px-4 py-4">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label fw-600" style="font-size:.82rem;">Customer Name *</label>
                <input type="text" name="customer_name" class="form-control" placeholder="Full name" required>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-600" style="font-size:.82rem;">Mobile Number *</label>
                <input type="text" name="mobile" class="form-control" placeholder="03XX-XXXXXXX" required>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-600" style="font-size:.82rem;">WhatsApp Number</label>
                <input type="text" name="whatsapp" class="form-control" placeholder="Same as mobile if blank">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-600" style="font-size:.82rem;">Tracking Number</label>
                <input type="text" name="tracking_number" class="form-control" placeholder="If applicable">
            </div>
        </div>
    </div>
</div>

{{-- Complaint Details --}}
<div class="card mb-3" style="border-radius:14px;overflow:hidden;">
    <div class="card-header py-2 px-4" style="background:#f8fafc;">
        <h6 class="mb-0 fw-600" style="font-size:.82rem;"><i class="bi bi-exclamation-triangle-fill me-2" style="color:#ff8300;"></i>Complaint Details</h6>
    </div>
    <div class="card-body px-4 py-4">
        <div class="row g-3">
            <div class="col-12">
                <label class="form-label fw-600" style="font-size:.82rem;">Complaint Type *</label>
                <select name="complaint_type" id="complaintType" class="form-select" required onchange="toggleFields()">
                    <option value="">Select type</option>
                    @foreach(\App\Models\Complaint::$complaintTypes as $k=>$v)
                    <option value="{{ $k }}">{{ $v }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-12" id="platformField" style="display:none;">
                <label class="form-label fw-600" style="font-size:.82rem;">Platform</label>
                <select name="platform_name" class="form-select">
                    <option value="">Select platform</option>
                    @foreach(\App\Models\Complaint::$platforms as $p)
                    <option value="{{ $p }}">{{ $p }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-12" id="branchField" style="display:none;">
                <label class="form-label fw-600" style="font-size:.82rem;">Related Branch</label>
                <select name="branch_id" class="form-select">
                    <option value="">Select branch</option>
                    @foreach(\App\Models\Branch::where('status','active')->get() as $branch)
                    <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-12">
                <label class="form-label fw-600" style="font-size:.82rem;">Issue Description *</label>
                <textarea name="issue_description" class="form-control" rows="4" placeholder="Describe the customer's complaint in detail..." required></textarea>
            </div>

            <div class="col-12">
                <div class="form-check" style="background:#fef2f2;padding:10px 14px;border-radius:8px;border:1px solid #fecaca;">
                    <input type="checkbox" name="is_priority" id="isPriority" class="form-check-input" value="1">
                    <label class="form-check-label fw-600" for="isPriority" style="font-size:.85rem;color:#dc2626;"><i class="bi bi-exclamation-triangle-fill me-1"></i>Mark as Priority / Urgent</label>
                </div>
            </div>
        </div>
    </div>
</div>

</div>

<div class="col-lg-5">
    <div class="card mb-3" style="border-radius:14px;overflow:hidden;border:2px solid #ff8300;">
        <div class="card-header py-3 px-4" style="background:#ff8300;">
            <h6 class="mb-0 fw-700 text-white"><i class="bi bi-person-badge-fill me-2"></i>Assign CS Agent</h6>
        </div>
        <div class="card-body px-4 py-3">
            <label class="form-label fw-600" style="font-size:.82rem;">Who will handle this complaint?</label>
            <select name="assigned_to" class="form-select">
                <option value="">Leave unassigned for now</option>
                @foreach($csAgents as $agent)
                <option value="{{ $agent->id }}">{{ $agent->name }} — {{ ucfirst(str_replace('_',' ',$agent->role)) }}</option>
                @endforeach
            </select>
            <div style="font-size:.72rem;color:#94a3b8;margin-top:8px;">
                Selected agent will see this complaint in their assigned list.
            </div>
        </div>
    </div>

    <button type="submit" class="btn btn-crm w-100" style="padding:12px;">
        <i class="bi bi-check-circle-fill me-2"></i>Register Complaint
    </button>
</div>

</div>
</form>

@endsection

@push('scripts')
<script>
function toggleFields() {
    const type = document.getElementById('complaintType').value;
    document.getElementById('platformField').style.display = type === 'platform_order' ? 'block' : 'none';
    document.getElementById('branchField').style.display = type === 'branch_service' ? 'block' : 'none';
}
</script>
@endpush
