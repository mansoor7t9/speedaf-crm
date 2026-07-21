@extends('layouts.app')
@section('title', 'Invoice Settings')
@section('content')

<style>
.fin-nav { display:flex;gap:6px;overflow-x:auto;background:#fff;border:1px solid #f1f5f9;border-radius:12px;padding:6px;margin-bottom:16px; }
.fin-nav a { display:flex;align-items:center;gap:6px;padding:8px 14px;border-radius:9px;font-size:.76rem;font-weight:700;color:#64748b;text-decoration:none;white-space:nowrap; }
.fin-nav a.active { background:#ff8300;color:#fff; }

.stg-tabs { display:flex;gap:2px;border-bottom:1px solid #f1f5f9;overflow-x:auto;margin-bottom:20px; }
.stg-tab { padding:10px 16px;font-size:.78rem;font-weight:700;color:#94a3b8;border-bottom:2px solid transparent;white-space:nowrap;cursor:pointer; }
.stg-tab.active { color:#ff8300;border-color:#ff8300; }
.stg-panel { display:none; }
.stg-panel.active { display:block; }

.stg-label { font-size:.76rem;font-weight:700;color:#334155;margin-bottom:5px;display:block; }
.stg-input { width:100%;font-size:.82rem;border:1px solid #e2e8f0;border-radius:9px;padding:9px 12px; }
.stg-section-title { font-size:.95rem;font-weight:800;color:#0f172a; }
.stg-section-sub { font-size:.76rem;color:#94a3b8;margin-bottom:16px; }

.preview-card { background:#fff;border:1px solid #f1f5f9;border-radius:14px;padding:22px;box-shadow:0 1px 3px rgba(0,0,0,.05); }
.preview-inv { border:1px solid #f1f5f9;border-radius:10px;padding:22px;font-family:var(--pv-font, 'Inter'),sans-serif; font-size:calc(var(--pv-fs, 14) * 0.62px); }
.preview-table th { background:var(--pv-primary,#ff6a00);color:#fff;font-size:.9em;padding:6px 8px;text-align:left; }
.preview-table td { padding:6px 8px;font-size:.95em;border-bottom:1px solid #f8fafc; }
.color-swatch { width:34px;height:34px;border-radius:8px;border:1px solid #e2e8f0;cursor:pointer;flex-shrink:0; }
</style>

@php
$s = $settings;
$primaryColor = $s->primary_color ?: '#FF6A00';
$secondaryColor = $s->secondary_color ?: '#0F172A';
$sampleItems = [
    ['Freight Charges (Air)', 1, 85000],
    ['Customs Clearance', 1, 5000],
    ['Handling Charges', 1, 2000],
    ['Delivery Charges', 1, 1000],
];
$sampleSubtotal = collect($sampleItems)->sum(fn($i)=>$i[2]);
$sampleTax = $s->tax_enabled ? round($sampleSubtotal * ($s->tax_percentage ?: 18) / 100) : 0;
$sampleTotal = $sampleSubtotal + $sampleTax;
@endphp

<div class="fin-nav">
    <a href="{{ route('dashboard') }}"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a>
    <a href="{{ route('invoices.index') }}"><i class="bi bi-file-earmark-text"></i> Invoices</a>
    <a href="#"><i class="bi bi-credit-card"></i> Payments</a>
    <a href="{{ route('credit-notes.index') }}"><i class="bi bi-receipt-cutoff"></i> Credit Notes</a>
    <a href="{{ route('invoices.recurring') }}"><i class="bi bi-arrow-repeat"></i> Recurring Invoices</a>
    <a href="{{ route('customers.index') }}"><i class="bi bi-people-fill"></i> Customers</a>
    <a href="{{ route('reports.index') }}"><i class="bi bi-bar-chart-fill"></i> Reports</a>
    <a href="{{ route('invoices.settings') }}" class="active"><i class="bi bi-gear-fill"></i> Invoice Settings</a>
</div>

<form method="POST" action="{{ route('invoices.settings.update') }}" enctype="multipart/form-data" id="settingsForm">
@csrf
<div class="row g-3">
    {{-- LEFT: form tabs --}}
    <div class="col-12 col-xl-7">
        <div class="mb-3">
            <h1 class="page-title mb-0">Invoice Settings</h1>
            <p class="page-subtitle mb-0">Manage your business information and invoice template</p>
        </div>

        <div class="stg-tabs">
            <span class="stg-tab active" data-t="business" onclick="switchST(this)">Business Information</span>
            <span class="stg-tab" data-t="customization" onclick="switchST(this)">Invoice Customization</span>
            <span class="stg-tab" data-t="terms" onclick="switchST(this)">Terms &amp; Conditions</span>
            <span class="stg-tab" data-t="bank" onclick="switchST(this)">Bank Accounts</span>
            <span class="stg-tab" data-t="footer" onclick="switchST(this)">Footer Notes</span>
        </div>

        {{-- Business Information --}}
        <div class="stg-panel active" data-stp="business">
            <div class="stg-section-title">Business Information</div>
            <div class="stg-section-sub">Update your company details which will appear on invoices</div>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="stg-label">Company Logo</label>
                    <div style="font-size:.68rem;color:#94a3b8;margin-bottom:6px;">This logo will appear on invoices</div>
                    <div style="border:1px dashed #e2e8f0;border-radius:10px;padding:16px;text-align:center;background:#fafbfc;">
                        @if($s->logo_path)
                        <img src="{{ asset('storage/'.$s->logo_path) }}" style="max-height:60px;margin-bottom:10px;">
                        @else
                        <div style="height:60px;display:flex;align-items:center;justify-content:center;color:#cbd5e1;"><i class="bi bi-image" style="font-size:1.8rem;"></i></div>
                        @endif
                        <div class="d-flex gap-2 justify-content-center">
                            <label class="btn btn-sm" style="background:#f1f5f9;color:#475569;border-radius:8px;font-size:.72rem;cursor:pointer;">Change Logo<input type="file" name="logo" accept="image/*" hidden></label>
                            @if($s->logo_path)<button type="submit" formaction="{{ route('invoices.settings.update') }}" name="remove_logo" value="1" class="btn btn-sm" style="background:#fee2e2;color:#991b1b;border-radius:8px;font-size:.72rem;">Remove</button>@endif
                        </div>
                        <div style="font-size:.62rem;color:#94a3b8;margin-top:6px;">Recommended size: 300 x 80px, PNG/JPG</div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3"><label class="stg-label">Company Name</label><input type="text" name="company_name" class="stg-input" value="{{ $s->company_name }}"></div>
                    <div><label class="stg-label">Tagline / Slogan (Optional)</label><input type="text" name="company_tagline" class="stg-input" value="{{ $s->company_tagline }}"></div>
                </div>
                <div class="col-md-6"><label class="stg-label">NTN Number</label><input type="text" name="company_ntn" class="stg-input" value="{{ $s->company_ntn }}"></div>
                <div class="col-md-6"><label class="stg-label">STRN Number</label><input type="text" name="company_strn" class="stg-input" value="{{ $s->company_strn }}"></div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6"><label class="stg-label">Business Address</label><textarea name="company_address" class="stg-input" rows="2">{{ $s->company_address }}</textarea></div>
                <div class="col-md-2"><label class="stg-label">City</label><input type="text" name="company_city" class="stg-input" value="{{ $s->company_city }}"></div>
                <div class="col-md-2"><label class="stg-label">State / Province</label><input type="text" name="state_province" class="stg-input" value="{{ $s->state_province }}"></div>
                <div class="col-md-2"><label class="stg-label">Postal Code</label><input type="text" name="postal_code" class="stg-input" value="{{ $s->postal_code }}"></div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-4"><label class="stg-label">Phone Number</label><input type="text" name="company_phone" class="stg-input" value="{{ $s->company_phone }}"></div>
                <div class="col-md-4"><label class="stg-label">Email Address</label><input type="email" name="company_email" class="stg-input" value="{{ $s->company_email }}"></div>
                <div class="col-md-4"><label class="stg-label">Website</label><input type="text" name="company_website" class="stg-input" value="{{ $s->company_website }}"></div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-3">
                    <label class="stg-label">Default Currency</label>
                    <select name="currency" class="stg-input">
                        @foreach(['PKR'=>'PKR - Pakistani Rupee','USD'=>'USD - US Dollar','AED'=>'AED - UAE Dirham'] as $cv=>$cl)
                        <option value="{{ $cv }}" {{ $s->currency===$cv?'selected':'' }}>{{ $cl }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3"><label class="stg-label">Invoice Prefix</label><input type="text" name="invoice_prefix" class="stg-input" value="{{ $s->invoice_prefix }}"></div>
                <div class="col-md-3"><label class="stg-label">Next Invoice Number</label><input type="number" name="invoice_current_number" class="stg-input" value="{{ $s->invoice_current_number }}"></div>
                <div class="col-md-3">
                    <label class="stg-label">Default Payment Terms</label>
                    <select name="default_due_days" class="stg-input">
                        @foreach([7=>'7 Days',15=>'15 Days',30=>'30 Days',45=>'45 Days'] as $dv=>$dl)
                        <option value="{{ $dv }}" {{ (int)$s->default_due_days===$dv?'selected':'' }}>{{ $dl }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div style="background:#f8fafc;border-radius:10px;padding:16px;margin-bottom:16px;">
                <div class="stg-section-title" style="font-size:.85rem;">Contact Information (Will appear on invoice)</div>
                <div class="row g-3 mt-1">
                    <div class="col-md-4"><label class="stg-label">Contact Person</label><input type="text" name="contact_person" class="stg-input" value="{{ $s->contact_person }}"></div>
                    <div class="col-md-4"><label class="stg-label">Contact Phone</label><input type="text" name="contact_phone" class="stg-input" value="{{ $s->contact_phone }}"></div>
                    <div class="col-md-4"><label class="stg-label">Contact Email</label><input type="email" name="contact_email" class="stg-input" value="{{ $s->contact_email }}"></div>
                </div>
            </div>

            <div class="stg-section-title" style="font-size:.9rem;">Tax &amp; Registration Details</div>
            <div class="row g-3 mt-1">
                <div class="col-md-4"><label class="stg-label">NTN Number</label><input type="text" name="company_ntn" class="stg-input" value="{{ $s->company_ntn }}"></div>
                <div class="col-md-4"><label class="stg-label">Sales Tax Registration Number (STRN)</label><input type="text" name="company_strn" class="stg-input" value="{{ $s->company_strn }}"></div>
                <div class="col-md-4">
                    <label class="stg-label">FBR Registered</label>
                    <div class="form-check form-switch mt-2">
                        <input class="form-check-input" type="checkbox" name="fbr_registered" value="1" {{ $s->fbr_registered?'checked':'' }} style="width:42px;height:22px;">
                    </div>
                </div>
                <div class="col-md-4">
                    <label class="stg-label">Business Type</label>
                    <select name="business_type" class="stg-input">
                        @foreach(['Sole Proprietorship','Partnership','Private Limited','Public Limited'] as $bt)
                        <option value="{{ $bt }}" {{ $s->business_type===$bt?'selected':'' }}>{{ $bt }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4"><label class="stg-label">Incorporation Number</label><input type="text" name="incorporation_number" class="stg-input" value="{{ $s->incorporation_number }}"></div>
                <div class="col-md-4"><label class="stg-label">Incorporation Date</label><input type="date" name="incorporation_date" class="stg-input" value="{{ $s->incorporation_date?->format('Y-m-d') }}"></div>
            </div>
        </div>

        {{-- Invoice Customization --}}
        <div class="stg-panel" data-stp="customization">
            <div class="stg-section-title">Invoice Customization</div>
            <div class="stg-section-sub">Tax settings and letterhead / letter pad template</div>

            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <label class="stg-label">Enable Tax on Invoices</label>
                    <div class="form-check form-switch mt-2"><input class="form-check-input" type="checkbox" name="tax_enabled" value="1" {{ $s->tax_enabled?'checked':'' }} style="width:42px;height:22px;"></div>
                </div>
                <div class="col-md-4"><label class="stg-label">Tax Label</label><input type="text" name="tax_label" class="stg-input" value="{{ $s->tax_label ?: 'Sales Tax' }}"></div>
                <div class="col-md-4"><label class="stg-label">Tax Percentage (%)</label><input type="number" step="0.01" name="tax_percentage" class="stg-input" value="{{ $s->tax_percentage ?: 18 }}"></div>
            </div>

            <div class="card" style="border-radius:12px;padding:18px;">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div class="stg-section-title" style="font-size:.88rem;"><i class="bi bi-file-earmark-image me-2" style="color:#ff8300;"></i>Letterhead Template (Letter Pad)</div>
                    <div class="form-check form-switch mb-0"><input class="form-check-input" type="checkbox" name="letterhead_enabled" value="1" {{ $s->letterhead_enabled?'checked':'' }} style="width:42px;height:22px;"></div>
                </div>
                <div class="alert alert-info py-2 px-3 mb-3" style="font-size:.72rem;">
                    Apna A4 letter pad design upload karein — invoice ka content us ke upar print hoga, is design se match karta hua layout. Recommended size: 2480 × 3508 px (A4 @ 300 DPI).
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="stg-label">Upload Letterhead Image</label>
                        <input type="file" name="letterhead" class="stg-input" accept="image/png,image/jpeg">
                        @if($s->letterhead_path)
                        <div class="mt-2 d-flex align-items-start gap-3">
                            <img src="{{ asset('storage/'.$s->letterhead_path) }}" style="height:120px;border:1px solid #dee2e6;border-radius:6px;padding:3px;background:#fff;">
                            <div class="form-check"><input class="form-check-input" type="checkbox" name="remove_letterhead" value="1"><label class="form-check-label text-danger" style="font-size:.72rem;">Remove letterhead</label></div>
                        </div>
                        @endif
                    </div>
                    <div class="col-md-6">
                        <label class="stg-label">Content Margins (mm)</label>
                        <div class="row g-2">
                            <div class="col-4"><input type="number" name="letterhead_margin_top" class="stg-input" value="{{ $s->letterhead_margin_top ?? 45 }}" placeholder="Top"></div>
                            <div class="col-4"><input type="number" name="letterhead_margin_bottom" class="stg-input" value="{{ $s->letterhead_margin_bottom ?? 25 }}" placeholder="Bottom"></div>
                            <div class="col-4"><input type="number" name="letterhead_margin_x" class="stg-input" value="{{ $s->letterhead_margin_x ?? 12 }}" placeholder="L/R"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Terms & Conditions --}}
        <div class="stg-panel" data-stp="terms">
            <div class="stg-section-title">Terms &amp; Conditions</div>
            <div class="stg-section-sub">Default terms shown on every invoice (one per line)</div>
            <textarea name="default_terms" class="stg-input" rows="8" placeholder="1. Payment must be made within the due date.&#10;2. Please mention invoice number while making payment.">{{ $s->default_terms }}</textarea>
        </div>

        {{-- Bank Accounts --}}
        <div class="stg-panel" data-stp="bank">
            <div class="stg-section-title">Bank Accounts</div>
            <div class="stg-section-sub">Payment details shown on invoice for bank transfers</div>
            <div class="row g-3">
                <div class="col-md-6"><label class="stg-label">Bank Name</label><input type="text" name="bank_name" class="stg-input" value="{{ $s->bank_name }}"></div>
                <div class="col-md-6"><label class="stg-label">Account Title</label><input type="text" name="account_title" class="stg-input" value="{{ $s->account_title }}"></div>
                <div class="col-md-6"><label class="stg-label">Account Number</label><input type="text" name="account_number" class="stg-input" value="{{ $s->account_number }}"></div>
                <div class="col-md-6"><label class="stg-label">IBAN</label><input type="text" name="iban" class="stg-input" value="{{ $s->iban }}"></div>
                <div class="col-md-6"><label class="stg-label">JazzCash Number</label><input type="text" name="jazzcash_number" class="stg-input" value="{{ $s->jazzcash_number }}"></div>
                <div class="col-md-6"><label class="stg-label">EasyPaisa Number</label><input type="text" name="easypaisa_number" class="stg-input" value="{{ $s->easypaisa_number }}"></div>
            </div>
        </div>

        {{-- Footer Notes --}}
        <div class="stg-panel" data-stp="footer">
            <div class="stg-section-title">Footer Notes</div>
            <div class="stg-section-sub">Extra note shown at the bottom of every invoice</div>
            <textarea name="invoice_footer" class="stg-input" rows="4">{{ $s->invoice_footer }}</textarea>
            <div class="mt-3"><label class="stg-label">Default Notes (pre-filled on new invoices)</label><textarea name="default_notes" class="stg-input" rows="4">{{ $s->default_notes }}</textarea></div>
        </div>
    </div>

    {{-- RIGHT: Live preview --}}
    <div class="col-12 col-xl-5">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <div>
                <div style="font-size:.95rem;font-weight:800;color:#0f172a;">Invoice Preview</div>
                <div style="font-size:.72rem;color:#94a3b8;">This is how your invoice will look to your customers</div>
            </div>
            <a href="{{ route('invoices.settings.sample') }}" class="btn btn-sm" style="background:#fff;border:1px solid #e2e8f0;border-radius:9px;font-size:.72rem;font-weight:700;"><i class="bi bi-download me-1"></i>Download Sample</a>
        </div>

        <div class="preview-card" style="position:sticky;top:16px;">
            <div class="preview-inv" style="--pv-primary: {{ $primaryColor }};">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        @if($s->logo_path)<img src="{{ asset('storage/'.$s->logo_path) }}" style="height:34px;">@else<div style="font-size:1.3em;font-weight:800;color:{{ $primaryColor }};">{{ $s->company_name ?: 'Your Company' }}</div>@endif
                        <div style="font-size:.72em;color:#64748b;margin-top:2px;">{{ $s->company_tagline }}</div>
                    </div>
                    <div style="text-align:right;">
                        <div style="font-size:1.3em;font-weight:800;color:{{ $secondaryColor }};letter-spacing:1px;">INVOICE</div>
                        <div style="font-size:.72em;color:#64748b;margin-top:4px;">Invoice # : {{ $s->invoice_prefix }}-{{ $s->invoice_current_number }}</div>
                        <div style="font-size:.72em;color:#64748b;">Date : {{ now()->format('d M Y') }}</div>
                        <div style="font-size:.72em;color:#64748b;">Due Date : {{ now()->addDays((int)($s->default_due_days ?: 15))->format('d M Y') }}</div>
                    </div>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-7">
                        <div style="font-size:.85em;font-weight:700;color:#0f172a;">{{ $s->company_name }}</div>
                        <div style="font-size:.72em;color:#64748b;line-height:1.5;">
                            {{ $s->company_address }}@if($s->company_city), {{ $s->company_city }}@endif
                            @if($s->state_province), {{ $s->state_province }}@endif @if($s->postal_code), {{ $s->postal_code }}@endif<br>
                            @if($s->company_phone)<i class="bi bi-telephone"></i> {{ $s->company_phone }}<br>@endif
                            @if($s->company_email)<i class="bi bi-envelope"></i> {{ $s->company_email }}<br>@endif
                            @if($s->show_ntn_strn && ($s->company_ntn || $s->company_strn))NTN: {{ $s->company_ntn }} | STRN: {{ $s->company_strn }}@endif
                        </div>
                    </div>
                    <div class="col-5">
                        <div style="border-left:3px solid {{ $primaryColor }};background:#f8fafc;padding:8px 10px;border-radius:0 8px 8px 0;">
                            <div style="font-size:.68em;color:#94a3b8;font-weight:700;">Bill To:</div>
                            <div style="font-size:.8em;font-weight:700;color:#0f172a;">Sample Customer</div>
                            <div style="font-size:.68em;color:#64748b;">0300 1234567<br>Sample Address, City</div>
                        </div>
                    </div>
                </div>

                <table class="preview-table w-100 mb-2">
                    <thead><tr><th>#</th><th>Description</th><th>Qty</th><th>Rate</th><th class="text-end">Amount</th></tr></thead>
                    <tbody>
                        @foreach($sampleItems as $i => $it)
                        <tr><td>{{ $i+1 }}</td><td>{{ $it[0] }}</td><td>{{ $it[1] }}</td><td>{{ number_format($it[2]) }}</td><td class="text-end">{{ number_format($it[2]) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
                <div style="text-align:right;font-size:.78em;">
                    <div>Subtotal: <b>{{ number_format($sampleSubtotal) }}</b></div>
                    @if($s->tax_enabled)<div>{{ $s->tax_label ?: 'Tax' }} ({{ $s->tax_percentage ?: 18 }}%): <b>{{ number_format($sampleTax) }}</b></div>@endif
                    <div style="background:{{ $primaryColor }}1a;color:{{ $primaryColor }};font-weight:800;padding:5px 10px;border-radius:6px;margin-top:4px;display:inline-block;">Total: {{ $s->currency_symbol ?: 'PKR' }} {{ number_format($sampleTotal) }}</div>
                </div>

                @if($s->show_terms_conditions)
                <div class="mt-3" style="font-size:.68em;color:#64748b;border-top:1px solid #f1f5f9;padding-top:8px;">
                    <b>Terms &amp; Conditions</b><br>{!! nl2br(e($s->default_terms ?: '1. Payment must be made within the due date.')) !!}
                </div>
                @endif
                @if($s->show_authorized_signature)
                <div class="mt-3 text-end" style="font-size:.7em;color:#94a3b8;">For {{ $s->company_name }}<br><br>_______________<br>Authorized Signature</div>
                @endif
            </div>
        </div>

        {{-- Template Settings --}}
        <div class="side-card mt-3" style="background:#fff;border:1px solid #f1f5f9;border-radius:14px;padding:18px;">
            <div style="font-size:.88rem;font-weight:800;color:#0f172a;margin-bottom:12px;">Template Settings</div>
            <div class="row g-3 mb-3">
                <div class="col-6">
                    <label class="stg-label">Primary Color</label>
                    <div class="d-flex align-items-center gap-2">
                        <input type="color" name="primary_color" value="{{ $primaryColor }}" class="color-swatch">
                        <span style="font-size:.76rem;color:#64748b;">{{ $primaryColor }}</span>
                    </div>
                </div>
                <div class="col-6">
                    <label class="stg-label">Secondary Color</label>
                    <div class="d-flex align-items-center gap-2">
                        <input type="color" name="secondary_color" value="{{ $secondaryColor }}" class="color-swatch">
                        <span style="font-size:.76rem;color:#64748b;">{{ $secondaryColor }}</span>
                    </div>
                </div>
                <div class="col-6">
                    <label class="stg-label">Font Family</label>
                    <select name="font_family" class="stg-input">
                        @foreach(['Inter','Roboto','Helvetica','Georgia','Times New Roman'] as $ff)
                        <option value="{{ $ff }}" {{ $s->font_family===$ff?'selected':'' }}>{{ $ff }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6">
                    <label class="stg-label">Font Size</label>
                    <select name="font_size" class="stg-input">
                        @foreach([12,13,14,15,16] as $fs)
                        <option value="{{ $fs }}" {{ (int)$s->font_size===$fs?'selected':'' }}>{{ $fs }}px</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="row g-2">
                <div class="col-6">
                    <div style="font-size:.72rem;font-weight:700;color:#334155;margin-bottom:6px;">Show / Hide Elements</div>
                    @foreach(['show_company_logo'=>'Show Company Logo','show_company_address'=>'Show Company Address','show_contact_information'=>'Show Contact Information','show_terms_conditions'=>'Show Terms & Conditions'] as $fk=>$fl)
                    <div class="form-check mb-1"><input class="form-check-input" type="checkbox" name="{{ $fk }}" value="1" id="{{ $fk }}" {{ $s->$fk?'checked':'' }}><label class="form-check-label" for="{{ $fk }}" style="font-size:.74rem;">{{ $fl }}</label></div>
                    @endforeach
                </div>
                <div class="col-6">
                    <div style="font-size:.72rem;font-weight:700;color:#334155;margin-bottom:6px;">Other Options</div>
                    @foreach(['show_payment_qr_code'=>'Show Payment QR Code','show_authorized_signature'=>'Show Authorized Signature','show_ntn_strn'=>'Show NTN / STRN'] as $fk=>$fl)
                    <div class="form-check mb-1"><input class="form-check-input" type="checkbox" name="{{ $fk }}" value="1" id="{{ $fk }}" {{ $s->$fk?'checked':'' }}><label class="form-check-label" for="{{ $fk }}" style="font-size:.74rem;">{{ $fl }}</label></div>
                    @endforeach
                </div>
            </div>

            <div class="d-flex gap-2 mt-3">
                <a href="{{ route('invoices.settings') }}" class="btn btn-sm" style="background:#f1f5f9;color:#475569;border-radius:9px;font-weight:700;flex:1;">Reset to Default</a>
                <button type="submit" class="btn btn-sm" style="background:#ff8300;color:#fff;border-radius:9px;font-weight:700;flex:1;"><i class="bi bi-save me-1"></i>Save Changes</button>
            </div>
        </div>
    </div>
</div>
</form>

@endsection

@push('scripts')
<script>
function switchST(el) {
    document.querySelectorAll('.stg-tab').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.stg-panel').forEach(p => p.classList.remove('active'));
    el.classList.add('active');
    document.querySelector('[data-stp="'+el.dataset.t+'"]').classList.add('active');
}
</script>
@endpush
