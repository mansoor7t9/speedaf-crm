@extends('layouts.app')
@section('title', 'Sea Query Lookup')
@section('content')

<style>
.lk-result-card { background:#fff;border:1px solid #f1f5f9;border-radius:12px;padding:16px 20px;margin-bottom:10px;transition:.15s;cursor:pointer; }
.lk-result-card:hover { border-color:#ffe4c4;box-shadow:0 4px 14px rgba(255,131,0,.08); }
.lk-status-pill { font-size:.64rem;font-weight:700;padding:3px 10px;border-radius:20px;white-space:nowrap; }
.lk-badge { font-size:.65rem;font-weight:700;padding:3px 9px;border-radius:5px;white-space:nowrap;display:inline-flex;align-items:center;gap:4px; }
.lk-thumb { width:60px;height:60px;border-radius:8px;object-fit:cover;border:1px solid #f1f5f9;cursor:pointer; }
.lk-row { display:flex;justify-content:space-between;padding:9px 0;border-bottom:1px solid #f8fafc;font-size:.84rem; }
.lk-row:last-child { border-bottom:none; }
</style>

<div class="mb-3">
    <h1 class="page-title mb-0"><i class="bi bi-search me-2" style="color:#ff8300;"></i>Sea Query Lookup</h1>
    <p class="page-subtitle mb-0">Search previous sea costing queries — check if a similar shipment has already been quoted</p>
</div>

<form method="GET" class="card mb-4" style="border-radius:14px;padding:20px;">
    <div class="d-flex gap-2">
        <div style="position:relative;flex:1;">
            <i class="bi bi-search" style="position:absolute;left:14px;top:50%;transform:translateY(-50%);color:#94a3b8;"></i>
            <input type="text" name="search" class="form-control" style="padding-left:38px;border-radius:10px;" placeholder="Search by customer name, company name, goods name, or Query ID..." value="{{ request('search') }}" autofocus>
        </div>
        <button class="btn" style="background:#ff8300;color:#fff;border-radius:10px;font-weight:700;padding:10px 24px;"><i class="bi bi-search me-1"></i>Search</button>
    </div>
</form>

@if($searched)
    <div style="font-size:.8rem;color:#94a3b8;margin-bottom:12px;">{{ $results->count() }} result(s) found</div>

    @forelse($results as $q)
    @php
        $pictures = $q->items->pluck('product_picture_path')->filter()->map(fn($p) => asset('storage/'.$p))->values();
        $detailData = [
            'query_id' => $q->query_id,
            'status_label' => $q->status_label,
            'status_color' => $q->status_color,
            'site' => $q->branch?->name ?? 'Unassigned Site',
            'sales_person' => $q->salesPerson?->name ?? '—',
            'customer_name' => $q->customer_name,
            'company_name' => $q->customer?->company_name,
            'origin_city' => $q->origin_city,
            'destination_city' => $q->destination_city,
            'goods' => $q->items->pluck('goods_name')->filter()->implode(', ') ?: '—',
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
        ];
    @endphp
    <div class="lk-result-card" onclick='openLookupDetails(@json($detailData))'>
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
            <div>
                <div class="d-flex align-items-center gap-2">
                    <span style="font-size:.9rem;font-weight:800;color:#0f172a;">{{ $q->query_id }}</span>
                    <span class="lk-status-pill" style="background:{{ $q->status_color }}1a;color:{{ $q->status_color }};">{{ $q->status_label }}</span>
                </div>
                <div style="font-size:.82rem;color:#475569;margin-top:4px;">
                    {{ $q->customer_name }}
                    @if($q->customer?->company_name) — {{ $q->customer->company_name }} @endif
                </div>
                <div style="font-size:.76rem;color:#94a3b8;margin-top:4px;">
                    {{ $q->origin_city }} → {{ $q->destination_city }} &middot;
                    Goods: {{ $q->items->pluck('goods_name')->implode(', ') ?: '—' }}
                </div>
            </div>
            <div class="text-end">
                @if($q->freight_rate_per_kg)<div style="font-size:.72rem;color:#94a3b8;">Per KG: <strong style="color:#ff8300;">PKR {{ number_format($q->freight_rate_per_kg,2) }}</strong></div>@endif
                <div style="font-size:.7rem;color:#cbd5e1;margin-top:4px;">{{ $q->created_at->format('d M Y') }}</div>
            </div>
        </div>
    </div>
    @empty
    <div class="text-center py-5" style="color:#94a3b8;">
        <i class="bi bi-inbox" style="font-size:2rem;"></i>
        <div class="mt-2">No matching queries found — this looks like a new request.</div>
    </div>
    @endforelse
@else
<div class="text-center py-5" style="color:#94a3b8;">
    <i class="bi bi-search" style="font-size:2rem;"></i>
    <div class="mt-2">Search above to find previously quoted sea costing queries.</div>
</div>
@endif

{{-- Full Details Popup --}}
<div class="modal fade" id="lkDetailsModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header" style="border-bottom:1px solid #f1f5f9;">
                <h6 class="modal-title fw-800" id="lkTitle">Query Details</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="lkBody" style="padding:20px 24px;"></div>
            <div class="modal-footer" style="border-top:1px solid #f1f5f9;">
                <a href="#" id="lkExportBtn" class="btn btn-sm" style="background:#f1f5f9;color:#0f172a;border-radius:8px;font-weight:700;" target="_blank"><i class="bi bi-download me-1"></i>Export PDF</a>
                <a href="#" id="lkOpenBtn" class="btn btn-sm" style="background:#ff8300;color:#fff;border-radius:8px;font-weight:700;">Open Full Query</a>
            </div>
        </div>
    </div>
</div>

{{-- Image Lightbox --}}
<div class="modal fade" id="lkImgLightbox" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content" style="background:transparent;border:none;">
            <button type="button" class="btn-close btn-close-white ms-auto mb-2" data-bs-dismiss="modal" style="background-color:#fff;border-radius:50%;padding:8px;"></button>
            <img id="lkLightboxImg" src="" style="width:100%;border-radius:12px;">
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
function lkOpenImage(src) {
    document.getElementById('lkLightboxImg').src = src;
    new bootstrap.Modal(document.getElementById('lkImgLightbox')).show();
}

function openLookupDetails(d) {
    document.getElementById('lkTitle').textContent = d.query_id;
    document.getElementById('lkExportBtn').href = d.pdf_url;
    document.getElementById('lkOpenBtn').href = d.open_url;

    let html = `<div class="mb-3"><span class="lk-badge" style="background:${d.status_color}1a;color:${d.status_color};">${d.status_label}</span></div>`;

    const rows = [
        ['Site', d.site],
        ['Sales Person', d.sales_person],
        ['Customer', d.customer_name + (d.company_name ? ' — ' + d.company_name : '')],
        ['Route', d.origin_city + ' → ' + d.destination_city],
        ['Goods', d.goods],
        ['Total CBM', d.total_cbm + ' m\u00B3'],
        ['Gross Weight', d.total_weight + ' kg'],
        ['Total Qty', d.total_qty],
        ['Submitted On', d.created_at],
    ];
    rows.forEach(([label, val]) => {
        html += `<div class="lk-row"><span style="color:#64748b;">${label}</span><span style="font-weight:700;color:#0f172a;text-align:right;max-width:60%;">${val}</span></div>`;
    });

    if (d.costed_by) {
        html += `<div class="mt-3" style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:10px 14px;font-size:.8rem;color:#166534;"><i class="bi bi-person-check-fill me-1"></i>Costed by <strong>${d.costed_by}</strong> on ${d.costed_at || '—'}</div>`;
    }

    if (d.rate_per_kg) {
        html += `<div style="background:#fff7ed;border-radius:10px;padding:14px 16px;margin-top:12px;text-align:center;">
            <div style="font-size:.7rem;font-weight:700;color:#c2410c;text-transform:uppercase;">Per KG Cost</div>
            <div style="font-size:1.4rem;font-weight:800;color:#c2410c;">PKR ${Number(d.rate_per_kg).toFixed(2)}</div>
        </div>`;
    }

    html += `<div style="font-size:.76rem;font-weight:800;color:#94a3b8;text-transform:uppercase;margin:14px 0 6px;">Additional Support Info</div>`;
    const infoRows = [
        ['HS Code', d.hs_code || '—'],
        ['Valuation Ruling (VR)', d.valuation_ruling || '—'],
        ['Duty %', d.duty_percent ? d.duty_percent + '%' : '—'],
    ];
    infoRows.forEach(([label, val]) => {
        html += `<div class="lk-row"><span style="color:#64748b;">${label}</span><span style="font-weight:700;color:#0f172a;">${val}</span></div>`;
    });

    if (d.quotation_ddp_price || d.quotation_warehouse_price || d.quotation_freight_only_price) {
        html += `<div style="font-size:.76rem;font-weight:800;color:#94a3b8;text-transform:uppercase;margin:14px 0 6px;">Quotation Options</div>`;
        if (d.quotation_ddp_price) html += `<div class="lk-row"><span style="color:#64748b;">DDP</span><span style="font-weight:700;color:#0f172a;">PKR ${Number(d.quotation_ddp_price).toFixed(2)}</span></div>`;
        if (d.quotation_warehouse_price) html += `<div class="lk-row"><span style="color:#64748b;">Karachi Warehouse</span><span style="font-weight:700;color:#0f172a;">PKR ${Number(d.quotation_warehouse_price).toFixed(2)}</span></div>`;
        if (d.quotation_freight_only_price) html += `<div class="lk-row"><span style="color:#64748b;">Freight Only</span><span style="font-weight:700;color:#0f172a;">PKR ${Number(d.quotation_freight_only_price).toFixed(2)}</span></div>`;
    }

    if (d.pictures && d.pictures.length) {
        html += `<div style="font-size:.76rem;font-weight:800;color:#94a3b8;text-transform:uppercase;margin:14px 0 6px;">Pictures</div><div class="d-flex gap-2 flex-wrap">`;
        d.pictures.forEach(pic => {
            html += `<img src="${pic}" class="lk-thumb" onclick="lkOpenImage('${pic}')">`;
        });
        html += `</div>`;
    }

    document.getElementById('lkBody').innerHTML = html;
    new bootstrap.Modal(document.getElementById('lkDetailsModal')).show();
}
</script>
@endpush
