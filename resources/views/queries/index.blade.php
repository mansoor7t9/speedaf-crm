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
    <a href="{{ route('queries.create', $type) }}" class="btn btn-crm btn-sm">
        <i class="bi bi-plus me-1"></i>New Query
    </a>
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

{{-- List --}}
@forelse($queries as $q)
<div class="q-row" id="q-row-{{ $q->id }}">
    <div style="display:flex;">
        <div style="width:4px;background:{{ $q->status_color }};flex-shrink:0;"></div>
        <div style="flex:1;padding:12px 16px;">

            <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;flex-wrap:wrap;">
                <span style="font-weight:800;font-size:.88rem;color:#0f172a;">{{ $q->customer_name }}</span>
                <span style="font-size:.7rem;font-weight:700;padding:3px 9px;border-radius:5px;background:{{ $q->status_color }};color:#fff;">{{ $q->status_label }}</span>
                @if($q->source)
                <span style="font-size:.65rem;font-weight:700;padding:2px 7px;border-radius:4px;background:#f1f5f9;color:#64748b;">{{ $q->source_label }}</span>
                @endif
                @if($q->is_first_time)
                <span style="font-size:.65rem;font-weight:700;padding:2px 7px;border-radius:4px;background:rgba(16,185,129,.1);color:#10b981;"><i class="bi bi-star-fill me-1"></i>First Time</span>
                @endif

                <div style="margin-left:auto;display:flex;gap:5px;">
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
                @if($q->expected_cbm || $q->expected_weight)
                <div>
                    <div style="font-size:.65rem;color:#94a3b8;font-weight:600;text-transform:uppercase;">Est. Shipment</div>
                    @if($q->expected_cbm)<div style="font-size:.75rem;font-weight:600;color:#0ea5e9;">{{ number_format($q->expected_cbm,2) }} CBM</div>@endif
                    @if($q->expected_weight)<div style="font-size:.75rem;font-weight:600;color:#ff8300;">{{ number_format($q->expected_weight,1) }} kg</div>@endif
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

@endsection

@push('scripts')
<script>
function delQuery(id) {
    if (!confirm('Delete this query?')) return;
    $.ajax({
        url: '/queries/' + id,
        method: 'DELETE',
        success: function() { location.reload(); },
        error: function() { alert('Failed to delete!'); }
    });
}
</script>
@endpush
