<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Invoice {{ $invoice->invoice_number }}</title>
<style>
* { margin:0; padding:0; box-sizing:border-box; }
body { font-family: DejaVu Sans, sans-serif; font-size:10px; color:#1e293b; }
.header { background:#2563eb; padding:24px 36px; color:#fff; display:table; width:100%; }
.header-left { display:table-cell; vertical-align:middle; width:60%; }
.header-right { display:table-cell; vertical-align:middle; text-align:right; }
.co-name { font-size:18px; font-weight:bold; margin-bottom:4px; }
.co-info { font-size:8px; color:rgba(255,255,255,.8); line-height:1.6; }
.inv-badge { background:rgba(255,255,255,.15); border-radius:6px; padding:8px 16px; display:inline-block; }
.inv-title { font-size:14px; font-weight:bold; }
.inv-num { font-size:11px; color:rgba(255,255,255,.9); }
.bill { display:table; width:100%; padding:18px 36px; background:#f8fafc; border-bottom:1px solid #e2e8f0; }
.bill-left { display:table-cell; width:55%; vertical-align:top; }
.bill-right { display:table-cell; width:45%; vertical-align:top; text-align:right; }
.label { font-size:7px; font-weight:bold; text-transform:uppercase; letter-spacing:1px; color:#94a3b8; margin-bottom:4px; }
.cust-name { font-size:12px; font-weight:bold; margin-bottom:2px; }
.cust-info { font-size:8px; color:#64748b; line-height:1.6; }
.drow { display:table; width:100%; margin-bottom:3px; }
.dl { display:table-cell; color:#94a3b8; font-size:8px; width:80px; }
.dv { display:table-cell; font-weight:bold; font-size:8px; }
.items { padding:18px 36px; }
table { width:100%; border-collapse:collapse; }
th { padding:8px 10px; font-size:8px; text-transform:uppercase; color:#64748b; font-weight:bold; background:#f1f5f9; }
td { padding:8px 10px; border-bottom:1px solid #f1f5f9; font-size:9px; }
.tr { text-align:right; }
.tc { text-align:center; }
.totals { display:table; width:100%; padding:0 36px 16px; }
.totals-space { display:table-cell; width:55%; }
.totals-box { display:table-cell; width:45%; }
.trow { display:table; width:100%; margin-bottom:4px; }
.tlabel { display:table-cell; font-size:9px; color:#64748b; }
.tvalue { display:table-cell; font-size:9px; font-weight:bold; text-align:right; }
.grand { display:table; width:100%; border-top:2px solid #2563eb; padding-top:6px; margin-top:4px; }
.glabel { display:table-cell; font-size:13px; font-weight:bold; color:#2563eb; }
.gvalue { display:table-cell; font-size:13px; font-weight:bold; color:#2563eb; text-align:right; }
.balance-box { background:#fee2e2; border:1px solid #fca5a5; border-radius:6px; padding:8px 12px; margin-top:8px; }
.balance-label { font-size:9px; color:#991b1b; }
.balance-value { font-size:14px; font-weight:bold; color:#dc2626; }
.paid-box { background:#d1fae5; border:1px solid #6ee7b7; border-radius:6px; padding:8px 12px; margin-top:8px; text-align:center; }
.paid-text { font-size:12px; font-weight:bold; color:#065f46; }
.payment { background:#f8fafc; border-top:1px solid #e2e8f0; padding:14px 36px; }
.pay-title { font-size:7px; font-weight:bold; text-transform:uppercase; color:#94a3b8; margin-bottom:6px; }
.pay-item { font-size:9px; color:#475569; margin-bottom:3px; }
.footer { text-align:center; font-size:8px; color:#94a3b8; padding:10px 36px; border-top:1px solid #e2e8f0; }
</style>
</head>
<body>

<div class="header">
    <div class="header-left">
        <div class="co-name">{{ $settings->company_name }}</div>
        <div class="co-info">
            {{ $settings->company_address }}, {{ $settings->company_city }}<br>
            {{ $settings->company_phone }} | {{ $settings->company_email }}
        </div>
    </div>
    <div class="header-right">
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

<div class="bill">
    <div class="bill-left">
        <div class="label">Bill To</div>
        <div class="cust-name">{{ $invoice->customer?->name ?? 'N/A' }}</div>
        <div class="cust-info">
            {{ $invoice->customer?->mobile }}<br>
            {{ $invoice->customer?->city }}
        </div>
    </div>
    <div class="bill-right">
        <div class="label">Invoice Details</div>
        <div class="drow"><div class="dl">Invoice:</div><div class="dv">{{ $invoice->invoice_number }}</div></div>
        <div class="drow"><div class="dl">Date:</div><div class="dv">{{ $invoice->invoice_date->format('d M Y') }}</div></div>
        <div class="drow"><div class="dl">Due:</div><div class="dv">{{ $invoice->due_date?->format('d M Y') ?? 'N/A' }}</div></div>
        <div class="drow"><div class="dl">Currency:</div><div class="dv">{{ $invoice->currency }}</div></div>
    </div>
</div>

<div class="items">
    <table>
        <thead>
            <tr>
                <th style="width:5%;">#</th>
                <th style="width:50%;">Description</th>
                <th class="tc" style="width:10%;">Qty</th>
                <th class="tc" style="width:10%;">Unit</th>
                <th class="tr" style="width:12%;">Price</th>
                <th class="tr" style="width:13%;">Total</th>
            </tr>
        </thead>
        <tbody>
        @foreach($invoice->items as $i => $item)
        <tr>
            <td>{{ $i + 1 }}</td>
            <td>{{ $item->description }}</td>
            <td class="tc">{{ $item->quantity }}</td>
            <td class="tc">{{ $item->unit }}</td>
            <td class="tr">{{ $invoice->currency_symbol }} {{ number_format($item->unit_price, 2) }}</td>
            <td class="tr" style="font-weight:bold;">{{ $invoice->currency_symbol }} {{ number_format($item->total, 2) }}</td>
        </tr>
        @endforeach
        </tbody>
    </table>
</div>

<div class="totals">
    <div class="totals-space">
        @if($invoice->notes)
        <div class="label" style="margin-bottom:4px;">Notes</div>
        <div style="font-size:8px;color:#475569;">{{ $invoice->notes }}</div>
        @endif
    </div>
    <div class="totals-box">
        <div class="trow"><div class="tlabel">Subtotal:</div><div class="tvalue">{{ $invoice->currency_symbol }} {{ number_format($invoice->subtotal ?? $invoice->total_amount, 2) }}</div></div>
        @if(($invoice->discount_amount ?? 0) > 0)
        <div class="trow"><div class="tlabel">Discount:</div><div class="tvalue" style="color:#10b981;">- {{ $invoice->currency_symbol }} {{ number_format($invoice->discount_amount, 2) }}</div></div>
        @endif
        <div class="grand">
            <div class="glabel">TOTAL:</div>
            <div class="gvalue">{{ $invoice->currency_symbol }} {{ number_format($invoice->total_amount, 2) }}</div>
        </div>
        @if(($invoice->paid_amount ?? 0) > 0)
        <div class="trow" style="margin-top:6px;"><div class="tlabel" style="color:#10b981;">Paid:</div><div class="tvalue" style="color:#10b981;">{{ $invoice->currency_symbol }} {{ number_format($invoice->paid_amount, 2) }}</div></div>
        @endif
        @if(($invoice->balance_due ?? 0) > 0)
        <div class="balance-box">
            <div class="balance-label">BALANCE DUE</div>
            <div class="balance-value">{{ $invoice->currency_symbol }} {{ number_format($invoice->balance_due, 2) }}</div>
        </div>
        @else
        <div class="paid-box">
            <div class="paid-text">FULLY PAID</div>
        </div>
        @endif
    </div>
</div>

@if($settings->bank_name || $settings->jazzcash_number)
<div class="payment">
    <div class="pay-title">Payment Details</div>
    @if($settings->bank_name)<div class="pay-item">Bank: {{ $settings->bank_name }}</div>@endif
    @if($settings->account_title)<div class="pay-item">Account: {{ $settings->account_title }}</div>@endif
    @if($settings->account_number)<div class="pay-item">Account No: {{ $settings->account_number }}</div>@endif
    @if($settings->jazzcash_number)<div class="pay-item">JazzCash: {{ $settings->jazzcash_number }}</div>@endif
    @if($settings->easypaisa_number)<div class="pay-item">EasyPaisa: {{ $settings->easypaisa_number }}</div>@endif
</div>
@endif

<div class="footer">
    {{ $settings->company_name }} | {{ $settings->company_email }} | Generated: {{ now()->format('d M Y H:i') }} | {{ $invoice->invoice_number }}
</div>

</body>
</html>
