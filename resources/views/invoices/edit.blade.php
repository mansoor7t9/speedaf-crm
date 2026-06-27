@extends('layouts.app')
@section('title','Edit Invoice — '.$invoice->invoice_number)
@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Edit Invoice</h1>
        <p class="page-subtitle">{{ $invoice->invoice_number }}</p>
    </div>
    <a href="{{ route('invoices.show', $invoice) }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Back
    </a>
</div>

<form action="{{ route('invoices.update', $invoice) }}" method="POST">
@csrf @method('PUT')
<div class="row g-4">
<div class="col-lg-8">

    <div class="card mb-4">
        <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">Invoice Details</h6></div>
        <div class="card-body px-4 py-4">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-600">Customer</label>
                    <select name="customer_id" class="form-select" required>
                        @foreach($customers as $c)
                        <option value="{{ $c->id }}" {{ $invoice->customer_id == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-600">Invoice Date</label>
                    <input type="date" name="invoice_date" class="form-control" value="{{ $invoice->invoice_date?->format('Y-m-d') }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-600">Due Date</label>
                    <input type="date" name="due_date" class="form-control" value="{{ $invoice->due_date?->format('Y-m-d') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-600">Status</label>
                    <select name="status" class="form-select">
                        <option value="created" {{ $invoice->status === 'created' ? 'selected' : '' }}>Created</option>
                        <option value="paid"    {{ $invoice->status === 'paid'    ? 'selected' : '' }}>Paid</option>
                        <option value="unpaid"  {{ $invoice->status === 'unpaid'  ? 'selected' : '' }}>Unpaid</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label fw-600">Notes</label>
                    <textarea name="notes" class="form-control" rows="3">{{ $invoice->notes }}</textarea>
                </div>
            </div>
        </div>
    </div>

</div>
<div class="col-lg-4">
    <div class="card mb-4">
        <div class="card-body px-4 py-4">
            <div class="d-flex justify-content-between py-2 border-bottom">
                <span style="color:#64748b;font-size:.83rem;">Total Amount</span>
                <span class="fw-700" style="color:#2563eb;">PKR {{ number_format($invoice->total_amount) }}</span>
            </div>
            <div class="d-flex justify-content-between py-2">
                <span style="color:#64748b;font-size:.83rem;">Paid Amount</span>
                <span class="fw-700" style="color:#10b981;">PKR {{ number_format($invoice->paid_amount) }}</span>
            </div>
        </div>
    </div>
    <div class="d-grid gap-2">
        <button type="submit" class="btn btn-crm">
            <i class="bi bi-check-circle-fill me-2"></i>Update Invoice
        </button>
        <a href="{{ route('invoices.show', $invoice) }}" class="btn btn-outline-secondary">Cancel</a>
    </div>
</div>
</div>
</form>

@endsection
