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
.lk-status-pill { font-size:.64rem;font-weight:700;padding:3px 10px;border-radius:20px;white-space:nowrap; }
.lk-row { display:flex;justify-content:space-between;padding:9px 0;border-bottom:1px solid #f8fafc;font-size:.84rem; }
.lk-row:last-child { border-bottom:none; }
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
    $detailData = [
        'query_id' => $q->query_id,
        'status_label' => $q->status_label,
        'status_color' => $barColor,
        'site' => $q->branch?->name ?? 'Unassigned Site',
        'sales_person' => $q->salesPerson?->name ?? '—',
        'customer_name' => $q->customer_name,
        'company_name' => $q->customer?->company_name,
        'origin_city' => $q->origin_city,
        'destination_city' => $q->destination_city,
        'goods' => $goodsNames ?: '—',
        'total_cbm' => number_format($q->total_cbm, 3),
        'total_weight' => number_format($q->total_gross_weight, 1),
        'total_qty' => number_format($q->total_pieces),
        'costed_by' => $q->costingCompletedBy?->name,
        'costed_at' => $q->costing_completed_at?->format('d M Y, h:i A'),
        'rate_per_kg' => $q->freight_rate_per_kg,
        'hs_code' => $q->hs_code,
        'valuation_ruling' => $q->valuation_ruling,
        'duty_percent' => $q->duty_percent,
        'quotation_ddp_price' => $q->quotation_ddp_price,
        'quotation_warehouse_price' => $q->quotation_warehouse_price,
        'quotation_freight_only_price' => $q->quotation_freight_only_price,
        'pictures' => $pictures,
        'pdf_url' => route('sea-costing.pdf', $q),
        'open_url' => route('sea-costing.show', $q),
        'created_at' => $q->created_at->format('d M Y'),
        'created_at_full' => $q->created_at->format('d M Y, h:i A'),
    ];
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
                <div class="mt-2 d-flex align-items-center flex-wrap gap-2">
                    @if($q->costingCompletedBy)
                    <span class="sc-badge" style="background:rgba(139,92,246,.1);color:#8b5cf6;"><i class="bi bi-person-check-fill me-1"></i>Costed by {{ $q->costingCompletedBy->name }}</span>
                    @endif
                    @if($q->freight_rate_per_kg)
                    <span class="sc-badge" style="background:rgba(255,131,0,.1);color:#ff8300;"><i class="bi bi-cash-coin me-1"></i>PKR {{ number_format($q->freight_rate_per_kg,2) }} / kg</span>
                    @endif
                </div>
                @endif
            </div>
            <div class="d-flex gap-2 flex-shrink-0">
                @if($q->costingCompletedBy || $q->freight_rate_per_kg)
                <button type="button" class="btn btn-sm btn-outline-secondary" style="border-radius:8px;" onclick='openSeaQueryDetails(@json($detailData))' title="View costing details">
                    <i class="bi bi-eye-fill"></i>
                </button>
                @endif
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

{{-- Costing Details Popup (matches Sea Query Lookup's detail popup) --}}
<div class="modal fade" id="scDetailsModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header" style="border-bottom:1px solid #f1f5f9;padding:20px 24px;">
                <div class="d-flex align-items-center gap-3">
                    <div style="width:44px;height:44px;border-radius:10px;background:#fff7ed;color:#ff8300;display:flex;align-items:center;justify-content:center;font-size:1.2rem;flex-shrink:0;"><i class="bi bi-file-earmark-text-fill"></i></div>
                    <div class="d-flex align-items-center gap-2">
                        <h5 class="modal-title fw-800 mb-0" id="sdmTitle" style="font-size:1.15rem;"></h5>
                        <span id="sdmStatusPill" class="lk-status-pill"></span>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <div class="dropdown">
                        <button class="btn btn-sm btn-outline-secondary" style="border-radius:8px;width:34px;height:34px;" data-bs-toggle="dropdown"><i class="bi bi-three-dots-vertical"></i></button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="#" onclick="sdmCopyQueryId(event)"><i class="bi bi-clipboard me-2"></i>Copy Query ID</a></li>
                        </ul>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
            </div>
            <div class="modal-body" id="sdmBody" style="padding:24px;"></div>
            <div class="modal-footer" style="border-top:1px solid #f1f5f9;">
                <a href="#" id="sdmExportBtn" class="btn btn-sm" style="background:#f1f5f9;color:#0f172a;border-radius:8px;font-weight:700;" target="_blank"><i class="bi bi-download me-1"></i>Export PDF</a>
                <a href="#" id="sdmOpenBtn" class="btn btn-sm" style="background:#ff8300;color:#fff;border-radius:8px;font-weight:700;">Open Full Query <i class="bi bi-arrow-right ms-1"></i></a>
            </div>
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

let sdmCurrentQueryId = '';

function sdmCopyQueryId(e) {
    e.preventDefault();
    navigator.clipboard.writeText(sdmCurrentQueryId).then(() => {
        e.target.closest('a').innerHTML = '<i class="bi bi-check2 me-2"></i>Copied!';
    });
}

function sdmInitials(name) {
    if (!name) return '??';
    return name.trim().split(/\s+/).map(w => w[0]).join('').toUpperCase().slice(0, 2);
}

function openSeaQueryDetails(d) {
    sdmCurrentQueryId = d.query_id;
    document.getElementById('sdmTitle').textContent = d.query_id;
    document.getElementById('sdmStatusPill').textContent = d.status_label;
    document.getElementById('sdmStatusPill').style.background = d.status_color + '1a';
    document.getElementById('sdmStatusPill').style.color = d.status_color;
    document.getElementById('sdmExportBtn').href = d.pdf_url;
    document.getElementById('sdmOpenBtn').href = d.open_url;

    const iconRow = (icon, label, value) => `
        <div class="d-flex align-items-start gap-2 py-2" style="border-bottom:1px solid #f8fafc;">
            <div style="width:30px;height:30px;border-radius:8px;background:#fff7ed;color:#ff8300;display:flex;align-items:center;justify-content:center;font-size:.8rem;flex-shrink:0;"><i class="bi ${icon}"></i></div>
            <div style="flex:1;min-width:0;">
                <div style="font-size:.7rem;color:#94a3b8;">${label}</div>
                <div style="font-size:.84rem;font-weight:700;color:#0f172a;">${value}</div>
            </div>
        </div>`;

    let html = `<div class="row g-3">
        <div class="col-md-5">
            ${iconRow('bi-building-fill', 'Site', d.site)}
            ${iconRow('bi-person-fill', 'Sales Person', d.sales_person)}
            ${iconRow('bi-person-badge-fill', 'Customer', d.customer_name + (d.company_name ? ' — ' + d.company_name : ''))}
            ${iconRow('bi-geo-alt-fill', 'Route', (d.origin_city || '—') + ' → ' + (d.destination_city || '—'))}
            ${iconRow('bi-box-seam-fill', 'Goods', d.goods)}
        </div>
        <div class="col-md-3">
            ${iconRow('bi-bounding-box', 'Total CBM', d.total_cbm + ' m\u00B3')}
            ${iconRow('bi-speedometer2', 'Gross Weight', d.total_weight + ' kg')}
            ${iconRow('bi-boxes', 'Total Qty', d.total_qty)}
        </div>
        <div class="col-md-4">
            <div class="d-flex align-items-start gap-2 py-2" style="border-bottom:1px solid #f8fafc;">
                <div style="width:30px;height:30px;border-radius:8px;background:#fff7ed;color:#ff8300;display:flex;align-items:center;justify-content:center;font-size:.8rem;flex-shrink:0;"><i class="bi bi-calendar3"></i></div>
                <div><div style="font-size:.7rem;color:#94a3b8;">Submitted On</div><div style="font-size:.84rem;font-weight:700;color:#0f172a;">${d.created_at}</div></div>
            </div>
            <div class="mt-2" style="background:#f8fafc;border-radius:10px;padding:12px;">
                <div style="font-size:.66rem;font-weight:700;color:#94a3b8;text-transform:uppercase;margin-bottom:8px;">Created By</div>
                <div class="d-flex align-items-center gap-2">
                    <div style="width:32px;height:32px;border-radius:50%;background:#ff8300;color:#fff;display:flex;align-items:center;justify-content:center;font-size:.7rem;font-weight:800;flex-shrink:0;">${sdmInitials(d.sales_person)}</div>
                    <div>
                        <div style="font-size:.82rem;font-weight:700;color:#0f172a;">${d.sales_person}</div>
                        <div style="font-size:.68rem;color:#94a3b8;">${d.created_at_full}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>`;

    if (d.costed_by) {
        html += `<div class="mt-3 d-flex align-items-center gap-2" style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:12px 16px;font-size:.82rem;color:#166534;">
            <i class="bi bi-check-circle-fill" style="color:#16a34a;"></i>
            <span>COSTED BY <strong>${d.costed_by}</strong> on ${d.costed_at || '—'}</span>
        </div>`;
    }

    if (d.rate_per_kg) {
        html += `<div class="mt-3 d-flex align-items-center justify-content-between" style="background:linear-gradient(90deg,#fff7ed,#ffedd5);border-radius:12px;padding:18px 22px;">
            <div class="d-flex align-items-center gap-3">
                <div style="width:48px;height:48px;border-radius:12px;background:#ff8300;color:#fff;display:flex;align-items:center;justify-content:center;font-size:1.3rem;"><i class="bi bi-wallet-fill"></i></div>
                <div>
                    <div style="font-size:.7rem;font-weight:700;color:#c2410c;text-transform:uppercase;letter-spacing:.3px;">Per KG Cost</div>
                    <div style="font-size:1.6rem;font-weight:800;color:#c2410c;line-height:1.1;">PKR ${Number(d.rate_per_kg).toFixed(2)}</div>
                </div>
            </div>
        </div>`;
    }

    const infoRow = (label, value) => `<div class="lk-row"><span style="color:#64748b;">${label}</span><span style="font-weight:700;color:#0f172a;">${value}</span></div>`;
    html += `<div class="mt-3" style="border:1px solid #f1f5f9;border-radius:12px;padding:14px 18px;">
        <div style="font-size:.72rem;font-weight:800;color:#ff8300;text-transform:uppercase;letter-spacing:.3px;margin-bottom:6px;">Additional Support Info</div>
        ${infoRow('HS Code', d.hs_code || '—')}
        ${infoRow('Valuation Ruling (VR)', d.valuation_ruling || '—')}
        ${infoRow('Duty %', d.duty_percent ? d.duty_percent + '%' : '—')}
    </div>`;

    if (d.quotation_ddp_price || d.quotation_warehouse_price || d.quotation_freight_only_price) {
        html += `<div class="mt-3" style="border:1px solid #f1f5f9;border-radius:12px;padding:14px 18px;">
            <div style="font-size:.72rem;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:.3px;margin-bottom:6px;">Quotation Options</div>
            ${d.quotation_ddp_price ? infoRow('DDP', 'PKR ' + Number(d.quotation_ddp_price).toFixed(2)) : ''}
            ${d.quotation_warehouse_price ? infoRow('Karachi Warehouse', 'PKR ' + Number(d.quotation_warehouse_price).toFixed(2)) : ''}
            ${d.quotation_freight_only_price ? infoRow('Freight Only', 'PKR ' + Number(d.quotation_freight_only_price).toFixed(2)) : ''}
        </div>`;
    }

    if (d.pictures && d.pictures.length) {
        html += `<div class="mt-3">
            <div style="font-size:.72rem;font-weight:800;color:#ff8300;text-transform:uppercase;letter-spacing:.3px;margin-bottom:8px;">Pictures (${d.pictures.length})</div>
            <div class="d-flex gap-2 flex-wrap">`;
        d.pictures.forEach(pic => {
            html += `<div onclick="openSeaQueryLightbox('${pic}')" style="position:relative;width:70px;height:70px;border-radius:10px;overflow:hidden;cursor:pointer;border:1px solid #f1f5f9;">
                <img src="${pic}" style="width:100%;height:100%;object-fit:cover;">
                <div style="position:absolute;top:4px;right:4px;background:rgba(255,255,255,.9);border-radius:5px;width:20px;height:20px;display:flex;align-items:center;justify-content:center;font-size:.6rem;color:#475569;"><i class="bi bi-arrows-angle-expand"></i></div>
            </div>`;
        });
        html += `</div></div>`;
    }

    document.getElementById('sdmBody').innerHTML = html;
    new bootstrap.Modal(document.getElementById('scDetailsModal')).show();
}
</script>
@include('sea-costing._create_modal_scripts')
@endpush
