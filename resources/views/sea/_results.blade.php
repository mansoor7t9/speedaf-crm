<div id="seaResults" class="air-work">
    <header class="air-head">
        <div class="air-title">
            <i class="bi bi-water"></i>
            <h1>Sea Orders</h1>
        </div>
        <div class="air-stats" aria-label="Filtered orders">
            <div><span>Orders</span><strong>{{ number_format($totals['count']) }}</strong></div>
            <div><span>Total weight</span><strong>{{ number_format($totals['weight'],2) }} <small>kg</small></strong></div>
            <div><span>Volume</span><strong>{{ number_format($totals['cbm'],3) }} <small>CBM</small></strong></div>
            <div><span>Total billing</span><strong><small>PKR</small> {{ number_format($totals['amount']) }}</strong></div>
        </div>
        <div class="air-actions">
            <button type="button" class="btn btn-outline-secondary" onclick="openExportModal()"><i class="bi bi-download"></i> Export</button>
            <button type="button" class="btn air-create" data-bs-toggle="modal" data-bs-target="#newSeaOrderModal"><i class="bi bi-plus-lg"></i> New Sea Order</button>
        </div>
    </header>
    @php
        $filters=request()->only(['search','date_from','date_to','employee_id','container_number','vessel_name','per_page']);
        $airExpanded=request()->anyFilled(['date_from','date_to','employee_id','container_number','vessel_name']);
    @endphp
    <nav class="oa-pipeline" aria-label="Filter sea orders by stage">
        <a href="{{ route('sea.index',$filters) }}" class="oa-tab {{ !request('status') ? 'active' : '' }}">All <span class="cnt">{{ $stats['total'] ?? 0 }}</span></a>
        @foreach(\App\Http\Controllers\TrackingApiController::SEA_STAFF_KEYS as $status)
        <a href="{{ route('sea.index',$filters+['status'=>$status]) }}" class="oa-tab {{ request('status')===$status ? 'active' : '' }}">{{ \App\Http\Controllers\TrackingApiController::seaShortLabel($status) }} <span class="cnt">{{ $stats[$status] ?? 0 }}</span></a>
        @endforeach
    </nav>
    <form method="GET" action="{{ route('sea.index') }}" class="filter-grid air-filter" id="ordersFilterForm">
        <input type="hidden" name="per_page" value="{{ $orders->perPage() }}">
        <div class="air-find">
            <i class="bi bi-search"></i>
            <input type="search" aria-label="Search sea orders" name="search" class="form-control" placeholder="Order number, customer, BL or container" value="{{ request('search') }}">
        </div>
            <select name="status" aria-label="Shipment status" class="form-select">
                <option value="">All Status</option>
                @foreach($statuses as $k=>$v)
                <option value="{{ $k }}" {{ request('status')===$k?'selected':'' }}>{{ $v['label'] }}</option>
                @endforeach
            </select>
        <div class="air-actions">
            <button class="btn air-more" type="button" aria-controls="airExtra" aria-expanded="{{ $airExpanded ? 'true' : 'false' }}"><i class="bi bi-sliders"></i> Filters</button>
            <button class="btn air-apply" type="submit">Search</button>
            <a class="filter-clear-btn" href="{{ route('sea.index') }}" title="Clear all filters" aria-label="Clear all filters"><i class="bi bi-arrow-counterclockwise"></i></a>
        </div>
        <div id="airExtra" @if(!$airExpanded) hidden @endif>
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
            <div class="air-actions">
                @foreach(['Today'=>today(),'Week'=>today()->startOfWeek(),'Month'=>today()->startOfMonth()] as $label=>$day)
                    <button class="btn" type="button" data-air-start="{{ $day->toDateString() }}" data-air-end="{{ today()->toDateString() }}">{{ $label }}</button>
                @endforeach
            </div>
        </div>
    </form>

