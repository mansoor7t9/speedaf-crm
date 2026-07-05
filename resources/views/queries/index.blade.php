@extends('layouts.app')
@section('title', strtoupper($type).' Queries')
@section('content')

<style>
.q-row { background:#fff;border-radius:12px;margin-bottom:8px;overflow:hidden;box-shadow:0 1px 4px rgba(0,0,0,.05);border:1px solid #f1f5f9; }
.next-btn { font-size:.72rem;padding:5px 14px;border-radius:8px;font-weight:700;cursor:pointer;border:none;white-space:nowrap; }
.timer-badge { font-size:.65rem;font-weight:700;padding:2px 8px;border-radius:4px;display:inline-flex;align-items:center;gap:4px; }
</style>

<div class="page-header">
    <div>
        <h1 class="page-title">
            <i class="bi bi-{{ $type==='air'?'airplane-fill':'water' }} me-2" style="color:{{ $type==='air'?'#ff8300':'#0ea5e9' }};"></i>
            By {{ ucfirst($type) }} Queries
        </h1>
        <p class="page-subtitle">Leads from online ads — assign and track conversion</p>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="new bootstrap.Modal(document.getElementById('exportModal')).show()">
            <i class="bi bi-download me-1"></i>Export
        </button>
        <a href="{{ route('queries.create', $type) }}" class="btn btn-crm btn-sm">
            <i class="bi bi-plus me-1"></i>New Query
        </a>
    </div>
</div>

{{-- Export Modal --}}
<div class="modal fade" id="exportModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:400px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header border-0 px-4 pt-4 pb-2" style="background:#fff7ed;border-radius:16px 16px 0 0;">
                <h6 class="modal-title fw-700"><i class="bi bi-download me-2" style="color:#ff8300;"></i>Export {{ ucfirst($type) }} Queries</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4 py-3">
                <div class="mb-3">
                    <label class="form-label fw-600" style="font-size:.82rem;">From Date</label>
                    <input type="date" id="exp_date_from" class="form-control">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-600" style="font-size:.82rem;">To Date</label>
                    <input type="date" id="exp_date_to" class="form-control">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-600" style="font-size:.82rem;">Sales Person</label>
                    <select id="exp_assigned_to" class="form-select">
                        <option value="">All Sales Persons</option>
                        @foreach($employees as $emp)
                        <option value="{{ $emp->id }}">{{ $emp->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-1">
                    <label class="form-label fw-600" style="font-size:.82rem;">Status</label>
                    <select id="exp_status" class="form-select">
                        <option value="">All Statuses</option>
                        @foreach(\App\Models\Query::$statuses as $key => $info)
                        <option value="{{ $key }}">{{ $info['label'] }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0 d-flex gap-2">
                <button type="button" class="btn btn-sm flex-fill" style="background:#ef4444;color:#fff;" onclick="doExport('pdf')"><i class="bi bi-file-pdf me-1"></i>PDF</button>
                <button type="button" class="btn btn-sm flex-fill" style="background:#10b981;color:#fff;" onclick="doExport('excel')"><i class="bi bi-file-excel me-1"></i>Excel</button>
            </div>
        </div>
    </div>
</div>

@if(session('success'))
<div class="alert alert-success">{{ session('success') }}</div>
@endif

{{-- Status Pills --}}
<div class="d-flex gap-2 mb-4 overflow-auto pb-1">
    @php $isAll = !request('status'); @endphp
    <a href="{{ route('queries.index', $type) }}"
       style="display:inline-flex;flex-direction:column;align-items:center;padding:10px 12px;border-radius:10px;text-decoration:none;min-width:78px;flex:1;
       background:{{ $isAll ? '#0f172a' : '#f8fafc' }};border:1.5px solid {{ $isAll ? '#0f172a' : 'transparent' }};">
        <span style="font-size:1.2rem;font-weight:800;color:{{ $isAll ? '#fff' : '#0f172a' }};line-height:1;">{{ $stats['total'] }}</span>
        <span style="font-size:.56rem;font-weight:700;color:{{ $isAll ? 'rgba(255,255,255,.7)' : '#94a3b8' }};text-transform:uppercase;margin-top:3px;text-align:center;">All</span>
    </a>
    @foreach(\App\Models\Query::$statuses as $key => $info)
    @php $isActive = request('status')===$key; $count = $stats[$key] ?? 0; @endphp
    <a href="{{ route('queries.index', $type) }}?status={{ $key }}"
       style="display:inline-flex;flex-direction:column;align-items:center;padding:10px 8px;border-radius:10px;text-decoration:none;min-width:78px;flex:1;
       background:{{ $isActive ? $info['color'] : ($count>0 ? $info['color'].'15' : '#f8fafc') }};
       border:1.5px solid {{ $isActive ? $info['color'] : 'transparent' }};
       box-shadow:{{ $isActive ? '0 3px 10px '.$info['color'].'40' : 'none' }};">
        <span style="font-size:1.2rem;font-weight:800;color:{{ $isActive ? '#fff' : ($count>0 ? $info['color'] : '#cbd5e1') }};line-height:1;">{{ $count }}</span>
        <span style="font-size:.55rem;font-weight:700;color:{{ $isActive ? 'rgba(255,255,255,.85)' : '#94a3b8' }};text-transform:uppercase;margin-top:3px;text-align:center;line-height:1.2;">{{ $info['label'] }}</span>
    </a>
    @endforeach
</div>

{{-- Filters --}}
<div class="card mb-3 p-3">
    <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
        <div class="input-group" style="width:220px;">
            <span class="input-group-text border-end-0 bg-white" style="height:34px;"><i class="bi bi-search" style="font-size:.75rem;color:#94a3b8;"></i></span>
            <input type="text" name="search" class="form-control border-start-0" placeholder="Name, mobile..." value="{{ request('search') }}" style="height:34px;font-size:.78rem;">
        </div>
        @if(auth()->user()->canViewAllData())
        <select name="assigned_to" class="form-select" style="width:160px;height:34px;font-size:.78rem;">
            <option value="">All Staff</option>
            @foreach($employees as $emp)
            <option value="{{ $emp->id }}" {{ request('assigned_to')==$emp->id?'selected':'' }}>{{ $emp->name }}</option>
            @endforeach
        </select>
        @endif
        <button type="submit" class="btn btn-crm" style="height:34px;font-size:.78rem;">Filter</button>
        <a href="{{ route('queries.index', $type) }}" class="btn btn-outline-secondary" style="height:34px;font-size:.78rem;display:flex;align-items:center;"><i class="bi bi-x"></i></a>
    </form>
</div>

{{-- Select All Row --}}
@if($queries->count() > 0)
<div style="display:flex;align-items:center;gap:8px;margin-bottom:10px;padding:0 4px;">
    <input type="checkbox" id="selectAllBox" onchange="toggleSelectAll(this)" style="width:16px;height:16px;cursor:pointer;">
    <label for="selectAllBox" style="font-size:.78rem;color:#64748b;font-weight:600;cursor:pointer;margin:0;">Select all on this page ({{ $queries->count() }})</label>
</div>
@endif

{{-- Batch Assign Bar --}}
<div id="batchBar" style="display:none;position:sticky;top:10px;z-index:50;background:#0f172a;border-radius:10px;padding:10px 16px;margin-bottom:12px;align-items:center;gap:12px;box-shadow:0 4px 16px rgba(0,0,0,.2);">
    <span style="color:#fff;font-size:.8rem;font-weight:700;"><span id="selCount">0</span> selected</span>
    <select id="batchAssignSelect" class="form-select form-select-sm" style="width:200px;">
        <option value="">Assign to...</option>
        @foreach($employees as $emp)
        <option value="{{ $emp->id }}">{{ $emp->name }}</option>
        @endforeach
    </select>
    <button onclick="doBatchAssign()" class="btn btn-sm" style="background:#ff8300;color:#fff;font-weight:700;">Assign Selected</button>
    <button onclick="clearSelection()" class="btn btn-sm btn-outline-light">Clear</button>
</div>

{{-- List --}}
@forelse($queries as $q)
<div class="q-row" id="q-row-{{ $q->id }}">
    <div style="display:flex;">
        <div style="width:4px;background:{{ $q->is_priority ? "#f97316" : $q->status_color }};flex-shrink:0;"></div>
        <div style="padding:12px 0 12px 12px;display:flex;align-items:flex-start;">
            <input type="checkbox" class="query-checkbox" value="{{ $q->id }}" onchange="updateSelection()" style="width:16px;height:16px;margin-top:4px;cursor:pointer;">
        </div>
        <div style="flex:1;padding:12px 16px 12px 8px;">

            <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;flex-wrap:wrap;">
                <span style="font-weight:800;font-size:.88rem;color:#0f172a;">{{ $q->customer_name }}</span>
                <span style="font-size:.7rem;font-weight:700;padding:3px 9px;border-radius:5px;background:{{ $q->status_color }};color:#fff;">{{ $q->status_label }}</span>
                @if($q->source)
                <span style="font-size:.65rem;font-weight:700;padding:2px 7px;border-radius:4px;background:#f1f5f9;color:#64748b;">{{ $q->source_label }}</span>
                @endif
                @if($q->is_first_time)
                <span style="font-size:.65rem;font-weight:700;padding:2px 7px;border-radius:4px;background:rgba(16,185,129,.1);color:#10b981;"><i class="bi bi-star-fill me-1"></i>First Time</span>
                @endif
                @if($q->is_priority)
                <span style="font-size:.65rem;font-weight:700;padding:2px 7px;border-radius:4px;background:#fff7ed;color:#ea580c;border:1px solid #fed7aa;"><i class="bi bi-exclamation-octagon-fill me-1"></i>Priority</span>
                @endif

                <div style="margin-left:auto;display:flex;gap:5px;">
                    @php
                    $nextSt = \App\Http\Controllers\QueryController::nextStatus($q->status);
                    $nextLbl = $nextSt ? (\App\Models\Query::$statuses[$nextSt]['label'] ?? $nextSt) : null;
                    $nextCol = $nextSt ? (\App\Models\Query::$statuses[$nextSt]['color'] ?? '#ff8300') : '#ff8300';
                    @endphp
                    @if($nextSt)
                    <button onclick="triggerNext({{ $q->id }},'{{ $nextSt }}','{{ $q->costing_rate }}')"
                            style="background:#ff8300;color:#fff;border:none;padding:6px 14px;border-radius:6px;font-size:.72rem;font-weight:700;cursor:pointer;white-space:nowrap;box-shadow:0 2px 6px rgba(255,131,0,.35);">
                        <i class="bi bi-arrow-right-circle me-1"></i>{{ $nextLbl }}
                    </button>
                    @endif
                    @if(!in_array($q->status, ['follow_up','converted','not_serious','not_responding']))
                    <button onclick="markFollowUp({{ $q->id }})" style="background:#eab308;color:#fff;border:none;padding:6px 10px;border-radius:6px;font-size:.7rem;font-weight:700;cursor:pointer;white-space:nowrap;" title="Mark for Follow Up Call"><i class="bi bi-telephone-fill"></i></button>
                    @endif
                    <a href="https://wa.me/{{ preg_replace('/[^0-9]/','',$q->whatsapp ?: $q->mobile) }}" target="_blank" class="btn btn-sm py-0 px-2" style="font-size:.75rem;height:26px;display:flex;align-items:center;background:#25d366;color:#fff;border:none;" title="WhatsApp"><i class="bi bi-whatsapp"></i></a>
                    <a href="{{ route('queries.show', $q) }}" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size:.75rem;height:26px;display:flex;align-items:center;"><i class="bi bi-eye"></i></a>
                    <button onclick="delQuery({{ $q->id }})" style="width:26px;height:26px;border-radius:6px;border:1px solid rgba(239,68,68,.3);background:rgba(239,68,68,.06);color:#ef4444;cursor:pointer;"><i class="bi bi-trash3"></i></button>
                </div>
            </div>

            {{-- Timeline Badges --}}
            <div style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:10px;">
                <span class="timer-badge" style="background:rgba(148,163,184,.12);color:#64748b;">
                    <i class="bi bi-inbox"></i>Received {{ $q->days_received }} {{ $q->days_received==1?'day':'days' }} ago
                </span>
                @if($q->assignedTo)
                <span class="timer-badge" style="background:rgba(14,165,233,.12);color:#0ea5e9;">
                    <i class="bi bi-person-check"></i>Assigned to {{ $q->assignedTo->name }} — {{ $q->days_assigned }} {{ $q->days_assigned==1?'day':'days' }} ago
                </span>
                @endif
                @if($q->status === 'in_conversation')
                <span class="timer-badge" style="background:rgba(245,158,11,.12);color:#d97706;">
                    <i class="bi bi-chat-dots"></i>In Conversation for {{ $q->days_in_status }} {{ $q->days_in_status==1?'day':'days' }}
                </span>
                @endif
                @if(in_array($q->status, ['rates_given','converted']))
                <span class="timer-badge" style="background:rgba(8,145,178,.12);color:#0891b2;">
                    <i class="bi bi-send-check"></i>Rates sent {{ $q->days_in_status }} {{ $q->days_in_status==1?'day':'days' }} ago
                </span>
                @endif
            </div>

            <div style="display:flex;flex-wrap:wrap;gap:16px;align-items:center;">
                <div style="min-width:120px;">
                    <div style="font-size:.65rem;color:#94a3b8;font-weight:600;text-transform:uppercase;">Contact</div>
                    <div style="font-size:.78rem;font-weight:600;color:#0f172a;"><i class="bi bi-phone me-1"></i>{{ $q->mobile }}</div>
                    @if($q->city)<div style="font-size:.72rem;color:#94a3b8;"><i class="bi bi-geo-alt me-1"></i>{{ $q->city }}</div>@endif
                </div>
                <div style="flex:1;min-width:160px;">
                    <div style="font-size:.65rem;color:#94a3b8;font-weight:600;text-transform:uppercase;">Message</div>
                    <div style="font-size:.78rem;color:#334155;">{{ \Illuminate\Support\Str::limit($q->message, 50) ?: '—' }}</div>
                </div>
                @if($q->expected_cbm || $q->expected_weight || $q->expected_weight_range)
                <div>
                    <div style="font-size:.65rem;color:#94a3b8;font-weight:600;text-transform:uppercase;">Est. Shipment</div>
                    @if($q->expected_cbm)<div style="font-size:.75rem;font-weight:600;color:#0ea5e9;">{{ number_format($q->expected_cbm,2) }} CBM</div>@endif
                    @if($q->expected_weight_range)<div style="font-size:.75rem;font-weight:600;color:#ff8300;">{{ $q->expected_weight_range }}</div>
                    @elseif($q->expected_weight)<div style="font-size:.75rem;font-weight:600;color:#ff8300;">{{ number_format($q->expected_weight,1) }} kg</div>@endif
                </div>
                @endif
                @if($q->status === 'rates_given' || $q->status === 'converted')
                <div>
                    <div style="font-size:.65rem;color:#94a3b8;font-weight:600;text-transform:uppercase;">Rates</div>
                    @if($q->costing_rate)<div style="font-size:.72rem;color:#8b5cf6;">Cost: PKR {{ number_format($q->costing_rate) }}</div>@endif
                    @if($q->given_rate)<div style="font-size:.78rem;font-weight:700;color:#0891b2;">Given: PKR {{ number_format($q->given_rate) }}</div>@endif
                </div>
                @endif
                <div style="text-align:right;flex-shrink:0;">
                    <div style="font-size:.68rem;color:#cbd5e1;">{{ $q->created_at->format('d M Y') }}</div>
                </div>
            </div>

        </div>
    </div>
</div>
@empty
<div class="card text-center py-5">
    <i class="bi bi-chat-square-text" style="font-size:2.5rem;color:#e2e8f0;display:block;margin-bottom:10px;"></i>
    <div style="color:#94a3b8;font-size:.88rem;">No queries found</div>
    <div class="mt-3"><a href="{{ route('queries.create', $type) }}" class="btn btn-crm btn-sm">Add First Query</a></div>
</div>
@endforelse

@if($queries->hasPages())
<div class="mt-3">{{ $queries->withQueryString()->links('pagination::bootstrap-5') }}</div>
@endif

{{-- Assign Sales Person Modal --}}
<div class="modal fade" id="assignSalesModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:380px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header border-0 px-4 pt-4 pb-2" style="background:#fff7ed;border-radius:16px 16px 0 0;">
                <h6 class="modal-title fw-700">Assign to Sales Person</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4 py-3">
                <label class="form-label fw-600" style="font-size:.82rem;">Select Sales Person *</label>
                <select id="assignSalesInput" class="form-select">
                    <option value="">Select person</option>
                    @foreach($employees as $emp)
                    <option value="{{ $emp->id }}">{{ $emp->name }} — {{ ucfirst($emp->role) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-crm btn-sm fw-600" onclick="confirmAssignSales()">Assign</button>
            </div>
        </div>
    </div>
</div>

{{-- Costing Rate Modal --}}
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

{{-- Given Rate Modal --}}
<div class="modal fade" id="givenRateModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:380px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header border-0 px-4 pt-4 pb-2" style="background:#ecfeff;border-radius:16px 16px 0 0;">
                <h6 class="modal-title fw-700">Rate Given to Client</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4 py-3">
                <div id="costingRateDisplay" style="background:#f5f3ff;padding:10px 14px;border-radius:8px;margin-bottom:14px;display:none;">
                    <div style="font-size:.7rem;color:#8b5cf6;font-weight:700;">Costing Rate</div>
                    <div id="costingRateValue" style="font-size:1.1rem;font-weight:800;color:#8b5cf6;"></div>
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
let activeQueryId = null;

function triggerNext(id, status, costingRate) {
    activeQueryId = id;
    if (status === 'assigned') {
        new bootstrap.Modal(document.getElementById('assignSalesModal')).show();
    } else if (status === 'rates_received') {
        document.getElementById('costingRateInput').value = '';
        new bootstrap.Modal(document.getElementById('costingRateModal')).show();
    } else if (status === 'rates_given') {
        document.getElementById('givenRateInput').value = '';
        if (costingRate && costingRate !== 'null' && costingRate !== '') {
            document.getElementById('costingRateValue').textContent = 'PKR ' + Number(costingRate).toLocaleString();
            document.getElementById('costingRateDisplay').style.display = 'block';
        } else {
            document.getElementById('costingRateDisplay').style.display = 'none';
        }
        new bootstrap.Modal(document.getElementById('givenRateModal')).show();
    } else {
        doQueryUpdate(id, status, {});
    }
}

function confirmAssignSales() {
    const empId = document.getElementById('assignSalesInput').value;
    if (!empId) { alert('Sales person select karo!'); return; }
    bootstrap.Modal.getInstance(document.getElementById('assignSalesModal'))?.hide();
    doQueryUpdate(activeQueryId, 'assigned', { assigned_to: empId, notes: 'Assigned to sales person' });
}

function confirmCostingRate() {
    const rate = document.getElementById('costingRateInput').value;
    if (!rate || rate <= 0) { alert('Costing rate enter karo!'); return; }
    bootstrap.Modal.getInstance(document.getElementById('costingRateModal'))?.hide();
    doQueryUpdate(activeQueryId, 'rates_received', { costing_rate: rate, notes: 'Costing rate received: PKR '+rate });
}

function confirmGivenRate() {
    const rate = document.getElementById('givenRateInput').value;
    if (!rate || rate <= 0) { alert('Given rate enter karo!'); return; }
    bootstrap.Modal.getInstance(document.getElementById('givenRateModal'))?.hide();
    doQueryUpdate(activeQueryId, 'rates_given', { given_rate: rate, notes: 'Rate given to client: PKR '+rate });
}

function doQueryUpdate(id, status, extra) {
    $.ajax({
        url: '/queries/'+id+'/status', method: 'PATCH',
        data: Object.assign({ status: status }, extra),
        success: function() { location.reload(); },
        error: function() { alert('Failed to update!'); }
    });
}

function delQuery(id) {
    if (!confirm('Delete this query?')) return;
    $.ajax({
        url: '/queries/' + id,
        method: 'DELETE',
        success: function() { location.reload(); },
        error: function() { alert('Failed to delete!'); }
    });
}

function markFollowUp(id) {
    doQueryUpdate(id, 'follow_up', { notes: 'Marked for follow-up call' });
}

function doExport(format) {
    const params = new URLSearchParams();
    const dateFrom = document.getElementById('exp_date_from').value;
    const dateTo = document.getElementById('exp_date_to').value;
    const assignedTo = document.getElementById('exp_assigned_to').value;
    const status = document.getElementById('exp_status').value;

    if (dateFrom) params.append('date_from', dateFrom);
    if (dateTo) params.append('date_to', dateTo);
    if (assignedTo) params.append('assigned_to', assignedTo);
    if (status) params.append('status', status);

    const baseUrl = format === 'pdf'
        ? '{{ route("export.queries.pdf", $type) }}'
        : '{{ route("export.queries.excel", $type) }}';

    window.location.href = baseUrl + '?' + params.toString();
}

function updateSelection() {
    const checked = document.querySelectorAll('.query-checkbox:checked');
    const bar = document.getElementById('batchBar');
    const countEl = document.getElementById('selCount');
    if (checked.length > 0) {
        bar.style.display = 'flex';
        countEl.textContent = checked.length;
    } else {
        bar.style.display = 'none';
    }
    const all = document.querySelectorAll('.query-checkbox');
    document.getElementById('selectAllBox').checked = all.length > 0 && checked.length === all.length;
}

function toggleSelectAll(box) {
    document.querySelectorAll('.query-checkbox').forEach(cb => cb.checked = box.checked);
    updateSelection();
}

function clearSelection() {
    document.querySelectorAll('.query-checkbox').forEach(cb => cb.checked = false);
    document.getElementById('selectAllBox').checked = false;
    updateSelection();
}

function doBatchAssign() {
    const empId = document.getElementById('batchAssignSelect').value;
    if (!empId) { alert('Sales person select karo!'); return; }
    const ids = Array.from(document.querySelectorAll('.query-checkbox:checked')).map(cb => cb.value);
    if (!ids.length) { alert('Koi query select nahi ki!'); return; }
    if (!confirm(ids.length + ' queries assign karni hain?')) return;

    $.ajax({
        url: '{{ route("queries.batch-assign") }}',
        method: 'POST',
        data: { query_ids: ids, assigned_to: empId, _token: '{{ csrf_token() }}' },
        success: function(res) { alert(res.count + ' queries assigned!'); location.reload(); },
        error: function() { alert('Batch assign failed!'); }
    });
}
</script>
@endpush
