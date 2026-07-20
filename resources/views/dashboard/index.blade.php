@extends('layouts.app')
@section('title','Dashboard')
@section('content')

<style>
/* ── Dashboard (mockup replica) ── */
.kpi2-card {
    background:#fff; border:1px solid #f1f5f9; border-radius:14px;
    padding:15px 16px; height:100%;
    box-shadow:0 1px 3px rgba(0,0,0,.04);
    transition:box-shadow .2s, transform .15s;
}
.kpi2-card:hover { box-shadow:0 8px 24px rgba(0,0,0,.08); transform:translateY(-2px); }
.kpi2-icon {
    width:38px; height:38px; border-radius:11px;
    display:flex; align-items:center; justify-content:center;
    font-size:1rem; color:#ff8300; flex-shrink:0;
    background:#fff3e6;
}
.kpi2-label { font-size:.7rem; font-weight:600; color:#64748b; line-height:1.2; }
.kpi2-value { font-size:1.12rem; font-weight:800; color:#0f172a; letter-spacing:-.3px; }
.trend-up   { color:#16a34a; font-size:.66rem; font-weight:700; }
.trend-down { color:#dc2626; font-size:.66rem; font-weight:700; }
.trend-muted{ color:#94a3b8; font-size:.66rem; font-weight:500; }

.panel {
    background:#fff; border:1px solid #f1f5f9; border-radius:14px;
    box-shadow:0 1px 3px rgba(0,0,0,.04); height:100%;
    display:flex; flex-direction:column;
}
.panel-head { display:flex; align-items:center; justify-content:space-between; padding:16px 18px 8px; gap:8px; }
.panel-title { font-size:.9rem; font-weight:800; color:#0f172a; letter-spacing:-.2px; }
.panel-link { font-size:.7rem; font-weight:700; color:#ff8300; text-decoration:none; white-space:nowrap; }
.panel-body { padding:8px 18px 16px; flex:1; }
.pill-select {
    font-size:.68rem; font-weight:700; color:#475569;
    background:#fff; border:1px solid #e2e8f0; border-radius:9px;
    padding:5px 10px; cursor:pointer; outline:none;
}

.list-row { display:flex; align-items:center; gap:10px; padding:9px 0; border-bottom:1px solid #f8fafc; }
.list-row:last-child { border-bottom:none; }
.avatar-sq {
    width:32px; height:32px; border-radius:9px; flex-shrink:0;
    display:flex; align-items:center; justify-content:center;
    font-size:.66rem; font-weight:800; color:#fff;
}
.status-pill { font-size:.62rem; font-weight:700; padding:3px 9px; border-radius:20px; white-space:nowrap; }

.serv-bar { height:5px; border-radius:3px; background:#f1f5f9; overflow:hidden; margin-top:6px; }
.serv-bar > div { height:100%; border-radius:3px; background:linear-gradient(90deg,#ff8300,#ffb347); }
.serv-icon { width:32px;height:32px;border-radius:9px;background:#fff3e6;color:#ff8300;display:flex;align-items:center;justify-content:center;font-size:.85rem;flex-shrink:0; }

.funnel-step {
    color:#fff; font-weight:700; font-size:.74rem;
    display:flex; justify-content:space-between; align-items:center;
    padding:10px 20px; margin:0 auto 4px;
    background:linear-gradient(90deg,#ff8300,#ff9a2e);
    clip-path: polygon(0 0, 100% 0, 92% 100%, 8% 100%);
}
.dotgrid {
    width:110px; height:64px; margin-top:10px;
    background-image: radial-gradient(circle, #ffb347 2.2px, transparent 2.6px);
    background-size: 11px 11px;
    opacity:.85;
    -webkit-mask-image: linear-gradient(135deg, #000 55%, transparent 100%);
    mask-image: linear-gradient(135deg, #000 55%, transparent 100%);
}

.notif-row { display:flex; gap:10px; padding:10px 0; border-bottom:1px solid #f8fafc; align-items:flex-start; }
.notif-row:last-child { border-bottom:none; }
.notif-icon { width:32px; height:32px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:.82rem; flex-shrink:0; color:#fff; }
.notif-title { font-size:.74rem; font-weight:700; color:#0f172a; line-height:1.25; }
.notif-sub { font-size:.66rem; color:#94a3b8; }
.notif-time { font-size:.62rem; color:#cbd5e1; white-space:nowrap; margin-left:auto; }

.range-pill {
    display:inline-flex; align-items:center; gap:8px;
    background:#fff; border:1px solid #e2e8f0; border-radius:10px;
    padding:7px 13px; font-size:.72rem; font-weight:700; color:#475569;
}
.filter-btn {
    display:inline-flex; align-items:center; gap:6px;
    background:#fff7ed; border:1.5px solid #ff8300; border-radius:10px;
    padding:6px 12px; font-size:.72rem; font-weight:800; color:#ff8300;
    cursor:pointer; outline:none;
}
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
$trendTag = function($v, $invert = false) {
    if ($v == 0) return '<span class="trend-muted">— 0% vs last month</span>';
    $up = $v > 0;
    $good = $invert ? !$up : $up;
    $cls = $good ? 'trend-up' : 'trend-down';
    $arrow = $up ? '&#8593;' : '&#8595;';
    return '<span class="'.$cls.'">'.$arrow.' '.abs($v).'% vs last month</span>';
};
$avatarColors = ['#0ea5e9','#8b5cf6','#f59e0b','#10b981','#ef4444','#6366f1'];
$cityCode = fn($c) => strtoupper(substr(preg_replace('/[^A-Za-z]/','', $c ?: ''),0,3)) ?: null;
@endphp

{{-- ── Header controls (mockup: date range + This Month) ── --}}
@php
$range = request('range');
$rangeLabel = $range === 'all' ? 'All Time' : ($range === 'year' ? 'This Year' : ($range === 'last_month' ? 'Last Month' : 'This Month'));
@endphp
<div class="d-flex justify-content-end align-items-center flex-wrap gap-2 mb-3">
    <span class="range-pill">
        <i class="bi bi-calendar3" style="color:#94a3b8;"></i>
        {{ $dateFrom ? \Carbon\Carbon::parse($dateFrom)->format('d M, Y') : 'Start' }} - {{ $dateTo ? \Carbon\Carbon::parse($dateTo)->format('d M, Y') : now()->format('d M, Y') }}
        <a href="{{ route('dashboard') }}" title="Reset" style="color:#94a3b8;"><i class="bi bi-arrow-repeat"></i></a>
    </span>
    <div class="dropdown">
        <button class="filter-btn" data-bs-toggle="dropdown">
            <i class="bi bi-funnel-fill"></i> {{ $rangeLabel }} <i class="bi bi-chevron-down" style="font-size:.6rem;"></i>
        </button>
        <ul class="dropdown-menu dropdown-menu-end" style="font-size:.76rem;border-radius:10px;">
            <li><a class="dropdown-item" href="{{ route('dashboard') }}">This Month</a></li>
            <li><a class="dropdown-item" href="{{ route('dashboard') }}?range=last_month&date_from={{ now()->subMonthNoOverflow()->startOfMonth()->format('Y-m-d') }}&date_to={{ now()->subMonthNoOverflow()->endOfMonth()->format('Y-m-d') }}">Last Month</a></li>
            <li><a class="dropdown-item" href="{{ route('dashboard') }}?range=year&date_from={{ now()->startOfYear()->format('Y-m-d') }}&date_to={{ now()->format('Y-m-d') }}">This Year</a></li>
            <li><a class="dropdown-item" href="{{ route('dashboard') }}?range=all">All Time</a></li>
        </ul>
    </div>
</div>

{{-- ── KPI cards ── --}}
<div class="row g-3 mb-3">
    @foreach([
        ['bi-currency-dollar','Total Revenue',    $fmt($revenueStats['total_invoiced']), $trends['revenue'],    false, 'revenue',    '#ff8300'],
        ['bi-truck',          'Total Shipments',  number_format($opsStats['total_orders']), $trends['shipments'], false, 'shipments',  '#ff8300'],
        ['bi-people-fill',    'Active Customers', number_format($crmStats['total_customers']), $trends['customers'], false, 'customers', '#ff8300'],
        ['bi-receipt',        'Outstanding',      $fmt($revenueStats['outstanding']), $trends['outstanding'], true,  'outstanding','#ef4444'],
        ['bi-hourglass-split','Pending Orders',   number_format($shipStatus['pending']), $trends['pending'],   true,  'pending',    '#ef4444'],
        ['bi-graph-up-arrow', 'Profit',           $fmt($totalProfit), $trends['profit'],     false, 'profit',     '#16a34a'],
    ] as [$icon,$label,$value,$trend,$invert,$sparkKey,$sparkColor])
    <div class="col-6 col-md-4 col-xxl-2">
        <div class="kpi2-card">
            <div class="d-flex align-items-center gap-2 mb-2">
                <div class="kpi2-icon"><i class="bi {{ $icon }}"></i></div>
                <div class="kpi2-label">{{ $label }}</div>
            </div>
            <div class="kpi2-value">{{ $value }}</div>
            <div class="d-flex align-items-end justify-content-between gap-1 mt-1">
                <div>{!! $trendTag($trend, $invert) !!}</div>
                <canvas class="spark" data-key="{{ $sparkKey }}" data-color="{{ $sparkColor }}" width="70" height="30" style="width:70px;height:30px;flex-shrink:0;"></canvas>
            </div>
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
                    <div style="font-size:1.2rem;font-weight:800;color:#0f172a;margin-top:4px;">
                        {{ $fmt(array_sum($revDaily)) }}
                        <span style="margin-left:6px;">{!! $trendTag($trends['revenue']) !!}</span>
                    </div>
                </div>
                <span class="pill-select">{{ $rangeLabel }} <i class="bi bi-chevron-down" style="font-size:.55rem;"></i></span>
            </div>
            <div class="panel-body"><canvas id="revChart" height="150"></canvas></div>
        </div>
    </div>
    <div class="col-12 col-md-6 col-xl-3">
        <div class="panel">
            <div class="panel-head">
                <div class="panel-title">Shipments Status</div>
                <span class="pill-select">{{ $rangeLabel }} <i class="bi bi-chevron-down" style="font-size:.55rem;"></i></span>
            </div>
            <div class="panel-body d-flex align-items-center gap-3 flex-wrap">
                <div style="position:relative;width:130px;flex-shrink:0;margin:0 auto;">
                    <canvas id="statusChart"></canvas>
                    <div style="position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;pointer-events:none;">
                        <div style="font-size:1.2rem;font-weight:800;color:#0f172a;">{{ array_sum($shipStatus) }}</div>
                        <div style="font-size:.62rem;color:#94a3b8;font-weight:600;">Total</div>
                    </div>
                </div>
                @php
                $stTotal = max(1, array_sum($shipStatus));
                $stMeta = [
                    'delivered' => ['Delivered','#10b981'], 'transit' => ['In Transit','#f59e0b'],
                    'pending' => ['Pending','#ff8300'], 'delayed' => ['Delayed','#ef4444'],
                ];
                @endphp
                <div style="flex:1;min-width:130px;">
                    @foreach($stMeta as $k => [$lbl,$clr])
                    <div class="d-flex justify-content-between align-items-center" style="padding:4px 0;font-size:.72rem;">
                        <span><span style="display:inline-block;width:9px;height:9px;border-radius:3px;background:{{ $clr }};margin-right:6px;"></span>{{ $lbl }}</span>
                        <span style="font-weight:700;color:#0f172a;">{{ $shipStatus[$k] }} <span style="color:#94a3b8;font-weight:500;">({{ round($shipStatus[$k]/$stTotal*100,1) }}%)</span></span>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-6 col-xl-4">
        <div class="panel">
            <div class="panel-head">
                <div class="panel-title">Top Performing Services</div>
                <span class="pill-select">{{ $rangeLabel }} <i class="bi bi-chevron-down" style="font-size:.55rem;"></i></span>
            </div>
            <div class="panel-body">
                @php
                $svcList = [
                    ['bi-airplane-fill','Air Freight',       $services['air']['total'] ?? ($airStats['invoiced'] ?? 0),  $services['air']['growth'] ?? 0],
                    ['bi-water',        'Sea Freight',       $services['sea']['total'] ?? ($seaKpis['invoiced'] ?? 0),   $services['sea']['growth'] ?? 0],
                    ['bi-shield-check', 'Customs Clearance', $services['customs']['total'] ?? 0,     $services['customs']['growth'] ?? 0],
                    ['bi-box-seam',     'Warehousing',       $services['warehousing']['total'] ?? 0, $services['warehousing']['growth'] ?? 0],
                ];
                $svcMax = max(1, max(array_column($svcList, 2)));
                @endphp
                @foreach($svcList as [$icon,$name,$amt,$growth])
                <div style="padding:8px 0;border-bottom:1px solid #f8fafc;">
                    <div class="d-flex align-items-center gap-2">
                        <div class="serv-icon"><i class="bi {{ $icon }}"></i></div>
                        <span style="font-size:.78rem;font-weight:700;color:#0f172a;flex:1;">{{ $name }}</span>
                        <span style="font-size:.78rem;font-weight:800;color:#0f172a;">{{ $fmt($amt) }}</span>
                        <span class="{{ $growth >= 0 ? 'trend-up' : 'trend-down' }}">{{ $growth >= 0 ? '&#8593;' : '&#8595;' }} {{ abs($growth) }}%</span>
                    </div>
                    <div class="serv-bar"><div style="width:{{ round($amt/$svcMax*100) }}%;"></div></div>
                </div>
                @endforeach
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
                            <th style="padding:6px 4px;font-weight:700;">Tracking No.</th>
                            <th style="padding:6px 4px;font-weight:700;">Route</th>
                            <th style="padding:6px 4px;font-weight:700;">Status</th>
                            <th style="padding:6px 4px;font-weight:700;">ETA</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($recentOrders->take(6) as $o)
                        @php
                        $org = $cityCode($o->origin_city) ?? 'CHN';
                        $dst = $cityCode($o->destination_city) ?? ($o->branch?->code ? strtoupper(substr($o->branch->code,0,3)) : 'KHI');
                        $eta = $o->eta_date ?? $o->delivery_date;
                        if (!$eta && $o->created_at) $eta = $o->created_at->copy()->addDays($o->shipment_type === 'sea' ? 30 : 7);
                        $isDelivered = ($o->shipment_type==='sea' ? $o->sea_status : $o->status) === 'delivered';
                        @endphp
                        <tr style="border-top:1px solid #f8fafc;">
                            <td style="padding:8px 4px;">
                                <i class="bi {{ $o->shipment_type==='sea' ? 'bi-water' : 'bi-airplane-fill' }} me-1" style="color:#ff8300;font-size:.7rem;"></i>
                                <span style="font-weight:700;color:#0f172a;">{{ $o->speedaf_tracking_number ?? $o->order_number ?? ('#'.$o->id) }}</span>
                            </td>
                            <td style="padding:8px 4px;color:#475569;font-weight:600;">{{ $org }} <i class="bi bi-arrow-right" style="font-size:.6rem;color:#94a3b8;"></i> {{ $dst }}</td>
                            <td style="padding:8px 4px;">{!! $pillFor($o->shipment_type==='sea' ? ($o->sea_status ?? 'pending') : ($o->status ?? 'pending')) !!}</td>
                            <td style="padding:8px 4px;color:#94a3b8;">{{ $isDelivered ? '&#10003; Done' : ($eta ? \Carbon\Carbon::parse($eta)->format('d M') : '—') }}</td>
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
                @php $g = $custGrowth[$tc->customer_id] ?? 0; @endphp
                <div class="list-row">
                    <div class="avatar-sq" style="background:{{ $avatarColors[$i % count($avatarColors)] }};">
                        {{ strtoupper(substr($tc->customer?->name ?? 'NA', 0, 2)) }}
                    </div>
                    <div style="flex:1;min-width:0;">
                        <div style="font-size:.75rem;font-weight:700;color:#0f172a;" class="text-truncate">{{ $tc->customer?->name ?? 'Unknown' }}</div>
                        <div style="font-size:.68rem;font-weight:800;color:#475569;">{{ $fmt($tc->total) }}</div>
                    </div>
                    <span class="{{ $g >= 0 ? 'trend-up' : 'trend-down' }}">{{ $g >= 0 ? '&#8593;' : '&#8595;' }} {{ abs($g) }}%</span>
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
                <a href="#" class="panel-link">View All</a>
            </div>
            <div class="panel-body">
                @php
                $actIcon = function($action) {
                    $a = strtolower($action ?? '');
                    if (str_contains($a,'payment')) return ['#10b981','bi-cash-stack'];
                    if (str_contains($a,'invoice')) return ['#0ea5e9','bi-receipt'];
                    if (str_contains($a,'order') || str_contains($a,'shipment')) return ['#ff8300','bi-truck'];
                    if (str_contains($a,'complaint') || str_contains($a,'ticket')) return ['#8b5cf6','bi-headset'];
                    if (str_contains($a,'customer') || str_contains($a,'inquiry') || str_contains($a,'lead')) return ['#6366f1','bi-person-plus-fill'];
                    return ['#94a3b8','bi-activity'];
                };
                @endphp
                @forelse($recentActivities as $act)
                @php [$clr,$icn] = $actIcon($act->action); @endphp
                <div class="notif-row">
                    <div class="notif-icon" style="background:{{ $clr }};"><i class="bi {{ $icn }}"></i></div>
                    <div style="min-width:0;">
                        <div class="notif-title">{{ ucwords(str_replace('_',' ', $act->action)) }}</div>
                        <div class="notif-sub">by {{ $act->user_name ?? 'System' }}</div>
                    </div>
                    <span class="notif-time">{{ $act->created_at?->diffForHumans(null, true) }} ago</span>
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
            <div class="panel-body d-flex gap-3 flex-wrap">
                <div style="flex:1.3;min-width:180px;">
                    @php
                    $steps = [
                        ['Inquiries', $funnel['inquiries'], 100],
                        ['Quotations', $funnel['quotations'], 84],
                        ['Negotiations', $funnel['negotiations'], 68],
                        ['Won Deals', $funnel['won'], 52],
                    ];
                    @endphp
                    @foreach($steps as [$lbl,$val,$w])
                    <div class="funnel-step" style="width:{{ $w }}%;">
                        <span>{{ $lbl }}</span><span>{{ number_format($val) }}</span>
                    </div>
                    @endforeach
                </div>
                <div style="flex:1;min-width:120px;">
                    <div style="font-size:.72rem;color:#64748b;font-weight:600;">Conversion Rate</div>
                    <div style="font-size:1.5rem;font-weight:800;color:#0f172a;">{{ $conversionRate }}%</div>
                    <div>{!! $trendTag($trends['revenue']) !!}</div>
                    <div class="dotgrid"></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-6 col-xl-5">
        <div class="panel">
            <div class="panel-head">
                <div class="panel-title">Monthly Revenue Comparison</div>
                <span class="pill-select">This Year <i class="bi bi-chevron-down" style="font-size:.55rem;"></i></span>
            </div>
            <div class="panel-body"><canvas id="monthlyChart" height="170"></canvas></div>
        </div>
    </div>
    <div class="col-12 col-xl-3">
        <div class="panel">
            <div class="panel-head">
                <div class="panel-title">Notifications</div>
                <a href="{{ route('notifications.index') }}" class="panel-link">Mark all as read</a>
            </div>
            <div class="panel-body">
                @if($delayedCount > 0)
                <div class="notif-row">
                    <div class="notif-icon" style="background:#ef4444;"><i class="bi bi-exclamation-triangle-fill"></i></div>
                    <div style="min-width:0;">
                        <div class="notif-title">{{ $delayedCount }} shipment{{ $delayedCount>1?'s are':' is' }} delayed</div>
                        <div class="notif-sub">Check and take necessary action</div>
                    </div>
                    <span class="notif-time">now</span>
                </div>
                @endif
                @if(($revenueStats['outstanding'] ?? 0) > 0)
                <div class="notif-row">
                    <div class="notif-icon" style="background:#f59e0b;"><i class="bi bi-receipt"></i></div>
                    <div style="min-width:0;">
                        <div class="notif-title">Invoices are overdue</div>
                        <div class="notif-sub">Total amount: {{ $fmt($revenueStats['outstanding']) }}</div>
                    </div>
                    <span class="notif-time">now</span>
                </div>
                @endif
                @if($openTickets > 0)
                <div class="notif-row">
                    <div class="notif-icon" style="background:#8b5cf6;"><i class="bi bi-headset"></i></div>
                    <div style="min-width:0;">
                        <div class="notif-title">{{ $openTickets }} open ticket{{ $openTickets>1?'s':'' }}</div>
                        <div class="notif-sub">Support tickets need attention</div>
                    </div>
                    <span class="notif-time">now</span>
                </div>
                @endif
                @if($todayFollowUps->count() > 0)
                <div class="notif-row">
                    <div class="notif-icon" style="background:#10b981;"><i class="bi bi-telephone-fill"></i></div>
                    <div style="min-width:0;">
                        <div class="notif-title">{{ $todayFollowUps->count() }} follow-up{{ $todayFollowUps->count()>1?'s':'' }} due today</div>
                        <div class="notif-sub">Inquiries waiting for follow-up</div>
                    </div>
                    <span class="notif-time">today</span>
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
const sparks    = {!! json_encode($sparks) !!};

// KPI mini sparklines
document.querySelectorAll('canvas.spark').forEach(cv => {
    const data = sparks[cv.dataset.key] || [];
    if (!data.length) return;
    new Chart(cv, {
        type:'line',
        data:{ labels:data.map((_,i)=>i), datasets:[{ data:data, borderColor:cv.dataset.color, borderWidth:1.6, pointRadius:0, tension:.45, fill:false }] },
        options:{ plugins:{legend:{display:false},tooltip:{enabled:false}}, scales:{x:{display:false},y:{display:false}}, responsive:false, maintainAspectRatio:false, animation:false }
    });
});

// Revenue area chart
const revCtx = document.getElementById('revChart');
if (revCtx) {
    const g = revCtx.getContext('2d').createLinearGradient(0,0,0,180);
    g.addColorStop(0,'rgba(255,131,0,.30)'); g.addColorStop(1,'rgba(255,131,0,0)');
    new Chart(revCtx, {
        type:'line',
        data:{ labels:revLabels, datasets:[{ data:revData, borderColor:'#ff8300', backgroundColor:g, fill:true, tension:.4, pointRadius:2.5, pointBackgroundColor:'#ff8300', borderWidth:2 }] },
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
        options:{ plugins:{legend:{position:'top',align:'start',labels:{boxWidth:10,font:{size:10},color:'#64748b'}}}, scales:{ x:{grid:{display:false},ticks:{font:{size:9},color:'#94a3b8'}}, y:{grid:{color:'#f8fafc'},ticks:{font:{size:9},color:'#94a3b8',callback:v=>v>=1e6?(v/1e6)+'M':v>=1e3?(v/1e3)+'K':v}} }, maintainAspectRatio:true, responsive:true }
    });
}
</script>
@endpush