{{-- Unified pipeline + table card --}}
<div class="oa-card">

    <div class="oa-toolbar">
        <div class="air-views" role="group" aria-label="Table view">
            <button type="button" data-air-view="overview" aria-pressed="true"><i class="bi bi-list-ul"></i> Overview</button>
            <button type="button" data-air-view="sheet" aria-pressed="false"><i class="bi bi-table"></i> Full sheet</button>
        </div>
        <span class="air-selection" aria-live="polite"></span>
        @if(auth()->user()->isAdmin())
        <button type="button" hidden class="btn btn-sm btn-outline-danger air-remove" onclick="var ids=[].slice.call(document.querySelectorAll('.order-check:checked')).map(function(c){return c.value;});if(!ids.length){alert('Pehle orders tick karein');return;}if(!confirm(ids.length+' orders (unki invoice sameet) delete ho jayenge. Wapas nahi aayenge. Pakka?'))return;var f=document.getElementById('bulkDelForm');[].slice.call(f.querySelectorAll('.bd')).forEach(function(e){e.remove();});ids.forEach(function(i){var h=document.createElement('input');h.type='hidden';h.name='ids[]';h.value=i;h.className='bd';f.appendChild(h);});f.submit();"><i class="bi bi-trash"></i> Delete selected</button>
        @endif
        <div class="oa-perpage">
            Rows per page
            <select class="oa-perpage-select">
                @foreach([10,20,25,50,100] as $pp)
                <option value="{{ $pp }}" {{ (int)request('per_page',20)===$pp?'selected':'' }}>{{ $pp }}</option>
                @endforeach
            </select>
        </div>
    </div>

@include('orders._sheet_css')
@php
$chargeUnitLabels = ['kg'=>'Per KG','piece'=>'Per Piece','cbm'=>'Per CBM','all_in'=>'All In'];
$salesPalette = [['#ffe4cc','#c2410c'],['#ede9fe','#6d28d9'],['#dbeafe','#1d4ed8'],['#dcfce7','#15803d'],['#fce7f3','#be185d'],['#e0f2fe','#0369a1'],['#fef9c3','#a16207']];
$salesColor = fn($name) => $salesPalette[crc32(strtolower((string) $name)) % count($salesPalette)];
$fmt  = fn($v, $d = 0) => ($v === null || (float) $v == 0.0) ? '' : number_format((float) $v, $d);
$sum  = ['ctns'=>0,'gw'=>0,'cbm'=>0,'bill'=>0,'cost'=>0,'profit'=>0];
@endphp

@if(auth()->user()->isAdmin())
<form id="bulkDelForm" method="POST" action="{{ route('orders.bulk-delete') }}" style="display:none">@csrf</form>
@endif

<div class="sheet-wrap">
<table class="sheet-table">
    <thead>
        <tr>
            <th class="sticky-l" style="width:34px;"><input type="checkbox" onclick="document.querySelectorAll('.order-check').forEach(c=>c.checked=this.checked)"></th>
            <th class="sticky-l3">Job #</th>
            <th data-air-detail>Sales</th>
            <th>Customer</th>
            <th data-air-detail>Mark</th>
            <th data-air-detail>Goods</th>
            <th data-air-detail>CN (China Tracking)</th>
            <th data-air-detail>Warehouse</th>
            <th>Container #</th>
            <th data-air-detail title="Consol / container code">Consol #</th>
            <th data-air-detail>Inbound Date</th>
            <th title="Days since inbound. Stops when the shipment reaches the Karachi warehouse.">Transit Days</th>
            <th>Status</th>
            <th>CTNS</th>
            <th>G.W (KG)</th>
            <th>CBM</th>
            <th data-air-detail>Charge Unit</th>
            <th data-air-detail class="hl">Rate</th>
            <th class="hl">Bill</th>
            <th data-air-detail class="money">Cost Rate</th>
            <th data-air-detail class="money">Total Cost</th>
            <th data-air-detail class="money">Profit</th>
            <th class="money">Payment</th>
            <th class="sticky-r" style="padding:9px 6px;"></th>
        </tr>
    </thead>
    <tbody>
