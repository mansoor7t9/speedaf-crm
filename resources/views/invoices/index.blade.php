@extends('layouts.app')
@section('title', 'Finance — Invoices')
@section('content')

<style>
.fin-nav { display:flex;gap:6px;overflow-x:auto;background:#fff;border:1px solid #f1f5f9;border-radius:12px;padding:6px;margin-bottom:16px; }
.fin-nav a { display:flex;align-items:center;gap:6px;padding:8px 14px;border-radius:9px;font-size:.76rem;font-weight:700;color:#64748b;text-decoration:none;white-space:nowrap; }
.fin-nav a.active { background:#ff8300;color:#fff; }
.fin-nav a:hover:not(.active) { background:#f8fafc; }

.inv-kpi { background:#fff;border:1px solid #f1f5f9;border-radius:14px;padding:14px 16px;height:100%;box-shadow:0 1px 3px rgba(0,0,0,.04); }
.inv-kpi-label { font-size:.7rem;font-weight:700;color:#64748b; }
.inv-kpi-value { font-size:1.1rem;font-weight:800;color:#0f172a;margin-top:4px;letter-spacing:-.2px; }
.inv-kpi-icon { width:34px;height:34px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:.9rem;flex-shrink:0; }
.inv-wave { margin-top:6px; }

.inv-filter { font-size:.72rem;font-weight:600;color:#475569;background:#fff;border:1px solid #e2e8f0;border-radius:9px;padding:7px 10px; }
.inv-tabs { display:flex;gap:4px;border-bottom:1px solid #f1f5f9;padding:0 4px;overflow-x:auto; }
.inv-tab { padding:10px 14px;font-size:.76rem;font-weight:700;color:#94a3b8;text-decoration:none;border-bottom:2px solid transparent;white-space:nowrap; }
.inv-tab.active { color:#ff8300;border-color:#ff8300; }
.status-pill { font-size:.62rem;font-weight:700;padding:3px 10px;border-radius:20px;white-space:nowrap; }

.side-card { background:#fff;border:1px solid #f1f5f9;border-radius:14px;padding:16px 18px;margin-bottom:14px; }
.side-card-head { display:flex;justify-content:space-between;align-items:center;margin-bottom:10px; }
.side-card-title { font-size:.8rem;font-weight:800;color:#0f172a; }
.cust-bar { height:4px;border-radius:3px;background:#f1f5f9;overflow:hidden;margin-top:4px; }
.cust-bar > div { height:100%;border-radius:3px;background:#ff8300; }
.notif-row { display:flex;gap:10px;padding:9px 0;border-bottom:1px solid #f8fafc; }
.notif-row:last-child{border-bottom:none;}
.notif-icon { width:28px;height:28px;border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:.72rem;color:#fff;flex-shrink:0; }

.bottom-card { background:#fff;border:1px solid #f1f5f9;border-radius:14px;padding:16px 18px;height:100%; }
.qa-btn { display:block;width:100%;text-align:center;padding:9px;border-radius:9px;font-size:.76rem;font-weight:700;border:none;margin-bottom:8px;cursor:pointer;text-decoration:none; }
</style>

@php
$fmt = fn($n) => 'PKR ' . number_format((float)$n);
$trendTag = function($v) {
    if ($v == 0) return '<span style="color:#94a3b8;font-size:.66rem;font-weight:600;">— 0% vs last month</span>';
    $up = $v > 0; $cls = $up ? 'color:#16a34a' : 'color:#dc2626'; $arrow = $up ? '&#8593;' : '&#8595;';
    return '<span style="'.$cls.';font-size:.66rem;font-weight:700;">'.$arrow.' '.abs($v).'% vs last month</span>';
};
$statusColors = ['draft'=>['#f1f5f9','#475569'],'sent'=>['#e0f2fe','#075985'],'paid'=>['#d1fae5','#065f46'],'partial'=>['#fef3c7','#92400e'],'overdue'=>['#fee2e2','#991b1b'],'cancelled'=>['#f1f5f9','#94a3b8']];
$waveColors = ['#f59e0b','#10b981','#ef4444','#f59e0b','#8b5cf6','#10b981'];
@endphp

{{-- Finance top nav --}}
<div class="fin-nav">
    <a href="{{ route('dashboard') }}"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a>
    <a href="{{ route('invoices.index') }}" class="active"><i class="bi bi-file-earmark-text"></i> Invoices</a>
    <a href="{{ route('invoices.recurring') }}" class="{{ request()->routeIs('invoices.recurring') ? 'active' : '' }}"><i class="bi bi-arrow-repeat"></i> Recurring Invoices</a>
    <a href="{{ route('credit-notes.index') }}" class="{{ request()->routeIs('credit-notes.index') ? 'active' : '' }}"><i class="bi bi-receipt-cutoff"></i> Credit Notes</a>
    <a href="{{ route('customers.index') }}"><i class="bi bi-people-fill"></i> Customers</a>
    <a href="{{ route('reports.index') }}"><i class="bi bi-bar-chart-fill"></i> Reports</a>
    <a href="{{ route('invoices.settings') }}"><i class="bi bi-gear-fill"></i> Settings</a>
</div>

<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
    <div>
        <h1 class="page-title mb-0"><i class="bi bi-file-earmark-text me-2" style="color:#ff8300;"></i>Invoices</h1>
        <p class="page-subtitle mb-0">Manage customer invoices and payments</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ route('invoices.settings') }}" class="btn btn-sm" style="background:#f1f5f9;color:#475569;border-radius:9px;font-weight:700;"><i class="bi bi-gear me-1"></i>Invoice Settings</a>
        <a href="{{ route('invoices.create') }}" class="btn btn-sm" style="background:#ff8300;color:#fff;border-radius:9px;font-weight:700;"><i class="bi bi-plus-lg me-1"></i>New Invoice</a>
    </div>
</div>

{{-- KPI row --}}
<div class="row g-3 mb-3">
    @foreach([
        ['bi-receipt','Total Invoiced', $fmt($stats['total']), $trends['total'], '#ff8300', 0],
        ['bi-check2-circle','Total Paid', $fmt($stats['paid']), $trends['paid'], '#16a34a', 1],
        ['bi-people-fill','Outstanding', $fmt($stats['outstanding']), $trends['outstanding'], '#0ea5e9', 2],
        ['bi-exclamation-triangle-fill','Overdue Invoices', $fmt($stats['overdue_amt']), $trends['overdue'], '#ef4444', 3],
        ['bi-calendar-month','This Month Invoiced', $fmt($stats['this_month']), $trends['this_month'], '#8b5cf6', 4],
        ['bi-cash-stack','This Month Paid', $fmt($stats['this_month_paid']), $trends['this_month_paid'], '#10b981', 5],
    ] as [$icon,$label,$val,$trend,$clr,$wi])
    <div class="col-6 col-md-4 col-xl-2">
        <div class="inv-kpi">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="inv-kpi-label">{{ $label }}</div>
                    <div class="inv-kpi-value">{{ $val }}</div>
                </div>
                <div class="inv-kpi-icon" style="background:{{ $clr }}1a;color:{{ $clr }};"><i class="bi {{ $icon }}"></i></div>
            </div>
            {!! $trendTag($trend) !!}
            <svg class="inv-wave" width="100%" height="22" viewBox="0 0 120 22" preserveAspectRatio="none">
                <path d="M0,14 Q15,{{ 4+$wi*2 }} 30,12 T60,10 T90,14 T120,6" fill="none" stroke="{{ $waveColors[$wi] }}" stroke-width="2"/>
            </svg>
        </div>
    </div>
    @endforeach
</div>

{{-- Tabs --}}
<div class="card" style="border-radius:14px;overflow:hidden;">
    <div class="inv-tabs">
        @foreach(['all'=>'All Invoices','draft'=>'Draft','unpaid'=>'Unpaid','partially_paid'=>'Partially Paid','paid'=>'Paid','overdue'=>'Overdue','cancelled'=>'Cancelled'] as $tk=>$tl)
        <a href="{{ route('invoices.index', array_merge(request()->except('page'), ['tab'=>$tk])) }}" class="inv-tab {{ $tab===$tk?'active':'' }}">{{ $tl }} ({{ $tabCounts[$tk] }})</a>
        @endforeach
    </div>

    {{-- Filters --}}
    <form method="GET" class="d-flex gap-2 flex-wrap align-items-center p-3" style="border-bottom:1px solid #f8fafc;">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <div style="position:relative;flex:1;min-width:180px;">
            <i class="bi bi-search" style="position:absolute;left:11px;top:50%;transform:translateY(-50%);color:#94a3b8;font-size:.75rem;"></i>
            <input type="text" name="search" class="inv-filter" style="width:100%;padding-left:30px;" placeholder="Search invoice, customer or tracking ID..." value="{{ request('search') }}">
        </div>
        <select name="status" class="inv-filter">
            <option value="">All Status</option>
            @foreach(['draft'=>'Draft','sent'=>'Sent','partial'=>'Partial','paid'=>'Paid','overdue'=>'Overdue','cancelled'=>'Cancelled'] as $sv=>$sl)
            <option value="{{ $sv }}" {{ request('status')===$sv?'selected':'' }}>{{ $sl }}</option>
            @endforeach
        </select>
        <select name="employee_id" class="inv-filter">
            <option value="">All Employees</option>
            @foreach($employees as $emp)<option value="{{ $emp->id }}" {{ request('employee_id')==$emp->id?'selected':'' }}>{{ $emp->name }}</option>@endforeach
        </select>
        <select name="service" class="inv-filter">
            <option value="">All Services</option>
            <option value="air" {{ request('service')==='air'?'selected':'' }}>Air Freight</option>
            <option value="sea" {{ request('service')==='sea'?'selected':'' }}>Sea Freight</option>
        </select>
        <select name="branch_id" class="inv-filter">
            <option value="">All Branches</option>
            @foreach($branches as $b)<option value="{{ $b->id }}" {{ request('branch_id')==$b->id?'selected':'' }}>{{ $b->name }}</option>@endforeach
        </select>
        <input type="date" name="date_from" class="inv-filter" value="{{ request('date_from') }}">
        <input type="date" name="date_to" class="inv-filter" value="{{ request('date_to') }}">
        <button class="btn btn-sm" style="background:#ff8300;color:#fff;border-radius:9px;font-weight:700;font-size:.74rem;"><i class="bi bi-funnel me-1"></i>Filter</button>
        <a href="{{ route('reports.excel') }}" class="btn btn-sm ms-auto" style="background:#f1f5f9;color:#475569;border-radius:9px;font-weight:700;font-size:.74rem;"><i class="bi bi-download me-1"></i>Export</a>
    </form>

    <div class="row g-0">
        <div class="col-12 col-xl-9">
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead>
                        <tr style="font-size:.62rem;color:#94a3b8;text-transform:uppercase;background:#f8fafc;">
                            <th class="px-3 py-2">Invoice #</th><th>Customer</th><th>Date</th><th>Due Date</th><th>Service</th><th class="text-end">Total</th><th class="text-end">Paid</th><th class="text-end">Balance</th><th>Status</th><th class="text-end px-3">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($invoices as $inv)
                        @php
                        [$sbg,$sfg] = $statusColors[$inv->status] ?? ['#f1f5f9','#475569'];
                        $overdueDays = ($inv->status==='overdue' && $inv->due_date) ? max(0, (int) now()->diffInDays($inv->due_date)) : 0;
                        @endphp
                        <tr style="font-size:.76rem;">
                            <td class="px-3 py-2">
                                <div class="fw-700">{{ $inv->invoice_number }}</div>
                                <div style="font-size:.62rem;color:#94a3b8;">{{ $inv->order?->order_number ?? '—' }}
                                    @if($inv->is_recurring)<i class="bi bi-arrow-repeat ms-1" style="color:#8b5cf6;" title="Recurring"></i>@endif
                                </div>
                            </td>
                            <td>
                                <div class="fw-600">{{ $inv->customer?->name ?? '—' }}</div>
                                <div style="font-size:.62rem;color:#94a3b8;">{{ $inv->customer?->mobile }}</div>
                            </td>
                            <td style="color:#64748b;">{{ $inv->invoice_date?->format('d M Y') }}</td>
                            <td>
                                <div style="color:#64748b;">{{ $inv->due_date?->format('d M Y') ?? '—' }}</div>
                                @if($overdueDays > 0)<div style="font-size:.62rem;color:#ef4444;font-weight:700;">{{ $overdueDays }} Days Overdue</div>@endif
                            </td>
                            <td><i class="bi {{ $inv->service_type==='sea' ? 'bi-water' : 'bi-airplane-fill' }} me-1" style="color:#ff8300;"></i>{{ $inv->service_label }}</td>
                            <td class="text-end fw-700">{{ $fmt($inv->total_amount) }}</td>
                            <td class="text-end" style="color:#16a34a;">{{ $fmt($inv->paid_amount) }}</td>
                            <td class="text-end fw-700" style="color:{{ $inv->balance_due>0?'#ef4444':'#16a34a' }};">{{ $fmt($inv->balance_due) }}</td>
                            <td><span class="status-pill" style="background:{{ $sbg }};color:{{ $sfg }};">{{ $inv->status_label }}</span></td>
                            <td class="text-end px-3">
                                <div class="d-flex gap-1 justify-content-end">
                                    <a href="{{ route('invoices.show',$inv) }}" class="btn btn-sm p-1" style="background:#e0f2fe;color:#075985;border-radius:6px;" title="View"><i class="bi bi-eye"></i></a>
                                    <a href="{{ route('invoices.pdf',$inv) }}" class="btn btn-sm p-1" style="background:#fee2e2;color:#991b1b;border-radius:6px;" title="PDF"><i class="bi bi-file-earmark-pdf"></i></a>
                                    <a href="{{ route('invoices.edit',$inv) }}" class="btn btn-sm p-1" style="background:#f1f5f9;color:#475569;border-radius:6px;" title="Edit"><i class="bi bi-pencil"></i></a>
                                    <div class="dropdown">
                                        <button class="btn btn-sm p-1" style="background:#f1f5f9;color:#475569;border-radius:6px;" data-bs-toggle="dropdown"><i class="bi bi-three-dots-vertical"></i></button>
                                        <ul class="dropdown-menu dropdown-menu-end" style="font-size:.74rem;">
                                            <li>
                                                <form method="POST" action="{{ route('invoices.toggle-recurring',$inv) }}">
                                                    @csrf<button class="dropdown-item">{{ $inv->is_recurring ? 'Unmark Recurring' : 'Mark Recurring' }}</button>
                                                </form>
                                            </li>
                                            <li>
                                                <form method="POST" action="{{ route('invoices.destroy',$inv) }}" onsubmit="return confirm('Delete this invoice?')">
                                                    @csrf @method('DELETE')<button class="dropdown-item text-danger">Delete</button>
                                                </form>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="10" class="text-center py-5" style="color:#94a3b8;">No invoices found. <a href="{{ route('invoices.create') }}">Create your first invoice</a></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-between align-items-center px-3 py-2" style="border-top:1px solid #f8fafc;font-size:.72rem;color:#94a3b8;">
                <span>Showing {{ $invoices->firstItem() ?? 0 }} to {{ $invoices->lastItem() ?? 0 }} of {{ $invoices->total() }} entries</span>
                <div class="d-flex align-items-center gap-2">
                    <form method="GET" id="perPageForm">
                        @foreach(request()->except(['per_page','page']) as $k=>$v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
                        <select name="per_page" class="inv-filter" onchange="document.getElementById('perPageForm').submit()">
                            @foreach([10,20,50,100] as $pp)<option value="{{ $pp }}" {{ $perPage==$pp?'selected':'' }}>{{ $pp }} per page</option>@endforeach
                        </select>
                    </form>
                    {{ $invoices->links() }}
                </div>
            </div>
        </div>

        {{-- Right sidebar --}}
        <div class="col-12 col-xl-3" style="padding:16px;border-left:1px solid #f8fafc;">
            <div class="side-card" style="margin-bottom:14px;">
                <div class="side-card-head"><span class="side-card-title">Invoice Overview</span><span style="font-size:.66rem;color:#94a3b8;font-weight:600;">This Month</span></div>
                @php $ovTotal = max(1, array_sum($overview)); @endphp
                <div class="d-flex align-items-center gap-3">
                    <div style="position:relative;width:100px;flex-shrink:0;">
                        <canvas id="ovChart"></canvas>
                        <div style="position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;pointer-events:none;">
                            <div style="font-size:1.05rem;font-weight:800;color:#0f172a;">{{ array_sum($overview) }}</div>
                            <div style="font-size:.58rem;color:#94a3b8;">Invoices</div>
                        </div>
                    </div>
                    <div style="flex:1;">
                        @foreach(['paid'=>['Paid','#10b981'],'partial'=>['Partially Paid','#f59e0b'],'unpaid'=>['Unpaid','#0ea5e9'],'overdue'=>['Overdue','#ef4444']] as $k=>[$lbl,$clr])
                        <div class="d-flex justify-content-between" style="font-size:.68rem;padding:2px 0;">
                            <span><span style="display:inline-block;width:7px;height:7px;border-radius:2px;background:{{ $clr }};margin-right:5px;"></span>{{ $lbl }}</span>
                            <span class="fw-700">{{ $overview[$k] }} ({{ round($overview[$k]/$ovTotal*100,1) }}%)</span>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="side-card" style="margin-bottom:14px;">
                <div class="side-card-head"><span class="side-card-title">Top Customers (By Outstanding)</span><span style="font-size:.66rem;color:#94a3b8;font-weight:600;">This Month</span></div>
                @forelse($topCustomers as $tc)
                <div class="mb-2">
                    <div class="d-flex justify-content-between" style="font-size:.76rem;">
                        <span class="fw-600 text-truncate">{{ $tc->customer?->name ?? 'Unknown' }}</span>
                        <span class="fw-700">{{ $fmt($tc->total) }}</span>
                    </div>
                    <div class="cust-bar"><div style="width:{{ round($tc->total/$topCustMax*100) }}%;"></div></div>
                </div>
                @empty
                <div style="text-align:center;color:#94a3b8;font-size:.76rem;">No outstanding balances</div>
                @endforelse
            </div>

            <div class="side-card">
                <div class="side-card-head"><span class="side-card-title">Recent Activities</span><a href="#" style="font-size:.66rem;font-weight:700;color:#ff8300;text-decoration:none;">View All</a></div>
                @forelse($recentActivities as $act)
                <div class="notif-row">
                    <div class="notif-icon" style="background:{{ $act['color'] }};"><i class="bi {{ $act['icon'] }}"></i></div>
                    <div style="min-width:0;">
                        <div style="font-size:.74rem;font-weight:700;color:#0f172a;" class="text-truncate">{{ $act['title'] }}</div>
                        <div style="font-size:.66rem;color:#64748b;" class="text-truncate">{{ $act['sub'] }}</div>
                        <div style="font-size:.6rem;color:#94a3b8;">{{ \Carbon\Carbon::parse($act['at'])->format('d M Y, h:i A') }}</div>
                    </div>
                </div>
                @empty
                <div style="text-align:center;color:#94a3b8;font-size:.76rem;">No activity yet</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

{{-- Bottom row --}}
<div class="row g-3 mt-1">
    <div class="col-12 col-md-6 col-xl-3">
        <div class="bottom-card">
            <div class="d-flex justify-content-between align-items-center mb-2"><span style="font-size:.82rem;font-weight:800;color:#0f172a;">Aging Summary</span><a href="#" style="font-size:.64rem;font-weight:700;color:#ff8300;text-decoration:none;">View Details</a></div>
            <div class="row g-2">
                @foreach($aging as $bucket => $amt)
                <div class="col-6">
                    <div style="background:#f8fafc;border-radius:9px;padding:9px;">
                        <div style="font-size:.64rem;color:#94a3b8;font-weight:600;">{{ $bucket }} Days</div>
                        <div style="font-size:.78rem;font-weight:800;color:#0f172a;">{{ $fmt($amt) }}</div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
    <div class="col-12 col-md-6 col-xl-3">
        <div class="bottom-card">
            <div style="font-size:.82rem;font-weight:800;color:#0f172a;margin-bottom:8px;">Payment Methods</div>
            <div class="d-flex align-items-center gap-3">
                <div style="position:relative;width:90px;flex-shrink:0;">
                    <canvas id="pmChart"></canvas>
                    <div style="position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;pointer-events:none;">
                        <div style="font-size:.82rem;font-weight:800;color:#0f172a;">{{ number_format($pmTotal) }}</div>
                        <div style="font-size:.55rem;color:#94a3b8;">Paid Amount</div>
                    </div>
                </div>
                <div style="flex:1;">
                    @php $pmColors = ['#0ea5e9','#8b5cf6','#10b981','#ef4444','#f59e0b']; @endphp
                    @forelse($pmRows as $i => $pm)
                    <div class="d-flex justify-content-between" style="font-size:.66rem;padding:2px 0;">
                        <span><span style="display:inline-block;width:7px;height:7px;border-radius:2px;background:{{ $pmColors[$i%5] }};margin-right:5px;"></span>{{ \App\Models\InvoicePayment::make(['payment_method'=>$pm->payment_method])->method_label }}</span>
                        <span class="fw-700">{{ round($pm->total/$pmTotal*100,1) }}%</span>
                    </div>
                    @empty
                    <div style="font-size:.7rem;color:#94a3b8;">No payments yet</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-6 col-xl-3">
        <div class="bottom-card">
            <div class="d-flex justify-content-between align-items-center mb-2"><span style="font-size:.82rem;font-weight:800;color:#0f172a;">Invoices by Service</span><a href="#" style="font-size:.64rem;font-weight:700;color:#ff8300;text-decoration:none;">View Details</a></div>
            @forelse($svcRows as $svc)
            <div class="mb-2">
                <div class="d-flex justify-content-between" style="font-size:.74rem;">
                    <span class="fw-600">{{ $svc['label'] }}</span>
                    <span style="color:#94a3b8;">{{ $svc['count'] }} ({{ round($svc['count']/$svcTotal*100,1) }}%)</span>
                </div>
                <div class="cust-bar"><div style="width:{{ round($svc['count']/$svcTotal*100) }}%;"></div></div>
            </div>
            @empty
            <div style="font-size:.76rem;color:#94a3b8;">No data yet</div>
            @endforelse
        </div>
    </div>
    <div class="col-12 col-md-6 col-xl-3">
        <div class="bottom-card">
            <div style="font-size:.82rem;font-weight:800;color:#0f172a;margin-bottom:10px;">Quick Actions</div>
            <a href="{{ route('invoices.create') }}" class="qa-btn" style="background:#fff7ed;color:#ff8300;"><i class="bi bi-plus-lg me-1"></i>New Invoice</a>
            <button type="button" class="qa-btn" style="background:#d1fae5;color:#065f46;" data-bs-toggle="modal" data-bs-target="#uploadPaymentModal"><i class="bi bi-upload me-1"></i>Upload Payment</button>
            <a href="#" class="qa-btn" style="background:#e0f2fe;color:#075985;"><i class="bi bi-send me-1"></i>Send Bulk Invoices</a>
            <a href="{{ route('reports.excel') }}" class="qa-btn" style="background:#ede9fe;color:#5b21b6;"><i class="bi bi-download me-1"></i>Download Report</a>
        </div>
    </div>
</div>

{{-- Upload payment modal --}}
<div class="modal fade" id="uploadPaymentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content" style="border-radius:14px;">
            <div class="modal-header"><h6 class="modal-title">Upload Payment</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <p style="font-size:.82rem;color:#64748b;">Select an invoice from the list to record a payment against it, then use the "Add Payment" option on the invoice detail page.</p>
                <a href="{{ route('invoices.index') }}" class="btn btn-sm" style="background:#ff8300;color:#fff;">Browse Invoices</a>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('ovChart'), {
    type: 'doughnut',
    data: { datasets: [{ data: {!! json_encode(array_values($overview)) !!}, backgroundColor: ['#10b981','#f59e0b','#0ea5e9','#ef4444'], borderWidth: 2, borderColor: '#fff' }] },
    options: { cutout: '68%', plugins: { legend: { display: false } } }
});
new Chart(document.getElementById('pmChart'), {
    type: 'doughnut',
    data: { datasets: [{ data: {!! json_encode($pmRows->pluck('total')->values()) !!}, backgroundColor: ['#0ea5e9','#8b5cf6','#10b981','#ef4444','#f59e0b'], borderWidth: 2, borderColor: '#fff' }] },
    options: { cutout: '68%', plugins: { legend: { display: false } } }
});
</script>
@endpush
