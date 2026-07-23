@extends('layouts.app')
@section('title', 'Email Notification Settings')
@section('content')

<style>
.es-list-item { display:block;padding:12px 14px;border-radius:10px;margin-bottom:4px;text-decoration:none;color:inherit;position:relative;border:1px solid transparent; }
.es-list-item:hover { background:#f8fafc; }
.es-list-item.active { background:#fff7ed;border-color:#ffe4c4;border-left:3px solid #ff8300; }
.es-icon { width:34px;height:34px;border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:.85rem;flex-shrink:0; }
.es-toggle { position:relative;width:38px;height:21px;flex-shrink:0; }
.es-toggle input { opacity:0;width:0;height:0; }
.es-toggle .slider { position:absolute;inset:0;background:#e2e8f0;border-radius:20px;cursor:pointer;transition:.2s; }
.es-toggle .slider:before { content:'';position:absolute;width:15px;height:15px;left:3px;top:3px;background:#fff;border-radius:50%;transition:.2s;box-shadow:0 1px 2px rgba(0,0,0,.2); }
.es-toggle input:checked + .slider { background:#ff8300; }
.es-toggle input:checked + .slider:before { transform:translateX(17px); }

.es-editor-toolbar { display:flex;align-items:center;gap:4px;padding:6px 10px;background:#f8fafc;border:1px solid #e2e8f0;border-bottom:none;border-radius:10px 10px 0 0;flex-wrap:wrap; }
.es-tb-btn { width:28px;height:28px;border:none;background:none;border-radius:6px;color:#475569;display:flex;align-items:center;justify-content:center;cursor:pointer;font-size:.82rem; }
.es-tb-btn:hover { background:#e2e8f0; }
.es-tb-sep { width:1px;height:18px;background:#e2e8f0;margin:0 4px; }
.es-editor-body { border:1px solid #e2e8f0;border-radius:0 0 10px 10px;padding:14px 16px;min-height:160px;font-size:.86rem;color:#1e293b;line-height:1.6;outline:none;background:#fff; }
.es-editor-body:focus { border-color:#ff8300; }

.var-chip { display:block;background:#fff;border:1px solid #f1f5f9;border-radius:9px;padding:8px 10px;margin-bottom:6px;cursor:pointer;transition:.1s; }
.var-chip:hover { background:#fff7ed;border-color:#ffe4c4; }
.var-chip .code { font-family:monospace;font-size:.76rem;font-weight:700;color:#ff8300; }
.var-chip .desc { font-size:.66rem;color:#94a3b8; }

.preview-box { border:1px solid #f1f5f9;border-radius:12px;padding:20px 24px;background:#fafbfc;font-size:.84rem;color:#1e293b;line-height:1.7; }
.preview-tab { padding:6px 14px;font-size:.72rem;font-weight:700;color:#94a3b8;border-radius:8px;cursor:pointer; }
.preview-tab.active { background:#fff7ed;color:#ff8300; }
</style>

@php
$vars = \App\Models\EmailNotificationSetting::$variableDescriptions;
@endphp

<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
    <div>
        <h1 class="page-title mb-0"><i class="bi bi-envelope-fill me-2" style="color:#ff8300;"></i>Email Notification Settings</h1>
        <p class="page-subtitle mb-0">Manage and customize automated emails sent to your customers at each shipment status.</p>
    </div>
    @if($selected)
    <div class="d-flex gap-2">
        <form method="POST" action="{{ route('emails.settings.reset', $selected->id) }}" onsubmit="return confirm('Reset this email to the default subject and message?')">
            @csrf
            <button class="btn btn-sm" style="background:#fff;border:1px solid #e2e8f0;border-radius:9px;font-weight:700;font-size:.78rem;"><i class="bi bi-arrow-counterclockwise me-1"></i>Reset to Default</button>
        </form>
        <button type="submit" form="editorForm" class="btn btn-sm" style="background:#ff8300;color:#fff;border-radius:9px;font-weight:700;font-size:.78rem;"><i class="bi bi-check-lg me-1"></i>Save Changes</button>
    </div>
    @endif
</div>

{{-- Email Header Logo --}}
<div class="card mb-3" style="border-radius:14px;padding:18px 20px;">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
        <div class="d-flex align-items-center gap-3">
            <div style="width:56px;height:56px;border-radius:10px;background:#f8fafc;border:1px dashed #e2e8f0;display:flex;align-items:center;justify-content:center;overflow:hidden;flex-shrink:0;">
                @if($emailLogo)
                <img src="{{ asset('storage/'.$emailLogo) }}" style="max-width:100%;max-height:100%;object-fit:contain;">
                @else
                <i class="bi bi-image" style="color:#cbd5e1;font-size:1.3rem;"></i>
                @endif
            </div>
            <div>
                <div style="font-size:.86rem;font-weight:800;color:#0f172a;">Email Header Logo</div>
                <div style="font-size:.72rem;color:#94a3b8;">
                    @if($emailLogo)Shown at the top of every automated email, instead of the "Speedaf Express" text.@else No logo uploaded — emails currently show "Speedaf Express" as plain text at the top.@endif
                </div>
            </div>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <form method="POST" action="{{ route('emails.logo') }}" enctype="multipart/form-data" class="d-flex gap-2 align-items-center">
                @csrf
                <input type="file" name="email_logo" accept="image/png,image/jpeg" class="form-control form-control-sm" style="max-width:220px;">
                <button class="btn btn-sm" style="background:#ff8300;color:#fff;border-radius:8px;font-weight:700;font-size:.76rem;white-space:nowrap;">Upload</button>
            </form>
            @if($emailLogo)
            <form method="POST" action="{{ route('emails.logo') }}">
                @csrf
                <input type="hidden" name="remove_logo" value="1">
                <button class="btn btn-sm" style="background:#fee2e2;color:#991b1b;border-radius:8px;font-weight:700;font-size:.76rem;">Remove</button>
            </form>
            @endif
        </div>
    </div>
</div>

<div class="row g-3">
    {{-- LEFT: status list --}}
    <div class="col-12 col-xl-3">
        <div class="card" style="border-radius:14px;padding:16px;">
            <div style="font-size:.88rem;font-weight:800;color:#0f172a;">Shipment Status</div>
            <div style="font-size:.72rem;color:#94a3b8;margin-bottom:12px;">Select a status to edit its email content</div>

            @foreach(['Air'=>$air,'Sea'=>$sea] as $groupLabel => $group)
            <div style="font-size:.66rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.5px;margin:10px 0 6px;">{{ $groupLabel }}</div>
            @foreach($group as $row)
            <a href="{{ route('emails.settings', ['id'=>$row->id]) }}" class="es-list-item {{ $selected && $selected->id===$row->id ? 'active' : '' }}">
                <div class="d-flex align-items-center gap-2">
                    <div class="es-icon" style="background:{{ $row->enabled ? '#fff7ed' : '#f1f5f9' }};color:{{ $row->enabled ? '#ff8300' : '#94a3b8' }};">
                        <i class="bi {{ \App\Models\EmailNotificationSetting::$displayMeta[$row->status]['icon'] ?? 'bi-envelope' }}"></i>
                    </div>
                    <div style="flex:1;min-width:0;">
                        <div style="font-size:.82rem;font-weight:700;color:#0f172a;" class="text-truncate">{{ $row->label }}</div>
                        <div style="font-size:.68rem;color:#94a3b8;font-family:monospace;">{{ $row->status }}</div>
                    </div>
                    <form method="POST" action="{{ route('emails.settings.toggle', $row->id) }}" onclick="event.stopPropagation();event.preventDefault();this.submit();">
                        @csrf
                        <label class="es-toggle" onclick="event.stopPropagation();">
                            <input type="checkbox" {{ $row->enabled?'checked':'' }} onclick="this.closest('form').submit();">
                            <span class="slider"></span>
                        </label>
                    </form>
                </div>
            </a>
            @endforeach
            @endforeach

            <div class="mt-3" style="background:#fff7ed;border:1px solid #ffe4c4;border-radius:12px;padding:14px;">
                <div class="d-flex gap-2">
                    <i class="bi bi-lightbulb-fill" style="color:#ff8300;"></i>
                    <div>
                        <div style="font-size:.76rem;font-weight:700;color:#c2410c;">Need Help?</div>
                        <div style="font-size:.7rem;color:#92400e;margin-top:2px;">Use variables like {order_number}, {customer_name}, {tracking_number} in your email content.</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- CENTER: editor --}}
    @if($selected)
    <div class="col-12 col-xl-6">
        <div class="card mb-3" style="border-radius:14px;padding:20px;">
            <div class="d-flex align-items-center gap-2 mb-1">
                <div style="font-size:1rem;font-weight:800;color:#0f172a;">Edit Email — {{ $selected->label }}</div>
                <span class="status-pill" style="background:{{ $selected->enabled?'#d1fae5':'#f1f5f9' }};color:{{ $selected->enabled?'#065f46':'#64748b' }};font-size:.62rem;font-weight:700;padding:3px 10px;border-radius:20px;">
                    <i class="bi {{ $selected->enabled?'bi-check-circle-fill':'bi-dash-circle' }} me-1"></i>{{ $selected->enabled?'Active':'Inactive' }}
                </span>
            </div>
            <div style="font-size:.72rem;color:#94a3b8;font-family:monospace;margin-bottom:20px;">{{ $selected->status }}</div>

            <form id="editorForm" method="POST" action="{{ route('emails.settings.update') }}">
                @csrf
                <input type="hidden" name="id" value="{{ $selected->id }}">
                <input type="hidden" name="enabled" value="{{ $selected->enabled?1:0 }}">

                <label class="form-label fw-600" style="font-size:.8rem;">Email Subject</label>
                <div style="font-size:.68rem;color:#94a3b8;margin-bottom:6px;">You can use variables in the subject line.</div>
                <input type="text" name="subject_template" id="subjectInput" class="form-control mb-3" value="{{ $selected->subject_template }}" required>

                <label class="form-label fw-600" style="font-size:.8rem;">Email Message</label>
                <div style="font-size:.68rem;color:#94a3b8;margin-bottom:6px;">You can use variables in the message content.</div>

                <div class="es-editor-toolbar">
                    <button type="button" class="es-tb-btn" onclick="fmt('bold')"><i class="bi bi-type-bold"></i></button>
                    <button type="button" class="es-tb-btn" onclick="fmt('italic')"><i class="bi bi-type-italic"></i></button>
                    <button type="button" class="es-tb-btn" onclick="fmt('underline')"><i class="bi bi-type-underline"></i></button>
                    <div class="es-tb-sep"></div>
                    <button type="button" class="es-tb-btn" onclick="fmt('insertUnorderedList')"><i class="bi bi-list-ul"></i></button>
                    <button type="button" class="es-tb-btn" onclick="fmt('insertOrderedList')"><i class="bi bi-list-ol"></i></button>
                    <div class="es-tb-sep"></div>
                    <button type="button" class="es-tb-btn" onclick="fmt('justifyLeft')"><i class="bi bi-text-left"></i></button>
                    <button type="button" class="es-tb-btn" onclick="fmt('justifyCenter')"><i class="bi bi-text-center"></i></button>
                    <button type="button" class="es-tb-btn" onclick="fmt('justifyRight')"><i class="bi bi-text-right"></i></button>
                    <div class="ms-auto">
                        <button type="button" class="btn btn-sm" style="background:#f1f5f9;color:#475569;border-radius:8px;font-size:.72rem;font-weight:700;" onclick="scrollToPreview()"><i class="bi bi-eye me-1"></i>Preview</button>
                    </div>
                </div>
                <div id="editorBody" class="es-editor-body" contenteditable="true">{!! $selected->intro_message !!}</div>
                <textarea name="intro_message" id="introHidden" style="display:none;"></textarea>
                <div class="d-flex justify-content-between mt-2">
                    <small class="text-muted">Tip: Click on Variables to insert dynamic values</small>
                    <small class="text-muted" id="charCount">Characters: {{ strlen($selected->intro_message) }}</small>
                </div>
            </form>
        </div>

        {{-- Preview --}}
        <div class="card" id="previewPanel" style="border-radius:14px;padding:20px;">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div>
                    <div style="font-size:.9rem;font-weight:800;color:#0f172a;">Email Preview</div>
                    <div style="font-size:.7rem;color:#94a3b8;">This is how your email will look to the customer.</div>
                </div>
                <div class="d-flex gap-1">
                    <span class="preview-tab active" onclick="switchPreview(this)">Desktop</span>
                    <span class="preview-tab" onclick="switchPreview(this)">Mobile</span>
                </div>
            </div>
            <div class="preview-box" id="previewBox" style="max-width:100%;">
                <div style="font-weight:700;color:#0f172a;margin-bottom:10px;">Subject: <span id="pvSubject"></span></div>
                <div id="pvBody"></div>
            </div>
        </div>
    </div>

    {{-- RIGHT: variables --}}
    <div class="col-12 col-xl-3">
        <div class="card" style="border-radius:14px;padding:18px;position:sticky;top:16px;">
            <div style="font-size:.86rem;font-weight:800;color:#0f172a;">Available Variables</div>
            <div style="font-size:.7rem;color:#94a3b8;margin-bottom:12px;">Click to insert variables in your content.</div>
            @foreach($vars as $code => $desc)
            <div class="var-chip" onclick="insertVar('{{ $code }}')">
                <div class="code">{{ $code }}</div>
                <div class="desc">{{ $desc }}</div>
            </div>
            @endforeach
        </div>
    </div>
    @else
    <div class="col-12 col-xl-9">
        <div class="card text-center py-5" style="border-radius:14px;color:#94a3b8;">Select a status from the list to edit its email</div>
    </div>
    @endif
</div>

@endsection

@push('scripts')
<script>
const sampleData = {
    '{order_number}': 'SP-2507-1024', '{customer_name}': 'Muhammad Ali',
    '{tracking_number}': 'SPD-AIR-2026-0745', '{speedaf_tracking_number}': 'SPD-AIR-2026-0745',
    '{cn_tracking_number}': 'CN9988776655', '{tcs_tracking_number}': 'TCS4433221100',
    '{status}': '{{ $selected->label ?? "" }}', '{date}': '{{ now()->format("d M Y") }}', '{time}': '{{ now()->format("h:i A") }}',
    '{gross_weight}': '128.50', '{charge_weight}': '135.00', '{total_cbm}': '0.850', '{rate}': '650.00',
    '{container_number}': 'MSKU1234567', '{vessel_name}': 'MSC Aries', '{flight_number}': 'PK-302',
    '{etd_date}': '{{ now()->addDays(3)->format("d M Y") }}', '{eta_date}': '{{ now()->addDays(25)->format("d M Y") }}'
};

function fmt(cmd) { document.execCommand(cmd, false, null); syncHidden(); }

function insertVar(code) {
    const editor = document.getElementById('editorBody');
    editor.focus();
    document.execCommand('insertText', false, code);
    syncHidden();
}

function syncHidden() {
    const editor = document.getElementById('editorBody');
    const hidden = document.getElementById('introHidden');
    hidden.value = editor.innerHTML;
    document.getElementById('charCount').textContent = 'Characters: ' + editor.innerText.length;
    updatePreview();
}

function updatePreview() {
    let subj = document.getElementById('subjectInput')?.value || '';
    let body = document.getElementById('editorBody')?.innerHTML || '';
    Object.keys(sampleData).forEach(k => {
        subj = subj.split(k).join(sampleData[k]);
        body = body.split(k).join(sampleData[k]);
    });
    document.getElementById('pvSubject').textContent = subj;
    document.getElementById('pvBody').innerHTML = body;
}

function switchPreview(el) {
    document.querySelectorAll('.preview-tab').forEach(t => t.classList.remove('active'));
    el.classList.add('active');
    document.getElementById('previewBox').style.maxWidth = el.textContent.trim() === 'Mobile' ? '375px' : '100%';
}

function scrollToPreview() {
    document.getElementById('previewPanel')?.scrollIntoView({ behavior: 'smooth' });
}

const editorEl = document.getElementById('editorBody');
if (editorEl) {
    editorEl.addEventListener('input', syncHidden);
    document.getElementById('subjectInput')?.addEventListener('input', updatePreview);
    syncHidden();
}
</script>
@endpush
