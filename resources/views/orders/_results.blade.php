<div id="ordersResults">

{{-- Filters --}}
<div class="card mb-3 p-3 filter-form">
    <div class="filter-toolbar-row">
    <form method="GET" action="{{ route('orders.index') }}" class="filter-grid" id="ordersFilterForm">
        <div class="filter-field" style="grid-column:span 2;">
            <label>Search</label>
            <div class="input-group">
                <span class="input-group-text border-end-0 bg-white" style="height:34px;"><i class="bi bi-search" style="font-size:.75rem;color:#94a3b8;"></i></span>
                <input type="text" name="search" class="form-control border-start-0" placeholder="Waybill #, customer..." value="{{ request('search') }}" style="height:34px;">
            </div>
        </div>
        <div class="filter-field">
            <label>Status</label>
            <select name="status" class="form-select">
                <option value="">All Status</option>
                @foreach([
                    'pending'=>'Book Parcel',
                    'shipment_inbound'=>'Inbound',
                    'clearance_in_process'=>'Clearance',
                    'delivery_to_airport'=>'Outbound',
                    'flight_departed'=>'Departed',
                    'customs'=>'PK Customs',
                    'khi_warehouse'=>'KHI WH',
                    'payment_received'=>'Payment',
                    'departed_for_tcs'=>'Last Mile',
                    'delivered'=>'Delivered',
                ] as $v=>$l)
                <option value="{{ $v }}" {{ request('status')===$v?'selected':'' }}>{{ $l }}</option>
                @endforeach
            </select>
        </div>
        <div class="filter-field">
            <label>Date From</label>
            <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}">
        </div>
        <div class="filter-field">
            <label>Date To</label>
            <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}">
        </div>
        @if(auth()->user()->canViewAllData())
        <div class="filter-field">
            <label>Staff</label>
            <select name="employee_id" class="form-select">
                <option value="">All Staff</option>
                @foreach(\App\Models\User::where('status','active')->whereNotIn('role',['super_admin'])->get() as $emp)
                <option value="{{ $emp->id }}" {{ request('employee_id')==$emp->id?'selected':'' }}>{{ $emp->name }}</option>
                @endforeach
            </select>
        </div>
        @endif
        <div class="filter-field filter-actions">
            <label>&nbsp;</label>
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-crm" style="height:34px;"><i class="bi bi-search me-1"></i>Search</button>
                <a href="{{ route('orders.index') }}" class="btn btn-outline-secondary filter-clear-btn" style="height:34px;display:flex;align-items:center;"><i class="bi bi-x"></i></a>
            </div>
        </div>
        <div class="filter-field filter-actions">
            <label>&nbsp;</label>
            <div class="d-flex gap-2">
                <div class="dropdown">
                    <button type="button" class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown" style="height:34px;">
                        <i class="bi bi-download me-1"></i>Export
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="{{ route('export.air.pdf') }}?{{ request()->getQueryString() }}"><i class="bi bi-file-pdf me-2" style="color:#ef4444;"></i>PDF</a></li>
                        <li><a class="dropdown-item" href="{{ route('export.air.excel') }}?{{ request()->getQueryString() }}"><i class="bi bi-file-excel me-2" style="color:#10b981;"></i>Excel</a></li>
                    </ul>
                </div>
                <a href="{{ route('orders.create') }}" class="btn btn-crm" style="height:34px;white-space:nowrap;display:flex;align-items:center;">
                    <i class="bi bi-plus me-1"></i>New Order
                </a>
            </div>
        </div>
    </form>
    <div class="oa-summary-compact">
        <div>
            <div class="oa-summary-compact-value">{{ $totals['count'] }}</div>
            <div class="oa-summary-compact-label">Waybills</div>
        </div>
        <span class="oa-summary-compact-divider"></span>
        <div>
            <div class="oa-summary-compact-value" style="color:var(--primary-dark);">{{ number_format($totals['weight'],2) }} kg</div>
            <div class="oa-summary-compact-label">Charge Weight</div>
        </div>
        <span class="oa-summary-compact-divider"></span>
        <div>
            <div class="oa-summary-compact-value" style="color:#10b981;">PKR {{ number_format($totals['amount']) }}</div>
            <div class="oa-summary-compact-label">Revenue</div>
        </div>
    </div>
    </div>
    {{-- Quick dates --}}
    <div class="quick-dates">
        @foreach([
            ['Today',now()->format('Y-m-d'),now()->format('Y-m-d')],
            ['Week',now()->startOfWeek()->format('Y-m-d'),now()->format('Y-m-d')],
            ['Month',now()->startOfMonth()->format('Y-m-d'),now()->format('Y-m-d')],
        ] as [$lbl,$from,$to])
        @php $isActive = request('date_from')===$from && request('date_to')===$to; @endphp
        <a href="{{ route('orders.index') }}?date_from={{ $from }}&date_to={{ $to }}" class="quick-date-btn {{ $isActive?'active':'' }}">{{ $lbl }}</a>
        @endforeach
    </div>
</div>

