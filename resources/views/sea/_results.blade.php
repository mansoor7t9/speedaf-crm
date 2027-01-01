<div id="seaResults" class="air-ledger">
@php
    $filters=request()->only(['search','date_from','date_to','employee_id','container_number','vessel_name','destination','per_page']);
    $columns = ['sales'=>'Sales','customer'=>'Customer','mark'=>'Mark','goods'=>'Item','cn'=>'CN tracking','warehouse'=>'Warehouse','container'=>'Container','consol'=>'Consol','date'=>'Inbound date','days'=>'Transit days','stage'=>'Parcel Status','ctns'=>'Cartons','weight'=>'Weight (kg)','cbm'=>'CBM','unit'=>'Charge unit','rate'=>'Rate','bill'=>'Bill (PKR)','cost'=>'Cost rate','totalCost'=>'Total cost','profit'=>'Profit','payment'=>'Payment'];
    $defaultCols=['sales','customer','container','stage','cn','weight','cbm','bill','payment','profit'];
    $stages=\App\Http\Controllers\TrackingApiController::SEA_STAFF_KEYS;
@endphp
<header class="ledger-heading">
    <div><nav aria-label="Breadcrumb"><a href="{{ route('dashboard') }}">Home</a> <span>›</span> Orders <span>›</span> Sea Orders</nav><h1>Sea Orders</h1></div>
    <button type="button" class="ledger-btn create" data-bs-toggle="modal" data-bs-target="#newSeaOrderModal"><i class="bi bi-plus-lg" aria-hidden="true"></i> New sea order</button>
</header>
<form id="ordersFilterForm" class="ledger-filters" method="GET" action="{{ route('sea.index') }}">
    <input type="hidden" name="per_page" value="{{ $orders->perPage() }}">
    <div class="ledger-filter-row ledger-filter-primary">
    <label class="ledger-search">Job, tracking or phone no.
        <textarea name="search" rows="2" maxlength="2000" placeholder="One number per line">{{ request('search') }}</textarea>
    </label>
    <label>From date<input type="date" name="date_from" value="{{ request('date_from') }}"></label>
    <label>To date<input type="date" name="date_to" value="{{ request('date_to') }}"></label>
    <label>Container<select name="container_number"><option value="">All containers</option>
    @foreach($containerNumbers as $cn)
        <option value="{{ $cn }}" @selected(request('container_number')===$cn)>{{ $cn }}</option>
    @endforeach
    </select></label>
    <label>Shipped by<select name="vessel_name"><option value="">All vessels</option>
    @foreach($vesselNames as $v)
        <option value="{{ $v }}" @selected(request('vessel_name')===$v)>{{ $v }}</option>
    @endforeach
    </select></label>
    </div>
    <div class="ledger-filter-row ledger-filter-secondary">
    <label>Status<select name="status">
        <option value="">All orders</option>
        @foreach($stages as $stage)
        <option value="{{ $stage }}" @selected(request('status')===$stage)>{{ \App\Http\Controllers\TrackingApiController::seaShortLabel($stage) }}</option>
        @endforeach
    </select></label>
    <label>Destination<input name="destination" placeholder="Any city" value="{{ request('destination') }}"></label>
            @if(auth()->user()->canViewAllData())
            <label>Staff<select name="employee_id"><option value="">All staff</option>
                @foreach($employees as $staff)
                <option value="{{ $staff->id }}" @selected(request('employee_id')==$staff->id)>{{ $staff->name }}</option>
                @endforeach
            </select></label>
            @endif
    <div class="ledger-tools">
        <button class="ledger-btn find" type="submit">Search</button>
        <a class="ledger-btn filter-clear-btn" href="{{ route('sea.index') }}">Reset</a>
        <button class="ledger-btn" type="button" onclick="openExportModal()">Export</button>
        <button class="ledger-btn" type="button" popovertarget="ledgerColumns">Choose columns</button>
        <div id="ledgerColumns" class="ledger-pop" popover>
            <div class="ledger-tools"><strong>Choose columns</strong>
                <button type="button" class="ledger-btn" data-preset="default">Overview</button>
                <button type="button" class="ledger-btn" data-preset="all">Full sheet</button>
            </div>
            <div class="ledger-checks">
                @foreach($columns as $key=>$label)
                <label><input type="checkbox" data-choose="{{ $key }}" @checked(in_array($key,$defaultCols))> {{ $label }}</label>
                @endforeach
            </div>
            <button type="button" class="ledger-btn" data-reset-widths>Reset widths</button>
            <button type="button" class="ledger-btn find" popovertarget="ledgerColumns" popovertargetaction="hide">Done</button>
        </div>
        <button class="ledger-btn" type="button" popovertarget="ledgerMore" aria-label="Date shortcuts and saved filters"><i class="bi bi-sliders"></i> More</button>
        <div id="ledgerMore" class="ledger-pop" popover>
            <div class="ledger-tools my-2">
                @foreach(['Today'=>today(),'Week'=>today()->startOfWeek(),'Month'=>today()->startOfMonth()] as $label=>$date)
                <button type="button" class="ledger-btn" data-start="{{ $date->toDateString() }}" data-end="{{ today()->toDateString() }}">{{ $label }}</button>
                @endforeach
                <button type="submit" class="ledger-btn find">Apply</button>
            </div>
            <div class="ledger-tools"><button type="button" class="ledger-btn" data-save>Save filters</button><button type="button" class="ledger-btn" data-restore>Restore</button><button class="ledger-btn" type="button" data-clear>Clear saved</button></div>
            <small role="status"></small>
        </div>
    </div>
    </div>
