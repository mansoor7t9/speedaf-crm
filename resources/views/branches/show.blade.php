@extends('layouts.app')
@section('title', $branch->name)
@section('content')

<div class="page-header">
    <div>
        <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
            <h1 class="page-title mb-0">{{ $branch->name }}</h1>
            @if($branch->type === 'finance')
            <span style="font-size:.65rem;font-weight:700;padding:3px 9px;border-radius:5px;background:rgba(16,185,129,.12);color:#10b981;"><i class="bi bi-cash-coin me-1"></i>FINANCE</span>
            @elseif($branch->type === 'customer_service')
            <span style="font-size:.65rem;font-weight:700;padding:3px 9px;border-radius:5px;background:rgba(14,165,233,.12);color:#0ea5e9;"><i class="bi bi-headset me-1"></i>CUSTOMER SERVICE</span>
            @endif
            @if($branch->ownership_type === 'franchise')
            <span style="font-size:.65rem;font-weight:700;padding:3px 9px;border-radius:5px;background:rgba(139,92,246,.12);color:#8b5cf6;"><i class="bi bi-award-fill me-1"></i>FRANCHISE</span>
            @endif
        </div>
        <p class="page-subtitle">
            {{ $branch->city }}, {{ $branch->country->name }}
            @if($branch->manager_name) &nbsp;·&nbsp; Managed by {{ $branch->manager_name }} @endif
        </p>
    </div>
    <div class="d-flex gap-2">
        <div class="dropdown">
            <button class="btn btn-outline-secondary btn-sm dropdown-toggle" data-bs-toggle="dropdown">
                <i class="bi bi-download me-1"></i>Export Site Report
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="{{ route('branches.export.pdf', $branch) }}"><i class="bi bi-file-pdf me-2" style="color:#ef4444;"></i>PDF Report</a></li>
                <li><a class="dropdown-item" href="{{ route('branches.export.excel', $branch) }}"><i class="bi bi-file-excel me-2" style="color:#10b981;"></i>Excel / CSV</a></li>
            </ul>
        </div>
        @if(auth()->user()->isHQ())
        <a href="{{ route('branches.edit', $branch) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-pencil-square me-1"></i>Edit</a>
        @endif
        <a href="{{ route('branches.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a>
    </div>
</div>

@if($branch->address)
<div class="card mb-3" style="border-radius:12px;padding:12px 20px;">
    <div style="font-size:.65rem;color:#94a3b8;font-weight:700;text-transform:uppercase;">Address</div>
    <div style="font-size:.85rem;color:#334155;">{{ $branch->address }}</div>
</div>
@endif

{{-- Date Filter --}}
<div class="card mb-3" style="border-radius:12px;padding:12px 20px;">
    <form method="GET" class="d-flex flex-wrap gap-2 align-items-end">
        <div>
            <label style="font-size:.68rem;color:#94a3b8;font-weight:700;text-transform:uppercase;display:block;margin-bottom:3px;">From Date</label>
            <input type="date" name="date_from" class="form-control form-control-sm" value="{{ $dateFrom }}" style="font-size:.8rem;">
        </div>
        <div>
            <label style="font-size:.68rem;color:#94a3b8;font-weight:700;text-transform:uppercase;display:block;margin-bottom:3px;">To Date</label>
            <input type="date" name="date_to" class="form-control form-control-sm" value="{{ $dateTo }}" style="font-size:.8rem;">
        </div>
        <button type="submit" class="btn btn-crm btn-sm">Filter</button>
        @if($dateFrom || $dateTo)
        <a href="{{ route('branches.show', $branch) }}" class="btn btn-outline-secondary btn-sm">Clear</a>
        @endif
    </form>
</div>

