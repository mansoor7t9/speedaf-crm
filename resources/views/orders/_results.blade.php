<div id="ordersResults" class="air-work">
    <header class="air-head">
        <div class="air-title">
            <i class="bi bi-airplane-fill"></i>
            <div><h1>Air orders</h1><span>China <i class="bi bi-arrow-right"></i> Pakistan</span></div>
        </div>
        <div class="air-stats" aria-label="Filtered orders">
            <div><span>Orders</span><strong>{{ number_format($totals['count']) }}</strong></div>
            <div><span>Total weight</span><strong>{{ number_format($totals['weight'],2) }} <small>kg</small></strong></div>
            <div><span>Order value</span><strong><small>PKR</small> {{ number_format($totals['amount']) }}</strong></div>
        </div>
        <div class="air-actions">
                <div class="dropdown">
                    <button type="button" class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown" >
                        <i class="bi bi-download me-1"></i>Export
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="{{ route('export.air.pdf') }}?{{ request()->getQueryString() }}"><i class="bi bi-file-pdf me-2" style="color:#ef4444;"></i>PDF</a></li>
                        <li><a class="dropdown-item" href="{{ route('export.air.excel') }}?{{ request()->getQueryString() }}"><i class="bi bi-file-excel me-2" style="color:#10b981;"></i>Excel</a></li>
                    </ul>
                </div>
            <button type="button" onclick="openNewOrderModal()" class="btn air-create"><i class="bi bi-plus-lg"></i> New order</button>
        </div>
    </header>
    @php
        $airFilters = request()->only(['search','date_from','date_to','employee_id','per_page','sort','status']);
        $airExpanded = request()->filled('date_from') || request()->filled('date_to') || request()->filled('employee_id');
    @endphp
    <form method="GET" action="{{ route('orders.index') }}" class="filter-grid air-filter" id="ordersFilterForm">
        <input type="hidden" name="per_page" value="{{ $orders->perPage() }}">
        <input type="hidden" name="sort" value="{{ request('sort') === 'asc' ? 'asc' : 'desc' }}">
        <div class="air-find">
            <i class="bi bi-search"></i>
            <input type="search" aria-label="Search air orders" name="search" class="form-control" placeholder="Job number, customer, phone, mark or tracking" value="{{ request('search') }}">
        </div>
            <select name="status" aria-label="Shipment status" class="form-select">
                <option value="">All stages</option>
                @foreach([
                    'pending'=>'Book Parcel',
                    'shipment_inbound'=>'Inbound',
                    'clearance_in_process'=>'Clearance',
                    'delivery_to_airport'=>'Outbound',
                    'flight_departed'=>'Departed',
                    'flight_arrived'=>'Flight Arrived',
                    'customs'=>'PK Customs',
                    'khi_warehouse'=>'KHI WH',
                    'payment_received'=>'Payment',
                    'departed_for_tcs'=>'Last Mile',
                    'delivered'=>'Delivered','cancelled'=>'Cancelled',
                ] as $v=>$l)
                <option value="{{ $v }}" {{ request('status')===$v?'selected':'' }}>{{ $l }}</option>
                @endforeach
            </select>
        <div class="air-actions">
            <button class="btn air-more" type="button" aria-controls="airExtra" aria-expanded="{{ $airExpanded ? 'true' : 'false' }}"><i class="bi bi-sliders"></i> Filters</button>
            <button class="btn air-apply" type="submit">Search</button>
            <a class="filter-clear-btn" href="{{ route('orders.index') }}" title="Clear all filters" aria-label="Clear all filters"><i class="bi bi-arrow-counterclockwise"></i></a>
        </div>
        <div id="airExtra" @if(!$airExpanded) hidden @endif>
            <div class="filter-field"><label for="airFrom">Booked from</label><input id="airFrom" type="date" name="date_from" class="form-control" value="{{ request('date_from') }}"></div>
            <div class="filter-field"><label for="airTo">Booked to</label><input id="airTo" type="date" name="date_to" class="form-control" value="{{ request('date_to') }}"></div>
        @if(auth()->user()->canViewAllData())
        <div class="filter-field">
            <label for="airStaff">Staff</label>
            <select id="airStaff" name="employee_id" class="form-select">
                <option value="">All Staff</option>
                @foreach(\App\Models\User::where('status','active')->whereNotIn('role',['super_admin'])->get() as $emp)
                <option value="{{ $emp->id }}" {{ request('employee_id')==$emp->id?'selected':'' }}>{{ $emp->name }}</option>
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
            ['flight_arrived',      'Arrived',    $stats['flight_arrived']??0],
            ['customs',             'PK Customs', $stats['customs']??0],
            ['khi_warehouse',       'KHI WH',     $stats['khi_warehouse']??0],
            ['payment_received',    'Payment',    $stats['payment_received']??0],
            ['departed_for_tcs',    'Last Mile',  $stats['departed_for_tcs']??0],
            ['delivered',           'Delivered',  $stats['delivered']??0],
            ['cancelled',           'Cancelled',  $stats['cancelled']??0],
        ];
        $activeStatus = request('status');
        @endphp
        @foreach($pipes as [$status,$label,$count])
        @php
            $isActive = $status === null ? !$activeStatus : $activeStatus === $status;
            $url = route('orders.index', array_merge($airFilters, ['status'=>$status]));
        @endphp
        <a href="{{ $url }}" @if($isActive) aria-current="page" @endif class="oa-tab {{ $isActive ? 'active' : '' }}">
            {{ $label }} <span class="cnt">{{ $count }}</span>
        </a>
        @endforeach

    </div>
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
            <select class="oa-perpage-select" aria-label="Rows per page">
                @foreach([10,20,25,50,100] as $pp)
                <option value="{{ $pp }}" {{ (int)request('per_page',20)===$pp?'selected':'' }}>{{ $pp }}</option>
                @endforeach
            </select>
        </div>
    </div>