{{-- Unified pipeline + table card --}}
<div class="oa-card">

    {{-- Status pipeline --}}
    <div class="oa-pipeline">
        @php
        $allCount = array_sum(array_values($stats));
        $pipes = [
            [null,                  'All',        $allCount],
            ['pending',             'Book Parcel',$stats['pending']??0],
            ['shipment_inbound',    'Inbound',    $stats['shipment_inbound']??0],
            ['clearance_in_process','Clearance',  $stats['clearance_in_process']??0],
            ['delivery_to_airport', 'Outbound',   $stats['delivery_to_airport']??0],
            ['flight_departed',     'Departed',   $stats['flight_departed']??0],
            ['customs',             'PK Customs', $stats['customs']??0],
            ['khi_warehouse',       'KHI WH',     $stats['khi_warehouse']??0],
            ['payment_received',    'Payment',    $stats['payment_received']??0],
            ['departed_for_tcs',    'Last Mile',  $stats['departed_for_tcs']??0],
            ['delivered',           'Delivered',  $stats['delivered']??0],
        ];
        $activeStatus = request('status');
        @endphp
        @foreach($pipes as [$status,$label,$count])
        @php
            $isActive = $status === null ? !$activeStatus : $activeStatus === $status;
            $url      = $status ? route('orders.index').'?status='.$status : route('orders.index');
        @endphp
        <a href="{{ $url }}" class="oa-tab {{ $isActive ? 'active' : '' }}">
            {{ $label }} <span class="cnt">{{ $count }}</span>
        </a>
        @endforeach
    </div>

    {{-- Toolbar --}}
    <div class="oa-toolbar">
        <div class="oa-toolbar-text">Showing {{ $orders->firstItem() ?? 0 }}–{{ $orders->lastItem() ?? 0 }} of {{ $orders->total() }} waybills</div>
        <div class="oa-perpage">
            Rows per page
            <select class="oa-perpage-select">
                @foreach([10,20,25,50,100] as $pp)
                <option value="{{ $pp }}" {{ (int)request('per_page',20)===$pp?'selected':'' }}>{{ $pp }}</option>
                @endforeach
            </select>
        </div>
    </div>

<div class="crm-table-wrap">
<table class="crm-table">
    <thead>
        <tr>
            <th style="width:28px;"><input type="checkbox" onclick="document.querySelectorAll('.order-check').forEach(c=>c.checked=this.checked)"></th>
            <th>Waybill Number</th>
            <th>Tracking</th>
            <th>Waybill Status</th>
            <th>Customer Name</th>
            <th>Cus Acc No.</th>
            <th>Order Date</th>
            <th>Inbound Date</th>
            <th class="text-end">Gross Wt</th>
            <th class="text-end">Charge Wt</th>
            <th class="text-end">Total Amount</th>
            <th>Sales</th>
            <th style="width:150px;">Actions</th>
        </tr>
    </thead>
    <tbody>
