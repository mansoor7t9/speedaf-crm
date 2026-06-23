{{-- resources/views/employees/show.blade.php --}}
@extends('layouts.app')
@section('title', $employee->name)
@section('content')
<div class="page-header">
    <div class="d-flex align-items-center gap-3">
        <img src="{{ $employee->avatar_url }}" style="width:56px;height:56px;border-radius:14px;">
        <div><h1 class="page-title mb-0">{{ $employee->name }}</h1><p class="page-subtitle mb-0">{{ $employee->email }}</p></div>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('employees.edit', $employee) }}" class="btn btn-crm btn-sm"><i class="bi bi-pencil me-1"></i>Edit</a>
    </div>
</div>
<div class="row g-4">
<div class="col-lg-4">
  <div class="card mb-4">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">Account Info</h6></div>
    <div class="card-body px-4 py-3">
      <div class="d-flex justify-content-between py-2 border-bottom" style="font-size:.83rem;"><span style="color:var(--crm-muted);">Status</span><span class="badge {{ $employee->status==='active'?'bg-success':'bg-secondary' }}">{{ ucfirst($employee->status) }}</span></div>
      <div class="d-flex justify-content-between py-2 border-bottom" style="font-size:.83rem;"><span style="color:var(--crm-muted);">Phone</span><span class="fw-600">{{ $employee->phone ?? '—' }}</span></div>
      <div class="d-flex justify-content-between py-2 border-bottom" style="font-size:.83rem;"><span style="color:var(--crm-muted);">Last Login</span><span class="fw-600">{{ $employee->last_login_at ? $employee->last_login_at->format('d M Y, H:i') : 'Never' }}</span></div>
      <div class="d-flex justify-content-between py-2" style="font-size:.83rem;"><span style="color:var(--crm-muted);">Last IP</span><span class="fw-600">{{ $employee->last_login_ip ?? '—' }}</span></div>
    </div>
  </div>

  {{-- Reset Password --}}
  <div class="card">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600"><i class="bi bi-key me-2"></i>Reset Password</h6></div>
    <div class="card-body px-4 py-4">
      <form action="{{ route('employees.reset-password', $employee) }}" method="POST">
        @csrf
        <div class="mb-3">
          <input type="password" name="password" class="form-control" placeholder="New password (min 8)" required minlength="8">
        </div>
        <div class="mb-3">
          <input type="password" name="password_confirmation" class="form-control" placeholder="Confirm password" required>
        </div>
        <button type="submit" class="btn btn-warning btn-sm w-100" onclick="return confirm('Reset this employee password?')">Reset Password</button>
      </form>
    </div>
  </div>
</div>

<div class="col-lg-8">
  <div class="row g-3 mb-4">
    @foreach([
      ['Customers','customers','primary','people-fill'],
      ['Inquiries','inquiries','warning','chat-dots-fill'],
      ['Confirmed','confirmed','success','check-circle-fill'],
      ['Shipments','shipments','info','truck-front-fill'],
    ] as [$label,$key,$color,$icon])
    <div class="col-6 col-md-3">
      <div class="stat-card stat-{{ $color }}">
        <div class="stat-icon"><i class="bi bi-{{ $icon }}"></i></div>
        <div class="stat-value">{{ $stats[$key] }}</div>
        <div class="stat-label">{{ $label }}</div>
      </div>
    </div>
    @endforeach
  </div>

  <div class="card">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">Recent Activity</h6></div>
    <div class="card-body p-0">
      @php
        $logs = \App\Models\AuditLog::where('user_id',$employee->id)->latest()->limit(20)->get();
      @endphp
      @forelse($logs as $log)
      <div class="d-flex align-items-center gap-3 px-4 py-3 border-bottom">
        <div style="width:34px;height:34px;border-radius:8px;background:rgba(26,86,219,.08);color:var(--crm-primary);display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:.85rem;">
          <i class="bi bi-activity"></i>
        </div>
        <div class="flex-grow-1">
          <div style="font-size:.82rem;font-weight:600;">{{ str_replace('_',' ',ucfirst($log->action)) }}</div>
          @if($log->model_type)<div style="font-size:.72rem;color:var(--crm-muted);">{{ $log->model_type }} #{{ $log->model_id }}</div>@endif
        </div>
        <div style="font-size:.72rem;color:var(--crm-muted);">{{ $log->created_at->diffForHumans() }}</div>
      </div>
      @empty
      <div class="text-center py-4" style="color:var(--crm-muted);font-size:.85rem;">No activity yet</div>
      @endforelse
    </div>
  </div>
</div>
</div>
@endsection


{{-- ================================================================
   resources/views/employees/edit.blade.php
================================================================ --}}
{{-- NOTE: Save as separate file: resources/views/employees/edit.blade.php --}}
