@extends('layouts.app')
@section('title','Dashboard')
@section('content')

{{-- Welcome Header --}}
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h1 style="font-size:1.5rem;font-weight:800;margin:0;">
            👋 Welcome, {{ auth()->user()->name }}
        </h1>
        <div style="font-size:.83rem;color:var(--crm-muted);">
            {{ now()->format('l, d F Y') }} •
            <span class="badge bg-{{ auth()->user()->role_color ?? 'secondary' }}">
                {{ auth()->user()->role_label ?? 'Staff' }}
            </span>
        </div>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('orders.create') }}" class="btn btn-crm btn-sm">
            <i class="bi bi-plus me-1"></i>New Order
        </a>
        <a href="{{ route('crm-tickets.create') }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-ticket-perforated me-1"></i>New Ticket
        </a>
    </div>
</div>

{{-- ═══════════════════════════
     SECTION 1: OPERATIONS
════════════════════════════ --}}
<div class="section-header mb-3">
    <div class="d-flex align-items-center gap-2">
        <div style="width:4px;height:20px;background:var(--crm-primary);border-radius:2px;"></div>
        <h5 class="mb-0 fw-700">📦 Operations Overview</h5>
    </div>
</div>

{{-- Pipeline Flow --}}
<div class="card mb-4" style="border:none;box-shadow:0 2px 16px rgba(0,0,0,.06);">
    <div class="card-body px-4 py-4">
        <div class="row g-3">
            @foreach([
                ['⏳','Pending',$opsStats['pending'],'secondary','pending'],
                ['🏭','China WH',$opsStats['china_warehouse'],'primary','china_warehouse'],
                ['✈️','In Transit',$opsStats['in_transit'],'info','in_transit'],
                ['🛃','Customs',$opsStats['customs'],'warning','customs_clearance'],
                ['🏢','Karachi WH',$opsStats['karachi_warehouse'],'success','karachi_warehouse'],
                ['🚚','Last Mile',$opsStats['last_mile'],'primary','last_mile_delivery'],
                ['✅','Delivered',$opsStats['delivered'],'success','delivered'],
            ] as [$icon,$label,$count,$color,$status])
            <div class="col-6 col-md">
                <a href="{{ route('orders.index') }}?status={{ $status }}" class="text-decoration-none">
                    <div class="text-center p-3 rounded-3 h-100"
                         style="background:{{ $count > 0 ? 'rgba(26,86,219,.06)' : '#f8fafc' }};border:1px solid {{ $count > 0 ? 'rgba(26,86,219,.15)' : '#e2e8f0' }};transition:all .2s;"
                         onmouseover="this.style.transform='translateY(-2px)'"
                         onmouseout="this.style.transform='translateY(0)'">
                        <div style="font-size:1.6rem;margin-bottom:4px;">{{ $icon }}</div>
                        <div style="font-size:1.8rem;font-weight:800;color:{{ $count > 0 ? 'var(--crm-primary)' : '#94a3b8' }};line-height:1;">{{ $count }}</div>
                        <div style="font-size:.7rem;color:var(--crm-muted);font-weight:600;margin-top:4px;text-transform:uppercase;letter-spacing:.5px;">{{ $label }}</div>
                    </div>
                </a>
            </div>
            @endforeach
        </div>

        {{-- Total + Revenue row --}}
        <div class="row g-3 mt-1">
            <div class="col-md-3">
                <div class="p-3 rounded-3" style="background:linear-gradient(135deg,var(--crm-primary),#0ea5e9);color:#fff;">
                    <div style="font-size:.72rem;opacity:.8;text-transform:uppercase;letter-spacing:.5px;">Total Orders</div>
                    <div style="font-size:1.8rem;font-weight:800;">{{ $opsStats['total_orders'] }}</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="p-3 rounded-3" style="background:linear-gradient(135deg,#10b981,#059669);color:#fff;">
                    <div style="font-size:.72rem;opacity:.8;text-transform:uppercase;letter-spacing:.5px;">Total Invoiced</div>
                    <div style="font-size:1.4rem;font-weight:800;">PKR {{ number_format($revenueStats['total_invoiced']/1000,0) }}K</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="p-3 rounded-3" style="background:linear-gradient(135deg,#f59e0b,#d97706);color:#fff;">
                    <div style="font-size:.72rem;opacity:.8;text-transform:uppercase;letter-spacing:.5px;">Outstanding</div>
                    <div style="font-size:1.4rem;font-weight:800;">PKR {{ number_format($revenueStats['outstanding']/1000,0) }}K</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="p-3 rounded-3" style="background:linear-gradient(135deg,#8b5cf6,#7c3aed);color:#fff;">
                    <div style="font-size:.72rem;opacity:.8;text-transform:uppercase;letter-spacing:.5px;">This Month</div>
                    <div style="font-size:1.4rem;font-weight:800;">PKR {{ number_format($revenueStats['this_month']/1000,0) }}K</div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Urgent Attention --}}
