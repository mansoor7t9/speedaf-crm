@extends('layouts.app')
@section('title', 'Finance — Cash Flow')
@section('content')
<style>
.fin-nav { display:flex;gap:6px;overflow-x:auto;background:#fff;border:1px solid #f1f5f9;border-radius:12px;padding:6px;margin-bottom:16px; }
.fin-nav a { display:flex;align-items:center;gap:6px;padding:8px 14px;border-radius:9px;font-size:.76rem;font-weight:700;color:#64748b;text-decoration:none;white-space:nowrap; }
.fin-nav a.active { background:#ff8300;color:#fff; }
</style>
<div class="fin-nav">
    <a href="{{ route('dashboard') }}"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a>
    <a href="{{ route('expenses.cash-flow') }}" class="active"><i class="bi bi-arrow-left-right"></i> Cash Flow</a>
    <a href="{{ route('expenses.index') }}"><i class="bi bi-receipt"></i> Expenses</a>
    <a href="{{ route('invoices.index') }}"><i class="bi bi-file-earmark-text"></i> Invoices</a>
    <a href="{{ route('expenses.budgets') }}"><i class="bi bi-pie-chart"></i> Budgets</a>
    <a href="{{ route('reports.index') }}"><i class="bi bi-bar-chart-fill"></i> Reports</a>
</div>

<div class="mb-3">
    <h1 class="page-title mb-0"><i class="bi bi-arrow-left-right me-2" style="color:#ff8300;"></i>Cash Flow</h1>
    <p class="page-subtitle mb-0">Cash given (advances) vs. approved expenses over the last 6 months</p>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4"><div class="card" style="border-radius:14px;padding:16px;"><div style="font-size:.72rem;color:#94a3b8;font-weight:700;">Total Cash In (6mo)</div><div style="font-size:1.3rem;font-weight:800;color:#16a34a;">PKR {{ number_format($totalIn) }}</div></div></div>
    <div class="col-md-4"><div class="card" style="border-radius:14px;padding:16px;"><div style="font-size:.72rem;color:#94a3b8;font-weight:700;">Total Cash Out (6mo)</div><div style="font-size:1.3rem;font-weight:800;color:#ef4444;">PKR {{ number_format($totalOut) }}</div></div></div>
    <div class="col-md-4"><div class="card" style="border-radius:14px;padding:16px;"><div style="font-size:.72rem;color:#94a3b8;font-weight:700;">Net Position</div><div style="font-size:1.3rem;font-weight:800;color:{{ $totalIn-$totalOut<0?'#ef4444':'#0f172a' }};">PKR {{ number_format($totalIn-$totalOut) }}</div></div></div>
</div>

<div class="card" style="border-radius:14px;padding:18px;">
    <canvas id="cfChart" height="90"></canvas>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('cfChart'), {
    type: 'bar',
    data: {
        labels: {!! json_encode(array_column($months,'label')) !!},
        datasets: [
            { label:'Cash In', data:{!! json_encode(array_column($months,'in')) !!}, backgroundColor:'#0ea5e9', borderRadius:4 },
            { label:'Cash Out', data:{!! json_encode(array_column($months,'out')) !!}, backgroundColor:'#ef4444', borderRadius:4 }
        ]
    },
    options: { plugins:{legend:{position:'top'}}, scales:{ y:{ grid:{color:'#f8fafc'} }, x:{ grid:{display:false} } } }
});
</script>
@endpush
