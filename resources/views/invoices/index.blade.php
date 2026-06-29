@extends('layouts.app')
@section('title','Invoices')
@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Invoices</h1>
        <p class="page-subtitle">Manage all customer invoices and payments</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('invoices.settings') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-gear me-1"></i>Invoice Settings
        </a>
        <a href="{{ route('invoices.create') }}" class="btn btn-crm">
            <i class="bi bi-plus-lg me-1"></i>New Invoice
        </a>
    </div>
</div>

{{-- Stats --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="stat-card stat-primary">
            <div class="stat-icon"><i class="bi bi-receipt"></i></div>
            <div class="stat-value">{{ number_format($stats['total']) }}</div>
            <div class="stat-label">Total Invoiced (PKR)</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card stat-success">
            <div class="stat-icon"><i class="bi bi-check-circle-fill"></i></div>
            <div class="stat-value">{{ number_format($stats['paid']) }}</div>
            <div class="stat-label">Total Paid (PKR)</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card stat-warning">
            <div class="stat-icon"><i class="bi bi-clock-fill"></i></div>
            <div class="stat-value">{{ number_format($stats['unpaid']) }}</div>
            <div class="stat-label">Outstanding (PKR)</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card stat-danger">
            <div class="stat-icon"><i class="bi bi-exclamation-triangle-fill"></i></div>
            <div class="stat-value">{{ $stats['overdue'] }}</div>
            <div class="stat-label">Overdue Invoices</div>
        </div>
    </div>
</div>

{{-- Filters --}}
<div class="card mb-4">
    <div class="card-body py-3 px-4">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="search" class="form-control border-start-0 ps-0"
                           placeholder="Invoice number or customer..." value="{{ request('search') }}">
                </div>
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">All Status</option>
                    @foreach(['draft'=>'📝 Draft','sent'=>'📤 Sent','paid'=>'✅ Paid','partial'=>'⏳ Partial','overdue'=>'⚠️ Overdue','cancelled'=>'❌ Cancelled'] as $v=>$l)
                    <option value="{{ $v }}" {{ request('status')===$v?'selected':'' }}>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
            @if(auth()->user()->canViewAllData())
            <div class="col-md-2">
                <select name="employee_id" class="form-select">
                    <option value="">All Employees</option>
                    @foreach(\App\Models\User::where('status','active')->whereNotIn('role',['super_admin'])->get() as $emp)
                    <option value="{{ $emp->id }}" {{ request('employee_id')==$emp->id?'selected':'' }}>{{ $emp->name }}</option>
                    @endforeach
                </select>
            </div>
            @endif
            <div class="col-md-2">
                <select name="shipment_type" class="form-select">
                    <option value="">Air + Sea</option>
                    <option value="air" {{ request('shipment_type')==='air'?'selected':'' }}>
                        ✈️ By Air
                    </option>
                    <option value="sea" {{ request('shipment_type')==='sea'?'selected':'' }}>
                        🚢 By Sea
                    </option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-crm flex-fill">Filter</button>
                <a href="{{ route('invoices.index') }}" class="btn btn-outline-secondary">Reset</a>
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
                    <th>Invoice #</th>
                    <th>Customer</th>
                    <th>Date</th>
                    <th>Due Date</th>
                    <th>Total</th>
                    <th>Paid</th>
                    <th>Balance</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            @forelse($invoices as $inv)
            <tr>
                <td>
                    <div class="fw-600" style="font-size:.85rem;">{{ $inv->invoice_number }}</div>
                    @if($inv->order)
                    <div style="display:flex;align-items:center;gap:5px;margin-top:2px;">
                        <span style="font-size:.72rem;color:#ff8300;font-weight:600;">{{ $inv->order->order_number }}</span>
                        @if($inv->order->shipment_type === 'air')
                        <span style="font-size:.62rem;font-weight:700;padding:1px 5px;border-radius:4px;background:rgba(255,131,0,.1);color:#ff8300;"><i class="bi bi-airplane-fill"></i> AIR</span>
                        @else
                        <span style="font-size:.62rem;font-weight:700;padding:1px 5px;border-radius:4px;background:rgba(14,165,233,.1);color:#0ea5e9;"><i class="bi bi-water"></i> SEA</span>
                        @endif
                    </div>
                    @endif
                    <div style="font-size:.72rem;color:var(--crm-muted);">{{ $inv->created_at->format('d M Y') }}</div>
                </td>
                <td>
                    <div class="fw-600" style="font-size:.83rem;">{{ $inv->customer?->name ?? 'N/A' }}</div>
                    <div style="font-size:.72rem;color:var(--crm-muted);">{{ $inv->customer?->mobile ?? '' }}</div>
                </td>
                <td style="font-size:.83rem;">{{ $inv->invoice_date->format('d M Y') }}</td>
                <td style="font-size:.83rem;">
                    @if($inv->due_date)
                    <span class="{{ $inv->due_date->isPast() && $inv->status !== 'paid' ? 'text-danger fw-600' : '' }}">
                        {{ $inv->due_date->format('d M Y') }}
                    </span>
                    @else —
                    @endif
                </td>
                <td class="fw-600" style="color:var(--crm-primary);">
                    {{ $inv->currency_symbol }} {{ number_format($inv->total_amount) }}
                </td>
                <td class="fw-600 text-success">
                    {{ $inv->currency_symbol }} {{ number_format($inv->paid_amount) }}
                </td>
                <td class="fw-600 {{ $inv->balance_due > 0 ? 'text-danger' : 'text-success' }}">
                    {{ $inv->currency_symbol }} {{ number_format($inv->balance_due) }}
                </td>
                <td>
                    <span class="badge bg-{{ $inv->status_color }}">
                        {{ $inv->status_icon }} {{ $inv->status_label }}
                    </span>
                </td>
                <td>
                    <div class="d-flex gap-1">
                        <a href="{{ route('invoices.show', $inv) }}" class="btn btn-sm btn-outline-primary" title="View">
                            <i class="bi bi-eye"></i>
                        </a>
                        <a href="{{ route('invoices.pdf', $inv) }}" class="btn btn-sm btn-outline-danger" title="PDF">
                            <i class="bi bi-file-pdf"></i>
                        </a>
                        <a href="{{ route('invoices.edit', $inv) }}" class="btn btn-sm btn-outline-secondary" title="Edit">
                            <i class="bi bi-pencil"></i>
                        </a>
                        @if(auth()->user()->isAdmin())
                        <form action="{{ route('invoices.destroy', $inv) }}" method="POST"
                              onsubmit="return confirm('Delete invoice?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                        @endif
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="9" class="text-center py-5" style="color:var(--crm-muted);">
                    <i class="bi bi-receipt" style="font-size:2.5rem;display:block;margin-bottom:10px;color:#cbd5e1;"></i>
                    No invoices yet
                    <div class="mt-2">
                        <a href="{{ route('invoices.create') }}" class="btn btn-crm btn-sm">Create First Invoice</a>
                    </div>
                </td>
            </tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($invoices->hasPages())
    <div class="card-footer bg-white border-top d-flex justify-content-between align-items-center px-4 py-3">
        <div style="font-size:.82rem;color:var(--crm-muted);">
            Showing {{ $invoices->firstItem() }}–{{ $invoices->lastItem() }} of {{ $invoices->total() }}
        </div>
        {{ $invoices->withQueryString()->links('pagination::bootstrap-5') }}
    </div>
    @endif
</div>
@endsection
