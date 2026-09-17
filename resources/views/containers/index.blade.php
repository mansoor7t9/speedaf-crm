@extends('layouts.app')
@section('title', 'Containers')
@section('content')

<style>
/* ── Summary strip (matches By Air Orders) ─── */
.oa-summary {
    display:flex; gap:0; margin-bottom:16px; border-radius:16px; overflow:hidden;
    background:linear-gradient(135deg, rgba(255,106,0,.07), rgba(255,106,0,.015));
    border:1px solid var(--border);
}
.oa-summary-item { flex:1; padding:18px 24px; border-right:1px solid var(--border); }
.oa-summary-item:last-child { border-right:none; }
.oa-summary-value { font-size:1.5rem; font-weight:800; color:var(--dark); line-height:1; }
.oa-summary-label { font-size:.66rem; font-weight:700; color:var(--text-muted); text-transform:uppercase; letter-spacing:.6px; margin-top:5px; }

/* ── Dense data table (matches By Air Orders) ── */
.filter-grid { display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:10px 12px;align-items:end; }
.filter-field label { display:block;font-size:.62rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.4px;margin-bottom:4px; }
.filter-field .form-control,
.filter-field .form-select { height:34px;font-size:.78rem;border-radius:8px;width:100%; }
.filter-actions { display:flex;gap:8px; }

