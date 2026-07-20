@extends('layouts.app')
@section('title','Invoice Settings')
@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Invoice Settings</h1>
        <p class="page-subtitle">Customize your invoice appearance, company info, and payment details</p>
    </div>
    <a href="{{ route('invoices.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Back to Invoices
    </a>
</div>

<form action="{{ route('invoices.settings.update') }}" method="POST" enctype="multipart/form-data">
@csrf @method('PUT')

<div class="row g-4">
<div class="col-lg-8">

    {{-- Company Information --}}
    <div class="card mb-4">
        <div class="card-header py-3 px-4">
            <h6 class="mb-0 fw-600"><i class="bi bi-building me-2 text-primary"></i>Company Information</h6>
        </div>
        <div class="card-body px-4 py-4">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-600">Company Name <span class="text-danger">*</span></label>
                    <input type="text" name="company_name" class="form-control" value="{{ $settings->company_name }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-600">Tagline / Slogan</label>
                    <input type="text" name="company_tagline" class="form-control" value="{{ $settings->company_tagline }}"
                           placeholder="China to Pakistan Import & Logistics">
                </div>
                <div class="col-12">
                    <label class="form-label fw-600">Company Address</label>
                    <input type="text" name="company_address" class="form-control" value="{{ $settings->company_address }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-600">City</label>
                    <input type="text" name="company_city" class="form-control" value="{{ $settings->company_city }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-600">Phone</label>
                    <input type="text" name="company_phone" class="form-control" value="{{ $settings->company_phone }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-600">WhatsApp</label>
                    <input type="text" name="company_whatsapp" class="form-control" value="{{ $settings->company_whatsapp }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-600">Email</label>
                    <input type="email" name="company_email" class="form-control" value="{{ $settings->company_email }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-600">Website</label>
                    <input type="text" name="company_website" class="form-control" value="{{ $settings->company_website }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-600">NTN Number</label>
                    <input type="text" name="company_ntn" class="form-control" value="{{ $settings->company_ntn }}"
                           placeholder="National Tax Number">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-600">STRN Number</label>
                    <input type="text" name="company_strn" class="form-control" value="{{ $settings->company_strn }}"
                           placeholder="Sales Tax Registration Number">
                </div>
                <div class="col-12">
                    <label class="form-label fw-600">Company Logo</label>
                    <input type="file" name="logo" class="form-control" accept="image/*">
                    @if($settings->logo_path)
                    <div class="mt-2">
                        <img src="{{ asset('storage/'.$settings->logo_path) }}" height="50" class="border rounded p-1">
                        <small class="text-muted ms-2">Current logo</small>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Letterhead / Letter Pad Template --}}
    <div class="card mb-4">
        <div class="card-header py-3 px-4 d-flex justify-content-between align-items-center">
            <h6 class="mb-0 fw-600"><i class="bi bi-file-earmark-image me-2 text-warning"></i>Letterhead Template (Letter Pad)</h6>
            <div class="form-check form-switch mb-0">
                <input class="form-check-input" type="checkbox" name="letterhead_enabled" id="letterheadEnabled" value="1"
                       {{ $settings->letterhead_enabled ? 'checked' : '' }}>
                <label class="form-check-label fw-600" for="letterheadEnabled">Enabled</label>
            </div>
        </div>
        <div class="card-body px-4 py-4">
            <div class="alert alert-info py-2 px-3 mb-3" style="font-size:13px;">
                <i class="bi bi-info-circle me-1"></i>
                <b>Speedaf Express letterhead by default active hai</b> — har invoice PDF us pe print hota hai.
                Agar kisi aur design ka letter pad use karna ho to yahan upload kar ke switch on karein (upload wala default ko override kar dega).
                Recommended size: <b>2480 × 3508 px</b> (A4 @ 300 DPI), format JPG/PNG, max 5MB.
                Note: Railway pe uploaded file agle deploy pe delete ho jati hai — permanent letterhead ke liye repo me daalna hota hai.
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-600">Upload Letterhead Image (A4 Portrait)</label>
                    <input type="file" name="letterhead" class="form-control" accept="image/png,image/jpeg">
                    @if($settings->letterhead_path)
                    <div class="mt-2 d-flex align-items-start gap-3">
                        <img src="{{ asset('storage/'.$settings->letterhead_path) }}" style="height:160px;border:1px solid #dee2e6;border-radius:6px;padding:3px;background:#fff;">
                        <div>
                            <div class="text-success fw-600 mb-2" style="font-size:13px;"><i class="bi bi-check-circle me-1"></i>Letterhead uploaded</div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="remove_letterhead" id="removeLetterhead" value="1">
                                <label class="form-check-label text-danger" for="removeLetterhead" style="font-size:13px;">Remove letterhead</label>
                            </div>
                        </div>
                    </div>
                    @endif
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-600 d-block">Content Margins <small class="text-muted fw-normal">(mm — letterhead ke header/footer ke liye jagah)</small></label>
                    <div class="row g-2">
                        <div class="col-4">
                            <label class="form-label" style="font-size:12px;">Top (header space)</label>
                            <input type="number" name="letterhead_margin_top" class="form-control" min="0" max="120"
                                   value="{{ $settings->letterhead_margin_top ?? 45 }}">
                        </div>
                        <div class="col-4">
                            <label class="form-label" style="font-size:12px;">Bottom (footer space)</label>
                            <input type="number" name="letterhead_margin_bottom" class="form-control" min="0" max="120"
                                   value="{{ $settings->letterhead_margin_bottom ?? 25 }}">
                        </div>
                        <div class="col-4">
                            <label class="form-label" style="font-size:12px;">Left / Right</label>
                            <input type="number" name="letterhead_margin_x" class="form-control" min="0" max="60"
                                   value="{{ $settings->letterhead_margin_x ?? 12 }}">
                        </div>
                    </div>
                    <small class="text-muted d-block mt-2" style="font-size:12px;">
                        Example: agar letter pad ka header 4.5cm ka hai to Top = 45 rakhein. Save kar ke ek invoice PDF download karein aur margins adjust karte rahein jab tak perfect na ho.
                    </small>
                </div>
            </div>
        </div>
    </div>

    {{-- Payment Details --}}
    <div class="card mb-4">
        <div class="card-header py-3 px-4">
            <h6 class="mb-0 fw-600"><i class="bi bi-bank me-2 text-success"></i>Payment Details</h6>
        </div>
        <div class="card-body px-4 py-4">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-600">Bank Name</label>
                    <input type="text" name="bank_name" class="form-control" value="{{ $settings->bank_name }}"
                           placeholder="e.g. HBL / Meezan / Bank Al-Habib">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-600">Account Title</label>
                    <input type="text" name="account_title" class="form-control" value="{{ $settings->account_title }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-600">Account Number</label>
                    <input type="text" name="account_number" class="form-control" value="{{ $settings->account_number }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-600">IBAN</label>
                    <input type="text" name="iban" class="form-control" value="{{ $settings->iban }}"
                           placeholder="PK36SCBL0000001123456702">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-600"><i class="bi bi-phone" style="color:#f59e0b;"></i> JazzCash Number</label>
                    <input type="text" name="jazzcash_number" class="form-control" value="{{ $settings->jazzcash_number }}"
                           placeholder="03XX-XXXXXXX">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-600"><i class="bi bi-phone" style="color:#10b981;"></i> EasyPaisa Number</label>
                    <input type="text" name="easypaisa_number" class="form-control" value="{{ $settings->easypaisa_number }}"
                           placeholder="03XX-XXXXXXX">
                </div>
            </div>
        </div>
    </div>

    {{-- Invoice Numbering --}}
    <div class="card mb-4">
        <div class="card-header py-3 px-4">
            <h6 class="mb-0 fw-600"><i class="bi bi-hash me-2 text-info"></i>Invoice Numbering</h6>
        </div>
        <div class="card-body px-4 py-4">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label fw-600">Invoice Prefix</label>
                    <input type="text" name="invoice_prefix" class="form-control" value="{{ $settings->invoice_prefix }}"
                           placeholder="INV">
                    <div class="form-text">e.g. INV → INV-1001</div>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-600">Current Number</label>
                    <input type="number" name="invoice_current_number" class="form-control"
                           value="{{ $settings->invoice_current_number }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-600">Default Due Days</label>
                    <input type="number" name="default_due_days" class="form-control"
                           value="{{ $settings->default_due_days }}" min="1">
                </div>
            </div>
            <div class="mt-3 p-3 rounded-3" style="background:#f0f7ff;">
                <span style="font-size:.82rem;">Next invoice will be: </span>
                <strong style="color:var(--crm-primary);">{{ $settings->invoice_prefix }}-{{ $settings->invoice_current_number }}</strong>
            </div>
        </div>
    </div>

    {{-- Tax & Currency --}}
    <div class="card mb-4">
        <div class="card-header py-3 px-4">
            <h6 class="mb-0 fw-600"><i class="bi bi-percent me-2 text-warning"></i>Tax & Currency</h6>
        </div>
        <div class="card-body px-4 py-4">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label fw-600">Currency</label>
                    <select name="currency" class="form-select">
                        <option value="PKR" {{ $settings->currency==='PKR'?'selected':'' }}>PKR — Pakistani Rupee</option>
                        <option value="USD" {{ $settings->currency==='USD'?'selected':'' }}>USD — US Dollar</option>
                        <option value="CNY" {{ $settings->currency==='CNY'?'selected':'' }}>CNY — Chinese Yuan</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-600">Currency Symbol</label>
                    <input type="text" name="currency_symbol" class="form-control" value="{{ $settings->currency_symbol }}"
                           placeholder="Rs.">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-600">Enable Tax?</label>
                    <select name="tax_enabled" class="form-select">
                        <option value="0" {{ !$settings->tax_enabled?'selected':'' }}>No Tax</option>
                        <option value="1" {{ $settings->tax_enabled?'selected':'' }}>Enable Tax</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-600">Tax Label</label>
                    <input type="text" name="tax_label" class="form-control" value="{{ $settings->tax_label }}"
                           placeholder="GST / VAT / Tax">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-600">Tax Percentage (%)</label>
                    <input type="number" name="tax_percentage" class="form-control" value="{{ $settings->tax_percentage }}"
                           min="0" max="100" step="0.01">
                </div>
            </div>
        </div>
    </div>

    {{-- Default Terms & Notes --}}
    <div class="card mb-4">
        <div class="card-header py-3 px-4">
            <h6 class="mb-0 fw-600"><i class="bi bi-file-text me-2 text-secondary"></i>Default Terms & Notes</h6>
        </div>
        <div class="card-body px-4 py-4">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-600">Default Notes</label>
                    <textarea name="default_notes" class="form-control" rows="4"
                              placeholder="Thank you for your business!">{{ $settings->default_notes }}</textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-600">Default Terms & Conditions</label>
                    <textarea name="default_terms" class="form-control" rows="4">{{ $settings->default_terms }}</textarea>
                </div>
                <div class="col-12">
                    <label class="form-label fw-600">Invoice Footer Text</label>
                    <input type="text" name="invoice_footer" class="form-control" value="{{ $settings->invoice_footer }}"
                           placeholder="Company name | Contact info | Website">
                </div>
            </div>
        </div>
    </div>

