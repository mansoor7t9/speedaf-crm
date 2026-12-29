@extends('layouts.app')
@section('title','Attendance')
@section('content')
<div class="page-header flex-wrap gap-2">
  <div><h1 class="page-title">Attendance</h1>
  <p class="page-subtitle">{{ $terminal->label }} · Pakistan time · Arrival by {{ $cutoff }} AM · Office ends at 5:00 PM</p></div>
  <form method="get" target="_self" action="{{ route('hr.attendance') }}" class="d-flex gap-2">
    <input type="date" name="day" aria-label="Attendance date" class="form-control" required value="{{ $day }}">
    <button class="btn btn-crm">Refresh</button>
  </form>
</div>
@if(session('attendance_notice'))
  <div class="alert alert-success">{{ session('attendance_notice') }}</div>
@endif
@if($unlinked->isNotEmpty())
  <details class="alert alert-warning">
    <summary>Unlinked scans · Latest device ID {{ $unlinked->first()->employee_no }} · Excluded from attendance</summary>
    <p class="mt-2 mb-1">Latest 10 across all dates, Pakistan time. Verify the ID in Person Management before linking. Saving a link does not import past scans.</p>
    @foreach($unlinked as $held)
      <div>Device ID {{ $held->employee_no }} · {{ $held->punched_at }} · {{ $held->direction }}</div>
    @endforeach
  </details>
@endif
@if($feedback)
  <div class="alert alert-warning" role="alert"><strong>Scan not saved</strong> · {{ $feedback }}</div>
@endif
@if($errors->any())
  <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif
<div class="card p-3 mb-3">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
    <strong>{{ $arrivals->count() }} checked in · {{ $arrivals->count() - $lateCount }} on time · {{ $lateCount }} late</strong>
    <span class="small">{{ !$terminal->token_hash ? 'Sync off' : ($terminal->last_received ? 'Last receipt · '.$terminal->last_received : 'Waiting for first saved scan') }}</span>
  </div>
  <div class="table-responsive mt-3">
    <table class="table align-middle mb-0">
      <thead><tr><th>Employee</th><th>First in</th><th>Arrival</th><th>Last out</th><th>All scans</th></tr></thead>
      <tbody>
      @forelse($staff as $employee)
        @php
          $log = $punches->get($employee->id, collect());
          $arrival = $arrivals->get($employee->id);
          $lastOut = $log->where('direction','out')->last();
        @endphp
        <tr><td>{{ $employee->name }}
          @if(isset($mapping[$employee->id]))
            <small class="d-block text-muted">Device ID {{ $mapping[$employee->id] }}</small>
          @endif
        </td>
        <td>{{ $arrival['time'] ?? '—' }}</td>
        <td>
          @if(!$arrival)
            <span class="text-muted">{{ isset($mapping[$employee->id]) ? 'No check-in' : '—' }}</span>
          @elseif($arrival['late'] > 0)
            <span class="badge rounded-pill" style="background:#ffedd5;color:#9a3412">Late · {{ $arrival['late'] }} min</span>
          @else
            <span class="badge rounded-pill" style="background:#dcfce7;color:#166534">On time</span>
          @endif
        </td>
        <td>{{ $lastOut ? substr($lastOut->punched_at,11) : '—' }}</td>
        <td>
        @forelse($log as $scan)
          <span class="badge bg-light text-dark">{{ substr($scan->punched_at,11) }} · {{ $scan->direction }}</span>
        @empty
          <small>{{ isset($mapping[$employee->id]) ? 'No scans' : 'ID not linked' }}</small>
        @endforelse
        </td></tr>
      @empty
        <tr><td colspan="5">Add employees in Users to link device IDs.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</div>
<details class="card p-3 mb-3" @if(!$terminal->token_hash || $errors->any()) open @endif>
  <summary class="fw-bold">Hikvision settings</summary>
  <div class="row g-4 mt-1">
    <form class="col-lg-6" method="post" target="_self" action="{{ route('hr.attendance.configure') }}">
      @csrf
      <input type="hidden" name="action" value="save">
      <label class="form-label" for="terminal-label">Office name</label>
      <input class="form-control mb-3" id="terminal-label" name="label" required maxlength="80" value="{{ old('label',$terminal->label) }}">
      <h6>Link employee IDs</h6>
      <p class="small text-muted">Enter each person’s employee number exactly as shown on the device. Leave blank to unlink. Saved changes apply to future imports.</p>
      @foreach($staff as $person)
        <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
          <label for="code-{{ $person->id }}">{{ $person->name }} <small>#{{ $person->id }}</small></label>
          <input style="max-width:160px" class="form-control" id="code-{{ $person->id }}" name="codes[{{ $person->id }}]" maxlength="32" placeholder="Device ID" value="{{ old('codes.'.$person->id,$mapping[$person->id] ?? '') }}">
        </div>
      @endforeach
      <button class="btn btn-crm mt-2">Save settings</button>
    </form>
    <div class="col-lg-6">
      <h6>Direct HTTPS · HTTP Listening</h6>
      <p class="small">Link employee IDs first. Use the private URL only on this terminal. Anyone with the URL can submit scans. The path may appear in server logs. Turn off picture uploads before connecting. Use an office connector if images must stay on site.</p>
      @if(!$terminal->token_hash)
        <form method="post" target="_self" action="{{ route('hr.attendance.configure') }}">
          @csrf
          <input type="hidden" name="action" value="direct">
          <button class="btn btn-crm">Create Hikvision URL</button>
        </form>
      @else
        <p>Sync enabled. Revoke the existing key below to switch methods or replace a lost URL.</p>
      @endif
      <hr>
      <h6>Alternative · Office connector</h6>
      <p class="small">For this method a local connector forwards verified scans over HTTPS. Create a key only when the connector is ready. Keep the device password on site.</p>
      <code class="text-break">{{ secure_url('/api/attendance/punch') }}</code>
      <details class="my-3 small"><summary>Connector format</summary>
        POST one JSON event with bearer authentication. Use in, out or scan. Retry the same event after network errors. Resolve unmapped IDs before retrying a 422.
        <code class="d-block text-break">{"employee_no":"001","time":"2026-12-01T09:00:00+05:00","direction":"in"}</code>
      </details>
      <form method="post" target="_self" action="{{ route('hr.attendance.configure') }}">
        @csrf
        <input type="hidden" name="action" value="{{ $terminal->token_hash ? 'disable' : 'issue' }}">
        <button class="btn btn-outline-secondary">{{ $terminal->token_hash ? 'Disable sync and revoke key' : 'Create sync key' }}</button>
      </form>
    </div>
  </div>
</details>
@endsection
