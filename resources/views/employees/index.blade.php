{{-- resources/views/employees/index.blade.php --}}
@extends('layouts.app')
@section('title','Employees')
@section('content')
<div class="page-header">
    <div><h1 class="page-title">Employees</h1><p class="page-subtitle">Manage CRM user accounts</p></div>
    <a href="{{ route('employees.create') }}" class="btn btn-crm"><i class="bi bi-person-plus-fill me-1"></i>Add Employee</a>
</div>
<div class="card">
  <div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead><tr><th>Employee</th><th>Email</th><th>Phone</th><th>Status</th><th>Last Login</th><th>Actions</th></tr></thead>
      <tbody>
      @forelse($employees as $emp)
      <tr>
        <td>
          <div class="d-flex align-items-center gap-3">
            <img src="{{ $emp->avatar_url }}" class="avatar-md">
            <div><div class="fw-600" style="font-size:.85rem;">{{ $emp->name }}</div><div style="font-size:.72rem;color:var(--crm-muted);">{{ ucfirst($emp->role) }}</div></div>
          </div>
        </td>
        <td style="font-size:.83rem;">{{ $emp->email }}</td>
        <td style="font-size:.83rem;">{{ $emp->phone ?? '—' }}</td>
        <td>
          <span class="badge {{ $emp->status==='active' ? 'bg-success' : ($emp->status==='inactive' ? 'bg-secondary' : 'bg-danger') }}">{{ ucfirst($emp->status) }}</span>
        </td>
        <td style="font-size:.78rem;color:var(--crm-muted);">{{ $emp->last_login_at ? \Carbon\Carbon::parse($emp->last_login_at)->diffForHumans() : 'Never' }}</td>
        <td>
          <div class="d-flex gap-1">
            <a href="{{ route('employees.show', $emp) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
            <a href="{{ route('employees.edit', $emp) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
            <form action="{{ route('employees.toggle', $emp) }}" method="POST">
              @csrf @method('PATCH')
              <button class="btn btn-sm {{ $emp->status==='active' ? 'btn-outline-warning' : 'btn-outline-success' }}" title="{{ $emp->status==='active' ? 'Disable' : 'Enable' }}">
                <i class="bi bi-{{ $emp->status==='active' ? 'pause-circle' : 'play-circle' }}"></i>
              </button>
            </form>
          </div>
        </td>
      </tr>
      @empty
      <tr><td colspan="6" class="text-center py-5" style="color:var(--crm-muted);">No employees found</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  @if($employees->hasPages())
  <div class="card-footer bg-white px-4 py-3">{{ $employees->links('pagination::bootstrap-5') }}</div>
  @endif
</div>
@endsection
