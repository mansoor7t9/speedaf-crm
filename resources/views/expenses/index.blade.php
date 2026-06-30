@extends('layouts.app')
@section('title','Finance — Expenses')
@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="bi bi-cash-stack me-2" style="color:#ff8300;"></i>Finance — Expenses</h1>
        <p class="page-subtitle">Office expenses and worker payments</p>
    </div>
    <div class="d-flex gap-2">
        @if(auth()->user()->canViewAllData())
        <a href="{{ route('expenses.advances') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-wallet2 me-1"></i>Cash Advances
        </a>
        @endif
        <a href="{{ route('expenses.create') }}" class="btn btn-crm btn-sm">
            <i class="bi bi-plus me-1"></i>Add Expense
        </a>
    </div>
</div>

@if(session('success'))
<div class="alert alert-success">{{ session('success') }}</div>
@endif

{{-- Balance Bar (Admin only) --}}
@if(auth()->user()->canViewAllData())
<div class="card mb-4" style="border-radius:14px;overflow:hidden;background:linear-gradient(135deg,#0f172a,#1e293b);">
    <div class="card-body px-4 py-3">
        <div class="d-flex flex-wrap gap-4 align-items-center">
            <div>
                <div style="font-size:.65rem;font-weight:700;color:rgba(255,255,255,.5);text-transform:uppercase;letter-spacing:.5px;">Total Cash Given</div>
                <div style="font-size:1.3rem;font-weight:800;color:#fff;">PKR {{ number_format($stats['total_advances']) }}</div>
            </div>
            <div style="width:1px;height:36px;background:rgba(255,255,255,.15);"></div>
            <div>
                <div style="font-size:.65rem;font-weight:700;color:rgba(255,255,255,.5);text-transform:uppercase;letter-spacing:.5px;">Total Spent (Approved)</div>
                <div style="font-size:1.3rem;font-weight:800;color:#f97316;">PKR {{ number_format($stats['total_office'] + $stats['total_worker']) }}</div>
            </div>
            <div style="width:1px;height:36px;background:rgba(255,255,255,.15);"></div>
            <div>
                <div style="font-size:.65rem;font-weight:700;color:rgba(255,255,255,.5);text-transform:uppercase;letter-spacing:.5px;">Remaining Balance</div>
                <div style="font-size:1.5rem;font-weight:800;color:{{ $stats['remaining_cash']>=0?'#10b981':'#ef4444' }};">PKR {{ number_format($stats['remaining_cash']) }}</div>
            </div>
            @if($stats['pending_count'] > 0)
            <div class="ms-auto">
                <a href="{{ route('expenses.index') }}?status=pending" style="background:#fbbf24;color:#78350f;padding:8px 16px;border-radius:8px;font-weight:700;font-size:.8rem;text-decoration:none;display:flex;align-items:center;gap:6px;">
                    <i class="bi bi-exclamation-triangle-fill"></i>{{ $stats['pending_count'] }} Pending Approval
                </a>
            </div>
            @endif
        </div>
    </div>
</div>
@endif

