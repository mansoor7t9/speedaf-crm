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

{{-- ── GREETING ── --}}
<div class="dash-greeting d-flex justify-content-between align-items-start">
    <div>
        <h1>{{ now()->hour < 12 ? 'Good morning' : (now()->hour < 17 ? 'Good afternoon' : 'Good evening') }}, {{ explode(' ', auth()->user()->name)[0] }}</h1>
        <p>{{ now()->format('l, d F Y') }} &nbsp;·&nbsp; {{ auth()->user()->role_label ?? 'Staff' }}</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('orders.create') }}" class="btn btn-crm btn-sm px-3">
            <i class="bi bi-plus me-1"></i>New Order
        </a>
        @if($openTickets > 0)
        <a href="{{ route('crm-tickets.index') }}" class="btn btn-sm px-3" style="background:#fff7ed;color:#c2410c;border:1px solid #fed7aa;">
            <i class="bi bi-ticket-perforated me-1"></i>{{ $openTickets }} Ticket{{ $openTickets > 1 ? 's' : '' }}
        </a>
        @endif
    </div>
</div>

{{-- DATE FILTER --}}
<div class="card mb-4">
    <div class="card-body py-3 px-4">
        <form method="GET" class="d-flex align-items-center gap-2 flex-wrap">
            <span style="font-size:.68rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:1px;">Period</span>
            <a href="{{ route('dashboard') }}?date_from={{ now()->format('Y-m-d') }}&date_to={{ now()->format('Y-m-d') }}"
               class="btn btn-sm btn-outline-secondary" style="font-size:.72rem;padding:3px 10px;border-radius:20px;">Today</a>
            <a href="{{ route('dashboard') }}?date_from={{ now()->startOfWeek()->format('Y-m-d') }}&date_to={{ now()->format('Y-m-d') }}"
               class="btn btn-sm btn-outline-secondary" style="font-size:.72rem;padding:3px 10px;border-radius:20px;">This Week</a>
            <a href="{{ route('dashboard') }}?date_from={{ now()->startOfMonth()->format('Y-m-d') }}&date_to={{ now()->format('Y-m-d') }}"
               class="btn btn-sm {{ str_contains($dateLabel,'Month') ? 'btn-primary' : 'btn-outline-secondary' }}" style="font-size:.72rem;padding:3px 10px;border-radius:20px;">This Month</a>
            <a href="{{ route('dashboard') }}?date_from={{ now()->subMonth()->startOfMonth()->format('Y-m-d') }}&date_to={{ now()->subMonth()->endOfMonth()->format('Y-m-d') }}"
               class="btn btn-sm btn-outline-secondary" style="font-size:.72rem;padding:3px 10px;border-radius:20px;">Last Month</a>
            <a href="{{ route('dashboard') }}?date_from={{ now()->startOfYear()->format('Y-m-d') }}&date_to={{ now()->format('Y-m-d') }}"
               class="btn btn-sm btn-outline-secondary" style="font-size:.72rem;padding:3px 10px;border-radius:20px;">This Year</a>
            <a href="{{ route('dashboard') }}?range=all"
               class="btn btn-sm {{ $isAllTime ? 'btn-primary' : 'btn-outline-secondary' }}" style="font-size:.72rem;padding:3px 10px;border-radius:20px;">All Time</a>
            <div style="width:1px;height:20px;background:#e2e8f0;margin:0 4px;"></div>
            <input type="date" name="date_from" value="{{ $dateFrom }}" class="form-control form-control-sm" style="width:130px;height:30px;">
            <span style="font-size:.75rem;color:#94a3b8;">to</span>
            <input type="date" name="date_to" value="{{ $dateTo }}" class="form-control form-control-sm" style="width:130px;height:30px;">
            <button type="submit" class="btn btn-crm btn-sm" style="height:30px;font-size:.72rem;padding:0 12px;">Apply</button>
            <div class="ms-auto" style="font-size:.78rem;color:#2563eb;font-weight:600;">
                <i class="bi bi-clock-history me-1"></i>{{ $dateLabel }}
            </div>
        </form>
    </div>
</div>

{{-- ── SECTION 1: OPERATIONS ── --}}
<div class="dash-section-label" style="color:#ff8300;font-weight:700;">Operations Pipeline</div>

