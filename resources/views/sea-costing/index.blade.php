@extends('layouts.app')
@section('title', 'Sea Costing')
@section('content')

<style>
.sc-kpi { background:#fff;border:1px solid #f1f5f9;border-radius:14px;padding:16px;height:100%; }
.sc-kpi-icon { width:36px;height:36px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:.92rem;flex-shrink:0; }
.sc-kpi-label { font-size:.74rem;font-weight:700;color:#334155; }
.sc-kpi-value { font-size:1.4rem;font-weight:800;color:#0f172a;margin-top:6px; }
.sc-filter { font-size:.74rem;font-weight:600;color:#475569;background:#fff;border:1px solid #e2e8f0;border-radius:9px;padding:7px 10px; }
.sc-status-pill { font-size:.66rem;font-weight:700;padding:3px 10px;border-radius:20px;white-space:nowrap; }
</style>

<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
    <div>
        <h1 class="page-title mb-0"><i class="bi bi-water me-2" style="color:#ff8300;"></i>By Sea Costing</h1>
        <p class="page-subtitle mb-0">Sales Query → Costing → Approval → Quotation → Shipment</p>
    </div>
    @if(auth()->user()->isSales() || auth()->user()->isAdmin())
    <button type="button" class="btn btn-sm" style="background:#ff8300;color:#fff;border-radius:9px;font-weight:700;font-size:.8rem;padding:9px 20px;" onclick="openSeaCostingModal()"><i class="bi bi-plus-lg me-1"></i>New Costing Query</button>
    @endif
</div>

<div class="row g-3 mb-3">
    @foreach([
        ['bi-hourglass-split','Pending', $stats['pending'], '#94a3b8'],
        ['bi-search','Under Review', $stats['under_review'], '#f59e0b'],
        ['bi-check-circle-fill','Completed', $stats['completed'], '#8b5cf6'],
        ['bi-truck','Converted', $stats['converted'], '#16a34a'],
        ['bi-cash-stack','Revenue', 'PKR '.number_format($stats['revenue']), '#0ea5e9'],
        ['bi-graph-up-arrow','Profit', 'PKR '.number_format($stats['profit']), '#059669'],
    ] as [$icon,$label,$val,$clr])
    <div class="col-6 col-md-4 col-xl-2">
        <div class="sc-kpi">
            <div class="d-flex align-items-center gap-2"><div class="sc-kpi-icon" style="background:{{ $clr }}1a;color:{{ $clr }};"><i class="bi {{ $icon }}"></i></div><div class="sc-kpi-label">{{ $label }}</div></div>
            <div class="sc-kpi-value" style="font-size:{{ is_numeric($val) ? '1.4rem' : '1.05rem' }};">{{ $val }}</div>
        </div>
    </div>
    @endforeach
</div>

<div class="card mb-3" style="border-radius:14px;padding:20px;">
    <div style="font-size:.9rem;font-weight:800;color:#0f172a;margin-bottom:14px;">Query Volume — Last 14 Days</div>
    <canvas id="scVolChart" height="70"></canvas>
</div>

<form method="GET" class="card mb-3" style="border-radius:14px;padding:14px 16px;">
    <div class="d-flex gap-2 flex-wrap align-items-center">
        <input type="text" name="search" class="sc-filter" style="flex:1;min-width:200px;" placeholder="Search Query ID, Customer, HS Code..." value="{{ request('search') }}">
        <select name="status" class="sc-filter">
            <option value="">All Statuses</option>
            @foreach(\App\Models\SeaCostingQuery::$statusLabels as $sv=>$sl)
            <option value="{{ $sv }}" {{ request('status')===$sv?'selected':'' }}>{{ $sl }}</option>
            @endforeach
        </select>
        <button class="btn btn-sm" style="background:#ff8300;color:#fff;border-radius:9px;font-weight:700;font-size:.74rem;"><i class="bi bi-funnel me-1"></i>Filter</button>
        <a href="{{ route('sea-costing.index') }}" class="btn btn-sm" style="background:#f1f5f9;color:#475569;border-radius:9px;font-weight:700;font-size:.74rem;">Reset</a>
    </div>
</form>

<div class="card" style="border-radius:14px;overflow:hidden;">
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead>
                <tr style="font-size:.62rem;color:#94a3b8;text-transform:uppercase;background:#f8fafc;">
                    <th class="px-3 py-2">Query ID</th><th>Customer</th><th>Route</th><th>CBM / Weight</th><th>Sales Person</th><th>Status</th><th>Created</th><th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($queries as $q)
                <tr style="font-size:.8rem;">
                    <td class="px-3 py-2 fw-700">{{ $q->query_id }}</td>
                    <td>{{ $q->customer_name }}</td>
                    <td style="color:#64748b;">{{ $q->origin_city }} → {{ $q->destination_city }}</td>
                    <td>{{ number_format($q->total_cbm,2) }} m³ / {{ number_format($q->total_gross_weight,0) }} kg</td>
                    <td>{{ $q->salesPerson?->name ?? '—' }}</td>
                    <td><span class="sc-status-pill" style="background:{{ $q->status_color }}1a;color:{{ $q->status_color }};">{{ $q->status_label }}</span></td>
                    <td style="color:#94a3b8;">{{ $q->created_at->format('d M Y') }}</td>
                    <td><a href="{{ route('sea-costing.show', $q) }}" class="btn btn-sm btn-outline-secondary" style="border-radius:8px;"><i class="bi bi-arrow-right"></i></a></td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center py-5" style="color:#94a3b8;">No costing queries yet</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($queries->hasPages())<div class="p-2">{{ $queries->links() }}</div>@endif
</div>

@include('sea-costing._create_modal')

@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('scVolChart'), {
    type: 'bar',
    data: {
        labels: {!! json_encode(array_keys($daily)) !!},
        datasets: [{ label: 'Queries', data: {!! json_encode(array_values($daily)) !!}, backgroundColor: '#ff8300', borderRadius: 4 }]
    },
    options: { plugins: { legend: { display: false } }, scales: { x: { grid: { display: false } }, y: { beginAtZero: true, grid: { color: '#f8fafc' } } } }
});
</script>
@include('sea-costing._create_modal_scripts')
@endpush
