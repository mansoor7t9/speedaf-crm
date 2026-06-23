{{-- resources/views/quotations/index.blade.php --}}
@extends('layouts.app')
@section('title','Quotations')
@section('content')
<div class="page-header">
    <div><h1 class="page-title">Quotations</h1><p class="page-subtitle">All generated quotations</p></div>
    <a href="{{ route('quotations.create') }}" class="btn btn-crm"><i class="bi bi-plus-lg me-1"></i>New Quotation</a>
</div>

<div class="card mb-4">
  <div class="card-body py-3 px-4">
    <form method="GET" class="row g-2 align-items-end">
      <div class="col-md-5">
        <div class="input-group">
          <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
          <input type="text" name="search" class="form-control border-start-0 ps-0" placeholder="Quotation number or customer..." value="{{ request('search') }}">
        </div>
      </div>
      <div class="col-md-2">
        <select name="status" class="form-select">
          <option value="">All Status</option>
          @foreach(['draft'=>'Draft','sent'=>'Sent','accepted'=>'Accepted','rejected'=>'Rejected','expired'=>'Expired'] as $v=>$l)
          <option value="{{ $v }}" {{ request('status')===$v?'selected':'' }}>{{ $l }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-md-2">
        <select name="service_type" class="form-select">
          <option value="">All Services</option>
          <option value="air_cargo" {{ request('service_type')==='air_cargo'?'selected':'' }}>✈ Air</option>
          <option value="sea_cargo" {{ request('service_type')==='sea_cargo'?'selected':'' }}>🚢 Sea</option>
        </select>
      </div>
      <div class="col-md-3 d-flex gap-2">
        <button type="submit" class="btn btn-crm flex-fill">Filter</button>
        <a href="{{ route('quotations.index') }}" class="btn btn-outline-secondary">Reset</a>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead><tr>
        <th>Quotation #</th><th>Customer</th><th>Service</th>
        <th>Route</th><th>Total Amount</th><th>Validity</th>
        <th>Status</th><th>Created</th><th>Actions</th>
      </tr></thead>
      <tbody>
      @forelse($quotations as $qt)
      <tr>
        <td><div class="fw-600" style="font-size:.85rem;">{{ $qt->quotation_number }}</div></td>
        <td>
          <div class="fw-600" style="font-size:.83rem;">{{ $qt->customer->name }}</div>
          <div style="font-size:.72rem;color:var(--crm-muted);">{{ $qt->customer->mobile }}</div>
        </td>
        <td>
          @if($qt->service_type==='air_cargo')
          <span class="badge" style="background:rgba(26,86,219,.12);color:var(--crm-primary);">✈ Air</span>
          @else
          <span class="badge" style="background:rgba(14,165,233,.12);color:var(--crm-secondary);">🚢 Sea</span>
          @endif
        </td>
        <td style="font-size:.82rem;">{{ $qt->origin_city }}<i class="bi bi-arrow-right mx-1 text-muted"></i>{{ $qt->destination_city }}</td>
        <td class="fw-600" style="color:var(--crm-primary);">PKR {{ number_format($qt->total_amount) }}</td>
        <td style="font-size:.82rem;">
          @if($qt->validity_date)
            <span class="{{ $qt->validity_date->isPast() ? 'text-danger' : '' }}">{{ $qt->validity_date->format('d M Y') }}</span>
          @else —
          @endif
        </td>
        <td><span class="badge bg-{{ $qt->status_color }}">{{ ucfirst($qt->status) }}</span></td>
        <td style="font-size:.78rem;color:var(--crm-muted);">{{ $qt->created_at->format('d M Y') }}</td>
        <td>
          <div class="d-flex gap-1">
            <a href="{{ route('quotations.show', $qt) }}" class="btn btn-sm btn-outline-primary" title="View"><i class="bi bi-eye"></i></a>
            <a href="{{ route('quotations.pdf', $qt) }}" class="btn btn-sm btn-outline-danger" title="PDF"><i class="bi bi-file-pdf"></i></a>
            <a href="{{ route('quotations.edit', $qt) }}" class="btn btn-sm btn-outline-secondary" title="Edit"><i class="bi bi-pencil"></i></a>
          </div>
        </td>
      </tr>
      @empty
      <tr><td colspan="9" class="text-center py-5" style="color:var(--crm-muted);">
        <i class="bi bi-file-earmark-text" style="font-size:2.5rem;display:block;margin-bottom:10px;color:#cbd5e1;"></i>No quotations found
      </td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  @if($quotations->hasPages())
  <div class="card-footer bg-white border-top d-flex justify-content-between align-items-center px-4 py-3">
    <div style="font-size:.82rem;color:var(--crm-muted);">Showing {{ $quotations->firstItem() }}–{{ $quotations->lastItem() }} of {{ $quotations->total() }}</div>
    {{ $quotations->withQueryString()->links('pagination::bootstrap-5') }}
  </div>
  @endif
</div>
@endsection