</form>
<div class="ledger-strip">
    <nav aria-label="Sea order status">
        <a class="oa-tab" @if(!request('status')) aria-current="page" @endif href="{{ route('sea.index',$filters) }}">All orders {{ number_format($stats['total']) }}</a>
        @foreach($stages as $stage)
        <a class="oa-tab" @if(request('status')===$stage) aria-current="page" @endif href="{{ route('sea.index',$filters+['status'=>$stage]) }}">{{ \App\Http\Controllers\TrackingApiController::seaShortLabel($stage) }} {{ number_format($stats[$stage]??0) }}</a>
        @endforeach
    </nav>
    <span><b>{{ number_format($totals['weight'],2) }} kg</b> · <b>{{ number_format($totals['cbm'],3) }} CBM</b> · <b>PKR {{ number_format($totals['amount']) }}</b> billed</span>
</div>
<div class="ledger-bulk" hidden>
        <span class="air-selection" aria-live="polite"></span>
        @if(auth()->user()->isAdmin())
        <button type="button" hidden class="btn btn-sm btn-outline-danger air-remove" onclick="var ids=[].slice.call(document.querySelectorAll('.order-check:checked')).map(function(c){return c.value;});if(!ids.length){alert('Pehle orders tick karein');return;}if(!confirm(ids.length+' orders (unki invoice sameet) delete ho jayenge. Wapas nahi aayenge. Pakka?'))return;var f=document.getElementById('bulkDelForm');[].slice.call(f.querySelectorAll('.bd')).forEach(function(e){e.remove();});ids.forEach(function(i){var h=document.createElement('input');h.type='hidden';h.name='ids[]';h.value=i;h.className='bd';f.appendChild(h);});f.submit();"><i class="bi bi-trash"></i> Delete selected</button>
        @endif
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

