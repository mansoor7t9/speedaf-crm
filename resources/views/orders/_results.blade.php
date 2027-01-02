<div id="ordersResults" class="air-ledger">
@php
    $filters = request()->only(['search','date_from','date_to','company','destination','item','payment','employee_id','per_page','sort','status']);
    $stages = [
        'pending'=>'Booked','shipment_inbound'=>'Inbound','clearance_in_process'=>'Clearance',
        'delivery_to_airport'=>'Outbound','flight_departed'=>'In flight','flight_arrived'=>'Arrived',
        'customs'=>'PK customs','khi_warehouse'=>'Karachi WH','payment_received'=>'Payment',
        'departed_for_tcs'=>'Last mile','delivered'=>'Delivered','cancelled'=>'Cancelled',
    ];
    $progress = array_flip(array_keys($stages));
    $columns = [
        'sales'=>'Sales','customer'=>'Customer','stage'=>'Parcel Status','days'=>'Transit Days','goods'=>'Goods / Item','cn'=>'CN Tracking',
        'mark'=>'Mark','pk'=>'PK Tracking','gross'=>'Gross Weight','weight'=>'Charge Weight',
        'unit'=>'Term','rate'=>'Rate','bill'=>'Bill','payment'=>'Bill Status','last'=>'Last Mile',
        'cost'=>'Cost','totalCost'=>'Total Cost','profit'=>'Profit'
    ];
    $defaultCols = ['sales','customer','stage','cn','pk','weight','bill','payment','profit'];
@endphp
<header class="ledger-heading">
    <div><nav aria-label="Breadcrumb"><a href="{{ route('dashboard') }}">Home</a> <span>›</span> Orders <span>›</span> Air Orders</nav><h1>Air Orders</h1></div>
    <div class="ledger-heading-actions">
        <button type="button" class="ledger-btn shipment-picker" popovertarget="shipmentPicker">+ Add shipment</button>
        <div id="shipmentPicker" class="ledger-pop" popover>
            <strong>Add shipment to an Air Order</strong>
            <label class="my-2 d-block">Choose an open order on this page
            <select id="shipmentJob">
                <option value="">Select job</option>
                @foreach($orders as $job)
                @if($job->canPriceAir())
                <option value="{{ $job->id }}">{{ $job->sheet_job_no ?: $job->order_number }} · {{ $job->customer?->name }}</option>
                @endif
                @endforeach
            </select></label>
            <button type="button" class="ledger-btn find" id="openShipmentJob" disabled>Continue</button>
        </div>
    @if(auth()->user()->isAdmin())<button type="button" class="ledger-btn" onclick="openAirBatchModal()"><i class="bi bi-file-earmark-arrow-up" aria-hidden="true"></i> Batch upload</button>@endif
    <button type="button" class="ledger-btn create" onclick="openNewOrderModal()"><i class="bi bi-plus-lg" aria-hidden="true"></i> New air order</button>
    </div>
