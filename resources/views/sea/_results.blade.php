<div class="sea-scroll-lock" id="seaResults">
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
