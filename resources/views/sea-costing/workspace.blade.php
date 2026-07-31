@extends('layouts.app')
@section('title', 'Sea Costing Workspace')
@section('content')

<style>
.ws-filter { font-size:.74rem;font-weight:600;color:#475569;background:#fff;border:1px solid #e2e8f0;border-radius:9px;padding:7px 10px; }
.ws-pipe-pill {
    display:flex;flex-direction:column;align-items:center;justify-content:center;
    padding:12px 10px;border-radius:12px;text-decoration:none;transition:all .15s;flex:1;min-width:110px;
}
.ws-pipe-pill:hover { transform:translateY(-1px); }
.ws-query-card { background:#fff;border-radius:12px;margin-bottom:10px;overflow:hidden;box-shadow:0 1px 4px rgba(0,0,0,.05);border:1px solid #f1f5f9;display:flex; }
.ws-card-bar { width:4px;flex-shrink:0; }
.ws-card-body { flex:1;padding:14px 18px; }
.ws-badge { font-size:.65rem;font-weight:700;padding:3px 9px;border-radius:5px;white-space:nowrap; }
.ws-quote-btn { background:#ff8300;color:#fff;border:none;padding:6px 16px;border-radius:8px;font-size:.76rem;font-weight:700;cursor:pointer;box-shadow:0 2px 8px rgba(255,131,0,.35);display:inline-flex;align-items:center;gap:5px; }
.ws-goods-line { font-size:.78rem;color:#64748b;margin-top:6px; }
.ws-info-row { display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid #f8fafc;font-size:.84rem; }
.ws-info-row:last-child { border-bottom:none; }
</style>

<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
    <div>
        <h1 class="page-title mb-0"><i class="bi bi-clipboard-data-fill me-2" style="color:#8b5cf6;"></i>Sea Costing Workspace</h1>
        <p class="page-subtitle mb-0">Costing Team — review submitted queries and prepare rates</p>
    </div>
    @if($myQueue > 0)
    <span style="background:#fff7ed;color:#c2410c;font-size:.78rem;font-weight:700;padding:8px 16px;border-radius:9px;"><i class="bi bi-person-check-fill me-1"></i>{{ $myQueue }} query(s) assigned to you</span>
    @endif
</div>

{{-- Status filter pills --}}
@php
$pipes = [
    ['all', 'All', $counts['all'], '#64748b'],
    ['pending', 'Pending to Quote', $counts['pending'], '#f59e0b'],
    ['rates_received', 'Rates Received', $counts['rates_received'], '#0ea5e9'],
    ['ready_to_give', 'Ready to Give', $counts['ready_to_give'], '#16a34a'],
    ['info_incomplete', 'Info Incomplete', $counts['info_incomplete'], '#ef4444'],
];
@endphp
<div class="d-flex gap-2 mb-3 flex-wrap">
    @foreach($pipes as [$vk, $label, $count, $color])
    @php $isActive = $view === $vk; @endphp
    <a href="{{ route('sea-costing.workspace', array_merge(request()->except('page'), ['view'=>$vk])) }}"
       class="ws-pipe-pill"
       style="background:{{ $isActive ? $color : $color.'12' }};border:1.5px solid {{ $isActive ? $color : 'transparent' }};box-shadow:{{ $isActive ? '0 3px 10px '.$color.'40' : 'none' }};">
        <span style="font-size:1.5rem;font-weight:800;color:{{ $isActive ? '#fff' : $color }};line-height:1;">{{ $count }}</span>
        <span style="font-size:.68rem;font-weight:700;color:{{ $isActive ? 'rgba(255,255,255,.9)' : '#64748b' }};text-transform:uppercase;letter-spacing:.3px;margin-top:4px;text-align:center;">{{ $label }}</span>
    </a>
    @endforeach
</div>

<form method="GET" class="card mb-3" style="border-radius:14px;padding:14px 16px;">
    <input type="hidden" name="view" value="{{ $view }}">
    <div class="d-flex gap-2 flex-wrap align-items-center">
        <input type="text" name="search" class="ws-filter" style="flex:1;min-width:200px;" placeholder="Search Query ID or Sales Person..." value="{{ request('search') }}">
        <select name="branch_id" class="ws-filter">
            <option value="">All Sites</option>
            @foreach($branches as $b)
            <option value="{{ $b->id }}" {{ request('branch_id')==$b->id?'selected':'' }}>{{ $b->name }}</option>
            @endforeach
        </select>
        <input type="date" name="date_from" class="ws-filter" value="{{ request('date_from') }}" title="From date">
        <input type="date" name="date_to" class="ws-filter" value="{{ request('date_to') }}" title="To date">
        <button class="btn btn-sm" style="background:#8b5cf6;color:#fff;border-radius:9px;font-weight:700;font-size:.74rem;"><i class="bi bi-funnel me-1"></i>Filter</button>
        <a href="{{ route('sea-costing.workspace', ['view'=>$view]) }}" class="btn btn-sm" style="background:#f1f5f9;color:#475569;border-radius:9px;font-weight:700;font-size:.74rem;">Reset</a>
    </div>
</form>

{{-- Query Cards --}}
@php
$statusColors = \App\Models\SeaCostingQuery::$statusColors;
@endphp
@forelse($queries as $q)
@php
    $barColor = $statusColors[$q->status] ?? '#94a3b8';
    $ratePerKg = $q->freight_rate_per_kg ?? $q->freight_rate_per_cbm;
    $goodsNames = $q->items->pluck('goods_name')->filter()->implode(', ');
    $quoteData = [
        'query_id' => $q->query_id,
        'status' => $q->status,
        'status_label' => $q->status_label,
        'rate_per_kg' => $ratePerKg,
        'hs_code' => $q->hs_code,
        'valuation_ruling' => $q->valuation_ruling,
        'duty_percent' => $q->duty_percent,
        'duty_amount' => $q->duty_amount,
        'sales_tax_percent' => $q->sales_tax_percent,
        'sales_tax_amount' => $q->sales_tax_amount,
        'other_taxes_amount' => $q->other_taxes_amount,
        'total_cbm' => $q->total_cbm,
        'company_cost' => $q->company_cost,
        'has_costing' => (bool) $q->company_cost,
        'show_url' => route('sea-costing.show', $q),
    ];
@endphp
<div class="ws-query-card">
    <div class="ws-card-bar" style="background:{{ $barColor }};"></div>
    <div class="ws-card-body">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
            <div style="flex:1;min-width:0;">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span style="font-weight:800;font-size:.88rem;color:#0f172a;">{{ $q->query_id }}</span>
                    <span class="ws-badge" style="background:{{ $barColor }};color:#fff;">{{ $q->status_label }}</span>
                    <span class="ws-badge" style="background:rgba(99,102,241,.1);color:#6366f1;"><i class="bi bi-geo-alt-fill me-1"></i>{{ $q->branch?->name ?? 'Unassigned Site' }}</span>
                    <span class="ws-badge" style="background:rgba(16,185,129,.1);color:#10b981;"><i class="bi bi-person-badge-fill me-1"></i>{{ $q->salesPerson?->name ?? '—' }}</span>
                </div>
                <div class="ws-goods-line">
                    <i class="bi bi-box-seam-fill me-1"></i>{{ $goodsNames ?: 'No goods listed' }}
                    &middot; {{ number_format($q->total_gross_weight,1) }} kg &middot; {{ number_format($q->total_cbm,2) }} m&sup3;
                </div>
            </div>
            <div class="d-flex gap-2 flex-shrink-0">
                <button type="button" class="ws-quote-btn" onclick='openQuoteModal(@json($quoteData))'>
                    <i class="bi bi-cash-coin"></i> Quote Rates
                </button>
                <a href="{{ route('sea-costing.show', $q) }}" class="btn btn-sm btn-outline-secondary" style="border-radius:8px;" title="Open full query"><i class="bi bi-arrow-right"></i></a>
            </div>
        </div>
    </div>
</div>
@empty
<div class="card text-center py-5" style="border-radius:14px;color:#94a3b8;">No queries match these filters</div>
@endforelse

@if($queries->hasPages())<div class="mt-2">{{ $queries->links() }}</div>@endif

{{-- Quote Rates Modal --}}
<div class="modal fade" id="quoteRatesModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header" style="border-bottom:1px solid #f1f5f9;">
                <h6 class="modal-title fw-800" id="qrmQueryId">Quote Rates</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="qrmBody" style="padding:20px 24px;">
                {{-- Filled by JS --}}
            </div>
            <div class="modal-footer" style="border-top:1px solid #f1f5f9;">
                <a href="#" id="qrmOpenFull" class="btn btn-sm" style="background:#f1f5f9;color:#0f172a;border-radius:8px;font-weight:700;">Open Full Query</a>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
function openQuoteModal(q) {
    document.getElementById('qrmQueryId').textContent = q.query_id + ' — Quote Rates';
    document.getElementById('qrmOpenFull').href = q.show_url;

    let html = '';
    if (!q.has_costing) {
        html = `<div class="text-center py-4" style="color:#94a3b8;">
            <i class="bi bi-hourglass-split" style="font-size:1.8rem;"></i>
            <div class="mt-2" style="font-size:.86rem;">Costing not yet prepared for this query.</div>
            <div style="font-size:.76rem;">Current status: <strong>${q.status_label}</strong></div>
        </div>`;
    } else {
        html += `<div style="background:#fff7ed;border-radius:10px;padding:14px 16px;margin-bottom:16px;text-align:center;">
            <div style="font-size:.7rem;font-weight:700;color:#c2410c;text-transform:uppercase;">Rate Per KG</div>
            <div style="font-size:1.6rem;font-weight:800;color:#c2410c;margin-top:2px;">${q.rate_per_kg ? 'PKR ' + Number(q.rate_per_kg).toFixed(2) : '—'}</div>
        </div>`;
        html += `<div style="font-size:.76rem;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:.3px;margin-bottom:6px;">Additional Support Info</div>`;
        const rows = [
            ['HS Code', q.hs_code || '—'],
            ['Valuation Ruling (VR)', q.valuation_ruling || '—'],
            ['Duty', q.duty_percent ? q.duty_percent + '% (PKR ' + Number(q.duty_amount||0).toFixed(2) + ')' : '—'],
            ['Sales Tax', q.sales_tax_percent ? q.sales_tax_percent + '% (PKR ' + Number(q.sales_tax_amount||0).toFixed(2) + ')' : '—'],
            ['Other Charges', q.other_taxes_amount ? 'PKR ' + Number(q.other_taxes_amount).toFixed(2) : '—'],
            ['Total CBM', Number(q.total_cbm||0).toFixed(3) + ' m\u00B3'],
        ];
        rows.forEach(([label, val]) => {
            html += `<div class="ws-info-row"><span style="color:#64748b;">${label}</span><span style="font-weight:700;color:#0f172a;">${val}</span></div>`;
        });
        html += `<div style="font-size:.68rem;color:#cbd5e1;margin-top:12px;">Reference info only — no calculation performed here.</div>`;
    }
    document.getElementById('qrmBody').innerHTML = html;
    new bootstrap.Modal(document.getElementById('quoteRatesModal')).show();
}
</script>
@endpush