</header>
<form id="ordersFilterForm" class="ledger-filters" method="GET" action="{{ route('orders.index') }}">
    <input type="hidden" name="per_page" value="{{ $orders->perPage() }}">
    <input type="hidden" name="status" value="{{ request('status') }}">
    <input type="hidden" name="sort" value="{{ request('sort')==='asc'?'asc':'desc' }}">
    <div class="ledger-filter-row ledger-filter-primary ledger-compact-row">
    <label class="ledger-search"><span class="visually-hidden">Job, tracking or phone no.</span>
        <textarea name="search" aria-label="Job, tracking or phone no." title="Search job, tracking or phone; paste one number per line for multiple searches" placeholder="Job / tracking / phone" rows="1" wrap="off" maxlength="4000">{{ request('search') }}</textarea>
    </label>
    <label class="ledger-date-field" title="From date"><span class="visually-hidden">From date</span><input aria-label="From date" type="date" name="date_from" value="{{ request('date_from') }}"></label>
    <label class="ledger-date-field" title="To date"><span class="visually-hidden">To date</span><input aria-label="To date" type="date" name="date_to" value="{{ request('date_to') }}"></label>
    <label><span class="visually-hidden">Company</span><select aria-label="Company" name="company">
        <option value="">All companies</option>
        @foreach($options['companies'] as $company)
            <option @selected(request('company')===$company) value="{{ $company }}">{{ $company }}</option>
        @endforeach
    </select></label>
    <label><span class="visually-hidden">Destination</span><select aria-label="Destination" name="destination">
        <option value="">All cities</option>
        @foreach($options['cities'] as $city)
            <option @selected(request('destination')===$city) value="{{ $city }}">{{ $city }}</option>
        @endforeach
    </select></label>
    <div class="ledger-tools ledger-compact-tools">
        <button class="ledger-btn find" type="submit">Search</button>
        <a class="ledger-btn filter-clear-btn" href="{{ route('orders.index') }}">Reset</a>
        <div class="dropdown">
            <button type="button" class="ledger-btn" data-bs-toggle="dropdown">Export</button>
            <div class="dropdown-menu">
                <a class="dropdown-item" href="{{ route('export.air.excel',$filters) }}">Excel</a>
                <a class="dropdown-item" href="{{ route('export.air.pdf',$filters) }}">PDF</a>
            </div>
        </div>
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
        <button class="ledger-btn" type="button" popovertarget="ledgerMore" aria-label="More filters, date shortcuts and saved filters"><i class="bi bi-sliders" aria-hidden="true"></i> More Filters @if(collect(request()->only(['payment','item','employee_id']))->filter(fn($v)=>filled($v))->count()) <span class="ledger-active-filter-dot" aria-label="Additional filters active"></span>@endif</button>
        <div id="ledgerMore" class="ledger-pop ledger-more-filters" popover>
            <strong>More filters</strong>
            <div class="ledger-extra-fields">
    <label>Payment<select name="payment">
        <option value="">All payments</option>
        @foreach(['paid'=>'Paid','partial'=>'Partial','unpaid'=>'Unpaid'] as $value=>$label)
            <option value="{{ $value }}" @selected(request('payment')===$value)>{{ $label }}</option>
        @endforeach
    </select></label>
    <label>Item<input name="item" placeholder="Any item" value="{{ request('item') }}"></label>
            @if(auth()->user()->canViewAllData())
            <label>Staff<select name="employee_id"><option value="">All staff</option>
                @foreach($staffOptions as $staff)
                <option value="{{ $staff->id }}" @selected(request('employee_id')==$staff->id)>{{ $staff->name }}</option>
                @endforeach
            </select></label>
            @endif
            </div>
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
    <nav aria-label="Air order status">
        @foreach([''=>'All orders']+$stages as $key=>$label)
            <a class="oa-tab" @if((string)request('status')===$key) aria-current="page" @endif href="{{ route('orders.index',array_merge($filters,['status'=>$key?:null])) }}">{{ $label }} {{ number_format($key===''?array_sum($stats):($stats[$key]??0)) }}</a>
        @endforeach
    </nav>
    <span class="ledger-summary"><span><b>{{ number_format($totals['weight']??0,2) }} kg</b> chargeable</span><span><b>PKR {{ number_format($totals['amount']??0) }}</b> billed</span></span>
</div>
<div class="ledger-bulk" hidden>
        <span class="air-selection" aria-live="polite"></span>
        @if(auth()->user()->isAdmin())
        <button type="button" hidden class="btn btn-sm btn-outline-danger air-remove" onclick="var ids=[].slice.call(document.querySelectorAll('.order-check:checked')).map(function(c){return c.value;});if(!ids.length){alert('Pehle orders tick karein');return;}if(!confirm(ids.length+' orders (unki invoice sameet) delete ho jayenge. Wapas nahi aayenge. Pakka?'))return;var f=document.getElementById('bulkDelForm');[].slice.call(f.querySelectorAll('.bd')).forEach(function(e){e.remove();});ids.forEach(function(i){var h=document.createElement('input');h.type='hidden';h.name='ids[]';h.value=i;h.className='bd';f.appendChild(h);});f.submit();"><i class="bi bi-trash"></i> Delete selected</button>
        @endif
</div>
@include('orders._sheet_css')

