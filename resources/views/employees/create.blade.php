{{-- resources/views/employees/create.blade.php --}}
@extends('layouts.app')
@section('title','Add Employee')
@section('content')
<div class="page-header">
    <div><h1 class="page-title">Add Employee</h1><p class="page-subtitle">Create a new CRM user account</p></div>
    <a href="{{ route('employees.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>
<div class="row justify-content-center">
<div class="col-lg-6">
  <div class="card">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600"><i class="bi bi-person-badge-fill me-2 text-primary"></i>Account Details</h6></div>
    <div class="card-body px-4 py-4">
      <form action="{{ route('employees.store') }}" method="POST">
      @csrf
      <div class="mb-3">
        <label class="form-label fw-600">Full Name <span class="text-danger">*</span></label>
        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" required>
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
      </div>
      <div class="mb-3">
        <label class="form-label fw-600">Email Address <span class="text-danger">*</span></label>
        <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" required>
        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
      </div>
      <div class="mb-3">
        <label class="form-label fw-600">Phone Number</label>
        <input type="text" name="phone" class="form-control" value="{{ old('phone') }}" placeholder="03001234567">
      </div>
      <div class="mb-3">
        <label class="form-label fw-600">Role <span class="text-danger">*</span></label>
        <select name="role" class="form-select" required>
            <option value="sales" {{ old('role')==='sales'?'selected':'' }}>Sales</option>
            <option value="operations" {{ old('role')==='operations'?'selected':'' }}>Operations</option>
            <option value="finance" {{ old('role')==='finance'?'selected':'' }}>Finance</option>
            <option value="admin" {{ old('role')==='admin'?'selected':'' }}>Admin</option>
            <option value="viewer" {{ old('role')==='viewer'?'selected':'' }}>Viewer</option>
            <option value="office_boy" {{ old('role')==='office_boy'?'selected':'' }}>Office Boy</option>
        </select>
      </div>
      <div class="mb-3">
        <label class="form-label fw-600">Password <span class="text-danger">*</span></label>
        <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" required minlength="8">
        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
      </div>
      <div class="mb-4">
        <label class="form-label fw-600">Confirm Password <span class="text-danger">*</span></label>
        <input type="password" name="password_confirmation" class="form-control" required>
      </div>
      <div class="d-grid gap-2">
        <button type="submit" class="btn btn-crm btn-lg"><i class="bi bi-check-circle-fill me-2"></i>Create Account</button>
        <a href="{{ route('employees.index') }}" class="btn btn-outline-secondary">Cancel</a>
      </div>
      </form>
    </div>
  </div>
</div>
</div>
@endsection
