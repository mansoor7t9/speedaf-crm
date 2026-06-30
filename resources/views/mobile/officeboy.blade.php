@extends('mobile.layout')
@section('title','My Expenses')
@section('topbar-title','My Expenses')
@section('topbar-sub', $user->name)
@section('content')

{{-- Balance Card --}}
<div style="background:linear-gradient(135deg,#ff8300,#ffb347);border-radius:16px;padding:18px;color:#fff;margin-bottom:14px;box-shadow:0 6px 20px rgba(255,131,0,.3);">
    <div style="font-size:.65rem;font-weight:700;opacity:.8;text-transform:uppercase;letter-spacing:.8px;">Cash in Hand</div>
    <div style="font-size:2.4rem;font-weight:800;line-height:1;margin-top:4px;">PKR {{ number_format($stats['balance']) }}</div>
    <div style="display:flex;gap:16px;margin-top:12px;padding-top:12px;border-top:1px solid rgba(255,255,255,.2);">
        <div style="flex:1;">
            <div style="font-size:.6rem;opacity:.75;text-transform:uppercase;">Received</div>
            <div style="font-size:1rem;font-weight:800;">PKR {{ number_format($stats['advances']) }}</div>
        </div>
        <div style="flex:1;">
            <div style="font-size:.6rem;opacity:.75;text-transform:uppercase;">Spent</div>
            <div style="font-size:1rem;font-weight:800;">PKR {{ number_format($stats['spent']) }}</div>
        </div>
    </div>
</div>

{{-- Quick Stats --}}
<div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:14px;">
    <div style="background:#fff;border-radius:14px;padding:14px;box-shadow:0 2px 8px rgba(0,0,0,.06);">
        <div style="font-size:.6rem;font-weight:700;color:#94a3b8;text-transform:uppercase;">Today</div>
        <div style="font-size:1.2rem;font-weight:800;color:#0f172a;margin-top:3px;">PKR {{ number_format($stats['today']) }}</div>
    </div>
    <div style="background:#fff;border-radius:14px;padding:14px;box-shadow:0 2px 8px rgba(0,0,0,.06);">
        <div style="font-size:.6rem;font-weight:700;color:#94a3b8;text-transform:uppercase;">This Month</div>
        <div style="font-size:1.2rem;font-weight:800;color:#0f172a;margin-top:3px;">PKR {{ number_format($stats['this_month']) }}</div>
    </div>
</div>

@if($stats['pending'] > 0)
<div style="background:#fffbeb;border:1.5px solid #fde68a;border-radius:12px;padding:12px 14px;margin-bottom:14px;display:flex;align-items:center;gap:10px;">
    <i class="bi bi-hourglass-split" style="color:#d97706;font-size:1.1rem;"></i>
    <div>
        <div style="font-size:.78rem;font-weight:700;color:#92400e;">PKR {{ number_format($stats['pending']) }} Pending Approval</div>
        <div style="font-size:.68rem;color:#b45309;">Waiting for admin to approve</div>
    </div>
</div>
@endif

{{-- Add Expense Button --}}
<a href="{{ route('expenses.create') }}" style="background:#ff8300;color:#fff;border-radius:12px;padding:14px;text-decoration:none;display:flex;align-items:center;justify-content:center;gap:8px;font-weight:700;font-size:.88rem;box-shadow:0 4px 14px rgba(255,131,0,.3);margin-bottom:16px;">
    <i class="bi bi-plus-circle-fill" style="font-size:1.2rem;"></i>Add New Expense
</a>

{{-- Recent Expenses --}}
<div style="background:#fff;border-radius:14px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,.06);">
    <div style="padding:12px 16px;border-bottom:1px solid #f8fafc;">
        <span style="font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:1px;">Recent Expenses</span>
    </div>
    @forelse($recentExpenses as $exp)
    <div style="display:flex;align-items:center;gap:10px;padding:12px 16px;border-bottom:1px solid #f8fafc;">
        <div style="width:36px;height:36px;border-radius:10px;background:{{ $exp->type==='office_expense'?'rgba(239,68,68,.1)':'rgba(139,92,246,.1)' }};display:flex;align-items:center;justify-content:center;flex-shrink:0;">
            <i class="bi {{ $exp->type==='office_expense'?'bi-building':'bi-person-fill' }}" style="color:{{ $exp->type==='office_expense'?'#ef4444':'#8b5cf6' }};font-size:.9rem;"></i>
        </div>
        <div style="flex:1;min-width:0;">
            <div style="font-weight:700;font-size:.82rem;color:#0f172a;">
                {{ $exp->type==='office_expense' ? (\App\Models\Expense::$officeCategories[$exp->category] ?? $exp->category) : 'Worker Payment' }}
            </div>
            <div style="font-size:.7rem;color:#94a3b8;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $exp->description ?: $exp->expense_date->format('d M Y') }}</div>
        </div>
        <div style="text-align:right;flex-shrink:0;">
            <div style="font-weight:800;font-size:.85rem;color:#0f172a;">PKR {{ number_format($exp->amount) }}</div>
            @if($exp->status === 'pending')
            <span style="font-size:.6rem;font-weight:700;padding:1px 6px;border-radius:4px;background:#fef3c7;color:#d97706;">Pending</span>
            @elseif($exp->status === 'approved')
            <span style="font-size:.6rem;font-weight:700;padding:1px 6px;border-radius:4px;background:#d1fae5;color:#10b981;">Approved</span>
            @else
            <span style="font-size:.6rem;font-weight:700;padding:1px 6px;border-radius:4px;background:#fee2e2;color:#ef4444;">Rejected</span>
            @endif
        </div>
    </div>
    @empty
    <div style="padding:32px;text-align:center;color:#94a3b8;font-size:.85rem;">
        <i class="bi bi-receipt" style="font-size:2rem;display:block;margin-bottom:8px;color:#e2e8f0;"></i>
        No expenses recorded yet
    </div>
    @endforelse
</div>

@endsection