@php
$statusLabelsShort = [
    'pending'=>'Book Parcel','shipment_inbound'=>'Inbound','clearance_in_process'=>'CN Customs',
    'delivery_to_airport'=>'Awaiting Flight','flight_departed'=>'Flight Departed','flight_arrived'=>'Flight Arrived','customs'=>'PK Customs',
    'khi_warehouse'=>'Arrived at KHI W.H','payment_received'=>'Payment','departed_for_tcs'=>'Last Mile',
    'delivered'=>'Delivered','cancelled'=>'Cancelled',
];
$fmt  = fn($v, $d = 0) => ($v === null || (float) $v == 0.0) ? '' : number_format((float) $v, $d);
$sum  = ['ctns'=>0,'gw'=>0,'vw'=>0,'cw'=>0,'bill'=>0,'cost'=>0,'profit'=>0,'received'=>0,'balance'=>0];
@endphp

@if(auth()->user()->isAdmin())
<form id="bulkDelForm" method="POST" action="{{ route('orders.bulk-delete') }}" style="display:none">@csrf</form>
@endif
<div class="sheet-wrap table-scroll" tabindex="0" role="region" aria-label="Air orders">
<table class="sheet-table" aria-label="Air orders">
    <thead><tr>
        <th class="sticky-l"><input type="checkbox" aria-label="Select page"></th>
        <th class="sticky-l3"><span class="ledger-job-sort">Job Number <a class="quick-date-btn" title="Reverse inbound date order" href="{{ route('orders.index',array_merge($filters,['sort'=>request('sort')==='asc'?'desc':'asc'])) }}">{{ request('sort')==='asc'?'↑':'↓' }}</a></span></th>
        @foreach($columns as $key=>$label)
            <th data-col="{{ $key }}" data-pref-label="{{ $label }}" @if(!in_array($key,$defaultCols)) hidden @endif>
            @if($key==='weight')<abbr class="ledger-field-name" title="{{ $label }}">Charge Weight</abbr>@elseif($key==='gross')<abbr class="ledger-field-name" title="{{ $label }}">Gross</abbr>@else{{ $label }}@endif
            </th>
        @endforeach
        <th class="sticky-r">Action</th>
    </tr></thead>
    <tbody>
@forelse($orders as $order)
@php
$items      = $order->items;
$cnList     = $items->pluck('china_tracking_number')->filter()->flatMap(fn($c) => preg_split('/\s*,\s*/', $c))->filter()->unique()->values();
$spdTracking= $order->speedaf_tracking_number ?: $items->first()?->speedaf_tracking_number;
$goods      = $order->cargo_description ?: $items->pluck('product_name')->filter()->unique()->join("\n");
$ctns       = (int) ($order->total_pieces ?: $items->sum('quantity'));
$gw         = (float) $order->total_weight_kg;
$cw         = (float) $order->total_chargeable_weight ?: $gw;
$L = $order->carton_length_cm; $W = $order->carton_width_cm; $H = $order->carton_height_cm;
if (!$L) { $fi = $items->first(); $L = $fi?->length_cm; $W = $fi?->width_cm; $H = $fi?->height_cm; }
$sizeTxt    = ($L && $W && $H) ? rtrim(rtrim(number_format($L,1),'0'),'.').'×'.rtrim(rtrim(number_format($W,1),'0'),'.').'×'.rtrim(rtrim(number_format($H,1),'0'),'.') : '';
$vw         = ($L && $W && $H) ? round($L * $W * $H / 6000 * max($ctns, 1), 2) : null;
$rate       = (float) $order->rate_per_kg ?: (float) $order->selling_price_per_kg;
$unit = $order->charge_unit ?? 'kg';
if ($order->air_pricing) {
    $rows = collect($order->air_pricing['lines']);
    $unit = $rows->count() === 1 ? ($rows->first()['mode'] ?? 'kg') : 'kg';
    if ($unit !== 'kg') $rate = (float) $rows->first()['sell'];
}
$bill       = (float) $order->total_amount ?: round($cw * $rate, 2);
$costRate   = (float) $order->cost_price_per_kg;
$totalCost  = $costRate > 0 ? round($cw * $costRate, 2) : null;
// Profit = Bill − Total Cost, worked out from the per-kg rates
$profit     = ($totalCost !== null && $bill > 0)
                ? $bill - $totalCost
                : (((float) $order->profit_amount || (float) $order->loss_amount) ? (float) $order->profit_amount - (float) $order->loss_amount : null);
