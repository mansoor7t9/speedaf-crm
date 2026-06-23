{{-- resources/views/audit-logs/index.blade.php --}}
@extends('layouts.app')
@section('title','Audit Logs')
@section('content')
<div class="page-header">
    <div><h1 class="page-title">Audit Logs</h1><p class="page-subtitle">Track all user activities in the system</p></div>
</div>
<div class="card mb-4">
  <div class="card-body py-3 px-4">
    <form method="GET" class="row g-2 align-items-end">
      <div class="col-md-3">
        <select name="user_id" class="form-select">
          <option value="">All Users</option>
          @foreach($users as $u)
          <option value="{{ $u->id }}" {{ request('user_id')==$u->id?'selected':'' }}>{{ $u->name }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-md-3">
        <input type="text" name="action" class="form-control" placeholder="Action (e.g. customer_created)..." value="{{ request('action') }}">
      </div>
      <div class="col-md-2">
        <input type="date" name="date" class="form-control" value="{{ request('date') }}">
      </div>
      <div class="col-md-2 d-flex gap-2">
        <button type="submit" class="btn btn-crm flex-fill">Filter</button>
        <a href="{{ route('audit-logs.index') }}" class="btn btn-outline-secondary">Reset</a>
      </div>
    </form>
  </div>
</div>
<div class="card">
  <div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead><tr><th>Time</th><th>User</th><th>Action</th><th>Record</th><th>IP Address</th></tr></thead>
      <tbody>
      @forelse($logs as $log)
      <tr>
        <td style="font-size:.78rem;color:var(--crm-muted);white-space:nowrap;">{{ $log->created_at->format('d M Y') }}<br>{{ $log->created_at->format('H:i:s') }}</td>
        <td>
          <div class="fw-600" style="font-size:.83rem;">{{ $log->user_name ?? 'System' }}</div>
        </td>
        <td>
          @php
          $actionColors = ['login'=>'success','logout'=>'secondary','created'=>'primary','updated'=>'warning','deleted'=>'danger','status_changed'=>'info'];
          $color = 'secondary';
          foreach($actionColors as $k=>$c) { if(str_contains($log->action,$k)) { $color=$c; break; } }
          @endphp
          <span class="badge bg-{{ $color }}">{{ str_replace('_',' ',ucfirst($log->action)) }}</span>
        </td>
        <td style="font-size:.8rem;">
          @if($log->model_type)
          <span class="text-muted">{{ $log->model_type }}</span> #{{ $log->model_id }}
          @else —
          @endif
        </td>
        <td style="font-size:.78rem;color:var(--crm-muted);">{{ $log->ip_address ?? '—' }}</td>
      </tr>
      @empty
      <tr><td colspan="5" class="text-center py-4" style="color:var(--crm-muted);">No audit logs found</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  @if($logs->hasPages())
  <div class="card-footer bg-white px-4 py-3 d-flex justify-content-between align-items-center">
    <div style="font-size:.82rem;color:var(--crm-muted);">{{ $logs->total() }} total records</div>
    {{ $logs->withQueryString()->links('pagination::bootstrap-5') }}
  </div>
  @endif
</div>
@endsection