@include('orders._sheet_css')

@php
$statusColors = [
    'pending'=>'#94a3b8','shipment_inbound'=>'#ff8300',
    'clearance_in_process'=>'#0ea5e9','delivery_to_airport'=>'#8b5cf6',
    'flight_departed'=>'#6366f1','flight_arrived'=>'#0891b2','customs'=>'#f59e0b',
    'khi_warehouse'=>'#10b981','payment_received'=>'#f59e0b',
    'departed_for_tcs'=>'#8b5cf6','delivered'=>'#16a34a','cancelled'=>'#ef4444',
];
$statusLabelsShort = [
    'pending'=>'Book Parcel','shipment_inbound'=>'Inbound','clearance_in_process'=>'CN Customs',
    'delivery_to_airport'=>'Awaiting Flight','flight_departed'=>'Flight Departed','flight_arrived'=>'Flight Arrived','customs'=>'PK Customs',
    'khi_warehouse'=>'Arrived at KHI W.H','payment_received'=>'Payment','departed_for_tcs'=>'Last Mile',
    'delivered'=>'Delivered','cancelled'=>'Cancelled',
];
// same soft colour per sales person on every page (like the sheet's dropdown chips)
$salesPalette = [['#ffe4cc','#c2410c'],['#ede9fe','#6d28d9'],['#dbeafe','#1d4ed8'],['#dcfce7','#15803d'],['#fce7f3','#be185d'],['#e0f2fe','#0369a1'],['#fef9c3','#a16207']];
$salesColor = fn($name) => $salesPalette[crc32(strtolower((string) $name)) % count($salesPalette)];
$fmt  = fn($v, $d = 0) => ($v === null || (float) $v == 0.0) ? '' : number_format((float) $v, $d);
$sum  = ['ctns'=>0,'gw'=>0,'vw'=>0,'cw'=>0,'bill'=>0,'cost'=>0,'profit'=>0,'received'=>0,'balance'=>0];
@endphp

@if(auth()->user()->isAdmin())
<form id="bulkDelForm" method="POST" action="{{ route('orders.bulk-delete') }}" style="display:none">@csrf</form>
@endif

