@extends('layouts.app')
@section('title','Dashboard')
@section('content')

<style>
/* ── Dashboard Pro Styles ── */
.dash-greeting { margin-bottom: 28px; }
.dash-greeting h1 { font-size: 1.4rem; font-weight: 700; color: #0f172a; margin: 0; }
.dash-greeting p  { font-size: .82rem; color: #94a3b8; margin: 2px 0 0; }

/* Section labels */
.dash-section-label {
    font-size: .65rem;
    font-weight: 700;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    color: #94a3b8;
    margin-bottom: 12px;
    padding-left: 2px;
}

/* Metric cards */
.metric-card {
    background: #fff;
    border: 1px solid #f1f5f9;
    border-radius: 14px;
    padding: 18px 20px;
    transition: box-shadow .2s, transform .15s;
    cursor: default;
    height: 100%;
}
.metric-card:hover {
    box-shadow: 0 8px 24px rgba(0,0,0,.08);
    transform: translateY(-2px);
}
.metric-card .metric-icon {
    width: 40px; height: 40px;
    border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.1rem;
    margin-bottom: 14px;
}
.metric-card .metric-value {
    font-size: 1.7rem;
    font-weight: 800;
    color: #0f172a;
    line-height: 1;
    margin-bottom: 4px;
}
.metric-card .metric-label {
    font-size: .72rem;
    color: #94a3b8;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: .5px;
}
.metric-card .metric-sub {
    font-size: .72rem;
    color: #10b981;
    margin-top: 6px;
    font-weight: 600;
}

/* Pipeline steps */
.pipeline-step {
    flex: 1;
    text-align: center;
    position: relative;
    padding: 0 4px;
}
.pipeline-step .ps-count {
    font-size: 1.4rem;
    font-weight: 800;
    line-height: 1;
}
.pipeline-step .ps-label {
    font-size: .65rem;
    color: #94a3b8;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: .3px;
    margin-top: 4px;
}
.pipeline-step .ps-dot {
    width: 8px; height: 8px;
    border-radius: 50%;
    margin: 8px auto 0;
}

/* Leaderboard */
.lb-row {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 12px 20px;
    border-bottom: 1px solid #f8fafc;
    transition: background .15s;
}
.lb-row:hover { background: #fafafa; }
.lb-rank {
    font-size: 1rem;
    width: 28px;
    text-align: center;
    flex-shrink: 0;
}
.lb-avatar {
    width: 36px; height: 36px;
    border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    font-weight: 700; font-size: .85rem;
    color: #fff;
    flex-shrink: 0;
}
.lb-name { font-weight: 600; font-size: .83rem; color: #0f172a; }
.lb-role { font-size: .7rem; color: #94a3b8; }
.lb-stat { text-align: center; flex: 1; }
.lb-stat-val { font-size: .9rem; font-weight: 700; color: #0f172a; }
.lb-stat-lbl { font-size: .65rem; color: #94a3b8; text-transform: uppercase; letter-spacing: .3px; }

/* Revenue bar */
.rev-bar-wrap { background: #f1f5f9; border-radius: 4px; height: 6px; overflow: hidden; }
.rev-bar-fill { height: 100%; border-radius: 4px; background: linear-gradient(90deg, #1a56db, #0ea5e9); }

/* Alert strip */
.urgent-strip {
    background: #fff7ed;
    border: 1px solid #fed7aa;
    border-radius: 12px;
    overflow: hidden;
}
.urgent-strip-header {
    background: #ff6b35;
    padding: 10px 20px;
    font-size: .78rem;
    font-weight: 700;
    color: #fff;
    letter-spacing: .3px;
}
</style>

{{-- ── TOP BAR ── --}}
{{-- ── HEADER + DATE FILTER ── --}}
<div class="card mb-3" style="border:1px solid #f1f5f9;border-radius:12px;">
    <div class="card-body py-2 px-3">
        <div class="d-flex align-items-center gap-3 flex-wrap">
            {{-- Title --}}
            <div style="flex-shrink:0;">
                <div style="font-weight:800;font-size:1rem;color:#0f172a;">Dashboard</div>
                <div style="font-size:.7rem;color:#94a3b8;">{{ now()->format('d M Y') }}</div>
            </div>
            <div style="width:1px;height:28px;background:#e2e8f0;flex-shrink:0;"></div>
            {{-- Quick filter buttons --}}
            <form method="GET" class="d-flex align-items-center gap-2 flex-wrap flex-1">
                @foreach([
                    ['Today',     now()->format('Y-m-d'),                    now()->format('Y-m-d')],
                    ['Week',      now()->startOfWeek()->format('Y-m-d'),     now()->format('Y-m-d')],
                    ['Month',     now()->startOfMonth()->format('Y-m-d'),    now()->format('Y-m-d')],
                    ['Last Month',now()->subMonth()->startOfMonth()->format('Y-m-d'), now()->subMonth()->endOfMonth()->format('Y-m-d')],
                    ['This Year', now()->startOfYear()->format('Y-m-d'),     now()->format('Y-m-d')],
                ] as [$lbl,$from,$to])
                @php $act = request('date_from')===$from && request('date_to')===$to; @endphp
                <a href="{{ route('dashboard') }}?date_from={{ $from }}&date_to={{ $to }}"
                   style="font-size:.7rem;padding:4px 12px;border-radius:6px;text-decoration:none;font-weight:600;white-space:nowrap;
                   background:{{ $act?'#ff8300':'#f8fafc' }};color:{{ $act?'#fff':'#64748b' }};
                   border:1.5px solid {{ $act?'#ff8300':'#e2e8f0' }};">{{ $lbl }}</a>
                @endforeach
                <a href="{{ route('dashboard') }}?range=all"
                   style="font-size:.7rem;padding:4px 12px;border-radius:6px;text-decoration:none;font-weight:600;white-space:nowrap;
                   background:{{ $isAllTime?'#ff8300':'#f8fafc' }};color:{{ $isAllTime?'#fff':'#64748b' }};
                   border:1.5px solid {{ $isAllTime?'#ff8300':'#e2e8f0' }};">All</a>
                <div style="width:1px;height:20px;background:#e2e8f0;flex-shrink:0;"></div>
                <input type="date" name="date_from" value="{{ $dateFrom }}" class="form-control form-control-sm" style="width:115px;height:28px;font-size:.72rem;flex-shrink:0;">
                <span style="font-size:.7rem;color:#94a3b8;flex-shrink:0;">to</span>
                <input type="date" name="date_to" value="{{ $dateTo }}" class="form-control form-control-sm" style="width:115px;height:28px;font-size:.72rem;flex-shrink:0;">
                <button type="submit" class="btn btn-crm btn-sm" style="height:28px;font-size:.7rem;padding:0 10px;flex-shrink:0;">Apply</button>
                {{-- Active label --}}
                <span style="font-size:.72rem;color:#ff8300;font-weight:700;flex-shrink:0;">
                    <i class="bi bi-clock-history me-1"></i>{{ $dateLabel }}
                </span>
                {{-- Ticket alert --}}
                @if($openTickets > 0)
                <a href="{{ route('crm-tickets.index') }}" class="ms-auto btn btn-sm" style="background:#fff7ed;color:#c2410c;border:1px solid #fed7aa;font-size:.72rem;height:28px;display:flex;align-items:center;flex-shrink:0;">
                    <i class="bi bi-ticket-perforated me-1"></i>{{ $openTickets }} Ticket{{ $openTickets > 1 ? 's' : '' }}
                </a>
                @endif
            </form>
        </div>
    </div>
</div>

{{-- ── BY AIR PIPELINE ── --}}
<div style="font-size:.62rem;font-weight:700;color:#ff8300;text-transform:uppercase;letter-spacing:1.5px;margin-bottom:6px;display:flex;align-items:center;gap:6px;">
    <i class="bi bi-airplane-fill" style="color:#ff8300;"></i> By Air — Operations Pipeline
</div>

<div class="card mb-4" style="border:1px solid #f1f5f9;border-radius:16px;overflow:hidden;background:#fff;">
    <div class="card-body px-4 py-4">

        {{-- Pipeline Grid --}}
        <div style="display:grid;grid-template-columns:repeat(8,1fr);gap:10px;padding:8px 0 16px;">
            @php
            $pipeline = [
                ['bi-clock',        'Pending',   $opsStats['pending'] ?? 0,            '#94a3b8', 'pending'],
                ['bi-box-seam',     'Inbound',   $opsStats['shipment_inbound'] ?? 0,   '#ff8300', 'shipment_inbound'],
                ['bi-airplane',     'Departed',  $opsStats['flight_departed'] ?? 0,    '#6366f1', 'flight_departed'],
                ['bi-shield-check', 'Customs',   $opsStats['customs'] ?? 0,            '#f59e0b', 'customs'],
                ['bi-building',     'KHI WH',    $opsStats['khi_warehouse'] ?? 0,      '#10b981', 'khi_warehouse'],
                ['bi-cash-coin',    'Payment',   $opsStats['payment_received'] ?? $opsStats['payments'] ?? 0, '#f97316', 'payment_received'],
                ['bi-truck',        'TCS',       $opsStats['last_mile'] ?? 0,          '#8b5cf6', 'departed_for_tcs'],
                ['bi-check-circle', 'Delivered', $opsStats['delivered'] ?? 0,          '#059669', 'delivered'],
            ];
            @endphp
            @foreach($pipeline as [$icon,$label,$count,$color,$status])
            <a href="{{ route('orders.index') }}?status={{ $status }}" style="text-decoration:none;">
                <div style="background:{{ $count>0?$color:'#f8fafc' }};border-radius:12px;padding:14px 6px;text-align:center;box-shadow:{{ $count>0?'0 4px 12px '.$color.'40':'none' }};border:1px solid {{ $count>0?'transparent':'#f1f5f9' }};transition:all .2s;"
                     onmouseover="this.style.transform='translateY(-2px)'"
                     onmouseout="this.style.transform='none'">
                    <div style="width:34px;height:34px;border-radius:9px;background:{{ $count>0?'rgba(255,255,255,.2)':'#f1f5f9' }};display:flex;align-items:center;justify-content:center;margin:0 auto 8px;">
                        <i class="bi {{ $icon }}" style="font-size:.9rem;color:{{ $count>0?'#fff':'#cbd5e1' }};"></i>
                    </div>
                    <div style="font-size:1.5rem;font-weight:800;color:{{ $count>0?'#fff':'#cbd5e1' }};line-height:1;">{{ $count }}</div>
                    <div style="font-size:.6rem;font-weight:700;color:{{ $count>0?'rgba(255,255,255,.85)':'#cbd5e1' }};text-transform:uppercase;letter-spacing:.3px;margin-top:5px;">{{ $label }}</div>
                </div>
            </a>
            @endforeach
        </div>

        {{-- Air KPI Cards --}}
        <div class="row g-3">
            <div class="col-6 col-md-3">
                <div class="metric-card">
                    <div class="metric-icon" style="background:#fff7ed;color:#ff8300;">
                        <i class="bi bi-airplane-fill"></i>
                    </div>
                    <div class="metric-value">{{ $airStats['total'] ?? 0 }}</div>
                    <div class="metric-label">Air Orders</div>
                    <div class="metric-sub">{{ $airStats['active'] ?? 0 }} active</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="metric-card">
                    <div class="metric-icon" style="background:#f0fdf4;color:#10b981;">
                        <i class="bi bi-currency-rupee"></i>
                    </div>
                    <div class="metric-value" style="font-size:1.2rem;">{{ number_format(($airStats['invoiced']??0)/1000,0) }}K</div>
                    <div class="metric-label">Air Invoiced</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="metric-card">
                    <div class="metric-icon" style="background:#fef3c7;color:#d97706;">
                        <i class="bi bi-clock-history"></i>
                    </div>
                    <div class="metric-value" style="font-size:1.2rem;">{{ number_format(($airStats['outstanding']??0)/1000,0) }}K</div>
                    <div class="metric-label">Outstanding</div>
                    <div class="metric-sub" style="color:#ef4444;">Air unpaid</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="metric-card">
                    <div class="metric-icon" style="background:#f0fdf4;color:#10b981;">
                        <i class="bi bi-graph-up-arrow"></i>
                    </div>
                    <div class="metric-value" style="font-size:1.2rem;">{{ number_format(($airStats['profit']??0)/1000,0) }}K</div>
                    <div class="metric-label">Air Profit</div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ── BY SEA PIPELINE ── --}}
<div style="font-size:.62rem;font-weight:700;color:#0ea5e9;text-transform:uppercase;letter-spacing:1.5px;margin-bottom:6px;display:flex;align-items:center;gap:6px;">
    <i class="bi bi-water" style="color:#0ea5e9;"></i> By Sea — Operations Pipeline
</div>

<div class="card mb-4" style="border:none;border-radius:16px;overflow:hidden;background:linear-gradient(135deg,#0ea5e9 0%,#0284c7 50%,#0369a1 100%);box-shadow:0 8px 32px rgba(14,165,233,.25);">
    <div class="card-body px-4 py-4">
        {{-- Sea Pipeline Grid --}}
        <div style="display:grid;grid-template-columns:repeat(8,1fr);gap:10px;margin-bottom:16px;">
            @php
            $seaPipeline = [
                ['bi-clock',        'Pending',   $seaStats['pending']??0,    '#94a3b8', 'pending'],
                ['bi-box-seam',     'Inbound',   $seaStats['inbound']??0,    '#ff8300', 'inbound'],
                ['bi-ship',         'Loading',   $seaStats['loading']??0,    '#6366f1', 'loading'],
                ['bi-anchor',       'Arrived',   $seaStats['arrived']??0,    '#10b981', 'arrived'],
                ['bi-shield-check', 'Customs',   $seaStats['customs']??0,    '#f59e0b', 'customs'],
                ['bi-building',     'KHI WH',    $seaStats['khi_warehouse']??0,'#10b981','khi_warehouse'],
                ['bi-truck',        'Last Mile', $seaStats['last_mile']??0,  '#8b5cf6', 'last_mile'],
                ['bi-check-circle', 'Delivered', $seaStats['delivered']??0,  '#059669', 'delivered'],
            ];
            @endphp
            @foreach($seaPipeline as [$icon,$label,$count,$color,$status])
            <a href="{{ route('sea.index') }}?status={{ $status }}" style="text-decoration:none;">
                <div style="background:{{ $count>0?$color:'rgba(255,255,255,.08)' }};border-radius:12px;padding:12px 6px;text-align:center;box-shadow:{{ $count>0?'0 4px 12px rgba(0,0,0,.15)':'none' }};transition:all .2s;"
                     onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform='none'">
                    <div style="width:32px;height:32px;border-radius:9px;background:{{ $count>0?'rgba(255,255,255,.2)':'rgba(255,255,255,.06)' }};display:flex;align-items:center;justify-content:center;margin:0 auto 8px;">
                        <i class="bi {{ $icon }}" style="font-size:.85rem;color:{{ $count>0?'#fff':'rgba(255,255,255,.3)' }};"></i>
                    </div>
                    <div style="font-size:1.4rem;font-weight:800;color:{{ $count>0?'#fff':'rgba(255,255,255,.25)' }};line-height:1;">{{ $count }}</div>
                    <div style="font-size:.6rem;font-weight:700;color:{{ $count>0?'rgba(255,255,255,.85)':'rgba(255,255,255,.3)' }};text-transform:uppercase;letter-spacing:.3px;margin-top:5px;">{{ $label }}</div>
                </div>
            </a>
            @endforeach
        </div>

        {{-- Sea KPI Cards --}}
        <div class="row g-3">
            <div class="col-6 col-md-3">
                <div style="background:rgba(255,255,255,.15);border-radius:12px;padding:14px;text-align:center;">
                    <div style="font-size:1.6rem;font-weight:800;color:#fff;">{{ $seaKpis['total']??0 }}</div>
                    <div style="font-size:.68rem;color:rgba(255,255,255,.75);font-weight:600;text-transform:uppercase;margin-top:3px;">Sea Orders</div>
                    <div style="font-size:.72rem;color:rgba(255,255,255,.5);">{{ $seaKpis['active']??0 }} active</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div style="background:rgba(255,255,255,.15);border-radius:12px;padding:14px;text-align:center;">
                    <div style="font-size:1.3rem;font-weight:800;color:#fff;">{{ number_format(($seaKpis['invoiced']??0)/1000,0) }}K</div>
                    <div style="font-size:.68rem;color:rgba(255,255,255,.75);font-weight:600;text-transform:uppercase;margin-top:3px;">Sea Invoiced</div>
                    <div style="font-size:.72rem;color:rgba(255,255,255,.5);">PKR</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div style="background:rgba(255,255,255,.15);border-radius:12px;padding:14px;text-align:center;">
                    <div style="font-size:1.3rem;font-weight:800;color:#fbbf24;">{{ number_format(($seaKpis['outstanding']??0)/1000,0) }}K</div>
                    <div style="font-size:.68rem;color:rgba(255,255,255,.75);font-weight:600;text-transform:uppercase;margin-top:3px;">Outstanding</div>
                    <div style="font-size:.72rem;color:rgba(255,255,255,.5);">Sea unpaid</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div style="background:rgba(255,255,255,.15);border-radius:12px;padding:14px;text-align:center;">
                    <div style="font-size:1.3rem;font-weight:800;color:#bbf7d0;">{{ number_format(($seaKpis['profit']??0)/1000,0) }}K</div>
                    <div style="font-size:.68rem;color:rgba(255,255,255,.75);font-weight:600;text-transform:uppercase;margin-top:3px;">Sea Profit</div>
                    <div style="font-size:.72rem;color:rgba(255,255,255,.5);">PKR</div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Urgent Alert --}}
@if($urgentOrders->count() > 0)
<div class="urgent-strip mb-4">
    <div class="urgent-strip-header">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ $urgentOrders->count() }} order{{ $urgentOrders->count() > 1 ? 's' : '' }} awaiting payment collection
    </div>
    <div>
        @foreach($urgentOrders as $order)
        <div class="d-flex align-items-center gap-3 px-4 py-2 border-bottom" style="border-color:#fed7aa!important;">
            <div style="flex:1;font-size:.82rem;font-weight:600;">{{ $order->order_number }} — {{ $order->customer->name }}</div>
            <span class="badge" style="background:#fff7ed;color:#c2410c;border:1px solid #fed7aa;">{{ $order->status_label }}</span>
            <div style="font-size:.82rem;font-weight:700;color:#0f172a;">PKR {{ number_format($order->total_amount) }}</div>
            <a href="{{ route('orders.show',$order) }}" class="btn btn-sm" style="background:#ff6b35;color:#fff;font-size:.72rem;padding:3px 10px;border:none;">Collect</a>
        </div>
        @endforeach
    </div>
</div>
@endif

{{-- ── SECTION 2: CRM ── --}}
<div class="dash-section-label">CRM Performance</div>

<div class="row g-3 mb-4">
    {{-- CRM stats --}}
    <div class="col-lg-7">
        <div class="card h-100" style="border:1px solid #f1f5f9;border-radius:16px;">
            <div class="card-body px-4 py-4">
                <div class="row g-3 mb-4">
                    @foreach([
                        ['New Leads',    $crmStats['new_leads'],    '#3b82f6', 'bi-person-plus-fill'],
                        ['In Pipeline',  $crmStats['in_pipeline'],  '#f59e0b', 'bi-funnel-fill'],
                        ['Confirmed',    $crmStats['confirmed'],    '#10b981', 'bi-check-circle-fill'],
                        ['Lost',         $crmStats['lost'],         '#ef4444', 'bi-x-circle-fill'],
                        ['Customers',    $crmStats['total_customers'],'#8b5cf6','bi-people-fill'],
                        ['Open Tickets', $openTickets,              '#0ea5e9', 'bi-ticket-perforated-fill'],
                    ] as [$label,$count,$color,$icon])
                    <div class="col-4">
                        <div class="d-flex align-items-center gap-2 p-3 rounded-3" style="background:#f8fafc;">
                            <i class="bi {{ $icon }}" style="font-size:1rem;color:{{ $color }};flex-shrink:0;"></i>
                            <div>
                                <div style="font-size:1.2rem;font-weight:800;color:#0f172a;line-height:1;">{{ $count }}</div>
                                <div style="font-size:.68rem;color:#94a3b8;font-weight:600;text-transform:uppercase;letter-spacing:.3px;">{{ $label }}</div>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>

                {{-- Win rate bar --}}
                @php
                    $tot = max(1,$crmStats['new_leads']+$crmStats['in_pipeline']+$crmStats['lost']+$crmStats['confirmed']);
                    $cp = round($crmStats['confirmed']/$tot*100);
                    $pp = round($crmStats['in_pipeline']/$tot*100);
                    $lp = round($crmStats['lost']/$tot*100);
                    $np = max(0,100-$cp-$pp-$lp);
                @endphp
                <div>
                    <div class="d-flex justify-content-between mb-2" style="font-size:.75rem;">
                        <span style="color:#64748b;font-weight:600;">PIPELINE BREAKDOWN</span>
                        <span style="color:#10b981;font-weight:700;">Win Rate {{ $cp }}%</span>
                    </div>
                    <div style="height:8px;border-radius:4px;overflow:hidden;display:flex;gap:2px;">
                        <div style="width:{{ $cp }}%;background:#10b981;border-radius:4px 0 0 4px;transition:width .5s;"></div>
                        <div style="width:{{ $pp }}%;background:#f59e0b;"></div>
                        <div style="width:{{ $np }}%;background:#3b82f6;"></div>
                        <div style="width:{{ $lp }}%;background:#ef4444;border-radius:0 4px 4px 0;"></div>
                    </div>
                    <div class="d-flex gap-4 mt-2" style="font-size:.7rem;color:#94a3b8;">
                        <span><span style="color:#10b981;">●</span> Won</span>
                        <span><span style="color:#f59e0b;">●</span> Pipeline</span>
                        <span><span style="color:#3b82f6;">●</span> New</span>
                        <span><span style="color:#ef4444;">●</span> Lost</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Recent Orders --}}
    <div class="col-lg-5">
        <div class="card h-100" style="border:1px solid #f1f5f9;border-radius:16px;overflow:hidden;">
            <div style="padding:10px 16px;border-bottom:1px solid #f1f5f9;display:flex;justify-content:space-between;align-items:center;">
                <span style="font-size:.72rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:1px;">Recent Orders</span>
                <a href="{{ route('orders.index') }}" style="font-size:.72rem;color:#ff8300;font-weight:600;text-decoration:none;">View All</a>
            </div>
            @forelse($recentOrders->take(5) as $order)
            @php
            $sc=['pending'=>'#94a3b8','shipment_inbound'=>'#ff8300','clearance_in_process'=>'#0ea5e9','customs'=>'#f59e0b','khi_warehouse'=>'#10b981','payment_received'=>'#f59e0b','departed_for_tcs'=>'#8b5cf6','delivered'=>'#10b981'];
            $col=$sc[$order->status]??'#94a3b8';
            @endphp
            <a href="{{ route('orders.show', $order) }}" style="display:flex;align-items:center;gap:10px;padding:9px 14px;border-bottom:1px solid #f8fafc;text-decoration:none;transition:background .1s;" onmouseover="this.style.background='#fafafa'" onmouseout="this.style.background='transparent'">
                <div style="width:4px;height:36px;border-radius:4px;background:{{ $col }};flex-shrink:0;"></div>
                <div style="flex:1;min-width:0;">
                    <div style="font-weight:700;font-size:.78rem;color:#0f172a;">{{ $order->order_number }}</div>
                    <div style="font-size:.7rem;color:#94a3b8;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $order->customer->name }}</div>
                </div>
                <div style="text-align:right;flex-shrink:0;">
                    <span style="font-size:.65rem;font-weight:700;padding:2px 6px;border-radius:4px;background:{{ $col }};color:#fff;">{{ $order->status_label }}</span>
                    @if($order->total_amount > 0)
                    <div style="font-size:.7rem;color:#ff8300;font-weight:700;margin-top:2px;">PKR {{ number_format($order->total_amount) }}</div>
                    @endif
                </div>
            </a>
            @empty
            <div style="padding:24px;text-align:center;color:#94a3b8;font-size:.8rem;">No recent orders</div>
            @endforelse
        </div>
    </div>
</div>

{{-- ── SECTION 3: LEADERBOARD ── --}}
@if($isAdmin && count($leaderboard) > 0)
<div class="dash-section-label">Sales Leaderboard — {{ now()->format('F Y') }}</div>

<div class="card mb-4" style="border:1px solid #f1f5f9;border-radius:16px;overflow:hidden;">
    {{-- Header --}}
    <div class="px-5 py-3 border-bottom d-none d-md-flex" style="background:#f8fafc;border-color:#f1f5f9!important;">
        <div style="width:28px;flex-shrink:0;"></div>
        <div style="width:200px;font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:1px;margin-left:50px;">Person</div>
        <div style="flex:1;text-align:center;font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:1px;">Today</div>
        <div style="flex:1;text-align:center;font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:1px;">This Month</div>
        <div style="flex:1;text-align:center;font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:1px;">Delivered</div>
        <div style="flex:1;text-align:center;font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:1px;">Total</div>
        <div style="flex:1.5;text-align:right;font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:1px;padding-right:4px;">Revenue</div>
    </div>

    @php
    $avatarColors = ['#1a56db','#10b981','#f59e0b','#8b5cf6','#ef4444','#0ea5e9','#ec4899'];
    $maxRevenue = max(1, $leaderboard->max('total_revenue') ?? 1);
    @endphp

    @foreach($leaderboard as $i => $emp)
    @php $todayOrders = \App\Models\Order::where('created_by',$emp->id)->whereDate('created_at',today())->count(); @endphp
    <div class="lb-row" style="{{ $i===0 ? 'background:linear-gradient(90deg,rgba(245,158,11,.04),transparent);' : '' }}">
        <div class="lb-rank">
            @if($i===0) 🥇 @elseif($i===1) 🥈 @elseif($i===2) 🥉
            @else <span style="font-size:.78rem;color:#94a3b8;font-weight:700;">{{ $i+1 }}</span>
            @endif
        </div>
        <div class="lb-avatar" style="background:{{ $avatarColors[$i % count($avatarColors)] }};">
            {{ strtoupper(substr($emp->name,0,2)) }}
        </div>
        <div style="width:160px;min-width:120px;">
            <div class="lb-name">{{ $emp->name }}</div>
            <div class="lb-role">{{ $emp->role_label ?? ucfirst($emp->role) }}</div>
        </div>
        <div class="lb-stat">
            <div class="lb-stat-val">
                @if($todayOrders > 0)
                <span class="badge" style="background:#eff6ff;color:#1a56db;font-size:.78rem;">{{ $todayOrders }}</span>
                @else
                <span style="color:#cbd5e1;">—</span>
                @endif
            </div>
            <div class="lb-stat-lbl d-none d-md-block">Today</div>
        </div>
        <div class="lb-stat">
            <div class="lb-stat-val" style="color:#0f172a;">{{ $emp->this_month_orders }}</div>
            <div class="lb-stat-lbl d-none d-md-block">Month</div>
        </div>
        <div class="lb-stat">
            <div class="lb-stat-val">
                <span class="badge" style="background:#f0fdf4;color:#10b981;font-size:.78rem;">{{ $emp->delivered_orders }}</span>
            </div>
            <div class="lb-stat-lbl d-none d-md-block">Delivered</div>
        </div>
        <div class="lb-stat">
            <div class="lb-stat-val" style="color:#64748b;">{{ $emp->total_orders }}</div>
            <div class="lb-stat-lbl d-none d-md-block">Total</div>
        </div>
        <div style="flex:1.5;text-align:right;">
            <div style="font-size:.85rem;font-weight:700;color:#0f172a;">PKR {{ number_format(($emp->total_revenue??0)/1000,0) }}K</div>
            <div class="rev-bar-wrap mt-1" style="width:100px;margin-left:auto;">
                <div class="rev-bar-fill" style="width:{{ round(($emp->total_revenue??0)/$maxRevenue*100) }}%;"></div>
            </div>
        </div>
    </div>
    @endforeach
</div>
@endif


@endsection
