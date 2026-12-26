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
        'date'=>'Date','customer'=>'Customer','goods'=>'Item','city'=>'Destination','pk'=>'PK tracking',
        'stage'=>'Status','weight'=>'Weight (kg)','rate'=>'Rate / kg','bill'=>'Bill (PKR)','payment'=>'Payment',
        'sales'=>'Sales','mark'=>'Mark','cn'=>'CN tracking','ctns'=>'Cartons','gross'=>'Gross kg','size'=>'Size (cm)',
        'volume'=>'Vol. kg','cost'=>'Cost / kg','totalCost'=>'Total cost','profit'=>'Profit','last'=>'Last mile'
    ];
    $defaultCols = array_slice(array_keys($columns),0,10);
@endphp
<form id="ordersFilterForm" class="ledger-filters" method="GET" action="{{ route('orders.index') }}">
    <input type="hidden" name="per_page" value="{{ $orders->perPage() }}">
    <input type="hidden" name="status" value="{{ request('status') }}">
    <input type="hidden" name="sort" value="{{ request('sort')==='asc'?'asc':'desc' }}">
    <label class="ledger-search">Job, tracking or phone no.
        <textarea name="search" placeholder="One number per line" rows="2" maxlength="4000">{{ request('search') }}</textarea>
    </label>
    <label>From date<input type="date" name="date_from" value="{{ request('date_from') }}"></label>
    <label>To date<input type="date" name="date_to" value="{{ request('date_to') }}"></label>
    <label>Company<select name="company">
        <option value="">All companies</option>
        @foreach($options['companies'] as $company)
            <option @selected(request('company')===$company) value="{{ $company }}">{{ $company }}</option>
        @endforeach
    </select></label>
    <label>Destination<select name="destination">
        <option value="">All cities</option>
        @foreach($options['cities'] as $city)
            <option @selected(request('destination')===$city) value="{{ $city }}">{{ $city }}</option>
        @endforeach
    </select></label>
    <label>Payment<select name="payment">
        <option value="">All payments</option>
        @foreach(['paid'=>'Paid','partial'=>'Part paid','unpaid'=>'Unpaid'] as $value=>$label)
            <option value="{{ $value }}" @selected(request('payment')===$value)>{{ $label }}</option>
        @endforeach
    </select></label>
    <label>Item<input name="item" placeholder="Any item" value="{{ request('item') }}"></label>
    <div class="ledger-tools">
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
        <button class="ledger-btn" type="button" popovertarget="ledgerMore" aria-label="Date shortcuts and staff filters"><i class="bi bi-sliders"></i>{{ request('employee_id') ? ' Staff' : '' }}</button>
        <div id="ledgerMore" class="ledger-pop" popover>
            @if(auth()->user()->canViewAllData())
            <label>Staff<select name="employee_id"><option value="">All staff</option>
                @foreach($staffOptions as $staff)
                <option value="{{ $staff->id }}" @selected(request('employee_id')==$staff->id)>{{ $staff->name }}</option>
                @endforeach
            </select></label>
            @endif
            <div class="ledger-tools my-2">
                @foreach(['Today'=>today(),'Week'=>today()->startOfWeek(),'Month'=>today()->startOfMonth()] as $label=>$date)
                <button type="button" class="ledger-btn" data-start="{{ $date->toDateString() }}" data-end="{{ today()->toDateString() }}">{{ $label }}</button>
                @endforeach
                <button type="submit" class="ledger-btn find">Apply</button>
            </div>
            <div class="ledger-tools"><button type="button" class="ledger-btn" data-save>Save filters</button><button type="button" class="ledger-btn" data-restore>Restore</button><button class="ledger-btn" type="button" data-clear>Clear saved</button></div>
            <small role="status"></small>
        </div>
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
        <button class="ledger-btn create" type="button" onclick="openNewOrderModal()">New air order</button>
    </div>
