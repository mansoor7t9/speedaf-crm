@extends('layouts.app')
@section('title', 'Email Notification Settings')
@section('content')

<style>
.st-row { border:1px solid #f1f5f9;border-radius:12px;padding:14px 16px;margin-bottom:10px; }
.st-row.active { border-color:#ffe4c4;background:#fff7ed; }
.st-head { display:flex;align-items:center;justify-content:space-between;gap:10px; }
.st-label { font-size:.86rem;font-weight:700;color:#0f172a; }
.st-status-key { font-size:.68rem;color:#94a3b8;font-family:monospace; }
.switch { position:relative;display:inline-block;width:42px;height:24px;flex-shrink:0; }
.switch input { opacity:0;width:0;height:0; }
.slider { position:absolute;cursor:pointer;inset:0;background:#e2e8f0;border-radius:24px;transition:.2s; }
.slider:before { content:"";position:absolute;height:18px;width:18px;left:3px;bottom:3px;background:#fff;border-radius:50%;transition:.2s; }
input:checked + .slider { background:#ff8300; }
input:checked + .slider:before { transform:translateX(18px); }
.st-fields { display:none;margin-top:12px;padding-top:12px;border-top:1px solid #ffe4c4; }
.st-row.active .st-fields { display:block; }
.st-fields label { font-size:.7rem;font-weight:700;color:#c2410c;display:block;margin-bottom:4px; }
</style>

<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
    <div>
        <h1 class="page-title mb-0"><i class="bi bi-gear-fill me-2" style="color:#ff8300;"></i>Email Notification Settings</h1>
        <p class="page-subtitle mb-0">Choose which status changes send an automatic email, and customize the subject &amp; message</p>
    </div>
    <a href="{{ route('emails.index') }}" class="btn btn-sm" style="background:#f1f5f9;color:#475569;border-radius:9px;font-weight:700;"><i class="bi bi-envelope me-1"></i>View Email Log</a>
</div>

<form method="POST" action="{{ route('emails.settings.update') }}">
    @csrf

    <div class="row g-3">
        <div class="col-12 col-lg-6">
            <div class="card" style="border-radius:14px;padding:18px;">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <i class="bi bi-airplane-fill" style="color:#ff8300;font-size:1.1rem;"></i>
                    <span style="font-size:.95rem;font-weight:800;color:#0f172a;">Air Freight</span>
                </div>
                @foreach($air as $row)
                <div class="st-row {{ $row->enabled ? 'active' : '' }}" id="row-{{ $row->id }}">
                    <div class="st-head">
                        <div>
                            <div class="st-label">{{ $row->label }}</div>
                            <div class="st-status-key">{{ $row->status }}</div>
                        </div>
                        <label class="switch">
                            <input type="checkbox" name="settings[{{ $row->id }}][enabled]" value="1" {{ $row->enabled ? 'checked' : '' }} onchange="document.getElementById('row-{{ $row->id }}').classList.toggle('active', this.checked)">
                            <span class="slider"></span>
                        </label>
                    </div>
                    <div class="st-fields">
                        <label>Email Subject <small style="font-weight:400;color:#94a3b8;">— use {order_number} to insert the order number</small></label>
                        <input type="text" name="settings[{{ $row->id }}][subject_template]" class="form-control form-control-sm mb-2" value="{{ $row->subject_template }}" style="border-radius:8px;font-size:.8rem;">
                        <label>Message to Customer</label>
                        <textarea name="settings[{{ $row->id }}][intro_message]" rows="2" class="form-control form-control-sm" style="border-radius:8px;font-size:.8rem;">{{ $row->intro_message }}</textarea>
                    </div>
                </div>
                @endforeach
            </div>
        </div>

        <div class="col-12 col-lg-6">
            <div class="card" style="border-radius:14px;padding:18px;">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <i class="bi bi-water" style="color:#0ea5e9;font-size:1.1rem;"></i>
                    <span style="font-size:.95rem;font-weight:800;color:#0f172a;">Sea Freight</span>
                </div>
                @foreach($sea as $row)
                <div class="st-row {{ $row->enabled ? 'active' : '' }}" id="row-{{ $row->id }}">
                    <div class="st-head">
                        <div>
                            <div class="st-label">{{ $row->label }}</div>
                            <div class="st-status-key">{{ $row->status }}</div>
                        </div>
                        <label class="switch">
                            <input type="checkbox" name="settings[{{ $row->id }}][enabled]" value="1" {{ $row->enabled ? 'checked' : '' }} onchange="document.getElementById('row-{{ $row->id }}').classList.toggle('active', this.checked)">
                            <span class="slider"></span>
                        </label>
                    </div>
                    <div class="st-fields">
                        <label>Email Subject <small style="font-weight:400;color:#94a3b8;">— use {order_number} to insert the order number</small></label>
                        <input type="text" name="settings[{{ $row->id }}][subject_template]" class="form-control form-control-sm mb-2" value="{{ $row->subject_template }}" style="border-radius:8px;font-size:.8rem;">
                        <label>Message to Customer</label>
                        <textarea name="settings[{{ $row->id }}][intro_message]" rows="2" class="form-control form-control-sm" style="border-radius:8px;font-size:.8rem;">{{ $row->intro_message }}</textarea>
                        @if(in_array($row->status, ['inbound','loading']))
                        <div style="font-size:.68rem;color:#94a3b8;margin-top:6px;"><i class="bi bi-info-circle me-1"></i>This status also includes a rich detail block ({{ $row->status === 'inbound' ? 'weight/CBM/rate summary' : 'container/vessel/ETD/ETA' }}) automatically — your message above appears as the intro.</div>
                        @endif
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="mt-3">
        <button type="submit" class="btn" style="background:#ff8300;color:#fff;border-radius:9px;font-weight:700;padding:10px 24px;"><i class="bi bi-check-circle-fill me-2"></i>Save All Settings</button>
    </div>
</form>

@endsection
