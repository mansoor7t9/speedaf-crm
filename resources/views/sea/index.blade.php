@extends('layouts.app')
@section('title','By Sea Orders')
@section('content')

<style>
.next-btn { font-size:.72rem;padding:5px 14px;border-radius:20px;font-weight:600;cursor:pointer;border:none;white-space:nowrap; }
.del-btn  { width:26px;height:26px;border-radius:6px;border:1px solid rgba(239,68,68,.3);background:rgba(239,68,68,.06);color:#ef4444;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:.75rem; }

/* ── Dense data table (Speedaf OPA-style) ───────────────── */
.filter-grid { display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:10px 12px;align-items:end; }
.filter-field label { display:block;font-size:.62rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.4px;margin-bottom:4px; }
.filter-field .form-control,
.filter-field .form-select { height:34px;font-size:.78rem;border-radius:8px;width:100%; }
.filter-actions { display:flex;gap:8px; }

/* ── Summary strip (matches By Air Orders) ─── */
.oa-summary {
    display:flex; gap:0; margin-bottom:16px; border-radius:16px; overflow:hidden;
    background:linear-gradient(135deg, rgba(255,131,0,.08), rgba(255,131,0,.015));
    border:1px solid var(--border);
}
.oa-summary-item { flex:1; padding:18px 24px; border-right:1px solid var(--border); }
.oa-summary-item:last-child { border-right:none; }
.oa-summary-value { font-size:1.5rem; font-weight:800; color:var(--dark); line-height:1; }
.oa-summary-label { font-size:.66rem; font-weight:700; color:var(--text-muted); text-transform:uppercase; letter-spacing:.6px; margin-top:5px; }

/* ── Unified pipeline (matches By Air Orders) ── */
.oa-card { background:#fff; border:1px solid var(--border); border-radius:16px; overflow:hidden; }
.oa-pipeline { display:flex; gap:4px; padding:14px 20px; overflow-x:auto; border-bottom:1px solid var(--border); }
.oa-pipeline::-webkit-scrollbar { height:0; }
.oa-tab {
    display:flex; align-items:center; gap:7px; padding:8px 14px; border-radius:10px;
    font-size:.78rem; font-weight:700; color:var(--text-muted); text-decoration:none; white-space:nowrap;
    transition:all .15s;
}
.oa-tab:hover { background:var(--bg-tint); color:var(--dark); }
.oa-tab.active { background:#ff8300; color:#fff; box-shadow:0 2px 8px rgba(255,131,0,.3); }
.oa-tab .cnt { font-size:.68rem; opacity:.75; font-weight:700; }
.oa-tab.active .cnt { opacity:.9; }

.crm-table-card { border:1px solid #f1f5f9;border-radius:12px;background:#fff;overflow:hidden; }
.crm-table-wrap { overflow-x:auto; }
.crm-table { width:100%;border-collapse:collapse;font-size:.8rem;min-width:2200px; }
.crm-table thead th {
    position:sticky;top:0;background:#fafafa;z-index:1;white-space:nowrap;
    font-size:.65rem;font-weight:700;text-transform:uppercase;letter-spacing:.6px;
    color:#94a3b8;padding:9px 12px;border-bottom:1px solid #e2e8f0;text-align:left;
}
.crm-table tbody td { padding:8px 12px;vertical-align:middle;border-bottom:1px solid #f1f5f9;white-space:nowrap; }
.crm-table tbody tr:nth-child(even) { background:#fbfcfe; }
.crm-table tbody tr:hover { background:#f0f9ff; }
.order-num { font-weight:700;font-size:.82rem;color:#0f172a;text-decoration:none; }
.order-num:hover { color:#0ea5e9; }
.sub-code { font-size:.65rem;color:#94a3b8;margin-top:2px; }
.mini-badge { font-size:.6rem;font-weight:700;padding:1px 6px;border-radius:4px;margin-left:4px;white-space:nowrap; }
.status-text { font-size:.76rem;font-weight:700;display:inline-flex;align-items:center;gap:5px; }
.status-dot { width:7px;height:7px;border-radius:50%;display:inline-block;flex-shrink:0; }
.cust-name { font-weight:600;font-size:.8rem;color:#0f172a; }
.cust-sub { font-size:.68rem;color:#94a3b8; }
.track-code { font-size:.7rem;background:#e0f2fe;color:#0369a1;padding:1px 6px;border-radius:4px;font-family:monospace; }
.track-more { font-size:.65rem;color:#94a3b8;margin-left:2px; }
.row-actions { display:flex;gap:4px;align-items:center;flex-wrap:nowrap; }
.icon-btn {
    width:26px;height:26px;border-radius:6px;border:1px solid #e2e8f0;background:#fff;color:#64748b;
    display:flex;align-items:center;justify-content:center;font-size:.75rem;text-decoration:none;
    cursor:pointer;transition:all .15s;flex-shrink:0;
}
.icon-btn:hover { background:#f8fafc;color:#0f172a;border-color:#cbd5e1; }
.icon-btn.next-icon { color:#fff;border:none;box-shadow:0 2px 6px rgba(0,0,0,.15); }
.icon-btn.del-icon { border-color:rgba(239,68,68,.3);background:rgba(239,68,68,.06);color:#ef4444; }
.icon-btn.del-icon:hover { background:rgba(239,68,68,.12); }
.crm-table-empty { padding:56px 20px;text-align:center; }

/* ── New Sea Order modal: client-mode toggle + field labels ── */
.mode-btn { flex: 1; padding: 14px 10px; border-radius: 12px; border: 2px solid #e2e8f0; background: #fff; cursor: pointer; font-weight: 700; font-size: .82rem; transition: all .15s; text-align: center; }
.mode-btn.active-existing { border-color: #ff8300; background: #fff7ed; box-shadow: 0 3px 10px rgba(255,131,0,.15); }
.mode-btn.active-new { border-color: #10b981; background: #f0fdf4; box-shadow: 0 3px 10px rgba(16,185,129,.15); }
.field-label { font-size: .74rem; font-weight: 700; color: #475569; margin-bottom: 4px; display: block; }

/* ── Scroll-locked page layout: only the table rows scroll ──
   Height is set by JS (seaLockHeight below) instead of a hardcoded vh
   calc, because the real offset (topbar + recent-pages bar + page
   padding + any flash message) varies and a fixed guess let the whole
   page scroll instead of just the table body. ── */
.sea-scroll-lock { display:flex; flex-direction:column; overflow:hidden; }
.sea-fixed-top { flex-shrink:0; }
.sea-fixed-bottom { flex-shrink:0; }
.sea-table-card { flex:1; min-height:0; display:flex; flex-direction:column; }
.sea-table-card .oa-pipeline { flex-shrink:0; }
.sea-scroll-body { flex:1; min-height:0; overflow:auto; }
.crm-table thead th { position:sticky; top:0; z-index:2; }

/* ── Center-align all table content ── */
.crm-table thead th,
.crm-table tbody td { text-align:center; }
.crm-table tbody td .cust-name,
.crm-table tbody td .cust-sub,
.crm-table tbody td .track-more,
.crm-table tbody td .sub-code,
.crm-table tbody td .status-text { text-align:center; justify-content:center; }
.crm-table tbody td .status-text { display:inline-flex; align-items:center; }
.crm-table tbody td .row-actions { justify-content:center; }
</style>

{{-- Filters --}}
<div class="sea-scroll-lock">
<div class="sea-fixed-top">
<div class="card mb-3 p-3">
    <form method="GET" class="filter-grid">
        <div class="filter-field" style="grid-column:span 2;">
            <label>Search</label>
            <div class="input-group">
                <span class="input-group-text border-end-0 bg-white" style="height:34px;"><i class="bi bi-search" style="font-size:.75rem;color:#94a3b8;"></i></span>
                <input type="text" name="search" class="form-control border-start-0" placeholder="Order #, customer, BL#, container..." value="{{ request('search') }}" style="height:34px;">
            </div>
        </div>
        <div class="filter-field">
            <label>Status</label>
            <select name="status" class="form-select">
                <option value="">All Status</option>
                @foreach($statuses as $k=>$v)
                <option value="{{ $k }}" {{ request('status')===$k?'selected':'' }}>{{ $v['label'] }}</option>
                @endforeach
            </select>
        </div>
        @if(auth()->user()->canViewAllData())
        <div class="filter-field">
            <label>Staff</label>
            <select name="employee_id" class="form-select">
                <option value="">All Staff</option>
                @foreach($employees as $emp)
                <option value="{{ $emp->id }}" {{ request('employee_id')==$emp->id?'selected':'' }}>{{ $emp->name }}</option>
                @endforeach
            </select>
        </div>
        @endif
        {{-- Container Number Filter --}}
        @if($containerNumbers->count() > 0)
        <div class="filter-field">
            <label>Container</label>
            <select name="container_number" class="form-select">
                <option value="">All Containers</option>
                @foreach($containerNumbers as $cn)
                <option value="{{ $cn }}" {{ request('container_number')===$cn?'selected':'' }}>{{ $cn }}</option>
                @endforeach
            </select>
        </div>
        @endif
        {{-- Shipped By Filter --}}
        @if($vesselNames->count() > 0)
        <div class="filter-field">
            <label>Shipped By</label>
            <select name="vessel_name" class="form-select">
                <option value="">All</option>
                @foreach($vesselNames as $v)
                <option value="{{ $v }}" {{ request('vessel_name')===$v?'selected':'' }}>{{ $v }}</option>
                @endforeach
            </select>
        </div>
        @endif
        <div class="filter-field filter-actions">
            <label>&nbsp;</label>
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-crm" style="height:34px;"><i class="bi bi-search me-1"></i>Search</button>
                <a href="{{ route('sea.index') }}" class="btn btn-outline-secondary" style="height:34px;display:flex;align-items:center;"><i class="bi bi-x"></i></a>
            </div>
        </div>
        <div class="filter-field filter-actions">
            <label>&nbsp;</label>
            <div class="d-flex gap-2">
                <button type="button" onclick="openExportModal()" class="btn btn-outline-secondary" style="height:34px;white-space:nowrap;">
                    <i class="bi bi-download me-1"></i>Export
                </button>
                <button type="button" class="btn btn-crm" style="height:34px;white-space:nowrap;display:flex;align-items:center;" data-bs-toggle="modal" data-bs-target="#newSeaOrderModal">
                    <i class="bi bi-plus me-1"></i>New Sea Order
                </button>
            </div>
        </div>
    </form>
</div>

{{-- Summary strip (matches By Air Orders) --}}
<div class="oa-summary">
    <div class="oa-summary-item">
        <div class="oa-summary-value">{{ $totals['count'] }}</div>
        <div class="oa-summary-label">Total Waybills</div>
    </div>
    <div class="oa-summary-item">
        <div class="oa-summary-value">{{ number_format($totals['weight'],2) }} <span style="font-size:.9rem;font-weight:700;">kg</span></div>
        <div class="oa-summary-label">Total Gross Weight</div>
    </div>
    <div class="oa-summary-item">
        <div class="oa-summary-value">{{ number_format($totals['cbm'],2) }} <span style="font-size:.9rem;font-weight:700;">CBM</span></div>
        <div class="oa-summary-label">Total CBM</div>
    </div>
    <div class="oa-summary-item">
        <div class="oa-summary-value" style="color:#10b981;">PKR {{ number_format($totals['amount']) }}</div>
        <div class="oa-summary-label">Total Revenue</div>
    </div>
</div>

{{-- Orders Table --}}
</div>
<div class="crm-table-card sea-table-card">
    {{-- Status pipeline (matches By Air Orders) --}}
    <div class="oa-pipeline">
        @php
        // Tabs use the exact same status keys/wording the customer sees on the
        // public tracking site (TrackingApiController::SEA_FLOW_KEYS), including
        // the container-driven sub-steps (Goods Dispatched to Port, Vessel
        // Departed from Port, Goods Arrived at Port) — not just the coarser
        // internal sea_status list.
        $chargeUnitLabels = ['kg'=>'Per KG','piece'=>'Per Piece','cbm'=>'Per CBM','all_in'=>'All In'];
        @endphp
        <a href="{{ route('sea.index') }}" class="oa-tab {{ !request('status') ? 'active' : '' }}">All <span class="cnt">{{ $stats['total'] ?? 0 }}</span></a>
        @foreach(\App\Http\Controllers\TrackingApiController::SEA_FLOW_KEYS as $status)
        <a href="{{ route('sea.index') }}?status={{ $status }}" class="oa-tab {{ request('status')===$status ? 'active' : '' }}">{{ \App\Http\Controllers\TrackingApiController::seaStatusLabel($status) }} <span class="cnt">{{ $stats[$status] ?? 0 }}</span></a>
        @endforeach
    </div>
<div class="crm-table-wrap sea-scroll-body">
<table class="crm-table">
    <thead>
        <tr>
            <th style="width:28px;"><input type="checkbox" onclick="document.querySelectorAll('.order-check').forEach(c=>c.checked=this.checked)"></th>
            <th>Order #</th>
            <th>Sales</th>
            <th>Order Date</th>
            <th>Inbound Date</th>
            <th>CN Tracking</th>
            <th>Warehouse</th>
            <th>Container #</th>
            <th>ETA</th>
            <th class="text-end">Transit Days</th>
            <th>Status</th>
            <th>Customer Name</th>
            <th>Number</th>
            <th>Goods</th>
            <th class="text-end">Qty</th>
            <th class="text-end">CTN</th>
            <th class="text-end">Gross Weight</th>
            <th class="text-end">CBM</th>
            <th>Costing Team</th>
            <th>Charge Unit</th>
            <th class="text-end">Charge</th>
            <th class="text-end">Total Amount</th>
            <th style="width:150px;">Actions</th>
        </tr>
    </thead>
    <tbody>
@forelse($orders as $order)
@php
$seaStatus = $order->sea_status ?? 'pending';
$resolvedStatus = \App\Http\Controllers\TrackingApiController::resolveSeaStatusKey($order);
$sc = \App\Http\Controllers\TrackingApiController::seaStatusColor($resolvedStatus);
$nextSt = \App\Http\Controllers\SeaOrderController::nextSeaStatus($seaStatus);
$nextLabel = $nextSt ? \App\Http\Controllers\TrackingApiController::seaStatusLabel($nextSt) : null;
$firstItem = $order->items->first();
$totalItems = $order->items->count();
$inboundDt = $order->inbound_date ? \Carbon\Carbon::parse($order->inbound_date) : null;
$daysInTransit = $inboundDt ? (int) $inboundDt->diffInDays(now()) : null;
$loadingStartedAt = $order->history->where('new_status','loading')->sortBy('created_at')->first();
$daysSinceLoading = $loadingStartedAt ? (int) \Carbon\Carbon::parse($loadingStartedAt->created_at)->diffInDays(now()) : null;
$totalQty = $order->items->sum('quantity');
$totalCtn = $order->items->sum('cartons');
$seaEditMeta = [
    'id' => $order->id,
    'order_number' => $order->order_number,
    'origin_city' => $order->origin_city,
    'destination_city' => $order->destination_city,
    'eta_date' => $order->eta_date ? \Carbon\Carbon::parse($order->eta_date)->format('Y-m-d') : '',
    'cargo_description' => $order->cargo_description,
    'assigned_to' => $order->assigned_to,
    'charge_unit' => $order->charge_unit ?? 'kg',
    'charge_rate' => $order->charge_rate ?? 0,
    'cost_rate' => $order->cost_rate ?? 0,
    'total_weight_kg' => $order->total_weight_kg ?? 0,
    'total_cbm' => $order->total_cbm ?? 0,
    'total_pieces' => $order->total_pieces ?? 0,
];
@endphp
        <tr id="sea-row-{{ $order->id }}"
            data-packing="{{ $order->packing_list_path ? '1' : '' }}"
            data-charge-rate="{{ $order->charge_rate ?? 0 }}"
            data-charge-unit="{{ $order->charge_unit ?? 'kg' }}"
            data-items='@json($order->items->map(fn($it) => ["name"=>$it->product_name,"cn"=>$it->china_tracking_number??""]))'>
            <td><input type="checkbox" class="order-check" value="{{ $order->id }}"></td>
            <td>
                <a href="{{ route('sea.show', $order) }}" class="order-num">{{ $order->order_number }}</a>
                @if($order->branch)<span class="mini-badge" style="background:rgba(99,102,241,.1);color:#6366f1;" title="{{ $order->branch->name }}">{{ $order->branch->code }}</span>@endif
                @if($order->payment_received)<span class="mini-badge" style="background:rgba(16,185,129,.1);color:#10b981;"><i class="bi bi-check-circle-fill"></i></span>@endif
                @if($order->cple_tracking_number && $order->cple_tracking_number !== $order->order_number)<div class="sub-code">CPLE: {{ $order->cple_tracking_number }}</div>@endif
            </td>
            <td>{{ $order->assignedTo->name ?? '—' }}</td>
            <td>{{ $order->created_at->format('d M Y') }}</td>
            <td>{{ $inboundDt ? $inboundDt->format('d M Y') : '—' }}</td>
            <td>
                @if($cnTr = $firstItem->china_tracking_number ?? null)
                <code class="track-code" style="background:rgba(16,185,129,.08);color:#10b981;">{{ $cnTr }}</code>
                @else
                <span class="track-more">—</span>
                @endif
                @if($totalItems > 1)<div class="track-more">+{{ $totalItems-1 }} more item{{ $totalItems-1>1?'s':'' }}</div>@endif
            </td>
            <td>{{ $order->origin_city ?? '—' }}</td>
            <td>
                @if($order->container_number)
                <code class="track-code" style="background:rgba(99,102,241,.1);color:#6366f1;"><i class="bi bi-box2-fill"></i> {{ $order->container_number }}</code>
                @if($order->vessel_name)<div class="track-more">{{ $order->vessel_name }}</div>@endif
                @else
                <span class="track-more">—</span>
                @endif
            </td>
            <td>{{ $order->eta_date ? \Carbon\Carbon::parse($order->eta_date)->format('d M Y') : '—' }}</td>
            <td class="text-end">{{ $daysInTransit !== null ? $daysInTransit.'d' : '—' }}</td>
            <td>
                <span class="status-text" style="color:{{ $sc }};"><span class="status-dot" style="background:{{ $sc }};"></span>{{ \App\Http\Controllers\TrackingApiController::seaStatusLabel($resolvedStatus) }}</span>
                @if($daysSinceLoading !== null && in_array($seaStatus, ['loading','arrived','customs']))
                <div class="track-more" style="color:#6366f1;"><i class="bi bi-ship"></i> {{ $daysSinceLoading }}d since loading</div>
                @endif
            </td>
            <td>{{ $order->customer->name ?? 'Deleted Customer' }}</td>
            <td>{{ $order->customer->mobile ?? '—' }}</td>
            <td>
                {{ $firstItem->product_name ?? '—' }}
                @if($totalItems > 1)<div class="track-more">+{{ $totalItems-1 }} more item{{ $totalItems-1>1?'s':'' }}</div>@endif
            </td>
            <td class="text-end">{{ $totalQty > 0 ? $totalQty : '—' }}</td>
            <td class="text-end">{{ $totalCtn > 0 ? $totalCtn : '—' }}</td>
            <td class="text-end">{{ $order->total_weight_kg > 0 ? number_format($order->total_weight_kg,2).' kg' : '—' }}</td>
            <td class="text-end">{{ $order->total_cbm > 0 ? number_format($order->total_cbm,3) : '—' }}</td>
            <td>{{ $order->costing_team ?? '—' }}</td>
            <td>{{ $chargeUnitLabels[$order->charge_unit] ?? ($order->charge_unit ?? '—') }}</td>
            <td class="text-end">{{ $order->charge_rate > 0 ? 'PKR '.number_format($order->charge_rate,2) : '—' }}</td>
            <td class="text-end" style="font-weight:700;color:{{ $order->total_amount>0?'#ff8300':'#cbd5e1' }};">{{ $order->total_amount > 0 ? 'PKR '.number_format($order->total_amount) : '—' }}</td>
            <td>
                <div class="row-actions">
                    <a href="{{ route('sea.show', $order) }}" class="icon-btn" title="View"><i class="bi bi-eye"></i></a>
                    <button type="button" class="icon-btn" title="Edit" onclick="openEditSeaModal({!! htmlspecialchars(json_encode($seaEditMeta), ENT_QUOTES) !!})"><i class="bi bi-pencil"></i></button>
                    @if($order->invoice_id)
                    <a href="{{ route('invoices.show', $order->invoice_id) }}" class="icon-btn" style="color:#10b981;border-color:rgba(16,185,129,.3);" title="Invoice"><i class="bi bi-receipt"></i></a>
                    @endif
                    <button onclick="seaDelete({{ $order->id }},'{{ $order->order_number }}')" class="icon-btn del-icon" title="Delete"><i class="bi bi-trash3"></i></button>
                </div>
            </td>
        </tr>
@empty
        <tr>
            <td colspan="23">
                <div class="crm-table-empty">
                    <i class="bi bi-water" style="font-size:2.5rem;color:#e2e8f0;display:block;margin-bottom:10px;"></i>
                    <div style="color:#94a3b8;font-size:.88rem;">No sea orders found</div>
                    <div class="mt-3"><a href="{{ route('sea.create') }}" class="btn btn-crm btn-sm">Create First Sea Order</a></div>
                </div>
            </td>
        </tr>
@endforelse
    </tbody>
</table>
</div>
</div>

<div class="sea-fixed-bottom">
<div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">
    <div style="font-size:.78rem;color:#94a3b8;">Total {{ $orders->total() }} sea orders</div>
    @if($orders->hasPages())
    {{ $orders->withQueryString()->links('pagination::bootstrap-5') }}
    @endif
</div>
</div>
</div>

<script>
(function() {
    function seaLockHeight() {
        var el = document.querySelector('.sea-scroll-lock');
        if (!el) return;
        var top = el.getBoundingClientRect().top;
        var h = window.innerHeight - top - 16;
        el.style.height = Math.max(h, 300) + 'px';
    }
    window.addEventListener('resize', seaLockHeight);
    document.addEventListener('DOMContentLoaded', seaLockHeight);
    seaLockHeight();
    setTimeout(seaLockHeight, 300); // re-measure after fonts/late layout settle
})();
</script>

{{-- New Sea Order Modal --}}
<div class="modal fade" id="newSeaOrderModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered" style="max-width:640px;">
    <form action="{{ route('sea.store') }}" method="POST" class="modal-content" style="border-radius:18px;border:none;overflow:hidden;">
      @csrf
      <input type="hidden" name="customer_id" id="sm_selectedCustomerId">
      <input type="hidden" name="is_new_customer" id="sm_isNewCustomer" value="1">
      <input type="hidden" name="destination_city" value="Pakistan">
      <div class="modal-header border-0 px-4 pt-4 pb-3" style="background:#fff7ed;">
        <div>
          <h6 class="modal-title fw-800" style="font-size:1.05rem;">New Sea Order</h6>
          <div style="font-size:.78rem;color:#94a3b8;">Create a China &rarr; Pakistan sea shipment</div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body px-4 py-3" style="max-height:70vh;overflow-y:auto;">

        <div style="font-size:.68rem;font-weight:800;color:#ff8300;text-transform:uppercase;letter-spacing:.5px;margin-bottom:8px;">Client</div>
        <div class="d-flex gap-2 mb-3">
          <button type="button" id="sm_btn_existing" onclick="smSetMode('existing')" class="mode-btn" style="padding:10px 12px;">
            <i class="bi bi-person-check-fill d-block mb-1" style="font-size:1.1rem;color:#ff8300;"></i>Existing Client
          </button>
          <button type="button" id="sm_btn_new" onclick="smSetMode('new')" class="mode-btn active-new" style="padding:10px 12px;">
            <i class="bi bi-person-plus-fill d-block mb-1" style="font-size:1.1rem;color:#10b981;"></i>New Client
          </button>
        </div>

        <div id="sm_existingSection" style="display:none;">
          <div class="input-group mb-2">
            <span class="input-group-text border-end-0 bg-white"><i class="bi bi-search" style="font-size:.8rem;color:#94a3b8;"></i></span>
            <input type="text" id="sm_customerSearch" class="form-control border-start-0" placeholder="Search by name, mobile, or company..." autocomplete="off" oninput="smSearchCustomers(this.value)">
          </div>
          <div id="sm_customerDropdown" style="display:none;border:1px solid #e2e8f0;border-radius:10px;background:#fff;box-shadow:0 8px 24px rgba(0,0,0,.12);max-height:200px;overflow-y:auto;z-index:2000;position:relative;"></div>
          <div id="sm_selectedCard" style="display:none;background:#fff7ed;border:1.5px solid #ffd8ad;border-radius:10px;padding:12px 16px;margin-top:8px;align-items:center;gap:12px;">
            <div id="sm_selAvatar" style="width:38px;height:38px;border-radius:10px;background:#ff8300;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:.8rem;flex-shrink:0;">?</div>
            <div style="flex:1;"><div id="sm_selName" class="fw-700" style="font-size:.85rem;"></div><div id="sm_selInfo" style="font-size:.74rem;color:#94a3b8;"></div></div>
            <button type="button" onclick="smClearCustomer()" style="background:none;border:none;color:#94a3b8;cursor:pointer;font-size:1.2rem;">&times;</button>
          </div>
        </div>

        <div id="sm_newSection">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="field-label">Full Name *</label>
              <input type="text" name="new_customer[name]" class="form-control" placeholder="Customer full name">
            </div>
            <div class="col-md-6">
              <label class="field-label">Mobile Number *</label>
              <input type="text" name="new_customer[mobile]" class="form-control" placeholder="03XX-XXXXXXX">
            </div>
            <div class="col-md-6">
              <label class="field-label">Company Name</label>
              <input type="text" name="new_customer[company_name]" class="form-control" placeholder="Optional">
            </div>
            <div class="col-md-6">
              <label class="field-label">Email</label>
              <input type="email" name="new_customer[email]" class="form-control" placeholder="Optional">
            </div>
            <div class="col-12">
              <label class="field-label">Address</label>
              <input type="text" name="new_customer[address]" class="form-control" placeholder="Street address, area...">
            </div>
          </div>
        </div>

        <hr class="my-3">
        <div style="font-size:.68rem;font-weight:800;color:#ff8300;text-transform:uppercase;letter-spacing:.5px;margin-bottom:8px;">Assignment</div>
        <div class="row g-3">
          <div class="col-md-4">
            <label class="field-label">Sales Person *</label>
            <select name="assigned_to" class="form-select" required>
              <option value="">Select sales person</option>
              @foreach($employees as $emp)
              <option value="{{ $emp->id }}" {{ auth()->id()==$emp->id?'selected':'' }}>{{ $emp->name }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-md-4">
            <label class="field-label">Costing Team</label>
            <select name="costing_team" class="form-select">
              <option value="">Select costing team</option>
              @foreach($costingTeams as $key => $labelName)
              <option value="{{ $key }}">{{ $labelName }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-md-4">
            <label class="field-label">China Warehouse *</label>
            <input type="text" name="origin_city" class="form-control" value="Yiwu" required>
          </div>
        </div>

        <hr class="my-3">
        <div style="font-size:.68rem;font-weight:800;color:#ff8300;text-transform:uppercase;letter-spacing:.5px;margin-bottom:8px;">Shipment Details</div>
        <div class="row g-3">
          <div class="col-md-8">
            <label class="field-label">Goods Name</label>
            <input type="text" name="items[0][product_name]" class="form-control" placeholder="e.g. Garments, Electronics">
          </div>
          <div class="col-md-4">
            <label class="field-label">Qty</label>
            <input type="number" name="items[0][quantity]" class="form-control" value="1" min="1">
          </div>
          <div class="col-md-12">
            <label class="field-label">Chinese Tracking Number</label>
            <input type="text" name="items[0][china_tracking_number]" class="form-control" placeholder="e.g. SF1234567890CN">
          </div>
        </div>

        <hr class="my-3">
        <div style="font-size:.68rem;font-weight:800;color:#ff8300;text-transform:uppercase;letter-spacing:.5px;margin-bottom:8px;">Charges</div>
        <div class="row g-3">
          <div class="col-md-3">
            <label class="field-label">Charge Unit *</label>
            <select name="charge_unit" id="sm_chargeUnit" class="form-select" required onchange="smCalcTotal()">
              <option value="kg">Per KG</option>
              <option value="piece">Per Piece</option>
              <option value="cbm">Per CBM</option>
              <option value="all_in">All In (flat rate)</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="field-label" style="color:#ef4444;">Cost Rate (PKR)</label>
            <input type="number" step="0.01" name="cost_rate" id="sm_costRate" class="form-control" placeholder="0.00" oninput="smCalcTotal()">
          </div>
          <div class="col-md-3">
            <label class="field-label" style="color:#10b981;">Sell Rate (PKR) *</label>
            <input type="number" step="0.01" name="charge_rate" id="sm_sellRate" class="form-control" placeholder="0.00" required oninput="smCalcTotal()">
          </div>
          <div class="col-md-3">
            <label class="field-label">Est. Profit (PKR)</label>
            <input type="text" id="sm_profitPreview" class="form-control" placeholder="—" disabled>
          </div>
          <div class="col-12" id="sm_totalHint" style="font-size:.7rem;color:#94a3b8;"></div>
          <div class="col-12">
            <label class="field-label">Cargo Description</label>
            <textarea name="cargo_description" class="form-control" rows="2" placeholder="e.g. Garments, Machinery parts..."></textarea>
          </div>
        </div>
        <div class="mt-3" style="font-size:.72rem;color:#94a3b8;">
          Need shipper details or multiple items? <a href="{{ route('sea.create') }}">Use the full form</a> instead.
        </div>
      </div>
      <div class="modal-footer border-0 px-4 pb-4 pt-0">
        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-crm btn-sm fw-700"><i class="bi bi-plus-circle me-1"></i>Create Sea Order</button>
      </div>
    </form>
  </div>
</div>

<script>
@php
$smCustomerJson = $customers->map(function($c) {
    return ['id'=>$c->id,'name'=>$c->name,'mobile'=>$c->mobile,'company'=>$c->company_name];
})->values()->toJson();
@endphp
const smAllCustomers = {!! $smCustomerJson !!};

function smSetMode(mode) {
    document.getElementById('sm_existingSection').style.display = mode === 'existing' ? 'block' : 'none';
    document.getElementById('sm_newSection').style.display      = mode === 'new'      ? 'block' : 'none';
    document.getElementById('sm_isNewCustomer').value = mode === 'new' ? '1' : '0';
    document.getElementById('sm_btn_existing').classList.toggle('active-existing', mode === 'existing');
    document.getElementById('sm_btn_new').classList.toggle('active-new', mode === 'new');
    if (mode === 'new') smClearCustomer();
}

function smSearchCustomers(q) {
    const dd = document.getElementById('sm_customerDropdown');
    if (!q.trim()) { dd.style.display = 'none'; return; }
    const filtered = smAllCustomers.filter(c =>
        c.name.toLowerCase().includes(q.toLowerCase()) ||
        (c.mobile && c.mobile.includes(q)) ||
        (c.company && c.company.toLowerCase().includes(q.toLowerCase()))
    );
    if (!filtered.length) { dd.style.display = 'none'; return; }
    dd.innerHTML = filtered.map(c =>
        '<div onclick="smSelectCustomer(' + c.id + ',\'' + c.name.replace(/\'/g,"\\'") + '\',\'' + c.mobile + '\',\'' + (c.company||'').replace(/\'/g,"\\'") + '\')" style="padding:9px 16px;cursor:pointer;border-bottom:1px solid #f8fafc;font-size:.82rem;" onmouseover="this.style.background=\'#fff7ed\'" onmouseout="this.style.background=\'#fff\'">' +
        '<div style="font-weight:700;">' + c.name + '</div>' +
        '<div style="font-size:.72rem;color:#94a3b8;">' + c.mobile + (c.company ? ' - ' + c.company : '') + '</div>' +
        '</div>'
    ).join('');
    dd.style.display = 'block';
}

function smSelectCustomer(id, name, mobile, company) {
    document.getElementById('sm_selectedCustomerId').value = id;
    document.getElementById('sm_customerSearch').value = name;
    document.getElementById('sm_customerDropdown').style.display = 'none';
    document.getElementById('sm_selAvatar').textContent = name.substring(0,2).toUpperCase();
    document.getElementById('sm_selName').textContent = name;
    document.getElementById('sm_selInfo').textContent = mobile + (company ? ' - ' + company : '');
    document.getElementById('sm_selectedCard').style.display = 'flex';
}

function smClearCustomer() {
    document.getElementById('sm_selectedCustomerId').value = '';
    document.getElementById('sm_customerSearch').value = '';
    document.getElementById('sm_selectedCard').style.display = 'none';
}

function smCalcTotal() {
    const unit = document.getElementById('sm_chargeUnit').value;
    const cost = parseFloat(document.getElementById('sm_costRate').value) || 0;
    const sell = parseFloat(document.getElementById('sm_sellRate').value) || 0;
    const qtyEl = document.querySelector('[name="items[0][quantity]"]');
    const qty = parseFloat(qtyEl && qtyEl.value) || 1;
    const profitEl = document.getElementById('sm_profitPreview');
    const hint = document.getElementById('sm_totalHint');

    if (unit === 'piece' || unit === 'all_in') {
        const basis = unit === 'all_in' ? 1 : qty;
        const profit = (sell - cost) * basis;
        profitEl.value = 'PKR ' + profit.toLocaleString(undefined,{maximumFractionDigits:2});
        profitEl.style.color = profit >= 0 ? '#10b981' : '#ef4444';
        hint.textContent = 'Estimated on ' + (unit === 'all_in' ? 'flat rate' : (qty + ' pcs')) + '. Total & profit are saved automatically.';
    } else {
        profitEl.value = '—';
        hint.textContent = 'Enter weight/CBM on the full order form to auto-calculate total & profit for ' + (unit === 'kg' ? 'per-KG' : 'per-CBM') + ' charges.';
    }
}

document.addEventListener('click', e => {
    if (!e.target.closest('#sm_customerSearch') && !e.target.closest('#sm_customerDropdown'))
        document.getElementById('sm_customerDropdown').style.display = 'none';
});
</script>

{{-- Edit Sea Order Modal --}}
<div class="modal fade" id="editSeaOrderModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered" style="max-width:640px;">
    <form id="es_form" class="modal-content" style="border-radius:18px;border:none;overflow:hidden;" onsubmit="return submitEditSeaOrder(event)">
      @csrf
      <input type="hidden" name="_method" value="PUT">
      <input type="hidden" id="es_orderId" name="order_id">
      <div class="modal-header border-0 px-4 pt-4 pb-3" style="background:#fff7ed;">
        <div>
          <h6 class="modal-title fw-800" style="font-size:1.05rem;">Edit Sea Order <span id="es_orderNum" style="color:#ff8300;"></span></h6>
          <div style="font-size:.78rem;color:#94a3b8;">Update rate, weight & shipment details</div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body px-4 py-3" style="max-height:70vh;overflow-y:auto;">

        <div style="font-size:.68rem;font-weight:800;color:#ff8300;text-transform:uppercase;letter-spacing:.5px;margin-bottom:8px;">Assignment</div>
        <div class="row g-3">
          <div class="col-md-4">
            <label class="field-label">Sales Person</label>
            <select name="assigned_to" id="es_assignedTo" class="form-select">
              @foreach($employees as $emp)
              <option value="{{ $emp->id }}">{{ $emp->name }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-md-4">
            <label class="field-label">China Warehouse</label>
            <input type="text" name="origin_city" id="es_originCity" class="form-control">
          </div>
          <div class="col-md-4">
            <label class="field-label">Destination</label>
            <select name="destination_city" id="es_destinationCity" class="form-select">
              <option value="Karachi">Karachi</option>
              <option value="Port Qasim">Port Qasim</option>
            </select>
          </div>
        </div>

        <hr class="my-3">
        <div style="font-size:.68rem;font-weight:800;color:#ff8300;text-transform:uppercase;letter-spacing:.5px;margin-bottom:8px;">Shipment Details</div>
        <div class="row g-3">
          <div class="col-md-4">
            <label class="field-label">ETA</label>
            <input type="date" name="eta_date" id="es_etaDate" class="form-control">
          </div>
          <div class="col-12">
            <label class="field-label">Cargo Description</label>
            <textarea name="cargo_description" id="es_cargoDescription" class="form-control" rows="2"></textarea>
          </div>
        </div>

        <hr class="my-3">
        <div style="font-size:.68rem;font-weight:800;color:#ff8300;text-transform:uppercase;letter-spacing:.5px;margin-bottom:8px;">Weight / CBM</div>
        <div class="row g-3">
          <div class="col-md-4">
            <label class="field-label">Total Weight (KG)</label>
            <input type="number" step="0.01" name="total_weight_kg" id="es_totalWeight" class="form-control" placeholder="0.00" oninput="esCalcTotal()">
          </div>
          <div class="col-md-4">
            <label class="field-label">Total CBM</label>
            <input type="number" step="0.001" name="total_cbm" id="es_totalCbm" class="form-control" placeholder="0.000" oninput="esCalcTotal()">
          </div>
          <div class="col-md-4">
            <label class="field-label">Total Pieces</label>
            <input type="number" step="1" name="total_pieces" id="es_totalPieces" class="form-control" placeholder="0" oninput="esCalcTotal()">
          </div>
        </div>

        <hr class="my-3">
        <div style="font-size:.68rem;font-weight:800;color:#ff8300;text-transform:uppercase;letter-spacing:.5px;margin-bottom:8px;">Charges</div>
        <div class="row g-3">
          <div class="col-md-3">
            <label class="field-label">Charge Unit</label>
            <select name="charge_unit" id="es_chargeUnit" class="form-select" onchange="esCalcTotal()">
              <option value="kg">Per KG</option>
              <option value="piece">Per Piece</option>
              <option value="cbm">Per CBM</option>
              <option value="all_in">All In (flat rate)</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="field-label" style="color:#ef4444;">Cost Rate (PKR)</label>
            <input type="number" step="0.01" name="cost_rate" id="es_costRate" class="form-control" placeholder="0.00" oninput="esCalcTotal()">
          </div>
          <div class="col-md-3">
            <label class="field-label" style="color:#10b981;">Sell Rate (PKR)</label>
            <input type="number" step="0.01" name="charge_rate" id="es_sellRate" class="form-control" placeholder="0.00" oninput="esCalcTotal()">
          </div>
          <div class="col-md-3">
            <label class="field-label">Est. Total (PKR)</label>
            <input type="text" id="es_totalPreview" class="form-control" placeholder="—" disabled>
          </div>
          <div class="col-12" id="es_totalHint" style="font-size:.7rem;color:#94a3b8;"></div>
        </div>

        <div class="mt-3" style="font-size:.72rem;color:#94a3b8;">
          Need to edit items or shipper details? <a href="#" id="es_fullFormLink">Use the full form</a> instead.
        </div>
      </div>
      <div class="modal-footer border-0 px-4 pb-4 pt-0">
        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-crm btn-sm fw-700" id="es_saveBtn"><i class="bi bi-check-circle me-1"></i>Save Changes</button>
      </div>
    </form>
  </div>
</div>

<script>
function openEditSeaModal(order) {
    document.getElementById('es_orderId').value = order.id;
    document.getElementById('es_orderNum').textContent = '— ' + order.order_number;
    document.getElementById('es_assignedTo').value = order.assigned_to || '';
    document.getElementById('es_originCity').value = order.origin_city || '';
    document.getElementById('es_destinationCity').value = order.destination_city || 'Karachi';
    document.getElementById('es_etaDate').value = order.eta_date || '';
    document.getElementById('es_cargoDescription').value = order.cargo_description || '';
    document.getElementById('es_totalWeight').value = order.total_weight_kg > 0 ? order.total_weight_kg : '';
    document.getElementById('es_totalCbm').value = order.total_cbm > 0 ? order.total_cbm : '';
    document.getElementById('es_totalPieces').value = order.total_pieces > 0 ? order.total_pieces : '';
    document.getElementById('es_chargeUnit').value = order.charge_unit || 'kg';
    document.getElementById('es_costRate').value = order.cost_rate > 0 ? order.cost_rate : '';
    document.getElementById('es_sellRate').value = order.charge_rate > 0 ? order.charge_rate : '';
    document.getElementById('es_fullFormLink').setAttribute('href', '{{ url("/sea") }}/' + order.id + '/edit');
    esCalcTotal();
    new bootstrap.Modal(document.getElementById('editSeaOrderModal')).show();
}

function esCalcTotal() {
    const unit = document.getElementById('es_chargeUnit').value;
    const cost = parseFloat(document.getElementById('es_costRate').value) || 0;
    const sell = parseFloat(document.getElementById('es_sellRate').value) || 0;
    const tw   = parseFloat(document.getElementById('es_totalWeight').value) || 0;
    const cbm  = parseFloat(document.getElementById('es_totalCbm').value) || 0;
    const pcs  = parseFloat(document.getElementById('es_totalPieces').value) || 0;
    const basisMap = { kg: tw, cbm: cbm, piece: (pcs || 1), all_in: 1 };
    const basis = basisMap[unit] ?? tw;
    const total = sell * basis;
    const preview = document.getElementById('es_totalPreview');
    const hint = document.getElementById('es_totalHint');
    preview.value = total > 0 ? 'PKR ' + total.toLocaleString(undefined,{maximumFractionDigits:2}) : '—';
    const basisLabel = unit === 'kg' ? (tw + ' kg') : unit === 'cbm' ? (cbm + ' CBM') : unit === 'piece' ? (pcs + ' pcs') : 'flat rate';
    hint.textContent = 'Calculated on ' + basisLabel + '. Profit/loss is saved automatically.';
}

function submitEditSeaOrder(e) {
    e.preventDefault();
    const orderId = document.getElementById('es_orderId').value;
    const form = document.getElementById('es_form');
    const btn = document.getElementById('es_saveBtn');
    const fd = new FormData(form);
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Saving...';
    fetch('{{ url("/sea") }}/' + orderId, {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
        body: fd
    })
    .then(r => r.json().catch(() => ({success:false})))
    .then(res => {
        if (res.success) {
            window.location.reload();
        } else {
            alert(res.error || 'Could not save changes.');
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-check-circle me-1"></i>Save Changes';
        }
    })
    .catch(() => {
        alert('Could not save changes.');
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-check-circle me-1"></i>Save Changes';
    });
    return false;
}
</script>

{{-- Loading Modal --}}
<div class="modal fade" id="seaLoadingModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:480px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header border-0 px-4 pt-4 pb-2" style="background:#fff7ed;border-radius:16px 16px 0 0;">
                <h6 class="modal-title fw-700">Loading Details</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4 py-3">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-600" style="font-size:.82rem;">Container Number *</label>
                        <input type="text" id="sea_container" class="form-control" placeholder="ABCD1234567">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-600" style="font-size:.82rem;">Shipping Line / Vendor *</label>
                        <input type="text" id="sea_vendor" class="form-control" placeholder="e.g. MIT, Sealine, COSCO">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-600" style="font-size:.82rem;">Loading Date</label>
                        <input type="date" id="sea_loading_date" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-600" style="font-size:.82rem;">ETA Karachi</label>
                        <input type="date" id="sea_eta" class="form-control">
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-crm btn-sm fw-600" onclick="seaConfirmLoading()">
                    <i class="bi bi-check-circle me-1"></i>Confirm Loading
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Last Mile Modal --}}
<div class="modal fade" id="seaLastMileModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:400px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header border-0 px-4 pt-4 pb-2" style="background:#fff7ed;border-radius:16px 16px 0 0;">
                <h6 class="modal-title fw-700">Last Mile Dispatch</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4 py-3">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label fw-600" style="font-size:.82rem;">Courier Name</label>
                        <select id="sea_courier" class="form-select">
                            <option>TCS</option><option>Leopards</option><option>Trax</option><option>Rider</option><option>Swyft</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-600" style="font-size:.82rem;">Tracking Number</label>
                        <input type="text" id="sea_courier_tracking" class="form-control" placeholder="Courier tracking number">
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-crm btn-sm fw-600" onclick="seaConfirmLastMile()">
                    <i class="bi bi-truck me-1"></i>Dispatch
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Payment Modal --}}
<div class="modal fade" id="seaPayModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:380px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header border-0 px-4 pt-4 pb-2"><h6 class="modal-title fw-700">Payment Collected</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body px-4 py-3">
                <textarea id="seaPayNotes" class="form-control" rows="2" placeholder="Payment notes..."></textarea>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-warning btn-sm fw-600" onclick="seaConfirmPayment()"><i class="bi bi-cash-coin me-1"></i>Confirm</button>
            </div>
        </div>
    </div>
</div>

{{-- Booking / Inbound Modal --}}
<div class="modal fade" id="seaBookingModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-xl" style="max-width:980px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header border-0 px-4 pt-4 pb-2" style="background:#fff7ed;border-radius:16px 16px 0 0;">
                <div>
                    <h6 class="modal-title fw-700 mb-0">Shipment Inbound — Enter Details</h6>
                    <div style="font-size:.75rem;color:#64748b;" id="seaModalOrderInfo"></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4 py-3">
                <div class="table-responsive mb-3">
                    <table class="table mb-0" style="font-size:.83rem;">
                        <thead style="background:#f8fafc;">
                            <tr>
                                <th style="padding:10px 12px;font-size:.75rem;color:#0f172a;font-weight:700;">Item / CN Tracking</th>
                                <th style="padding:10px 12px;font-size:.75rem;color:#0f172a;font-weight:700;width:80px;">Basis</th>
                                <th style="padding:10px 12px;font-size:.75rem;color:#0f172a;font-weight:700;width:80px;">Weight (kg)</th>
                                <th style="padding:10px 12px;font-size:.75rem;color:#0f172a;font-weight:700;width:75px;">Qty (pcs)</th>
                                <th style="padding:10px 12px;font-size:.75rem;color:#0f172a;font-weight:700;width:80px;">CBM</th>
                                <th style="padding:10px 12px;font-size:.75rem;color:#0f172a;font-weight:700;width:80px;">Cartons</th>
                                <th style="padding:10px 12px;font-size:.75rem;color:#0f172a;font-weight:700;width:110px;">Sell Rate (PKR)</th>
                                <th style="padding:10px 12px;font-size:.75rem;color:#0f172a;font-weight:700;width:110px;">Cost Rate (PKR)</th>
                                <th style="padding:10px 12px;font-size:.75rem;color:#0f172a;font-weight:700;width:100px;">Freight (PKR)</th>
                                <th style="padding:10px 12px;font-size:.75rem;color:#0f172a;font-weight:700;width:80px;">Profit</th>
                            </tr>
                        </thead>
                        <tbody id="seaItemsTable"></tbody>
                        <tfoot style="background:#f0fdf4;border-top:2px solid #bbf7d0;">
                            <tr>
                                <td class="fw-700" style="padding:10px 12px;">TOTAL</td>
                                <td class="fw-700" id="seaTotalWt"  style="padding:10px 12px;color:#ff8300;">0 kg</td>
                                <td class="fw-700" id="seaTotalCbm" style="padding:10px 12px;color:#0ea5e9;">0</td>
                                <td class="fw-700" id="seaTotalCtn" style="padding:10px 12px;color:#6366f1;">0</td>
                                <td></td><td></td>
                                <td class="fw-700" id="seaTotalFrt" style="padding:10px 12px;color:#ff8300;">PKR 0</td>
                                <td class="fw-700" id="seaTotalPrf" style="padding:10px 12px;color:#10b981;">PKR 0</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label fw-600" style="font-size:.78rem;">Grand Total (PKR)</label>
                        <input type="number" id="sea_grand" class="form-control" readonly style="background:#f0fdf4;font-weight:700;color:#10b981;font-size:1rem;">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-600" style="font-size:.78rem;">Inbound Date</label>
                        <input type="date" id="sea_inbound" class="form-control" value="{{ now()->format('Y-m-d') }}">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-600" style="font-size:.78rem;">
                            Packing List <span style="color:#ef4444;">*</span>
                            <span style="font-size:.7rem;color:#94a3b8;font-weight:400;">(PDF, Excel, or Image — required)</span>
                        </label>
                        <input type="file" id="sea_packing_list" class="form-control" accept=".pdf,.xlsx,.xls,.jpg,.jpeg,.png">
                        <div id="packingListExisting" style="font-size:.72rem;color:#10b981;margin-top:4px;"></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-crm btn-sm fw-600" onclick="seaConfirmBooking()">
                    <i class="bi bi-check-circle me-1"></i>Mark Inbound
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Export Options Modal --}}
<div class="modal fade" id="exportModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:440px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header border-0 px-4 pt-4 pb-2" style="background:#f0f9ff;border-radius:16px 16px 0 0;">
                <h6 class="modal-title fw-700"><i class="bi bi-download me-2" style="color:#0ea5e9;"></i>Export Sea Orders</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4 py-3">

                <div class="mb-3">
                    <label class="form-label fw-600" style="font-size:.78rem;">Filter By Customer (optional)</label>
                    <select id="exp_customer" class="form-select form-select-sm">
                        <option value="">All Customers</option>
                        @foreach(\App\Models\Customer::where('status','active')->orderBy('name')->get() as $cust)
                        <option value="{{ $cust->id }}">{{ $cust->name }}{{ $cust->company_name ? ' — '.$cust->company_name : '' }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-600" style="font-size:.78rem;">Filter By Container # (optional)</label>
                    <select id="exp_container" class="form-select form-select-sm">
                        <option value="">All Containers</option>
                        @foreach($containerNumbers as $cn)
                        <option value="{{ $cn }}">{{ $cn }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-600" style="font-size:.78rem;">Filter By Sales Person (optional)</label>
                    <select id="exp_employee" class="form-select form-select-sm">
                        <option value="">All Sales Persons</option>
                        @foreach($employees as $emp)
                        <option value="{{ $emp->id }}">{{ $emp->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-600" style="font-size:.78rem;">Status (optional)</label>
                    <select id="exp_status" class="form-select form-select-sm">
                        <option value="">All Status</option>
                        @foreach($statuses as $k=>$v)
                        <option value="{{ $k }}">{{ $v['label'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div style="background:#f8fafc;padding:10px 14px;border-radius:8px;">
                    <div class="form-check mb-2">
                        <input type="checkbox" id="exp_include_cost" class="form-check-input" checked>
                        <label class="form-check-label fw-600" for="exp_include_cost" style="font-size:.82rem;">
                            Include Cost & Sell Price (per kg)
                        </label>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" id="exp_include_profit" class="form-check-input" checked>
                        <label class="form-check-label fw-600" for="exp_include_profit" style="font-size:.82rem;">
                            Include Profit column
                        </label>
                    </div>
                </div>

            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0 gap-2">
                <button class="btn btn-outline-secondary btn-sm flex-fill" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-sm flex-fill fw-600" style="background:#ef4444;color:#fff;" onclick="doExport('pdf')">
                    <i class="bi bi-file-pdf me-1"></i>PDF
                </button>
                <button class="btn btn-sm flex-fill fw-600" style="background:#10b981;color:#fff;" onclick="doExport('excel')">
                    <i class="bi bi-file-excel me-1"></i>CSV
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Export Options Modal --}}
<div class="modal fade" id="exportModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:440px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header border-0 px-4 pt-4 pb-2" style="background:#f0f9ff;border-radius:16px 16px 0 0;">
                <h6 class="modal-title fw-700"><i class="bi bi-download me-2" style="color:#0ea5e9;"></i>Export Sea Orders</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4 py-3">

                <div class="mb-3">
                    <label class="form-label fw-600" style="font-size:.78rem;">Filter By Customer (optional)</label>
                    <select id="exp_customer" class="form-select form-select-sm">
                        <option value="">All Customers</option>
                        @foreach(\App\Models\Customer::where('status','active')->orderBy('name')->get() as $cust)
                        <option value="{{ $cust->id }}">{{ $cust->name }}{{ $cust->company_name ? ' — '.$cust->company_name : '' }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-600" style="font-size:.78rem;">Filter By Container # (optional)</label>
                    <select id="exp_container" class="form-select form-select-sm">
                        <option value="">All Containers</option>
                        @foreach($containerNumbers as $cn)
                        <option value="{{ $cn }}">{{ $cn }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-600" style="font-size:.78rem;">Filter By Sales Person (optional)</label>
                    <select id="exp_employee" class="form-select form-select-sm">
                        <option value="">All Sales Persons</option>
                        @foreach($employees as $emp)
                        <option value="{{ $emp->id }}">{{ $emp->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-600" style="font-size:.78rem;">Status (optional)</label>
                    <select id="exp_status" class="form-select form-select-sm">
                        <option value="">All Status</option>
                        @foreach($statuses as $k=>$v)
                        <option value="{{ $k }}">{{ $v['label'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div style="background:#f8fafc;padding:10px 14px;border-radius:8px;">
                    <div class="form-check mb-2">
                        <input type="checkbox" id="exp_include_cost" class="form-check-input" checked>
                        <label class="form-check-label fw-600" for="exp_include_cost" style="font-size:.82rem;">
                            Include Cost & Sell Price (per kg)
                        </label>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" id="exp_include_profit" class="form-check-input" checked>
                        <label class="form-check-label fw-600" for="exp_include_profit" style="font-size:.82rem;">
                            Include Profit column
                        </label>
                    </div>
                </div>

            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0 gap-2">
                <button class="btn btn-outline-secondary btn-sm flex-fill" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-sm flex-fill fw-600" style="background:#ef4444;color:#fff;" onclick="doExport('pdf')">
                    <i class="bi bi-file-pdf me-1"></i>PDF
                </button>
                <button class="btn btn-sm flex-fill fw-600" style="background:#10b981;color:#fff;" onclick="doExport('excel')">
                    <i class="bi bi-file-excel me-1"></i>CSV
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Delete Modal --}}
<div class="modal fade" id="seaDeleteModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:360px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-body px-4 py-4 text-center">
                <div style="width:48px;height:48px;border-radius:12px;background:rgba(239,68,68,.1);display:flex;align-items:center;justify-content:center;margin:0 auto 12px;">
                    <i class="bi bi-trash3-fill" style="font-size:1.1rem;color:#ef4444;"></i>
                </div>
                <h6 class="fw-700 mb-1">Delete Sea Order?</h6>
                <p style="font-size:.83rem;color:#64748b;" id="seaDelNum"></p>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0 justify-content-center gap-2">
                <button class="btn btn-outline-secondary btn-sm px-4" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-danger btn-sm px-4 fw-600" id="seaDoDelBtn">Delete</button>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
let seaActiveId = null;

function seaTriggerNext(orderId, nextStatus) {
    seaActiveId = orderId;
    const row = document.getElementById('sea-row-' + orderId);

    if (nextStatus === 'inbound') {
        const orderNum = row?.querySelector('.order-num')?.textContent?.trim() || '';
        document.getElementById('seaModalOrderInfo').textContent = orderNum;
        window.seaActiveItems = row?.dataset.items ? JSON.parse(row.dataset.items) : [];
        window.seaActiveChargeRate = parseFloat(row?.dataset.chargeRate) || 0;
        window.seaActiveChargeUnit = row?.dataset.chargeUnit || 'kg';
        seaBuildItemsTable(row);
        document.getElementById('sea_grand').value = '';
        document.getElementById('sea_inbound').value = new Date().toISOString().split('T')[0];

        document.getElementById('sea_packing_list').value = '';
        window.seaExistingPackingList = window.seaExistingPackingList || {};
        const hasPacking = row?.dataset.packing === '1';
        window.seaExistingPackingList[orderId] = hasPacking;
        document.getElementById('packingListExisting').textContent = hasPacking ? '✓ Packing list already uploaded (optional to replace)' : '';
        document.getElementById('sea_packing_list').required = !hasPacking;
        new bootstrap.Modal(document.getElementById('seaBookingModal')).show();
    } else if (nextStatus === 'loading') {
        // Loading = container, ETA, loading date, vendor
        document.getElementById('sea_loading_date').value = new Date().toISOString().split('T')[0];
        new bootstrap.Modal(document.getElementById('seaLoadingModal')).show();
    } else if (nextStatus === 'last_mile') {
        new bootstrap.Modal(document.getElementById('seaLastMileModal')).show();
    } else {
        const btn = document.getElementById('seaNextBtn-' + orderId);
        if (btn) { btn.disabled=true; btn.textContent='Saving...'; }
        seaDoUpdate(orderId, nextStatus, {});
    }
}

function seaBuildItemsTable(row) {
    const tbody = document.getElementById('seaItemsTable');
    tbody.innerHTML = '';
    let items = window.seaActiveItems || [];
    if (!items.length) items = [{ name: 'Item 1', cn: '' }];
    // Pre-fill the sell rate with the order's saved Charge Rate so Total Amount doesn't
    // end up blank just because staff forgot to retype it while marking Inbound.
    const defaultRate = window.seaActiveChargeRate || 0;
    const defaultBasis = window.seaActiveChargeUnit === 'cbm' ? 'cbm' : (window.seaActiveChargeUnit === 'piece' ? 'piece' : 'kg');
    items.forEach((item, idx) => {
        tbody.innerHTML += `<tr>
            <td style="padding:8px 12px;font-size:.82rem;">
                <div style="font-weight:600;color:#0f172a;">${item.name}</div>
                ${item.cn ? `<code style="font-size:.72rem;background:#f1f5f9;padding:1px 5px;border-radius:3px;">${item.cn}</code>` : ''}
            </td>
            <td style="padding:8px 12px;"><select class="form-select form-select-sm sea-basis" style="height:34px;font-size:.75rem;" onchange="seaCalcTotals()">
                <option value="kg" ${defaultBasis === 'kg' ? 'selected' : ''}>Per KG</option>
                <option value="cbm" ${defaultBasis === 'cbm' ? 'selected' : ''}>Per CBM</option>
                <option value="piece" ${defaultBasis === 'piece' ? 'selected' : ''}>Per Piece</option>
            </select></td>
            <td style="padding:8px 12px;"><input type="number" class="form-control form-control-sm sea-iw" placeholder="0.00" step="0.01" style="height:34px;" oninput="seaCalcTotals()"></td>
            <td style="padding:8px 12px;"><input type="number" class="form-control form-control-sm sea-iqty" placeholder="0" step="1" style="height:34px;" oninput="seaCalcTotals()"></td>
            <td style="padding:8px 12px;"><input type="number" class="form-control form-control-sm sea-icbm" placeholder="0.000" step="0.001" style="height:34px;" oninput="seaCalcTotals()"></td>
            <td style="padding:8px 12px;"><input type="number" class="form-control form-control-sm sea-ictn" placeholder="0" step="1" style="height:34px;" oninput="seaCalcTotals()"></td>
            <td style="padding:8px 12px;"><input type="number" class="form-control form-control-sm sea-is" placeholder="0" value="${defaultRate || ''}" style="height:34px;" oninput="seaCalcTotals()"></td>
            <td style="padding:8px 12px;"><input type="number" class="form-control form-control-sm sea-ic" placeholder="0" style="height:34px;" oninput="seaCalcTotals()"></td>
            <td style="padding:8px 12px;"><input type="number" class="form-control form-control-sm sea-if" readonly style="height:34px;background:#f0fdf4;color:#10b981;font-weight:600;"></td>
            <td style="padding:8px 12px;"><div class="sea-ip fw-700" style="font-size:.82rem;color:#10b981;padding-top:6px;">—</div></td>
        </tr>`;
    });
    seaCalcTotals();
}

function seaMarkFieldStatus(el) {
    if (!el) return;
    const filled = el.value !== null && el.value !== '' && parseFloat(el.value) !== 0;
    el.style.borderColor = filled ? '#10b981' : '#ef4444';
    el.style.borderWidth = '1.5px';
}

function seaCalcTotals() {
    let tw=0, tqty=0, tcbm=0, tctn=0, tf=0, tp=0;
    document.querySelectorAll('.sea-iw').forEach((el,i)=>{
        const basis = document.querySelectorAll('.sea-basis')[i]?.value || 'kg';
        const qtyEl = document.querySelectorAll('.sea-iqty')[i];
        const sellEl = document.querySelectorAll('.sea-is')[i];
        const costEl = document.querySelectorAll('.sea-ic')[i];
        const w   = parseFloat(el.value)||0;
        const qty = parseFloat(qtyEl?.value)||0;
        const cbm = parseFloat(document.querySelectorAll('.sea-icbm')[i]?.value)||0;
        const ctn = parseFloat(document.querySelectorAll('.sea-ictn')[i]?.value)||0;
        const s   = parseFloat(sellEl?.value)||0;
        const co  = parseFloat(costEl?.value)||0;
        const basisVal = basis === 'piece' ? qty : (basis === 'cbm' ? cbm : w);
        const f = basisVal * s;
        const pr = (s - co) * basisVal;
        const fe=document.querySelectorAll('.sea-if')[i];
        const pe=document.querySelectorAll('.sea-ip')[i];
        if(fe) fe.value=f.toFixed(2);
        if(pe){ pe.textContent='PKR '+Math.abs(pr).toFixed(0); pe.style.color=pr>=0?'#10b981':'#ef4444'; }
        tw += w; tqty += qty;
        tcbm+=cbm; tctn+=ctn; tf+=f; tp+=pr;

        if (basis === 'piece') { seaMarkFieldStatus(qtyEl); }
        else { seaMarkFieldStatus(el); }
        seaMarkFieldStatus(sellEl);
        seaMarkFieldStatus(costEl);
    });
    let wtLabel = tw.toFixed(2)+' kg';
    if (tqty > 0) wtLabel += ' + '+tqty.toFixed(0)+' pcs';
    document.getElementById('seaTotalWt').textContent  = wtLabel;
    document.getElementById('seaTotalCbm').textContent = tcbm.toFixed(3)+' CBM';
    document.getElementById('seaTotalCtn').textContent = tctn+' Ctns';
    document.getElementById('seaTotalFrt').textContent = 'PKR '+tf.toLocaleString();
    document.getElementById('seaTotalPrf').textContent = 'PKR '+Math.abs(tp).toFixed(0);
    document.getElementById('seaTotalPrf').style.color = tp>=0?'#10b981':'#ef4444';
    document.getElementById('sea_grand').value = tf.toFixed(2);
}

function seaConfirmBooking() {
    const packingFile = document.getElementById('sea_packing_list');
    const alreadyHasPackingList = window.seaExistingPackingList && window.seaExistingPackingList[seaActiveId];
    if ((!packingFile || !packingFile.files.length) && !alreadyHasPackingList) {
        alert('Packing list upload karna zaroori hai Inbound mark karne se pehle!');
        return;
    }

    let tw=0,tqty=0,tcbm=0,tctn=0,tf=0,tp=0,tl=0,avgS=0,avgC=0,cnt=0,pieceNotes=[];
    document.querySelectorAll('.sea-iw').forEach((el,i)=>{
        const basis = document.querySelectorAll('.sea-basis')[i]?.value || 'kg';
        const w   = parseFloat(el.value)||0;
        const qty = parseFloat(document.querySelectorAll('.sea-iqty')[i]?.value)||0;
        const cbm = parseFloat(document.querySelectorAll('.sea-icbm')[i]?.value)||0;
        const ctn = parseFloat(document.querySelectorAll('.sea-ictn')[i]?.value)||0;
        const s   = parseFloat(document.querySelectorAll('.sea-is')[i]?.value)||0;
        const co  = parseFloat(document.querySelectorAll('.sea-ic')[i]?.value)||0;
        const basisVal = basis === 'piece' ? qty : (basis === 'cbm' ? cbm : w);
        const f = basisVal * s;
        const pr = (s - co) * basisVal;
        tw+=w; tqty+=qty;
        tcbm+=cbm; tctn+=ctn; tf+=f;
        if(pr>=0) tp+=pr; else tl+=Math.abs(pr);
        if (basis === 'piece') {
            pieceNotes.push(qty.toFixed(0)+'pcs@'+s);
        } else {
            if(s>0){avgS+=s;cnt++;}
            avgC+=co;
        }
    });
    const rate=cnt>0?avgS/cnt:0;
    const cost=cnt>0?avgC/cnt:0;
    bootstrap.Modal.getInstance(document.getElementById('seaBookingModal'))?.hide();
    // Collect per-item data
    const itemDataArr = [];
    const itemsRef = window.seaActiveItems || [];
    document.querySelectorAll('.sea-iw').forEach((el,i) => {
        const rowBasis = document.querySelectorAll('.sea-basis')[i]?.value || 'kg';
        const rowQty   = parseFloat(document.querySelectorAll('.sea-iqty')[i]?.value)||0;
        const rowSell  = parseFloat(document.querySelectorAll('.sea-is')[i]?.value)||0;
        const rowVal   = rowBasis === 'piece' ? rowQty : (rowBasis === 'cbm' ? (parseFloat(document.querySelectorAll('.sea-icbm')[i]?.value)||0) : (parseFloat(el.value)||0));
        itemDataArr.push({
            name:    itemsRef[i]?.name || '',
            basis:   rowBasis,
            weight:  parseFloat(el.value)||0,
            qty:     rowQty,
            cbm:     parseFloat(document.querySelectorAll('.sea-icbm')[i]?.value)||0,
            cartons: parseInt(document.querySelectorAll('.sea-ictn')[i]?.value)||0,
            sell:    rowSell,
            cost:    parseFloat(document.querySelectorAll('.sea-ic')[i]?.value)||0,
            freight: rowVal * rowSell,
        });
    });

    seaDoUpdate(seaActiveId, 'inbound', {
        total_cbm:            tcbm.toFixed(3),
        total_weight_kg:      tw.toFixed(2),
        rate_per_cbm:         rate.toFixed(2),
        rate_per_kg:          rate.toFixed(2),
        selling_price_per_kg: rate.toFixed(2),
        cost_price_per_kg:    cost.toFixed(2),
        freight_amount:       tf.toFixed(2),
        total_amount:         tf.toFixed(2),
        profit_amount:        tp.toFixed(2),
        loss_amount:          tl.toFixed(2),
        inbound_date:         document.getElementById('sea_inbound').value,
        item_data:            JSON.stringify(itemDataArr),
        notes: 'Inbound. CBM:'+tcbm.toFixed(3)+' | Weight:'+tw.toFixed(2)+'kg'+(tqty>0?' + '+tqty.toFixed(0)+'pcs':'')+' | Cartons:'+tctn+' | PKR '+tf.toFixed(0),
    }, 'sea_packing_list');
}

function seaConfirmPayment() {
    bootstrap.Modal.getInstance(document.getElementById('seaPayModal'))?.hide();
    seaDoUpdate(seaActiveId, 'payment_received', { notes: document.getElementById('seaPayNotes').value });
}

function seaConfirmLoading() {
    const container = document.getElementById('sea_container').value.trim();
    if (!container) { alert('Container number daalo!'); return; }
    bootstrap.Modal.getInstance(document.getElementById('seaLoadingModal'))?.hide();
    seaDoUpdate(seaActiveId, 'loading', {
        container_number: container,
        vessel_name:      document.getElementById('sea_vendor').value,
        eta_date:         document.getElementById('sea_eta').value,
        notes: 'Loading. Container: '+container+' | Line: '+document.getElementById('sea_vendor').value+' | ETA: '+document.getElementById('sea_eta').value,
    });
}

function seaConfirmLastMile() {
    bootstrap.Modal.getInstance(document.getElementById('seaLastMileModal'))?.hide();
    seaDoUpdate(seaActiveId, 'last_mile', {
        local_courier: document.getElementById('sea_courier').value,
        tcs_tracking_number: document.getElementById('sea_courier_tracking').value,
        notes: 'Last mile dispatch via '+document.getElementById('sea_courier').value+': '+document.getElementById('sea_courier_tracking').value,
    });
}

function openExportModal() {
    new bootstrap.Modal(document.getElementById('exportModal')).show();
}

function doExport(type) {
    const params = new URLSearchParams();
    const customer  = document.getElementById('exp_customer').value;
    const container = document.getElementById('exp_container').value;
    const employee  = document.getElementById('exp_employee').value;
    const status    = document.getElementById('exp_status').value;
    const cost      = document.getElementById('exp_include_cost').checked;
    const profit    = document.getElementById('exp_include_profit').checked;

    if (customer)  params.append('customer_id', customer);
    if (container) params.append('container_number', container);
    if (employee)  params.append('employee_id', employee);
    if (status)    params.append('status', status);
    params.append('include_cost', cost ? '1' : '0');
    params.append('include_profit', profit ? '1' : '0');

    const url = type === 'pdf'
        ? '{{ route("export.sea.pdf") }}?' + params.toString()
        : '{{ route("export.sea.excel") }}?' + params.toString();

    window.location.href = url;
    bootstrap.Modal.getInstance(document.getElementById('exportModal'))?.hide();
}

function openExportModal() {
    new bootstrap.Modal(document.getElementById('exportModal')).show();
}

function doExport(type) {
    const params = new URLSearchParams();
    const customer  = document.getElementById('exp_customer').value;
    const container = document.getElementById('exp_container').value;
    const employee  = document.getElementById('exp_employee').value;
    const status    = document.getElementById('exp_status').value;
    const cost      = document.getElementById('exp_include_cost').checked;
    const profit    = document.getElementById('exp_include_profit').checked;

    if (customer)  params.append('customer_id', customer);
    if (container) params.append('container_number', container);
    if (employee)  params.append('employee_id', employee);
    if (status)    params.append('status', status);
    params.append('include_cost', cost ? '1' : '0');
    params.append('include_profit', profit ? '1' : '0');

    const url = type === 'pdf'
        ? '{{ route("export.sea.pdf") }}?' + params.toString()
        : '{{ route("export.sea.excel") }}?' + params.toString();

    window.location.href = url;
    bootstrap.Modal.getInstance(document.getElementById('exportModal'))?.hide();
}

let seaDelId = null;
function seaDelete(id, num) {
    seaDelId = id;
    document.getElementById('seaDelNum').textContent = 'Delete order ' + num + '? This cannot be undone.';
    new bootstrap.Modal(document.getElementById('seaDeleteModal')).show();
}
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('seaDoDelBtn').onclick = function() {
        const btn = this; btn.disabled=true; btn.innerHTML='<span class="spinner-border spinner-border-sm"></span>';
        $.ajax({
            url: '/sea/' + seaDelId,
            method: 'DELETE',
            success: function() {
                bootstrap.Modal.getInstance(document.getElementById('seaDeleteModal'))?.hide();
                const row = document.getElementById('sea-row-' + seaDelId);
                if (row) { row.style.opacity='0'; row.style.transition='opacity .3s'; setTimeout(()=>row.remove(),300); }
                btn.disabled=false; btn.innerHTML='Delete';
            },
            error: function(xhr) { alert(xhr.responseJSON?.message||'Cannot delete!'); btn.disabled=false; btn.innerHTML='Delete'; }
        });
    };
});

function seaDoUpdate(orderId, status, extra, fileInputId) {
    const fileEl = fileInputId ? document.getElementById(fileInputId) : null;
    const hasFile = fileEl && fileEl.files && fileEl.files.length > 0;

    if (hasFile) {
        const fd = new FormData();
        fd.append('_method', 'PATCH');
        fd.append('status', status);
        fd.append('packing_list', fileEl.files[0]);
        Object.keys(extra).forEach(k => fd.append(k, extra[k]));

        $.ajax({
            url: '/sea/'+orderId+'/status', method: 'POST',
            data: fd, processData: false, contentType: false,
            success: function(res) {
                if (res.success) {
                    document.getElementById('sea-row-'+orderId).style.background='rgba(16,185,129,.05)';
                    setTimeout(() => location.reload(), 400);
                } else { alert(res.error || 'Failed!'); }
            },
            error: function(xhr) { alert(xhr.responseJSON?.errors?.packing_list?.[0] || xhr.responseJSON?.error || xhr.responseJSON?.message || 'Failed!'); }
        });
    } else {
        $.ajax({
            url: '/sea/'+orderId+'/status', method: 'PATCH',
            data: Object.assign({ status: status }, extra),
            success: function(res) {
                if (res.success) {
                    document.getElementById('sea-row-'+orderId).style.background='rgba(16,185,129,.05)';
                    setTimeout(() => location.reload(), 400);
                } else { alert(res.error || 'Failed!'); }
            },
            error: function(xhr) { alert(xhr.responseJSON?.errors?.packing_list?.[0] || xhr.responseJSON?.error || xhr.responseJSON?.message || 'Failed!'); }
        });
    }
}
</script>
@endpush
