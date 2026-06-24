@extends('layouts.app')
@section('title','CRM Support Tickets')
@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">🎫 Support Tickets</h1>
        <p class="page-subtitle">Submit and track your queries, issues, and complaints</p>
    </div>
    <a href="{{ route('crm-tickets.create') }}" class="btn btn-crm">
        <i class="bi bi-plus-lg me-1"></i>New Ticket
    </a>
</div>

{{-- Stats --}}
<div class="row g-3 mb-4">
    @foreach([
        ['open','Open','primary','circle-fill'],
        ['in_progress','In Progress','info','arrow-clockwise'],
        ['pending','Pending','warning','pause-circle-fill'],
        ['resolved','Resolved','success','check-circle-fill'],
    ] as [$key,$label,$color,$icon])
    <div class="col-6 col-md-3">
        <div class="stat-card stat-{{ $color }}">
            <div class="stat-icon"><i class="bi bi-{{ $icon }}"></i></div>
            <div class="stat-value">{{ $stats[$key] }}</div>
            <div class="stat-label">{{ $label }}</div>
        </div>
    </div>
    @endforeach
</div>

{{-- Filters --}}
<div class="card mb-4">
    <div class="card-body py-3 px-4">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="search" class="form-control border-start-0 ps-0"
                           placeholder="Ticket # or subject..." value="{{ request('search') }}">
                </div>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select">
                    <option value="">All Status</option>
                    @foreach(['open'=>'Open','in_progress'=>'In Progress','pending'=>'Pending','resolved'=>'Resolved','closed'=>'Closed'] as $v=>$l)
                    <option value="{{ $v }}" {{ request('status')===$v?'selected':'' }}>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="priority" class="form-select">
                    <option value="">All Priority</option>
                    @foreach(['urgent'=>'🔴 Urgent','high'=>'🟠 High','medium'=>'🟡 Medium','low'=>'🟢 Low'] as $v=>$l)
                    <option value="{{ $v }}" {{ request('priority')===$v?'selected':'' }}>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="category" class="form-select">
                    <option value="">All Categories</option>
                    @foreach(['order_issue'=>'Order Issue','shipment_query'=>'Shipment Query','invoice_dispute'=>'Invoice Dispute','customer_complaint'=>'Customer Complaint','system_issue'=>'System Issue','other'=>'Other'] as $v=>$l)
                    <option value="{{ $v }}" {{ request('category')===$v?'selected':'' }}>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-crm flex-fill">Filter</button>
                <a href="{{ route('crm-tickets.index') }}" class="btn btn-outline-secondary">Reset</a>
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
                    <th>Ticket #</th>
                    <th>Subject</th>
                    <th>Category</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Submitted By</th>
                    <th>Assigned To</th>
                    <th>Date</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            @forelse($tickets as $ticket)
            <tr>
                <td>
                    <div class="fw-600" style="font-size:.83rem;">{{ $ticket->ticket_number }}</div>
                </td>
                <td>
                    <div class="fw-600" style="font-size:.83rem;">{{ Str::limit($ticket->subject, 40) }}</div>
                    @if($ticket->order)<div style="font-size:.72rem;color:var(--crm-muted);">Order: {{ $ticket->order->order_number }}</div>@endif
                </td>
                <td style="font-size:.8rem;">{{ $ticket->category_label }}</td>
                <td>
                    <span class="badge bg-{{ $ticket->priority_color }}">{{ ucfirst($ticket->priority) }}</span>
                </td>
                <td>
                    <span class="badge bg-{{ $ticket->status_color }}">{{ $ticket->status_label }}</span>
                </td>
                <td style="font-size:.82rem;">{{ $ticket->createdBy?->name }}</td>
                <td style="font-size:.82rem;">{{ $ticket->assignedTo?->name ?? '—' }}</td>
                <td style="font-size:.78rem;color:var(--crm-muted);">{{ $ticket->created_at->format('d M Y') }}</td>
                <td>
                    <a href="{{ route('crm-tickets.show', $ticket) }}" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-eye"></i>
                    </a>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="9" class="text-center py-5" style="color:var(--crm-muted);">
                    <i class="bi bi-ticket-perforated" style="font-size:2.5rem;display:block;margin-bottom:10px;color:#cbd5e1;"></i>
                    No tickets yet
                    <div class="mt-2">
                        <a href="{{ route('crm-tickets.create') }}" class="btn btn-crm btn-sm">Submit First Ticket</a>
                    </div>
                </td>
            </tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($tickets->hasPages())
    <div class="card-footer bg-white border-top d-flex justify-content-between align-items-center px-4 py-3">
        <div style="font-size:.82rem;color:var(--crm-muted);">{{ $tickets->total() }} tickets total</div>
        {{ $tickets->withQueryString()->links('pagination::bootstrap-5') }}
    </div>
    @endif
</div>
@endsection
