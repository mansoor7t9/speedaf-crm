@extends('layouts.app')
@section('title', $invoice->invoice_number)
@section('content')
@if($errors->any())
<div role="alert" class="alert alert-warning">{{ $errors->first() }}</div>
@endif

<div class="page-header">
    <div>
        <div class="d-flex align-items-center gap-3">
            <h1 class="page-title mb-0">{{ $invoice->invoice_number }}</h1>
            <span class="badge bg-{{ $invoice->status_color }} fs-6">{{ $invoice->status_icon }} {{ $invoice->status_label }}</span>
        </div>
        <p class="page-subtitle">{{ $invoice->customer->name }} • {{ $invoice->invoice_date->format('d M Y') }}</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('invoices.pdf', $invoice) }}" class="btn btn-outline-danger btn-sm">
            <i class="bi bi-file-pdf me-1"></i>Download PDF
        </a>
        <a href="{{ route('invoices.edit', $invoice) }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-pencil me-1"></i>Edit
        </a>
        <button class="btn btn-crm btn-sm" onclick="document.getElementById('paymentModal').classList.add('show');"
                data-bs-toggle="modal" data-bs-target="#paymentModal">
            <i class="bi bi-cash me-1"></i>Add Payment
        </button>
    </div>
</div>

<div class="row g-4">

