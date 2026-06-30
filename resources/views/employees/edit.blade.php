@extends('layouts.app')
@section('title','Edit Employee')
@section('content')
<div class="page-header">
    <div><h1 class="page-title">Edit Employee</h1><p class="page-subtitle">{{ $employee->name }}</p></div>
    <a href="{{ route('employees.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>
<div class="row justify-content-center">
<div class="col-lg-6">
  <div class="card">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">Edit Account</h6></div>
    <div class="card-body px-4 py-4">
      <form action="{{ route('employees.update', $employee) }}" method="POST">
      @csrf @method('PUT')
      <div class="mb-3">
        <label class="form-label fw-600">Full Name <span class="text-danger">*</span></label>
        <input type="text" name="name" class="form-control" value="{{ old('name',$employee->name) }}" required>
      </div>
      <div class="mb-3">
        <label class="form-label fw-600">Email Address <span class="text-danger">*</span></label>
        <input type="email" name="email" class="form-control" value="{{ old('email',$employee->email) }}" required>
      </div>
      <div class="mb-3">
        <label class="form-label fw-600">Phone</label>
        <input type="text" name="phone" class="form-control" value="{{ old('phone',$employee->phone) }}">
      </div>
      <div class="mb-3">
        <label class="form-label fw-600">Role</label>
        <select name="role" class="form-select">
            <option value="sales" {{ $employee->role==='sales'?'selected':'' }}>Sales</option>
            <option value="operations" {{ $employee->role==='operations'?'selected':'' }}>Operations</option>
            <option value="finance" {{ $employee->role==='finance'?'selected':'' }}>Finance</option>
            <option value="admin" {{ $employee->role==='admin'?'selected':'' }}>Admin</option>
            <option value="viewer" {{ $employee->role==='viewer'?'selected':'' }}>Viewer</option>
            <option value="office_boy" {{ $employee->role==='office_boy'?'selected':'' }}>Office Boy</option>
        </select>
      </div>
      <div class="mb-4">
        <label class="form-label fw-600">Status</label>
        <select name="status" class="form-select" required>
          <option value="active" {{ old('status',$employee->status)==='active'?'selected':'' }}>Active</option>
          <option value="inactive" {{ old('status',$employee->status)==='inactive'?'selected':'' }}>Inactive</option>
          <option value="suspended" {{ old('status',$employee->status)==='suspended'?'selected':'' }}>Suspended</option>
        </select>
      </div>
      <div class="d-grid gap-2">
        <button type="submit" class="btn btn-crm btn-lg"><i class="bi bi-check-circle-fill me-2"></i>Update Employee</button>
        <a href="{{ route('employees.index') }}" class="btn btn-outline-secondary">Cancel</a>
      </div>
      </form>
    </div>
  </div>
</div>

{{-- Password Reset Card --}}
<div class="col-lg-6 mt-4 mt-lg-0" style="max-width:600px;margin:16px auto 0;">
  <div class="card" style="border:2px solid rgba(239,68,68,.2);border-radius:12px;">
    <div class="card-header py-3 px-4" style="background:rgba(239,68,68,.05);">
        <h6 class="mb-0 fw-600" style="color:#dc2626;"><i class="bi bi-key-fill me-2"></i>Reset Password</h6>
    </div>
    <div class="card-body px-4 py-4">
      <form action="{{ route('employees.reset-password', $employee) }}" method="POST">
      @csrf
      <div class="mb-3">
        <label class="form-label fw-600" style="font-size:.82rem;">New Password *</label>
        <input type="password" name="password" class="form-control" placeholder="Min 8 characters" required minlength="8">
      </div>
      <div class="mb-4">
        <label class="form-label fw-600" style="font-size:.82rem;">Confirm Password *</label>
        <input type="password" name="password_confirmation" class="form-control" placeholder="Repeat password" required>
      </div>
      <button type="submit" class="btn btn-danger w-100 fw-600"
              onclick="return confirm('Reset password for {{ $employee->name }}?')">
          <i class="bi bi-key me-2"></i>Reset Password
      </button>
      </form>
    </div>
  </div>
</div>

</div>
@endsection