<div class="sheet-wrap">
<table class="sheet-table" aria-label="Air orders">
    <thead>
        <tr>
            <th class="sticky-l" style="width:34px;"><input type="checkbox" aria-label="Select page" onclick="document.querySelectorAll('.order-check').forEach(c=>c.checked=this.checked)"></th>
            <th class="sticky-l3">Job #</th>
            <th data-air-detail>Inbound Date</th>
            <th data-air-detail>Sales</th>
            <th>Customer</th>
            <th data-air-detail>Mark</th>
            <th>Goods</th>
            <th data-air-detail>CN (China Tracking)</th>
            <th>PK Tracking</th>
            <th>CTNS</th>
            <th data-air-detail>G.W (KG)</th>
            <th data-air-detail>CTN Size (cm)</th>
            <th data-air-detail>V.W (KG)</th>
            <th>C.W (KG)</th>
            <th data-air-detail class="hl">Rate / Per KG</th>
            <th class="hl">Bill</th>
            <th data-air-detail class="money">Cost / KG</th>
            <th data-air-detail class="money">Total Cost</th>
            <th data-air-detail class="money">Profit</th>
            <th class="money">Payment</th>
            <th data-air-detail>Last Mile</th>
            <th class="sticky-r" style="padding:9px 6px;">Actions</th>
        </tr>
    </thead>
    <tbody>
@forelse($orders as $order)
@php
$items      = $order->items;
$cnList     = $items->pluck('china_tracking_number')->filter()->flatMap(fn($c) => preg_split('/\s*,\s*/', $c))->filter()->unique()->values();
$spdTracking= $order->speedaf_tracking_number ?: $items->first()?->speedaf_tracking_number;
$goods      = $order->cargo_description ?: $items->pluck('product_name')->filter()->unique()->join("\n");
$ctns       = (int) ($order->total_pieces ?: $items->sum('quantity'));
$gw         = (float) $order->total_weight_kg;
$cw         = (float) ($order->total_chargeable_weight ?: $gw);
$L = $order->carton_length_cm; $W = $order->carton_width_cm; $H = $order->carton_height_cm;
if (!$L) { $fi = $items->first(); $L = $fi?->length_cm; $W = $fi?->width_cm; $H = $fi?->height_cm; }
$sizeTxt    = ($L && $W && $H) ? rtrim(rtrim(number_format($L,1),'0'),'.').'×'.rtrim(rtrim(number_format($W,1),'0'),'.').'×'.rtrim(rtrim(number_format($H,1),'0'),'.') : '';
$vw         = ($L && $W && $H) ? round($L * $W * $H / 6000 * max($ctns, 1), 2) : null;
$rate       = (float) ($order->rate_per_kg ?: $order->selling_price_per_kg);
$bill       = (float) $order->total_amount ?: round($cw * $rate, 2);
$costRate   = (float) $order->cost_price_per_kg;
$totalCost  = $costRate > 0 ? round($cw * $costRate, 2) : null;
// Profit = Bill − Total Cost, worked out from the per-kg rates
$profit     = ($totalCost !== null && $bill > 0)
                ? $bill - $totalCost
                : (((float) $order->profit_amount || (float) $order->loss_amount) ? (float) $order->profit_amount - (float) $order->loss_amount : null);
