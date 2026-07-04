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
        <a href="{{ route('branches.edit', $branch) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-pencil-square me-1"></i>Edit</a>
        <a href="{{ route('branches.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a>
    </div>
</div>

@if($branch->address)
<div class="card mb-3" style="border-radius:12px;padding:12px 20px;">
    <div style="font-size:.65rem;color:#94a3b8;font-weight:700;text-transform:uppercase;">Address</div>
    <div style="font-size:.85rem;color:#334155;">{{ $branch->address }}</div>
</div>
@endif

{{-- Stats --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card" style="border-radius:14px;padding:16px;">
            <div style="font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;">Total Orders</div>
            <div style="font-size:1.5rem;font-weight:800;color:#ff8300;margin-top:4px;">{{ $stats['orders'] }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card" style="border-radius:14px;padding:16px;">
            <div style="font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;">Customers</div>
            <div style="font-size:1.5rem;font-weight:800;color:#6366f1;margin-top:4px;">{{ $stats['customers'] }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card" style="border-radius:14px;padding:16px;">
            <div style="font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;">Revenue</div>
            <div style="font-size:1.3rem;font-weight:800;color:#10b981;margin-top:4px;">Rs. {{ number_format($stats['revenue']) }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card" style="border-radius:14px;padding:16px;">
            <div style="font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;">Staff</div>
            <div style="font-size:1.5rem;font-weight:800;color:#0ea5e9;margin-top:4px;">{{ $stats['employees'] }}</div>
        </div>
    </div>
</div>

<div class="row g-3">
{{-- Recent Orders --}}
<div class="col-lg-7">
    <div class="card" style="border-radius:14px;overflow:hidden;">
        <div class="card-header py-2 px-4" style="background:#f8fafc;">
            <h6 class="mb-0 fw-600" style="font-size:.82rem;"><i class="bi bi-box-seam me-2" style="color:#ff8300;"></i>Recent Orders</h6>
        </div>
        <div class="table-responsive">
            <table class="table table-sm mb-0">
                <thead>
                    <tr style="font-size:.68rem;color:#94a3b8;text-transform:uppercase;">
                        <th class="px-3">Order #</th>
                        <th>Customer</th>
                        <th>Status</th>
                        <th class="text-end px-3">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentOrders as $o)
                    <tr style="font-size:.8rem;">
                        <td class="px-3 fw-600">{{ $o->order_number }}</td>
                        <td>{{ $o->customer->name ?? 'Deleted Customer' }}</td>
                        <td><span style="font-size:.68rem;padding:2px 8px;border-radius:5px;background:#fff7ed;color:#c2410c;">{{ $o->status_label ?? $o->status }}</span></td>
                        <td class="text-end px-3">Rs. {{ number_format($o->total_amount) }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="4" class="text-center py-4" style="color:#94a3b8;">No orders yet</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Employees --}}
<div class="col-lg-5">
    <div class="card" style="border-radius:14px;overflow:hidden;">
        <div class="card-header py-2 px-4" style="background:#f8fafc;">
            <h6 class="mb-0 fw-600" style="font-size:.82rem;"><i class="bi bi-people-fill me-2" style="color:#ff8300;"></i>Staff ({{ $employees->count() }})</h6>
        </div>
        <div style="padding:8px 0;">
            @forelse($employees as $emp)
            <div style="display:flex;align-items:center;gap:10px;padding:8px 20px;border-bottom:1px solid #f8fafc;">
                <div style="width:32px;height:32px;border-radius:8px;background:linear-gradient(135deg,#ff8300,#ffb347);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                    <span style="font-size:.7rem;font-weight:800;color:#fff;">{{ strtoupper(substr($emp->name,0,2)) }}</span>
                </div>
                <div style="flex:1;min-width:0;">
                    <div style="font-weight:700;font-size:.82rem;color:#0f172a;">{{ $emp->name }}</div>
                    <div style="font-size:.7rem;color:#94a3b8;">{{ ucfirst(str_replace('_',' ',$emp->role)) }}</div>
                </div>
            </div>
            @empty
            <div style="text-align:center;padding:20px;color:#94a3b8;font-size:.83rem;">No staff assigned</div>
            @endforelse
        </div>
    </div>
</div>
</div>

@endsection