.crm-table-card { border:1px solid #f1f5f9;border-radius:12px;background:#fff;overflow:hidden; }
.crm-table-wrap { overflow-x:auto; }
.crm-table { width:100%;border-collapse:collapse;font-size:.8rem;min-width:1180px; }
.crm-table thead th {
    white-space:nowrap;
    font-size:.65rem;font-weight:700;text-transform:uppercase;letter-spacing:.6px;
    color:var(--text-muted);background:var(--bg-tint);padding:10px 12px;border-bottom:1px solid var(--border);text-align:left;
}
.crm-table tbody td { padding:10px 12px;vertical-align:middle;border-bottom:1px solid var(--border);white-space:nowrap; }
.crm-table tbody tr:nth-child(even) { background:#fdfcfa; }
.crm-table tbody tr:hover { background:rgba(255,106,0,.05); }
.order-num { font-weight:700;font-size:.82rem;color:var(--dark);text-decoration:none; }
.order-num:hover { color:var(--primary); }
.sub-code { font-size:.65rem;color:var(--text-muted);margin-top:2px; }
.mini-badge { font-size:.6rem;font-weight:700;padding:1px 6px;border-radius:4px;margin-left:4px;white-space:nowrap; }
.status-badge {
    display:inline-flex;align-items:center;gap:5px;font-size:.7rem;font-weight:700;
    padding:4px 10px;border-radius:999px;white-space:nowrap;
}
.status-badge .dot { width:6px;height:6px;border-radius:50%;display:inline-block;flex-shrink:0; }
.cust-name { font-weight:700;font-size:.8rem;color:var(--dark); }
.cust-sub { font-size:.68rem;color:var(--text-muted); }
.track-code { font-size:.7rem;background:var(--primary-light);color:var(--primary-dark);padding:1px 6px;border-radius:4px;font-family:monospace; }
.track-more { font-size:.65rem;color:var(--text-muted);margin-left:2px; }
.row-actions { display:flex;gap:4px;align-items:center;flex-wrap:nowrap; }
.icon-btn {
    width:27px;height:27px;border-radius:8px;border:1px solid var(--border);background:#fff;color:var(--text-muted);
    display:flex;align-items:center;justify-content:center;font-size:.75rem;text-decoration:none;
    cursor:pointer;transition:all .15s;flex-shrink:0;
}
.icon-btn:hover { background:var(--bg-tint);color:var(--dark);border-color:#ffd8ad; }
.crm-table-empty { padding:56px 20px;text-align:center; }
.staff-chip { display:inline-flex;align-items:center;gap:6px;font-size:.76rem;font-weight:600;color:var(--dark); }
.staff-avatar { width:20px;height:20px;border-radius:50%;background:var(--dark);color:var(--primary);font-size:.6rem;font-weight:800;display:flex;align-items:center;justify-content:center;flex-shrink:0; }

.ctn-table-meta { padding:14px 20px 0; font-size:.76rem; color:#94a3b8; }

/* Modal */
.ctn-field-label { font-size:.74rem; font-weight:700; color:#475569; margin-bottom:4px; display:block; }
.ctn-list-card { border:1px solid #e2e8f0; border-radius:12px; max-height:280px; overflow-y:auto; }
.ctn-list-row { display:flex; align-items:center; gap:14px; padding:12px 16px; border-bottom:1px solid #f8fafc; cursor:pointer; }
.ctn-list-row:last-child { border-bottom:none; }
.ctn-list-row input[type=checkbox] { width:18px; height:18px; accent-color:#ff8300; flex-shrink:0; }
.ctn-list-row .info { flex:1; }
.ctn-list-row .ord { font-weight:700; font-size:.82rem; color:#0f172a; }
.ctn-list-row .goods { font-size:.72rem; color:#94a3b8; }
.ctn-list-row .cn { font-size:.68rem; color:#10b981; font-weight:700; margin-top:1px; }
.ctn-list-row .metrics { text-align:right; flex-shrink:0; }
.ctn-list-row .metrics .wt { font-weight:700; font-size:.8rem; color:#475569; }
.ctn-list-row .metrics .cbm { font-size:.68rem; color:#94a3b8; }
.ctn-sel-count { font-size:.76rem; font-weight:700; color:#ff8300; margin-top:8px; }
</style>

<form method="GET" class="card mb-3 p-3">
    <div class="filter-grid">
        <div class="filter-field">
            <label>Container Number</label>
            <select name="container_number" class="form-select">
                <option value="">Select a container...</option>
                @foreach($containerNumbers as $cn)
                <option value="{{ $cn }}" {{ request('container_number')===$cn?'selected':'' }}>{{ $cn }}</option>
                @endforeach
            </select>
        </div>
        <div class="filter-field">
            <label>Vessel</label>
            <select name="vessel_name" class="form-select">
                <option value="">All Vessels</option>
                @foreach($vesselNames as $v)
                <option value="{{ $v }}" {{ request('vessel_name')===$v?'selected':'' }}>{{ $v }}</option>
                @endforeach
            </select>
        </div>
        <div class="filter-field">
            <label>Status</label>
            <select name="status" class="form-select">
                <option value="">All Status</option>
                @foreach($seaLabels as $k => $l)
                <option value="{{ $k }}" {{ request('status')===$k?'selected':'' }}>{{ $l }}</option>
                @endforeach
            </select>
        </div>
        <div class="filter-field filter-actions">
            <label>&nbsp;</label>
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-crm" style="height:34px;"><i class="bi bi-search me-1"></i>Search</button>
                <a href="{{ route('containers.index') }}" class="btn btn-outline-secondary" style="height:34px;display:flex;align-items:center;"><i class="bi bi-x"></i></a>
            </div>
        </div>
        <div class="filter-field filter-actions">
            <label>&nbsp;</label>
            <button type="button" class="btn btn-crm" style="height:34px;white-space:nowrap;display:flex;align-items:center;" data-bs-toggle="modal" data-bs-target="#newContainerModal">
                <i class="bi bi-plus me-1"></i>New Container Dispatch
            </button>
        </div>
    </div>
</form>

<div class="oa-summary">
    <div class="oa-summary-item">
        <div class="oa-summary-value">{{ $totals['count'] }}</div>
        <div class="oa-summary-label">Shipments in Container</div>
    </div>
    <div class="oa-summary-item">
        <div class="oa-summary-value" style="color:var(--primary-dark);">{{ number_format($totals['weight'],2) }} <span style="font-size:.9rem;font-weight:700;">kg</span></div>
        <div class="oa-summary-label">Total Gross Weight</div>
    </div>
    <div class="oa-summary-item">
        <div class="oa-summary-value" style="color:var(--primary-dark);">{{ number_format($totals['cbm'],2) }} <span style="font-size:.9rem;font-weight:700;">CBM</span></div>
        <div class="oa-summary-label">Total CBM</div>
    </div>
    <div class="oa-summary-item">
        <div class="oa-summary-value" style="color:#10b981;">PKR {{ number_format($totals['amount']) }}</div>
        <div class="oa-summary-label">Total Revenue</div>
    </div>
</div>

<div class="crm-table-card">
    @if($containerMeta)
    <div class="ctn-table-meta">
        <strong style="color:var(--dark);">{{ $containerMeta['container_number'] }}</strong>
        &nbsp;•&nbsp; Vessel: {{ $containerMeta['vessel_name'] ?? '—' }}
        &nbsp;•&nbsp; Dispatched {{ $containerMeta['etd_date'] ? \Carbon\Carbon::parse($containerMeta['etd_date'])->format('d M Y') : '—' }}
        &nbsp;•&nbsp; ETA Customs {{ $containerMeta['eta_date'] ? \Carbon\Carbon::parse($containerMeta['eta_date'])->format('d M Y') : '—' }}
        @if(!empty($containerMeta['carrier_name']))&nbsp;•&nbsp; Carrier: {{ $containerMeta['carrier_name'] }}@endif
        @if(!empty($containerMeta['bl_number']))&nbsp;•&nbsp; HBL#: {{ $containerMeta['bl_number'] }}@endif
        @if(!empty($containerMeta['container_code']))&nbsp;•&nbsp; Code: {{ $containerMeta['container_code'] }}@endif
        @if(!empty($containerMeta['so_number']))&nbsp;•&nbsp; SO#: {{ $containerMeta['so_number'] }}@endif
        @if(!empty($containerMeta['load_date']))&nbsp;•&nbsp; Loaded {{ \Carbon\Carbon::parse($containerMeta['load_date'])->format('d M Y') }}@endif
    </div>
    @endif

    @if($orders->isEmpty())
    <div class="crm-table-empty">
        <i class="bi bi-box-seam" style="font-size:2.5rem;color:#e2e8f0;display:block;margin-bottom:10px;"></i>
        <div style="color:#94a3b8;font-size:.88rem;">{{ request('container_number') ? 'No shipments found for this container.' : 'Select a container above to see its shipments.' }}</div>
    </div>
    @else
    <div class="crm-table-wrap">
    <table class="crm-table">
        <thead>
            <tr>
                <th>Order #</th>
                <th>CN Tracking</th>
                <th>Customer</th>
                <th>Goods</th>
                <th class="text-end">Qty</th>
                <th class="text-end">Weight</th>
                <th class="text-end">CBM</th>
                <th>Status</th>
                <th>Sales</th>
                <th>ETA</th>
                <th style="width:60px;">Actions</th>
            </tr>
        </thead>
        <tbody>
        @foreach($orders as $order)
        @php
            $firstItem = $order->items->first();
            $sc = $seaColors[$order->sea_status ?? 'pending'] ?? '#94a3b8';
        @endphp
        <tr>
            <td>
                <a href="{{ route('sea.show', $order) }}" class="order-num">{{ $order->order_number }}</a>
                @if($order->cple_tracking_number && $order->cple_tracking_number !== $order->order_number)<div class="sub-code">CPLE: {{ $order->cple_tracking_number }}</div>@endif
            </td>
            <td>{{ $firstItem->china_tracking_number ?? '—' }}</td>
            <td>
                <div class="cust-name">{{ $order->customer->name ?? 'Deleted Customer' }}</div>
                <div class="cust-sub">{{ $order->customer->mobile ?? '' }}</div>
            </td>
            <td>{{ $firstItem->product_name ?? '—' }}</td>
            <td class="text-end">{{ $order->items->sum('quantity') ?: '—' }}</td>
            <td class="text-end">{{ $order->total_weight_kg > 0 ? number_format($order->total_weight_kg,2).' kg' : '—' }}</td>
            <td class="text-end">{{ $order->total_cbm > 0 ? number_format($order->total_cbm,3) : '—' }}</td>
            <td><span class="status-badge" style="background:{{ $sc }}1a;color:{{ $sc }};"><span class="dot" style="background:{{ $sc }};"></span>{{ $seaLabels[$order->sea_status ?? 'pending'] ?? $order->sea_status }}</span></td>
            <td>
                @if($order->assignedTo)
                <span class="staff-chip"><span class="staff-avatar">{{ strtoupper(substr($order->assignedTo->name,0,1)) }}</span>{{ $order->assignedTo->name }}</span>
                @else — @endif
            </td>
            <td>{{ $order->eta_date ? \Carbon\Carbon::parse($order->eta_date)->format('d M Y') : '—' }}</td>
            <td>
                <div class="row-actions">
                    <a href="{{ route('sea.show', $order) }}" class="icon-btn" title="View"><i class="bi bi-eye"></i></a>
                </div>
            </td>
        </tr>
        @endforeach
        </tbody>
    </table>
    </div>
    @endif
</div>

{{-- New Container Dispatch Modal --}}
<div class="modal fade" id="newContainerModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered" style="max-width:680px;">
    <div class="modal-content" style="border-radius:18px;border:none;overflow:hidden;">
      <div class="modal-header border-0 px-4 pt-4 pb-3" style="background:#fff7ed;">
        <div>
          <h6 class="modal-title fw-800" style="font-size:1.05rem;">New Container Dispatch</h6>
          <div style="font-size:.78rem;color:#94a3b8;">Group Inbound shipments into one container and move them all to Departed</div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body px-4 py-3" style="max-height:70vh;overflow-y:auto;">

        <div style="font-size:.68rem;font-weight:800;color:#ff8300;text-transform:uppercase;letter-spacing:.5px;margin-bottom:8px;">Container Details</div>
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="ctn-field-label">Container Number *</label>
            <input type="text" id="ctn_number" class="form-control" placeholder="e.g. MSKU1234567">
          </div>
          <div class="col-md-6">
            <label class="ctn-field-label">Vessel / Shipping Line *</label>
            <input type="text" id="ctn_vessel" class="form-control" placeholder="e.g. MSC Amelia">
          </div>
          <div class="col-md-6">
            <label class="ctn-field-label">Dispatch Date (ETD) *</label>
            <input type="date" id="ctn_etd" class="form-control">
          </div>
          <div class="col-md-6">
            <label class="ctn-field-label">ETA in Customs *</label>
            <input type="date" id="ctn_eta" class="form-control">
          </div>
        </div>

        <div style="font-size:.68rem;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:.5px;margin-bottom:8px;">Optional Details</div>
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="ctn-field-label">Carrier Name</label>
            <input type="text" id="ctn_carrier" class="form-control" placeholder="e.g. Maersk">
          </div>
          <div class="col-md-6">
            <label class="ctn-field-label">HBL Number</label>
            <input type="text" id="ctn_hbl" class="form-control" placeholder="House B/L number">
          </div>
          <div class="col-md-6">
            <label class="ctn-field-label">Container Code</label>
            <input type="text" id="ctn_code" class="form-control" placeholder="Container / seal code">
          </div>
          <div class="col-md-6">
            <label class="ctn-field-label">Load Date</label>
            <input type="date" id="ctn_load_date" class="form-control">
          </div>
          <div class="col-md-6">
            <label class="ctn-field-label">SO # (Customs)</label>
            <input type="text" id="ctn_so" class="form-control" placeholder="Sales/Shipping order #">
          </div>
        </div>

        <div class="row g-3 mb-1">
          <div class="col-md-12">
            <label class="ctn-field-label">Packing List (Container) *</label>
            <input type="file" id="ctn_packing_list" class="form-control" accept=".pdf,.xlsx,.xls,.jpg,.jpeg,.png">
            <div style="font-size:.68rem;color:#94a3b8;margin-top:4px;">PDF, Excel or Image — required before dispatch.</div>
          </div>
        </div>

        <hr class="my-3">
        <div style="font-size:.68rem;font-weight:800;color:#ff8300;text-transform:uppercase;letter-spacing:.5px;margin-bottom:8px;">Select Shipments to Dispatch (Inbound only)</div>
        <div class="ctn-list-card" id="ctnListCard">
            <div style="padding:30px;text-align:center;color:#94a3b8;"><span class="spinner-border spinner-border-sm me-2"></span>Loading Inbound shipments...</div>
        </div>
        <div class="ctn-sel-count" id="ctnSelCount">0 shipments selected</div>
      </div>
      <div class="modal-footer border-0 px-4 pb-4 pt-0">
        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-crm" id="ctnDispatchBtn" onclick="ctnDispatch()">Dispatch Shipments</button>
      </div>
    </div>
  </div>
</div>

<script>
let ctnInboundOrders = [];
let ctnSelected = new Set();

document.getElementById('newContainerModal').addEventListener('show.bs.modal', function() {
    ctnSelected = new Set();
    document.getElementById('ctn_packing_list').value = '';
    ['ctn_carrier','ctn_hbl','ctn_code','ctn_load_date','ctn_so'].forEach(function(id) { document.getElementById(id).value = ''; });
    document.getElementById('ctnListCard').innerHTML = '<div style="padding:30px;text-align:center;color:#94a3b8;"><span class="spinner-border spinner-border-sm me-2"></span>Loading Inbound shipments...</div>';
    $.get('{{ route('containers.inbound-orders') }}', function(res) {
        ctnInboundOrders = res.orders || [];
        ctnRenderList();
    }).fail(function() {
        document.getElementById('ctnListCard').innerHTML = '<div style="padding:30px;text-align:center;color:#b91c1c;">Failed to load shipments.</div>';
    });
});

function ctnRenderList() {
    const card = document.getElementById('ctnListCard');
    if (!ctnInboundOrders.length) {
        card.innerHTML = '<div style="padding:30px;text-align:center;color:#94a3b8;">No shipments are currently Inbound and ready to dispatch.</div>';
        return;
    }
    card.innerHTML = ctnInboundOrders.map(function(o) {
        return '<label class="ctn-list-row">' +
            '<input type="checkbox" value="' + o.order_number + '" onchange="ctnToggle(this)">' +
            '<div class="info">' +
                '<div class="ord">' + o.order_number + ' &bull; ' + o.customer + '</div>' +
                '<div class="goods">' + o.goods + '</div>' +
                (o.cn_tracking ? '<div class="cn">CN: ' + o.cn_tracking + '</div>' : '') +
            '</div>' +
            '<div class="metrics"><div class="wt">' + o.weight + '</div><div class="cbm">' + o.cbm + ' CBM</div></div>' +
        '</label>';
    }).join('');
    ctnUpdateCount();
}

function ctnToggle(el) {
    if (el.checked) ctnSelected.add(el.value); else ctnSelected.delete(el.value);
    ctnUpdateCount();
}

function ctnUpdateCount() {
    document.getElementById('ctnSelCount').textContent = ctnSelected.size + ' shipment' + (ctnSelected.size===1?'':'s') + ' selected';
}

function ctnDispatch() {
    const number = document.getElementById('ctn_number').value.trim();
    const vessel = document.getElementById('ctn_vessel').value.trim();
    const etd = document.getElementById('ctn_etd').value;
    const eta = document.getElementById('ctn_eta').value;
    const packingListFile = document.getElementById('ctn_packing_list').files[0];

    if (!number || !vessel || !etd || !eta) { alert('Please fill in Container Number, Vessel, Dispatch Date and ETA in Customs.'); return; }
    if (!packingListFile) { alert('Please upload the container Packing List before dispatching.'); return; }
    if (ctnSelected.size === 0) { alert('Please select at least one Inbound shipment to dispatch.'); return; }

    const btn = document.getElementById('ctnDispatchBtn');
    btn.disabled = true; btn.textContent = 'Dispatching...';

    const fd = new FormData();
    fd.append('type', 'sea');
    fd.append('status', 'loading');
    Array.from(ctnSelected).forEach(function(code) { fd.append('codes[]', code); });
    fd.append('container_number', number);
    fd.append('vessel_name', vessel);
    fd.append('etd_date', etd);
    fd.append('eta_date', eta);
    fd.append('packing_list', packingListFile);
    fd.append('carrier_name', document.getElementById('ctn_carrier').value.trim());
    fd.append('bl_number', document.getElementById('ctn_hbl').value.trim());
    fd.append('container_code', document.getElementById('ctn_code').value.trim());
    fd.append('load_date', document.getElementById('ctn_load_date').value);
    fd.append('so_number', document.getElementById('ctn_so').value.trim());

    $.ajax({
        url: '{{ route('bulk-scan.scan-batch') }}',
        method: 'POST',
        data: fd,
        processData: false,
        contentType: false,
        success: function(res) {
            if (!res.success) { alert(res.error || 'Dispatch failed.'); btn.disabled = false; btn.textContent = 'Dispatch Shipments'; return; }
            const failed = (res.results || []).filter(r => !r.success);
            if (failed.length) {
                alert(failed.length + ' shipment(s) could not be dispatched: ' + failed.map(f => f.code + ' — ' + f.error).join(', '));
            }
            window.location.href = '{{ route('containers.index') }}?container_number=' + encodeURIComponent(number);
        },
        error: function(xhr) {
            alert(xhr.responseJSON?.error || 'Dispatch failed.');
            btn.disabled = false; btn.textContent = 'Dispatch Shipments';
        }
    });
}
</script>

@endsection