{{-- LEFT --}}
<div class="col-lg-8">

    {{-- Invoice Preview --}}
    <div class="card mb-4" style="border:none;box-shadow:0 4px 24px rgba(0,0,0,.08);">
        <div class="card-body p-0">
            {{-- Header --}}
            <div style="background:linear-gradient(135deg,{{ $settings->primary_color }},{{ $settings->secondary_color }});padding:32px 36px;border-radius:12px 12px 0 0;">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div style="font-size:1.5rem;font-weight:800;color:#fff;">{{ $settings->company_name }}</div>
                        <div style="color:rgba(255,255,255,.8);font-size:.85rem;">{{ $settings->company_tagline }}</div>
                        <div style="color:rgba(255,255,255,.7);font-size:.78rem;margin-top:6px;">
                            {{ $settings->company_address }}<br>
                            {{ $settings->company_phone }} | {{ $settings->company_email }}
                        </div>
                    </div>
                    <div style="text-align:right;">
                        <div style="background:rgba(255,255,255,.15);border-radius:8px;padding:12px 20px;">
                            <div style="font-size:1.3rem;font-weight:800;color:#fff;">INVOICE</div>
                            <div style="color:rgba(255,255,255,.9);font-size:1rem;font-weight:600;">{{ $invoice->invoice_number }}</div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Bill To + Invoice Info --}}
            <div class="d-flex gap-4 px-5 py-4 border-bottom" style="background:#fafafa;">
                <div style="flex:1;">
                    <div style="font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:#94a3b8;margin-bottom:8px;">Bill To</div>
                    <div class="fw-600" style="font-size:.95rem;">{{ $invoice->customer->name }}</div>
                    @if($invoice->customer->company_name)
                    <div style="font-size:.82rem;color:#64748b;">{{ $invoice->customer->company_name }}</div>
                    @endif
                    <div style="font-size:.82rem;color:#64748b;">{{ $invoice->customer->mobile }}</div>
                    @if($invoice->customer->city)
                    <div style="font-size:.82rem;color:#64748b;">{{ $invoice->customer->city }}, Pakistan</div>
                    @endif
                </div>
                <div style="flex:1;">
                    <div style="font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:#94a3b8;margin-bottom:8px;">Invoice Details</div>
                    @foreach([
                        ['Invoice No', $invoice->invoice_number],
                        ['Invoice Date', $invoice->invoice_date->format('d M Y')],
                        ['Due Date', $invoice->due_date?->format('d M Y') ?? 'N/A'],
                        ['Currency', $invoice->currency],
                    ] as [$l,$v])
                    <div class="d-flex gap-2" style="font-size:.82rem;margin-bottom:3px;">
                        <span style="color:#94a3b8;min-width:90px;">{{ $l }}:</span>
                        <span class="fw-600">{{ $v }}</span>
                    </div>
                    @endforeach
                </div>
            </div>

            {{-- Items Table --}}
            <div class="px-5 py-4">
                <table class="table mb-0" style="font-size:.85rem;">
                    <thead>
                        <tr style="background:#f1f5f9;">
                            <th class="ps-3 py-2" style="border-radius:8px 0 0 8px;">Description</th>
                            <th class="text-center py-2">Qty</th>
                            <th class="text-center py-2">Unit</th>
                            <th class="text-end py-2">Unit Price</th>
                            <th class="text-end pe-3 py-2" style="border-radius:0 8px 8px 0;">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach($invoice->items as $item)
                    <tr>
                        <td class="ps-3 py-3">{{ $item->description }}</td>
                        <td class="text-center py-3">{{ $item->quantity }}</td>
                        <td class="text-center py-3">{{ $item->unit }}</td>
                        <td class="text-end py-3">{{ $invoice->currency_symbol }} {{ number_format($item->unit_price, 2) }}</td>
                        <td class="text-end pe-3 py-3 fw-600">{{ $invoice->currency_symbol }} {{ number_format($item->total, 2) }}</td>
                    </tr>
                    @endforeach
                    </tbody>
                </table>

                {{-- Totals --}}
                <div class="d-flex justify-content-end mt-3">
                    <div style="min-width:260px;">
                        <div class="d-flex justify-content-between py-2 border-bottom" style="font-size:.85rem;">
                            <span>Subtotal</span>
                            <span class="fw-600">{{ $invoice->currency_symbol }} {{ number_format($invoice->subtotal, 2) }}</span>
                        </div>
                        @if($invoice->discount_amount > 0)
                        <div class="d-flex justify-content-between py-2 border-bottom text-success" style="font-size:.85rem;">
                            <span>Discount</span>
                            <span class="fw-600">- {{ $invoice->currency_symbol }} {{ number_format($invoice->discount_amount, 2) }}</span>
                        </div>
                        @endif
                        @if($invoice->tax_amount > 0)
                        <div class="d-flex justify-content-between py-2 border-bottom" style="font-size:.85rem;">
                            <span>Tax</span>
                            <span class="fw-600">{{ $invoice->currency_symbol }} {{ number_format($invoice->tax_amount, 2) }}</span>
                        </div>
                        @endif
                        <div class="d-flex justify-content-between py-3" style="font-size:1.1rem;">
                            <span class="fw-700">Total</span>
                            <span class="fw-700" style="color:var(--crm-primary);">{{ $invoice->currency_symbol }} {{ number_format($invoice->total_amount, 2) }}</span>
                        </div>
                        @if($invoice->paid_amount > 0)
                        <div class="d-flex justify-content-between py-2 border-top text-success" style="font-size:.85rem;">
                            <span>Paid</span>
                            <span class="fw-600">{{ $invoice->currency_symbol }} {{ number_format($invoice->paid_amount, 2) }}</span>
                        </div>
                        <div class="d-flex justify-content-between py-2" style="font-size:1rem;color:{{ $invoice->balance_due > 0 ? '#ef4444' : '#10b981' }}">
                            <span class="fw-700">Balance Due</span>
                            <span class="fw-700">{{ $invoice->currency_symbol }} {{ number_format($invoice->balance_due, 2) }}</span>
                        </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Notes & Terms --}}
            @if($invoice->notes || $invoice->terms)
            <div class="d-flex gap-4 px-5 pb-4 pt-2">
                @if($invoice->notes)
                <div style="flex:1;">
                    <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:#94a3b8;margin-bottom:6px;">Notes</div>
                    <div style="font-size:.82rem;color:#475569;">{{ $invoice->notes }}</div>
                </div>
                @endif
                @if($invoice->terms)
                <div style="flex:1;">
                    <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:#94a3b8;margin-bottom:6px;">Terms & Conditions</div>
                    <div style="font-size:.78rem;color:#64748b;white-space:pre-line;">{{ $invoice->terms }}</div>
                </div>
                @endif
            </div>
            @endif

            {{-- Footer --}}
            @if($settings->bank_name)
            <div style="background:#f8fafc;padding:16px 36px;border-radius:0 0 12px 12px;border-top:1px solid #e2e8f0;">
                <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:#94a3b8;margin-bottom:8px;">Payment Details</div>
                <div class="d-flex gap-4" style="font-size:.8rem;">
                    @if($settings->bank_name)
                    <div><span style="color:#94a3b8;">Bank: </span><span class="fw-600">{{ $settings->bank_name }}</span></div>
                    @endif
                    @if($settings->account_title)
                    <div><span style="color:#94a3b8;">Account: </span><span class="fw-600">{{ $settings->account_title }}</span></div>
                    @endif
                    @if($settings->account_number)
                    <div><span style="color:#94a3b8;">Number: </span><span class="fw-600">{{ $settings->account_number }}</span></div>
                    @endif
                    @if($settings->jazzcash_number)
                    <div><span style="color:#94a3b8;">JazzCash: </span><span class="fw-600">{{ $settings->jazzcash_number }}</span></div>
                    @endif
                </div>
            </div>
            @endif
        </div>
    </div>

    {{-- Payment History --}}
    @if($invoice->payments->count() > 0)
    <div class="card">
        <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">💳 Payment History</h6></div>
        <div class="card-body p-0">
            @foreach($invoice->payments as $pay)
            <div class="d-flex align-items-center gap-3 px-4 py-3 border-bottom">
                <div style="width:38px;height:38px;border-radius:9px;background:rgba(16,185,129,.1);color:#10b981;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                    <i class="bi bi-cash"></i>
                </div>
                <div class="flex-grow-1">
                    <div class="fw-600" style="font-size:.85rem;">{{ $pay->method_label }}</div>
                    <div style="font-size:.75rem;color:var(--crm-muted);">
                        {{ $pay->payment_date->format('d M Y') }}
                        @if($pay->reference_number) • Ref: {{ $pay->reference_number }} @endif
                        @if($pay->notes) • {{ $pay->notes }} @endif
                    </div>
                </div>
                <div class="fw-600 text-success">+ {{ $invoice->currency_symbol }} {{ number_format($pay->amount) }}</div>
            </div>
            @endforeach
        </div>
    </div>
    @endif

