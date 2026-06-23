{{-- resources/views/reports/employee.blade.php --}}
@extends('layouts.app')
@section('title','Employee Performance')
@section('content')
<div class="page-header">
    <div><h1 class="page-title">Employee Performance</h1><p class="page-subtitle">Team KPIs and conversion rates</p></div>
    <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>
<div class="card">
  <div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead><tr>
        <th>Employee</th><th>Customers</th><th>Inquiries</th>
        <th>Confirmed</th><th>Lost</th><th>Shipments</th><th>Conversion %</th>
      </tr></thead>
      <tbody>
      @forelse($employees as $emp)
      <tr>
        <td>
          <div class="fw-600" style="font-size:.85rem;">{{ $emp['name'] }}</div>
          <div style="font-size:.72rem;color:var(--crm-muted);">{{ $emp['email'] }}</div>
        </td>
        <td><span class="badge bg-primary">{{ $emp['customers'] }}</span></td>
        <td><span class="badge bg-warning text-dark">{{ $emp['inquiries'] }}</span></td>
        <td><span class="badge bg-success">{{ $emp['confirmed'] }}</span></td>
        <td><span class="badge bg-danger">{{ $emp['lost'] }}</span></td>
        <td><span class="badge bg-info">{{ $emp['shipments'] }}</span></td>
        <td>
          <div class="d-flex align-items-center gap-2">
            <div class="progress flex-grow-1" style="height:8px;border-radius:4px;">
              <div class="progress-bar bg-success" style="width:{{ $emp['conversion'] }}%;border-radius:4px;"></div>
            </div>
            <span style="font-size:.82rem;font-weight:600;min-width:40px;">{{ $emp['conversion'] }}%</span>
          </div>
        </td>
      </tr>
      @empty
      <tr><td colspan="7" class="text-center py-4" style="color:var(--crm-muted);">No employees found</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</div>
@endsection


{{-- ================================================================
   resources/views/reports/pdf.blade.php  (DomPDF)
================================================================ --}}
