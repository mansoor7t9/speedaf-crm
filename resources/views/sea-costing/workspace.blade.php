@extends('layouts.app')
@section('title', 'Sea Costing')
@section('content')

<style>
.ws-filter { font-size:.74rem;font-weight:600;color:#475569;background:#fff;border:1px solid #e2e8f0;border-radius:9px;padding:7px 10px; }
.ws-pipe-pill {
    display:flex;flex-direction:column;align-items:center;justify-content:center;
    padding:12px 10px;border-radius:12px;text-decoration:none;transition:all .15s;flex:1;min-width:110px;
}
.ws-pipe-pill:hover { transform:translateY(-1px); }
.ws-query-card { background:#fff;border-radius:14px;margin-bottom:12px;overflow:hidden;box-shadow:0 1px 6px rgba(0,0,0,.06);border:1px solid #f1f5f9;display:flex;transition:box-shadow .15s; }
.ws-query-card:hover { box-shadow:0 6px 18px rgba(0,0,0,.08); }
.ws-card-bar { width:5px;flex-shrink:0; }
.ws-card-body { flex:1;padding:16px 20px; }
.ws-badge { font-size:.66rem;font-weight:700;padding:4px 10px;border-radius:6px;white-space:nowrap;display:inline-flex;align-items:center;gap:4px; }
.ws-action-btn { color:#fff;border:none;padding:8px 18px;border-radius:9px;font-size:.78rem;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:6px;text-decoration:none;white-space:nowrap; }
.ws-goods-line { font-size:.8rem;color:#64748b;margin-top:8px; }
.ws-stat-strip { display:flex;flex-wrap:wrap;gap:16px;margin-top:10px;padding-top:10px;border-top:1px dashed #f1f5f9; }
.ws-stat { font-size:.72rem;color:#94a3b8; }
.ws-stat strong { color:#0f172a;font-size:.78rem; }
.ws-thumb { width:38px;height:38px;border-radius:8px;object-fit:cover;border:1px solid #f1f5f9;cursor:pointer;transition:.15s; }
.ws-thumb:hover { transform:scale(1.08);box-shadow:0 2px 8px rgba(0,0,0,.15); }
.ws-thumb-more { width:38px;height:38px;border-radius:8px;background:#f1f5f9;color:#64748b;display:flex;align-items:center;justify-content:center;font-size:.68rem;font-weight:800; }
.advfilter-toggle { cursor:pointer;font-size:.76rem;font-weight:700;color:#8b5cf6;display:inline-flex;align-items:center;gap:4px; }
</style>

<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
    <div>
        <h1 class="page-title mb-0"><i class="bi bi-clipboard-data-fill me-2" style="color:#8b5cf6;"></i>Sea Costing</h1>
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
    ['info_incomplete', 'Info Incomplete', $counts['info_incomplete'], '#ef4444'],
    ['completed', 'Completed', $counts['completed'], '#16a34a'],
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

{{-- Filters --}}
<form method="GET" class="card mb-3" style="border-radius:14px;padding:14px 16px;">
    <input type="hidden" name="view" value="{{ $view }}">
    <div class="d-flex gap-2 flex-wrap align-items-center">
        <div style="position:relative;flex:1;min-width:200px;">
            <i class="bi bi-search" style="position:absolute;left:11px;top:50%;transform:translateY(-50%);color:#94a3b8;font-size:.75rem;"></i>
            <input type="text" name="search" class="ws-filter" style="width:100%;padding-left:30px;" placeholder="Search Query ID or Sales Person..." value="{{ request('search') }}">
        </div>
        <select name="branch_id" class="ws-filter">
            <option value="">All Sites</option>
            @foreach($branches as $b)
            <option value="{{ $b->id }}" {{ request('branch_id')==$b->id?'selected':'' }}>{{ $b->name }}</option>
            @endforeach
        </select>
        <span class="advfilter-toggle" onclick="document.getElementById('advFilters').classList.toggle('d-none')"><i class="bi bi-sliders"></i> Advanced</span>
        <button class="btn btn-sm" style="background:#8b5cf6;color:#fff;border-radius:9px;font-weight:700;font-size:.74rem;"><i class="bi bi-funnel me-1"></i>Filter</button>
        <a href="{{ route('sea-costing.workspace', ['view'=>$view]) }}" class="btn btn-sm" style="background:#f1f5f9;color:#475569;border-radius:9px;font-weight:700;font-size:.74rem;">Reset</a>
    </div>
    <div id="advFilters" class="d-flex gap-2 flex-wrap align-items-center mt-2 {{ (request('date_from') || request('date_to')) ? '' : 'd-none' }}" style="border-top:1px dashed #f1f5f9;padding-top:12px;">
        <label style="font-size:.72rem;font-weight:700;color:#94a3b8;">Submitted between:</label>
        <input type="date" name="date_from" class="ws-filter" value="{{ request('date_from') }}">
        <span style="color:#cbd5e1;">—</span>
        <input type="date" name="date_to" class="ws-filter" value="{{ request('date_to') }}">
    </div>
</form>

{{-- Query Cards --}}
@php
$statusColors = \App\Models\SeaCostingQuery::$statusColors;
@endphp
@forelse($queries as $q)
@php
    $barColor = $statusColors[$q->status] ?? '#94a3b8';
    $goodsNames = $q->items->pluck('goods_name')->filter()->implode(', ');
    $pictures = $q->items->pluck('product_picture_path')->filter()->map(fn($p) => asset('storage/'.$p))->values();
    $needsCosting = in_array($q->status, ['pending', 'info_incomplete']);
    $costingData = [
        'id' => $q->id,
        'query_id' => $q->query_id,
        'status' => $q->status,
        'save_url' => route('sea-costing.save-costing', $q),
        'incomplete_url' => route('sea-costing.mark-info-incomplete', $q),
        'hs_code' => $q->hs_code,
        'valuation_ruling' => $q->valuation_ruling,
        'duty_percent' => $q->duty_percent,
        'sales_tax_percent' => $q->sales_tax_percent,
        'other_taxes_amount' => $q->other_taxes_amount,
        'freight_rate_per_cbm' => $q->freight_rate_per_cbm,
        'freight_rate_per_kg' => $q->freight_rate_per_kg,
        'min_margin_percent' => $q->min_margin_percent ?? 10,
        'quotation_ddp_price' => $q->quotation_ddp_price,
        'quotation_warehouse_price' => $q->quotation_warehouse_price,
        'quotation_freight_only_price' => $q->quotation_freight_only_price,
        'readonly' => !$needsCosting,
    ];
@endphp
<div class="ws-query-card">
    <div class="ws-card-bar" style="background:{{ $barColor }};"></div>
    <div class="ws-card-body">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
            <div style="flex:1;min-width:0;">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span style="font-weight:800;font-size:.92rem;color:#0f172a;">{{ $q->query_id }}</span>
                    <span class="ws-badge" style="background:{{ $barColor }};color:#fff;">{{ $q->status_label }}</span>
                    <span class="ws-badge" style="background:rgba(99,102,241,.1);color:#6366f1;"><i class="bi bi-geo-alt-fill"></i>{{ $q->branch?->name ?? 'Unassigned Site' }}</span>
                    <span class="ws-badge" style="background:rgba(16,185,129,.1);color:#10b981;"><i class="bi bi-person-badge-fill"></i>{{ $q->salesPerson?->name ?? '—' }}</span>
                    <span class="ws-badge" style="background:rgba(148,163,184,.15);color:#64748b;"><i class="bi bi-calendar3"></i>{{ $q->days_since_submitted }} day{{ $q->days_since_submitted == 1 ? '' : 's' }} ago</span>
                </div>
                <div class="ws-goods-line"><i class="bi bi-box-seam-fill me-1"></i>{{ $goodsNames ?: 'No goods listed' }}</div>

                <div class="ws-stat-strip">
                    <div class="ws-stat">Total CBM<br><strong>{{ number_format($q->total_cbm,3) }} m&sup3;</strong></div>
                    <div class="ws-stat">Gross Weight<br><strong>{{ number_format($q->total_gross_weight,1) }} kg</strong></div>
                    <div class="ws-stat">Qty<br><strong>{{ number_format($q->total_pieces) }}</strong></div>
                    @if($pictures->count())
                    <div class="ws-stat">
                        Pictures<br>
                        <div class="d-flex gap-1 mt-1">
                            @foreach($pictures->take(3) as $pi => $pic)
                            <img src="{{ $pic }}" class="ws-thumb" onclick="openImageLightbox('{{ $pic }}')">
                            @endforeach
                            @if($pictures->count() > 3)
                            <div class="ws-thumb-more">+{{ $pictures->count() - 3 }}</div>
                            @endif
                        </div>
                    </div>
                    @endif
                </div>
            </div>
            <div class="d-flex gap-2 flex-shrink-0">
                <button type="button" class="ws-action-btn" style="background:{{ $needsCosting ? '#ff8300' : '#0ea5e9' }};box-shadow:0 2px 8px {{ $needsCosting ? 'rgba(255,131,0,.35)' : 'rgba(14,165,233,.35)' }};" onclick='openRatesModal(@json($costingData))'>
                    <i class="bi {{ $needsCosting ? 'bi-calculator-fill' : 'bi-eye-fill' }}"></i> {{ $needsCosting ? 'Prepare Rates' : 'View Rates' }}
                </button>
            </div>
        </div>
    </div>
</div>
@empty
<div class="card text-center py-5" style="border-radius:14px;color:#94a3b8;">No queries match these filters</div>
@endforelse

@if($queries->hasPages())<div class="mt-2">{{ $queries->links() }}</div>@endif

{{-- Image Lightbox --}}
<div class="modal fade" id="imgLightbox" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content" style="background:transparent;border:none;">
            <button type="button" class="btn-close btn-close-white ms-auto mb-2" data-bs-dismiss="modal" style="background-color:#fff;border-radius:50%;padding:8px;"></button>
            <img id="lightboxImg" src="" style="width:100%;border-radius:12px;">
        </div>
    </div>
</div>

{{-- Prepare / View Rates Modal --}}
<div class="modal fade" id="ratesModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header" style="border-bottom:1px solid #f1f5f9;">
                <h6 class="modal-title fw-800" id="rmTitle">Prepare Rates</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="rmForm" method="POST">
                @csrf
                <div class="modal-body" style="padding:20px 24px;" id="rmBody">
                    <div class="row g-3">
                        <div class="col-md-4"><label class="ws-flabel">HS Code</label><input type="text" name="hs_code" id="rm_hs_code" class="form-control form-control-sm"></div>
                        <div class="col-md-4"><label class="ws-flabel">Valuation Ruling (VR)</label><input type="text" name="valuation_ruling" id="rm_vr" class="form-control form-control-sm"></div>
                        <div class="col-md-4"><label class="ws-flabel">Min Margin %</label><input type="number" step="0.01" name="min_margin_percent" id="rm_margin" class="form-control form-control-sm"></div>

                        <div class="col-md-4"><label class="ws-flabel">Duty %</label><input type="number" step="0.01" name="duty_percent" id="rm_duty" class="form-control form-control-sm"></div>
                        <div class="col-md-4"><label class="ws-flabel">Sales Tax %</label><input type="number" step="0.01" name="sales_tax_percent" id="rm_tax" class="form-control form-control-sm"></div>
                        <div class="col-md-4"><label class="ws-flabel">Other Taxes (PKR)</label><input type="number" step="0.01" name="other_taxes_amount" id="rm_other" class="form-control form-control-sm"></div>

                        <div class="col-md-6"><label class="ws-flabel">Freight Rate / CBM (PKR)</label><input type="number" step="0.01" name="freight_rate_per_cbm" id="rm_fcbm" class="form-control form-control-sm"></div>
                        <div class="col-md-6"><label class="ws-flabel">Freight Rate / KG (PKR)</label><input type="number" step="0.01" name="freight_rate_per_kg" id="rm_fkg" class="form-control form-control-sm"></div>
                    </div>
                    <hr>
                    <div style="font-size:.8rem;font-weight:800;color:#0f172a;margin-bottom:10px;">Quotation Options</div>
                    <div class="row g-3">
                        <div class="col-md-4"><label class="ws-flabel">DDP (Door Delivered)</label><input type="number" step="0.01" name="quotation_ddp_price" id="rm_ddp" class="form-control form-control-sm"></div>
                        <div class="col-md-4"><label class="ws-flabel">Karachi Warehouse</label><input type="number" step="0.01" name="quotation_warehouse_price" id="rm_wh" class="form-control form-control-sm"></div>
                        <div class="col-md-4"><label class="ws-flabel">Freight Only</label><input type="number" step="0.01" name="quotation_freight_only_price" id="rm_fo" class="form-control form-control-sm"></div>
                    </div>

                    <div id="rmIncompleteBox" class="d-none mt-3" style="background:#fef2f2;border:1px solid #fecaca;border-radius:10px;padding:14px;">
                        <label class="ws-flabel">What's missing? (visible to Sales)</label>
                        <textarea id="rm_reason" class="form-control form-control-sm" rows="2" placeholder="e.g. Need exact goods description, missing declared value..."></textarea>
                    </div>
                </div>
                <div class="modal-footer" style="border-top:1px solid #f1f5f9;" id="rmFooter">
                    <button type="button" class="btn btn-sm btn-outline-danger me-auto" id="rmIncompleteBtn" onclick="toggleIncompleteBox()"><i class="bi bi-exclamation-triangle me-1"></i>Mark Info Incomplete</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm" id="rmSubmitBtn" style="background:#8b5cf6;color:#fff;font-weight:700;">Save Rates</button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<style>.ws-flabel { font-size:.74rem;font-weight:700;color:#475569;margin-bottom:4px;display:block; }</style>
<script>
function openImageLightbox(src) {
    document.getElementById('lightboxImg').src = src;
    new bootstrap.Modal(document.getElementById('imgLightbox')).show();
}

function toggleIncompleteBox() {
    const box = document.getElementById('rmIncompleteBox');
    const isShowing = !box.classList.contains('d-none');
    if (isShowing) {
        box.classList.add('d-none');
    } else {
        box.classList.remove('d-none');
        document.getElementById('rm_reason').focus();
    }
}

let currentIncompleteUrl = '';
const CSRF_TOKEN = '{{ csrf_token() }}';

function openRatesModal(q) {
    document.getElementById('rmTitle').textContent = (q.readonly ? 'View Rates — ' : 'Prepare Rates — ') + q.query_id;
    document.getElementById('rmForm').action = q.save_url;
    currentIncompleteUrl = q.incomplete_url;

    document.getElementById('rm_hs_code').value = q.hs_code || '';
    document.getElementById('rm_vr').value = q.valuation_ruling || '';
    document.getElementById('rm_margin').value = q.min_margin_percent || '';
    document.getElementById('rm_duty').value = q.duty_percent || '';
    document.getElementById('rm_tax').value = q.sales_tax_percent || '';
    document.getElementById('rm_other').value = q.other_taxes_amount || '';
    document.getElementById('rm_fcbm').value = q.freight_rate_per_cbm || '';
    document.getElementById('rm_fkg').value = q.freight_rate_per_kg || '';
    document.getElementById('rm_ddp').value = q.quotation_ddp_price || '';
    document.getElementById('rm_wh').value = q.quotation_warehouse_price || '';
    document.getElementById('rm_fo').value = q.quotation_freight_only_price || '';

    document.getElementById('rmIncompleteBox').classList.add('d-none');
    document.getElementById('rm_reason').value = '';

    // Toggle readonly vs editable
    document.querySelectorAll('#rmBody input').forEach(el => el.disabled = !!q.readonly);
    document.getElementById('rmFooter').style.display = q.readonly ? 'none' : 'flex';

    new bootstrap.Modal(document.getElementById('ratesModal')).show();
}

// If "Mark Info Incomplete" reason box is open and filled, submit to that route instead
document.getElementById('rmForm').addEventListener('submit', function (e) {
    const box = document.getElementById('rmIncompleteBox');
    if (!box.classList.contains('d-none')) {
        const reason = document.getElementById('rm_reason').value.trim();
        if (!reason) {
            e.preventDefault();
            alert('Please describe what info is missing.');
            return;
        }
        e.preventDefault();
        // Build a fresh form pointed at the mark-info-incomplete route
        const f = document.createElement('form');
        f.method = 'POST';
        f.action = currentIncompleteUrl;
        f.innerHTML = '<input type="hidden" name="_token" value="' + CSRF_TOKEN + '">' +
                      '<input type="hidden" name="rejected_reason" value="' + reason.replace(/"/g,'&quot;') + '">';
        document.body.appendChild(f);
        f.submit();
    }
});
</script>
@endpush
