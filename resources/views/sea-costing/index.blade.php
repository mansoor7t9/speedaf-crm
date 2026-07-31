@extends('layouts.app')
@section('title', 'Sea Queries')
@section('content')

<style>
.sc-pipe-pill {
    display:flex;flex-direction:column;align-items:center;justify-content:center;
    padding:12px 10px;border-radius:12px;text-decoration:none;transition:all .15s;flex:1;min-width:110px;
}
.sc-pipe-pill:hover { transform:translateY(-1px); }
.sc-query-card { background:#fff;border-radius:12px;margin-bottom:10px;overflow:hidden;box-shadow:0 1px 4px rgba(0,0,0,.05);border:1px solid #f1f5f9;display:flex; }
.sc-card-bar { width:4px;flex-shrink:0; }
.sc-card-body { flex:1;padding:14px 18px; }
.sc-badge { font-size:.65rem;font-weight:700;padding:3px 9px;border-radius:5px;white-space:nowrap; }
.sc-action-btn { border:none;padding:6px 16px;border-radius:8px;font-size:.76rem;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:5px; }
.sc-goods-line { font-size:.78rem;color:#64748b;margin-top:6px; }
.sc-mini-stat { font-size:.72rem;color:#94a3b8;margin-right:14px; }
.sc-mini-stat strong { color:#0f172a; }
.sc-filter { font-size:.74rem;font-weight:600;color:#475569;background:#fff;border:1px solid #e2e8f0;border-radius:9px;padding:7px 10px; }
.sc-thumb { width:34px;height:34px;border-radius:7px;object-fit:cover;border:1px solid #f1f5f9;cursor:pointer;transition:.15s; }
.sc-thumb:hover { transform:scale(1.08);box-shadow:0 2px 8px rgba(0,0,0,.15); }
.sc-thumb-more { width:34px;height:34px;border-radius:7px;background:#f1f5f9;color:#64748b;display:flex;align-items:center;justify-content:center;font-size:.64rem;font-weight:800; }
</style>

<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
    <div>
        <h1 class="page-title mb-0"><i class="bi bi-water me-2" style="color:#ff8300;"></i>Sea Queries</h1>
        <p class="page-subtitle mb-0">Create sea costing queries and check rates given by the costing team</p>
    </div>
    @if(auth()->user()->isSales() || auth()->user()->isAdmin())
    <button type="button" class="btn btn-sm" style="background:#ff8300;color:#fff;border-radius:9px;font-weight:700;font-size:.8rem;padding:9px 20px;" onclick="openSeaCostingModal()"><i class="bi bi-plus-lg me-1"></i>New Costing Query</button>
    @endif
</div>

{{-- Status filter pills --}}
@php
$pipes = [
    ['all', 'All', $counts['all'], '#64748b'],
    ['pending', 'Pending', $counts['pending'], '#f59e0b'],
    ['rates_received', 'Rates Received', $counts['rates_received'], '#0ea5e9'],
    ['ready_to_give', 'Ready to Give', $counts['ready_to_give'], '#16a34a'],
    ['info_incomplete', 'Info Incomplete', $counts['info_incomplete'], '#ef4444'],
];
@endphp
<div class="d-flex gap-2 mb-3 flex-wrap">
    @foreach($pipes as [$vk, $label, $count, $color])
    @php $isActive = $view === $vk; @endphp
    <a href="{{ route('sea-costing.index', array_merge(request()->except('page'), ['view'=>$vk])) }}"
       class="sc-pipe-pill"
       style="background:{{ $isActive ? $color : $color.'12' }};border:1.5px solid {{ $isActive ? $color : 'transparent' }};box-shadow:{{ $isActive ? '0 3px 10px '.$color.'40' : 'none' }};">
        <span style="font-size:1.5rem;font-weight:800;color:{{ $isActive ? '#fff' : $color }};line-height:1;">{{ $count }}</span>
        <span style="font-size:.68rem;font-weight:700;color:{{ $isActive ? 'rgba(255,255,255,.9)' : '#64748b' }};text-transform:uppercase;letter-spacing:.3px;margin-top:4px;text-align:center;">{{ $label }}</span>
    </a>
    @endforeach
</div>

<form method="GET" class="card mb-3" style="border-radius:14px;padding:14px 16px;">
    <input type="hidden" name="view" value="{{ $view }}">
    <div class="d-flex gap-2 flex-wrap align-items-center">
        <input type="text" name="search" class="sc-filter" style="flex:1;min-width:200px;" placeholder="Search Query ID, Customer, or HS Code..." value="{{ request('search') }}">
        <button class="btn btn-sm" style="background:#ff8300;color:#fff;border-radius:9px;font-weight:700;font-size:.74rem;"><i class="bi bi-funnel me-1"></i>Filter</button>
        <a href="{{ route('sea-costing.index', ['view'=>$view]) }}" class="btn btn-sm" style="background:#f1f5f9;color:#475569;border-radius:9px;font-weight:700;font-size:.74rem;">Reset</a>
    </div>
</form>

{{-- Query Cards --}}
@php $statusColors = \App\Models\SeaCostingQuery::$statusColors; @endphp
@forelse($queries as $q)
@php
    $barColor = $statusColors[$q->status] ?? '#94a3b8';
    $goodsNames = $q->items->pluck('goods_name')->filter()->implode(', ');
    $pictures = $q->items->pluck('product_picture_path')->filter()->map(fn($p) => asset('storage/'.$p))->values();
@endphp
<div class="sc-query-card">
    <div class="sc-card-bar" style="background:{{ $barColor }};"></div>
    <div class="sc-card-body">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
            <div style="flex:1;min-width:0;">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span style="font-weight:800;font-size:.88rem;color:#0f172a;">{{ $q->query_id }}</span>
                    <span class="sc-badge" style="background:{{ $barColor }};color:#fff;">{{ $q->status_label }}</span>
                    <span class="sc-badge" style="background:rgba(16,185,129,.1);color:#10b981;"><i class="bi bi-person-fill me-1"></i>{{ $q->customer_name }}</span>
                </div>
                <div class="sc-goods-line"><i class="bi bi-box-seam-fill me-1"></i>{{ $goodsNames ?: 'No goods listed' }}</div>
                <div class="mt-2 d-flex align-items-center flex-wrap">
                    <span class="sc-mini-stat">Total CBM: <strong>{{ number_format($q->total_cbm,3) }} m&sup3;</strong></span>
                    <span class="sc-mini-stat">Total Qty: <strong>{{ number_format($q->total_pieces) }}</strong></span>
                    <span class="sc-mini-stat">Gross Weight: <strong>{{ number_format($q->total_gross_weight,1) }} kg</strong></span>
                    <span class="sc-mini-stat">Submitted: <strong>{{ $q->days_since_submitted }} day{{ $q->days_since_submitted == 1 ? '' : 's' }} ago</strong></span>
                    @if($pictures->count())
                    <div class="d-flex gap-1 align-items-center">
                        @foreach($pictures->take(3) as $pic)
                        <img src="{{ $pic }}" class="sc-thumb" onclick="openSeaQueryLightbox('{{ $pic }}')">
                        @endforeach
                        @if($pictures->count() > 3)
                        <div class="sc-thumb-more">+{{ $pictures->count() - 3 }}</div>
                        @endif
                    </div>
                    @endif
                </div>

                @if($q->costingCompletedBy || $q->freight_rate_per_kg)
                @php
                    $viewData = [
                        'query_id' => $q->query_id,
                        'costed_by' => $q->costingCompletedBy?->name,
                        'costed_at' => $q->costing_completed_at?->format('d M Y, h:i A'),
                        'rate_per_kg' => $q->freight_rate_per_kg,
                        'hs_code' => $q->hs_code,
                        'valuation_ruling' => $q->valuation_ruling,
                        'duty_percent' => $q->duty_percent,
                    ];
                @endphp
                <div class="mt-2 d-flex align-items-center flex-wrap gap-2">
                    @if($q->costingCompletedBy)
                    <span class="sc-badge" style="background:rgba(139,92,246,.1);color:#8b5cf6;"><i class="bi bi-person-check-fill me-1"></i>Costed by {{ $q->costingCompletedBy->name }}</span>
                    @endif
                    @if($q->freight_rate_per_kg)
                    <span class="sc-badge" style="background:rgba(255,131,0,.1);color:#ff8300;"><i class="bi bi-cash-coin me-1"></i>PKR {{ number_format($q->freight_rate_per_kg,2) }} / kg</span>
                    @endif
                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" style="border-radius:6px;font-size:.72rem;" onclick='openSeaQueryDetails(@json($viewData))' title="View costing details">
                        <i class="bi bi-eye-fill"></i>
                    </button>
                </div>
                @endif
            </div>
            <div class="d-flex gap-2 flex-shrink-0">
                @if($q->status === 'info_incomplete' && (auth()->user()->isSales() || auth()->user()->isAdmin()))
                <form method="POST" action="{{ route('sea-costing.resubmit', $q) }}">
                    @csrf
                    <button class="sc-action-btn" style="background:#ef4444;color:#fff;"><i class="bi bi-arrow-repeat"></i> Resubmit</button>
                </form>
                @endif
                @if($q->status === 'rates_received' && (auth()->user()->isSales() || auth()->user()->isAdmin()))
                <form method="POST" action="{{ route('sea-costing.mark-ready-to-give', $q) }}">
                    @csrf
                    <button class="sc-action-btn" style="background:#16a34a;color:#fff;"><i class="bi bi-check2-circle"></i> Ready to Give</button>
                </form>
                @endif
                @if($q->status === 'ready_to_give' && (auth()->user()->isSales() || auth()->user()->isAdmin()))
                <form method="POST" action="{{ route('sea-costing.convert', $q) }}" onsubmit="return confirm('Convert this query to an actual Sea Shipment?')">
                    @csrf
                    <button class="sc-action-btn" style="background:#065f46;color:#fff;"><i class="bi bi-truck"></i> Convert</button>
                </form>
                @endif
                <a href="{{ route('sea-costing.show', $q) }}" class="btn btn-sm btn-outline-secondary" style="border-radius:8px;" title="Open query"><i class="bi bi-arrow-right"></i></a>
            </div>
        </div>
    </div>
</div>
@empty
<div class="card text-center py-5" style="border-radius:14px;color:#94a3b8;">No costing queries yet</div>
@endforelse

@if($queries->hasPages())<div class="mt-2">{{ $queries->links() }}</div>@endif

{{-- Image Lightbox --}}
<div class="modal fade" id="scImgLightbox" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content" style="background:transparent;border:none;">
            <button type="button" class="btn-close btn-close-white ms-auto mb-2" data-bs-dismiss="modal" style="background-color:#fff;border-radius:50%;padding:8px;"></button>
            <img id="scLightboxImg" src="" style="width:100%;border-radius:12px;">
        </div>
    </div>
</div>

{{-- Costing Details Popup --}}
<div class="modal fade" id="scDetailsModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header" style="border-bottom:1px solid #f1f5f9;">
                <h6 class="modal-title fw-800" id="sdmTitle">Costing Details</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="sdmBody" style="padding:20px 24px;"></div>
        </div>
    </div>
</div>

@include('sea-costing._create_modal')

@endsection

@push('scripts')
<script>
function openSeaQueryLightbox(src) {
    document.getElementById('scLightboxImg').src = src;
    new bootstrap.Modal(document.getElementById('scImgLightbox')).show();
}

function openSeaQueryDetails(d) {
    document.getElementById('sdmTitle').textContent = 'Costing Details — ' + d.query_id;
    let html = '';
    if (d.costed_by) {
        html += `<div class="d-flex justify-content-between py-2" style="border-bottom:1px solid #f8fafc;font-size:.84rem;"><span style="color:#64748b;">Costed By</span><span style="font-weight:700;color:#0f172a;">${d.costed_by}</span></div>`;
        html += `<div class="d-flex justify-content-between py-2" style="border-bottom:1px solid #f8fafc;font-size:.84rem;"><span style="color:#64748b;">Completed On</span><span style="font-weight:700;color:#0f172a;">${d.costed_at || '—'}</span></div>`;
    }
    if (d.rate_per_kg) {
        html += `<div style="background:#fff7ed;border-radius:10px;padding:12px 16px;margin:12px 0;text-align:center;">
            <div style="font-size:.68rem;font-weight:700;color:#c2410c;text-transform:uppercase;">Per KG Cost</div>
            <div style="font-size:1.3rem;font-weight:800;color:#c2410c;">PKR ${Number(d.rate_per_kg).toFixed(2)}</div>
        </div>`;
    }
    const rows = [
        ['HS Code', d.hs_code || '—'],
        ['Valuation Ruling (VR)', d.valuation_ruling || '—'],
        ['Duty %', d.duty_percent ? d.duty_percent + '%' : '—'],
    ];
    rows.forEach(([label, val]) => {
        html += `<div class="d-flex justify-content-between py-2" style="border-bottom:1px solid #f8fafc;font-size:.84rem;"><span style="color:#64748b;">${label}</span><span style="font-weight:700;color:#0f172a;">${val}</span></div>`;
    });
    document.getElementById('sdmBody').innerHTML = html;
    new bootstrap.Modal(document.getElementById('scDetailsModal')).show();
}
</script>
@include('sea-costing._create_modal_scripts')
@endpush