</div>

{{-- RIGHT --}}
<div class="col-lg-4">
    {{-- Summary Card --}}
    <div class="card mb-4">
        <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">Invoice Summary</h6></div>
        <div class="card-body px-4 py-4">
            <div class="text-center mb-4">
                <div style="font-size:.8rem;color:var(--crm-muted);">TOTAL AMOUNT</div>
                <div style="font-size:2.2rem;font-weight:800;color:var(--crm-primary);">
                    {{ $invoice->currency_symbol }} {{ number_format($invoice->total_amount) }}
                </div>
                <span class="badge bg-{{ $invoice->status_color }} mt-1">{{ $invoice->status_icon }} {{ $invoice->status_label }}</span>
            </div>

            @if($invoice->balance_due > 0)
            <div class="p-3 rounded-3 mb-3 text-center" style="background:rgba(239,68,68,.08);border:1px solid rgba(239,68,68,.2);">
                <div style="font-size:.78rem;color:#ef4444;">BALANCE DUE</div>
                <div style="font-size:1.4rem;font-weight:700;color:#ef4444;">{{ $invoice->currency_symbol }} {{ number_format($invoice->balance_due) }}</div>
            </div>
            @else
            <div class="p-3 rounded-3 mb-3 text-center" style="background:rgba(16,185,129,.08);border:1px solid rgba(16,185,129,.2);">
                <div style="font-size:.85rem;color:#10b981;font-weight:600;">✅ FULLY PAID</div>
            </div>
            @endif

            {{-- Quick Status Update --}}
            <div class="mb-3">
                <label class="form-label fw-600" style="font-size:.8rem;">Update Status</label>
                <select class="form-select form-select-sm" id="invStatus">
                    @foreach(['draft'=>'Draft','sent'=>'Sent','paid'=>'Paid','partial'=>'Partial','overdue'=>'Overdue','cancelled'=>'Cancelled'] as $v=>$l)
                    <option value="{{ $v }}" {{ $invoice->status===$v?'selected':'' }}>{{ $l }}</option>
                    @endforeach
                </select>
                <button class="btn btn-crm btn-sm w-100 mt-2" onclick="updateStatus()">Update Status</button>
            </div>

            <button class="btn btn-success w-100 mb-2" data-bs-toggle="modal" data-bs-target="#paymentModal">
                <i class="bi bi-cash me-1"></i>Record Payment
            </button>
            <a href="{{ route('invoices.pdf', $invoice) }}" class="btn btn-outline-danger w-100">
                <i class="bi bi-file-pdf me-1"></i>Download PDF
            </a>
        </div>
    </div>

    {{-- Linked Records --}}
    @if($invoice->shipment)
    <div class="card">
        <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">Linked Shipment</h6></div>
        <div class="card-body px-4 py-3">
            <a href="{{ route('shipments.show', $invoice->shipment) }}" class="text-decoration-none">
                <div class="fw-600" style="font-size:.85rem;">{{ $invoice->shipment->tracking_number }}</div>
                <div style="font-size:.75rem;color:var(--crm-muted);">{{ $invoice->shipment->origin_city }} → {{ $invoice->shipment->destination_city }}</div>
                <span class="badge bg-{{ $invoice->shipment->status_color }} mt-1">{{ $invoice->shipment->status_label }}</span>
            </a>
        </div>
    </div>
    @endif