{{-- Stats --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card" style="border-radius:14px;padding:16px;">
            <div style="font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;">Office Expenses</div>
            <div style="font-size:1.4rem;font-weight:800;color:#ef4444;margin-top:4px;">PKR {{ number_format($stats['total_office']) }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card" style="border-radius:14px;padding:16px;">
            <div style="font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;">Worker Payments</div>
            <div style="font-size:1.4rem;font-weight:800;color:#8b5cf6;margin-top:4px;">PKR {{ number_format($stats['total_worker']) }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card" style="border-radius:14px;padding:16px;">
            <div style="font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;">This Month</div>
            <div style="font-size:1.4rem;font-weight:800;color:#ff8300;margin-top:4px;">PKR {{ number_format($stats['this_month']) }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card" style="border-radius:14px;padding:16px;">
            <div style="font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;">Pending Amount</div>
            <div style="font-size:1.4rem;font-weight:800;color:#f59e0b;margin-top:4px;">PKR {{ number_format($stats['pending_amount']) }}</div>
        </div>
    </div>
</div>

{{-- Filters --}}
<div class="card mb-3 p-3">
    <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
        <select name="type" class="form-select" style="width:160px;height:34px;font-size:.78rem;">
            <option value="">All Types</option>
            <option value="office_expense" {{ request('type')==='office_expense'?'selected':'' }}>Office Expense</option>
            <option value="worker_payment" {{ request('type')==='worker_payment'?'selected':'' }}>Worker Payment</option>
        </select>
        <select name="status" class="form-select" style="width:140px;height:34px;font-size:.78rem;">
            <option value="">All Status</option>
            <option value="pending" {{ request('status')==='pending'?'selected':'' }}>Pending</option>
            <option value="approved" {{ request('status')==='approved'?'selected':'' }}>Approved</option>
            <option value="rejected" {{ request('status')==='rejected'?'selected':'' }}>Rejected</option>
        </select>
        <select name="employee_id" class="form-select" style="width:160px;height:34px;font-size:.78rem;">
            <option value="">All Workers</option>
            @foreach($employees as $emp)
            <option value="{{ $emp->id }}" {{ request('employee_id')==$emp->id?'selected':'' }}>{{ $emp->name }}</option>
            @endforeach
        </select>
        <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}" style="width:140px;height:34px;font-size:.78rem;">
        <span style="font-size:.78rem;color:#94a3b8;">to</span>
        <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}" style="width:140px;height:34px;font-size:.78rem;">
        <button type="submit" class="btn btn-crm" style="height:34px;font-size:.78rem;">Filter</button>
        <a href="{{ route('expenses.index') }}" class="btn btn-outline-secondary" style="height:34px;font-size:.78rem;display:flex;align-items:center;"><i class="bi bi-x"></i></a>
    </form>
</div>

{{-- List --}}
<div class="card" style="border-radius:14px;overflow:hidden;">
    <div class="table-responsive">
        <table class="table mb-0" style="font-size:.83rem;">
            <thead><tr style="background:#fafafa;">
                <th class="px-4 py-2">Date</th>
                <th class="py-2">Type</th>
                <th class="py-2">Category / Worker</th>
                <th class="py-2">Description</th>
                <th class="py-2">Submitted By</th>
                <th class="py-2">Status</th>
                <th class="py-2 text-end">Amount</th>
                <th class="py-2 pe-4"></th>
            </tr></thead>
            <tbody>
            @forelse($expenses as $exp)
            <tr style="{{ $exp->status==='pending' ? 'background:#fffbeb;' : '' }}">
                <td class="px-4 py-2">{{ $exp->expense_date->format('d M Y') }}</td>
                <td class="py-2">
                    @if($exp->type === 'office_expense')
                    <span style="font-size:.7rem;font-weight:700;padding:2px 8px;border-radius:5px;background:rgba(239,68,68,.1);color:#ef4444;">Office</span>
                    @else
                    <span style="font-size:.7rem;font-weight:700;padding:2px 8px;border-radius:5px;background:rgba(139,92,246,.1);color:#8b5cf6;">Worker</span>
                    @endif
                </td>
                <td class="py-2">
                    @if($exp->type === 'office_expense')
                        {{ \App\Models\Expense::$officeCategories[$exp->category] ?? $exp->category }}
                    @else
                        <strong>{{ $exp->employee?->name ?? '—' }}</strong>
                    @endif
                </td>
                <td class="py-2" style="color:#64748b;max-width:200px;">{{ \Illuminate\Support\Str::limit($exp->description, 40) }}</td>
                <td class="py-2" style="color:#64748b;">{{ $exp->createdBy?->name ?? '—' }}</td>
                <td class="py-2">
                    @if($exp->status === 'pending')
                    <span style="font-size:.68rem;font-weight:700;padding:2px 8px;border-radius:5px;background:rgba(245,158,11,.12);color:#d97706;"><i class="bi bi-clock me-1"></i>Pending</span>
                    @elseif($exp->status === 'approved')
                    <span style="font-size:.68rem;font-weight:700;padding:2px 8px;border-radius:5px;background:rgba(16,185,129,.1);color:#10b981;"><i class="bi bi-check-circle-fill me-1"></i>Approved</span>
                    @else
                    <span style="font-size:.68rem;font-weight:700;padding:2px 8px;border-radius:5px;background:rgba(239,68,68,.1);color:#ef4444;"><i class="bi bi-x-circle-fill me-1"></i>Rejected</span>
                    @endif
                </td>
                <td class="py-2 text-end fw-700" style="color:#0f172a;">PKR {{ number_format($exp->amount) }}</td>
                <td class="py-2 pe-4">
                    <div class="d-flex gap-1 justify-content-end">
                        @if($exp->status === 'pending' && auth()->user()->canViewAllData())
                        <button onclick="approveExp({{ $exp->id }})" class="btn btn-sm py-0 px-2" style="font-size:.7rem;height:24px;background:#10b981;color:#fff;border:none;" title="Approve"><i class="bi bi-check-lg"></i></button>
                        <button onclick="rejectExp({{ $exp->id }})" class="btn btn-sm py-0 px-2" style="font-size:.7rem;height:24px;background:#ef4444;color:#fff;border:none;" title="Reject"><i class="bi bi-x-lg"></i></button>
                        @endif
                        @if($exp->receipt_path)
                        <a href="{{ asset('storage/'.$exp->receipt_path) }}" target="_blank" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size:.7rem;height:24px;"><i class="bi bi-paperclip"></i></a>
                        @endif
                        <a href="{{ route('expenses.edit',$exp) }}" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size:.7rem;height:24px;"><i class="bi bi-pencil"></i></a>
                        <button onclick="delExp({{ $exp->id }})" class="btn btn-sm btn-outline-danger py-0 px-2" style="font-size:.7rem;height:24px;"><i class="bi bi-trash3"></i></button>
                    </div>
                </td>
            </tr>
            @empty
            <tr><td colspan="8" class="text-center py-5" style="color:#94a3b8;">No expenses recorded yet</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($expenses->hasPages())
<div class="mt-3">{{ $expenses->withQueryString()->links('pagination::bootstrap-5') }}</div>
@endif

{{-- Reject Modal --}}
<div class="modal fade" id="rejectModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:380px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header border-0 px-4 pt-4 pb-2">
                <h6 class="modal-title fw-700">Reject Expense</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4 py-3">
                <label class="form-label fw-600" style="font-size:.82rem;">Reason (optional)</label>
                <textarea id="rejectReason" class="form-control" rows="2" placeholder="Why is this being rejected?"></textarea>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-danger btn-sm fw-600" onclick="confirmReject()">Reject Expense</button>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
function approveExp(id) {
    if (!confirm('Approve this expense?')) return;
    $.ajax({
        url: '/expenses/' + id + '/approve',
        method: 'PATCH',
        success: function() { location.reload(); },
        error: function(xhr) { alert(xhr.responseJSON?.error || 'Failed!'); }
    });
}

let rejectId = null;
function rejectExp(id) {
    rejectId = id;
    document.getElementById('rejectReason').value = '';
    new bootstrap.Modal(document.getElementById('rejectModal')).show();
}

function confirmReject() {
    $.ajax({
        url: '/expenses/' + rejectId + '/reject',
        method: 'PATCH',
        data: { reason: document.getElementById('rejectReason').value },
        success: function() { location.reload(); },
        error: function(xhr) { alert(xhr.responseJSON?.error || 'Failed!'); }
    });
}

function delExp(id) {
    if (!confirm('Delete this expense?')) return;
    $.ajax({
        url: '/expenses/' + id,
        method: 'DELETE',
        success: function() { location.reload(); },
        error: function() { alert('Failed to delete!'); }
    });
}
</script>
@endpush
