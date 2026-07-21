@extends('layouts.app')
@section('title', 'Finance — Budgets')
@section('content')
<style>
.fin-nav { display:flex;gap:6px;overflow-x:auto;background:#fff;border:1px solid #f1f5f9;border-radius:12px;padding:6px;margin-bottom:16px; }
.fin-nav a { display:flex;align-items:center;gap:6px;padding:8px 14px;border-radius:9px;font-size:.76rem;font-weight:700;color:#64748b;text-decoration:none;white-space:nowrap; }
.fin-nav a.active { background:#ff8300;color:#fff; }
.bud-bar { height:8px;border-radius:4px;background:#f1f5f9;overflow:hidden;margin-top:8px; }
.bud-bar > div { height:100%;border-radius:4px; }
</style>
<div class="fin-nav">
    <a href="{{ route('dashboard') }}"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a>
    <a href="{{ route('expenses.cash-flow') }}"><i class="bi bi-arrow-left-right"></i> Cash Flow</a>
    <a href="{{ route('expenses.index') }}"><i class="bi bi-receipt"></i> Expenses</a>
    <a href="{{ route('invoices.index') }}"><i class="bi bi-file-earmark-text"></i> Invoices</a>
    <a href="{{ route('expenses.budgets') }}" class="active"><i class="bi bi-pie-chart"></i> Budgets</a>
    <a href="{{ route('reports.index') }}"><i class="bi bi-bar-chart-fill"></i> Reports</a>
</div>

<div class="mb-3">
    <h1 class="page-title mb-0"><i class="bi bi-pie-chart me-2" style="color:#ff8300;"></i>Monthly Budgets</h1>
    <p class="page-subtitle mb-0">Set spending limits per category and track usage for {{ now()->format('F Y') }}</p>
</div>

<div class="row g-3">
    @foreach($rows as $r)
    @php $over = $r->limit > 0 && $r->used > $r->limit; @endphp
    <div class="col-md-6 col-lg-4">
        <div class="card" style="border-radius:14px;padding:18px;">
            <div class="d-flex align-items-center gap-2 mb-2">
                <div style="width:36px;height:36px;border-radius:10px;background:{{ $r->color }}1a;color:{{ $r->color }};display:flex;align-items:center;justify-content:center;"><i class="bi {{ $r->icon }}"></i></div>
                <div style="font-size:.88rem;font-weight:800;color:#0f172a;">{{ $r->label }}</div>
            </div>
            <div class="d-flex justify-content-between" style="font-size:.78rem;">
                <span style="color:#64748b;">PKR {{ number_format($r->used) }} spent</span>
                <span style="color:#94a3b8;">of PKR {{ number_format($r->limit) }}</span>
            </div>
            <div class="bud-bar"><div style="width:{{ min(100,$r->pct) }}%;background:{{ $over ? '#ef4444' : $r->color }};"></div></div>
            <div class="mt-2" style="font-size:.72rem;font-weight:700;color:{{ $over ? '#ef4444' : '#16a34a' }};">
                {{ $r->pct }}% used @if($over) — over budget! @endif
            </div>
            <form method="POST" action="{{ route('expenses.budgets.store') }}" class="d-flex gap-2 mt-3">
                @csrf
                <input type="hidden" name="category" value="{{ $r->category }}">
                <input type="number" name="monthly_limit" class="form-control form-control-sm" value="{{ $r->limit }}" placeholder="Set limit" style="border-radius:8px;">
                <button class="btn btn-sm" style="background:#ff8300;color:#fff;border-radius:8px;">Save</button>
            </form>
        </div>
    </div>
    @endforeach
</div>
@endsection