</form>
<div class="ledger-strip">
    <nav aria-label="Air order status">
        @foreach([''=>'All orders']+$stages as $key=>$label)
            <a class="oa-tab" @if((string)request('status')===$key) aria-current="page" @endif href="{{ route('orders.index',array_merge($filters,['status'=>$key?:null])) }}">{{ $label }} {{ number_format($key===''?array_sum($stats):($stats[$key]??0)) }}</a>
        @endforeach
    </nav>
    <span><b>{{ number_format($totals['weight']??0,2) }} kg</b> chargeable, <b>PKR {{ number_format($totals['amount']??0) }}</b> billed</span>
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
<div class="sheet-wrap" tabindex="0" role="region" aria-label="Air orders">
<table class="sheet-table" aria-label="Air orders">
    <thead><tr>
        <th class="sticky-l"><input type="checkbox" aria-label="Select page"></th>
        <th class="sticky-l3">Job no.</th>
        @foreach($columns as $key=>$label)
            <th data-col="{{ $key }}" @if(!in_array($key,$defaultCols)) hidden @endif>
            @if($key==='date')
                <a class="quick-date-btn" title="Reverse date order" href="{{ route('orders.index',array_merge($filters,['sort'=>request('sort')==='asc'?'desc':'asc'])) }}">Date{{ request('sort')==='asc'?' ↑':'' }}</a>
            @else
                {{ $label }}
            @endif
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
$payState   = $bill <= 0 ? null : ($balance <= 0.5 ? 'paid' : ($received > 0 ? 'partial' : 'unpaid'));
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
                @if($order->branch)<span class="air-branch" title="{{ $order->branch->name }}">{{ $order->branch->code }}</span>@endif
                @if($order->cple_tracking_number && $order->cple_tracking_number !== ($order->sheet_job_no ?: $order->order_number))<div class="sub">{{ $order->cple_tracking_number }}</div>@endif
            </td>
            <td data-col="date" title="{{ ($order->inbound_date ?? $order->order_date ?? $order->created_at)?->format('d M Y') }}">{{ ($order->inbound_date ?? $order->order_date ?? $order->created_at)?->format('d M') }}</td>
            <td data-col="customer"><strong>{{ $order->customer->name ?? '—' }}</strong>
                <small>{{ collect([$order->customer?->company_name,$order->customer?->mobile])->filter()->join(', ') }}</small>
            </td>
            <td data-col="goods">{{ $goods }}</td>
            <td data-col="city">{{ !in_array(strtolower(trim((string)$order->destination_city)),['','pakistan']) ? $order->destination_city : ($order->customer?->city ?: '—') }}</td>
            <td data-col="pk" data-tracking>{{ $spdTracking }}
                @if(!empty($cartonMix[$order->id]))
                    @php $cm = $cartonMix[$order->id]; @endphp
                    <div style="font-family:inherit;font-size:.66rem;font-weight:700;color:#6366f1;">+{{ $cm['total'] - 1 }} cartons ({{ $cm['total'] }} total)</div>
                    <div style="font-family:system-ui,sans-serif;font-size:.64rem;color:#64748b;line-height:1.35;">
                        @foreach($cm['mix'] as $k => $n){{ $statusLabelsShort[$k] ?? 'Awaiting scan' }} {{ $n }}@if(!$loop->last) · @endif @endforeach
                    </div>
                @endif
            </td>
            <td data-col="stage">
                <div class="ledger-status">{{ $stages[$order->status] ?? $order->status_label }}
                    @if(isset($progress[$order->status]) && $order->status!=='cancelled')
                        <i aria-hidden="true" style="--pct:{{ $progress[$order->status]*10 }}%"></i>
                    @endif
                </div>
            </td>
            <td data-col="weight"><b>{{ number_format($cw,2) }}</b><small>{{ $ctns }} {{ $ctns===1?'carton':'cartons' }}</small></td>
            <td data-col="rate">{{ $fmt($rate, floor($rate)==$rate?0:2) }}
                @if(count($order->air_pricing['lines'] ?? [])>1)<small>Avg · {{ count($order->air_pricing['lines']) }} shipments</small>@endif
            </td>
            <td data-col="bill"><b>{{ number_format($bill, floor($bill)==$bill?0:2) }}</b></td>
            <td data-col="payment"><span class="ledger-{{ $payState }}">{{ ['paid'=>'Paid','unpaid'=>'Unpaid','partial'=>'Part paid'][$payState] ?? '—' }}</span></td>
            <td hidden data-col="sales">@if($salesName)<span class="sales-pill" >{{ \Illuminate\Support\Str::of($salesName)->explode(' ')->first() }}</span>@endif</td>
            <td hidden data-col="mark">{{ $order->customer_reference }}</td>
            <td hidden data-col="cn" class="multi" data-tracking>{!! $cnList->map(fn($c) => e($c))->join('<br>') !!}</td>
            <td hidden data-col="ctns">{{ $ctns ?: '' }}</td>
            <td hidden data-col="gross" class="r">{{ $fmt($gw, 2) }}</td>
            <td hidden data-col="size">{{ $sizeTxt }}</td>
            <td hidden data-col="volume" class="r">{{ $fmt($vw, 2) }}</td>
            <td hidden data-col="cost" class="r">{{ $fmt($costRate,2) }}@if(count($order->air_pricing['lines']??[])>1)<small>Avg</small>@endif</td>
            <td hidden data-col="totalCost" class="r">{{ $fmt($totalCost,2) }}</td>
            <td hidden data-col="profit" class="r {{ ($profit ?? 0) < 0 ? 'neg' : '' }}">{{ $profit === null ? '' : number_format($profit,2) }}</td>
            <td hidden data-col="last" class="multi" style="font-size:.72rem;">@if($order->self_received)<span class="mini-badge" style="background:rgba(22,163,74,.12);color:#16a34a;">Self Pickup</span>@elseif($order->tcs_tracking_number)<span style="font-family:ui-monospace,monospace;">{{ $order->tcs_tracking_number }}</span>@if($order->tcs_last_event)<div class="sub" title="{{ $order->tcs_last_event_at }}">{{ $order->tcs_last_event }}</div>@elseif($order->status === 'departed_for_tcs')<div class="sub">TCS check pending</div>@endif @endif</td>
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
                    <a href="{{ route('orders.invoice-pdf', $order) }}"   title="Download invoice (PDF)">Download invoice</a>
                    @if($order->invoice_id)
                    <a href="{{ route('invoices.show', $order->invoice_id) }}"   title="Invoice">View invoice</a>
                    @endif
                    <button type="button" class="danger" data-number="{{ $order->sheet_job_no ?: $order->order_number }}" onclick="confirmDelete({{ $order->id }},this.dataset.number)">Delete order</button>
                </div>
            </td>
        </tr>
@empty
        <tr><td colspan="{{ count($columns)+3 }}" class="text-center py-5">No matching air orders. <a href="{{ route('orders.index') }}" class="filter-clear-btn">Reset filters</a></td></tr>
@endforelse
    </tbody>
    @if($orders->count())
    <tfoot><tr>
        <td class="sticky-l"></td><td class="sticky-l3">Page total</td>
        @foreach($columns as $key=>$label)
        <td data-col="{{ $key }}" @if(!in_array($key,$defaultCols)) hidden @endif>
            @if($key==='weight')
                {{ number_format($sum['cw'],2) }}<small>{{ number_format($sum['ctns']) }} cartons</small>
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
