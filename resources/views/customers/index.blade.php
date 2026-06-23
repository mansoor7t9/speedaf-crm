@extends('layouts.app')
@section('title', 'Customers')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Customers</h1>
        <p class="page-subtitle">{{ $customers->total() }} total customers registered</p>
    </div>
    <a href="{{ route('customers.create') }}" class="btn btn-crm">
        <i class="bi bi-person-plus-fill me-2"></i>Add Customer
    </a>
</div>

{{-- Filters --}}
<div class="card mb-4">
    <div class="card-body py-3 px-4">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="search" class="form-control border-start-0 ps-0"
                           placeholder="Search name, mobile, email..." value="{{ request('search') }}">
                </div>
            </div>
            <div class="col-md-2">
                <select name="service_type" class="form-select">
                    <option value="">All Services</option>
                    <option value="air_cargo" {{ request('service_type')=='air_cargo'?'selected':'' }}>Air Cargo</option>
                    <option value="sea_cargo" {{ request('service_type')=='sea_cargo'?'selected':'' }}>Sea Cargo</option>
                    <option value="both" {{ request('service_type')=='both'?'selected':'' }}>Both</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="source" class="form-select">
                    <option value="">All Sources</option>
                    @foreach(['facebook','website','whatsapp','referral','tiktok','other'] as $s)
                    <option value="{{ $s }}" {{ request('source')==$s?'selected':'' }}>{{ ucfirst($s) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select">
                    <option value="">All Status</option>
                    <option value="active" {{ request('status')=='active'?'selected':'' }}>Active</option>
                    <option value="inactive" {{ request('status')=='inactive'?'selected':'' }}>Inactive</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-crm flex-fill">Filter</button>
                <a href="{{ route('customers.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

{{-- Table --}}
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Customer</th>
                    <th>Contact</th>
                    <th>City</th>
                    <th>Service</th>
                    <th>Source</th>
                    <th>Assigned To</th>
                    <th>Status</th>
                    <th>Joined</th>
                    <th style="width:100px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($customers as $cust)
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-3">
                            <img src="https://ui-avatars.com/api/?name={{ urlencode($cust->name) }}&background=1a56db&color=fff&size=36"
                                 class="avatar-sm">
                            <div>
                                <div class="fw-600" style="font-size:.85rem;">{{ $cust->name }}</div>
                                <div style="font-size:.72rem;color:var(--crm-muted);">{{ $cust->customer_code }}</div>
                                @if($cust->company_name)
                                <div style="font-size:.72rem;color:var(--crm-muted);">{{ $cust->company_name }}</div>
                                @endif
                            </div>
                        </div>
                    </td>
                    <td>
                        <div style="font-size:.83rem;">{{ $cust->mobile }}</div>
                        @if($cust->whatsapp)
                        <div style="font-size:.72rem;color:#25d366;"><i class="bi bi-whatsapp me-1"></i>{{ $cust->whatsapp }}</div>
                        @endif
                        @if($cust->email)
                        <div style="font-size:.72rem;color:var(--crm-muted);">{{ $cust->email }}</div>
                        @endif
                    </td>
                    <td style="font-size:.83rem;">{{ $cust->city ?? '—' }}</td>
                    <td>
                        @if($cust->service_type === 'air_cargo')
                            <span class="status-badge" style="background:rgba(26,86,219,.1);color:var(--crm-primary);">✈ Air Cargo</span>
                        @elseif($cust->service_type === 'sea_cargo')
                            <span class="status-badge" style="background:rgba(14,165,233,.1);color:var(--crm-secondary);">🚢 Sea Cargo</span>
                        @else
                            <span class="status-badge" style="background:rgba(139,92,246,.1);color:#8b5cf6;">✈🚢 Both</span>
                        @endif
                    </td>
                    <td>
                        @php $sourceIcons = ['facebook'=>'bi-facebook','website'=>'bi-globe','whatsapp'=>'bi-whatsapp','referral'=>'bi-share','tiktok'=>'bi-tiktok','other'=>'bi-three-dots']; @endphp
                        <span style="font-size:.8rem;color:var(--crm-muted);">
                            <i class="bi {{ $sourceIcons[$cust->source] ?? 'bi-three-dots' }} me-1"></i>{{ ucfirst($cust->source) }}
                        </span>
                    </td>
                    <td>
                        @if($cust->assignedTo)
                        <div class="d-flex align-items-center gap-2">
                            <img src="{{ $cust->assignedTo->avatar_url }}" class="avatar-sm" style="width:24px;height:24px;">
                            <span style="font-size:.78rem;">{{ $cust->assignedTo->name }}</span>
                        </div>
                        @else
                        <span style="font-size:.78rem;color:var(--crm-muted);">Unassigned</span>
                        @endif
                    </td>
                    <td>
                        <span class="badge {{ $cust->status === 'active' ? 'bg-success' : 'bg-secondary' }}">
                            {{ ucfirst($cust->status) }}
                        </span>
                    </td>
                    <td style="font-size:.78rem;color:var(--crm-muted);">{{ $cust->created_at->format('d M Y') }}</td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="{{ route('customers.show', $cust) }}" class="btn btn-sm btn-outline-primary" title="View">
                                <i class="bi bi-eye"></i>
                            </a>
                            <a href="{{ route('customers.edit', $cust) }}" class="btn btn-sm btn-outline-secondary" title="Edit">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <form action="{{ route('customers.destroy', $cust) }}" method="POST"
                                  onsubmit="return confirm('Delete {{ $cust->name }}?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger" title="Delete">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" class="text-center py-5">
                        <i class="bi bi-people" style="font-size:2.5rem;color:#cbd5e1;display:block;margin-bottom:10px;"></i>
                        <div style="font-size:.9rem;color:var(--crm-muted);">No customers found</div>
                        <a href="{{ route('customers.create') }}" class="btn btn-crm btn-sm mt-3">Add First Customer</a>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($customers->hasPages())
    <div class="card-footer bg-white border-top d-flex align-items-center justify-content-between px-4 py-3">
        <div style="font-size:.82rem;color:var(--crm-muted);">
            Showing {{ $customers->firstItem() }}–{{ $customers->lastItem() }} of {{ $customers->total() }}
        </div>
        {{ $customers->withQueryString()->links('pagination::bootstrap-5') }}
    </div>
    @endif
</div>
@endsection
