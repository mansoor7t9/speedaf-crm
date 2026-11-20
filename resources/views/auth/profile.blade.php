@extends('layouts.app')
@section('title','My Profile')
@section('content')
<div class="page-header">
    <div><h1 class="page-title">My Profile</h1><p class="page-subtitle">Manage your account settings</p></div>
</div>
<div class="row g-4">
<div class="col-lg-4">
  <div class="card mb-4 text-center">
    <div class="card-body px-4 py-5">
      <img src="{{ $user->avatar_url }}" style="width:80px;height:80px;border-radius:20px;margin-bottom:16px;">
      <h5 class="fw-600 mb-1">{{ $user->name }}</h5>
      <div style="font-size:.82rem;color:var(--crm-muted);">{{ $user->email }}</div>
      <span class="badge {{ $user->isAdmin() ? 'bg-primary' : 'bg-secondary' }} mt-2">{{ ucfirst($user->role) }}</span>
      @if($user->last_login_at)
      <div class="mt-3 p-2 rounded-3" style="background:#f8fafc;font-size:.78rem;color:var(--crm-muted);">
        Last login: {{ $user->last_login_at->format('d M Y, H:i') }}
      </div>
      @endif
    </div>
  </div>
</div>
<div class="col-lg-8">
  {{-- Update Profile --}}
  <div class="card mb-4">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600"><i class="bi bi-person-fill me-2 text-primary"></i>Profile Information</h6></div>
    <div class="card-body px-4 py-4">
      <form action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label fw-600">Full Name</label>
            <input type="text" name="name" class="form-control" value="{{ old('name',$user->name) }}" required>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-600">Phone</label>
            <input type="text" name="phone" class="form-control" value="{{ old('phone',$user->mobile) }}">
          </div>
          <div class="col-12">
            <label class="form-label fw-600">Profile Photo</label>
            <input type="file" name="avatar" class="form-control" accept="image/*">
          </div>
          <div class="col-12">
            <button type="submit" class="btn btn-crm"><i class="bi bi-check-circle-fill me-2"></i>Update Profile</button>
          </div>
        </div>
      </form>
    </div>
  </div>

  {{-- Change Password --}}
  <div class="card">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600"><i class="bi bi-key-fill me-2 text-warning"></i>Change Password</h6></div>
    <div class="card-body px-4 py-4">
      <form action="{{ route('profile.password') }}" method="POST">
        @csrf
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label fw-600">Current Password</label>
            <input type="password" name="current_password" class="form-control @error('current_password') is-invalid @enderror" required>
            @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>
          <div class="col-md-4">
            <label class="form-label fw-600">New Password</label>
            <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" required minlength="8">
            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>
          <div class="col-md-4">
            <label class="form-label fw-600">Confirm Password</label>
            <input type="password" name="password_confirmation" class="form-control" required>
          </div>
          <div class="col-12">
            <button type="submit" class="btn btn-warning"><i class="bi bi-shield-lock-fill me-2"></i>Change Password</button>
          </div>
        </div>
      </form>
    </div>
  </div>
</div>
</div>
@endsection
