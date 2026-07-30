@extends('layouts.app')
@section('title', 'Customers')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Customers</h1>
        <p class="page-subtitle">{{ $customers->total() }} total customers registered</p>
    </div>
    <button type="button" class="btn btn-crm" onclick="openCreateCustomerModal()">
        <i class="bi bi-person-plus-fill me-2"></i>Add Customer
    </button>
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
                    <option value="online" {{ request('source')=='online'?'selected':'' }}>Online</option>
                    <option value="offline" {{ request('source')=='offline'?'selected':'' }}>Offline Market</option>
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
                    @if(auth()->user()->isHQ())
                    <th>Site</th>
                    @endif
                    <th>Contact</th>
                    <th>City</th>
                    <th>Sales Person</th>
                    <th>Status</th>
                    <th>Joined</th>
                    <th style="width:100px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($customers as $cust)
                @php
                    $custJson = $cust->only(['id','name','name_chinese','company_name','mobile','whatsapp','email','city','address','service_type','source','notes','assigned_to','status','customer_label','customer_category']);
                    $custStart = optional($cust->contract_start_date)->format('Y-m-d');
                    $custEnd = optional($cust->contract_end_date)->format('Y-m-d');
                @endphp
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-3">
                            <img src="https://ui-avatars.com/api/?name={{ urlencode($cust->name) }}&background=ff8300&color=fff&size=36"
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
                    @if(auth()->user()->isHQ())
                    <td>
                        @if($cust->branch)
                        <span style="font-size:.72rem;font-weight:700;padding:3px 9px;border-radius:5px;background:rgba(99,102,241,.1);color:#6366f1;">
                            <i class="bi bi-geo-alt-fill me-1"></i>{{ $cust->branch->name }}
                        </span>
                        @else
                        <span style="font-size:.72rem;color:#cbd5e1;">—</span>
                        @endif
                    </td>
                    @endif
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
                            <button type="button" class="btn btn-sm btn-outline-secondary" title="Edit"
                                    onclick='openEditCustomerModal(@json($custJson), @json($custStart), @json($custEnd))'>
                                <i class="bi bi-pencil"></i>
                            </button>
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
                    <td colspan="8" class="text-center py-5">
                        <i class="bi bi-people" style="font-size:2.5rem;color:#cbd5e1;display:block;margin-bottom:10px;"></i>
                        <div style="font-size:.9rem;color:var(--crm-muted);">No customers found</div>
                        <button type="button" class="btn btn-crm btn-sm mt-3" onclick="openCreateCustomerModal()">Add First Customer</button>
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

@include('customers._modal')

@endsection

@push('scripts')
@include('customers._modal_scripts')
@endpush