@if($urgentOrders->count() > 0)
<div class="card mb-4" style="border:2px solid #f59e0b;">
    <div class="card-header py-3 px-4" style="background:#fef3c7;">
        <h6 class="mb-0 fw-600" style="color:#92400e;">⚠️ Needs Attention — Payment Pending ({{ $urgentOrders->count() }})</h6>
    </div>
    <div class="card-body p-0">
        @foreach($urgentOrders as $order)
        <div class="d-flex align-items-center gap-3 px-4 py-3 border-bottom">
            <div style="flex:1;">
                <div class="fw-600" style="font-size:.83rem;">{{ $order->order_number }}</div>
                <div style="font-size:.75rem;color:var(--crm-muted);">{{ $order->customer->name }}</div>
            </div>
            <span class="badge bg-{{ $order->status_color }}">{{ $order->status_label }}</span>
            <div class="fw-600" style="color:var(--crm-primary);font-size:.83rem;">PKR {{ number_format($order->total_amount) }}</div>
            <a href="{{ route('orders.show',$order) }}" class="btn btn-sm btn-warning py-1 px-2" style="font-size:.75rem;">View</a>
        </div>
        @endforeach
    </div>
</div>
@endif

{{-- ═══════════════════════════
     SECTION 2: CRM PERFORMANCE
════════════════════════════ --}}
<div class="section-header mb-3 mt-2">
    <div class="d-flex align-items-center gap-2">
        <div style="width:4px;height:20px;background:#10b981;border-radius:2px;"></div>
        <h5 class="mb-0 fw-700">🎯 CRM Performance</h5>
    </div>
</div>