<div class="sheet-wrap table-scroll" tabindex="0" role="region" aria-label="Sea orders">
<table class="sheet-table" aria-label="Sea orders">
    <thead>
        <tr>
            <th class="sticky-l" style="width:34px;"><input type="checkbox" onclick="document.querySelectorAll('.order-check').forEach(c=>c.checked=this.checked)"></th>
            <th class="sticky-l3">Job no.</th>
            <th data-col="sales" @if(!in_array('sales',$defaultCols)) hidden @endif>Sales</th>
            <th data-col="customer" @if(!in_array('customer',$defaultCols)) hidden @endif>Customer</th>
            <th data-col="mark" @if(!in_array('mark',$defaultCols)) hidden @endif>Mark</th>
            <th data-col="goods" @if(!in_array('goods',$defaultCols)) hidden @endif>Goods</th>
            <th data-col="cn" @if(!in_array('cn',$defaultCols)) hidden @endif>CN (China Tracking)</th>
            <th data-col="warehouse" @if(!in_array('warehouse',$defaultCols)) hidden @endif>Warehouse</th>
            <th data-col="container" @if(!in_array('container',$defaultCols)) hidden @endif>Container #</th>
            <th data-col="consol" @if(!in_array('consol',$defaultCols)) hidden @endif title="Consol / container code">Consol #</th>
            <th data-col="date" @if(!in_array('date',$defaultCols)) hidden @endif>Inbound Date</th>
            <th data-col="days" @if(!in_array('days',$defaultCols)) hidden @endif title="Days since inbound. Stops when the shipment reaches the Karachi warehouse.">Transit Days</th>
            <th data-col="stage" @if(!in_array('stage',$defaultCols)) hidden @endif>Parcel Status</th>
            <th data-col="ctns" @if(!in_array('ctns',$defaultCols)) hidden @endif>CTNS</th>
            <th data-col="weight" @if(!in_array('weight',$defaultCols)) hidden @endif>Weight (kg)</th>
            <th data-col="cbm" @if(!in_array('cbm',$defaultCols)) hidden @endif>CBM</th>
            <th data-col="unit" @if(!in_array('unit',$defaultCols)) hidden @endif>Charge Unit</th>
            <th data-col="rate" @if(!in_array('rate',$defaultCols)) hidden @endif class="hl">Rate</th>
            <th data-col="bill" @if(!in_array('bill',$defaultCols)) hidden @endif class="hl">Bill (PKR)</th>
            <th data-col="cost" @if(!in_array('cost',$defaultCols)) hidden @endif class="money">Cost Rate</th>
            <th data-col="totalCost" @if(!in_array('totalCost',$defaultCols)) hidden @endif class="money">Total Cost</th>
            <th data-col="profit" @if(!in_array('profit',$defaultCols)) hidden @endif class="money">Profit</th>
            <th data-col="payment" @if(!in_array('payment',$defaultCols)) hidden @endif class="money">Payment</th>
            <th class="sticky-r" >Action</th>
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
            <td data-col="sales" @if(!in_array('sales',$defaultCols)) hidden @endif>@if($salesName)<span class="sales-pill" style="background:{{ $sBg }};color:{{ $sFg }};">{{ \Illuminate\Support\Str::of($salesName)->explode(' ')->first() }}</span>@endif</td>
            <td data-col="customer" @if(!in_array('customer',$defaultCols)) hidden @endif class="l">{{ $order->customer->name ?? 'Deleted Customer' }}@if(!empty($order->customer->company_name))<div class="sub">{{ $order->customer->company_name }}</div>@endif @if(!empty($order->customer->mobile))<div class="sub">{{ $order->customer->mobile }}</div>@endif</td>
            <td data-col="mark" @if(!in_array('mark',$defaultCols)) hidden @endif>{{ $order->customer_reference }}</td>
            <td data-col="goods" @if(!in_array('goods',$defaultCols)) hidden @endif class="multi">{!! nl2br(e($goods)) !!}</td>
            <td data-col="cn" @if(!in_array('cn',$defaultCols)) hidden @endif class="multi" style="font-family:ui-monospace,monospace;font-size:.72rem;">{!! $cnList->map(fn($c) => e($c))->join('<br>') !!}</td>
            <td data-col="warehouse" @if(!in_array('warehouse',$defaultCols)) hidden @endif>{{ $order->origin_city }}</td>
            <td data-col="container" @if(!in_array('container',$defaultCols)) hidden @endif>@if($order->container_number)<span style="font-family:ui-monospace,monospace;font-size:.72rem;">{{ $order->container_number }}</span>@if($order->vessel_name)<div class="sub">{{ $order->vessel_name }}</div>@endif @endif</td>
            <td data-col="consol" @if(!in_array('consol',$defaultCols)) hidden @endif>{{ $order->container_code }}</td>
            <td data-col="date" @if(!in_array('date',$defaultCols)) hidden @endif>{{ ($inboundDt ?? $order->china_received_date)?->format('d-M-Y') ?? '—' }}</td>
        <td data-col="days" @if(!in_array('days',$defaultCols)) hidden @endif style="text-align:center;font-weight:700;color:{{ $order->transit_arrival?'#11745b':'#ad4800' }}" title="{{ $order->transit_arrival ? 'Karachi warehouse · '.$order->transit_arrival : 'Calendar days from inbound to Karachi warehouse' }}">{{ $order->card_days===null?'—':$order->card_days.' d' }}</td>
        <td data-col="stage" @if(!in_array('stage',$defaultCols)) hidden @endif><span class="ledger-status" title="{{ \App\Http\Controllers\TrackingApiController::seaStatusLabel($resolvedStatus) }}">{{ \App\Http\Controllers\TrackingApiController::seaShortLabel($resolvedStatus) }}<i style="--pct:{{ round(100 * (int) array_search($resolvedStatus,$stages,true) / max(1,count($stages)-1)) }}%"></i></span>
                @php $seaLbl = $order->order_number . ' · ' . ($order->customer->name ?? ''); @endphp
            </td>
            <td data-col="ctns" @if(!in_array('ctns',$defaultCols)) hidden @endif>{{ $ctns ?: '' }}</td>
            <td data-col="weight" @if(!in_array('weight',$defaultCols)) hidden @endif class="r">{{ $fmt($gw, 2) }}</td>
            <td data-col="cbm" @if(!in_array('cbm',$defaultCols)) hidden @endif class="r">{{ $fmt($cbm, 3) }}</td>
            <td data-col="unit" @if(!in_array('unit',$defaultCols)) hidden @endif>{{ $chargeUnitLabels[$unit] ?? $unit }}</td>
            <td data-col="rate" @if(!in_array('rate',$defaultCols)) hidden @endif class="r">{{ $fmt($rate, 2) }}</td>
            <td data-col="bill" @if(!in_array('bill',$defaultCols)) hidden @endif class="r fw-600">{{ $fmt($bill) }}
                @if($locked && abs($bill - round($basis * $rate, 2) - $fees) >= 0.01)
                    <div class="sub">Booked bill</div>
                @elseif($itemPriced)
                    <div class="sub">Item rates</div>
                @endif
                @if($fees != 0)<div class="sub">Incl. {{ number_format($fees, 2) }} fees</div>@endif
            </td>
            <td data-col="cost" @if(!in_array('cost',$defaultCols)) hidden @endif class="r">{{ $fmt($costRate, 2) }}</td>
            <td data-col="totalCost" @if(!in_array('totalCost',$defaultCols)) hidden @endif class="r">{{ $fmt($totalCost) }}</td>
            <td data-col="profit" @if(!in_array('profit',$defaultCols)) hidden @endif class="r {{ ($profit ?? 0) < 0 ? 'neg' : '' }}">{{ $profit === null ? '' : number_format($profit) }}</td>
            <td data-col="payment" @if(!in_array('payment',$defaultCols)) hidden @endif>@if($payState)<span class="pay pay-{{ $payState }}">{{ ucfirst($payState) }}</span>@endif</td>
            <td class="sticky-r">
                <button type="button" class="ledger-update" popovertarget="sea-actions-{{ $order->id }}">Update</button>
                <div class="ledger-pop ledger-menu" popover id="sea-actions-{{ $order->id }}">
                    <a download href="{{ route('orders.invoice-pdf',['order'=>$order,'document'=>'arrival']) }}" title="Warehouse arrival slip (PDF)"><i class="bi bi-box-arrow-in-down"></i> Inbound slip</a>
                <a href="{{ route('orders.invoice-pdf', $order) }}"  style="color:#ea580c;border-color:rgba(234,88,12,.35);" title="Download invoice (PDF)"><i class="bi bi-file-earmark-arrow-down"></i> Download invoice</a>
                    @if($seaStatus === 'khi_warehouse')
                    <button type="button" class="advance" style="color:#059669;border-color:rgba(16,185,129,.45);" onclick="seaPayReceived({{ $order->id }}, @js($seaLbl))" title="Next step: Payment received"><i class="bi bi-arrow-right-circle"></i> Payment</button>
                    @elseif($seaStatus === 'payment_received')
                    <button type="button" class="advance" style="color:#7c3aed;border-color:rgba(139,92,246,.45);" onclick="seaLastMile({{ $order->id }}, @js($seaLbl))" title="Next step: Last Mile"><i class="bi bi-arrow-right-circle"></i> Last Mile</button>
                    @elseif($seaStatus === 'last_mile')
                    <button type="button" class="advance" style="color:#059669;border-color:rgba(16,185,129,.45);" onclick="seaDelivered({{ $order->id }}, @js($seaLbl))" title="Next step: Delivered"><i class="bi bi-arrow-right-circle"></i> Delivered</button>
                    @endif
                    <a href="{{ route('sea.show', $order) }}"  title="View"><i class="bi bi-eye"></i> View order</a>
                    <button type="button"  title="Edit" onclick="openEditSeaModal({!! htmlspecialchars(json_encode($seaEditMeta), ENT_QUOTES) !!})"><i class="bi bi-pencil"></i> Edit order</button>
                    @if($order->invoice_id)
                    <a href="{{ route('invoices.show', $order->invoice_id) }}"  style="color:#10b981;border-color:rgba(16,185,129,.3);" title="Invoice"><i class="bi bi-receipt"></i> Invoice</a>
                    @endif
                    <button onclick="seaDelete({{ $order->id }},'{{ $order->order_number }}')" class="text-danger" title="Delete"><i class="bi bi-trash3"></i> Delete</button>
                </div>
            </td>
        </tr>