<div class="card mb-4" style="border:none;border-radius:16px;overflow:hidden;background:linear-gradient(135deg,#ff8300 0%,#ff9d33 50%,#e67600 100%);box-shadow:0 8px 32px rgba(255,131,0,.25);">
    <div class="card-body px-4 py-4">

        {{-- Pipeline flow --}}
        <div class="d-flex align-items-center mb-4" style="overflow-x:auto;gap:0;">
            @php
            $pipeline = [
                ['bi-clock',         'Pending',   $opsStats['pending'] ?? 0,            '#94a3b8', 'pending'],
                ['bi-box-seam',      'Inbound',   $opsStats['shipment_inbound'] ?? 0,   '#ff8300', 'shipment_inbound'],
                ['bi-airplane',      'Departed',  $opsStats['flight_departed'] ?? 0,    '#6366f1', 'flight_departed'],
                ['bi-shield-check',  'Customs',   $opsStats['customs'] ?? 0,            '#f59e0b', 'customs'],
                ['bi-building',      'KHI WH',    $opsStats['khi_warehouse'] ?? 0,      '#10b981', 'khi_warehouse'],
                ['bi-cash-coin',     'Payment',   $opsStats['payment_received'] ?? $opsStats['payments'] ?? 0, '#f59e0b', 'payment_received'],
                ['bi-truck',         'TCS',       $opsStats['last_mile'] ?? 0,          '#8b5cf6', 'departed_for_tcs'],
                ['bi-check-circle',  'Delivered', $opsStats['delivered'] ?? 0,          '#10b981', 'delivered'],
            ];
            @endphp

            @foreach($pipeline as $i => [$icon, $label, $count, $color, $status])
            <a href="{{ route('orders.index') }}?status={{ $status }}" class="pipeline-step text-decoration-none" style="min-width:80px;">
                {{-- Gradient card --}}
                <div style="
                    background:{{ $count > 0 ? 'rgba(255,255,255,.18)' : 'rgba(255,255,255,.06)' }};
                    border:1.5px solid {{ $count > 0 ? 'rgba(255,255,255,.35)' : 'rgba(255,255,255,.1)' }};
                    border-radius:12px;
                    padding:12px 6px 10px;
                    transition:all .2s;
                    position:relative;
                    overflow:hidden;
                ">
                    {{-- Top accent bar --}}
                    @if($count > 0)
                    <div style="position:absolute;top:0;left:0;right:0;height:3px;background:rgba(255,255,255,.6);border-radius:12px 12px 0 0;"></div>
                    @endif
                    {{-- Icon --}}
                    <div style="
                        width:32px;height:32px;border-radius:8px;
                        background:{{ $count > 0 ? 'rgba(255,255,255,.2)' : 'rgba(255,255,255,.06)' }};
                        display:flex;align-items:center;justify-content:center;
                        margin:0 auto 8px;
                    ">
                        <i class="bi {{ $icon }}" style="font-size:.85rem;color:{{ $count > 0 ? '#fff' : 'rgba(255,255,255,.3)' }};"></i>
                    </div>
                    {{-- Count --}}
                    <div style="font-size:1.4rem;font-weight:800;color:{{ $count > 0 ? '#fff' : 'rgba(255,255,255,.3)' }};line-height:1;">{{ $count }}</div>
                    {{-- Label --}}
                    <div style="font-size:.6rem;color:rgba(255,255,255,.75);font-weight:700;text-transform:uppercase;letter-spacing:.3px;margin-top:4px;">{{ $label }}</div>
                </div>
            </a>
            @if($i < count($pipeline)-1)
            <div style="display:flex;align-items:center;flex-shrink:0;margin-bottom:10px;">
                <div style="width:14px;height:1.5px;background:rgba(255,255,255,.2);"></div>
                <i class="bi bi-chevron-right" style="font-size:.5rem;color:rgba(255,255,255,.3);"></i>
            </div>
            @endif
            @endforeach
        </div>

        {{-- KPI Cards --}}
        <div class="row g-3">
            <div class="col-6 col-md-3">
                <div class="metric-card">
                    <div class="metric-icon" style="background:#eff6ff;color:#1a56db;">
                        <i class="bi bi-box-seam-fill"></i>
                    </div>
                    <div class="metric-value">{{ $opsStats['total_orders'] ?? 0 }}</div>
                    <div class="metric-label">Total Orders</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="metric-card">
                    <div class="metric-icon" style="background:#f0fdf4;color:#10b981;">
                        <i class="bi bi-currency-rupee"></i>
                    </div>
                    <div class="metric-value" style="font-size:1.2rem;">{{ number_format($revenueStats['total_invoiced']/1000,0) }}K</div>
                    <div class="metric-label">Total Invoiced</div>
                    <div class="metric-sub">PKR {{ number_format($revenueStats['total_paid']/1000,0) }}K paid</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="metric-card">
                    <div class="metric-icon" style="background:#fef3c7;color:#d97706;">
                        <i class="bi bi-clock-history"></i>
                    </div>
                    <div class="metric-value" style="font-size:1.2rem;">{{ number_format($revenueStats['outstanding']/1000,0) }}K</div>
                    <div class="metric-label">Outstanding</div>
                    <div class="metric-sub" style="color:#ef4444;">Needs collection</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="metric-card">
                    <div class="metric-icon" style="background:#f5f3ff;color:#8b5cf6;">
                        <i class="bi bi-calendar-month"></i>
                    </div>
                    <div class="metric-value" style="font-size:1.2rem;">{{ number_format($revenueStats['period_orders']/1000,0) }}K</div>
                    <div class="metric-label">This Month</div>
                    <div class="metric-sub">{{ now()->format('F') }}</div>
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

    {{-- Follow-ups --}}
    <div class="col-lg-5">
        <div class="card h-100" style="border:1px solid #f1f5f9;border-radius:16px;">
            <div class="card-body p-0">
                <div class="px-4 py-3 border-bottom" style="border-color:#f1f5f9!important;">
                    <div style="font-size:.75rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:1px;">Today's Follow-ups</div>
                </div>
                @forelse($todayFollowUps as $inq)
                <div class="d-flex align-items-center gap-3 px-4 py-3 border-bottom" style="border-color:#f8fafc!important;">
                    <div style="width:34px;height:34px;border-radius:9px;background:linear-gradient(135deg,#1a56db,#0ea5e9);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.78rem;flex-shrink:0;">
                        {{ strtoupper(substr($inq->customer->name ?? '?',0,2)) }}
                    </div>
                    <div style="flex:1;min-width:0;">
                        <div style="font-size:.82rem;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $inq->customer->name ?? 'N/A' }}</div>
                        <div style="font-size:.7rem;color:#94a3b8;">{{ ucfirst($inq->status) }}</div>
                    </div>
                    <i class="bi bi-chevron-right" style="color:#cbd5e1;font-size:.75rem;"></i>
                </div>
                @empty
                <div class="d-flex flex-column align-items-center justify-content-center py-5" style="color:#94a3b8;">
                    <i class="bi bi-calendar-check" style="font-size:2rem;color:#d1fae5;margin-bottom:8px;"></i>
                    <div style="font-size:.8rem;font-weight:600;color:#10b981;">All caught up!</div>
                    <div style="font-size:.72rem;color:#94a3b8;">No follow-ups today</div>
                </div>
                @endforelse
                <div class="px-4 py-3">
                    <a href="{{ route('inquiries.index') }}" style="font-size:.75rem;color:#1a56db;font-weight:600;text-decoration:none;">
                        View all inquiries <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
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

