@extends('layouts.app')
@section('title', $complaint->customer_name)
@section('content')

<style>
.sec-title { font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:1px;padding:12px 20px 8px;border-bottom:1px solid #f8fafc;display:flex;align-items:center;gap:6px; }
.sec-title i { color:#ff8300; }
.info-row { display:flex;justify-content:space-between;padding:9px 0;border-bottom:1px solid #f8fafc;font-size:.83rem; }
.info-row:last-child { border-bottom:none; }
</style>

<div class="page-header">
    <div>
        <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
            <h1 class="page-title mb-0">{{ $complaint->customer_name }}</h1>
            <span style="background:{{ $complaint->status_color }};color:#fff;padding:4px 12px;border-radius:6px;font-size:.78rem;font-weight:700;">{{ $complaint->status_label }}</span>
            <span style="background:#f1f5f9;color:#64748b;padding:4px 10px;border-radius:6px;font-size:.75rem;font-weight:700;">{{ $complaint->complaint_type_label }}</span>
        </div>
        <p class="page-subtitle">{{ $complaint->mobile }} &nbsp;·&nbsp; Received {{ $complaint->days_received }} {{ $complaint->days_received==1?'day':'days' }} ago</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        @if($nextStatus)
        @php $nextLabel = \App\Models\Complaint::$statuses[$nextStatus]['label'] ?? $nextStatus; $nextColor = \App\Models\Complaint::$statuses[$nextStatus]['color'] ?? '#ff8300'; @endphp
        <button onclick="triggerNext()" id="nextBtn"
            style="background:{{ $nextColor }};color:#fff;border:none;padding:7px 16px;border-radius:8px;font-weight:700;font-size:.82rem;cursor:pointer;box-shadow:0 2px 8px {{ $nextColor }}40;display:flex;align-items:center;gap:6px;">
            <i class="bi bi-arrow-right-circle-fill"></i>{{ $nextLabel }}
        </button>
        @endif
        <a href="https://wa.me/{{ preg_replace('/[^0-9]/','',$complaint->whatsapp ?: $complaint->mobile) }}" target="_blank" class="btn btn-sm" style="background:#25d366;color:#fff;"><i class="bi bi-whatsapp me-1"></i>WhatsApp</a>
        <a href="{{ route('complaints.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a>
    </div>
</div>

@if(!in_array($complaint->status, ['resolved','not_resolved']))
<div class="d-flex gap-2 mb-4">
    <button onclick="markStatus('not_resolved')" class="btn btn-sm" style="background:#fef2f2;color:#ef4444;border:1px solid #fecaca;font-size:.75rem;">
        <i class="bi bi-x-circle me-1"></i>Mark Not Resolved
    </button>
</div>
@endif

<div class="row g-3">
<div class="col-lg-7">

    {{-- Details --}}
    <div class="card mb-3" style="border-radius:14px;overflow:hidden;">
        <div class="sec-title"><i class="bi bi-person-vcard-fill"></i>Customer Details</div>
        <div style="padding:4px 20px;">
            <div class="info-row"><span style="color:#94a3b8;">Name</span><span class="fw-700">{{ $complaint->customer_name }}</span></div>
            <div class="info-row"><span style="color:#94a3b8;">Mobile</span><span class="fw-700">{{ $complaint->mobile }}</span></div>
            @if($complaint->whatsapp)<div class="info-row"><span style="color:#94a3b8;">WhatsApp</span><span class="fw-700" style="color:#25d366;">{{ $complaint->whatsapp }}</span></div>@endif
            @if($complaint->tracking_number)<div class="info-row"><span style="color:#94a3b8;">Tracking #</span><span class="fw-700"><code>{{ $complaint->tracking_number }}</code></span></div>@endif
            @if($complaint->platform_name)<div class="info-row"><span style="color:#94a3b8;">Platform</span><span class="fw-700">{{ $complaint->platform_name }}</span></div>@endif
            @if($complaint->branch)<div class="info-row"><span style="color:#94a3b8;">Branch</span><span class="fw-700">{{ $complaint->branch->name }}</span></div>@endif
        </div>
    </div>

    {{-- Issue --}}
    <div class="card mb-3" style="border-radius:14px;overflow:hidden;">
        <div class="sec-title"><i class="bi bi-exclamation-triangle-fill"></i>Issue Description</div>
        <div style="padding:16px 20px;font-size:.85rem;color:#334155;line-height:1.6;">{{ $complaint->issue_description }}</div>
    </div>

    {{-- Resolution --}}
    <div class="card mb-3" style="border-radius:14px;overflow:hidden;">
        <div class="sec-title"><i class="bi bi-check-circle-fill"></i>Resolution Notes</div>
        <div style="padding:16px 20px;">
            <form onsubmit="saveResolution(event)">
                <textarea id="resolutionInput" class="form-control mb-2" rows="3" placeholder="How was this resolved / next steps...">{{ $complaint->resolution_notes }}</textarea>
                <button type="submit" class="btn btn-crm btn-sm">Save Notes</button>
            </form>
        </div>
    </div>

    {{-- Timeline --}}
    <div class="card" style="border-radius:14px;overflow:hidden;">
        <div class="sec-title"><i class="bi bi-clock-history"></i>Activity Timeline</div>
        <div style="padding:16px 20px;">
        @forelse($complaint->history as $h)
        @php $isCurrent = $loop->first; @endphp
        <div style="display:flex;gap:14px;{{ !$loop->last?'margin-bottom:16px;':'' }}">
            <div style="display:flex;flex-direction:column;align-items:center;flex-shrink:0;">
                <div style="width:{{ $isCurrent?'14px':'10px' }};height:{{ $isCurrent?'14px':'10px' }};border-radius:50%;
                    background:{{ $isCurrent?'#ff8300':'#cbd5e1' }};
                    {{ $isCurrent?'box-shadow:0 0 0 3px rgba(255,131,0,.2);margin-top:1px;':'margin-top:3px;' }}
                    flex-shrink:0;"></div>
                @if(!$loop->last)<div style="width:2px;flex:1;background:#f1f5f9;margin:4px 0;min-height:16px;"></div>@endif
            </div>
            <div style="flex:1;margin-bottom:4px;">
                <div style="font-weight:{{ $isCurrent?700:600 }};font-size:.8rem;color:{{ $isCurrent?'#ff8300':'#475569' }};">
                    {{ \App\Models\Complaint::$statuses[$h->new_status]['label'] ?? ucwords(str_replace('_',' ',$h->new_status??'')) }}
                </div>
                @if($h->notes)<div style="font-size:.72rem;color:#94a3b8;margin-top:1px;">{{ $h->notes }}</div>@endif
                <div style="font-size:.68rem;color:#cbd5e1;margin-top:2px;">{{ $h->created_at->format('d M Y, H:i') }}{{ $h->changedBy ? ' · '.$h->changedBy->name : '' }}</div>
            </div>
        </div>
        @empty
        <div style="text-align:center;padding:20px;color:#94a3b8;font-size:.83rem;">No history yet</div>
        @endforelse
        </div>
    </div>

</div>

{{-- Sidebar --}}
<div class="col-lg-5">
    <div class="card" style="border-radius:14px;overflow:hidden;">
        <div class="sec-title"><i class="bi bi-person-badge-fill"></i>CS Agent</div>
        <div style="padding:16px 20px;">
            @if($complaint->assignedTo)
            <div style="display:flex;align-items:center;gap:12px;margin-bottom:14px;">
                <div style="width:42px;height:42px;border-radius:12px;background:linear-gradient(135deg,#ff8300,#ffb347);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                    <span style="font-weight:800;color:#fff;font-size:.9rem;">{{ strtoupper(substr($complaint->assignedTo->name,0,2)) }}</span>
                </div>
                <div>
                    <div style="font-weight:800;font-size:.9rem;color:#0f172a;">{{ $complaint->assignedTo->name }}</div>
                    <div style="font-size:.72rem;color:#94a3b8;">{{ ucfirst(str_replace('_',' ',$complaint->assignedTo->role)) }}</div>
                </div>
            </div>
            @else
            <div style="text-align:center;padding:16px;color:#cbd5e1;font-size:.85rem;">Not assigned yet</div>
            @endif

            <label class="form-label fw-600" style="font-size:.78rem;">Reassign To</label>
            <select id="assignSelect" class="form-select" onchange="changeAssignee()">
                <option value="">Unassigned</option>
                @foreach($csAgents as $agent)
                <option value="{{ $agent->id }}" {{ $complaint->assigned_to==$agent->id?'selected':'' }}>{{ $agent->name }}</option>
                @endforeach
            </select>
        </div>
    </div>
</div>
</div>

@endsection

@push('scripts')
<script>
const complaintId = {{ $complaint->id }};
const nextStatus = {{ $nextStatus ? "'".$nextStatus."'" : 'null' }};

function triggerNext() {
    if (nextStatus === 'resolved') {
        const notes = prompt('Resolution notes (optional):');
        doUpdate('resolved', { resolution_notes: notes || '', notes: 'Complaint resolved' });
    } else {
        doUpdate(nextStatus, {});
    }
}

function markStatus(status) {
    if (!confirm('Mark this complaint as '+status.replace('_',' ')+'?')) return;
    doUpdate(status, { notes: 'Marked as '+status.replace('_',' ') });
}

function doUpdate(status, extra) {
    $.ajax({
        url: '/complaints/'+complaintId+'/status', method: 'PATCH',
        data: Object.assign({ status: status }, extra),
        success: function() { location.reload(); },
        error: function() { alert('Failed to update!'); }
    });
}

function changeAssignee() {
    const empId = document.getElementById('assignSelect').value;
    $.ajax({
        url: '/complaints/'+complaintId+'/status', method: 'PATCH',
        data: { status: '{{ $complaint->status }}', assigned_to: empId, notes: 'Reassigned' },
        success: function() { location.reload(); },
        error: function() { alert('Failed to reassign!'); }
    });
}

function saveResolution(e) {
    e.preventDefault();
    const val = document.getElementById('resolutionInput').value;
    $.ajax({
        url: '/complaints/'+complaintId+'/status', method: 'PATCH',
        data: { status: '{{ $complaint->status }}', resolution_notes: val, notes: 'Resolution notes updated' },
        success: function() { alert('Saved!'); },
        error: function() { alert('Failed to save!'); }
    });
}
</script>
@endpush
