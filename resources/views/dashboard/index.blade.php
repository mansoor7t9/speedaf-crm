@extends('layouts.app')
@section('title','Dashboard')
@section('content')

<style>
/* ── Dashboard V2 (mockup style) ── */
.kpi2-card {
    background:#fff; border:1px solid #f1f5f9; border-radius:14px;
    padding:16px 18px; height:100%;
    box-shadow:0 1px 3px rgba(0,0,0,.04);
    transition:box-shadow .2s, transform .15s;
}
.kpi2-card:hover { box-shadow:0 8px 24px rgba(0,0,0,.08); transform:translateY(-2px); }
.kpi2-icon {
    width:40px; height:40px; border-radius:11px;
    display:flex; align-items:center; justify-content:center;
    font-size:1rem; color:#fff; flex-shrink:0;
    background:linear-gradient(135deg,#ff8300,#ffb347);
    box-shadow:0 4px 10px rgba(255,131,0,.3);
}
.kpi2-label { font-size:.7rem; font-weight:600; color:#64748b; }
.kpi2-value { font-size:1.15rem; font-weight:800; color:#0f172a; letter-spacing:-.3px; line-height:1.15; }
.kpi2-sub { font-size:.66rem; color:#94a3b8; margin-top:2px; }

.panel {
    background:#fff; border:1px solid #f1f5f9; border-radius:14px;
    box-shadow:0 1px 3px rgba(0,0,0,.04); height:100%;
    display:flex; flex-direction:column;
}
.panel-head { display:flex; align-items:center; justify-content:space-between; padding:16px 18px 8px; }
.panel-title { font-size:.9rem; font-weight:800; color:#0f172a; letter-spacing:-.2px; }
.panel-link { font-size:.7rem; font-weight:700; color:#ff8300; text-decoration:none; }
.panel-body { padding:8px 18px 16px; flex:1; }

.list-row { display:flex; align-items:center; gap:10px; padding:9px 0; border-bottom:1px solid #f8fafc; }
.list-row:last-child { border-bottom:none; }
.avatar-sq {
    width:32px; height:32px; border-radius:9px; flex-shrink:0;
    display:flex; align-items:center; justify-content:center;
    font-size:.68rem; font-weight:800; color:#fff;
}
.status-pill { font-size:.62rem; font-weight:700; padding:3px 9px; border-radius:20px; white-space:nowrap; }

.serv-bar { height:5px; border-radius:3px; background:#f1f5f9; overflow:hidden; margin-top:5px; }
.serv-bar > div { height:100%; border-radius:3px; background:linear-gradient(90deg,#ff8300,#ffb347); }

.funnel-step {
    color:#fff; font-weight:700; font-size:.74rem;
    display:flex; justify-content:space-between; align-items:center;
    padding:9px 16px; margin:0 auto 5px;
    background:linear-gradient(90deg,#ff8300,#ff9a2e);
    border-radius:6px;
}
.notif-row { display:flex; gap:10px; padding:9px 0; border-bottom:1px solid #f8fafc; align-items:flex-start; }
.notif-row:last-child { border-bottom:none; }
.notif-icon { width:30px; height:30px; border-radius:9px; display:flex; align-items:center; justify-content:center; font-size:.8rem; flex-shrink:0; }
.notif-title { font-size:.74rem; font-weight:700; color:#0f172a; line-height:1.25; }
.notif-sub { font-size:.66rem; color:#94a3b8; }
</style>

@php
$fmt = fn($n) => 'PKR ' . number_format((float)$n);
$totalProfit = ($airStats['profit'] ?? 0) + ($seaKpis['profit'] ?? 0);
$statusColors = [
    'delivered' => ['#d1fae5','#065f46'], 'pending' => ['#fef3c7','#92400e'],
    'cancelled' => ['#fee2e2','#991b1b'],
];
$pillFor = function($status) use ($statusColors) {
    $s = str_replace('_',' ', $status ?? 'pending');
    [$bg,$fg] = $statusColors[$status] ?? ['#e0f2fe','#075985'];
    return '<span class="status-pill" style="background:'.$bg.';color:'.$fg.';">'.ucwords($s).'</span>';
};
$avatarColors = ['#0ea5e9','#8b5cf6','#f59e0b','#10b981','#ef4444','#6366f1'];
@endphp

{{-- ── Filter row ── --}}
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div style="font-size:.72rem;color:#94a3b8;font-weight:600;">
        <i class="bi bi-calendar3 me-1"></i>{{ $dateLabel }}
    </div>
    <form method="GET" class="d-flex gap-2 align-items-center flex-wrap">
        <input type="date" name="date_from" value="{{ $dateFrom }}" class="form-control form-control-sm" style="width:135px;border-radius:9px;font-size:.72rem;">
        <input type="date" name="date_to" value="{{ $dateTo }}" class="form-control form-control-sm" style="width:135px;border-radius:9px;font-size:.72rem;">
        <button class="btn btn-sm" style="background:#ff8300;color:#fff;border-radius:9px;font-size:.72rem;font-weight:700;"><i class="bi bi-funnel me-1"></i>Filter</button>
        <a href="{{ route('dashboard') }}?range=all" class="btn btn-sm" style="background:#f1f5f9;color:#475569;border-radius:9px;font-size:.72rem;font-weight:700;">All Time</a>
    </form>
</div>

{{-- ── KPI cards ── --}}
<div class="row g-3 mb-3">
    @foreach([
        ['bi-currency-dollar','Total Revenue',      $fmt($revenueStats['total_invoiced']), $dateLabel],
        ['bi-truck',           'Total Shipments',   number_format($opsStats['total_orders']), 'Air + Sea orders'],
        ['bi-people-fill',     'Active Customers',  number_format($crmStats['total_customers']), 'In selected period'],
        ['bi-receipt',         'Outstanding',       $fmt($revenueStats['outstanding']), 'Unpaid invoices'],
        ['bi-hourglass-split', 'Pending Orders',    number_format($shipStatus['pending']), 'Awaiting processing'],
        ['bi-graph-up-arrow',  'Profit',            $fmt($totalProfit), 'Air + Sea combined'],
    ] as [$icon,$label,$value,$sub])
    <div class="col-6 col-md-4 col-xxl-2">
        <div class="kpi2-card">
            <div class="d-flex align-items-center gap-2 mb-2">
                <div class="kpi2-icon"><i class="bi {{ $icon }}"></i></div>
                <div class="kpi2-label">{{ $label }}</div>
            </div>
            <div class="kpi2-value">{{ $value }}</div>
            <div class="kpi2-sub">{{ $sub }}</div>
        </div>
    </div>
    @endforeach
</div>

{{-- ── Row 2: Revenue / Donut / Services ── --}}
<div class="row g-3 mb-3">
    <div class="col-12 col-xl-5">
        <div class="panel">
            <div class="panel-head">
                <div>
                    <div class="panel-title">Revenue Overview</div>
                    <div style="font-size:1.15rem;font-weight:800;color:#0f172a;margin-top:4px;">{{ $fmt(array_sum($revDaily)) }}</div>
                </div>
                <span class="status-pill" style="background:#fff7ed;color:#ff8300;">{{ $dateLabel }}</span>
            </div>
            <div class="panel-body"><canvas id="revChart" height="150"></canvas></div>
        </div>
    </div>
    <div class="col-12 col-md-6 col-xl-3">
        <div class="panel">
            <div class="panel-head"><div class="panel-title">Shipments Status</div></div>
            <div class="panel-body">
                <div style="position:relative;max-width:170px;margin:0 auto;">
                    <canvas id="statusChart"></canvas>
                    <div style="position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;pointer-events:none;">
                        <div style="font-size:1.25rem;font-weight:800;color:#0f172a;">{{ array_sum($shipStatus) }}</div>
                        <div style="font-size:.64rem;color:#94a3b8;font-weight:600;">Total</div>
                    </div>
                </div>
                @php
                $stTotal = max(1, array_sum($shipStatus));
                $stMeta = [
                    'delivered' => ['Delivered','#10b981'], 'transit' => ['In Transit','#f59e0b'],
                    'pending' => ['Pending','#ff8300'], 'delayed' => ['Delayed','#ef4444'],
                ];
                @endphp
                <div class="mt-3">
                    @foreach($stMeta as $k => [$lbl,$clr])
                    <div class="d-flex justify-content-between align-items-center" style="padding:4px 0;font-size:.74rem;">
                        <span><span style="display:inline-block;width:9px;height:9px;border-radius:3px;background:{{ $clr }};margin-right:7px;"></span>{{ $lbl }}</span>
                        <span style="font-weight:700;color:#0f172a;">{{ $shipStatus[$k] }} <span style="color:#94a3b8;font-weight:500;">({{ round($shipStatus[$k]/$stTotal*100,1) }}%)</span></span>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-6 col-xl-4">
        <div class="panel">
            <div class="panel-head"><div class="panel-title">Top Performing Services</div></div>
            <div class="panel-body">
                @php
                $services = [
                    ['bi-airplane-fill','Air Freight', (float)($airStats['invoiced'] ?? 0)],
                    ['bi-water','Sea Freight', (float)($seaKpis['invoiced'] ?? 0)],
                ];
                $svcMax = max(1, max(array_column($services, 2)));
                @endphp
                @foreach($services as [$icon,$name,$amt])
                <div class="list-row" style="display:block;">
                    <div class="d-flex justify-content-between align-items-center">
                        <span style="font-size:.78rem;font-weight:600;color:#0f172a;">
                            <i class="bi {{ $icon }} me-2" style="color:#ff8300;"></i>{{ $name }}
                        </span>
                        <span style="font-size:.78rem;font-weight:800;color:#0f172a;">{{ $fmt($amt) }}</span>
                    </div>
                    <div class="serv-bar"><div style="width:{{ round($amt/$svcMax*100) }}%;"></div></div>
                </div>
                @endforeach
                <div class="mt-3" style="font-size:.7rem;color:#94a3b8;">
                    Profit — Air: <b style="color:#10b981;">{{ $fmt($airStats['profit'] ?? 0) }}</b>
                    &nbsp;|&nbsp; Sea: <b style="color:#10b981;">{{ $fmt($seaKpis['profit'] ?? 0) }}</b>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ── Row 3: Recent Shipments / Top Customers / Activities ── --}}
<div class="row g-3 mb-3">
    <div class="col-12 col-xl-5">
        <div class="panel">
            <div class="panel-head">
                <div class="panel-title">Recent Shipments</div>
                <a href="{{ route('orders.index') }}" class="panel-link">View All</a>
            </div>
            <div class="panel-body" style="overflow-x:auto;">
                <table class="w-100" style="font-size:.74rem;">
                    <thead>
                        <tr style="color:#94a3b8;font-size:.64rem;text-transform:uppercase;letter-spacing:.5px;">
                            <th style="padding:6px 4px;font-weight:700;">Order / Tracking</th>
                            <th style="padding:6px 4px;font-weight:700;">Customer</th>
                            <th style="padding:6px 4px;font-weight:700;">Status</th>
                            <th style="padding:6px 4px;font-weight:700;">Date</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($recentOrders->take(6) as $o)
                        <tr style="border-top:1px solid #f8fafc;">
                            <td style="padding:8px 4px;">
                                <i class="bi {{ $o->shipment_type==='sea' ? 'bi-water' : 'bi-airplane-fill' }} me-1" style="color:#ff8300;font-size:.7rem;"></i>
                                <span style="font-weight:700;color:#0f172a;">{{ $o->order_number ?? $o->speedaf_tracking_number ?? ('#'.$o->id) }}</span>
                            </td>
                            <td style="padding:8px 4px;color:#475569;">{{ \Illuminate\Support\Str::limit($o->customer?->name ?? '—', 16) }}</td>
                            <td style="padding:8px 4px;">{!! $pillFor($o->shipment_type==='sea' ? ($o->sea_status ?? 'pending') : ($o->status ?? 'pending')) !!}</td>
                            <td style="padding:8px 4px;color:#94a3b8;">{{ $o->created_at?->format('d M') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" style="padding:16px;text-align:center;color:#94a3b8;">No orders yet</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-6 col-xl-3">
        <div class="panel">
            <div class="panel-head">
                <div class="panel-title">Top Customers</div>
                <a href="{{ route('customers.index') }}" class="panel-link">View All</a>
            </div>
            <div class="panel-body">
                @forelse($topCustomers as $i => $tc)
                <div class="list-row">
                    <div class="avatar-sq" style="background:{{ $avatarColors[$i % count($avatarColors)] }};">
                        {{ strtoupper(substr($tc->customer?->name ?? 'NA', 0, 2)) }}
                    </div>
                    <div style="flex:1;min-width:0;">
                        <div style="font-size:.76rem;font-weight:700;color:#0f172a;" class="text-truncate">{{ $tc->customer?->name ?? 'Unknown' }}</div>
                    </div>
                    <div style="font-size:.74rem;font-weight:800;color:#0f172a;white-space:nowrap;">{{ $fmt($tc->total) }}</div>
                </div>
                @empty
                <div style="text-align:center;color:#94a3b8;font-size:.76rem;padding:16px 0;">No invoices yet</div>
                @endforelse
            </div>
        </div>
    </div>
    <div class="col-12 col-md-6 col-xl-4">
        <div class="panel">
            <div class="panel-head">
                <div class="panel-title">Recent Activities</div>
                <a href="{{ \Illuminate\Support\Facades\Route::has('audit-logs.index') ? route('audit-logs.index') : '#' }}" class="panel-link">View All</a>
            </div>
            <div class="panel-body">
                @forelse($recentActivities as $act)
                <div class="notif-row">
                    <div class="notif-icon" style="background:#fff7ed;color:#ff8300;"><i class="bi bi-activity"></i></div>
                    <div>
                        <div class="notif-title">{{ ucwords(str_replace('_',' ', $act->action)) }}</div>
                        <div class="notif-sub">by {{ $act->user_name ?? 'System' }} · {{ $act->created_at?->diffForHumans() }}</div>
                    </div>
                </div>
                @empty
                <div style="text-align:center;color:#94a3b8;font-size:.76rem;padding:16px 0;">No activity yet</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

{{-- ── Row 4: Funnel / Monthly Comparison / Notifications ── --}}
<div class="row g-3 mb-3">
    <div class="col-12 col-md-6 col-xl-4">
        <div class="panel">
            <div class="panel-head"><div class="panel-title">Sales Pipeline</div></div>
            <div class="panel-body">
                @php
                $fMax = max(1, $funnel['inquiries']);
                $steps = [
                    ['Inquiries', $funnel['inquiries'], 100],
                    ['Quotations', $funnel['quotations'], 82],
                    ['Negotiations', $funnel['negotiations'], 64],
                    ['Won Deals', $funnel['won'], 46],
                ];
                @endphp
                @foreach($steps as [$lbl,$val,$w])
                <div class="funnel-step" style="width:{{ $w }}%;">
                    <span>{{ $lbl }}</span><span>{{ number_format($val) }}</span>
                </div>
                @endforeach
                <div class="d-flex align-items-center gap-3 mt-3">
                    <div>
                        <div style="font-size:.68rem;color:#94a3b8;font-weight:600;">Conversion Rate</div>
                        <div style="font-size:1.4rem;font-weight:800;color:#0f172a;">{{ $conversionRate }}%</div>
                    </div>
                    <div style="font-size:.68rem;color:#94a3b8;">Inquiries → Won deals</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-6 col-xl-5">
        <div class="panel">
            <div class="panel-head">
                <div class="panel-title">Monthly Revenue Comparison</div>
                <span class="status-pill" style="background:#fff7ed;color:#ff8300;">{{ now()->year }} vs {{ now()->year - 1 }}</span>
            </div>
            <div class="panel-body"><canvas id="monthlyChart" height="170"></canvas></div>
        </div>
    </div>
    <div class="col-12 col-xl-3">
        <div class="panel">
            <div class="panel-head"><div class="panel-title">Notifications</div></div>
            <div class="panel-body">
                @if($delayedCount > 0)
                <div class="notif-row">
                    <div class="notif-icon" style="background:#fee2e2;color:#ef4444;"><i class="bi bi-exclamation-triangle-fill"></i></div>
                    <div>
                        <div class="notif-title">{{ $delayedCount }} shipment{{ $delayedCount>1?'s':'' }} delayed</div>
                        <div class="notif-sub">No update in 2+ days — check &amp; take action</div>
                    </div>
                </div>
                @endif
                @if(($revenueStats['outstanding'] ?? 0) > 0)
                <div class="notif-row">
                    <div class="notif-icon" style="background:#fef3c7;color:#f59e0b;"><i class="bi bi-receipt"></i></div>
                    <div>
                        <div class="notif-title">Outstanding invoices</div>
                        <div class="notif-sub">Total: {{ $fmt($revenueStats['outstanding']) }}</div>
                    </div>
                </div>
                @endif
                @if($openTickets > 0)
                <div class="notif-row">
                    <div class="notif-icon" style="background:#ede9fe;color:#8b5cf6;"><i class="bi bi-headset"></i></div>
                    <div>
                        <div class="notif-title">{{ $openTickets }} open ticket{{ $openTickets>1?'s':'' }}</div>
                        <div class="notif-sub">Support tickets in progress</div>
                    </div>
                </div>
                @endif
                @if($todayFollowUps->count() > 0)
                <div class="notif-row">
                    <div class="notif-icon" style="background:#d1fae5;color:#10b981;"><i class="bi bi-telephone-fill"></i></div>
                    <div>
                        <div class="notif-title">{{ $todayFollowUps->count() }} follow-up{{ $todayFollowUps->count()>1?'s':'' }} today</div>
                        <div class="notif-sub">Inquiries due for follow-up</div>
                    </div>
                </div>
                @endif
                @if($delayedCount == 0 && ($revenueStats['outstanding'] ?? 0) == 0 && $openTickets == 0 && $todayFollowUps->count() == 0)
                <div style="text-align:center;color:#94a3b8;font-size:.76rem;padding:16px 0;">
                    <i class="bi bi-check-circle-fill d-block mb-2" style="font-size:1.4rem;color:#10b981;"></i>
                    All caught up!
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
const revLabels = {!! json_encode(array_keys($revDaily)) !!};
const revData   = {!! json_encode(array_values($revDaily)) !!};
const stData    = {!! json_encode(array_values($shipStatus)) !!};
const mThis     = {!! json_encode(array_values($monthlyThisYear)) !!};
const mLast     = {!! json_encode(array_values($monthlyLastYear)) !!};

// Revenue area chart
const revCtx = document.getElementById('revChart');
if (revCtx) {
    const g = revCtx.getContext('2d').createLinearGradient(0,0,0,180);
    g.addColorStop(0,'rgba(255,131,0,.30)'); g.addColorStop(1,'rgba(255,131,0,0)');
    new Chart(revCtx, {
        type:'line',
        data:{ labels:revLabels, datasets:[{ data:revData, borderColor:'#ff8300', backgroundColor:g, fill:true, tension:.4, pointRadius:2, pointBackgroundColor:'#ff8300', borderWidth:2 }] },
        options:{ plugins:{legend:{display:false}}, scales:{ x:{ grid:{display:false}, ticks:{maxTicksLimit:7,font:{size:9},color:'#94a3b8'} }, y:{ grid:{color:'#f8fafc'}, ticks:{font:{size:9},color:'#94a3b8',callback:v=>v>=1e6?(v/1e6)+'M':v>=1e3?(v/1e3)+'K':v} } }, maintainAspectRatio:true, responsive:true }
    });
}

// Status donut
const stCtx = document.getElementById('statusChart');
if (stCtx) {
    new Chart(stCtx, {
        type:'doughnut',
        data:{ labels:['Delivered','In Transit','Pending','Delayed'], datasets:[{ data:stData, backgroundColor:['#10b981','#f59e0b','#ff8300','#ef4444'], borderWidth:3, borderColor:'#fff' }] },
        options:{ cutout:'68%', plugins:{legend:{display:false}}, maintainAspectRatio:true, responsive:true }
    });
}

// Monthly comparison bars
const mCtx = document.getElementById('monthlyChart');
if (mCtx) {
    new Chart(mCtx, {
        type:'bar',
        data:{ labels:['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'],
            datasets:[
                { label:'This Year', data:mThis, backgroundColor:'#ff8300', borderRadius:4, barPercentage:.55, categoryPercentage:.6 },
                { label:'Last Year', data:mLast, backgroundColor:'#e2e8f0', borderRadius:4, barPercentage:.55, categoryPercentage:.6 }
            ]},
        options:{ plugins:{legend:{position:'top',labels:{boxWidth:10,font:{size:10},color:'#64748b'}}}, scales:{ x:{grid:{display:false},ticks:{font:{size:9},color:'#94a3b8'}}, y:{grid:{color:'#f8fafc'},ticks:{font:{size:9},color:'#94a3b8',callback:v=>v>=1e6?(v/1e6)+'M':v>=1e3?(v/1e3)+'K':v}} }, maintainAspectRatio:true, responsive:true }
    });
}
</script>
@endpush
