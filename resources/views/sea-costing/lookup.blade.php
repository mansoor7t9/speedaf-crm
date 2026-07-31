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
            'created_at_full' => $q->created_at->format('d M Y, h:i A'),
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
            <div class="modal-header" style="border-bottom:1px solid #f1f5f9;padding:20px 24px;">
                <div class="d-flex align-items-center gap-3">
                    <div style="width:44px;height:44px;border-radius:10px;background:#fff7ed;color:#ff8300;display:flex;align-items:center;justify-content:center;font-size:1.2rem;flex-shrink:0;"><i class="bi bi-file-earmark-text-fill"></i></div>
                    <div class="d-flex align-items-center gap-2">
                        <h5 class="modal-title fw-800 mb-0" id="lkTitle" style="font-size:1.15rem;"></h5>
                        <span id="lkStatusPill" class="lk-status-pill"></span>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <div class="dropdown">
                        <button class="btn btn-sm btn-outline-secondary" style="border-radius:8px;width:34px;height:34px;" data-bs-toggle="dropdown"><i class="bi bi-three-dots-vertical"></i></button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="#" onclick="lkCopyQueryId(event)"><i class="bi bi-clipboard me-2"></i>Copy Query ID</a></li>
                        </ul>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
            </div>
            <div class="modal-body" id="lkBody" style="padding:24px;"></div>
            <div class="modal-footer" style="border-top:1px solid #f1f5f9;">
                <a href="#" id="lkExportBtn" class="btn btn-sm" style="background:#f1f5f9;color:#0f172a;border-radius:8px;font-weight:700;" target="_blank"><i class="bi bi-download me-1"></i>Export PDF</a>
                <a href="#" id="lkOpenBtn" class="btn btn-sm" style="background:#ff8300;color:#fff;border-radius:8px;font-weight:700;">Open Full Query <i class="bi bi-arrow-right ms-1"></i></a>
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
let lkCurrentQueryId = '';

function lkCopyQueryId(e) {
    e.preventDefault();
    navigator.clipboard.writeText(lkCurrentQueryId).then(() => {
        e.target.closest('a').innerHTML = '<i class="bi bi-check2 me-2"></i>Copied!';
    });
}

function lkInitials(name) {
    if (!name) return '??';
    return name.trim().split(/\s+/).map(w => w[0]).join('').toUpperCase().slice(0, 2);
}

function lkOpenImage(src) {
    document.getElementById('lkLightboxImg').src = src;
    new bootstrap.Modal(document.getElementById('lkImgLightbox')).show();
}

function openLookupDetails(d) {
    lkCurrentQueryId = d.query_id;
    document.getElementById('lkTitle').textContent = d.query_id;
    document.getElementById('lkStatusPill').textContent = d.status_label;
    document.getElementById('lkStatusPill').style.background = d.status_color + '1a';
    document.getElementById('lkStatusPill').style.color = d.status_color;
    document.getElementById('lkExportBtn').href = d.pdf_url;
    document.getElementById('lkOpenBtn').href = d.open_url;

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
            ${iconRow('bi-geo-alt-fill', 'Route', d.origin_city + ' → ' + d.destination_city)}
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
                    <div style="width:32px;height:32px;border-radius:50%;background:#ff8300;color:#fff;display:flex;align-items:center;justify-content:center;font-size:.7rem;font-weight:800;flex-shrink:0;">${lkInitials(d.sales_person)}</div>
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
            html += `<div onclick="lkOpenImage('${pic}')" style="position:relative;width:70px;height:70px;border-radius:10px;overflow:hidden;cursor:pointer;border:1px solid #f1f5f9;">
                <img src="${pic}" style="width:100%;height:100%;object-fit:cover;">
                <div style="position:absolute;top:4px;right:4px;background:rgba(255,255,255,.9);border-radius:5px;width:20px;height:20px;display:flex;align-items:center;justify-content:center;font-size:.6rem;color:#475569;"><i class="bi bi-arrows-angle-expand"></i></div>
            </div>`;
        });
        html += `</div></div>`;
    }

    document.getElementById('lkBody').innerHTML = html;
    new bootstrap.Modal(document.getElementById('lkDetailsModal')).show();
}
</script>
@endpush