if ($order->air_pricing) {
    $totalCost=$order->air_pricing['expense'];
    $profit=$order->air_pricing['profit'];
}
$inv        = $order->invoice;
$received   = $inv ? (float) $inv->paid_amount : ($order->payment_received ? $bill : 0.0);
$balance    = $inv ? (float) $inv->balance_due : ($bill - $received);
$payState   = $order->pendingAirDetails() ? 'pending' : ($bill <= 0 ? null : ($balance <= 0.5 ? 'paid' : ($received > 0 ? 'partial' : 'unpaid')));
$nextStatus = $order->next_status;
$nextLabel  = $order->next_status_label;
$salesName  = $order->assignedTo?->name;
$sum['ctns'] += $ctns; $sum['gw'] += $gw; $sum['vw'] += (float) $vw; $sum['cw'] += $cw; $sum['bill'] += $bill;
$sum['cost'] += (float) $totalCost; $sum['profit'] += (float) $profit; $sum['received'] += $received; $sum['balance'] += max($balance, 0);
@endphp
        <tr id="row-{{ $order->id }}"
            data-order-id="{{ $order->id }}" data-split="{{ $order->air_pricing ? 1 : 0 }}" data-bill="{{ $bill }}" data-extra="{{ $order->shipmentExtras() }}"
            data-status="{{ $order->status }}"
            data-ship-type="{{ $order->shipment_type }}"
            data-items='@json($items->map(fn($it) => ["name"=>$it->product_name,"cn"=>$it->china_tracking_number??""]))'>
            <td class="sticky-l"><input type="checkbox" class="order-check" aria-label="Select order {{ $order->order_number }}" value="{{ $order->id }}"></td>
            <td class="sticky-l3 l">
                <a href="{{ route('orders.show', $order) }}" class="job order-num">{{ $order->sheet_job_no ?: $order->order_number }}</a>
                @php $inboundDate = $order->inbound_date ?? $order->china_received_date; @endphp
                <div class="sub ledger-date">@if($inboundDate)<time datetime="{{ $inboundDate->format('Y-m-d') }}" title="{{ $inboundDate->format('d M Y') }}">{{ $inboundDate->format('d M') }}</time>@else Not inbound @endif</div>
                @if($order->branch)<span class="air-branch" title="{{ $order->branch->name }}">{{ $order->branch->code }}</span>@endif
                @if($order->cple_tracking_number && $order->cple_tracking_number !== ($order->sheet_job_no ?: $order->order_number))<div class="sub">{{ $order->cple_tracking_number }}</div>@endif
            </td>
            <td data-col="sales" @if(!in_array('sales',$defaultCols)) hidden @endif>@if($salesName)<span class="sales-pill" >{{ $salesName }}</span>@else<span class="text-muted">Unassigned</span>@endif</td>
            <td data-col="customer" @if(!in_array('customer',$defaultCols)) hidden @endif><strong>{{ $order->customer->name ?? ($order->pendingAirClient() ? 'Client pending' : '—') }}</strong>
                <small>{{ collect([$order->customer?->company_name,$order->customer?->mobile])->filter()->join(', ') }}</small>
            </td>
            <td data-col="stage" @if(!in_array('stage',$defaultCols)) hidden @endif><span class="ledger-status">{{ $order->status_label ?: ($statusLabelsShort[$order->status] ?? '—') }}</span></td>
        <td data-col="days" @if(!in_array('days',$defaultCols)) hidden @endif style="text-align:center;font-weight:700;color:{{ $order->transit_arrival?'#11745b':'#ad4800' }}" title="{{ $order->transit_arrival ? 'Karachi warehouse · '.$order->transit_arrival : 'Calendar days from inbound to Karachi warehouse' }}">{{ $order->card_days===null?'—':$order->card_days.' d' }}</td>
        <td data-col="goods" @if(!in_array('goods',$defaultCols)) hidden @endif>{{ $goods }}</td>
            <td data-col="cn" @if(!in_array('cn',$defaultCols)) hidden @endif class="multi" data-tracking>{!! $cnList->map(fn($c) => e($c))->join('<br>') !!}</td>
            <td data-col="mark" @if(!in_array('mark',$defaultCols)) hidden @endif>{{ $order->customer_reference }}</td>
            <td data-col="pk" @if(!in_array('pk',$defaultCols)) hidden @endif data-tracking>{{ $spdTracking }}
                @if(!empty($cartonMix[$order->id]))
                    @php $cm = $cartonMix[$order->id]; @endphp
                    @php $cartonStatus = collect($cm['mix'])->map(fn($n,$k) => ($statusLabelsShort[$k] ?? 'Awaiting scan').' '.$n)->join(' · '); @endphp
                    <div class="ledger-carton-line">
                        <button type="button" class="ledger-carton-badge" popovertarget="cartons-{{ $order->id }}" title="{{ $cm['total'] }} cartons total · {{ $cartonStatus }}">+{{ $cm['total'] - 1 }} cartons</button>
                    </div>
                    <div class="ledger-pop ledger-carton-detail" id="cartons-{{ $order->id }}" popover>
                        <strong>{{ $cm['total'] }} cartons total</strong>
                        <p class="mb-2">{{ $cartonStatus }}</p>
                        <button type="button" class="ledger-btn" popovertarget="cartons-{{ $order->id }}" popovertargetaction="hide">Close</button>
                    </div>
                @endif
            </td>
            <td data-col="gross" @if(!in_array('gross',$defaultCols)) hidden @endif class="r"><span class="ledger-weight-value">{{ $fmt($gw, 2) }}</span></td>
            <td data-col="weight" @if(!in_array('weight',$defaultCols)) hidden @endif><span class="ledger-weight-pair"><b class="ledger-weight-value">{{ number_format($cw,2) }}</b> <small class="ledger-weight-cartons" title="{{ $ctns }} {{ $ctns===1?'carton':'cartons' }}">{{ $ctns }} ct</small></span></td>
            <td data-col="unit" @if(!in_array('unit',$defaultCols)) hidden @endif>{{ ['kg'=>'Per KG','piece'=>'Per Piece','cbm'=>'Per CBM','all_in'=>'All In'][$unit] ?? '—' }}</td>
            <td data-col="rate" @if(!in_array('rate',$defaultCols)) hidden @endif>{{ $fmt($rate, floor($rate)==$rate?0:2) }}
                @if(count($order->air_pricing['lines'] ?? [])>1)<small>Avg · {{ count($order->air_pricing['lines']) }} shipments</small>@endif
            </td>
            <td data-col="bill" @if(!in_array('bill',$defaultCols)) hidden @endif><b>{{ $order->pendingAirRates() ? 'Pending' : number_format($bill, floor($bill)==$bill?0:2) }}</b></td>
            <td data-col="payment" @if(!in_array('payment',$defaultCols)) hidden @endif><span class="ledger-payment-pill ledger-{{ $payState }}">{{ ['paid'=>'Paid','unpaid'=>'Unpaid','partial'=>'Partial','pending'=>'Details pending'][$payState] ?? '—' }}</span></td>
            <td data-col="last" @if(!in_array('last',$defaultCols)) hidden @endif class="multi" style="font-size:.72rem;">@if($order->self_received)<span class="mini-badge" style="background:rgba(22,163,74,.12);color:#16a34a;">Self Pickup</span>@elseif($order->tcs_tracking_number)<span style="font-family:ui-monospace,monospace;">{{ $order->tcs_tracking_number }}</span>@if($order->tcs_last_event)<div class="sub" title="{{ $order->tcs_last_event_at }}">{{ $order->tcs_last_event }}</div>@elseif($order->status === 'departed_for_tcs')<div class="sub">TCS check pending</div>@endif @endif</td>
            <td data-col="cost" @if(!in_array('cost',$defaultCols)) hidden @endif class="r">{{ $fmt($costRate,2) }}@if(count($order->air_pricing['lines']??[])>1)<small>Avg</small>@endif</td>
            <td data-col="totalCost" @if(!in_array('totalCost',$defaultCols)) hidden @endif class="r">{{ $fmt($totalCost,2) }}</td>
            <td data-col="profit" @if(!in_array('profit',$defaultCols)) hidden @endif class="r {{ ($profit ?? 0) < 0 ? 'neg' : '' }}">{{ $profit === null ? '' : number_format($profit,2) }}</td>
            <td class="sticky-r">
                <button class="ledger-update" type="button" popovertarget="action-{{ $order->id }}">Update</button>
                <div popover class="ledger-pop ledger-menu" id="action-{{ $order->id }}">
                    @if($nextStatus && $order->status !== 'delivered' && $order->status !== 'cancelled')
                    @php $canChange = auth()->user()->isOperationsRole() || auth()->user()->isSuperAdmin() || ($nextStatus === 'shipment_inbound' && auth()->user()->isSales()); @endphp
                    @if($canChange)
                    <button onclick="triggerNext({{ $order->id }}, '{{ $nextStatus }}')"
                            id="nextBtn-{{ $order->id }}"
                            class="advance"

                            title="{{ $nextLabel }}">
                        {{ $nextLabel }}
                    </button>
                    @endif
                    @endif
                    @include('orders._shipment_button',['onSheet'=>true])
                    @php $airEditMeta = ['id' => $order->id, 'split'=>(bool)$order->air_pricing, 'bill'=>$bill, 'cn' => $cnList->join("\n"), 'customer_id' => $order->customer_id, 'customer_name' => $order->customer->name ?? '', 'order_number' => $order->sheet_job_no ?: $order->order_number, 'customer_reference' => $order->customer_reference, 'cargo_description' => $goods, 'assigned_to' => $order->assigned_to, 'ctns' => $ctns, 'gw' => $gw, 'cw' => $cw, 'rate' => $rate, 'cost_rate' => $costRate, 'speedaf' => !empty($cartonMix[$order->id]['nums']) ? implode("\n", $cartonMix[$order->id]['nums']) : (string) $spdTracking]; @endphp
                    <button type="button"  title="Edit" onclick="openEditAirModal({!! htmlspecialchars(json_encode($airEditMeta), ENT_QUOTES) !!})">Edit order</button>
                    <a download href="{{ route('orders.invoice-pdf',['order'=>$order,'document'=>'arrival']) }}" title="Warehouse arrival slip (PDF)"><i class="bi bi-box-arrow-in-down"></i> Inbound slip</a>
                @if(!$order->pendingAirDetails())
                <a href="{{ route('orders.invoice-pdf', $order) }}" title="Download invoice (PDF)">Download invoice</a>
                @endif
                    @if($order->invoice_id)
                    <a href="{{ route('invoices.show', $order->invoice_id) }}"   title="Invoice">View invoice</a>
                    @endif
                    <button type="button" class="danger" data-number="{{ $order->sheet_job_no ?: $order->order_number }}" onclick="confirmDelete({{ $order->id }},this.dataset.number)">Delete order</button>
                </div>
            </td>
        </tr>