<div class="row g-3 mb-4">
    {{-- CRM Stats --}}
    <div class="col-lg-8">
        <div class="card h-100" style="border:none;box-shadow:0 2px 16px rgba(0,0,0,.06);">
            <div class="card-body px-4 py-4">
                <div class="row g-3">
                    @foreach([
                        ['🔵','New Leads',$crmStats['new_leads'],'#1a56db'],
                        ['🔄','In Pipeline',$crmStats['in_pipeline'],'#f59e0b'],
                        ['❌','Lost',$crmStats['lost'],'#ef4444'],
                        ['✅','Confirmed',$crmStats['confirmed'],'#10b981'],
                        ['👥','Customers',$crmStats['total_customers'],'#8b5cf6'],
                        ['🎫','Open Tickets',$openTickets,'#0ea5e9'],
                    ] as [$icon,$label,$count,$color])
                    <div class="col-6 col-md-4">
                        <div class="p-3 rounded-3 h-100" style="background:#f8fafc;border:1px solid #e2e8f0;">
                            <div class="d-flex align-items-center gap-3">
                                <div style="width:44px;height:44px;border-radius:12px;background:{{ $color }}20;display:flex;align-items:center;justify-content:center;font-size:1.3rem;flex-shrink:0;">
                                    {{ $icon }}
                                </div>
                                <div>
                                    <div style="font-size:1.6rem;font-weight:800;color:{{ $color }};line-height:1;">{{ $count }}</div>
                                    <div style="font-size:.72rem;color:var(--crm-muted);font-weight:600;">{{ $label }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>

                {{-- Pipeline Bar --}}
                @php
                    $total = max(1, $crmStats['new_leads'] + $crmStats['in_pipeline'] + $crmStats['lost'] + $crmStats['confirmed']);
                    $confirmedPct = round($crmStats['confirmed'] / $total * 100);
                    $pipelinePct  = round($crmStats['in_pipeline'] / $total * 100);
                    $lostPct      = round($crmStats['lost'] / $total * 100);
                    $newPct       = 100 - $confirmedPct - $pipelinePct - $lostPct;
                @endphp
                <div class="mt-4">
                    <div class="d-flex justify-content-between mb-1" style="font-size:.75rem;color:var(--crm-muted);">
                        <span>Pipeline Breakdown</span>
                        <span>Win Rate: <strong style="color:#10b981;">{{ $confirmedPct }}%</strong></span>
                    </div>
                    <div style="height:10px;border-radius:5px;overflow:hidden;display:flex;">
                        <div style="width:{{ $confirmedPct }}%;background:#10b981;" title="Confirmed"></div>
                        <div style="width:{{ $pipelinePct }}%;background:#f59e0b;" title="In Pipeline"></div>
                        <div style="width:{{ max($newPct,0) }}%;background:#1a56db;" title="New"></div>
                        <div style="width:{{ $lostPct }}%;background:#ef4444;" title="Lost"></div>
                    </div>
                    <div class="d-flex gap-3 mt-1" style="font-size:.7rem;">
                        <span style="color:#10b981;">■ Confirmed</span>
                        <span style="color:#f59e0b;">■ Pipeline</span>
                        <span style="color:#1a56db;">■ New</span>
                        <span style="color:#ef4444;">■ Lost</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Today Follow-ups --}}
    <div class="col-lg-4">
        <div class="card h-100" style="border:none;box-shadow:0 2px 16px rgba(0,0,0,.06);">
            <div class="card-header py-3 px-4">
                <h6 class="mb-0 fw-600">📅 Today's Follow-ups</h6>
            </div>
            <div class="card-body p-0">
                @forelse($todayFollowUps as $inq)
                <div class="d-flex align-items-center gap-2 px-3 py-2 border-bottom">
                    <div style="width:32px;height:32px;border-radius:8px;background:#eff6ff;color:var(--crm-primary);display:flex;align-items:center;justify-content:center;font-size:.75rem;font-weight:700;flex-shrink:0;">
                        {{ substr($inq->customer->name ?? '?',0,1) }}
                    </div>
                    <div style="flex:1;min-width:0;">
                        <div class="fw-600 text-truncate" style="font-size:.8rem;">{{ $inq->customer->name ?? 'N/A' }}</div>
                        <div style="font-size:.7rem;color:var(--crm-muted);">{{ ucfirst($inq->status) }}</div>
                    </div>
                </div>
                @empty
                <div class="text-center py-4" style="color:var(--crm-muted);font-size:.83rem;">
                    <i class="bi bi-check-circle" style="font-size:1.5rem;display:block;margin-bottom:6px;color:#10b981;"></i>
                    No follow-ups today!
                </div>
                @endforelse
                <div class="px-3 py-2">
                    <a href="{{ route('inquiries.index') }}" class="btn btn-outline-primary btn-sm w-100" style="font-size:.78rem;">View All Inquiries</a>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ═══════════════════════════
     SECTION 3: LEADERBOARD
════════════════════════════ --}}
@if($isAdmin && count($leaderboard) > 0)
<div class="section-header mb-3">
    <div class="d-flex align-items-center gap-2">
        <div style="width:4px;height:20px;background:#f59e0b;border-radius:2px;"></div>
        <h5 class="mb-0 fw-700">🏆 Sales Leaderboard — {{ now()->format('F Y') }}</h5>
    </div>
</div>

