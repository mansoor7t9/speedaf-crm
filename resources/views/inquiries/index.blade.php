@extends('layouts.app')
@section('title', 'Inquiries')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Inquiries</h1>
        <p class="page-subtitle">Manage and track all customer inquiries</p>
    </div>
    <a href="{{ route('inquiries.create') }}" class="btn btn-crm">
        <i class="bi bi-plus-lg me-1"></i>New Inquiry
    </a>
</div>

{{-- Status Pills --}}
<div class="d-flex flex-wrap gap-2 mb-4">
    <a href="{{ route('inquiries.index') }}" class="btn btn-sm {{ !request('status') ? 'btn-dark' : 'btn-outline-secondary' }}">
        All <span class="badge bg-white text-dark ms-1">{{ $statusCounts->sum() }}</span>
    </a>
    @foreach([
        'new_lead'       => ['New Lead',     'primary'],
        'follow_up'      => ['Follow Up',    'warning'],
        'quotation_sent' => ['Quotation Sent','info'],
        'negotiation'    => ['Negotiation',  'secondary'],
        'confirmed'      => ['Confirmed',    'success'],
        'lost'           => ['Lost',         'danger'],
    ] as $key => [$label, $color])
    <a href="{{ route('inquiries.index') }}?status={{ $key }}"
       class="btn btn-sm {{ request('status')===$key ? 'btn-'.$color : 'btn-outline-'.$color }}">
        {{ $label }}
        <span class="badge bg-white text-dark ms-1">{{ $statusCounts[$key] ?? 0 }}</span>
    </a>
    @endforeach
</div>

{{-- Filters --}}
<div class="card mb-4">
    <div class="card-body py-3 px-4">
        <form method="GET" class="row g-2 align-items-end">
            <input type="hidden" name="status" value="{{ request('status') }}">
            <div class="col-md-4">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="search" class="form-control border-start-0 ps-0"
                           placeholder="Customer name, inquiry number..." value="{{ request('search') }}">
                </div>
            </div>
            <div class="col-md-2">
                <select name="service_type" class="form-select">
                    <option value="">All Services</option>
                    <option value="air_cargo" {{ request('service_type')=='air_cargo'?'selected':'' }}>✈ Air Cargo</option>
                    <option value="sea_cargo" {{ request('service_type')=='sea_cargo'?'selected':'' }}>🚢 Sea Cargo</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="priority" class="form-select">
                    <option value="">All Priority</option>
                    <option value="high" {{ request('priority')=='high'?'selected':'' }}>🔴 High</option>
                    <option value="medium" {{ request('priority')=='medium'?'selected':'' }}>🟡 Medium</option>
                    <option value="low" {{ request('priority')=='low'?'selected':'' }}>🟢 Low</option>
                </select>
            </div>
            @if(auth()->user()->isAdmin())
            <div class="col-md-2">
                <select name="assigned_to" class="form-select">
                    <option value="">All Employees</option>
                    @foreach($employees as $emp)
                    <option value="{{ $emp->id }}" {{ request('assigned_to')==$emp->id?'selected':'' }}>{{ $emp->name }}</option>
                    @endforeach
                </select>
            </div>
            @endif
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-crm flex-fill">Filter</button>
                <a href="{{ route('inquiries.index') }}" class="btn btn-outline-secondary">Reset</a>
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
                    <th>Inquiry</th>
                    <th>Customer</th>
                    <th>Service</th>
                    <th>Route</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Follow-up</th>
                    <th>Assigned</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($inquiries as $inq)
                <tr class="{{ $inq->follow_up_date && $inq->follow_up_date->isToday() && !in_array($inq->status,['confirmed','lost']) ? 'table-warning' : '' }}">
                    <td>
                        <div class="fw-600" style="font-size:.85rem;">{{ $inq->inquiry_number }}</div>
                        <div style="font-size:.72rem;color:var(--crm-muted);">{{ $inq->created_at->format('d M Y') }}</div>
                    </td>
                    <td>
                        <div class="fw-600" style="font-size:.85rem;">{{ $inq->customer->name }}</div>
                        <div style="font-size:.72rem;color:var(--crm-muted);">{{ $inq->customer->mobile }}</div>
                    </td>
                    <td>
                        @if($inq->service_type === 'air_cargo')
                            <span class="badge" style="background:rgba(26,86,219,.12);color:var(--crm-primary);">✈ Air</span>
                        @else
                            <span class="badge" style="background:rgba(14,165,233,.12);color:var(--crm-secondary);">🚢 Sea</span>
                        @endif
                    </td>
                    <td style="font-size:.82rem;">
                        {{ $inq->origin_city ?? '—' }}
                        @if($inq->origin_city && $inq->destination_city) <i class="bi bi-arrow-right text-muted mx-1"></i> @endif
                        {{ $inq->destination_city ?? '' }}
                    </td>
                    <td>
                        @php $priorityColors = ['high'=>'danger','medium'=>'warning','low'=>'success'] @endphp
                        <span class="badge bg-{{ $priorityColors[$inq->priority] }}">{{ ucfirst($inq->priority) }}</span>
                    </td>
                    <td>
                        <span class="badge bg-{{ $inq->status_color }}" style="cursor:pointer;"
                              onclick="openStatusModal({{ $inq->id }}, '{{ $inq->status }}')">
                            {{ $inq->status_label }}
                        </span>
                    </td>
                    <td>
                        @if($inq->follow_up_date)
                        <div style="font-size:.82rem;{{ $inq->follow_up_date->isToday() ? 'color:#f59e0b;font-weight:600;' : ($inq->follow_up_date->isPast() ? 'color:#ef4444;' : 'color:var(--crm-text);') }}">
                            @if($inq->follow_up_date->isToday()) <i class="bi bi-alarm-fill me-1"></i>Today @elseif($inq->follow_up_date->isPast()) <i class="bi bi-exclamation-circle me-1"></i>Overdue @else {{ $inq->follow_up_date->format('d M') }} @endif
                        </div>
                        @else
                        <span style="color:var(--crm-muted);font-size:.8rem;">—</span>
                        @endif
                    </td>
                    <td>
                        @if($inq->assignedTo)
                        <div class="d-flex align-items-center gap-1">
                            <img src="{{ $inq->assignedTo->avatar_url }}" style="width:22px;height:22px;border-radius:50%;">
                            <span style="font-size:.78rem;">{{ explode(' ',$inq->assignedTo->name)[0] }}</span>
                        </div>
                        @else
                        <span style="font-size:.78rem;color:var(--crm-muted);">—</span>
                        @endif
                    </td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="{{ route('inquiries.show', $inq) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
                            <a href="{{ route('inquiries.edit', $inq) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
                            @if(auth()->user()->isAdmin())
                            <form action="{{ route('inquiries.destroy', $inq) }}" method="POST" onsubmit="return confirm('Delete this inquiry?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="9" class="text-center py-5" style="color:var(--crm-muted);">
                    <i class="bi bi-chat-square-dots" style="font-size:2.5rem;display:block;margin-bottom:10px;color:#cbd5e1;"></i>
                    No inquiries found
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($inquiries->hasPages())
    <div class="card-footer bg-white border-top d-flex align-items-center justify-content-between px-4 py-3">
        <div style="font-size:.82rem;color:var(--crm-muted);">Showing {{ $inquiries->firstItem() }}–{{ $inquiries->lastItem() }} of {{ $inquiries->total() }}</div>
        {{ $inquiries->withQueryString()->links('pagination::bootstrap-5') }}
    </div>
    @endif