@empty
        <tr><td colspan="{{ count($columns)+3 }}"><div class="crm-table-empty"><i class="bi bi-airplane"></i><strong>No air orders found</strong><p>Try adjusting your filters or book a new shipment.</p><div class="ledger-tools justify-content-center"><a href="{{ route('orders.index') }}" class="ledger-btn filter-clear-btn">Reset filters</a><button type="button" class="ledger-btn find" onclick="openNewOrderModal()">New air order</button></div></div></td></tr>
@endforelse
    </tbody>
    @if($orders->count())
    <tfoot><tr class="ledger-page-total">
        <td class="sticky-l"></td><td class="sticky-l3">Page total</td>
        @foreach($columns as $key=>$label)
        <td data-col="{{ $key }}" @if(!in_array($key,$defaultCols)) hidden @endif>
            @if($key==='weight')
                <span class="ledger-weight-value">{{ number_format($sum['cw'],2) }}</span><small class="ledger-weight-cartons">{{ number_format($sum['ctns']) }} cartons</small>
            @elseif(in_array($key,['gross','volume','ctns','bill','totalCost','profit']))
                @php $totalKey=['gross'=>'gw','volume'=>'vw','totalCost'=>'cost'][$key]??$key; @endphp
                {{ number_format($sum[$totalKey],in_array($key,['gross','volume']) || floor($sum[$totalKey])!=$sum[$totalKey]?2:0) }}
            @endif
        </td>
        @endforeach
        <td class="sticky-r"></td>
    </tr></tfoot>
    @endif
</table>
</div>
<footer class="ledger-pager">
    <select class="oa-perpage-select" aria-label="Rows per page">
        @foreach([10,15,20,25,50,100] as $limit)
        <option value="{{ $limit }}" @selected($orders->perPage()===$limit)>{{ $limit }} / page</option>
        @endforeach
    </select>
    @if($orders->hasPages())
        {{ $orders->withQueryString()->onEachSide(1)->links('pagination::bootstrap-5') }}
    @endif
    <span>Total {{ number_format($orders->total()) }}</span>
</footer>
</div>