@forelse($orders as $order)
@php
$items      = $order->items;
$locked     = \App\Support\SeaBilling::locked($order);
$itemPriced = $items->sum('freight_amount') > 0 && $order->charge_unit !== 'all_in';
$fees       = \App\Support\SeaBilling::fees($order);
$order      = \App\Support\SeaBilling::display($order);
$seaStatus  = $order->sea_status ?? 'pending';
$resolvedStatus = \App\Http\Controllers\TrackingApiController::resolveSeaStaffKey($order);
$sc         = \App\Http\Controllers\TrackingApiController::seaStatusColor($resolvedStatus);
$cnList     = $items->pluck('china_tracking_number')->filter()->flatMap(fn($c) => preg_split('/\s*,\s*/', $c))->filter()->unique()->values();
$goods      = $order->cargo_description ?: $items->pluck('product_name')->filter()->unique()->join("\n");
$ctns       = (int) ($items->sum('cartons') ?: $order->total_pieces ?: $items->sum('quantity'));
$gw         = (float) $order->total_weight_kg;
$cbm        = (float) $order->total_cbm;
$unit       = $order->charge_unit ?? 'kg';
$pieces     = (float) ($order->total_pieces ?: $items->sum('quantity'));
$basis      = match($unit) { 'cbm' => $cbm, 'piece' => $pieces, 'all_in' => 1.0, default => $gw };
$rate       = (float) $order->charge_rate;
$bill       = (float) $order->total_amount;
$costRate   = (float) $order->cost_rate;
$totalCost  = $costRate > 0 ? round($basis * $costRate, 2) : null;
$profit     = ($totalCost !== null && $bill > 0)
                ? round($bill - $fees - $totalCost, 2)
                : (((float) $order->profit_amount || (float) $order->loss_amount) ? (float) $order->profit_amount - (float) $order->loss_amount : null);
