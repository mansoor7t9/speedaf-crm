@extends('mobile.layout')
@section('title','Volume')
@section('topbar-title', request()->routeIs('mobile.dashboard') ? 'Dashboard' : ($seeAll ? 'Team Volume' : 'My Volume'))
@section('topbar-sub', $periods[$p])
@section('content')
@php
    $m   = fn ($n) => $n >= 1000000 ? number_format($n / 1000000, 1) . 'M' : number_format($n);
    $qs  = fn (array $o = []) => http_build_query(array_filter(array_merge(['p' => $p, 'staff' => $staffId ?: null], $o), fn ($v) => $v !== null && $v !== ''));
@endphp
<style>
.vp { display:flex; gap:8px; overflow-x:auto; margin-bottom:14px; }
.vp a { white-space:nowrap; padding:9px 14px; border-radius:4px; border:1px solid var(--border,#e2ddd0); background:#fff; color:#6b6a60; font-size:.76rem; font-weight:700; text-decoration:none; }
.vp a.on { background:#ff6a00; border-color:#ff6a00; color:#fff; }
.mc { background:#fff; border:1px solid #e2ddd0; border-radius:16px; padding:20px; margin-bottom:14px; }
.mc-h { font-size:1.05rem; font-weight:800; color:#16150f; margin-bottom:16px; }
.mc-g { display:flex; flex-wrap:wrap; gap:16px 0; }
.mc-s { flex:1 1 50%; }
.mc-s:nth-child(odd) { padding-right:14px; }
.mc-s:nth-child(even) { padding-left:14px; border-left:1px solid #e2ddd0; }
.mc-v { font-size:1.3rem; font-weight:800; color:#16150f; line-height:1; }
.mc-l { font-size:.72rem; color:#6b6a60; margin-top:7px; }
.vr { display:flex; justify-content:space-between; align-items:baseline; padding:10px 0; border-bottom:1px solid #e2ddd0; text-decoration:none; color:#16150f; }
.vr:last-child { border-bottom:none; }
.vr b { font-size:.84rem; } .vr small { display:block; font-size:.7rem; color:#6b6a60; margin-top:3px; font-weight:400; }
.vsel { width:100%; padding:10px; border:1px solid #e2ddd0; border-radius:4px; background:#fff; font-size:.8rem; margin-bottom:14px; }
</style>

<div class="vp">
    @foreach($periods as $key => $label)
        <a href="{{ route('mobile.volume') }}?{{ $qs(['p' => $key]) }}" class="{{ $p === $key ? 'on' : '' }}">{{ $label }}</a>
    @endforeach
</div>

@if($seeAll)
<form method="GET" action="{{ route('mobile.volume') }}">
    <input type="hidden" name="p" value="{{ $p }}">
    <select name="staff" class="vsel" onchange="this.form.submit()">
        <option value="">Everyone</option>
        @foreach($staffList as $s)<option value="{{ $s->id }}" @selected($staffId === $s->id)>{{ $s->name }}</option>@endforeach
    </select>
</form>
@endif

@foreach(['air' => 'Air', 'sea' => 'Sea'] as $t => $label)
    @php $x = $modes[$t]; @endphp
    <div class="mc">
        <div class="mc-h">{{ $label }}</div>
        <div class="mc-g">
            <div class="mc-s"><div class="mc-v">{{ number_format($x['total']) }}</div><div class="mc-l">Total Orders</div></div>
            <div class="mc-s"><div class="mc-v">{{ number_format($x['in_transit']) }}</div><div class="mc-l">In Transit</div></div>
            <div class="mc-s"><div class="mc-v">{{ number_format($x['delivered']) }}</div><div class="mc-l">Delivered</div></div>
            <div class="mc-s"><div class="mc-v">PKR {{ $m($x['revenue']) }}</div><div class="mc-l">Revenue</div></div>
            <div class="mc-s"><div class="mc-v">PKR {{ $m($x['profit']) }}</div><div class="mc-l">Profit</div></div>
            <div class="mc-s"><div class="mc-v">{{ number_format($x['kg'], 1) }} kg</div><div class="mc-l">{{ number_format($x['cbm'], 2) }} CBM</div></div>
        </div>
    </div>
@endforeach

@if($seeAll && !$staffId && $byStaff->count())
<div class="mc">
    <div class="mc-h">Sales Team</div>
    @foreach($byStaff as $s)
        <a class="vr" href="{{ route('mobile.volume') }}?{{ $qs(['staff' => $s->uid]) }}">
            <div><b>{{ $s->uname ?: 'Unassigned' }}</b><small>{{ number_format($s->c) }} orders · {{ number_format($s->kg, 1) }} kg · {{ number_format($s->cbm, 2) }} CBM</small></div>
            <b>PKR {{ $m($s->rev) }}</b>
        </a>
    @endforeach
</div>
@endif

<div class="mc">
    <div class="mc-h">Customers</div>
    @forelse($byCustomer as $c)
        <div class="vr">
            <div><b>{{ $c->cname ?: 'Unknown' }}</b><small>{{ number_format($c->c) }} orders · {{ number_format($c->kg, 1) }} kg · {{ number_format($c->cbm, 2) }} CBM</small></div>
            <b>PKR {{ $m($c->rev) }}</b>
        </div>
    @empty
        <div style="color:#6b6a60;font-size:.8rem;">No shipments in this period.</div>
    @endforelse
</div>
@endsection