</div>

<div class="col-lg-4">

    {{-- Color Branding --}}
    <div class="card mb-4">
        <div class="card-header py-3 px-4">
            <h6 class="mb-0 fw-600"><i class="bi bi-palette me-2" style="color:#8b5cf6;"></i>Colors & Branding</h6>
        </div>
        <div class="card-body px-4 py-4">
            <div class="mb-3">
                <label class="form-label fw-600">Primary Color</label>
                <div class="d-flex gap-2 align-items-center">
                    <input type="color" name="primary_color" class="form-control form-control-color"
                           value="{{ $settings->primary_color }}" onchange="updatePreview()">
                    <input type="text" id="primaryHex" class="form-control" value="{{ $settings->primary_color }}"
                           style="font-family:monospace;" oninput="document.querySelector('[name=primary_color]').value=this.value">
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label fw-600">Secondary Color</label>
                <div class="d-flex gap-2 align-items-center">
                    <input type="color" name="secondary_color" class="form-control form-control-color"
                           value="{{ $settings->secondary_color }}">
                    <input type="text" class="form-control" value="{{ $settings->secondary_color }}"
                           style="font-family:monospace;" oninput="document.querySelector('[name=secondary_color]').value=this.value">
                </div>
            </div>

            {{-- Quick Color Presets --}}
            <div>
                <label class="form-label fw-600">Quick Presets</label>
                <div class="d-flex flex-wrap gap-2">
                    @foreach([
                        ['#1a56db','#0ea5e9','Blue (Default)'],
                        ['#10b981','#059669','Green'],
                        ['#8b5cf6','#7c3aed','Purple'],
                        ['#f59e0b','#d97706','Gold'],
                        ['#ef4444','#dc2626','Red'],
                        ['#0f172a','#1e293b','Dark'],
                    ] as [$p,$s,$name])
                    <button type="button" onclick="setColors('{{ $p }}','{{ $s }}')"
                            style="width:32px;height:32px;border-radius:50%;background:{{ $p }};border:3px solid #fff;box-shadow:0 2px 6px rgba(0,0,0,.2);cursor:pointer;"
                            title="{{ $name }}"></button>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- Preview --}}
    <div class="card mb-4" id="previewCard">
        <div class="card-header py-3 px-4" id="previewHeader" style="background:{{ $settings->primary_color }};">
            <h6 class="mb-0 fw-600 text-white">👁️ Live Preview</h6>
        </div>
        <div class="card-body p-0">
            <div style="padding:16px;background:{{ $settings->primary_color }};border-radius:0;" id="previewBanner">
                <div style="font-size:.9rem;font-weight:800;color:#fff;" id="previewCompanyName">{{ $settings->company_name }}</div>
                <div style="font-size:.7rem;color:rgba(255,255,255,.8);" id="previewTagline">{{ $settings->company_tagline }}</div>
            </div>
            <div style="padding:12px 16px;">
                <div style="font-size:.75rem;font-weight:600;color:#64748b;margin-bottom:8px;">SAMPLE INVOICE</div>
                <div class="d-flex justify-content-between" style="font-size:.8rem;">
                    <span>Air Cargo Charges</span>
                    <span class="fw-600">Rs. 85,000</span>
                </div>
                <div class="d-flex justify-content-between" style="font-size:.8rem;">
                    <span>Customs Clearance</span>
                    <span class="fw-600">Rs. 15,000</span>
                </div>
                <hr>
                <div class="d-flex justify-content-between" style="font-size:.85rem;">
                    <span class="fw-600">TOTAL</span>
                    <span class="fw-600" style="color:var(--crm-primary);">Rs. 1,00,000</span>
                </div>
            </div>
        </div>
    </div>

    <div class="d-grid gap-2">
        <button type="submit" class="btn btn-crm btn-lg">
            <i class="bi bi-check-circle-fill me-2"></i>Save Settings
        </button>
        <a href="{{ route('invoices.create') }}" class="btn btn-outline-primary">
            <i class="bi bi-receipt me-1"></i>Create Test Invoice
        </a>
    </div>

</div>
</div>
</form>
@endsection

@push('scripts')
<script>
function setColors(primary, secondary) {
    document.querySelector('[name="primary_color"]').value   = primary;
    document.querySelector('[name="secondary_color"]').value = secondary;
    document.getElementById('primaryHex').value = primary;
    updatePreview();
}

function updatePreview() {
    const color = document.querySelector('[name="primary_color"]').value;
    document.getElementById('previewHeader').style.background = color;
    document.getElementById('previewBanner').style.background = color;
    document.getElementById('primaryHex').value = color;
}

document.querySelector('[name="company_name"]')?.addEventListener('input', function() {
    document.getElementById('previewCompanyName').textContent = this.value;
});
document.querySelector('[name="company_tagline"]')?.addEventListener('input', function() {
    document.getElementById('previewTagline').textContent = this.value;
});
document.querySelector('[name="primary_color"]')?.addEventListener('input', updatePreview);
</script>
@endpush
