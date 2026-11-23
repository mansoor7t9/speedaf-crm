<div id="ordersResults">

{{-- Filters --}}
<div class="card mb-3 p-3 filter-form">
    <form method="GET" action="{{ route('orders.index') }}" class="filter-grid" id="ordersFilterForm">
        <div class="filter-field" style="grid-column:span 2;">
            <label>Search</label>
            <div class="input-group">
                <span class="input-group-text border-end-0 bg-white" style="height:34px;"><i class="bi bi-search" style="font-size:.75rem;color:#94a3b8;"></i></span>
                <input type="text" name="search" class="form-control border-start-0" placeholder="Job #, customer, phone, mark, CN / PK tracking..." value="{{ request('search') }}" style="height:34px;">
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
                    'flight_arrived'=>'Flight Arrived',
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
                <button type="button" onclick="openNewOrderModal()" class="btn btn-crm" style="height:34px;white-space:nowrap;display:flex;align-items:center;">
                    <i class="bi bi-plus me-1"></i>New Order
                </button>
            </div>
        </div>
    </form>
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
            ['flight_arrived',      'Arrived',    $stats['flight_arrived']??0],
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

    {{-- Toolbar --}}
    <div class="oa-toolbar">
        <div class="oa-perpage">
            Rows per page
            <select class="oa-perpage-select">
                @foreach([10,20,25,50,100] as $pp)
                <option value="{{ $pp }}" {{ (int)request('per_page',20)===$pp?'selected':'' }}>{{ $pp }}</option>
                @endforeach
            </select>
        </div>
    </div>

