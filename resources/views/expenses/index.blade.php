@extends('layouts.app')
@section('title', 'Finance — Expenses')
@section('content')

<style>
.fin-nav { display:flex;gap:6px;overflow-x:auto;background:#fff;border:1px solid #f1f5f9;border-radius:12px;padding:6px;margin-bottom:16px; }
.fin-nav a { display:flex;align-items:center;gap:6px;padding:8px 14px;border-radius:9px;font-size:.76rem;font-weight:700;color:#64748b;text-decoration:none;white-space:nowrap; }
.fin-nav a.active { background:#ff8300;color:#fff; }
.fin-nav a:hover:not(.active) { background:#f8fafc; }

.exp-kpi { background:#fff;border:1px solid #f1f5f9;border-radius:14px;padding:14px 16px;height:100%;box-shadow:0 1px 3px rgba(0,0,0,.04); }
.exp-kpi-label { font-size:.7rem;font-weight:700;color:#64748b; }
.exp-kpi-value { font-size:1.15rem;font-weight:800;color:#0f172a;margin-top:4px;letter-spacing:-.2px; }
.exp-kpi-icon { width:34px;height:34px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:.9rem;flex-shrink:0; }

.exp-filter { font-size:.72rem;font-weight:600;color:#475569;background:#fff;border:1px solid #e2e8f0;border-radius:9px;padding:7px 10px; }

.cat-card { background:#fff;border:1px solid #f1f5f9;border-radius:12px;padding:12px 14px;height:100%; }
.cat-icon { width:32px;height:32px;border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:.8rem;flex-shrink:0; }
.cat-bar { height:5px;border-radius:3px;background:#f1f5f9;overflow:hidden;margin-top:6px; }
.cat-bar > div { height:100%;border-radius:3px; }

.exp-tabs { display:flex;gap:4px;border-bottom:1px solid #f1f5f9;padding:0 4px;overflow-x:auto; }
.exp-tab { padding:10px 14px;font-size:.76rem;font-weight:700;color:#94a3b8;text-decoration:none;border-bottom:2px solid transparent;white-space:nowrap; }
.exp-tab.active { color:#ff8300;border-color:#ff8300; }

.status-pill { font-size:.62rem;font-weight:700;padding:3px 10px;border-radius:20px;white-space:nowrap; }
.side-card { background:#fff;border:1px solid #f1f5f9;border-radius:14px;padding:16px 18px;margin-bottom:14px; }
.side-card-head { display:flex;justify-content:space-between;align-items:center;margin-bottom:10px; }
.side-card-title { font-size:.8rem;font-weight:800;color:#0f172a; }
.info-row { display:flex;justify-content:space-between;padding:6px 0;font-size:.75rem;border-bottom:1px solid #f8fafc; }
.info-row:last-child{border-bottom:none;}
.worker-row { display:flex;align-items:center;gap:10px;padding:8px 0;border-bottom:1px solid #f8fafc; }
.worker-row:last-child{border-bottom:none;}
.rank-badge { width:20px;height:20px;border-radius:6px;background:#fff7ed;color:#ff8300;font-size:.66rem;font-weight:800;display:flex;align-items:center;justify-content:center;flex-shrink:0; }
.notif-row { display:flex;gap:10px;padding:9px 0;border-bottom:1px solid #f8fafc; }
.notif-row:last-child{border-bottom:none;}
.notif-icon { width:28px;height:28px;border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:.72rem;color:#fff;flex-shrink:0; }
</style>

@php
$fmt = fn($n) => 'PKR ' . number_format((float)$n);
$trendTag = function($v) {
    if ($v == 0) return '<span style="color:#94a3b8;font-size:.66rem;font-weight:600;">— 0% vs last month</span>';
    $up = $v > 0; $cls = $up ? 'color:#16a34a' : 'color:#dc2626'; $arrow = $up ? '&#8593;' : '&#8595;';
    return '<span style="'.$cls.';font-size:.66rem;font-weight:700;">'.$arrow.' '.abs($v).'% vs last month</span>';
};
$statusColors = ['pending'=>['#fef3c7','#92400e'],'approved'=>['#d1fae5','#065f46'],'rejected'=>['#fee2e2','#991b1b']];
$waveColors = ['#0ea5e9','#ef4444','#ef4444','#f59e0b','#f59e0b','#10b981'];
$avatarColors = ['#0ea5e9','#8b5cf6','#f59e0b','#10b981','#ef4444','#6366f1'];
@endphp

{{-- Finance top nav --}}
<div class="fin-nav">
    <a href="{{ route('dashboard') }}"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a>
    <a href="{{ route('expenses.cash-flow') }}" class="{{ request()->routeIs('expenses.cash-flow') ? 'active' : '' }}"><i class="bi bi-arrow-left-right"></i> Cash Flow</a>
    <a href="{{ route('expenses.index') }}" class="{{ request()->routeIs('expenses.index') ? 'active' : '' }}"><i class="bi bi-receipt"></i> Expenses</a>
    <a href="{{ route('invoices.index') }}"><i class="bi bi-credit-card"></i> Payments</a>
    <a href="{{ route('invoices.index') }}"><i class="bi bi-file-earmark-text"></i> Invoices</a>
    <a href="{{ route('expenses.budgets') }}" class="{{ request()->routeIs('expenses.budgets') ? 'active' : '' }}"><i class="bi bi-pie-chart"></i> Budgets</a>
    <a href="{{ route('expenses.index', ['tab'=>'pending']) }}"><i class="bi bi-check2-square"></i> Approvals</a>
    <a href="{{ route('reports.index') }}"><i class="bi bi-bar-chart-fill"></i> Reports</a>
    <a href="{{ route('settings.index') }}"><i class="bi bi-gear-fill"></i> Settings</a>
</div>

<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
    <div>
        <h1 class="page-title mb-0"><i class="bi bi-wallet2 me-2" style="color:#ff8300;"></i>Finance — Expenses</h1>
        <p class="page-subtitle mb-0">Track and manage all office expenses and worker payments</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ route('expenses.advances') }}" class="btn btn-sm" style="background:#f1f5f9;color:#475569;border-radius:9px;font-weight:700;"><i class="bi bi-cash-coin me-1"></i>Cash Advances</a>
        <a href="{{ route('expenses.create') }}" class="btn btn-sm" style="background:#ff8300;color:#fff;border-radius:9px;font-weight:700;"><i class="bi bi-plus-lg me-1"></i>Add Expense</a>
    </div>
</div>

{{-- KPI row --}}
<div class="row g-3 mb-3">
    @foreach([
        ['bi-arrow-down-circle-fill','Total Cash Given', $fmt($stats['total_cash_given']), $trends['total_cash_given'], '#0ea5e9'],
        ['bi-arrow-up-circle-fill','Total Spent (Approved)', $fmt($stats['total_spent']), $trends['total_spent'], '#ef4444'],
        ['bi-wallet-fill','Remaining Balance', $fmt($stats['remaining']), $trends['remaining'], $stats['remaining']<0 ? '#ef4444' : '#16a34a'],
        ['bi-calendar-month','This Month Expenses', $fmt($stats['this_month']), $trends['this_month'], '#f59e0b'],
        ['bi-hourglass-split','Pending Approval', $fmt($stats['pending_amount']), null, '#8b5cf6'],
        ['bi-graph-up','Avg. Daily Expense', $fmt($stats['avg_daily']), $trends['avg_daily'], '#0ea5e9'],
        ['bi-receipt-cutoff','Expense Transactions', $stats['txn_count'], null, '#64748b'],
    ] as $i => [$icon,$label,$val,$trend,$clr])
    <div class="col-6 col-md-4 col-xl-3 col-xxl">
        <div class="exp-kpi">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="exp-kpi-label">{{ $label }}</div>
                    <div class="exp-kpi-value">{{ $val }}</div>
                </div>
                <div class="exp-kpi-icon" style="background:{{ $clr }}1a;color:{{ $clr }};"><i class="bi {{ $icon }}"></i></div>
            </div>
            @if($trend !== null)
                {!! $trendTag($trend) !!}
            @elseif($label === 'Pending Approval')
                <span style="font-size:.66rem;font-weight:700;color:#f59e0b;">{{ $stats['pending_count'] }} Pending</span>
            @else
                <span style="font-size:.66rem;font-weight:600;color:#94a3b8;">This month</span>
            @endif
        </div>
    </div>
    @endforeach
</div>

{{-- Filters --}}
<form method="GET" class="card mb-3" style="border-radius:14px;padding:14px 16px;">
    <input type="hidden" name="tab" value="{{ $tab }}">
    <div class="d-flex gap-2 flex-wrap align-items-center">
        <div style="position:relative;flex:1;min-width:200px;">
            <i class="bi bi-search" style="position:absolute;left:11px;top:50%;transform:translateY(-50%);color:#94a3b8;font-size:.75rem;"></i>
            <input type="text" name="search" class="exp-filter" style="width:100%;padding-left:30px;" placeholder="Search by description, category, worker..." value="{{ request('search') }}">
        </div>
        <select name="status" class="exp-filter">
            <option value="">All Status</option>
            @foreach(['pending'=>'Pending','approved'=>'Approved','rejected'=>'Rejected'] as $sv=>$sl)
            <option value="{{ $sv }}" {{ request('status')===$sv?'selected':'' }}>{{ $sl }}</option>
            @endforeach
        </select>
        <select name="employee_id" class="exp-filter">
            <option value="">All Workers</option>
            @foreach($employees as $emp)
            <option value="{{ $emp->id }}" {{ request('employee_id')==$emp->id?'selected':'' }}>{{ $emp->name }}</option>
            @endforeach
        </select>
        <select name="category" class="exp-filter">
            <option value="">All Categories</option>
            @foreach(\App\Models\Expense::$officeCategories as $cv=>$cl)
            <option value="{{ $cv }}" {{ request('category')===$cv?'selected':'' }}>{{ $cl }}</option>
            @endforeach
        </select>
        <input type="date" name="date_from" class="exp-filter" value="{{ request('date_from') }}">
        <input type="date" name="date_to" class="exp-filter" value="{{ request('date_to') }}">
        <button class="btn btn-sm" style="background:#ff8300;color:#fff;border-radius:9px;font-weight:700;font-size:.74rem;"><i class="bi bi-funnel me-1"></i>Filter</button>
        <a href="{{ route('expenses.index') }}" class="btn btn-sm" style="background:#f1f5f9;color:#475569;border-radius:9px;font-weight:700;font-size:.74rem;">Reset</a>
        <a href="{{ route('expenses.export', request()->query()) }}" class="btn btn-sm ms-auto" style="background:#f1f5f9;color:#475569;border-radius:9px;font-weight:700;font-size:.74rem;"><i class="bi bi-download me-1"></i>Export</a>
    </div>
</form>

<div class="row g-3">
    <div class="col-12 col-xl-9">
        {{-- Category breakdown --}}
        <div class="card mb-3" style="border-radius:14px;padding:16px 18px;">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div>
                    <div style="font-size:.88rem;font-weight:800;color:#0f172a;">Expense by Category (This Month)</div>
                    <div style="font-size:.72rem;color:#94a3b8;">Total: {{ $fmt($categoryBreakdown->sum('total')) }}</div>
                </div>
                <a href="{{ route('reports.monthly') }}" class="btn btn-sm" style="background:#f1f5f9;color:#475569;border-radius:9px;font-size:.72rem;font-weight:700;">View Full Report</a>
            </div>
            <div class="row g-2">
                @forelse($categoryBreakdown->take(6) as $cat)
                <div class="col-6 col-md-4 col-lg-2">
                    <div class="cat-card">
                        <div class="cat-icon" style="background:{{ $cat->color }}1a;color:{{ $cat->color }};"><i class="bi {{ $cat->icon }}"></i></div>
                        <div style="font-size:.7rem;font-weight:700;color:#475569;margin-top:6px;">{{ $cat->label }}</div>
                        <div style="font-size:.82rem;font-weight:800;color:#0f172a;">{{ $fmt($cat->total) }}</div>
                        <div class="cat-bar"><div style="width:{{ $cat->pct }}%;background:{{ $cat->color }};"></div></div>
                        <div style="font-size:.64rem;color:#94a3b8;margin-top:2px;">{{ $cat->pct }}%</div>
                    </div>
                </div>
                @empty
                <div class="col-12 text-center py-3" style="color:#94a3b8;font-size:.8rem;">No approved expenses this month yet</div>
                @endforelse
            </div>
        </div>

        {{-- Expenses table --}}
        <div class="card" style="border-radius:14px;overflow:hidden;">
            <div class="exp-tabs">
                @foreach([
                    'all'=>'All Expenses ('.$stats['all_count'].')',
                    'pending'=>'Pending Approval ('.$stats['pending_count'].')',
                    'approved'=>'Approved ('.$stats['approved_count'].')',
                    'rejected'=>'Rejected ('.$stats['rejected_count'].')',
                    'recurring'=>'Recurring Expenses ('.$stats['recurring_count'].')',
                ] as $tk => $tl)
                <a href="{{ route('expenses.index', array_merge(request()->except('page'), ['tab'=>$tk])) }}" class="exp-tab {{ $tab===$tk?'active':'' }}">{{ $tl }}</a>
                @endforeach
            </div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead>
                        <tr style="font-size:.62rem;color:#94a3b8;text-transform:uppercase;background:#f8fafc;">
                            <th class="px-3 py-2">Date</th><th>Category</th><th>Description</th><th>Submitted By</th><th>Worker</th><th>Status</th><th>Amount</th><th>Payment</th><th class="text-end px-3">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($expenses as $e)
                        @php [$sbg,$sfg] = $statusColors[$e->status] ?? ['#f1f5f9','#475569']; @endphp
                        <tr style="font-size:.76rem;">
                            <td class="px-3 py-2" style="color:#64748b;">{{ $e->expense_date->format('d M Y') }}</td>
                            <td><i class="bi {{ $e->category_icon }} me-1" style="color:{{ $e->category_color }};"></i>{{ $e->category_label }}</td>
                            <td style="max-width:160px;" class="text-truncate">{{ $e->description }}
                                @if($e->is_recurring)<i class="bi bi-arrow-repeat ms-1" style="color:#8b5cf6;" title="Recurring"></i>@endif
                            </td>
                            <td>{{ $e->createdBy?->name ?? '—' }}</td>
                            <td>{{ $e->employee?->name ?? '—' }}</td>
                            <td><span class="status-pill" style="background:{{ $sbg }};color:{{ $sfg }};">{{ ucfirst($e->status) }}</span></td>
                            <td class="fw-700">{{ $fmt($e->amount) }}</td>
                            <td style="color:#94a3b8;">{{ $e->payment_method_label }}</td>
                            <td class="text-end px-3">
                                <div class="d-flex gap-1 justify-content-end">
                                    @if($e->status==='pending' && auth()->user()->canViewAllData())
                                    <button onclick="approveExp({{ $e->id }})" class="btn btn-sm p-1" style="background:#d1fae5;color:#065f46;border-radius:6px;" title="Approve"><i class="bi bi-check-lg"></i></button>
                                    <button onclick="rejectExp({{ $e->id }})" class="btn btn-sm p-1" style="background:#fee2e2;color:#991b1b;border-radius:6px;" title="Reject"><i class="bi bi-x-lg"></i></button>
                                    @endif
                                    <form method="POST" action="{{ route('expenses.toggle-recurring', $e) }}" style="display:inline;">
                                        @csrf
                                        <button class="btn btn-sm p-1" style="background:#f1f5f9;color:#8b5cf6;border-radius:6px;" title="Toggle Recurring"><i class="bi bi-arrow-repeat"></i></button>
                                    </form>
                                    <a href="{{ route('expenses.edit',$e) }}" class="btn btn-sm p-1" style="background:#f1f5f9;color:#475569;border-radius:6px;" title="Edit"><i class="bi bi-pencil"></i></a>
                                    <button onclick="delExp({{ $e->id }})" class="btn btn-sm p-1" style="background:#fee2e2;color:#991b1b;border-radius:6px;" title="Delete"><i class="bi bi-trash"></i></button>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="9" class="text-center py-5" style="color:#94a3b8;">No expenses found</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-between align-items-center px-3 py-2" style="border-top:1px solid #f8fafc;font-size:.72rem;color:#94a3b8;">
                <span>Showing {{ $expenses->firstItem() ?? 0 }} to {{ $expenses->lastItem() ?? 0 }} of {{ $expenses->total() }} entries</span>
                <div class="d-flex align-items-center gap-2">
                    <form method="GET" id="perPageForm">
                        @foreach(request()->except(['per_page','page']) as $k=>$v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
                        <select name="per_page" class="exp-filter" onchange="document.getElementById('perPageForm').submit()">
                            @foreach([8,10,20,50] as $pp)<option value="{{ $pp }}" {{ $perPage==$pp?'selected':'' }}>{{ $pp }} per page</option>@endforeach
                        </select>
                    </form>
                    {{ $expenses->links() }}
                </div>
            </div>
        </div>
    </div>

    {{-- Right sidebar --}}
    <div class="col-12 col-xl-3">
        <div class="side-card">
            <div class="side-card-head"><span class="side-card-title">Expense Summary</span><span style="font-size:.66rem;color:#94a3b8;font-weight:600;">This Month</span></div>
            <div class="info-row"><span style="color:#94a3b8;">Total Cash Given</span><span class="fw-700">{{ $fmt($stats['total_cash_given']) }}</span></div>
            <div class="info-row"><span style="color:#94a3b8;">Total Spent (Approved)</span><span class="fw-700">{{ $fmt($stats['total_spent']) }}</span></div>
            <div class="info-row"><span style="color:#94a3b8;">Remaining Balance</span><span class="fw-700" style="color:{{ $stats['remaining']<0?'#ef4444':'#16a34a' }};">{{ $fmt($stats['remaining']) }}</span></div>
            <div class="info-row"><span style="color:#94a3b8;">Pending Approval</span><span class="fw-700" style="color:#f59e0b;">{{ $fmt($stats['pending_amount']) }}</span></div>
            <div class="info-row"><span style="color:#94a3b8;">Approved Transactions</span><span class="fw-700">{{ $stats['approved_count'] }}</span></div>
            <div class="info-row"><span style="color:#94a3b8;">Pending Transactions</span><span class="fw-700">{{ $stats['pending_count'] }}</span></div>
        </div>

        <div class="side-card">
            <div class="side-card-head"><span class="side-card-title">Top Spending Workers</span><span style="font-size:.66rem;color:#94a3b8;font-weight:600;">This Month</span></div>
            @forelse($topWorkers as $i => $w)
            <div class="worker-row">
                <span class="rank-badge">{{ $i+1 }}</span>
                <div style="flex:1;min-width:0;">
                    <div style="font-size:.76rem;font-weight:700;color:#0f172a;" class="text-truncate">{{ $w->employee?->name ?? 'Unknown' }}</div>
                    <div class="cat-bar" style="margin-top:3px;"><div style="width:{{ round($w->total/$workerTotal*100) }}%;background:{{ $avatarColors[$i % count($avatarColors)] }};"></div></div>
                </div>
                <div class="text-end">
                    <div style="font-size:.74rem;font-weight:800;color:#0f172a;">{{ $fmt($w->total) }}</div>
                    <div style="font-size:.62rem;color:#94a3b8;">{{ round($w->total/$workerTotal*100,1) }}%</div>
                </div>
            </div>
            @empty
            <div style="text-align:center;color:#94a3b8;font-size:.76rem;padding:12px 0;">No data yet</div>
            @endforelse
        </div>

        <div class="side-card">
            <div class="side-card-head"><span class="side-card-title">Recent Activities</span></div>
            @forelse($recentActivities as $act)
            <div class="notif-row">
                <div class="notif-icon" style="background:{{ $act['color'] }};"><i class="bi {{ $act['icon'] }}"></i></div>
                <div style="min-width:0;">
                    <div style="font-size:.74rem;font-weight:700;color:#0f172a;">{{ $act['title'] }}</div>
                    <div style="font-size:.68rem;color:#64748b;" class="text-truncate">{{ $act['sub'] }}</div>
                    <div style="font-size:.62rem;color:#94a3b8;">by {{ $act['by'] ?? 'System' }} &middot; {{ \Carbon\Carbon::parse($act['at'])->diffForHumans(null,true) }} ago</div>
                </div>
            </div>
            @empty
            <div style="text-align:center;color:#94a3b8;font-size:.76rem;padding:12px 0;">No activity yet</div>
            @endforelse
        </div>
    </div>
</div>

{{-- Reject modal --}}
<div class="modal fade" id="rejectModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content" style="border-radius:14px;">
            <div class="modal-header"><h6 class="modal-title">Reject Expense</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <label class="form-label fw-600">Reason for rejection</label>
                <textarea id="rejectReason" class="form-control" rows="3" placeholder="Explain why this expense is being rejected..."></textarea>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-sm" style="background:#ef4444;color:#fff;" onclick="confirmReject()" data-bs-dismiss="modal">Reject</button>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
function approveExp(id) {
    if (!confirm('Approve this expense?')) return;
    $.ajax({
        url: '/expenses/' + id + '/approve',
        method: 'PATCH',
        success: function() { location.reload(); },
        error: function(xhr) { alert(xhr.responseJSON?.error || 'Failed!'); }
    });
}

let rejectId = null;
function rejectExp(id) {
    rejectId = id;
    document.getElementById('rejectReason').value = '';
    new bootstrap.Modal(document.getElementById('rejectModal')).show();
}

function confirmReject() {
    $.ajax({
        url: '/expenses/' + rejectId + '/reject',
        method: 'PATCH',
        data: { reason: document.getElementById('rejectReason').value },
        success: function() { location.reload(); },
        error: function(xhr) { alert(xhr.responseJSON?.error || 'Failed!'); }
    });
}

function delExp(id) {
    if (!confirm('Delete this expense?')) return;
    $.ajax({
        url: '/expenses/' + id,
        method: 'DELETE',
        success: function() { location.reload(); },
        error: function() { alert('Failed to delete!'); }
    });
}
</script>
@endpush