<div class="card mb-4" style="border:none;box-shadow:0 2px 16px rgba(0,0,0,.06);">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr style="background:#f8fafc;">
                        <th class="px-4 py-3" style="width:50px;">#</th>
                        <th class="py-3">Sales Person</th>
                        <th class="py-3 text-center">Today's Orders</th>
                        <th class="py-3 text-center">This Month</th>
                        <th class="py-3 text-center">Total Orders</th>
                        <th class="py-3 text-center">Delivered</th>
                        <th class="py-3 text-end pe-4">Revenue (PKR)</th>
                    </tr>
                </thead>
                <tbody>
                @foreach($leaderboard as $i => $emp)
                @php
                    $todayOrders = \App\Models\Order::where('created_by',$emp->id)->whereDate('created_at',today())->count();
                    $medals = ['🥇','🥈','🥉'];
                @endphp
                <tr style="{{ $i === 0 ? 'background:linear-gradient(90deg,rgba(245,158,11,.08),transparent);' : '' }}">
                    <td class="px-4 py-3">
                        <span style="font-size:1.2rem;">{{ $medals[$i] ?? ($i+1) }}</span>
                    </td>
                    <td class="py-3">
                        <div class="d-flex align-items-center gap-2">
                            <img src="https://ui-avatars.com/api/?name={{ urlencode($emp->name) }}&background={{ ['1a56db','10b981','f59e0b','8b5cf6','ef4444'][$i % 5] }}&color=fff&size=32"
                                 style="width:32px;height:32px;border-radius:8px;">
                            <div>
                                <div class="fw-600" style="font-size:.85rem;">{{ $emp->name }}</div>
                                <div style="font-size:.72rem;color:var(--crm-muted);">{{ $emp->role_label ?? ucfirst($emp->role) }}</div>
                            </div>
                        </div>
                    </td>
                    <td class="py-3 text-center">
                        <span class="badge {{ $todayOrders > 0 ? 'bg-primary' : 'bg-secondary' }}">{{ $todayOrders }}</span>
                    </td>
                    <td class="py-3 text-center">
                        <span class="fw-600">{{ $emp->this_month_orders }}</span>
                    </td>
                    <td class="py-3 text-center">{{ $emp->total_orders }}</td>
                    <td class="py-3 text-center">
                        <span class="badge bg-success">{{ $emp->delivered_orders }}</span>
                    </td>
                    <td class="py-3 text-end pe-4 fw-600" style="color:var(--crm-primary);">
                        {{ number_format($emp->total_revenue ?? 0) }}
                    </td>
                </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif

{{-- ═══════════════════════════
     SECTION 4: RECENT ORDERS
════════════════════════════ --}}
<div class="section-header mb-3">
    <div class="d-flex align-items-center gap-2">
        <div style="width:4px;height:20px;background:#8b5cf6;border-radius:2px;"></div>
        <h5 class="mb-0 fw-700">📋 Recent Orders</h5>
        <a href="{{ route('orders.index') }}" class="btn btn-outline-primary btn-sm ms-auto" style="font-size:.75rem;">View All</a>
    </div>
</div>

<div class="card" style="border:none;box-shadow:0 2px 16px rgba(0,0,0,.06);">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0" style="font-size:.83rem;">
                <thead>
                    <tr style="background:#f8fafc;">
                        <th class="px-4 py-3">Order #</th>
                        <th class="py-3">Customer</th>
                        <th class="py-3">Type</th>
                        <th class="py-3">Status</th>
                        <th class="py-3 text-end">Amount</th>
                        <th class="py-3">Date</th>
                        <th class="py-3"></th>
                    </tr>
                </thead>
                <tbody>
                @forelse($recentOrders as $order)
                <tr>
                    <td class="px-4 py-3 fw-600">{{ $order->order_number }}</td>
                    <td class="py-3">{{ $order->customer->name }}</td>
                    <td class="py-3">{{ $order->type_icon }} {{ ucfirst($order->shipment_type) }}</td>
                    <td class="py-3">
                        <span class="badge bg-{{ $order->status_color }}">{{ $order->status_label }}</span>
                    </td>
                    <td class="py-3 text-end fw-600" style="color:var(--crm-primary);">
                        PKR {{ number_format($order->total_amount) }}
                    </td>
                    <td class="py-3" style="color:var(--crm-muted);">{{ $order->created_at->format('d M') }}</td>
                    <td class="py-3">
                        <a href="{{ route('orders.show',$order) }}" class="btn btn-sm btn-outline-primary py-0 px-2">View</a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="text-center py-4" style="color:var(--crm-muted);">
                        No orders yet — <a href="{{ route('orders.create') }}">Create First Order</a>
                    </td>
                </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@endsection
