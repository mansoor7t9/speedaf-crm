@extends('layouts.app')
@section('title', 'Sea Costing Workspace')
@section('content')

<style>
.ws-filter { font-size:.74rem;font-weight:600;color:#475569;background:#fff;border:1px solid #e2e8f0;border-radius:9px;padding:7px 10px; }
.ws-status-pill { font-size:.64rem;font-weight:700;padding:3px 10px;border-radius:20px;white-space:nowrap; }
.ws-prepared-by { background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:6px 10px;font-size:.7rem;color:#166534; }
</style>

<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
    <div>
        <h1 class="page-title mb-0"><i class="bi bi-clipboard-data-fill me-2" style="color:#8b5cf6;"></i>Sea Costing Workspace</h1>
        <p class="page-subtitle mb-0">Costing Team — review submitted queries and prepare rates</p>
    </div>
    @if($myQueue > 0)
    <span style="background:#fff7ed;color:#c2410c;font-size:.78rem;font-weight:700;padding:8px 16px;border-radius:9px;"><i class="bi bi-person-check-fill me-1"></i>{{ $myQueue }} query(s) assigned to you</span>
    @endif
</div>

<form method="GET" class="card mb-3" style="border-radius:14px;padding:14px 16px;">
    <div class="d-flex gap-2 flex-wrap align-items-center">
        <input type="text" name="search" class="ws-filter" style="flex:1;min-width:200px;" placeholder="Search Query ID or Customer..." value="{{ request('search') }}">
        <select name="branch_id" class="ws-filter">
            <option value="">All Sites</option>
            @foreach($branches as $b)
            <option value="{{ $b->id }}" {{ request('branch_id')==$b->id?'selected':'' }}>{{ $b->name }}</option>
            @endforeach
        </select>
        <select name="status" class="ws-filter">
            <option value="">Needs Costing (Default)</option>
            @foreach(\App\Models\SeaCostingQuery::$statusLabels as $sv=>$sl)
            <option value="{{ $sv }}" {{ request('status')===$sv?'selected':'' }}>{{ $sl }}</option>
            @endforeach
        </select>
        <input type="date" name="date_from" class="ws-filter" value="{{ request('date_from') }}" title="From date">
        <input type="date" name="date_to" class="ws-filter" value="{{ request('date_to') }}" title="To date">
        <button class="btn btn-sm" style="background:#8b5cf6;color:#fff;border-radius:9px;font-weight:700;font-size:.74rem;"><i class="bi bi-funnel me-1"></i>Filter</button>
        <a href="{{ route('sea-costing.workspace') }}" class="btn btn-sm" style="background:#f1f5f9;color:#475569;border-radius:9px;font-weight:700;font-size:.74rem;">Reset</a>
        <a href="{{ route('sea-costing.workspace', array_merge(request()->all(), ['show_all'=>1])) }}" class="btn btn-sm ms-auto" style="background:#fff;border:1px solid #e2e8f0;color:#475569;border-radius:9px;font-weight:700;font-size:.74rem;">Show All Statuses</a>
    </div>
</form>

<div class="card" style="border-radius:14px;overflow:hidden;">
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead>
                <tr style="font-size:.62rem;color:#94a3b8;text-transform:uppercase;background:#f8fafc;">
                    <th class="px-3 py-2">Query ID</th><th>Site</th><th>Customer</th><th>Route</th><th>Sales Person</th><th>Status</th><th>Costing Prepared By</th><th>Submitted</th><th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($queries as $q)
                <tr style="font-size:.8rem;">
                    <td class="px-3 py-2 fw-700">{{ $q->query_id }}</td>
                    <td style="color:#64748b;">{{ $q->branch?->name ?? '—' }}</td>
                    <td>{{ $q->customer_name }}</td>
                    <td style="color:#64748b;">{{ $q->origin_city }} → {{ $q->destination_city }}</td>
                    <td>{{ $q->salesPerson?->name ?? '—' }}</td>
                    <td><span class="ws-status-pill" style="background:{{ $q->status_color }}1a;color:{{ $q->status_color }};">{{ $q->status_label }}</span></td>
                    <td>
                        @if($q->costingCompletedBy)
                        <span class="ws-prepared-by"><i class="bi bi-check-circle-fill me-1"></i>{{ $q->costingCompletedBy->name }} &middot; {{ $q->costing_completed_at?->format('d M, h:i A') }}</span>
                        @else
                        <span style="color:#cbd5e1;font-size:.74rem;">—</span>
                        @endif
                    </td>
                    <td style="color:#94a3b8;">{{ $q->created_at->format('d M Y') }}</td>
                    <td><a href="{{ route('sea-costing.show', $q) }}" class="btn btn-sm btn-outline-secondary" style="border-radius:8px;"><i class="bi bi-arrow-right"></i></a></td>
                </tr>
                @empty
                <tr><td colspan="9" class="text-center py-5" style="color:#94a3b8;">No queries match these filters</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($queries->hasPages())<div class="p-2">{{ $queries->links() }}</div>@endif
</div>

@endsection
