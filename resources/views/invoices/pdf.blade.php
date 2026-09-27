<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Invoice {{ $invoice->invoice_number }}</title>
@php
    // Letterhead (letter pad) mode — the DB-stored base64 copy (letterhead_data) is the
    // reliable source: storage/app/public on this host is not a persistent volume, so a disk
    // file can vanish on the next deploy/restart. Only ever use the user's OWN uploaded
    // letterhead here — never a generic bundled fallback image, since showing the wrong
    // letterhead is worse than showing none.
    $lh = false; $lhData = null;
    $mTop = 45; $mBottom = 25; $mX = 12;
    if ($settings->letterhead_enabled ?? false) {
        if (!empty($settings->letterhead_data)) {
            $lh = true;
            $lhMime = $settings->letterhead_data_mime ?: 'image/png';
            $lhData = 'data:' . $lhMime . ';base64,' . $settings->letterhead_data;
        } elseif (!empty($settings->letterhead_path)) {
            $try = storage_path('app/public/' . $settings->letterhead_path);
            if (file_exists($try)) {
                $lh = true;
                $lhExt = strtolower(pathinfo($try, PATHINFO_EXTENSION));
                $lhMime = in_array($lhExt, ['jpg','jpeg']) ? 'image/jpeg' : 'image/png';
                $lhData = 'data:' . $lhMime . ';base64,' . base64_encode(file_get_contents($try));
            }
        }
        if ($lh) {
            $mTop    = (int)($settings->letterhead_margin_top ?? 45);
            $mBottom = (int)($settings->letterhead_margin_bottom ?? 25);
            $mX      = (int)($settings->letterhead_margin_x ?? 12);
        }
    }
    $primary   = $settings->primary_color ?: '#FF6A00';
    $secondary = $settings->secondary_color ?: '#0F172A';
    $fs        = (int) ($settings->font_size ?: 14);
    $baseSize  = round($fs * 0.62, 1); // convert screen px feel to pt-ish for pdf body text

    // Logo — DB-stored base64 copy first (see letterhead comment above), disk path as fallback.
    $logoData = null;
    if (!empty($settings->logo_data)) {
        $logoMime = $settings->logo_data_mime ?: 'image/png';
        $logoData = 'data:' . $logoMime . ';base64,' . $settings->logo_data;
    } elseif (!empty($settings->logo_path)) {
        $logoFile = storage_path('app/public/' . $settings->logo_path);
        if (file_exists($logoFile)) {
            $logoExt = strtolower(pathinfo($logoFile, PATHINFO_EXTENSION));
            $logoMime = in_array($logoExt, ['jpg','jpeg']) ? 'image/jpeg' : 'image/png';
            $logoData = 'data:' . $logoMime . ';base64,' . base64_encode(file_get_contents($logoFile));
        }
    }