$inv        = $order->invoice;
$received   = $inv ? (float) $inv->paid_amount : ($order->payment_received ? $bill : 0.0);
$balance    = $inv ? (float) $inv->balance_due : ($bill - $received);
$payState   = $bill <= 0 ? null : ($balance <= 0.5 ? 'paid' : ($received > 0 ? 'partial' : 'unpaid'));
$nextStatus = $order->next_status;
$nextLabel  = $order->next_status_label;
$sColor     = $statusColors[$order->status] ?? '#94a3b8';
$btnColor   = $statusColors[$nextStatus] ?? '#ff8300';
$salesName  = $order->assignedTo?->name;
[$sBg, $sFg] = $salesColor($salesName);
$sum['ctns'] += $ctns; $sum['gw'] += $gw; $sum['vw'] += (float) $vw; $sum['cw'] += $cw; $sum['bill'] += $bill;
$sum['cost'] += (float) $totalCost; $sum['profit'] += (float) $profit; $sum['received'] += $received; $sum['balance'] += max($balance, 0);
@endphp
        <tr id="row-{{ $order->id }}"
            data-order-id="{{ $order->id }}"
            data-status="{{ $order->status }}"
            data-ship-type="{{ $order->shipment_type }}"
            data-items='@json($items->map(fn($it) => ["name"=>$it->product_name,"cn"=>$it->china_tracking_number??""]))'>
            <td class="sticky-l"><input type="checkbox" class="order-check" aria-label="Select order {{ $order->order_number }}" value="{{ $order->id }}"></td>
            <td class="sticky-l3 l">
                <a href="{{ route('orders.show', $order) }}" class="job order-num">{{ $order->sheet_job_no ?: $order->order_number }}</a>
                @if($order->branch)<span class="mini-badge" style="background:rgba(99,102,241,.1);color:#6366f1;" title="{{ $order->branch->name }}">{{ $order->branch->code }}</span>@endif
                <div class="air-stage" style="--stage:{{ $sColor }}">{{ $statusLabelsShort[$order->status] ?? $order->status_label }}</div>
                @if($order->cple_tracking_number && $order->cple_tracking_number !== ($order->sheet_job_no ?: $order->order_number))<div class="sub">{{ $order->cple_tracking_number }}</div>@endif
            </td>
            <td data-air-detail>{{ ($order->inbound_date ?? $order->order_date ?? $order->created_at)?->format('d-M-Y') }}</td>
            <td data-air-detail>@if($salesName)<span class="sales-pill" style="background:{{ $sBg }};color:{{ $sFg }};">{{ \Illuminate\Support\Str::of($salesName)->explode(' ')->first() }}</span>@endif</td>
            <td class="l">{{ $order->customer->name ?? '' }}@if(!empty($order->customer->company_name))<div class="sub">{{ $order->customer->company_name }}</div>@endif @if(!empty($order->customer->mobile))<div class="sub">{{ $order->customer->mobile }}</div>@endif</td>
            <td data-air-detail>{{ $order->customer_reference }}</td>
            <td class="multi">{!! nl2br(e($goods)) !!}</td>
            <td data-air-detail class="multi" style="font-family:ui-monospace,monospace;font-size:.72rem;">{!! $cnList->map(fn($c) => e($c))->join('<br>') !!}</td>
            <td style="font-family:ui-monospace,monospace;font-size:.72rem;">{{ $spdTracking }}
                @if(!empty($cartonMix[$order->id]))
                    @php $cm = $cartonMix[$order->id]; @endphp
                    <div style="font-family:inherit;font-size:.66rem;font-weight:700;color:#6366f1;">+{{ $cm['total'] - 1 }} cartons ({{ $cm['total'] }} total)</div>
                    <div style="font-family:system-ui,sans-serif;font-size:.64rem;color:#64748b;line-height:1.35;">
                        @foreach($cm['mix'] as $k => $n){{ $statusLabelsShort[$k] ?? 'Awaiting scan' }} {{ $n }}@if(!$loop->last) · @endif @endforeach
                    </div>
                @endif
            </td>
            <td>{{ $ctns ?: '' }}</td>
            <td data-air-detail class="r">{{ $fmt($gw, 2) }}</td>
            <td data-air-detail>{{ $sizeTxt }}</td>
            <td data-air-detail class="r">{{ $fmt($vw, 2) }}</td>
            <td class="r fw-600">{{ $fmt($cw, 2) }}</td>
            <td data-air-detail class="r">{{ $fmt($rate) }}</td>
            <td class="r fw-600">{{ $fmt($bill) }}</td>
            <td data-air-detail class="r">{{ $fmt($costRate) }}</td>
            <td data-air-detail class="r">{{ $fmt($totalCost) }}</td>
            <td data-air-detail class="r {{ ($profit ?? 0) < 0 ? 'neg' : '' }}">{{ $profit === null ? '' : number_format($profit) }}</td>
            <td>@if($payState)<span class="pay pay-{{ $payState }}">{{ ucfirst($payState) }}</span>@endif</td>
            <td data-air-detail class="multi" style="font-size:.72rem;">@if($order->self_received)<span class="mini-badge" style="background:rgba(22,163,74,.12);color:#16a34a;">Self Pickup</span>@elseif($order->tcs_tracking_number)<span style="font-family:ui-monospace,monospace;">{{ $order->tcs_tracking_number }}</span>@if($order->tcs_last_event)<div class="sub" title="{{ $order->tcs_last_event_at }}">{{ $order->tcs_last_event }}</div>@elseif($order->status === 'departed_for_tcs')<div class="sub">TCS check pending</div>@endif @endif</td>
            <td class="sticky-r">
                <div class="row-actions">
                    <a href="{{ route('orders.invoice-pdf', $order) }}" class="icon-btn" style="color:#ea580c;border-color:rgba(234,88,12,.35);" title="Download invoice (PDF)"><i class="bi bi-file-earmark-arrow-down"></i></a>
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
                    @php $airEditMeta = ['id' => $order->id, 'cn' => $cnList->join("\n"), 'customer_id' => $order->customer_id, 'customer_name' => $order->customer->name ?? '', 'order_number' => $order->sheet_job_no ?: $order->order_number, 'customer_reference' => $order->customer_reference, 'cargo_description' => $goods, 'assigned_to' => $order->assigned_to, 'ctns' => $ctns, 'gw' => $gw, 'cw' => $cw, 'rate' => $rate, 'cost_rate' => $costRate, 'speedaf' => !empty($cartonMix[$order->id]['nums']) ? implode("\n", $cartonMix[$order->id]['nums']) : (string) $spdTracking]; @endphp
                    <button type="button" class="icon-btn" title="Edit" onclick="openEditAirModal({!! htmlspecialchars(json_encode($airEditMeta), ENT_QUOTES) !!})"><i class="bi bi-pencil"></i></button>
                    @if($order->invoice_id)
                    <a href="{{ route('invoices.show', $order->invoice_id) }}" class="icon-btn" style="color:#10b981;border-color:rgba(16,185,129,.3);" title="Invoice"><i class="bi bi-receipt"></i></a>
                    @endif
                    <button onclick="confirmDelete({{ $order->id }}, '{{ $order->sheet_job_no ?: $order->order_number }}')" class="icon-btn del-icon" title="Delete"><i class="bi bi-trash3"></i></button>
                </div>
            </td>
        </tr>