</div>
</div>

{{-- Payment Modal --}}
<div class="modal fade" id="paymentModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:420px;">
        <div class="modal-content" style="border-radius:16px;border:none;box-shadow:0 20px 60px rgba(0,0,0,.15);">
            <div class="modal-header border-0 px-4 pt-4 pb-0">
                <h6 class="modal-title fw-600">💳 Record Payment</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('invoices.payment', $invoice) }}" method="POST">
            @csrf
            <input type="hidden" name="payment_token" value="{{ \Illuminate\Support\Str::uuid() }}">
            <div class="modal-body px-4 py-3">
                <div class="mb-3">
                    <label class="form-label fw-600">Amount ({{ $invoice->currency }})</label>
                    <input type="number" name="amount" class="form-control" value="{{ $invoice->balance_due }}"
                           min="0.01" step="0.01" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-600">Payment Method</label>
                    <select name="payment_method" class="form-select" required>
                        <option value="cash">💵 Cash</option>
                        <option value="bank_transfer">🏦 Bank Transfer</option>
                        <option value="jazzcash">📱 JazzCash</option>
                        <option value="easypaisa">📱 EasyPaisa</option>
                        <option value="cheque">📝 Cheque</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-600">Payment Date</label>
                    <input type="date" name="payment_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-600">Reference / Transaction ID</label>
                    <input type="text" name="reference_number" class="form-control" placeholder="Optional">
                </div>
                <div>
                    <label class="form-label fw-600">Notes</label>
                    <textarea name="notes" class="form-control" rows="2" placeholder="Optional"></textarea>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pt-0 pb-4">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success">✅ Record Payment</button>
            </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function updateStatus() {
    $.ajax({
        url: '/invoices/{{ $invoice->id }}/status',
        method: 'PATCH',
        data: { status: document.getElementById('invStatus').value },
        success: () => location.reload(),
        error: () => alert('Failed!')
    });
}
</script>
@endpush