@forelse($orders as $order)
@php
$firstItem  = $order->items->first();
$cnTracking = $firstItem->china_tracking_number ?? null;
$spdTracking= $order->speedaf_tracking_number ?? $firstItem?->speedaf_tracking_number;
$totalItems = $order->items->count();
$nextStatus = $order->next_status;
$nextLabel  = $order->next_status_label;
$statusColors = [
    'pending'=>'#94a3b8','shipment_inbound'=>'#ff8300',
    'clearance_in_process'=>'#0ea5e9','delivery_to_airport'=>'#8b5cf6',
    'flight_departed'=>'#6366f1','customs'=>'#f59e0b',
    'khi_warehouse'=>'#10b981','payment_received'=>'#f59e0b',
    'departed_for_tcs'=>'#8b5cf6','delivered'=>'#10b981','cancelled'=>'#ef4444',
];
$statusLabelsShort = [
    'pending'=>'Book Parcel','shipment_inbound'=>'Inbound','clearance_in_process'=>'Clearance',
    'delivery_to_airport'=>'Outbound','flight_departed'=>'Departed','customs'=>'PK Customs',
    'khi_warehouse'=>'KHI WH','payment_received'=>'Payment','departed_for_tcs'=>'Last Mile',
    'delivered'=>'Delivered','cancelled'=>'Cancelled',
];
$sColor = $statusColors[$order->status] ?? '#94a3b8';
$btnColor = $statusColors[$nextStatus] ?? '#ff8300';
@endphp
        <tr id="row-{{ $order->id }}"
            data-order-id="{{ $order->id }}"
            data-status="{{ $order->status }}"
            data-ship-type="{{ $order->shipment_type }}"
            data-items='@json($order->items->map(fn($it) => ["name"=>$it->product_name,"cn"=>$it->china_tracking_number??""]))'>
            <td><input type="checkbox" class="order-check" value="{{ $order->id }}"></td>
            <td>
                <a href="{{ route('orders.show', $order) }}" class="order-num">{{ $order->order_number }}</a>
                @if($order->branch)<span class="mini-badge" style="background:rgba(99,102,241,.1);color:#6366f1;" title="{{ $order->branch->name }}">{{ $order->branch->code }}</span>@endif
                @if($order->payment_received)<span class="mini-badge" style="background:rgba(16,185,129,.1);color:#10b981;"><i class="bi bi-check-circle-fill"></i></span>@endif
                @if($order->cple_tracking_number)<div class="sub-code">CPLE: {{ $order->cple_tracking_number }}</div>@endif
            </td>
            <td>
                @if($cnTracking)<code class="track-code" style="background:#f1f5f9;color:#475569;">CN: {{ $cnTracking }}</code>@endif
                @if($spdTracking)<code class="track-code">SPD: {{ $spdTracking }}</code>@endif
                @if($order->tcs_tracking_number)<code class="track-code" style="background:rgba(16,185,129,.08);color:#10b981;">{{ $order->local_courier ?? 'TCS' }}: {{ $order->tcs_tracking_number }}</code>@endif
                @if($totalItems > 1)<span class="track-more">+{{ $totalItems-1 }} more item{{ $totalItems-1>1?'s':'' }}</span>@endif
            </td>
            <td><span class="status-badge" style="background:{{ $sColor }}1a;color:{{ $sColor }};"><span class="dot" style="background:{{ $sColor }};"></span>{{ $statusLabelsShort[$order->status] ?? $order->status_label }}</span></td>
            <td>
                <div class="cust-name">{{ $order->customer->name ?? 'Deleted Customer' }}</div>
                <div class="cust-sub">{{ $order->customer->mobile ?? '' }}</div>
            </td>
            <td>{{ $order->customer->customer_code ?? '—' }}</td>
            <td>{{ $order->order_date ? $order->order_date->format('d M Y') : $order->created_at->format('d M Y') }}</td>
            <td>{{ $order->inbound_date ? $order->inbound_date->format('d M Y') : '—' }}</td>
            <td class="text-end">{{ $order->total_weight_kg > 0 ? number_format($order->total_weight_kg,2).' kg' : '—' }}</td>
            <td class="text-end">{{ $order->total_chargeable_weight > 0 ? number_format($order->total_chargeable_weight,2).' kg' : '—' }}</td>
            <td class="text-end" style="font-weight:700;color:{{ $order->total_amount>0?'var(--primary)':'#cbd5e1' }};">{{ $order->total_amount > 0 ? 'PKR '.number_format($order->total_amount) : '—' }}</td>
            <td>
                @if($order->assignedTo)
                <span class="staff-chip"><span class="staff-avatar">{{ strtoupper(substr($order->assignedTo->name,0,1)) }}</span>{{ $order->assignedTo->name }}</span>
                @else — @endif
            </td>
            <td>
                <div class="row-actions">
                    @if($nextStatus && $order->status !== 'delivered' && $order->status !== 'cancelled')
                    @php $canChange = auth()->user()->isOperationsRole() || auth()->user()->isSuperAdmin() || ($nextStatus === 'shipment_inbound' && auth()->user()->isSales()); @endphp
                    @if($canChange)
                    <button onclick="triggerNext({{ $order->id }}, '{{ $nextStatus }}')"
                            id="nextBtn-{{ $order->id }}"
                            class="icon-btn next-icon"
                            style="background:{{ $btnColor }};"
                            title="{{ $nextLabel }}">
                        <i class="bi bi-arrow-right-circle-fill"></i>
                    </button>
                    @endif
                    @endif
                    <a href="{{ route('orders.show', $order) }}" class="icon-btn" title="View"><i class="bi bi-eye"></i></a>
                    <a href="{{ route('orders.edit', $order) }}" class="icon-btn" title="Edit"><i class="bi bi-pencil"></i></a>
                    @if($order->invoice_id)
                    <a href="{{ route('invoices.show', $order->invoice_id) }}" class="icon-btn" style="color:#10b981;border-color:rgba(16,185,129,.3);" title="Invoice"><i class="bi bi-receipt"></i></a>
                    @endif
                    <button onclick="confirmDelete({{ $order->id }}, '{{ $order->order_number }}')" class="icon-btn del-icon" title="Delete"><i class="bi bi-trash3"></i></button>
                </div>
            </td>
        </tr>
@empty
        <tr>
            <td colspan="13">
                <div class="crm-table-empty">
                    <i class="bi bi-box-seam" style="font-size:2.5rem;color:#e2e8f0;display:block;margin-bottom:10px;"></i>
                    <div style="color:#94a3b8;font-size:.88rem;">No orders found</div>
                    <div class="mt-3"><a href="{{ route('orders.create') }}" class="btn btn-crm btn-sm">Create First Order</a></div>
                </div>
            </td>
        </tr>
@endforelse
    </tbody>
</table>
</div>
</div>{{-- /.oa-card --}}

<div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">
    <div style="font-size:.78rem;color:#94a3b8;">Total {{ $orders->total() }} waybills</div>
    @if($orders->hasPages())
    {{ $orders->withQueryString()->links('pagination::bootstrap-5') }}
    @endif
</div>

</div>{{-- /#ordersResults --}}