@empty
        <tr>
            <td colspan="22">
                <div class="crm-table-empty">
                    <i class="bi bi-box-seam" style="font-size:2.5rem;color:#e2e8f0;display:block;margin-bottom:10px;"></i>
                    <div style="color:#94a3b8;font-size:.88rem;">No matching air orders</div>
                    <div class="mt-3"><button type="button" onclick="openNewOrderModal()" class="btn btn-crm btn-sm">New order</button></div>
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
            <td data-air-detail></td><td data-air-detail></td><td></td><td data-air-detail></td><td></td><td data-air-detail></td><td></td>
            <td style="text-align:center;">{{ number_format($sum['ctns']) }}</td>
            <td data-air-detail>{{ number_format($sum['gw'], 2) }}</td>
            <td data-air-detail></td>
            <td data-air-detail>{{ number_format($sum['vw'], 2) }}</td>
            <td>{{ number_format($sum['cw'], 2) }}</td>
            <td data-air-detail></td>
            <td>{{ number_format($sum['bill']) }}</td>
            <td data-air-detail></td>
            <td data-air-detail>{{ number_format($sum['cost']) }}</td>
            <td data-air-detail class="{{ $sum['profit'] < 0 ? 'neg' : '' }}">{{ number_format($sum['profit']) }}</td>
            <td></td>
            <td data-air-detail></td>
            <td class="sticky-r"></td>
        </tr>
    </tfoot>
    @endif
</table>
</div>
</div>{{-- /.oa-card --}}

<div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">
    <div style="font-size:.78rem;color:#94a3b8;">Showing {{ $orders->firstItem() ?? 0 }}–{{ $orders->lastItem() ?? 0 }} of {{ $orders->total() }} waybills</div>
    @if($orders->hasPages())
    {{ $orders->withQueryString()->links('pagination::bootstrap-5') }}
    @endif
</div>

</div>{{-- /#ordersResults --}}
