@extends('layouts.app')
@section('title', 'Containers')
@section('content')

<style>
.ctn-header { display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:12px; margin-bottom:20px; }
.ctn-header h1 { font-size:1.5rem; font-weight:800; color:#0f172a; margin:0; }
.ctn-header p { font-size:.8rem; color:#94a3b8; margin:2px 0 0; }

.ctn-filter { display:flex; gap:12px; align-items:flex-end; flex-wrap:wrap; background:#fff; border:1px solid #f1f5f9; border-radius:14px; padding:16px 20px; margin-bottom:20px; }
.ctn-filter label { display:block; font-size:.62rem; font-weight:700; color:#94a3b8; text-transform:uppercase; letter-spacing:.4px; margin-bottom:4px; }
.ctn-filter select, .ctn-filter input { height:34px; font-size:.78rem; border-radius:8px; border:1px solid #e2e8f0; padding:0 12px; min-width:180px; }

.ctn-summary { display:flex; gap:0; margin-bottom:20px; border-radius:16px; overflow:hidden; background:linear-gradient(135deg, rgba(255,131,0,.08), rgba(255,131,0,.015)); border:1px solid #e2e8f0; }
.ctn-summary-item { flex:1; padding:18px 24px; border-right:1px solid #e2e8f0; }
.ctn-summary-item:last-child { border-right:none; }
.ctn-summary-value { font-size:1.5rem; font-weight:800; color:#0f172a; line-height:1; }
.ctn-summary-label { font-size:.66rem; font-weight:700; color:#94a3b8; text-transform:uppercase; letter-spacing:.6px; margin-top:5px; }

.ctn-table-card { background:#fff; border:1px solid #f1f5f9; border-radius:14px; overflow:hidden; }
.ctn-table-head { display:flex; justify-content:space-between; align-items:center; padding:18px 24px 12px; }
.ctn-table-head .title { font-size:.86rem; font-weight:800; color:#0f172a; }
.ctn-table-head .meta { font-size:.72rem; color:#94a3b8; }
.ctn-table { width:100%; border-collapse:collapse; font-size:.8rem; }
.ctn-table thead th { font-size:.66rem; font-weight:700; text-transform:uppercase; letter-spacing:.4px; color:#94a3b8; padding:9px 24px; border-bottom:1px solid #e2e8f0; text-align:center; }
.ctn-table tbody td { padding:10px 24px; text-align:center; border-bottom:1px solid #f1f5f9; }
.ctn-table tbody tr:nth-child(even) { background:#fbfcfe; }
.ctn-empty { padding:56px 20px; text-align:center; color:#cbd5e1; }

/* Modal */
.ctn-field-label { font-size:.74rem; font-weight:700; color:#475569; margin-bottom:4px; display:block; }
.ctn-list-card { border:1px solid #e2e8f0; border-radius:12px; max-height:260px; overflow-y:auto; }
.ctn-list-row { display:flex; align-items:center; gap:14px; padding:12px 16px; border-bottom:1px solid #f8fafc; cursor:pointer; }
.ctn-list-row:last-child { border-bottom:none; }
.ctn-list-row input[type=checkbox] { width:18px; height:18px; accent-color:#ff8300; flex-shrink:0; }
.ctn-list-row .info { flex:1; }
.ctn-list-row .ord { font-weight:700; font-size:.82rem; color:#0f172a; }
.ctn-list-row .goods { font-size:.72rem; color:#94a3b8; }
.ctn-list-row .wt { font-weight:700; font-size:.8rem; color:#475569; }
.ctn-sel-count { font-size:.76rem; font-weight:700; color:#ff8300; margin-top:8px; }
</style>

<div class="ctn-header">
    <div>
        <h1><i class="bi bi-box-seam-fill me-2" style="color:#ff8300;"></i>Containers</h1>
        <p>Search a container to see its shipments, or dispatch a new container from Inbound orders.</p>
    </div>
    <button type="button" class="btn btn-crm" data-bs-toggle="modal" data-bs-target="#newContainerModal">
        <i class="bi bi-plus me-1"></i>New Container Dispatch
    </button>
</div>

<form method="GET" class="ctn-filter">
    <div>
        <label>Container Number</label>
        <select name="container_number" class="form-select" onchange="this.form.submit()">
            <option value="">Select a container...</option>
            @foreach($containerNumbers as $cn)
            <option value="{{ $cn }}" {{ request('container_number')===$cn?'selected':'' }}>{{ $cn }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label>Vessel</label>
        <select name="vessel_name" class="form-select">
            <option value="">All Vessels</option>
            @foreach($vesselNames as $v)
            <option value="{{ $v }}" {{ request('vessel_name')===$v?'selected':'' }}>{{ $v }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label>Status</label>
        <select name="status" class="form-select">
            <option value="">All Status</option>
            @foreach($seaLabels as $k => $l)
            <option value="{{ $k }}" {{ request('status')===$k?'selected':'' }}>{{ $l }}</option>
            @endforeach
        </select>
    </div>
    <div class="d-flex gap-2">
        <button class="btn btn-crm" style="height:34px;"><i class="bi bi-search me-1"></i>Search</button>
        <a href="{{ route('containers.index') }}" class="btn btn-outline-secondary" style="height:34px;display:flex;align-items:center;"><i class="bi bi-x"></i></a>
    </div>
</form>

<div class="ctn-summary">
    <div class="ctn-summary-item">
        <div class="ctn-summary-value">{{ $totals['count'] }}</div>
        <div class="ctn-summary-label">Shipments in Container</div>
    </div>
    <div class="ctn-summary-item">
        <div class="ctn-summary-value">{{ number_format($totals['weight'],2) }} <span style="font-size:.9rem;font-weight:700;">kg</span></div>
        <div class="ctn-summary-label">Total Gross Weight</div>
    </div>
    <div class="ctn-summary-item">
        <div class="ctn-summary-value">{{ number_format($totals['cbm'],2) }} <span style="font-size:.9rem;font-weight:700;">CBM</span></div>
        <div class="ctn-summary-label">Total CBM</div>
    </div>
    <div class="ctn-summary-item">
        <div class="ctn-summary-value" style="color:#10b981;">PKR {{ number_format($totals['amount']) }}</div>
        <div class="ctn-summary-label">Total Revenue</div>
    </div>
</div>

<div class="ctn-table-card">
    <div class="ctn-table-head">
        <div class="title">{{ request('container_number') ?: 'No container selected' }}{{ $orders->count() ? ' — '.$orders->count().' Shipment'.($orders->count()>1?'s':'') : '' }}</div>
        @if($containerMeta)
        <div class="meta">
            Vessel: {{ $containerMeta['vessel_name'] ?? '—' }}
            &nbsp;•&nbsp; Dispatched {{ $containerMeta['etd_date'] ? \Carbon\Carbon::parse($containerMeta['etd_date'])->format('d M Y') : '—' }}
            &nbsp;•&nbsp; ETA Customs {{ $containerMeta['eta_date'] ? \Carbon\Carbon::parse($containerMeta['eta_date'])->format('d M Y') : '—' }}
        </div>
        @endif
    </div>

    @if($orders->isEmpty())
    <div class="ctn-empty">
        <i class="bi bi-box-seam" style="font-size:2rem;color:#e2e8f0;"></i>
        <p class="mt-2 mb-0">{{ request('container_number') ? 'No shipments found for this container.' : 'Select a container above to see its shipments.' }}</p>
    </div>
    @else
    <div style="overflow-x:auto;">
    <table class="ctn-table">
        <thead>
            <tr>
                <th>Order #</th>
                <th>CN Tracking</th>
                <th>Customer</th>
                <th>Goods</th>
                <th>Qty</th>
                <th>Weight</th>
                <th>CBM</th>
                <th>Status</th>
                <th>ETA</th>
            </tr>
        </thead>
        <tbody>
        @foreach($orders as $order)
        @php
            $firstItem = $order->items->first();
            $sc = $seaColors[$order->sea_status ?? 'pending'] ?? '#94a3b8';
        @endphp
        <tr>
            <td><a href="{{ route('sea.show', $order) }}" class="order-num">{{ $order->order_number }}</a></td>
            <td>{{ $firstItem->china_tracking_number ?? '—' }}</td>
            <td>{{ $order->customer->name ?? 'Deleted Customer' }}</td>
            <td>{{ $firstItem->product_name ?? '—' }}</td>
            <td>{{ $order->items->sum('quantity') ?: '—' }}</td>
            <td>{{ $order->total_weight_kg > 0 ? number_format($order->total_weight_kg,2).' kg' : '—' }}</td>
            <td>{{ $order->total_cbm > 0 ? number_format($order->total_cbm,3) : '—' }}</td>
            <td><span class="status-text" style="color:{{ $sc }};"><span class="status-dot" style="background:{{ $sc }};"></span>{{ $seaLabels[$order->sea_status ?? 'pending'] ?? $order->sea_status }}</span></td>
            <td>{{ $order->eta_date ? \Carbon\Carbon::parse($order->eta_date)->format('d M Y') : '—' }}</td>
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
            '<div class="info"><div class="ord">' + o.order_number + ' &bull; ' + o.customer + '</div><div class="goods">' + o.goods + '</div></div>' +
            '<div class="wt">' + o.weight + '</div>' +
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

    if (!number || !vessel || !etd || !eta) { alert('Please fill in Container Number, Vessel, Dispatch Date and ETA in Customs.'); return; }
    if (ctnSelected.size === 0) { alert('Please select at least one Inbound shipment to dispatch.'); return; }

    const btn = document.getElementById('ctnDispatchBtn');
    btn.disabled = true; btn.textContent = 'Dispatching...';

    $.ajax({
        url: '{{ route('bulk-scan.scan-batch') }}',
        method: 'POST',
        data: {
            type: 'sea',
            status: 'loading',
            codes: Array.from(ctnSelected),
            container_number: number,
            vessel_name: vessel,
            etd_date: etd,
            eta_date: eta,
        },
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
