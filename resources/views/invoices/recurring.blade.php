@extends('layouts.app')
@section('title', 'Recurring Invoices')
@section('content')
<style>
.fin-nav { display:flex;gap:6px;overflow-x:auto;background:#fff;border:1px solid #f1f5f9;border-radius:12px;padding:6px;margin-bottom:16px; }
.fin-nav a { display:flex;align-items:center;gap:6px;padding:8px 14px;border-radius:9px;font-size:.76rem;font-weight:700;color:#64748b;text-decoration:none;white-space:nowrap; }
.fin-nav a.active { background:#ff8300;color:#fff; }
</style>
<div class="fin-nav">
    <a href="{{ route('dashboard') }}"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a>
    <a href="{{ route('invoices.index') }}"><i class="bi bi-file-earmark-text"></i> Invoices</a>
    <a href="{{ route('invoices.recurring') }}" class="active"><i class="bi bi-arrow-repeat"></i> Recurring Invoices</a>
    <a href="{{ route('credit-notes.index') }}"><i class="bi bi-receipt-cutoff"></i> Credit Notes</a>
    <a href="{{ route('reports.index') }}"><i class="bi bi-bar-chart-fill"></i> Reports</a>
</div>

<div class="mb-3">
    <h1 class="page-title mb-0"><i class="bi bi-arrow-repeat me-2" style="color:#ff8300;"></i>Recurring Invoices</h1>
    <p class="page-subtitle mb-0">Invoices marked to repeat — mark any invoice as recurring from its actions menu</p>
</div>

<div class="card" style="border-radius:14px;overflow:hidden;">
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead><tr style="font-size:.62rem;color:#94a3b8;text-transform:uppercase;background:#f8fafc;"><th class="px-3 py-2">Invoice #</th><th>Customer</th><th>Date</th><th>Total</th><th>Status</th><th class="text-end px-3">Actions</th></tr></thead>
            <tbody>
                @forelse($invoices as $inv)
                <tr style="font-size:.8rem;">
                    <td class="px-3 py-2 fw-700">{{ $inv->invoice_number }}</td>
                    <td>{{ $inv->customer?->name ?? '—' }}</td>
                    <td style="color:#64748b;">{{ $inv->invoice_date?->format('d M Y') }}</td>
                    <td class="fw-700">PKR {{ number_format($inv->total_amount) }}</td>
                    <td>{{ $inv->status_label }}</td>
                    <td class="text-end px-3">
                        <a href="{{ route('invoices.show',$inv) }}" class="btn btn-sm" style="background:#e0f2fe;color:#075985;border-radius:6px;">View</a>
                        <form method="POST" action="{{ route('invoices.toggle-recurring',$inv) }}" style="display:inline;">@csrf<button class="btn btn-sm" style="background:#fee2e2;color:#991b1b;border-radius:6px;">Remove</button></form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center py-5" style="color:#94a3b8;">No recurring invoices yet. Mark one from the Invoices list.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-2" style="font-size:.72rem;">{{ $invoices->links() }}</div>
</div>
@endsection
