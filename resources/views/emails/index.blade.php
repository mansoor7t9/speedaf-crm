@extends('layouts.app')
@section('title', 'Email Notifications')
@section('content')

<style>
.em-kpi { background:#fff;border:1px solid #f1f5f9;border-radius:14px;padding:14px 16px;height:100%; }
.em-kpi-label { font-size:.7rem;font-weight:700;color:#64748b; }
.em-kpi-value { font-size:1.3rem;font-weight:800;color:#0f172a;margin-top:4px; }
.em-tabs { display:flex;gap:4px;border-bottom:1px solid #f1f5f9;padding:0 4px;margin-bottom:16px; }
.em-tab { padding:10px 16px;font-size:.8rem;font-weight:700;color:#94a3b8;cursor:pointer;border-bottom:2px solid transparent; }
.em-tab.active { color:#ff8300;border-color:#ff8300; }
.em-tabcontent { display:none; }
.em-tabcontent.active { display:block; }
.status-pill { font-size:.62rem;font-weight:700;padding:3px 10px;border-radius:20px;white-space:nowrap; }
.tpl-card { background:#fff;border:1px solid #f1f5f9;border-radius:14px;padding:20px;margin-bottom:16px; }
.ph-chip { display:inline-block;background:#f1f5f9;color:#475569;font-family:monospace;font-size:.72rem;padding:3px 8px;border-radius:6px;margin:2px;cursor:pointer; }
.ph-chip:hover { background:#fff7ed;color:#ff8300; }
.em-filter { font-size:.72rem;font-weight:600;color:#475569;background:#fff;border:1px solid #e2e8f0;border-radius:9px;padding:7px 10px; }
</style>

<div class="mb-3">
    <h1 class="page-title mb-0"><i class="bi bi-envelope-paper-fill me-2" style="color:#ff8300;"></i>Email Notifications</h1>
    <p class="page-subtitle mb-0">See every automatic customer email and control what gets sent</p>
</div>

<div class="row g-3 mb-3">
    @foreach([
        ['bi-envelope','Total Sent',$stats['total'],'#ff8300'],
        ['bi-check-circle-fill','Delivered',$stats['sent'],'#16a34a'],
        ['bi-x-circle-fill','Failed',$stats['failed'],'#ef4444'],
        ['bi-calendar-day','Sent Today',$stats['today'],'#0ea5e9'],
    ] as [$icon,$label,$val,$clr])
    <div class="col-6 col-md-3">
        <div class="em-kpi">
            <div class="d-flex align-items-center gap-2">
                <div style="width:32px;height:32px;border-radius:9px;background:{{ $clr }}1a;color:{{ $clr }};display:flex;align-items:center;justify-content:center;"><i class="bi {{ $icon }}"></i></div>
                <div class="em-kpi-label">{{ $label }}</div>
            </div>
            <div class="em-kpi-value">{{ number_format($val) }}</div>
        </div>
    </div>
    @endforeach
</div>

<div class="em-tabs">
    <span class="em-tab active" data-tab="log" onclick="switchEmTab(this)">Sent Log</span>
    <span class="em-tab" data-tab="templates" onclick="switchEmTab(this)">Templates &amp; On/Off</span>
</div>

{{-- ═══ SENT LOG ═══ --}}
<div class="em-tabcontent active" data-tabc="log">
    <form method="GET" class="card mb-3" style="border-radius:14px;padding:14px 16px;">
        <div class="d-flex gap-2 flex-wrap align-items-center">
            <input type="text" name="search" class="em-filter" placeholder="Search order # or email..." value="{{ request('search') }}" style="flex:1;min-width:180px;">
            <select name="status_key" class="em-filter">
                <option value="">All Statuses</option>
                @foreach(\App\Models\EmailTemplate::$statusLabels as $sv=>$sl)
                <option value="{{ $sv }}" {{ request('status_key')===$sv?'selected':'' }}>{{ $sl }}</option>
                @endforeach
            </select>
            <select name="result" class="em-filter">
                <option value="">All Results</option>
                <option value="sent" {{ request('result')==='sent'?'selected':'' }}>Delivered</option>
                <option value="failed" {{ request('result')==='failed'?'selected':'' }}>Failed</option>
            </select>
            <input type="date" name="date_from" class="em-filter" value="{{ request('date_from') }}">
            <input type="date" name="date_to" class="em-filter" value="{{ request('date_to') }}">
            <button class="btn btn-sm" style="background:#ff8300;color:#fff;border-radius:9px;font-weight:700;font-size:.74rem;"><i class="bi bi-funnel me-1"></i>Filter</button>
            <a href="{{ route('emails.index') }}" class="btn btn-sm" style="background:#f1f5f9;color:#475569;border-radius:9px;font-weight:700;font-size:.74rem;">Reset</a>
        </div>
    </form>

    <div class="card" style="border-radius:14px;overflow:hidden;">
        <div class="table-responsive">
            <table class="table table-sm mb-0">
                <thead>
                    <tr style="font-size:.62rem;color:#94a3b8;text-transform:uppercase;background:#f8fafc;">
                        <th class="px-3 py-2">Date &amp; Time</th><th>Order #</th><th>Sent To</th><th>Status Trigger</th><th>Subject</th><th>Result</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                    <tr style="font-size:.78rem;">
                        <td class="px-3 py-2" style="color:#64748b;">{{ $log->created_at->format('d M Y, h:i A') }}</td>
                        <td class="fw-700">{{ $log->order?->order_number ?? '—' }}</td>
                        <td>{{ $log->recipient }}</td>
                        <td><span class="status-pill" style="background:#fff7ed;color:#c2410c;">{{ $log->status_label }}</span></td>
                        <td style="max-width:220px;" class="text-truncate">{{ $log->subject }}</td>
                        <td>
                            @if($log->success)
                            <span class="status-pill" style="background:#d1fae5;color:#065f46;"><i class="bi bi-check-circle-fill me-1"></i>Delivered</span>
                            @else
                            <span class="status-pill" style="background:#fee2e2;color:#991b1b;" title="{{ $log->error_message }}"><i class="bi bi-x-circle-fill me-1"></i>Failed</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="text-center py-5" style="color:#94a3b8;">No emails sent yet</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($logs->hasPages())<div class="p-2">{{ $logs->links() }}</div>@endif
    </div>
</div>

{{-- ═══ TEMPLATES ═══ --}}
<div class="em-tabcontent" data-tabc="templates">
    @foreach($templates as $key => $tpl)
    <div class="tpl-card">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <div>
                <div style="font-size:.95rem;font-weight:800;color:#0f172a;">{{ \App\Models\EmailTemplate::$statusLabels[$key] }}</div>
                <div style="font-size:.74rem;color:#94a3b8;">Sent automatically when a sea shipment's status changes to this stage</div>
            </div>
            <form method="POST" action="{{ route('emails.toggle-template', $key) }}">
                @csrf
                <button type="submit" class="btn btn-sm" style="background:{{ $tpl->enabled ? '#d1fae5' : '#fee2e2' }};color:{{ $tpl->enabled ? '#065f46' : '#991b1b' }};border-radius:20px;font-weight:700;font-size:.76rem;padding:6px 16px;">
                    <i class="bi {{ $tpl->enabled ? 'bi-toggle-on' : 'bi-toggle-off' }} me-1"></i>{{ $tpl->enabled ? 'Enabled' : 'Disabled' }}
                </button>
            </form>
        </div>

        <form method="POST" action="{{ route('emails.update-template', $key) }}">
            @csrf
            <input type="hidden" name="enabled" value="{{ $tpl->enabled ? 1 : 0 }}">

            <div class="mb-3">
                <label class="form-label fw-600" style="font-size:.8rem;">Subject Line</label>
                <input type="text" name="subject" class="form-control" value="{{ $tpl->subject }}" required>
            </div>

            <div class="mb-3">
                <label class="form-label fw-600" style="font-size:.8rem;">Message (appears below the greeting, above the shipment details table)</label>
                <textarea name="intro_text" rows="3" class="form-control" required>{{ $tpl->intro_text }}</textarea>
            </div>

            <div class="mb-3">
                <label class="form-label fw-600" style="font-size:.76rem;color:#64748b;">Click to insert a placeholder:</label><br>
                @foreach(\App\Models\EmailTemplate::$placeholders as $ph => $desc)
                <span class="ph-chip" title="{{ $desc }}" onclick="insertPlaceholder(this, '{{ $key }}')">{{ $ph }}</span>
                @endforeach
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-sm" style="background:#ff8300;color:#fff;border-radius:9px;font-weight:700;font-size:.78rem;padding:8px 20px;"><i class="bi bi-check-lg me-1"></i>Save Template</button>
                <button type="submit" formaction="{{ route('emails.reset-template', $key) }}" class="btn btn-sm" style="background:#f1f5f9;color:#475569;border-radius:9px;font-weight:700;font-size:.78rem;padding:8px 20px;" onclick="return confirm('Reset to the default subject and message?')"><i class="bi bi-arrow-counterclockwise me-1"></i>Reset to Default</button>
            </div>
        </form>
    </div>
    @endforeach
</div>

@endsection

@push('scripts')
<script>
function switchEmTab(el) {
    document.querySelectorAll('.em-tab').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.em-tabcontent').forEach(c => c.classList.remove('active'));
    el.classList.add('active');
    document.querySelector('[data-tabc="'+el.dataset.tab+'"]').classList.add('active');
}
function insertPlaceholder(el, key) {
    const form = el.closest('.tpl-card').querySelector('form');
    const textarea = form.querySelector('textarea[name="intro_text"]');
    const start = textarea.selectionStart || textarea.value.length;
    const end = textarea.selectionEnd || textarea.value.length;
    const text = textarea.value;
    textarea.value = text.slice(0, start) + el.textContent + text.slice(end);
    textarea.focus();
}
</script>
@endpush
