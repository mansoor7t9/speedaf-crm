@extends('layouts.app')
@section('title','Finance — Expenses')
@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="bi bi-cash-stack me-2" style="color:#ff8300;"></i>Finance — Expenses</h1>
        <p class="page-subtitle">Office expenses and worker payments</p>
    </div>
    <a href="{{ route('expenses.create') }}" class="btn btn-crm btn-sm">
        <i class="bi bi-plus me-1"></i>Add Expense
    </a>
</div>

@if(session('success'))
<div class="alert alert-success">{{ session('success') }}</div>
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
            <div style="font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;">Today</div>
            <div style="font-size:1.4rem;font-weight:800;color:#10b981;margin-top:4px;">PKR {{ number_format($stats['today']) }}</div>
        </div>
    </div>
</div>

{{-- Filters --}}
<div class="card mb-3 p-3">
    <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
        <select name="type" class="form-select" style="width:170px;height:34px;font-size:.78rem;">
            <option value="">All Types</option>
            <option value="office_expense" {{ request('type')==='office_expense'?'selected':'' }}>Office Expense</option>
            <option value="worker_payment" {{ request('type')==='worker_payment'?'selected':'' }}>Worker Payment</option>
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
                <th class="py-2">Payment</th>
                <th class="py-2 text-end">Amount</th>
                <th class="py-2 pe-4"></th>
            </tr></thead>
            <tbody>
            @forelse($expenses as $exp)
            <tr>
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
                <td class="py-2" style="color:#64748b;max-width:220px;">{{ \Illuminate\Support\Str::limit($exp->description, 50) }}</td>
                <td class="py-2" style="text-transform:capitalize;color:#64748b;">{{ $exp->payment_method }}</td>
                <td class="py-2 text-end fw-700" style="color:#0f172a;">PKR {{ number_format($exp->amount) }}</td>
                <td class="py-2 pe-4">
                    <div class="d-flex gap-1 justify-content-end">
                        @if($exp->receipt_path)
                        <a href="{{ asset('storage/'.$exp->receipt_path) }}" target="_blank" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size:.7rem;height:24px;"><i class="bi bi-paperclip"></i></a>
                        @endif
                        <a href="{{ route('expenses.edit',$exp) }}" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size:.7rem;height:24px;"><i class="bi bi-pencil"></i></a>
                        <button onclick="delExp({{ $exp->id }})" class="btn btn-sm btn-outline-danger py-0 px-2" style="font-size:.7rem;height:24px;"><i class="bi bi-trash3"></i></button>
                    </div>
                </td>
            </tr>
            @empty
            <tr><td colspan="7" class="text-center py-5" style="color:#94a3b8;">No expenses recorded yet</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($expenses->hasPages())
<div class="mt-3">{{ $expenses->withQueryString()->links('pagination::bootstrap-5') }}</div>
@endif

@endsection

@push('scripts')
<script>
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
