@extends('layouts.app')
@section('title', $query->customer_name)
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
            <h1 class="page-title mb-0">{{ $query->customer_name }}</h1>
            <span style="background:{{ $query->status_color }};color:#fff;padding:4px 12px;border-radius:6px;font-size:.78rem;font-weight:700;">{{ $query->status_label }}</span>
            <span style="background:{{ $query->type==='air'?'rgba(255,131,0,.1)':'rgba(14,165,233,.1)' }};color:{{ $query->type==='air'?'#ff8300':'#0ea5e9' }};padding:4px 10px;border-radius:6px;font-size:.75rem;font-weight:700;">
                <i class="bi bi-{{ $query->type==='air'?'airplane-fill':'water' }} me-1"></i>{{ strtoupper($query->type) }}
            </span>
        </div>
        <p class="page-subtitle">{{ $query->mobile }} &nbsp;·&nbsp; {{ $query->created_at->format('d M Y') }}</p>
    </div>
    <a href="{{ route('queries.index', $query->type) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

{{-- Status Pipeline --}}
<div class="card mb-4" style="border-radius:14px;overflow:hidden;">
    <div class="sec-title"><i class="bi bi-signpost-split-fill"></i>Status</div>
    <div style="padding:16px 20px;display:flex;gap:8px;flex-wrap:wrap;">
        @foreach(\App\Models\Query::$statuses as $key => $info)
        @php $isCurrent = $query->status === $key; @endphp
        <button onclick="changeStatus('{{ $key }}')"
            style="padding:8px 16px;border-radius:8px;font-weight:700;font-size:.78rem;cursor:pointer;
            background:{{ $isCurrent ? $info['color'] : '#f8fafc' }};
            color:{{ $isCurrent ? '#fff' : '#64748b' }};
            border:1.5px solid {{ $isCurrent ? $info['color'] : '#e2e8f0' }};">
            {{ $info['label'] }}
        </button>
        @endforeach
    </div>
</div>

<div class="row g-3">
<div class="col-lg-7">

    {{-- Details --}}
    <div class="card mb-3" style="border-radius:14px;overflow:hidden;">
        <div class="sec-title"><i class="bi bi-person-vcard-fill"></i>Customer Details</div>
        <div style="padding:4px 20px;">
            <div class="info-row"><span style="color:#94a3b8;">Name</span><span class="fw-700">{{ $query->customer_name }}</span></div>
            <div class="info-row"><span style="color:#94a3b8;">Mobile</span><span class="fw-700">{{ $query->mobile }}</span></div>
            @if($query->whatsapp)<div class="info-row"><span style="color:#94a3b8;">WhatsApp</span><span class="fw-700" style="color:#25d366;">{{ $query->whatsapp }}</span></div>@endif
            @if($query->source)<div class="info-row"><span style="color:#94a3b8;">Source</span><span class="fw-700">{{ $query->source }}</span></div>@endif
        </div>
    </div>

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
                <textarea id="finalResponseInput" class="form-control mb-2" rows="3" placeholder="Final outcome — what was decided, why converted/lost...">{{ $query->final_response }}</textarea>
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
                    {{ ucwords(str_replace('_',' ',$h->new_status ?? '')) }}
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
        <div class="sec-title"><i class="bi bi-person-badge-fill"></i>Chat Person</div>
        <div style="padding:16px 20px;">
            @if($query->assignedTo)
            <div style="display:flex;align-items:center;gap:12px;margin-bottom:14px;">
                <div style="width:42px;height:42px;border-radius:12px;background:linear-gradient(135deg,#ff8300,#ffb347);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                    <span style="font-weight:800;color:#fff;font-size:.9rem;">{{ strtoupper(substr($query->assignedTo->name,0,2)) }}</span>
                </div>
                <div>
                    <div style="font-weight:800;font-size:.9rem;color:#0f172a;">{{ $query->assignedTo->name }}</div>
                    <div style="font-size:.72rem;color:#94a3b8;">{{ ucfirst($query->assignedTo->role) }}</div>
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
</div>
</div>

@endsection

@push('scripts')
<script>
const queryId = {{ $query->id }};

function changeStatus(status) {
    $.ajax({
        url: '/queries/'+queryId+'/status', method: 'PATCH',
        data: { status: status, notes: 'Status changed to '+status },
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
