@extends('layouts.app')
@section('title', 'Invoice Settings')
@section('content')

<style>
.fin-nav { display:flex;gap:6px;overflow-x:auto;background:#fff;border:1px solid #f1f5f9;border-radius:12px;padding:6px;margin-bottom:16px; }
.fin-nav a { display:flex;align-items:center;gap:6px;padding:8px 14px;border-radius:9px;font-size:.76rem;font-weight:700;color:#64748b;text-decoration:none;white-space:nowrap; }
.fin-nav a.active { background:#ff6a00;color:#fff; }
.sc { background:#fff;border:1px solid #eef0f3;border-radius:14px;margin-bottom:16px;overflow:hidden; }
.sc-head { display:flex;align-items:center;gap:12px;padding:16px 20px;border-bottom:1px solid #f1f5f9;background:#fffaf5; }
.sc-ico { width:36px;height:36px;border-radius:10px;background:#ffead9;color:#ff6a00;display:flex;align-items:center;justify-content:center;font-size:1.05rem;flex-shrink:0; }
.sc-title { font-size:.92rem;font-weight:800;color:#0f172a;line-height:1.2; }
.sc-sub { font-size:.72rem;color:#94a3b8;margin-top:2px; }
.sc-body { padding:20px; }
.stg-label { font-size:.72rem;font-weight:700;color:#475569;margin-bottom:5px;display:block;letter-spacing:.02em; }
.stg-input { width:100%;font-size:.84rem;border:1px solid #e2e8f0;border-radius:9px;padding:9px 12px;background:#fff;transition:.15s; }
.stg-input:focus { outline:none;border-color:#ff6a00;box-shadow:0 0 0 3px rgba(255,106,0,.12); }
.savebar { position:sticky;bottom:0;z-index:5;background:rgba(255,255,255,.96);backdrop-filter:blur(6px);border:1px solid #eef0f3;border-radius:14px;padding:12px 16px;display:flex;justify-content:flex-end;gap:10px;box-shadow:0 -4px 16px rgba(15,23,42,.05); }
.btn-save { background:#ff6a00;color:#fff;border:0;border-radius:10px;font-weight:700;font-size:.82rem;padding:9px 22px; }
.btn-save:hover { background:#e85f00;color:#fff; }
.btn-reset { background:#f1f5f9;color:#475569;border-radius:10px;font-weight:700;font-size:.82rem;padding:9px 18px;text-decoration:none; }
.lh-card { border:0; padding:0; overflow:hidden; }
.sc .lh-card-head { padding:0 0 12px 0; }
.sc .lh-card > div[style*="padding:16px 20px"] { padding:0 !important; }
.lh-card-head { display:flex; justify-content:space-between; align-items:flex-start; padding:20px 20px 0 20px; gap:12px; }
.lh-icon-badge { width:36px;height:36px;border-radius:9px;background:#ffead9;display:flex;align-items:center;justify-content:center;color:#ff6a00;font-size:1rem;flex-shrink:0; }
.lh-dropzone { display:block;border:1.5px dashed #ff6a00; border-radius:10px; background:#fffaf5; text-align:center; padding:28px 16px; cursor:pointer; transition:.15s; }
.lh-dropzone:hover, .lh-dropzone.dragover { background:#fff1e6; }
.lh-dropzone .lh-upload-icon { width:44px;height:44px;border-radius:50%;background:#ffead9;display:flex;align-items:center;justify-content:center;color:#ff6a00;font-size:1.2rem;margin:0 auto 10px; }
.lh-file-row { margin-top:10px;border-radius:8px;background:#e3f8ee;padding:10px 14px;display:flex;align-items:center;justify-content:space-between;gap:10px; }
.lh-file-row .lh-file-name { font-size:.78rem;font-weight:700;color:#0a7a4f; }
.lh-file-row .lh-file-meta { font-size:.68rem;color:#0a7a4f;opacity:.8; }
.lh-margin-diagram { width:100%;max-width:150px;aspect-ratio:210/297;border:1px solid #e2e8f0;border-radius:4px;position:relative;background:#fff;margin:0 auto;overflow:hidden;}
.lh-margin-band { position:absolute;background:#ffead9; }
.lh-margin-content { position:absolute;border:1px dashed #ff6a00;display:flex;align-items:center;justify-content:center;font-size:.55rem;font-weight:700;color:#ff6a00;text-align:center; }
.lh-margin-caption { font-size:.68rem;color:#94a3b8;text-align:center;margin-top:8px;line-height:1.4; }
.lh-margin-input-group { margin-bottom:12px; }
.lh-margin-input-group label { font-size:.72rem;font-weight:600;color:#334155;display:block;margin-bottom:4px; }
.lh-margin-input-wrap { position:relative; }
.lh-margin-input-wrap input { width:100%;font-size:.85rem;font-weight:700;border:1px solid #e2e8f0;border-radius:7px;padding:9px 34px 9px 12px; }
.lh-margin-input-wrap span { position:absolute;right:12px;top:50%;transform:translateY(-50%);font-size:.72rem;color:#94a3b8; }
</style>

@php
$s = $settings;
$primaryColor = $s->primary_color ?: '#FF6A00';
$secondaryColor = $s->secondary_color ?: '#0F172A';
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

<div class="mb-3">
    <h1 class="page-title mb-0">Invoice Settings</h1>
    <p class="page-subtitle mb-0">Numbering, letter pad, bank account and notes — used on all invoices and on the Air / Sea order invoice PDF</p>
</div>

<form method="POST" action="{{ route('invoices.settings.update') }}" enctype="multipart/form-data" id="settingsForm">
@csrf
@method('PUT')
<div style="display:none;"><input type="hidden" name="company_name" value="{{ $s->company_name }}"><input type="hidden" name="company_tagline" value="{{ $s->company_tagline }}"><input type="hidden" name="company_address" value="{{ $s->company_address }}"><input type="hidden" name="company_city" value="{{ $s->company_city }}"><input type="hidden" name="state_province" value="{{ $s->state_province }}"><input type="hidden" name="postal_code" value="{{ $s->postal_code }}"><input type="hidden" name="company_phone" value="{{ $s->company_phone }}"><input type="hidden" name="company_email" value="{{ $s->company_email }}"><input type="hidden" name="company_website" value="{{ $s->company_website }}"><input type="hidden" name="contact_person" value="{{ $s->contact_person }}"><input type="hidden" name="contact_phone" value="{{ $s->contact_phone }}"><input type="hidden" name="contact_email" value="{{ $s->contact_email }}"><input type="hidden" name="company_ntn" value="{{ $s->company_ntn }}"><input type="hidden" name="company_strn" value="{{ $s->company_strn }}"><input type="hidden" name="business_type" value="{{ $s->business_type }}"><input type="hidden" name="incorporation_number" value="{{ $s->incorporation_number }}"><input type="hidden" name="incorporation_date" value="{{ $s->incorporation_date?->format('Y-m-d') }}">@if($s->fbr_registered)<input type="hidden" name="fbr_registered" value="1">@endif<input type="hidden" name="primary_color" value="{{ $primaryColor }}"><input type="hidden" name="secondary_color" value="{{ $secondaryColor }}"><input type="hidden" name="font_family" value="{{ $s->font_family }}"><input type="hidden" name="font_size" value="{{ $s->font_size }}">@foreach(['show_company_logo','show_company_address','show_contact_information','show_terms_conditions','show_payment_qr_code','show_authorized_signature','show_ntn_strn'] as $fk)@if($s->$fk ?? false)<input type="hidden" name="{{ $fk }}" value="1">@endif @endforeach</div>

    <div class="sc">
        <div class="sc-head"><div class="sc-ico"><i class="bi bi-123"></i></div><div><div class="sc-title">Numbering &amp; Tax</div><div class="sc-sub">Invoice number, currency, payment terms and tax</div></div></div>
        <div class="sc-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="stg-label">Currency</label>
                    <select name="currency" class="stg-input">
                        @foreach(['PKR'=>'PKR - Pakistani Rupee','USD'=>'USD - US Dollar','AED'=>'AED - UAE Dirham'] as $cv=>$cl)
                        <option value="{{ $cv }}" {{ $s->currency===$cv?'selected':'' }}>{{ $cl }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3"><label class="stg-label">Invoice Prefix</label><input type="text" name="invoice_prefix" class="stg-input" value="{{ $s->invoice_prefix }}"></div>
                <div class="col-md-3"><label class="stg-label">Next Invoice Number</label><input type="number" name="invoice_current_number" class="stg-input" value="{{ $s->invoice_current_number }}"></div>
                <div class="col-md-3">
                    <label class="stg-label">Payment Terms</label>
                    <select name="default_due_days" class="stg-input">
                        @foreach([7=>'7 Days',15=>'15 Days',30=>'30 Days',45=>'45 Days'] as $dv=>$dl)
                        <option value="{{ $dv }}" {{ (int)$s->default_due_days===$dv?'selected':'' }}>{{ $dl }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="stg-label">Tax on Invoices</label>
                    <div class="form-check form-switch mt-2"><input class="form-check-input" type="checkbox" name="tax_enabled" value="1" {{ $s->tax_enabled?'checked':'' }} style="width:42px;height:22px;"></div>
                </div>
                <div class="col-md-3"><label class="stg-label">Tax Label</label><input type="text" name="tax_label" class="stg-input" value="{{ $s->tax_label ?: 'Sales Tax' }}"></div>
                <div class="col-md-3"><label class="stg-label">Tax Percentage (%)</label><input type="number" step="0.01" name="tax_percentage" class="stg-input" value="{{ $s->tax_percentage ?: 18 }}"></div>
            </div>
        </div>
    </div>
    <div class="sc">
        <div class="sc-head"><div class="sc-ico"><i class="bi bi-file-earmark-image"></i></div><div><div class="sc-title">Letter Pad</div><div class="sc-sub">Your company details are printed from the letter pad — upload it once</div></div></div>
        <div class="sc-body">
            <div class="lh-card">
                <div class="lh-card-head">
                    <div class="d-flex gap-3">
                        <div class="lh-icon-badge"><i class="bi bi-file-earmark-image"></i></div>
                        <div>
                            <div class="stg-section-title" style="font-size:.92rem;margin-bottom:2px;">Letterhead Template (Letter Pad)</div>
                            <div style="font-size:.72rem;color:#94a3b8;">Print invoices directly onto your pre-printed letter pad</div>
                        </div>
                    </div>
                    <div class="form-check form-switch mb-0"><input class="form-check-input" type="checkbox" name="letterhead_enabled" value="1" {{ $s->letterhead_enabled?'checked':'' }} style="width:42px;height:22px;"></div>
                </div>

                <div style="padding:16px 20px 20px 20px;">
                    <div class="alert alert-info py-2 px-3 mb-3" style="font-size:.72rem;">
                        Apna A4 letter pad design upload karein — invoice ka content us ke upar print hoga, is design se match karta hua layout. Recommended size: 2480 × 3508 px (A4 @ 300 DPI).
                    </div>

                    <div class="row g-4">
                        <div class="col-md-6">
                            <label class="stg-label" style="letter-spacing:.03em;text-transform:uppercase;font-size:.68rem;">Upload Letterhead Image</label>
                            <label class="lh-dropzone" id="lhDropzone" for="lhFileInput">
                                <div class="lh-upload-icon"><i class="bi bi-cloud-arrow-up"></i></div>
                                <div style="font-size:.8rem;font-weight:700;color:#0f172a;">Drag &amp; drop your letter pad here</div>
                                <div style="font-size:.7rem;color:#94a3b8;margin:2px 0 12px;">or click to browse — PNG or JPG, up to 5MB</div>
                                <span class="btn btn-sm" style="background:#ff8300;color:#fff;border-radius:7px;font-size:.74rem;font-weight:700;padding:7px 16px;">Choose File</span>
                                <input type="file" id="lhFileInput" name="letterhead" accept="image/png,image/jpeg" hidden onchange="lhFileChosen(this)">
                            </label>
                            <div class="lh-file-row" id="lhFileRow" style="{{ $s->letterhead_path ? '' : 'display:none;' }}">
                                <div class="d-flex align-items-center gap-2" style="min-width:0;">
                                    <i class="bi bi-check-circle-fill" style="color:#0a7a4f;"></i>
                                    <div style="min-width:0;">
                                        <div class="lh-file-name text-truncate" id="lhFileName">{{ $s->letterhead_path ? basename($s->letterhead_path) : '' }}</div>
                                        <div class="lh-file-meta" id="lhFileMeta">Current letterhead</div>
                                    </div>
                                </div>
                                <label style="font-size:.7rem;font-weight:700;color:#dc2626;cursor:pointer;white-space:nowrap;">
                                    <input type="checkbox" name="remove_letterhead" value="1" style="margin-right:4px;" onchange="lhRemoveToggled(this)"> Remove
                                </label>
                            </div>
                            @if($s->letterhead_data)
                            <div style="margin-top:10px;"><img src="data:{{ $s->letterhead_data_mime ?: 'image/png' }};base64,{{ $s->letterhead_data }}" style="max-height:90px;border:1px solid #e2e8f0;border-radius:6px;padding:3px;background:#fff;"></div>
                            @elseif($s->letterhead_path)
                            <div style="margin-top:10px;"><img src="{{ asset('storage/'.$s->letterhead_path) }}" style="max-height:90px;border:1px solid #e2e8f0;border-radius:6px;padding:3px;background:#fff;"></div>
                            @endif
                        </div>

                        <div class="col-md-6">
                            <label class="stg-label" style="letter-spacing:.03em;text-transform:uppercase;font-size:.68rem;">Content Margins (mm)</label>
                            <div class="d-flex gap-3">
                                <div style="flex:0 0 130px;">
                                    <div class="lh-margin-diagram" id="lhDiagram">
                                        <div class="lh-margin-band" id="lhBandTop" style="top:0;left:0;right:0;"></div>
                                        <div class="lh-margin-band" id="lhBandBottom" style="bottom:0;left:0;right:0;"></div>
                                        <div class="lh-margin-band" id="lhBandLeft" style="top:0;bottom:0;left:0;"></div>
                                        <div class="lh-margin-band" id="lhBandRight" style="top:0;bottom:0;right:0;"></div>
                                        <div class="lh-margin-content" id="lhContentZone">Content</div>
                                    </div>
                                    <div class="lh-margin-caption">Shaded = letter pad header/footer. Content prints only in the white area.</div>
                                </div>
                                <div style="flex:1;">
                                    <div class="lh-margin-input-group">
                                        <label>Top Margin</label>
                                        <div class="lh-margin-input-wrap"><input type="number" name="letterhead_margin_top" id="lhMarginTop" value="{{ $s->letterhead_margin_top ?? 45 }}" oninput="lhUpdateDiagram()"><span>mm</span></div>
                                    </div>
                                    <div class="lh-margin-input-group">
                                        <label>Bottom Margin</label>
                                        <div class="lh-margin-input-wrap"><input type="number" name="letterhead_margin_bottom" id="lhMarginBottom" value="{{ $s->letterhead_margin_bottom ?? 25 }}" oninput="lhUpdateDiagram()"><span>mm</span></div>
                                    </div>
                                    <div class="lh-margin-input-group" style="margin-bottom:0;">
                                        <label>Left / Right Margin</label>
                                        <div class="lh-margin-input-wrap"><input type="number" name="letterhead_margin_x" id="lhMarginX" value="{{ $s->letterhead_margin_x ?? 12 }}" oninput="lhUpdateDiagram()"><span>mm</span></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        </div>
    </div>
    <div class="sc">
        <div class="sc-head"><div class="sc-ico"><i class="bi bi-bank"></i></div><div><div class="sc-title">Bank Account &amp; Payment Notice</div><div class="sc-sub">Shown at the bottom of every invoice</div></div></div>
        <div class="sc-body">
            <div class="row g-3">
                <div class="col-md-6"><label class="stg-label">Bank Name</label><input type="text" name="bank_name" class="stg-input" value="{{ $s->bank_name }}"></div>
                <div class="col-md-6"><label class="stg-label">Account Title</label><input type="text" name="account_title" class="stg-input" value="{{ $s->account_title }}"></div>
                <div class="col-md-6"><label class="stg-label">Account Number</label><input type="text" name="account_number" class="stg-input" value="{{ $s->account_number }}"></div>
                <div class="col-md-6"><label class="stg-label">IBAN Number</label><input type="text" name="iban" class="stg-input" value="{{ $s->iban }}"></div>
                <div class="col-md-6"><label class="stg-label">JazzCash Number</label><input type="text" name="jazzcash_number" class="stg-input" value="{{ $s->jazzcash_number }}"></div>
                <div class="col-md-6"><label class="stg-label">EasyPaisa Number</label><input type="text" name="easypaisa_number" class="stg-input" value="{{ $s->easypaisa_number }}"></div>
                <div class="col-12"><label class="stg-label">Payment Notice (shows on Air / Sea order invoice)</label><textarea name="payment_notice" class="stg-input" rows="3">{{ $s->payment_notice }}</textarea></div>
            </div>
        </div>
    </div>
    <div class="sc">
        <div class="sc-head"><div class="sc-ico"><i class="bi bi-journal-text"></i></div><div><div class="sc-title">Terms &amp; Notes</div><div class="sc-sub">Terms, footer and default notes</div></div></div>
        <div class="sc-body">
            <div class="row g-3">
                <div class="col-12"><label class="stg-label">Terms &amp; Conditions (one per line)</label><textarea name="default_terms" class="stg-input" rows="5" placeholder="1. Payment must be made within the due date.">{{ $s->default_terms }}</textarea></div>
                <div class="col-md-6"><label class="stg-label">Footer Note</label><textarea name="invoice_footer" class="stg-input" rows="3">{{ $s->invoice_footer }}</textarea></div>
                <div class="col-md-6"><label class="stg-label">Default Notes (pre-filled on new invoices)</label><textarea name="default_notes" class="stg-input" rows="3">{{ $s->default_notes }}</textarea></div>
            </div>
        </div>
    </div>

<div class="savebar">
    <a href="{{ route('invoices.settings') }}" class="btn-reset">Reset</a>
    <button type="submit" class="btn-save"><i class="bi bi-check2-circle me-1"></i>Save Changes</button>
</div>
</form>

@endsection

@push('scripts')
<script>
function lhUpdateDiagram() {
    var top = parseFloat(document.getElementById('lhMarginTop').value) || 0;
    var bottom = parseFloat(document.getElementById('lhMarginBottom').value) || 0;
    var x = parseFloat(document.getElementById('lhMarginX').value) || 0;
    var pageW = 210, pageH = 297;
    var topPct = Math.max(0, Math.min(100, (top / pageH) * 100));
    var bottomPct = Math.max(0, Math.min(100, (bottom / pageH) * 100));
    var xPct = Math.max(0, Math.min(50, (x / pageW) * 100));

    var bandTop = document.getElementById('lhBandTop');
    var bandBottom = document.getElementById('lhBandBottom');
    var bandLeft = document.getElementById('lhBandLeft');
    var bandRight = document.getElementById('lhBandRight');
    var contentZone = document.getElementById('lhContentZone');

    if (bandTop) bandTop.style.height = topPct + '%';
    if (bandBottom) bandBottom.style.height = bottomPct + '%';
    if (bandLeft) bandLeft.style.width = xPct + '%';
    if (bandRight) bandRight.style.width = xPct + '%';

    if (contentZone) {
        contentZone.style.top = topPct + '%';
        contentZone.style.bottom = bottomPct + '%';
        contentZone.style.left = xPct + '%';
        contentZone.style.right = xPct + '%';
    }
}

function lhFileChosen(input) {
    if (!input.files || !input.files.length) return;
    var file = input.files[0];
    var nameEl = document.getElementById('lhFileName');
    var metaEl = document.getElementById('lhFileMeta');
    var row = document.getElementById('lhFileRow');
    if (nameEl) nameEl.textContent = file.name;
    if (metaEl) metaEl.textContent = (file.size / 1024).toFixed(0) + ' KB — ready to upload';
    if (row) row.style.display = 'flex';
}

function lhRemoveToggled(cb) {
    var row = cb.closest('.lh-file-row');
    if (cb.checked) {
        row.style.opacity = '0.5';
    } else {
        row.style.opacity = '1';
    }
}

document.addEventListener('DOMContentLoaded', function () {
    lhUpdateDiagram();

    var dropzone = document.getElementById('lhDropzone');
    var fileInput = document.getElementById('lhFileInput');
    if (dropzone && fileInput) {
        ['dragenter', 'dragover'].forEach(function (evt) {
            dropzone.addEventListener(evt, function (e) {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.add('dragover');
            });
        });
        ['dragleave', 'drop'].forEach(function (evt) {
            dropzone.addEventListener(evt, function (e) {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.remove('dragover');
            });
        });
        dropzone.addEventListener('drop', function (e) {
            var files = e.dataTransfer.files;
            if (files && files.length) {
                fileInput.files = files;
                lhFileChosen(fileInput);
            }
        });
    }
});
</script>
@endpush