@once
<style>
/* Sheet-style Air Orders table (same look as the KX Ships "Air" sheet) */
.sheet-wrap { overflow:auto; max-height:72vh; border-top:1px solid #e2e8f0; }
.sheet-table { border-collapse:separate; border-spacing:0; font-size:.76rem; width:max-content; min-width:100%; }
.sheet-table thead th {
    position:sticky; top:0; z-index:3; background:#0f2a4a; color:#fff; font-weight:600; font-size:.68rem;
    letter-spacing:.02em; text-transform:uppercase; text-align:center; padding:9px 10px; white-space:nowrap;
    border-right:1px solid rgba(255,255,255,.12);
}
.sheet-table thead th.money { background:#13385f; }
.sheet-table thead th.hl { background:#f5b301; color:#1f2937; }
.sheet-table tbody td {
    padding:7px 10px; border-bottom:1px solid #edf0f4; border-right:1px solid #f1f3f6;
    white-space:nowrap; vertical-align:middle; text-align:center; background:#fff; color:#1e293b;
}
.sheet-table tbody tr:nth-child(even) td { background:#fafbfc; }
.sheet-table tbody tr:hover td { background:#fff7ed; }
.sheet-table td.l { text-align:left; }
.sheet-table td.r { text-align:right; font-variant-numeric:tabular-nums; }
.sheet-table td.multi { white-space:normal; min-width:150px; max-width:220px; line-height:1.35; }
.sheet-table .sticky-l { position:sticky; left:0; z-index:2; width:34px; min-width:34px; max-width:34px; padding-left:0; padding-right:0; }
.sheet-table .sticky-l2 { position:sticky; left:34px; z-index:2; width:44px; min-width:44px; max-width:44px; padding-left:4px; padding-right:4px; }
.sheet-table .sticky-l3 { position:sticky; left:78px; z-index:2; box-shadow:2px 0 0 #e2e8f0; }
.sheet-table thead .sticky-l, .sheet-table thead .sticky-l2, .sheet-table thead .sticky-l3 { z-index:4; }
.sheet-table .sticky-r { position:sticky; right:0; z-index:2; box-shadow:-2px 0 0 #e2e8f0; }
.sheet-table thead .sticky-r { z-index:4; }
.sheet-table .job { font-weight:700; color:#0f2a4a; text-decoration:none; }
.sheet-table .job:hover { color:var(--primary); }
.sheet-table .sub { font-size:.66rem; color:#94a3b8; }
.sheet-table .sales-pill { display:inline-block; padding:3px 10px; border-radius:6px; font-weight:600; font-size:.72rem; }
.sheet-table .pay { display:inline-block; min-width:62px; padding:3px 8px; border-radius:6px; font-weight:600; }
.sheet-table .pay-paid { background:#dcfce7; color:#15803d; }
.sheet-table .pay-partial { background:#fef3c7; color:#b45309; }
.sheet-table .pay-unpaid { background:#fee2e2; color:#b91c1c; }
.sheet-table .neg { color:#dc2626; }
.sheet-table tfoot td {
    position:sticky; bottom:0; z-index:2; background:#f1f5f9; font-weight:700; padding:8px 10px;
    border-top:2px solid #cbd5e1; white-space:nowrap; text-align:right; font-variant-numeric:tabular-nums;
}
.sheet-table tfoot td.sticky-l, .sheet-table tfoot td.sticky-l2, .sheet-table tfoot td.sticky-l3, .sheet-table tfoot td.sticky-r { z-index:4; }
.sheet-table .row-actions { justify-content:center; gap:3px; }
.sheet-table td.sticky-r { padding:4px 6px; }
.sheet-table .row-actions .icon-btn { width:22px; height:22px; min-width:22px; font-size:.66rem; border-radius:5px; padding:0; display:inline-flex; align-items:center; justify-content:center; }
</style>
@endonce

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
<div style="margin:0 0 8px;">
    <button type="button" class="btn btn-sm btn-outline-danger" onclick="var ids=[].slice.call(document.querySelectorAll('.order-check:checked')).map(function(c){return c.value;});if(!ids.length){alert('Pehle orders tick karein');return;}if(!confirm(ids.length+' orders (unki invoice sameet) delete ho jayenge. Wapas nahi aayenge. Pakka?'))return;var f=document.getElementById('bulkDelForm');[].slice.call(f.querySelectorAll('.bd')).forEach(function(e){e.remove();});ids.forEach(function(i){var h=document.createElement('input');h.type='hidden';h.name='ids[]';h.value=i;h.className='bd';f.appendChild(h);});f.submit();"><i class="bi bi-trash"></i> Ticked orders delete karo</button>
</div>
@endif

<div class="sheet-wrap">
<table class="sheet-table">
    <thead>
        <tr>
            <th class="sticky-l" style="width:34px;"><input type="checkbox" onclick="document.querySelectorAll('.order-check').forEach(c=>c.checked=this.checked)"></th>
            <th class="sticky-l2">Sr</th>
            <th class="sticky-l3">Job #</th>
            <th>Inbound Date</th>
            <th>Sales</th>
            <th>Customer</th>
            <th>Phone</th>
            <th>Mark</th>
            <th>Goods</th>
            <th>CN (China Tracking)</th>
            <th>PK Tracking</th>
            <th>CTNS</th>
            <th>G.W (KG)</th>
            <th>CTN Size (cm)</th>
            <th>V.W (KG)</th>
            <th>C.W (KG)</th>
            <th class="hl">Rate / Per KG</th>
            <th class="hl">Bill</th>
            <th class="money">Cost / KG</th>
            <th class="money">Total Cost</th>
            <th class="money">Profit</th>
            <th class="money">Payment</th>
            <th class="sticky-r" style="padding:9px 6px;"></th>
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
            <td class="sticky-l"><input type="checkbox" class="order-check" value="{{ $order->id }}"></td>
            <td class="sticky-l2" style="color:#94a3b8;font-weight:600;">{{ ($orders->firstItem() ?? 1) + $loop->index }}</td>
            <td class="sticky-l3 l">
                <span title="{{ $statusLabelsShort[$order->status] ?? $order->status_label }}" style="display:inline-block;width:7px;height:7px;border-radius:50%;background:{{ $sColor }};margin-right:4px;vertical-align:middle;"></span><a href="{{ route('orders.show', $order) }}" class="job">{{ $order->sheet_job_no ?: $order->order_number }}</a>
                @if($order->branch)<span class="mini-badge" style="background:rgba(99,102,241,.1);color:#6366f1;" title="{{ $order->branch->name }}">{{ $order->branch->code }}</span>@endif
                @if($order->cple_tracking_number && $order->cple_tracking_number !== ($order->sheet_job_no ?: $order->order_number))<div class="sub">{{ $order->cple_tracking_number }}</div>@endif
            </td>
            <td>{{ ($order->inbound_date ?? $order->order_date ?? $order->created_at)?->format('d-M-Y') }}</td>
            <td>@if($salesName)<span class="sales-pill" style="background:{{ $sBg }};color:{{ $sFg }};">{{ \Illuminate\Support\Str::of($salesName)->explode(' ')->first() }}</span>@endif</td>
            <td class="l">{{ $order->customer->name ?? '' }}@if(!empty($order->customer->company_name))<div class="sub">{{ $order->customer->company_name }}</div>@endif</td>
            <td>{{ $order->customer->mobile ?? '' }}</td>
            <td>{{ $order->customer_reference }}</td>
            <td class="multi">{!! nl2br(e($goods)) !!}</td>
            <td class="multi" style="font-family:ui-monospace,monospace;font-size:.72rem;">{!! $cnList->map(fn($c) => e($c))->join('<br>') !!}</td>
            <td style="font-family:ui-monospace,monospace;font-size:.72rem;">{{ $spdTracking }}</td>
            <td>{{ $ctns ?: '' }}</td>
            <td class="r">{{ $fmt($gw, 2) }}</td>
            <td>{{ $sizeTxt }}</td>
            <td class="r">{{ $fmt($vw, 2) }}</td>
            <td class="r fw-600">{{ $fmt($cw, 2) }}</td>
            <td class="r">{{ $fmt($rate) }}</td>
            <td class="r fw-600">{{ $fmt($bill) }}</td>
            <td class="r">{{ $fmt($costRate) }}</td>
            <td class="r">{{ $fmt($totalCost) }}</td>
            <td class="r {{ ($profit ?? 0) < 0 ? 'neg' : '' }}">{{ $profit === null ? '' : number_format($profit) }}</td>
            <td>@if($payState)<span class="pay pay-{{ $payState }}">{{ ucfirst($payState) }}</span>@endif</td>
            <td class="sticky-r">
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
                    <a href="{{ route('orders.edit', $order) }}" class="icon-btn" title="Edit"><i class="bi bi-pencil"></i></a>
                    @if($order->invoice_id)
                    <a href="{{ route('invoices.show', $order->invoice_id) }}" class="icon-btn" style="color:#10b981;border-color:rgba(16,185,129,.3);" title="Invoice"><i class="bi bi-receipt"></i></a>
                    @endif
                    <button onclick="confirmDelete({{ $order->id }}, '{{ $order->sheet_job_no ?: $order->order_number }}')" class="icon-btn del-icon" title="Delete"><i class="bi bi-trash3"></i></button>
                </div>
            </td>
        </tr>
@empty
        <tr>
            <td colspan="23">
                <div class="crm-table-empty">
                    <i class="bi bi-box-seam" style="font-size:2.5rem;color:#e2e8f0;display:block;margin-bottom:10px;"></i>
                    <div style="color:#94a3b8;font-size:.88rem;">No orders found</div>
                    <div class="mt-3"><button type="button" onclick="openNewOrderModal()" class="btn btn-crm btn-sm">Create First Order</button></div>
                </div>
            </td>
        </tr>
@endforelse
    </tbody>
    @if($orders->count())
    <tfoot>
        <tr>
            <td class="sticky-l"></td>
            <td class="sticky-l2"></td>
            <td class="sticky-l3" style="text-align:left;">Page total</td>
            <td colspan="8"></td>
            <td style="text-align:center;">{{ number_format($sum['ctns']) }}</td>
            <td>{{ number_format($sum['gw'], 2) }}</td>
            <td></td>
            <td>{{ number_format($sum['vw'], 2) }}</td>
            <td>{{ number_format($sum['cw'], 2) }}</td>
            <td></td>
            <td>{{ number_format($sum['bill']) }}</td>
            <td></td>
            <td>{{ number_format($sum['cost']) }}</td>
            <td class="{{ $sum['profit'] < 0 ? 'neg' : '' }}">{{ number_format($sum['profit']) }}</td>
            <td></td>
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