</div>

{{-- Quick Status Modal --}}
<div class="modal fade" id="statusModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:400px;">
        <div class="modal-content" style="border-radius:16px;border:none;box-shadow:0 20px 60px rgba(0,0,0,.15);">
            <div class="modal-header border-0 pb-0 px-4 pt-4">
                <h6 class="modal-title fw-600">Update Inquiry Status</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4 py-3">
                <div class="mb-3">
                    <label class="form-label fw-600">New Status</label>
                    <select id="newStatus" class="form-select">
                        <option value="new_lead">New Lead</option>
                        <option value="follow_up">Follow Up</option>
                        <option value="quotation_sent">Quotation Sent</option>
                        <option value="negotiation">Negotiation</option>
                        <option value="confirmed">Confirmed</option>
                        <option value="lost">Lost</option>
                    </select>
                </div>
                <div id="lostReasonDiv" class="mb-3 d-none">
                    <label class="form-label fw-600">Reason for Loss</label>
                    <textarea id="lostReason" class="form-control" rows="2" placeholder="Why was this inquiry lost?"></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-600">Notes</label>
                    <textarea id="statusNotes" class="form-control" rows="2" placeholder="Optional notes..."></textarea>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pt-0 pb-4">
                <button class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-crm" id="saveStatus">Update Status</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
let currentInquiryId = null;
function openStatusModal(id, current) {
    currentInquiryId = id;
    document.getElementById('newStatus').value = current;
    document.getElementById('statusNotes').value = '';
    document.getElementById('lostReason').value = '';
    document.getElementById('lostReasonDiv').classList.add('d-none');
    new bootstrap.Modal(document.getElementById('statusModal')).show();
}
document.getElementById('newStatus').addEventListener('change', function() {
    document.getElementById('lostReasonDiv').classList.toggle('d-none', this.value !== 'lost');
});
document.getElementById('saveStatus').addEventListener('click', function() {
    const btn = this;
    btn.disabled = true; btn.textContent = 'Saving...';
    $.ajax({
        url: `/inquiries/${currentInquiryId}/status`,
        method: 'PATCH',
        data: {
            status: document.getElementById('newStatus').value,
            notes: document.getElementById('statusNotes').value,
            lost_reason: document.getElementById('lostReason').value,
        },
        success: () => location.reload(),
        error: () => { btn.disabled = false; btn.textContent = 'Update Status'; alert('Error!'); }
    });
});
</script>
@endpush
