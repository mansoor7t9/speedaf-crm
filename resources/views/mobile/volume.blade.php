@extends('mobile.layout')
@section('title','Volume')
@section('topbar-title', $seeAll ? 'Team volume' : 'My volume')
@section('topbar-sub', $periods[$p])
@section('content')
@php
    $fmt  = fn ($n) => number_format((float) $n, 0);
    $fmt1 = fn ($n) => number_format((float) $n, 1);
    $k    = fn ($n) => abs($n) >= 100000 ? number_format($n / 100000, 2) . ' L' : number_format($n);
    $qs   = fn (array $over = []) => http_build_query(array_filter(array_merge(['p' => $p, 'staff' => $staffId ?: null], $over), fn ($v) => $v !== null && $v !== ''));
@endphp

{{-- period chips --}}
<div style="display:flex;gap:6px;overflow-x:auto;padding-bottom:4px;margin-bottom:10px;">
    @foreach($periods as $key => $label)
        <a href="{{ route('mobile.volume') }}?{{ $qs(['p' => $key]) }}"
           style="white-space:nowrap;padding:7px 13px;border-radius:20px;font-size:.74rem;font-weight:700;text-decoration:none;{{ $p === $key ? 'background:#ff8300;color:#fff;' : 'background:#fff;color:#64748b;border:1px solid #e2e8f0;' }}">{{ $label }}</a>
    @endforeach
</div>

@if($seeAll)
<form method="GET" action="{{ route('mobile.volume') }}" style="margin-bottom:12px;">
    <input type="hidden" name="p" value="{{ $p }}">
    <select name="staff" onchange="this.form.submit()" class="form-select" style="width:100%;padding:10px;border-radius:12px;border:1px solid #e2e8f0;background:#fff;font-size:.82rem;">
        <option value="">Everyone</option>
        @foreach($staffList as $s)
            <option value="{{ $s->id }}" @selected($staffId === $s->id)>{{ $s->name }}</option>
        @endforeach
    </select>
</form>
@endif

{{-- headline --}}
<div style="background:linear-gradient(135deg,#ff8300,#ffb347);border-radius:16px;padding:16px;color:#fff;margin-bottom:10px;">
    <div style="font-size:.62rem;font-weight:700;opacity:.8;text-transform:uppercase;letter-spacing:.8px;">Shipments</div>
    <div style="font-size:2.6rem;font-weight:800;line-height:1;">{{ $fmt($sum->c) }}</div>
    <div style="display:flex;gap:18px;margin-top:10px;">
        <div><div style="font-size:1.1rem;font-weight:800;">{{ $fmt1($sum->kg) }}</div><div style="font-size:.6rem;opacity:.8;text-transform:uppercase;">kg</div></div>
        <div><div style="font-size:1.1rem;font-weight:800;">{{ number_format((float) $sum->cbm, 2) }}</div><div style="font-size:.6rem;opacity:.8;text-transform:uppercase;">CBM</div></div>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:10px;">
    <div class="card" style="margin:0;">
        <div style="font-size:.6rem;font-weight:700;color:#94a3b8;text-transform:uppercase;">Revenue</div>
        <div style="font-size:1.25rem;font-weight:800;color:#0f172a;margin-top:3px;">PKR {{ $k($sum->rev) }}</div>
    </div>
    <div class="card" style="margin:0;">
        <div style="font-size:.6rem;font-weight:700;color:#94a3b8;text-transform:uppercase;">Profit</div>
        <div style="font-size:1.25rem;font-weight:800;color:{{ $sum->profit >= 0 ? '#10b981' : '#ef4444' }};margin-top:3px;">PKR {{ $k($sum->profit) }}</div>
    </div>
</div>