@endphp
<style>
@page { size: A4 portrait; margin: {{ $lh ? "{$mTop}mm {$mX}mm {$mBottom}mm {$mX}mm" : '14mm 14mm 14mm 14mm' }}; }
* { margin:0; padding:0; box-sizing:border-box; }
body { font-family: DejaVu Sans, sans-serif; font-size:{{ $baseSize }}px; color:#1e293b; position:relative; }

@if($lh)
.letterhead-bg { position: fixed; top: -{{ $mTop }}mm; left: -{{ $mX }}mm; width: 210mm; height: 297mm; z-index: -2; }
@else
.watermark { position: fixed; top: 38%; left: 8%; width: 84%; text-align: center; font-size: 60px; font-weight: bold; color: rgba(0,0,0,0.04); transform: rotate(-30deg); z-index: 0; letter-spacing: 4px; }
@endif

.content { position:relative; z-index:1; }

.top { display:table; width:100%; margin-bottom:14px; }
.top-left { display:table-cell; vertical-align:top; width:55%; }
.top-right { display:table-cell; vertical-align:top; width:45%; text-align:right; }
.co-logo { max-height:32px; margin-bottom:3px; }
.co-name { font-size:15px; font-weight:bold; color:{{ $primary }}; }
.co-tagline { font-size:8px; color:#64748b; margin-top:2px; }
.inv-title { font-size:17px; font-weight:bold; color:{{ $secondary }}; letter-spacing:1.5px; }
.inv-meta-row { font-size:8.2px; color:#64748b; margin-top:3px; }
.inv-meta-row b { color:#1e293b; }

.info-row { display:table; width:100%; margin-bottom:12px; }
.info-left { display:table-cell; width:55%; vertical-align:top; padding-right:10px; }
.info-right { display:table-cell; width:45%; vertical-align:top; }
.co-addr { font-size:8px; color:#64748b; line-height:1.65; }
.co-addr b { color:#0f172a; font-size:9.5px; display:block; margin-bottom:3px; }

.bill-box { border-left:3px solid {{ $primary }}; background:#f8fafc; padding:8px 12px; border-radius:0 6px 6px 0; }
.bill-label { font-size:6.8px; font-weight:bold; text-transform:uppercase; letter-spacing:1px; color:#94a3b8; margin-bottom:3px; }
.bill-name { font-size:10.5px; font-weight:bold; color:#0f172a; margin-bottom:2px; }
.bill-info { font-size:8px; color:#64748b; line-height:1.6; }

table.items { width:100%; border-collapse:collapse; margin-bottom:10px; }
table.items th { background:{{ $primary }}; color:#fff; padding:6px 8px; font-size:7.5px; text-transform:uppercase; font-weight:bold; letter-spacing:.3px; text-align:left; }
table.items td { padding:6px 8px; border-bottom:1px solid #f1f5f9; font-size:8.3px; }
.tr { text-align:right; } .tc { text-align:center; }
.mono { font-family: DejaVu Sans Mono, monospace; font-size:7.5px; }
.track-code { font-family: DejaVu Sans Mono, monospace; font-size:7px; background:#fff7ed; padding:1px 5px; border-radius:3px; border:1px solid #fed7aa; }

.totals { display:table; width:100%; margin-bottom:10px; }
.totals-notes { display:table-cell; width:52%; vertical-align:top; }
.totals-box { display:table-cell; width:48%; vertical-align:top; }
.trow { display:table; width:100%; margin-bottom:3px; }
.tlabel { display:table-cell; font-size:8.5px; color:#64748b; }
.tvalue { display:table-cell; font-size:8.5px; font-weight:bold; text-align:right; }
.grand-box { background:{{ $primary }}1a; border-radius:6px; padding:7px 11px; margin-top:5px; display:table; width:100%; }
.grand-label { display:table-cell; font-size:11px; font-weight:bold; color:{{ $primary }}; }
.grand-value { display:table-cell; font-size:11px; font-weight:bold; color:{{ $primary }}; text-align:right; }
.balance-box { background:#fee2e2; border:1px solid #fca5a5; border-radius:6px; padding:6px 11px; margin-top:6px; }
.balance-label { font-size:7.5px; color:#991b1b; font-weight:bold; }
.balance-value { font-size:11px; font-weight:bold; color:#dc2626; }
.paid-box { background:#d1fae5; border:1px solid #6ee7b7; border-radius:6px; padding:6px 11px; margin-top:6px; text-align:center; }
.paid-text { font-size:10px; font-weight:bold; color:#065f46; }

.bottom { display:table; width:100%; margin-top:14px; border-top:1px solid #f1f5f9; padding-top:10px; }
.terms-col { display:table-cell; width:65%; vertical-align:top; }
.sign-col { display:table-cell; width:35%; vertical-align:bottom; text-align:right; }
.terms-title { font-size:7.5px; font-weight:bold; text-transform:uppercase; color:#94a3b8; margin-bottom:4px; }
.terms-body { font-size:7.5px; color:#64748b; line-height:1.6; }
.sign-for { font-size:8px; color:#475569; margin-bottom:22px; }
.sign-line { font-size:7.5px; color:#94a3b8; border-top:1px solid #cbd5e1; padding-top:3px; display:inline-block; min-width:110px; }

.payment { background:#fafafa; border-top:1px solid #e2e8f0; padding:8px 10px; border-radius:6px; margin-bottom:10px; }
.pay-title { font-size:6.5px; font-weight:bold; text-transform:uppercase; color:#94a3b8; margin-bottom:4px; }
.pay-item { font-size:7.8px; color:#475569; margin-bottom:2px; }

.qr-box { display:inline-block; border:1px solid #e2e8f0; padding:4px; border-radius:6px; margin-top:6px; }
.footer-note { text-align:center; font-size:7px; color:#94a3b8; margin-top:10px; }
</style>
</head>
<body>

@if($lh)
<img class="letterhead-bg" src="{{ $lhData }}">
@else
<div class="watermark">SPEEDAF</div>
@endif

<div class="content">

<div class="top">
    <div class="top-left">
        @if($settings->show_company_logo ?? true)
            @if($logoData)
            <img class="co-logo" src="{{ $logoData }}">
            @else
            <div class="co-name">{{ $settings->company_name }}</div>
            @endif
        @endif
        <div class="co-tagline">{{ $settings->company_tagline }}</div>
    </div>
    <div class="top-right">
        <div class="inv-title">INVOICE</div>
        <div class="inv-meta-row">Invoice # : <b>{{ $invoice->invoice_number }}</b></div>
        <div class="inv-meta-row">Date : <b>{{ $invoice->invoice_date->format('d M Y') }}</b></div>
        <div class="inv-meta-row">Due Date : <b>{{ $invoice->due_date?->format('d M Y') ?? 'N/A' }}</b></div>
    </div>
</div>

<div class="info-row">
    <div class="info-left">
        @if($settings->show_company_address ?? true)
        <div class="co-addr">
            <b>{{ $settings->company_name }}</b>
            {{ $settings->company_address }}{!! collect([$settings->company_city, $settings->state_province, $settings->postal_code])->filter()->map(fn($v) => ', ' . e($v))->implode('') !!}<br>
            @if(($settings->show_contact_information ?? true))
                @if($settings->company_phone){{ $settings->company_phone }}<br>@endif
                @if($settings->company_email){{ $settings->company_email }}<br>@endif
                @if($settings->company_website){{ $settings->company_website }}<br>@endif
            @endif
            @if(($settings->show_ntn_strn ?? false) && ($settings->company_ntn || $settings->company_strn))
            NTN: {{ $settings->company_ntn }} @if($settings->company_strn)| STRN: {{ $settings->company_strn }}@endif
            @endif
        </div>
        @endif
    </div>
    <div class="info-right">
        <div class="bill-box">
            <div class="bill-label">Bill To:</div>
            <div class="bill-name">{{ $invoice->customer?->name ?? 'N/A' }}</div>
            <div class="bill-info">
                {{ $invoice->customer?->mobile }}<br>
                @if($invoice->customer?->address){{ $invoice->customer->address }}<br>@endif
                {{ $invoice->customer?->city }}
            </div>
        </div>
    </div>
</div>

<table class="items">
    <thead>
        <tr>
            <th style="width:5%;">#</th>
            <th style="width:34%;">Description</th>
            <th style="width:15%;">Tracking</th>
            <th class="tc" style="width:9%;">Qty</th>
            <th class="tr" style="width:17%;">Rate</th>
            <th class="tr" style="width:20%;">Amount</th>
        </tr>
    </thead>
    <tbody>
    @foreach($invoice->items as $i => $item)
    <tr>
        <td>{{ $i + 1 }}</td>
        <td>{{ $item->description }}</td>
        <td>@if($item->tracking_number)<span class="track-code mono">{{ $item->tracking_number }}</span>@else<span style="color:#cbd5e1;">—</span>@endif</td>
        <td class="tc mono">{{ number_format($item->quantity, 0) }}</td>
        <td class="tr mono">{{ number_format($item->unit_price, 2) }}</td>
        <td class="tr mono" style="font-weight:bold;">{{ number_format($item->total, 2) }}</td>
    </tr>
    @endforeach
    </tbody>
</table>

<div class="totals">
    <div class="totals-notes">
        @if($invoice->notes)
        <div class="terms-title">Notes</div>
        <div style="font-size:8px;color:#475569;">{{ $invoice->notes }}</div>
        @endif
    </div>
    <div class="totals-box">
        <div class="trow"><div class="tlabel">Subtotal</div><div class="tvalue">{{ number_format($invoice->subtotal ?? $invoice->total_amount, 2) }}</div></div>
        @if(($invoice->discount_amount ?? 0) > 0)
        <div class="trow"><div class="tlabel">Discount</div><div class="tvalue" style="color:#10b981;">- {{ number_format($invoice->discount_amount, 2) }}</div></div>
        @endif
        @if(($invoice->tax_amount ?? 0) > 0)
        <div class="trow"><div class="tlabel">{{ $settings->tax_label ?: 'Tax' }} ({{ $invoice->tax_percentage }}%)</div><div class="tvalue">{{ number_format($invoice->tax_amount, 2) }}</div></div>
        @endif
        <div class="grand-box">
            <div class="grand-label">Total ({{ $invoice->currency }})</div>
            <div class="grand-value">{{ $invoice->currency_symbol }} {{ number_format($invoice->total_amount, 2) }}</div>
        </div>
        @if(($invoice->paid_amount ?? 0) > 0)
        <div class="trow" style="margin-top:5px;"><div class="tlabel" style="color:#10b981;">Paid</div><div class="tvalue" style="color:#10b981;">{{ $invoice->currency_symbol }} {{ number_format($invoice->paid_amount, 2) }}</div></div>
        @endif
        @if(($invoice->balance_due ?? 0) > 0)
        <div class="balance-box"><div class="balance-label">BALANCE DUE</div><div class="balance-value">{{ $invoice->currency_symbol }} {{ number_format($invoice->balance_due, 2) }}</div></div>
        @else
        <div class="paid-box"><div class="paid-text">FULLY PAID</div></div>
        @endif
    </div>
</div>

@if($settings->bank_name)
<div class="payment">
    <div class="pay-title">Bank Payment Details</div>
    <div class="pay-item">Bank: {{ $settings->bank_name }} @if($settings->account_title)| Title: {{ $settings->account_title }}@endif</div>
    @if($settings->account_number)<div class="pay-item">Account No: <span class="mono">{{ $settings->account_number }}</span> @if($settings->iban)| IBAN: {{ $settings->iban }}@endif</div>@endif
    @if($settings->jazzcash_number || $settings->easypaisa_number)
    <div class="pay-item">
        @if($settings->jazzcash_number)JazzCash: {{ $settings->jazzcash_number }}@endif
        @if($settings->jazzcash_number && $settings->easypaisa_number) | @endif
        @if($settings->easypaisa_number)EasyPaisa: {{ $settings->easypaisa_number }}@endif
    </div>
    @endif
</div>
@endif

<div class="bottom">
    <div class="terms-col">
        @if($settings->show_terms_conditions ?? true)
        <div class="terms-title">Terms &amp; Conditions</div>
        <div class="terms-body">{!! nl2br(e($settings->default_terms ?: "1. Payment must be made within the due date.\n2. Please mention invoice number while making payment.")) !!}</div>
        @endif
        @if(($settings->show_payment_qr_code ?? false))
        <div class="qr-box"><div style="font-size:6.5px;color:#94a3b8;">Scan to pay</div></div>
        @endif
    </div>
    <div class="sign-col">
        @if($settings->show_authorized_signature ?? true)
        <div class="sign-for">For {{ $settings->company_name }}</div>
        <div class="sign-line">Authorized Signature</div>
        @endif
    </div>
</div>

@if($settings->invoice_footer)
<div class="footer-note">{{ $settings->invoice_footer }}</div>
@endif
<div class="footer-note">Generated: {{ now()->format('d M Y H:i') }} &nbsp;|&nbsp; {{ $invoice->invoice_number }}</div>

</div>

</body>
</html>
