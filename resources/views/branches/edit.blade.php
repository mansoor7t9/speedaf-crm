@extends('layouts.app')
@section('title', 'Edit ' . $branch->name)
@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="bi bi-pencil-square me-2" style="color:#ff8300;"></i>Edit Site — {{ $branch->name }}</h1>
        <p class="page-subtitle">Update branch details, manager, and admin credentials</p>
    </div>
    <a href="{{ route('branches.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

@if($errors->any())
<div class="alert alert-danger">
    @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
</div>
@endif

<form action="{{ route('branches.update', $branch) }}" method="POST">
@csrf
@method('PUT')

<div class="row g-3">
<div class="col-lg-7">

    {{-- Site Details --}}
    <div class="card mb-3" style="border-radius:14px;overflow:hidden;">
        <div class="card-header py-2 px-4" style="background:#fff7ed;">
            <h6 class="mb-0 fw-600" style="font-size:.82rem;"><i class="bi bi-building me-2" style="color:#ff8300;"></i>Site Details</h6>
        </div>
        <div class="card-body px-4 py-4">
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label fw-600" style="font-size:.82rem;">Site Name *</label>
                    <input type="text" name="name" class="form-control" value="{{ $branch->name }}" required>
                </div>
                @if($branch->type === 'branch')
                <div class="col-md-6">
                    <label class="form-label fw-600" style="font-size:.82rem;">City</label>
                    <input type="text" name="city" class="form-control" value="{{ $branch->city }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-600" style="font-size:.82rem;">Ownership Type</label>
                    <select name="ownership_type" class="form-select">
                        <option value="company" {{ $branch->ownership_type==='company'?'selected':'' }}>Company Site</option>
                        <option value="franchise" {{ $branch->ownership_type==='franchise'?'selected':'' }}>Franchise</option>
                    </select>
                </div>
                @endif
                <div class="col-12">
                    <label class="form-label fw-600" style="font-size:.82rem;">Branch Manager Name</label>
                    <input type="text" name="manager_name" class="form-control" value="{{ $branch->manager_name }}" placeholder="Who leads this site?">
                </div>
                <div class="col-12">
                    <label class="form-label fw-600" style="font-size:.82rem;">Address</label>
                    <textarea name="address" class="form-control" rows="3">{{ $branch->address }}</textarea>
                </div>
            </div>
        </div>
    </div>

</div>

<div class="col-lg-5">

    {{-- Admin Credentials --}}
    <div class="card mb-3" style="border-radius:14px;overflow:hidden;border:2px solid #ff8300;">
        <div class="card-header py-3 px-4" style="background:#ff8300;">
            <h6 class="mb-0 fw-700 text-white"><i class="bi bi-key-fill me-2"></i>Site Admin Login</h6>
        </div>
        <div class="card-body px-4 py-4">
            @if($primaryAdmin)
            <input type="hidden" name="admin_id" value="{{ $primaryAdmin->id }}">
            <div style="font-size:.75rem;color:#94a3b8;margin-bottom:12px;">Current admin: <strong style="color:#0f172a;">{{ $primaryAdmin->name }}</strong></div>

            <div class="mb-3">
                <label class="form-label fw-600" style="font-size:.82rem;">Login Email</label>
                <input type="email" name="admin_email" class="form-control" value="{{ $primaryAdmin->email }}">
            </div>
            <div class="mb-3">
                <label class="form-label fw-600" style="font-size:.82rem;">New Password</label>
                <input type="text" name="admin_password" class="form-control" placeholder="Leave blank to keep current" minlength="6">
                <div style="font-size:.7rem;color:#94a3b8;margin-top:4px;">Only fill this to change the password.</div>
            </div>
            @else
            <div style="text-align:center;padding:16px;color:#94a3b8;font-size:.85rem;">No admin account found for this site.</div>
            @endif
        </div>
    </div>

    <button type="submit" class="btn btn-crm w-100" style="padding:12px;">
        <i class="bi bi-check-circle-fill me-2"></i>Save Changes
    </button>

</div>
</div>

</form>

@endsection
