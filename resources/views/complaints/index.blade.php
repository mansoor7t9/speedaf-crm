@extends('layouts.app')
@section('title','Customer Service — Complaints')
@section('content')

<style>
.c-row { background:#fff;border-radius:12px;margin-bottom:8px;overflow:hidden;box-shadow:0 1px 4px rgba(0,0,0,.05);border:1px solid #f1f5f9; }
.timer-badge { font-size:.65rem;font-weight:700;padding:2px 8px;border-radius:4px;display:inline-flex;align-items:center;gap:4px; }
</style>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="bi bi-headset me-2" style="color:#ff8300;"></i>Customer Service — Complaints</h1>
        <p class="page-subtitle">All branches — centralized complaint management</p>
    </div>
    <div class="d-flex gap-2">
        <div class="dropdown">
            <button class="btn btn-outline-secondary btn-sm dropdown-toggle" data-bs-toggle="dropdown">
                <i class="bi bi-download me-1"></i>Export
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="{{ route('export.complaints.pdf') }}?{{ request()->getQueryString() }}"><i class="bi bi-file-pdf me-2" style="color:#ef4444;"></i>PDF</a></li>
                <li><a class="dropdown-item" href="{{ route('export.complaints.excel') }}?{{ request()->getQueryString() }}"><i class="bi bi-file-excel me-2" style="color:#10b981;"></i>Excel</a></li>
            </ul>
        </div>
        <a href="{{ route('complaints.create') }}" class="btn btn-crm btn-sm">
            <i class="bi bi-plus me-1"></i>New Complaint
        </a>
    </div>
</div>

@if(session('success'))
<div class="alert alert-success">{{ session('success') }}</div>
@endif

{{-- Status Pills --}}
<div class="d-flex gap-2 mb-4 overflow-auto pb-1">
    @php $isAll = !request('status'); @endphp
    <a href="{{ route('complaints.index') }}"
       style="display:inline-flex;flex-direction:column;align-items:center;padding:10px 14px;border-radius:10px;text-decoration:none;min-width:80px;flex:1;
       background:{{ $isAll ? '#0f172a' : '#f8fafc' }};border:1.5px solid {{ $isAll ? '#0f172a' : 'transparent' }};">
        <span style="font-size:1.3rem;font-weight:800;color:{{ $isAll ? '#fff' : '#0f172a' }};line-height:1;">{{ $stats['total'] }}</span>
        <span style="font-size:.6rem;font-weight:700;color:{{ $isAll ? 'rgba(255,255,255,.7)' : '#94a3b8' }};text-transform:uppercase;margin-top:3px;">All</span>
    </a>
    @foreach(\App\Models\Complaint::$statuses as $key => $info)
    @php $isActive = request('status')===$key; $count = $stats[$key] ?? 0; @endphp
    <a href="{{ route('complaints.index') }}?status={{ $key }}"
       style="display:inline-flex;flex-direction:column;align-items:center;padding:10px 10px;border-radius:10px;text-decoration:none;min-width:80px;flex:1;
       background:{{ $isActive ? $info['color'] : ($count>0 ? $info['color'].'15' : '#f8fafc') }};
       border:1.5px solid {{ $isActive ? $info['color'] : 'transparent' }};
       box-shadow:{{ $isActive ? '0 3px 10px '.$info['color'].'40' : 'none' }};">
        <span style="font-size:1.3rem;font-weight:800;color:{{ $isActive ? '#fff' : ($count>0 ? $info['color'] : '#cbd5e1') }};line-height:1;">{{ $count }}</span>
        <span style="font-size:.6rem;font-weight:700;color:{{ $isActive ? 'rgba(255,255,255,.85)' : '#94a3b8' }};text-transform:uppercase;margin-top:3px;">{{ $info['label'] }}</span>
    </a>
    @endforeach
</div>

{{-- Filters --}}
<div class="card mb-3 p-3">
    <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
        <div class="input-group" style="width:220px;">
            <span class="input-group-text border-end-0 bg-white" style="height:34px;"><i class="bi bi-search" style="font-size:.75rem;color:#94a3b8;"></i></span>
            <input type="text" name="search" class="form-control border-start-0" placeholder="Name, mobile, tracking..." value="{{ request('search') }}" style="height:34px;font-size:.78rem;">
        </div>
        <select name="complaint_type" class="form-select" style="width:180px;height:34px;font-size:.78rem;">
            <option value="">All Types</option>
            @foreach(\App\Models\Complaint::$complaintTypes as $k=>$v)
            <option value="{{ $k }}" {{ request('complaint_type')===$k?'selected':'' }}>{{ $v }}</option>
            @endforeach
        </select>
        <select name="assigned_to" class="form-select" style="width:160px;height:34px;font-size:.78rem;">
            <option value="">All CS Agents</option>
            @foreach($csAgents as $agent)
            <option value="{{ $agent->id }}" {{ request('assigned_to')==$agent->id?'selected':'' }}>{{ $agent->name }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-crm" style="height:34px;font-size:.78rem;">Filter</button>
        <a href="{{ route('complaints.index') }}" class="btn btn-outline-secondary" style="height:34px;font-size:.78rem;display:flex;align-items:center;"><i class="bi bi-x"></i></a>
    </form>
</div>

{{-- List --}}
@forelse($complaints as $c)
<div class="c-row" id="c-row-{{ $c->id }}" style="{{ $c->is_priority ? 'border:1.5px solid #ef4444;' : '' }}">
    <div style="display:flex;">
        <div style="width:4px;background:{{ $c->is_priority ? '#ef4444' : $c->status_color }};flex-shrink:0;"></div>
        <div style="flex:1;padding:12px 16px;">

            <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;flex-wrap:wrap;">
                @if($c->is_priority)
                <span style="font-size:.65rem;font-weight:700;padding:2px 7px;border-radius:4px;background:#ef4444;color:#fff;"><i class="bi bi-exclamation-triangle-fill me-1"></i>PRIORITY</span>
                @endif
                <span style="font-weight:800;font-size:.88rem;color:#0f172a;">{{ $c->customer_name }}</span>
                <span style="font-size:.7rem;font-weight:700;padding:3px 9px;border-radius:5px;background:{{ $c->status_color }};color:#fff;">{{ $c->status_label }}</span>
                <span style="font-size:.65rem;font-weight:700;padding:2px 7px;border-radius:4px;background:#f1f5f9;color:#64748b;">{{ $c->complaint_type_label }}</span>
                @if($c->platform_name)
                <span style="font-size:.65rem;font-weight:700;padding:2px 7px;border-radius:4px;background:rgba(139,92,246,.1);color:#8b5cf6;">{{ $c->platform_name }}</span>
                @endif
                @if($c->branch)
                <span style="font-size:.65rem;font-weight:700;padding:2px 7px;border-radius:4px;background:rgba(99,102,241,.1);color:#6366f1;">
                    <i class="bi bi-geo-alt-fill me-1"></i>{{ $c->branch->name }}
                </span>
                @endif

                <div style="margin-left:auto;display:flex;gap:5px;">
                    @php
                    $nextSt = \App\Http\Controllers\ComplaintController::nextStatus($c->status);
                    $nextLbl = $nextSt ? (\App\Models\Complaint::$statuses[$nextSt]['label'] ?? $nextSt) : null;
                    @endphp
                    @if($nextSt)
                    <button onclick="triggerNext({{ $c->id }},'{{ $nextSt }}')"
                            style="background:#ff8300;color:#fff;border:none;padding:6px 14px;border-radius:6px;font-size:.72rem;font-weight:700;cursor:pointer;white-space:nowrap;box-shadow:0 2px 6px rgba(255,131,0,.35);">
                        <i class="bi bi-arrow-right-circle me-1"></i>{{ $nextLbl }}
                    </button>
                    @endif
                    <a href="https://wa.me/{{ preg_replace('/[^0-9]/','',$c->whatsapp ?: $c->mobile) }}" target="_blank" class="btn btn-sm py-0 px-2" style="font-size:.75rem;height:26px;display:flex;align-items:center;background:#25d366;color:#fff;border:none;" title="WhatsApp"><i class="bi bi-whatsapp"></i></a>
                    <a href="{{ route('complaints.show', $c) }}" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size:.75rem;height:26px;display:flex;align-items:center;"><i class="bi bi-eye"></i></a>
                    <button onclick="delComplaint({{ $c->id }})" style="width:26px;height:26px;border-radius:6px;border:1px solid rgba(239,68,68,.3);background:rgba(239,68,68,.06);color:#ef4444;cursor:pointer;"><i class="bi bi-trash3"></i></button>
                </div>
            </div>

            {{-- Timeline Badges --}}
            <div style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:10px;">
                <span class="timer-badge" style="background:rgba(148,163,184,.12);color:#64748b;">
                    <i class="bi bi-inbox"></i>Received {{ $c->days_received }} {{ $c->days_received==1?'day':'days' }} ago
                </span>
                @if($c->assignedTo)
                <span class="timer-badge" style="background:rgba(14,165,233,.12);color:#0ea5e9;">
                    <i class="bi bi-person-check"></i>Assigned to {{ $c->assignedTo->name }} — {{ $c->days_assigned }} {{ $c->days_assigned==1?'day':'days' }} ago
                </span>
                @endif
                @if($c->status === 'in_conversation')
                <span class="timer-badge" style="background:rgba(245,158,11,.12);color:#d97706;">
                    <i class="bi bi-chat-dots"></i>In Conversation for {{ $c->days_in_status }} {{ $c->days_in_status==1?'day':'days' }}
                </span>
                @endif
            </div>

            <div style="display:flex;flex-wrap:wrap;gap:16px;align-items:center;">
                <div style="min-width:120px;">
                    <div style="font-size:.65rem;color:#94a3b8;font-weight:600;text-transform:uppercase;">Contact</div>
                    <div style="font-size:.78rem;font-weight:600;color:#0f172a;"><i class="bi bi-phone me-1"></i>{{ $c->mobile }}</div>
                    @if($c->tracking_number)
                    <code style="font-size:.7rem;background:#fff7ed;color:#ff8300;padding:1px 6px;border-radius:3px;">{{ $c->tracking_number }}</code>
                    @endif
                </div>
                <div style="flex:1;min-width:200px;">
                    <div style="font-size:.65rem;color:#94a3b8;font-weight:600;text-transform:uppercase;">Issue</div>
                    <div style="font-size:.78rem;color:#334155;">{{ \Illuminate\Support\Str::limit($c->issue_description, 70) }}</div>
                </div>
                <div style="text-align:right;flex-shrink:0;">
                    <div style="font-size:.68rem;color:#cbd5e1;">{{ $c->created_at->format('d M Y') }}</div>
                </div>
            </div>

        </div>
    </div>
</div>
@empty
<div class="card text-center py-5">
    <i class="bi bi-headset" style="font-size:2.5rem;color:#e2e8f0;display:block;margin-bottom:10px;"></i>
    <div style="color:#94a3b8;font-size:.88rem;">No complaints found</div>
    <div class="mt-3"><a href="{{ route('complaints.create') }}" class="btn btn-crm btn-sm">Register First Complaint</a></div>
</div>
@endforelse

@if($complaints->hasPages())
<div class="mt-3">{{ $complaints->withQueryString()->links('pagination::bootstrap-5') }}</div>
@endif

{{-- Assign Modal --}}
<div class="modal fade" id="assignModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:380px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header border-0 px-4 pt-4 pb-2" style="background:#fff7ed;border-radius:16px 16px 0 0;">
                <h6 class="modal-title fw-700">Assign to CS Agent</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4 py-3">
                <label class="form-label fw-600" style="font-size:.82rem;">Select Agent *</label>
                <select id="assignInput" class="form-select">
                    <option value="">Select agent</option>
                    @foreach($csAgents as $agent)
                    <option value="{{ $agent->id }}">{{ $agent->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-crm btn-sm fw-600" onclick="confirmAssign()">Assign</button>
            </div>
        </div>
    </div>
</div>

{{-- Resolve Modal --}}
<div class="modal fade" id="resolveModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:420px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header border-0 px-4 pt-4 pb-2" style="background:#f0fdf4;border-radius:16px 16px 0 0;">
                <h6 class="modal-title fw-700">Mark as Resolved</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4 py-3">
                <label class="form-label fw-600" style="font-size:.82rem;">Resolution Notes</label>
                <textarea id="resolveNotesInput" class="form-control" rows="3" placeholder="How was this resolved?"></textarea>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-sm fw-600" style="background:#10b981;color:#fff;" onclick="confirmResolve()">Mark Resolved</button>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
let activeId = null;

function triggerNext(id, status) {
    activeId = id;
    if (status === 'assigned') {
        new bootstrap.Modal(document.getElementById('assignModal')).show();
    } else if (status === 'resolved') {
        new bootstrap.Modal(document.getElementById('resolveModal')).show();
    } else {
        doUpdate(id, status, {});
    }
}

function confirmAssign() {
    const empId = document.getElementById('assignInput').value;
    if (!empId) { alert('Agent select karo!'); return; }
    bootstrap.Modal.getInstance(document.getElementById('assignModal'))?.hide();
    doUpdate(activeId, 'assigned', { assigned_to: empId, notes: 'Assigned to CS agent' });
}

function confirmResolve() {
    const notes = document.getElementById('resolveNotesInput').value;
    bootstrap.Modal.getInstance(document.getElementById('resolveModal'))?.hide();
    doUpdate(activeId, 'resolved', { resolution_notes: notes, notes: 'Complaint resolved' });
}

function doUpdate(id, status, extra) {
    $.ajax({
        url: '/complaints/'+id+'/status', method: 'PATCH',
        data: Object.assign({ status: status }, extra),
        success: function() { location.reload(); },
        error: function() { alert('Failed to update!'); }
    });
}

function delComplaint(id) {
    if (!confirm('Delete this complaint?')) return;
    $.ajax({
        url: '/complaints/' + id,
        method: 'DELETE',
        success: function() { location.reload(); },
        error: function() { alert('Failed to delete!'); }
    });
}
</script>
@endpush
