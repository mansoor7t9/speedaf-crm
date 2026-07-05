@extends('layouts.app')
@section('title', $query->customer_name)
@section('content')

<style>
.sec-title { font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:1px;padding:12px 20px 8px;border-bottom:1px solid #f8fafc;display:flex;align-items:center;gap:6px; }
.sec-title i { color:#ff8300; }
.info-row { display:flex;justify-content:space-between;padding:9px 0;border-bottom:1px solid #f8fafc;font-size:.83rem; }
.info-row:last-child { border-bottom:none; }
</style>

@php
$nextLabel = $nextStatus ? (\App\Models\Query::$statuses[$nextStatus]['label'] ?? $nextStatus) : null;
$nextColor = $nextStatus ? (\App\Models\Query::$statuses[$nextStatus]['color'] ?? '#ff8300') : '#ff8300';
@endphp

<div class="page-header">
    <div>
        <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
            <h1 class="page-title mb-0">{{ $query->customer_name }}</h1>
            <span style="background:{{ $query->status_color }};color:#fff;padding:4px 12px;border-radius:6px;font-size:.78rem;font-weight:700;">{{ $query->status_label }}</span>
            <span style="background:{{ $query->type==='air'?'rgba(255,131,0,.1)':'rgba(14,165,233,.1)' }};color:{{ $query->type==='air'?'#ff8300':'#0ea5e9' }};padding:4px 10px;border-radius:6px;font-size:.75rem;font-weight:700;">
                <i class="bi bi-{{ $query->type==='air'?'airplane-fill':'water' }} me-1"></i>{{ strtoupper($query->type) }}
            </span>
        </div>
        <p class="page-subtitle">{{ $query->mobile }} &nbsp;·&nbsp; {{ $query->city ?? 'No city' }} &nbsp;·&nbsp; Received {{ $query->days_received }} {{ $query->days_received==1?'day':'days' }} ago</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        @if($nextStatus)
        <button onclick="triggerNext()" id="nextStatusBtn"
            style="background:{{ $nextColor }};color:#fff;border:none;padding:7px 16px;border-radius:8px;font-weight:700;font-size:.82rem;cursor:pointer;box-shadow:0 2px 8px {{ $nextColor }}40;display:flex;align-items:center;gap:6px;">
            <i class="bi bi-arrow-right-circle-fill"></i>{{ $nextLabel }}
        </button>
        @endif
        <a href="https://wa.me/{{ preg_replace('/[^0-9]/','',$query->whatsapp ?: $query->mobile) }}" target="_blank" class="btn btn-sm" style="background:#25d366;color:#fff;"><i class="bi bi-whatsapp me-1"></i>WhatsApp</a>
        <a href="{{ route('queries.index', $query->type) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a>
    </div>
</div>

{{-- Quick mark Not Serious / Not Responding --}}
@if(!in_array($query->status, ['converted','not_serious','not_responding']))
<div class="d-flex gap-2 mb-4">
    <button onclick="markStatus('not_serious')" class="btn btn-sm" style="background:#fff7ed;color:#f97316;border:1px solid #fed7aa;font-size:.75rem;">
        <i class="bi bi-emoji-neutral me-1"></i>Mark Not Serious
    </button>
    <button onclick="markStatus('not_responding')" class="btn btn-sm" style="background:#fef2f2;color:#ef4444;border:1px solid #fecaca;font-size:.75rem;">
        <i class="bi bi-x-circle me-1"></i>Mark Not Responding
    </button>
</div>
@endif

<div class="row g-3">
<div class="col-lg-7">

    {{-- Details --}}
    <div class="card mb-3" style="border-radius:14px;overflow:hidden;">
        <div class="sec-title"><i class="bi bi-person-vcard-fill"></i>Customer Details</div>
        <div style="padding:4px 20px;">
            <div class="info-row"><span style="color:#94a3b8;">Name</span><span class="fw-700">{{ $query->customer_name }}</span></div>
            <div class="info-row"><span style="color:#94a3b8;">Mobile</span><span class="fw-700">{{ $query->mobile }}</span></div>
            @if($query->whatsapp)<div class="info-row"><span style="color:#94a3b8;">WhatsApp</span><span class="fw-700" style="color:#25d366;">{{ $query->whatsapp }}</span></div>@endif
            @if($query->city)<div class="info-row"><span style="color:#94a3b8;">City</span><span class="fw-700">{{ $query->city }}</span></div>@endif
            @if($query->company_name)<div class="info-row"><span style="color:#94a3b8;">Company</span><span class="fw-700">{{ $query->company_name }}</span></div>@endif
            @if($query->email)<div class="info-row"><span style="color:#94a3b8;">Email</span><span class="fw-700">{{ $query->email }}</span></div>@endif
            <div class="info-row"><span style="color:#94a3b8;">Source</span><span class="fw-700">{{ $query->source_label }}</span></div>
            @if($query->is_first_time)
            <div class="info-row"><span style="color:#94a3b8;">First Time Importer</span><span class="fw-700" style="color:#10b981;"><i class="bi bi-check-circle-fill me-1"></i>Yes</span></div>
            @endif
            @if($query->lead_date)
            <div class="info-row"><span style="color:#94a3b8;">Lead Date (Meta)</span><span class="fw-700">{{ \Carbon\Carbon::parse($query->lead_date)->format('d M Y, H:i') }}</span></div>
            @endif
            @if($query->external_lead_id)
            <div class="info-row"><span style="color:#94a3b8;">Lead ID</span><span class="fw-700"><code style="font-size:.7rem;">{{ $query->external_lead_id }}</code></span></div>
            @endif
        </div>
    </div>

    {{-- Shipment Estimates --}}
    @if($query->expected_cbm || $query->expected_weight)
    <div class="card mb-3" style="border-radius:14px;overflow:hidden;">
        <div class="sec-title"><i class="bi bi-box-seam-fill"></i>Shipment Estimates</div>
        <div style="padding:4px 20px;">
            @if($query->expected_cbm)<div class="info-row"><span style="color:#94a3b8;">Expected CBM</span><span class="fw-700" style="color:#0ea5e9;">{{ number_format($query->expected_cbm,3) }}</span></div>@endif
            @if($query->expected_weight_range)
            <div class="info-row"><span style="color:#94a3b8;">Expected Weight</span><span class="fw-700" style="color:#ff8300;">{{ $query->expected_weight_range }}</span></div>
            @elseif($query->expected_weight)
            <div class="info-row"><span style="color:#94a3b8;">Expected Weight</span><span class="fw-700" style="color:#ff8300;">{{ number_format($query->expected_weight,2) }} kg</span></div>
            @endif
        </div>
    </div>
    @endif

    {{-- Message --}}
    @if($query->message)
    <div class="card mb-3" style="border-radius:14px;overflow:hidden;">
        <div class="sec-title"><i class="bi bi-chat-left-text-fill"></i>Customer Message</div>
        <div style="padding:16px 20px;font-size:.85rem;color:#334155;line-height:1.6;">{{ $query->message }}</div>
    </div>
    @endif

    {{-- Final Response --}}
    <div class="card mb-3" style="border-radius:14px;overflow:hidden;">
        <div class="sec-title"><i class="bi bi-chat-square-dots-fill"></i>Final Response / Outcome</div>
        <div style="padding:16px 20px;">
            <form onsubmit="saveFinalResponse(event)">
                <textarea id="finalResponseInput" class="form-control mb-2" rows="3" placeholder="Final outcome — what was decided...">{{ $query->final_response }}</textarea>
                <button type="submit" class="btn btn-crm btn-sm">Save Response</button>
            </form>
        </div>
    </div>

    {{-- Timeline --}}
    <div class="card" style="border-radius:14px;overflow:hidden;">
        <div class="sec-title"><i class="bi bi-clock-history"></i>Activity Timeline</div>
        <div style="padding:16px 20px;">
        @forelse($query->history as $h)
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
                    {{ \App\Models\Query::$statuses[$h->new_status]['label'] ?? ucwords(str_replace('_',' ',$h->new_status ?? '')) }}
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
    <div class="card mb-3" style="border-radius:14px;overflow:hidden;">
        <div class="sec-title"><i class="bi bi-person-badge-fill"></i>Chat Person</div>
        <div style="padding:16px 20px;">
            @if($query->assignedTo)
            <div style="display:flex;align-items:center;gap:12px;margin-bottom:14px;">
                <div style="width:42px;height:42px;border-radius:12px;background:linear-gradient(135deg,#ff8300,#ffb347);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                    <span style="font-weight:800;color:#fff;font-size:.9rem;">{{ strtoupper(substr($query->assignedTo->name,0,2)) }}</span>
                </div>
                <div>
                    <div style="font-weight:800;font-size:.9rem;color:#0f172a;">{{ $query->assignedTo->name }}</div>
                    <div style="font-size:.72rem;color:#94a3b8;">{{ ucfirst($query->assignedTo->role) }}@if($query->days_assigned !== null) · {{ $query->days_assigned }} {{ $query->days_assigned==1?'day':'days' }} ago @endif</div>
                </div>
            </div>
            @else
            <div style="text-align:center;padding:16px;color:#cbd5e1;font-size:.85rem;">Not assigned yet</div>
            @endif

            <label class="form-label fw-600" style="font-size:.78rem;">Reassign To</label>
            <select id="assignSelect" class="form-select" onchange="changeAssignee()">
                <option value="">Unassigned</option>
                @foreach($employees as $emp)
                <option value="{{ $emp->id }}" {{ $query->assigned_to==$emp->id?'selected':'' }}>{{ $emp->name }}</option>
                @endforeach
            </select>
        </div>
    </div>

    @if($query->costing_rate || $query->given_rate)
    <div class="card" style="border-radius:14px;overflow:hidden;">
        <div class="sec-title"><i class="bi bi-tags-fill"></i>Rates</div>
        <div style="padding:4px 20px;">
            @if($query->costing_rate)<div class="info-row"><span style="color:#94a3b8;">Costing Rate</span><span class="fw-700" style="color:#8b5cf6;">PKR {{ number_format($query->costing_rate) }}</span></div>@endif
            @if($query->given_rate)<div class="info-row"><span style="color:#94a3b8;">Given to Client</span><span class="fw-700" style="color:#0891b2;">PKR {{ number_format($query->given_rate) }}</span></div>@endif
        </div>
    </div>
    @endif
</div>
</div>

{{-- Rates Received Modal --}}
<div class="modal fade" id="costingRateModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:380px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header border-0 px-4 pt-4 pb-2" style="background:#f5f3ff;border-radius:16px 16px 0 0;">
                <h6 class="modal-title fw-700">Rate Received from Costing</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4 py-3">
                <label class="form-label fw-600" style="font-size:.82rem;">Costing Rate (PKR) *</label>
                <input type="number" id="costingRateInput" class="form-control" placeholder="e.g. 500" step="0.01">
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-sm fw-600" style="background:#6366f1;color:#fff;" onclick="confirmCostingRate()">Save</button>
            </div>
        </div>
    </div>
</div>

{{-- Rates Given Modal --}}
<div class="modal fade" id="givenRateModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:380px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header border-0 px-4 pt-4 pb-2" style="background:#ecfeff;border-radius:16px 16px 0 0;">
                <h6 class="modal-title fw-700">Rate Given to Client</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4 py-3">
                <div style="background:#f5f3ff;padding:10px 14px;border-radius:8px;margin-bottom:14px;">
                    <div style="font-size:.7rem;color:#8b5cf6;font-weight:700;">Costing Rate</div>
                    <div style="font-size:1.1rem;font-weight:800;color:#8b5cf6;">PKR {{ number_format($query->costing_rate ?? 0) }}</div>
                </div>
                <label class="form-label fw-600" style="font-size:.82rem;">Rate Given to Client (PKR) *</label>
                <input type="number" id="givenRateInput" class="form-control" placeholder="e.g. 550" step="0.01">
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-sm fw-600" style="background:#0891b2;color:#fff;" onclick="confirmGivenRate()">Save</button>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
const queryId = {{ $query->id }};
const nextStatus = {{ $nextStatus ? "'".$nextStatus."'" : 'null' }};

function triggerNext() {
    if (nextStatus === 'rates_received') {
        document.getElementById('costingRateInput').value = '{{ $query->costing_rate }}' || '';
        new bootstrap.Modal(document.getElementById('costingRateModal')).show();
    } else if (nextStatus === 'rates_given') {
        document.getElementById('givenRateInput').value = '{{ $query->given_rate }}' || '';
        new bootstrap.Modal(document.getElementById('givenRateModal')).show();
    } else {
        doStatusUpdate(nextStatus, {});
    }
}

function confirmCostingRate() {
    const rate = document.getElementById('costingRateInput').value;
    if (!rate || rate <= 0) { alert('Costing rate enter karo!'); return; }
    bootstrap.Modal.getInstance(document.getElementById('costingRateModal'))?.hide();
    doStatusUpdate('rates_received', { costing_rate: rate, notes: 'Costing rate received: PKR '+rate });
}

function confirmGivenRate() {
    const rate = document.getElementById('givenRateInput').value;
    if (!rate || rate <= 0) { alert('Given rate enter karo!'); return; }
    bootstrap.Modal.getInstance(document.getElementById('givenRateModal'))?.hide();
    doStatusUpdate('rates_given', { given_rate: rate, notes: 'Rate given to client: PKR '+rate });
}

function markStatus(status) {
    if (!confirm('Mark this query as '+status.replace('_',' ')+'?')) return;
    doStatusUpdate(status, { notes: 'Marked as '+status.replace('_',' ') });
}

function doStatusUpdate(status, extra) {
    $.ajax({
        url: '/queries/'+queryId+'/status', method: 'PATCH',
        data: Object.assign({ status: status }, extra),
        success: function() { location.reload(); },
        error: function() { alert('Failed to update!'); }
    });
}

function changeAssignee() {
    const empId = document.getElementById('assignSelect').value;
    $.ajax({
        url: '/queries/'+queryId+'/status', method: 'PATCH',
        data: { status: '{{ $query->status }}', assigned_to: empId, notes: 'Reassigned' },
        success: function() { location.reload(); },
        error: function() { alert('Failed to reassign!'); }
    });
}

function saveFinalResponse(e) {
    e.preventDefault();
    const val = document.getElementById('finalResponseInput').value;
    $.ajax({
        url: '/queries/'+queryId+'/status', method: 'PATCH',
        data: { status: '{{ $query->status }}', final_response: val, notes: 'Final response updated' },
        success: function() { alert('Saved!'); },
        error: function() { alert('Failed to save!'); }
    });
}
</script>
@endpush