{{-- air / sea --}}
<div class="card">
    <div class="card-title">By mode</div>
    @foreach(['air' => ['By Air', 'bi-airplane-fill', '#ff8300'], 'sea' => ['By Sea', 'bi-water', '#0ea5e9']] as $t => [$lbl, $ic, $col])
        @php $r = $byType[$t] ?? null; @endphp
        <div style="display:flex;align-items:center;justify-content:space-between;padding:8px 0;{{ $t === 'air' ? 'border-bottom:1px solid #f1f5f9;' : '' }}">
            <div style="display:flex;align-items:center;gap:8px;font-weight:700;font-size:.82rem;"><i class="bi {{ $ic }}" style="color:{{ $col }};"></i>{{ $lbl }}</div>
            <div style="text-align:right;font-size:.72rem;color:#64748b;">
                <b style="color:#0f172a;">{{ $r ? $fmt($r->c) : 0 }}</b> orders · {{ $r ? $fmt1($r->kg) : '0.0' }} kg · {{ $r ? number_format((float) $r->cbm, 2) : '0.00' }} CBM
            </div>
        </div>
    @endforeach
</div>

{{-- status-wise --}}
<div class="card">
    <div class="card-title">Status</div>
    @php $maxS = max(1, max($byStatus)); @endphp
    @foreach($byStatus as $lbl => $n)
        <div style="display:flex;align-items:center;gap:10px;margin:7px 0;">
            <div style="width:112px;font-size:.72rem;font-weight:600;color:#475569;">{{ $lbl }}</div>
            <div style="flex:1;height:8px;background:#f1f5f9;border-radius:6px;overflow:hidden;"><div style="width:{{ round($n / $maxS * 100) }}%;height:100%;background:{{ $lbl === 'Delivered' ? '#10b981' : '#ff8300' }};border-radius:6px;"></div></div>
            <div style="width:30px;text-align:right;font-size:.78rem;font-weight:800;">{{ $n }}</div>
        </div>
    @endforeach
</div>

{{-- per sales person (admin) --}}
@if($seeAll && !$staffId && $byStaff->count())
<div class="card">
    <div class="card-title">Sales team</div>
    @foreach($byStaff as $i => $s)
        <a href="{{ route('mobile.volume') }}?{{ $qs(['staff' => $s->uid]) }}" style="display:block;text-decoration:none;color:inherit;padding:9px 0;{{ !$loop->last ? 'border-bottom:1px solid #f1f5f9;' : '' }}">
            <div style="display:flex;justify-content:space-between;align-items:baseline;">
                <div style="font-weight:700;font-size:.84rem;"><span style="color:#94a3b8;font-size:.7rem;">#{{ $i + 1 }}</span> {{ $s->uname ?: 'Unassigned' }}</div>
                <div style="font-weight:800;font-size:.84rem;">PKR {{ $k($s->rev) }}</div>
            </div>
            <div style="font-size:.68rem;color:#64748b;margin-top:2px;">{{ $fmt($s->c) }} orders · {{ $fmt1($s->kg) }} kg · {{ number_format((float) $s->cbm, 2) }} CBM · profit {{ $k($s->profit) }}</div>
        </a>
    @endforeach
</div>
@endif

{{-- customer-wise --}}
<div class="card">
    <div class="card-title">Top customers</div>
    @forelse($byCustomer as $c)
        <div style="padding:8px 0;{{ !$loop->last ? 'border-bottom:1px solid #f1f5f9;' : '' }}">
            <div style="display:flex;justify-content:space-between;align-items:baseline;">
                <div style="font-weight:700;font-size:.82rem;">{{ $c->cname ?: 'Unknown' }}</div>
                <div style="font-weight:800;font-size:.8rem;">PKR {{ $k($c->rev) }}</div>
            </div>
            <div style="font-size:.68rem;color:#64748b;margin-top:1px;">{{ $fmt($c->c) }} orders · {{ $fmt1($c->kg) }} kg · {{ number_format((float) $c->cbm, 2) }} CBM</div>
        </div>
    @empty
        <div style="color:#94a3b8;font-size:.8rem;text-align:center;padding:14px 0;">No shipments in this period.</div>
    @endforelse
</div>

<a href="{{ route('mobile.new-order') }}" class="btn btn-primary" style="width:100%;margin-bottom:12px;"><i class="bi bi-plus-circle-fill"></i> Book new shipment</a>
@endsection