{{-- ── SECTION 4: RECENT ORDERS ── --}}
<div class="d-flex align-items-center justify-content-between mb-3">
    <div class="dash-section-label mb-0">Recent Orders</div>
    <a href="{{ route('orders.index') }}" style="font-size:.75rem;color:#1a56db;font-weight:600;text-decoration:none;">
        View all <i class="bi bi-arrow-right ms-1"></i>
    </a>
</div>

<div class="card" style="border:1px solid #f1f5f9;border-radius:16px;overflow:hidden;">
    <div class="table-responsive">
        <table class="table mb-0" style="font-size:.82rem;">
            <thead>
                <tr style="background:#f8fafc;">
                    <th class="px-4 py-3" style="font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:1px;border:none;">Order</th>
                    <th class="py-3" style="font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:1px;border:none;">Customer</th>
                    <th class="py-3 d-none d-md-table-cell" style="font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:1px;border:none;">Type</th>
                    <th class="py-3" style="font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:1px;border:none;">Status</th>
                    <th class="py-3 text-end d-none d-md-table-cell" style="font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:1px;border:none;">Amount</th>
                    <th class="py-3 d-none d-md-table-cell" style="font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:1px;border:none;">Date</th>
                    <th class="py-3 pe-4" style="border:none;"></th>
                </tr>
            </thead>
            <tbody>
            @forelse($recentOrders as $order)
            <tr style="border-color:#f8fafc;">
                <td class="px-4 py-3" style="border-color:#f8fafc;">
                    <span style="font-weight:700;color:#0f172a;">{{ $order->order_number }}</span>
                </td>
                <td class="py-3" style="border-color:#f8fafc;">
                    <div style="font-weight:600;">{{ $order->customer->name }}</div>
                </td>
                <td class="py-3 d-none d-md-table-cell" style="border-color:#f8fafc;color:#64748b;">
                    {{ $order->type_icon }} {{ ucfirst($order->shipment_type) }}
                </td>
                <td class="py-3" style="border-color:#f8fafc;">
                    <span class="badge bg-{{ $order->status_color }}" style="font-size:.7rem;">{{ $order->status_label }}</span>
                </td>
                <td class="py-3 text-end d-none d-md-table-cell" style="border-color:#f8fafc;font-weight:700;color:#1a56db;">
                    PKR {{ number_format($order->total_amount) }}
                </td>
                <td class="py-3 d-none d-md-table-cell" style="border-color:#f8fafc;color:#94a3b8;font-size:.75rem;">
                    {{ $order->created_at->format('d M') }}
                </td>
                <td class="py-3 pe-4" style="border-color:#f8fafc;">
                    <a href="{{ route('orders.show',$order) }}"
                       style="font-size:.72rem;color:#1a56db;font-weight:600;text-decoration:none;white-space:nowrap;">
                        View <i class="bi bi-arrow-right ms-1" style="font-size:.65rem;"></i>
                    </a>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="7" class="text-center py-5" style="color:#94a3b8;border:none;">
                    <i class="bi bi-box-seam" style="font-size:2rem;display:block;margin-bottom:8px;color:#e2e8f0;"></i>
                    No orders yet &nbsp;·&nbsp;
                    <a href="{{ route('orders.create') }}" style="color:#1a56db;font-weight:600;">Create first order</a>
                </td>
            </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection
