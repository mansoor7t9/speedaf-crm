<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Invoice {{ $invoice->invoice_number }}</title>
<style>
* { margin:0; padding:0; box-sizing:border-box; }
body { font-family: DejaVu Sans, sans-serif; font-size:10px; color:#1e293b; }
.page { padding:0; }

/* Header */
.inv-header {
    background: {{ $settings->primary_color }};
    padding: 28px 36px;
    color: #fff;
    display: table;
    width: 100%;
}
.inv-header-left { display:table-cell; vertical-align:middle; width:60%; }
.inv-header-right { display:table-cell; vertical-align:middle; text-align:right; }
.company-name { font-size:20px; font-weight:bold; color:#fff; margin-bottom:2px; }
.company-sub  { font-size:9px; color:rgba(255,255,255,.8); margin-bottom:6px; }
.company-info { font-size:8px; color:rgba(255,255,255,.7); line-height:1.6; }
.inv-badge { background:rgba(255,255,255,.15); border-radius:6px; padding:8px 16px; display:inline-block; }
.inv-title  { font-size:16px; font-weight:bold; }
.inv-num    { font-size:12px; font-weight:600; color:rgba(255,255,255,.9); }

/* Bill To */
.bill-section { display:table; width:100%; padding:20px 36px; border-bottom:1px solid #e2e8f0; background:#fafafa; }
.bill-left  { display:table-cell; width:50%; vertical-align:top; }
.bill-right { display:table-cell; width:50%; vertical-align:top; text-align:right; }
.section-label { font-size:7px; font-weight:bold; text-transform:uppercase; letter-spacing:1px; color:#94a3b8; margin-bottom:5px; }
.bill-name { font-size:12px; font-weight:bold; margin-bottom:2px; }
.bill-info { font-size:9px; color:#64748b; line-height:1.6; }
.detail-row { display:table; width:100%; margin-bottom:3px; }
.detail-label { display:table-cell; color:#94a3b8; font-size:9px; width:80px; }
.detail-value { display:table-cell; font-weight:bold; font-size:9px; }

/* Items Table */
.items-section { padding:20px 36px; }
table.items { width:100%; border-collapse:collapse; }
table.items thead tr { background:#f1f5f9; }
table.items th { padding:8px 10px; font-size:8px; text-transform:uppercase; letter-spacing:.5px; color:#64748b; font-weight:bold; }
table.items td { padding:9px 10px; border-bottom:1px solid #f1f5f9; font-size:9px; }
table.items tbody tr:nth-child(even) { background:#fafafa; }
.text-right { text-align:right; }
.text-center { text-align:center; }

/* Totals */
.totals-section { display:table; width:100%; padding:0 36px 20px; }
.totals-spacer { display:table-cell; width:55%; }
.totals-box { display:table-cell; width:45%; }
.total-row { display:table; width:100%; margin-bottom:5px; }
.total-label { display:table-cell; font-size:9px; color:#64748b; }
.total-value { display:table-cell; font-size:9px; font-weight:bold; text-align:right; }
.grand-total-row { display:table; width:100%; border-top:2px solid {{ $settings->primary_color }}; padding-top:8px; margin-top:5px; }
.grand-label { display:table-cell; font-size:13px; font-weight:bold; color:{{ $settings->primary_color }}; }
.grand-value { display:table-cell; font-size:13px; font-weight:bold; color:{{ $settings->primary_color }}; text-align:right; }

/* Payment Info */
.payment-section { background:#f8fafc; border-top:1px solid #e2e8f0; padding:14px 36px; display:table; width:100%; }
.payment-title { font-size:7px; font-weight:bold; text-transform:uppercase; letter-spacing:1px; color:#94a3b8; margin-bottom:6px; }
.payment-item { display:table-cell; padding-right:20px; font-size:9px; color:#475569; }
.payment-label { color:#94a3b8; }

/* Notes */
.notes-section { display:table; width:100%; padding:14px 36px; border-top:1px solid #e2e8f0; }
.notes-left  { display:table-cell; width:50%; vertical-align:top; padding-right:12px; }
.notes-right { display:table-cell; width:50%; vertical-align:top; padding-left:12px; }
.notes-text { font-size:8px; color:#475569; line-height:1.7; }

/* Status Badge */
.status-paid { background:#d1fae5; color:#065f46; padding:3px 10px; border-radius:20px; font-size:8px; font-weight:bold; }
.status-sent { background:#dbeafe; color:#1e40af; padding:3px 10px; border-radius:20px; font-size:8px; font-weight:bold; }
.status-overdue { background:#fee2e2; color:#991b1b; padding:3px 10px; border-radius:20px; font-size:8px; font-weight:bold; }

/* Footer */
.inv-footer { text-align:center; font-size:8px; color:#94a3b8; padding:10px 36px; border-top:1px solid #e2e8f0; }

/* Balance due highlight */
.balance-box { background:#fee2e2; border:1px solid #fca5a5; border-radius:6px; padding:8px 12px; margin-top:8px; }
.balance-label { font-size:9px; color:#991b1b; }
.balance-value { font-size:14px; font-weight:bold; color:#dc2626; }
.paid-box { background:#d1fae5; border:1px solid #6ee7b7; border-radius:6px; padding:8px 12px; margin-top:8px; text-align:center; }
.paid-text { font-size:12px; font-weight:bold; color:#065f46; }
</style>
</head>
<body>
<div class="page">

<!-- HEADER -->
<div class="inv-header">
    <div class="inv-header-left">
        <div class="company-name">{{ $settings->company_name }}</div>
        <div class="company-sub">{{ $settings->company_tagline }}</div>
        <div class="company-info">
            {{ $settings->company_address }}, {{ $settings->company_city }}, {{ $settings->company_country }}<br>
            📞 {{ $settings->company_phone }} | ✉ {{ $settings->company_email }}
            @if($settings->company_website) | 🌐 {{ $settings->company_website }} @endif
            @if($settings->company_ntn) | NTN: {{ $settings->company_ntn }} @endif
        </div>
    </div>
    <div class="inv-header-right">
        <div class="inv-badge">
            <div class="inv-title">INVOICE</div>
            <div class="inv-num">{{ $invoice->invoice_number }}</div>
        </div>
        <div style="margin-top:8px;font-size:8px;color:rgba(255,255,255,.8);">
            Date: {{ $invoice->invoice_date->format('d M Y') }}<br>
            Due: {{ $invoice->due_date?->format('d M Y') ?? 'N/A' }}<br>
            Status: <strong>{{ strtoupper($invoice->status) }}</strong>
        </div>
    </div>
</div>

<!-- BILL TO -->
<div class="bill-section">
    <div class="bill-left">
        <div class="section-label">Bill To</div>
        <div class="bill-name">{{ $invoice->customer->name }}</div>
        <div class="bill-info">
            @if($invoice->customer->company_name){{ $invoice->customer->company_name }}<br>@endif
            {{ $invoice->customer->mobile }}
            @if($invoice->customer->email)<br>{{ $invoice->customer->email }}@endif
            @if($invoice->customer->city)<br>{{ $invoice->customer->city }}, Pakistan@endif
        </div>
    </div>
    <div class="bill-right">
        <div class="section-label">Invoice Details</div>
        <div class="detail-row"><div class="detail-label">Invoice #:</div><div class="detail-value">{{ $invoice->invoice_number }}</div></div>
        <div class="detail-row"><div class="detail-label">Date:</div><div class="detail-value">{{ $invoice->invoice_date->format('d M Y') }}</div></div>
        <div class="detail-row"><div class="detail-label">Due Date:</div><div class="detail-value">{{ $invoice->due_date?->format('d M Y') ?? 'N/A' }}</div></div>
        <div class="detail-row"><div class="detail-label">Currency:</div><div class="detail-value">{{ $invoice->currency }}</div></div>
        @if($invoice->shipment)
        <div class="detail-row"><div class="detail-label">Tracking:</div><div class="detail-value">{{ $invoice->shipment->tracking_number }}</div></div>
        @endif
    </div>
</div>

<!-- ITEMS TABLE -->
<div class="items-section">
    <table class="items">
        <thead>
            <tr>
                <th style="width:5%;">#</th>
                <th style="width:45%;">Description</th>
                <th class="text-center" style="width:10%;">Qty</th>
                <th class="text-center" style="width:10%;">Unit</th>
                <th class="text-right" style="width:15%;">Unit Price</th>
                <th class="text-right" style="width:15%;">Total</th>
            </tr>
        </thead>
        <tbody>
        @foreach($invoice->items as $i => $item)
        <tr>
            <td>{{ $i + 1 }}</td>
            <td>{{ $item->description }}</td>
            <td class="text-center">{{ $item->quantity }}</td>
            <td class="text-center">{{ $item->unit }}</td>
            <td class="text-right">{{ $invoice->currency_symbol }} {{ number_format($item->unit_price, 2) }}</td>
            <td class="text-right" style="font-weight:bold;">{{ $invoice->currency_symbol }} {{ number_format($item->total, 2) }}</td>
        </tr>
        @endforeach
        </tbody>
    </table>
</div>

<!-- TOTALS -->
<div class="totals-section">
    <div class="totals-spacer">
        @if($invoice->notes)
        <div class="section-label" style="margin-bottom:4px;">Notes</div>
        <div class="notes-text">{{ $invoice->notes }}</div>
        @endif
    </div>
    <div class="totals-box">
        <div class="total-row">
            <div class="total-label">Subtotal:</div>
            <div class="total-value">{{ $invoice->currency_symbol }} {{ number_format($invoice->subtotal, 2) }}</div>
        </div>
        @if($invoice->discount_amount > 0)
        <div class="total-row">
            <div class="total-label">Discount:</div>
            <div class="total-value" style="color:#10b981;">- {{ $invoice->currency_symbol }} {{ number_format($invoice->discount_amount, 2) }}</div>
        </div>
        @endif
        @if($invoice->tax_amount > 0)
        <div class="total-row">
            <div class="total-label">Tax:</div>
            <div class="total-value">{{ $invoice->currency_symbol }} {{ number_format($invoice->tax_amount, 2) }}</div>
        </div>
        @endif
        <div class="grand-total-row">
            <div class="grand-label">TOTAL:</div>
            <div class="grand-value">{{ $invoice->currency_symbol }} {{ number_format($invoice->total_amount, 2) }}</div>
        </div>
        @if($invoice->paid_amount > 0)
        <div class="total-row" style="margin-top:5px;">
            <div class="total-label" style="color:#10b981;">Paid:</div>
            <div class="total-value" style="color:#10b981;">{{ $invoice->currency_symbol }} {{ number_format($invoice->paid_amount, 2) }}</div>
        </div>
        @endif
        @if($invoice->balance_due > 0)
        <div class="balance-box">
            <div class="balance-label">BALANCE DUE</div>
            <div class="balance-value">{{ $invoice->currency_symbol }} {{ number_format($invoice->balance_due, 2) }}</div>
        </div>
        @else
        <div class="paid-box"><div class="paid-text">✅ FULLY PAID</div></div>
        @endif
    </div>
</div>

<!-- PAYMENT INFO -->
@if($settings->bank_name || $settings->jazzcash_number)
<div class="payment-section">
    <div class="payment-title">Payment Details</div>
    <div>
        @if($settings->bank_name)<div class="payment-item"><span class="payment-label">Bank: </span>{{ $settings->bank_name }}</div>@endif
        @if($settings->account_title)<div class="payment-item"><span class="payment-label">Account Title: </span>{{ $settings->account_title }}</div>@endif
        @if($settings->account_number)<div class="payment-item"><span class="payment-label">Account #: </span>{{ $settings->account_number }}</div>@endif
        @if($settings->iban)<div class="payment-item"><span class="payment-label">IBAN: </span>{{ $settings->iban }}</div>@endif
        @if($settings->jazzcash_number)<div class="payment-item"><span class="payment-label">JazzCash: </span>{{ $settings->jazzcash_number }}</div>@endif
        @if($settings->easypaisa_number)<div class="payment-item"><span class="payment-label">EasyPaisa: </span>{{ $settings->easypaisa_number }}</div>@endif
    </div>
</div>
@endif

<!-- TERMS -->
@if($invoice->terms)
<div style="padding:12px 36px;border-top:1px solid #e2e8f0;">
    <div class="section-label" style="margin-bottom:4px;">Terms & Conditions</div>
    <div class="notes-text" style="white-space:pre-line;">{{ $invoice->terms }}</div>
</div>
@endif

<!-- SIGNATURE -->
<div style="display:table;width:100%;padding:16px 36px;border-top:1px solid #e2e8f0;">
    <div style="display:table-cell;width:50%;"></div>
    <div style="display:table-cell;width:50%;text-align:right;">
        <div style="margin-bottom:30px;font-size:9px;color:#64748b;">For & on behalf of<br><strong>{{ $settings->company_name }}</strong></div>
        <div style="border-top:1px solid #cbd5e1;padding-top:4px;font-size:8px;color:#94a3b8;width:160px;margin-left:auto;">Authorized Signature</div>
    </div>
</div>

<!-- FOOTER -->
<div class="inv-footer">
    {{ $settings->invoice_footer ?? $settings->company_name . ' | ' . $settings->company_email }} •
    Generated on {{ now()->format('d M Y, H:i') }} • Invoice {{ $invoice->invoice_number }}
</div>

</div>
</body>
</html>