@if($branch->type !== 'customer_service')
{{-- Overall Stats --}}
<div class="row g-3 mb-3">
    <div class="col-6 col-md-3">
        <div class="card" style="border-radius:14px;padding:16px;">
            <div style="font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;">Total Orders</div>
            <div style="font-size:1.5rem;font-weight:800;color:#ff8300;margin-top:4px;">{{ $stats['total_orders'] }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card" style="border-radius:14px;padding:16px;">
            <div style="font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;">Total Revenue</div>
            <div style="font-size:1.25rem;font-weight:800;color:#0f172a;margin-top:4px;">Rs. {{ number_format($stats['total_revenue']) }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card" style="border-radius:14px;padding:16px;">
            <div style="font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;">Total Expenses</div>
            <div style="font-size:1.25rem;font-weight:800;color:#ef4444;margin-top:4px;">Rs. {{ number_format($stats['total_expenses']) }}</div>
        </div>
    </div>
    <div class="card-net col-6 col-md-3">
        <div class="card" style="border-radius:14px;padding:16px;background:{{ $stats['net_profit']>=0?'#f0fdf4':'#fef2f2' }};border:1px solid {{ $stats['net_profit']>=0?'#bbf7d0':'#fecaca' }};">
            <div style="font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;">Net Profit</div>
            <div style="font-size:1.25rem;font-weight:800;color:{{ $stats['net_profit']>=0?'#10b981':'#ef4444' }};margin-top:4px;">Rs. {{ number_format($stats['net_profit']) }}</div>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-md-3">
        <div class="card" style="border-radius:14px;padding:16px;">
            <div style="font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;">Customers</div>
            <div style="font-size:1.4rem;font-weight:800;color:#6366f1;margin-top:4px;">{{ $stats['customers'] }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card" style="border-radius:14px;padding:16px;">
            <div style="font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;">Staff</div>
            <div style="font-size:1.4rem;font-weight:800;color:#0ea5e9;margin-top:4px;">{{ $stats['employees'] }}</div>
        </div>
    </div>
</div>
@endif

@if($branch->type !== 'customer_service')
{{-- Air / Sea Split Stats --}}
<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card" style="border-radius:14px;padding:16px;border-left:4px solid #ff8300;">
            <div style="display:flex;align-items:center;gap:8px;margin-bottom:10px;">
                <i class="bi bi-airplane-fill" style="color:#ff8300;font-size:1.1rem;"></i>
                <span style="font-weight:700;font-size:.9rem;color:#0f172a;">Air Cargo</span>
            </div>
            <div style="display:flex;gap:20px;flex-wrap:wrap;">
                <div>
                    <div style="font-size:1.2rem;font-weight:800;color:#0f172a;">{{ $stats['air_orders'] }}</div>
                    <div style="font-size:.62rem;color:#94a3b8;font-weight:600;text-transform:uppercase;">Orders</div>
                </div>
                <div>
                    <div style="font-size:1.2rem;font-weight:800;color:#0f172a;">Rs. {{ number_format($stats['air_revenue']) }}</div>
                    <div style="font-size:.62rem;color:#94a3b8;font-weight:600;text-transform:uppercase;">Revenue</div>
                </div>
                <div>
                    @php $airNet = $stats['air_profit'] - $stats['air_loss']; @endphp
                    <div style="font-size:1.2rem;font-weight:800;color:{{ $airNet>=0?'#10b981':'#ef4444' }};">Rs. {{ number_format($airNet) }}</div>
                    <div style="font-size:.62rem;color:#94a3b8;font-weight:600;text-transform:uppercase;">Profit</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card" style="border-radius:14px;padding:16px;border-left:4px solid #0ea5e9;">
            <div style="display:flex;align-items:center;gap:8px;margin-bottom:10px;">
                <i class="bi bi-water" style="color:#0ea5e9;font-size:1.1rem;"></i>
                <span style="font-weight:700;font-size:.9rem;color:#0f172a;">Sea Cargo</span>
            </div>
            <div style="display:flex;gap:20px;flex-wrap:wrap;">
                <div>
                    <div style="font-size:1.2rem;font-weight:800;color:#0f172a;">{{ $stats['sea_orders'] }}</div>
                    <div style="font-size:.62rem;color:#94a3b8;font-weight:600;text-transform:uppercase;">Orders</div>
                </div>
                <div>
                    <div style="font-size:1.2rem;font-weight:800;color:#0f172a;">Rs. {{ number_format($stats['sea_revenue']) }}</div>
                    <div style="font-size:.62rem;color:#94a3b8;font-weight:600;text-transform:uppercase;">Revenue</div>
                </div>
                <div>
                    @php $seaNet = $stats['sea_profit'] - $stats['sea_loss']; @endphp
                    <div style="font-size:1.2rem;font-weight:800;color:{{ $seaNet>=0?'#10b981':'#ef4444' }};">Rs. {{ number_format($seaNet) }}</div>
                    <div style="font-size:.62rem;color:#94a3b8;font-weight:600;text-transform:uppercase;">Profit</div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
{{-- Recent Air Orders --}}
<div class="col-lg-6">
    <div class="card" style="border-radius:14px;overflow:hidden;">
        <div class="card-header py-2 px-4" style="background:#fff7ed;">
            <h6 class="mb-0 fw-600" style="font-size:.82rem;"><i class="bi bi-airplane-fill me-2" style="color:#ff8300;"></i>Recent Air Orders</h6>
        </div>
        <div class="table-responsive">
            <table class="table table-sm mb-0">
                <thead>
                    <tr style="font-size:.62rem;color:#94a3b8;text-transform:uppercase;">
                        <th class="px-3">Order #</th>
                        <th>Customer</th>
                        <th>Sales Person</th>
                        <th>China Tracking</th>
                        <th>Rate/KG</th>
                        <th class="text-end px-3">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentAirOrders as $o)
                    <tr style="font-size:.76rem;">
                        <td class="px-3 fw-600">{{ $o->order_number }}</td>
                        <td>{{ $o->customer->name ?? 'Deleted Customer' }}</td>
                        <td style="color:#64748b;">{{ $o->assignedTo->name ?? '—' }}</td>
                        <td>
                            @foreach($o->items->pluck('china_tracking_number')->filter()->take(1) as $tn)
                            <code style="font-size:.65rem;background:#fff7ed;color:#c2410c;padding:1px 5px;border-radius:3px;">{{ $tn }}</code>
                            @endforeach
                        </td>
                        <td style="color:#64748b;">Rs. {{ number_format($o->rate_per_kg,0) }}</td>
                        <td class="text-end px-3">Rs. {{ number_format($o->total_amount) }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="text-center py-4" style="color:#94a3b8;">No air orders yet</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Recent Sea Orders --}}
<div class="col-lg-6">
    <div class="card" style="border-radius:14px;overflow:hidden;">
        <div class="card-header py-2 px-4" style="background:#f0f9ff;">
            <h6 class="mb-0 fw-600" style="font-size:.82rem;"><i class="bi bi-water me-2" style="color:#0ea5e9;"></i>Recent Sea Orders</h6>
        </div>
        <div class="table-responsive">
            <table class="table table-sm mb-0">
                <thead>
                    <tr style="font-size:.62rem;color:#94a3b8;text-transform:uppercase;">
                        <th class="px-3">Order #</th>
                        <th>Customer</th>
                        <th>Sales Person</th>
                        <th>China Tracking</th>
                        <th>Rate/CBM</th>
                        <th class="text-end px-3">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentSeaOrders as $o)
                    <tr style="font-size:.76rem;">
                        <td class="px-3 fw-600">{{ $o->order_number }}</td>
                        <td>{{ $o->customer->name ?? 'Deleted Customer' }}</td>
                        <td style="color:#64748b;">{{ $o->assignedTo->name ?? '—' }}</td>
                        <td>
                            @foreach($o->items->pluck('china_tracking_number')->filter()->take(1) as $tn)
                            <code style="font-size:.65rem;background:#f0f9ff;color:#0369a1;padding:1px 5px;border-radius:3px;">{{ $tn }}</code>
                            @endforeach
                        </td>
                        <td style="color:#64748b;">Rs. {{ number_format($o->rate_per_cbm,0) }}</td>
                        <td class="text-end px-3">Rs. {{ number_format($o->total_amount) }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="text-center py-4" style="color:#94a3b8;">No sea orders yet</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@else
{{-- Customer Service Stats --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-2">
        <div class="card" style="border-radius:14px;padding:14px;text-align:center;">
            <div style="font-size:1.3rem;font-weight:800;color:#0f172a;">{{ $csStats['total'] ?? 0 }}</div>
            <div style="font-size:.62rem;color:#94a3b8;font-weight:700;text-transform:uppercase;">Total</div>
        </div>
    </div>
    @foreach(\App\Models\Complaint::$statuses as $key => $info)
    <div class="col-6 col-md-2">
        <div class="card" style="border-radius:14px;padding:14px;text-align:center;">
            <div style="font-size:1.3rem;font-weight:800;color:{{ $info['color'] }};">{{ $csStats[$key] ?? 0 }}</div>
            <div style="font-size:.62rem;color:#94a3b8;font-weight:700;text-transform:uppercase;">{{ $info['label'] }}</div>
        </div>
    </div>
    @endforeach
    <div class="col-6 col-md-2">
        <div class="card" style="border-radius:14px;padding:14px;text-align:center;">
            <div style="font-size:1.3rem;font-weight:800;color:#0ea5e9;">{{ $stats['employees'] }}</div>
            <div style="font-size:.62rem;color:#94a3b8;font-weight:700;text-transform:uppercase;">Staff</div>
        </div>
    </div>
</div>

<div class="row g-3">
<div class="col-lg-8">
{{-- Recent Complaints --}}
<div class="card mb-3" style="border-radius:14px;overflow:hidden;">
    <div class="card-header py-2 px-4" style="background:#f0f9ff;">
        <h6 class="mb-0 fw-600" style="font-size:.82rem;"><i class="bi bi-headset me-2" style="color:#0ea5e9;"></i>Recent Complaints</h6>
    </div>
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead>
                <tr style="font-size:.62rem;color:#94a3b8;text-transform:uppercase;">
                    <th class="px-3">Customer</th>
                    <th>Type</th>
                    <th>Branch</th>
                    <th>Assigned To</th>
                    <th>Status</th>
                    <th class="px-3">Date</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentComplaints as $comp)
                <tr style="font-size:.78rem;">
                    <td class="px-3 fw-600">{{ $comp->customer_name }}</td>
                    <td style="color:#64748b;">{{ $comp->complaint_type_label }}</td>
                    <td style="color:#64748b;">{{ $comp->branch->name ?? '—' }}</td>
                    <td style="color:#64748b;">{{ $comp->assignedTo->name ?? 'Unassigned' }}</td>
                    <td><span style="font-size:.65rem;font-weight:700;padding:2px 8px;border-radius:5px;background:{{ $comp->status_color }};color:#fff;">{{ $comp->status_label }}</span></td>
                    <td class="px-3" style="color:#94a3b8;">{{ $comp->created_at->format('d M Y') }}</td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center py-4" style="color:#94a3b8;">No complaints yet</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
</div>

<div class="col-lg-4">
{{-- CS Agent Leaderboard (compact) --}}
<div class="card mb-3" style="border-radius:12px;overflow:hidden;">
    <div class="card-header py-2 px-3" style="background:#fff7ed;">
        <h6 class="mb-0 fw-600" style="font-size:.76rem;"><i class="bi bi-trophy-fill me-2" style="color:#ff8300;"></i>Agent Leaderboard</h6>
    </div>
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead>
                <tr style="font-size:.58rem;color:#94a3b8;text-transform:uppercase;">
                    <th class="px-2 py-1">Agent</th>
                    <th class="text-center py-1">Total</th>
                    <th class="text-center py-1">Resolved</th>
                    <th class="text-center px-2 py-1">Pending</th>
                </tr>
            </thead>
            <tbody>
                @forelse($csLeaderboard as $row)
                <tr style="font-size:.72rem;">
                    <td class="px-2 py-1 fw-600">{{ $row['name'] }}</td>
                    <td class="text-center py-1">{{ $row['total'] }}</td>
                    <td class="text-center py-1" style="color:#10b981;font-weight:700;">{{ $row['resolved'] }}</td>
                    <td class="text-center px-2 py-1" style="color:#f59e0b;font-weight:700;">{{ $row['pending'] }}</td>
                </tr>
                @empty
                <tr><td colspan="4" class="text-center py-2" style="color:#94a3b8;font-size:.72rem;">No CS agents assigned yet</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
</div>
</div>
@endif

</div>
</div>

@if($branch->type !== 'customer_service')
{{-- Recent Expenses --}}
<div class="card mt-3" style="border-radius:14px;overflow:hidden;">
    <div class="card-header py-2 px-4" style="background:#fef2f2;">
        <h6 class="mb-0 fw-600" style="font-size:.82rem;"><i class="bi bi-receipt me-2" style="color:#ef4444;"></i>Recent Expenses</h6>
    </div>
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead>
                <tr style="font-size:.62rem;color:#94a3b8;text-transform:uppercase;">
                    <th class="px-3">Date</th>
                    <th>Category</th>
                    <th>Submitted By</th>
                    <th>Status</th>
                    <th class="text-end px-3">Amount</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentExpenses as $ex)
                <tr style="font-size:.78rem;">
                    <td class="px-3">{{ \Carbon\Carbon::parse($ex->expense_date)->format('d M Y') }}</td>
                    <td>{{ $ex->category ?? ucfirst($ex->type) }}</td>
                    <td style="color:#64748b;">{{ $ex->createdBy->name ?? '—' }}</td>
                    <td>
                        <span style="font-size:.65rem;font-weight:700;padding:2px 8px;border-radius:5px;background:{{ $ex->status==='approved'?'rgba(16,185,129,.1)':'rgba(245,158,11,.1)' }};color:{{ $ex->status==='approved'?'#10b981':'#d97706' }};">{{ ucfirst($ex->status) }}</span>
                    </td>
                    <td class="text-end px-3 fw-600" style="color:#ef4444;">Rs. {{ number_format($ex->amount) }}</td>
                </tr>
                @empty
                <tr><td colspan="5" class="text-center py-4" style="color:#94a3b8;">No expenses recorded</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endif

{{-- Employees grouped by department - column layout --}}
<div class="card mt-3" style="border-radius:14px;overflow:hidden;">
    <div class="card-header py-2 px-4" style="background:#f8fafc;">
        <h6 class="mb-0 fw-600" style="font-size:.82rem;"><i class="bi bi-people-fill me-2" style="color:#ff8300;"></i>Staff ({{ $employees->flatten()->count() }})</h6>
    </div>
    @if($employees->isEmpty())
    <div style="text-align:center;padding:20px;color:#94a3b8;font-size:.83rem;">No staff assigned</div>
    @else
    <div style="display:flex;overflow-x:auto;">
        @foreach($employees as $group => $members)
        <div style="flex:1;min-width:220px;border-right:1px solid #f1f5f9;">
            <div style="padding:10px 16px;background:#fafafa;border-bottom:1px solid #f1f5f9;">
                <span style="font-size:.68rem;font-weight:700;color:#ff8300;text-transform:uppercase;letter-spacing:.4px;">{{ $group }} ({{ $members->count() }})</span>
            </div>
            @foreach($members as $emp)
            <div style="padding:12px 16px;border-bottom:1px solid #f8fafc;">
                <div style="display:flex;align-items:center;gap:8px;">
                    <div style="width:30px;height:30px;border-radius:8px;background:linear-gradient(135deg,#ff8300,#ffb347);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                        <span style="font-size:.65rem;font-weight:800;color:#fff;">{{ strtoupper(substr($emp->name,0,2)) }}</span>
                    </div>
                    <div style="flex:1;min-width:0;">
                        <div style="font-weight:700;font-size:.8rem;color:#0f172a;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $emp->name }}</div>
                    </div>
                </div>
                <div style="font-size:.66rem;color:#94a3b8;margin-top:5px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $emp->email }}</div>
                <div style="font-size:.64rem;color:#cbd5e1;margin-top:2px;">Joined {{ $emp->joining_date ? \Carbon\Carbon::parse($emp->joining_date)->format('d M Y') : $emp->created_at->format('d M Y') }}</div>
            </div>
            @endforeach
        </div>
        @endforeach
    </div>
    @endif
</div>


@endsection
