@extends('layouts.app')
@section('title', 'Sea Query Lookup')
@section('content')

<style>
.lk-result-card { background:#fff;border:1px solid #f1f5f9;border-radius:12px;padding:16px 20px;margin-bottom:10px;transition:.15s; }
.lk-result-card:hover { border-color:#ffe4c4;box-shadow:0 4px 14px rgba(255,131,0,.08); }
.lk-status-pill { font-size:.64rem;font-weight:700;padding:3px 10px;border-radius:20px;white-space:nowrap; }
</style>

<div class="mb-3">
    <h1 class="page-title mb-0"><i class="bi bi-search me-2" style="color:#ff8300;"></i>Sea Query Lookup</h1>
    <p class="page-subtitle mb-0">Search previous sea costing queries — check if a similar shipment has already been quoted</p>
</div>

<form method="GET" class="card mb-4" style="border-radius:14px;padding:20px;">
    <div class="d-flex gap-2">
        <div style="position:relative;flex:1;">
            <i class="bi bi-search" style="position:absolute;left:14px;top:50%;transform:translateY(-50%);color:#94a3b8;"></i>
            <input type="text" name="search" class="form-control" style="padding-left:38px;border-radius:10px;" placeholder="Search by customer name, company name, goods name, or Query ID..." value="{{ request('search') }}" autofocus>
        </div>
        <button class="btn" style="background:#ff8300;color:#fff;border-radius:10px;font-weight:700;padding:10px 24px;"><i class="bi bi-search me-1"></i>Search</button>
    </div>
</form>

@if($searched)
    <div style="font-size:.8rem;color:#94a3b8;margin-bottom:12px;">{{ $results->count() }} result(s) found</div>

    @forelse($results as $q)
    <a href="{{ route('sea-costing.show', $q) }}" class="text-decoration-none">
        <div class="lk-result-card">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                <div>
                    <div class="d-flex align-items-center gap-2">
                        <span style="font-size:.9rem;font-weight:800;color:#0f172a;">{{ $q->query_id }}</span>
                        <span class="lk-status-pill" style="background:{{ $q->status_color }}1a;color:{{ $q->status_color }};">{{ $q->status_label }}</span>
                    </div>
                    <div style="font-size:.82rem;color:#475569;margin-top:4px;">
                        {{ $q->customer_name }}
                        @if($q->customer?->company_name) — {{ $q->customer->company_name }} @endif
                    </div>
                    <div style="font-size:.76rem;color:#94a3b8;margin-top:4px;">
                        {{ $q->origin_city }} → {{ $q->destination_city }} &middot;
                        Goods: {{ $q->items->pluck('goods_name')->implode(', ') ?: '—' }}
                    </div>
                </div>
                <div class="text-end">
                    @if($q->quotation_ddp_price)<div style="font-size:.72rem;color:#94a3b8;">DDP: <strong style="color:#0f172a;">PKR {{ number_format($q->quotation_ddp_price) }}</strong></div>@endif
                    @if($q->quotation_warehouse_price)<div style="font-size:.72rem;color:#94a3b8;">Warehouse: <strong style="color:#0f172a;">PKR {{ number_format($q->quotation_warehouse_price) }}</strong></div>@endif
                    @if($q->quotation_freight_only_price)<div style="font-size:.72rem;color:#94a3b8;">Freight Only: <strong style="color:#0f172a;">PKR {{ number_format($q->quotation_freight_only_price) }}</strong></div>@endif
                    <div style="font-size:.7rem;color:#cbd5e1;margin-top:4px;">{{ $q->created_at->format('d M Y') }}</div>
                </div>
            </div>
        </div>
    </a>
    @empty
    <div class="text-center py-5" style="color:#94a3b8;">
        <i class="bi bi-inbox" style="font-size:2rem;"></i>
        <div class="mt-2">No matching queries found — this looks like a new request.</div>
    </div>
    @endforelse
@else
<div class="text-center py-5" style="color:#94a3b8;">
    <i class="bi bi-search" style="font-size:2rem;"></i>
    <div class="mt-2">Search above to find previously quoted sea costing queries.</div>
</div>
@endif

@endsection