$inv        = $order->invoice;
$received   = $inv ? (float) $inv->paid_amount : ($order->payment_received ? $bill : 0.0);
$balance    = $inv ? (float) $inv->balance_due : ($bill - $received);
$payState   = $bill <= 0 ? null : ($balance <= 0.5 ? 'paid' : ($received > 0 ? 'partial' : 'unpaid'));
$salesName  = $order->assignedTo?->name;
[$sBg, $sFg] = $salesColor($salesName);
$inboundDt  = $order->inbound_date ? \Carbon\Carbon::parse($order->inbound_date) : null;
$sum['ctns'] += $ctns; $sum['gw'] += $gw; $sum['cbm'] += $cbm; $sum['bill'] += $bill;
$sum['cost'] += (float) $totalCost; $sum['profit'] += (float) $profit;
$seaEditMeta = [
    'fees' => $fees,
    'bill' => $bill,
    'pricingNote' => $locked ? 'Billing locked · invoiced or closed order' : ($itemPriced ? 'Priced by item · update rates in item details' : ''),
    'id' => $order->id,
    'customer_id' => $order->customer_id,
    'cn' => $cnList->join("\n"),
    'customer_name' => $order->customer->name ?? '',
    'order_number' => $order->order_number,
    'origin_city' => $order->origin_city,
    'destination_city' => $order->destination_city,
    'eta_date' => $order->eta_date ? \Carbon\Carbon::parse($order->eta_date)->format('Y-m-d') : '',
    'cargo_description' => $order->cargo_description,
    'customer_reference' => $order->customer_reference,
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
            data-items='@json($items->map(fn($it) => ["name"=>$it->product_name,"cn"=>$it->china_tracking_number??""]))'>
            <td class="sticky-l"><input type="checkbox" class="order-check" value="{{ $order->id }}"></td>
            <td class="sticky-l3 l">
                <span title="{{ \App\Http\Controllers\TrackingApiController::seaStatusLabel($resolvedStatus) }}" style="display:inline-block;width:7px;height:7px;border-radius:50%;background:{{ $sc }};margin-right:4px;vertical-align:middle;"></span><a href="{{ route('sea.show', $order) }}" class="job">{{ $order->order_number }}</a>
                @if($order->branch)<span class="mini-badge" style="background:rgba(99,102,241,.1);color:#6366f1;" title="{{ $order->branch->name }}">{{ $order->branch->code }}</span>@endif
                @if($order->cple_tracking_number && $order->cple_tracking_number !== $order->order_number)<div class="sub">{{ $order->cple_tracking_number }}</div>@endif
            </td>
            <td data-air-detail>@if($salesName)<span class="sales-pill" style="background:{{ $sBg }};color:{{ $sFg }};">{{ \Illuminate\Support\Str::of($salesName)->explode(' ')->first() }}</span>@endif</td>
            <td class="l">{{ $order->customer->name ?? 'Deleted Customer' }}@if(!empty($order->customer->company_name))<div class="sub">{{ $order->customer->company_name }}</div>@endif @if(!empty($order->customer->mobile))<div class="sub">{{ $order->customer->mobile }}</div>@endif</td>
            <td data-air-detail>{{ $order->customer_reference }}</td>
            <td data-air-detail class="multi">{!! nl2br(e($goods)) !!}</td>
            <td data-air-detail class="multi" style="font-family:ui-monospace,monospace;font-size:.72rem;">{!! $cnList->map(fn($c) => e($c))->join('<br>') !!}</td>
            <td data-air-detail>{{ $order->origin_city }}</td>
            <td>@if($order->container_number)<span style="font-family:ui-monospace,monospace;font-size:.72rem;">{{ $order->container_number }}</span>@if($order->vessel_name)<div class="sub">{{ $order->vessel_name }}</div>@endif @endif</td>
            <td data-air-detail>{{ $order->container_code }}</td>
            <td data-air-detail>{{ ($inboundDt ?? $order->order_date ?? $order->created_at)?->format('d-M-Y') }}</td>
            @php
                $tStart   = ($inboundDt ?? ($order->order_date ? \Carbon\Carbon::parse($order->order_date) : $order->created_at))?->copy()->startOfDay();
                $arrivedK = in_array($resolvedStatus, ['khi_warehouse','payment_received','last_mile','delivered'], true);
                $cHist    = (array) ($order->container_status_history ?? []);
                $arrAt    = null;
                if ($arrivedK) {
                    $raw   = $cHist['closed'] ?? ($khiDates[$order->id]['at'] ?? null);
                    $arrAt = $raw ? \Carbon\Carbon::parse($raw)->startOfDay() : null;
                }
                $tEnd  = $arrivedK ? $arrAt : now()->startOfDay();
                $tDays = ($tStart && $tEnd) ? max(0, (int) $tStart->diffInDays($tEnd)) : null;
            @endphp
            <td style="text-align:center;white-space:nowrap;" title="{{ $arrivedK ? 'Reached Karachi WH' . ($arrAt ? ' on ' . $arrAt->format('d-M-Y') : '') : 'Still in transit' }}">
                @if($tDays !== null)
                    <span style="font-weight:800;color:{{ $arrivedK ? '#10b981' : '#ff6a00' }};">{{ $tDays }}</span><span style="font-size:.68rem;color:#94a3b8;"> d</span>
                @else
                    <span style="color:#cbd5e1;">&mdash;</span>
                @endif
            </td>
            <td><span title="{{ \App\Http\Controllers\TrackingApiController::seaStatusLabel($resolvedStatus) }}" style="color:{{ $sc }};font-weight:700;font-size:.72rem;">{{ \App\Http\Controllers\TrackingApiController::seaShortLabel($resolvedStatus) }}</span>
                @php $seaLbl = $order->order_number . ' · ' . ($order->customer->name ?? ''); @endphp
            </td>
            <td>{{ $ctns ?: '' }}</td>
            <td class="r">{{ $fmt($gw, 2) }}</td>
            <td class="r">{{ $fmt($cbm, 3) }}</td>
            <td data-air-detail>{{ $chargeUnitLabels[$unit] ?? $unit }}</td>
            <td data-air-detail class="r">{{ $fmt($rate, 2) }}</td>
            <td class="r fw-600">{{ $fmt($bill) }}
                @if($locked && abs($bill - round($basis * $rate, 2) - $fees) >= 0.01)
                    <div class="sub">Booked bill</div>
                @elseif($itemPriced)
                    <div class="sub">Item rates</div>
                @endif
                @if($fees != 0)<div class="sub">Incl. {{ number_format($fees, 2) }} fees</div>@endif
            </td>
            <td data-air-detail class="r">{{ $fmt($costRate, 2) }}</td>
            <td data-air-detail class="r">{{ $fmt($totalCost) }}</td>
            <td data-air-detail class="r {{ ($profit ?? 0) < 0 ? 'neg' : '' }}">{{ $profit === null ? '' : number_format($profit) }}</td>
            <td>@if($payState)<span class="pay pay-{{ $payState }}">{{ ucfirst($payState) }}</span>@endif</td>
            <td class="sticky-r">
                <div class="row-actions">
                    <a href="{{ route('orders.invoice-pdf', $order) }}" class="icon-btn" style="color:#ea580c;border-color:rgba(234,88,12,.35);" title="Download invoice (PDF)"><i class="bi bi-file-earmark-arrow-down"></i></a>
                    @if($seaStatus === 'khi_warehouse')
                    <button type="button" class="next-btn" style="color:#059669;border-color:rgba(16,185,129,.45);" onclick="seaPayReceived({{ $order->id }}, @js($seaLbl))" title="Next step: Payment received"><i class="bi bi-arrow-right-circle"></i> Payment</button>
                    @elseif($seaStatus === 'payment_received')
                    <button type="button" class="next-btn" style="color:#7c3aed;border-color:rgba(139,92,246,.45);" onclick="seaLastMile({{ $order->id }}, @js($seaLbl))" title="Next step: Last Mile"><i class="bi bi-arrow-right-circle"></i> Last Mile</button>
                    @elseif($seaStatus === 'last_mile')
                    <button type="button" class="next-btn" style="color:#059669;border-color:rgba(16,185,129,.45);" onclick="seaDelivered({{ $order->id }}, @js($seaLbl))" title="Next step: Delivered"><i class="bi bi-arrow-right-circle"></i> Delivered</button>
                    @endif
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
            <td colspan="24">
                <div class="crm-table-empty">
                    <i class="bi bi-water" style="font-size:2.5rem;color:#e2e8f0;display:block;margin-bottom:10px;"></i>
                    <div style="color:#94a3b8;font-size:.88rem;">No sea orders found</div>
                    <div class="mt-3"><a href="{{ route('sea.create') }}" class="btn btn-crm btn-sm">Create First Sea Order</a></div>
                </div>
            </td>
        </tr>
@endforelse
    </tbody>
    @if($orders->count())
    <tfoot>
        <tr>
            <td class="sticky-l"></td>
            <td class="sticky-l3" style="text-align:left;">Page total</td>
            <td colspan="4"></td><td data-air-detail colspan="7"></td>
            <td style="text-align:center;">{{ number_format($sum['ctns']) }}</td>
            <td>{{ number_format($sum['gw'], 2) }}</td>
            <td>{{ number_format($sum['cbm'], 3) }}</td>
            <td data-air-detail></td>
            <td data-air-detail></td>
            <td>{{ number_format($sum['bill']) }}</td>
            <td data-air-detail></td>
            <td data-air-detail>{{ number_format($sum['cost']) }}</td>
            <td data-air-detail class="{{ $sum['profit'] < 0 ? 'neg' : '' }}">{{ number_format($sum['profit']) }}</td>
            <td></td>
            <td class="sticky-r"></td>
        </tr>
    </tfoot>
    @endif
</table>
</div>
</div>{{-- /.oa-card --}}

<div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">
    <div style="font-size:.78rem;color:#94a3b8;">Showing {{ $orders->firstItem() ?? 0 }}–{{ $orders->lastItem() ?? 0 }} of {{ $orders->total() }} sea orders</div>
    @if($orders->hasPages())
    {{ $orders->withQueryString()->links('pagination::bootstrap-5') }}
    @endif
</div>

</div>{{-- /#seaResults --}}