@empty
        <tr>
            <td colspan="24">
                <div class="crm-table-empty">
                    <i class="bi bi-water" style="font-size:2.5rem;color:#e2e8f0;display:block;margin-bottom:10px;"></i>
                    <div style="color:#94a3b8;font-size:.88rem;">No sea orders found</div>
                    <div class="mt-3"><button class="ledger-btn find" type="button" data-bs-toggle="modal" data-bs-target="#newSeaOrderModal">New sea order</button></div>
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
            <td data-col="sales" @if(!in_array('sales',$defaultCols)) hidden @endif></td><td data-col="customer" @if(!in_array('customer',$defaultCols)) hidden @endif></td><td data-col="mark" @if(!in_array('mark',$defaultCols)) hidden @endif></td><td data-col="goods" @if(!in_array('goods',$defaultCols)) hidden @endif></td><td data-col="cn" @if(!in_array('cn',$defaultCols)) hidden @endif></td><td data-col="warehouse" @if(!in_array('warehouse',$defaultCols)) hidden @endif></td><td data-col="container" @if(!in_array('container',$defaultCols)) hidden @endif></td><td data-col="consol" @if(!in_array('consol',$defaultCols)) hidden @endif></td><td data-col="date" @if(!in_array('date',$defaultCols)) hidden @endif></td><td data-col="days" @if(!in_array('days',$defaultCols)) hidden @endif></td><td data-col="stage" @if(!in_array('stage',$defaultCols)) hidden @endif></td>
            <td data-col="ctns" @if(!in_array('ctns',$defaultCols)) hidden @endif style="text-align:center;">{{ number_format($sum['ctns']) }}</td>
            <td data-col="weight" @if(!in_array('weight',$defaultCols)) hidden @endif>{{ number_format($sum['gw'], 2) }}</td>
            <td data-col="cbm" @if(!in_array('cbm',$defaultCols)) hidden @endif>{{ number_format($sum['cbm'], 3) }}</td>
            <td data-col="unit" @if(!in_array('unit',$defaultCols)) hidden @endif></td>
            <td data-col="rate" @if(!in_array('rate',$defaultCols)) hidden @endif></td>
            <td data-col="bill" @if(!in_array('bill',$defaultCols)) hidden @endif>{{ number_format($sum['bill']) }}</td>
            <td data-col="cost" @if(!in_array('cost',$defaultCols)) hidden @endif></td>
            <td data-col="totalCost" @if(!in_array('totalCost',$defaultCols)) hidden @endif>{{ number_format($sum['cost']) }}</td>
            <td data-col="profit" @if(!in_array('profit',$defaultCols)) hidden @endif class="{{ $sum['profit'] < 0 ? 'neg' : '' }}">{{ number_format($sum['profit']) }}</td>
            <td data-col="payment" @if(!in_array('payment',$defaultCols)) hidden @endif></td>
            <td class="sticky-r"></td>
        </tr>
    </tfoot>
    @endif
</table>
</div>
<footer class="ledger-pager">
    <select class="oa-perpage-select" aria-label="Rows per page">
        @foreach([10,20,25,50,100] as $limit)
        <option value="{{ $limit }}" @selected($orders->perPage()===$limit)>{{ $limit }} / page</option>
        @endforeach
    </select>
    @if($orders->hasPages())
        {{ $orders->withQueryString()->onEachSide(1)->links('pagination::bootstrap-5') }}
    @endif
    <span>Total {{ number_format($orders->total()) }}</span>
</footer>
</div>
