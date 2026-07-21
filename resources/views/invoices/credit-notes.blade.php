@extends('layouts.app')
@section('title', 'Credit Notes')
@section('content')
<style>
.fin-nav { display:flex;gap:6px;overflow-x:auto;background:#fff;border:1px solid #f1f5f9;border-radius:12px;padding:6px;margin-bottom:16px; }
.fin-nav a { display:flex;align-items:center;gap:6px;padding:8px 14px;border-radius:9px;font-size:.76rem;font-weight:700;color:#64748b;text-decoration:none;white-space:nowrap; }
.fin-nav a.active { background:#ff8300;color:#fff; }
</style>
<div class="fin-nav">
    <a href="{{ route('dashboard') }}"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a>
    <a href="{{ route('invoices.index') }}"><i class="bi bi-file-earmark-text"></i> Invoices</a>
    <a href="{{ route('invoices.recurring') }}"><i class="bi bi-arrow-repeat"></i> Recurring Invoices</a>
    <a href="{{ route('credit-notes.index') }}" class="active"><i class="bi bi-receipt-cutoff"></i> Credit Notes</a>
    <a href="{{ route('reports.index') }}"><i class="bi bi-bar-chart-fill"></i> Reports</a>
</div>

<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
    <div>
        <h1 class="page-title mb-0"><i class="bi bi-receipt-cutoff me-2" style="color:#ff8300;"></i>Credit Notes</h1>
        <p class="page-subtitle mb-0">Issue credit notes for refunds, adjustments, or overpayments</p>
    </div>
    <button class="btn btn-sm" style="background:#ff8300;color:#fff;border-radius:9px;font-weight:700;" data-bs-toggle="modal" data-bs-target="#newCreditNoteModal"><i class="bi bi-plus-lg me-1"></i>Issue Credit Note</button>
</div>

<div class="card mb-3" style="border-radius:14px;padding:16px;">
    <div style="font-size:.72rem;color:#94a3b8;font-weight:700;">Total Credited</div>
    <div style="font-size:1.3rem;font-weight:800;color:#0f172a;">PKR {{ number_format($totalCredited) }}</div>
</div>

<div class="card" style="border-radius:14px;overflow:hidden;">
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead><tr style="font-size:.62rem;color:#94a3b8;text-transform:uppercase;background:#f8fafc;"><th class="px-3 py-2">Credit Note #</th><th>Invoice</th><th>Customer</th><th>Amount</th><th>Reason</th><th>Issued By</th><th class="px-3">Date</th></tr></thead>
            <tbody>
                @forelse($notes as $n)
                <tr style="font-size:.8rem;">
                    <td class="px-3 py-2 fw-700">{{ $n->credit_note_number }}</td>
                    <td>{{ $n->invoice?->invoice_number ?? '—' }}</td>
                    <td>{{ $n->customer?->name ?? '—' }}</td>
                    <td class="fw-700" style="color:#ef4444;">PKR {{ number_format($n->amount) }}</td>
                    <td style="color:#64748b;">{{ \Illuminate\Support\Str::limit($n->reason, 40) ?: '—' }}</td>
                    <td>{{ $n->createdBy?->name ?? '—' }}</td>
                    <td class="px-3" style="color:#94a3b8;">{{ $n->created_at->format('d M Y') }}</td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center py-5" style="color:#94a3b8;">No credit notes issued yet</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-2" style="font-size:.72rem;">{{ $notes->links() }}</div>
</div>

<div class="modal fade" id="newCreditNoteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content" style="border-radius:14px;">
            <form method="POST" action="{{ route('credit-notes.store') }}">
                @csrf
                <div class="modal-header"><h6 class="modal-title">Issue Credit Note</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-600">Invoice (optional)</label>
                        <select name="invoice_id" class="form-select">
                            <option value="">— None —</option>
                            @foreach($invoices as $inv)<option value="{{ $inv->id }}">{{ $inv->invoice_number }} — {{ $inv->customer?->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-600">Customer (optional)</label>
                        <select name="customer_id" class="form-select">
                            <option value="">— None —</option>
                            @foreach($customers as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-600">Amount <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" name="amount" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-600">Reason</label>
                        <textarea name="reason" class="form-control" rows="2" placeholder="e.g. Overpayment refund, damaged goods adjustment..."></textarea>
                    </div>
                </div>
                <div class="modal-footer"><button class="btn btn-sm" style="background:#ff8300;color:#fff;">Issue Credit Note</button></div>
            </form>
        </div>
    </div>
</div>
@endsection
