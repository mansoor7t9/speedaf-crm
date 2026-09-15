@extends('layouts.app')
@section('title','Dashboard')
@section('content')

<style>
/* ── Fresh Dashboard (matches Figma) ── */
.hero-date-badge {
    display:inline-flex; align-items:center; padding:5px 12px; border-radius:999px;
    background:var(--primary-light); color:var(--primary-dark);
    font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.6px;
    margin-bottom:14px;
}
.hero-greeting { font-size:2rem; font-weight:800; color:var(--dark); letter-spacing:-.5px; line-height:1.1; }
.hero-sub { font-size:.88rem; color:var(--text-muted); margin-top:6px; }

/* Compact date-filter pill row */
.dash-date-pills { display:flex; align-items:center; gap:6px; margin-top:16px; flex-wrap:wrap; }
.dash-date-pill {
    padding:6px 14px; border-radius:999px; border:1px solid var(--border);
    background:#fff; color:var(--text-muted); font-size:.76rem; font-weight:700;
    text-decoration:none; transition:all .15s; white-space:nowrap;
}
.dash-date-pill:hover { border-color:#ffd8ad; color:var(--dark); }
.dash-date-pill.active { background:var(--primary); border-color:var(--primary); color:#fff; }

/* Air / Sea mode cards */
.mode-cards-row { display:flex; gap:20px; margin:28px 0; flex-wrap:wrap; }
.mode-card {
    flex:1 1 380px; min-width:320px;
    background:#fff; border:1px solid var(--border); border-radius:16px; padding:24px;
}
.mode-card-header { font-size:1.05rem; font-weight:800; color:var(--dark); margin-bottom:16px; }
.mode-card-stats { display:flex; }
.mode-stat-item { flex:1; padding-right:18px; }
.mode-stat-item + .mode-stat-item { padding-left:18px; border-left:1px solid var(--border); }
.mode-stat-value { font-size:1.35rem; font-weight:800; color:var(--dark); line-height:1; }
.mode-stat-label { font-size:.72rem; color:var(--text-muted); margin-top:7px; }
.mode-stat-label .chg { font-weight:700; margin-left:2px; }
.mode-stat-label .chg.up { color:#10b981; }
.mode-stat-label .chg.down { color:#ef4444; }

@media (max-width: 640px) {
    .mode-card-stats { flex-wrap:wrap; gap:14px 0; }
    .mode-stat-item { flex:1 1 50%; padding-right:0; }
    .mode-stat-item:nth-child(odd) { padding-right:14px; }
    .mode-stat-item + .mode-stat-item { border-left:none; padding-left:0; }
    .mode-stat-item:nth-child(even) { padding-left:14px; border-left:1px solid var(--border); }
}
</style>

{{-- Hero --}}
<div>
    <div class="hero-date-badge">{{ now()->format('l, M j') }}</div>
    <h1 class="hero-greeting">
        @php $h = (int) now('Asia/Karachi')->format('H'); $greet = $h < 12 ? 'Good morning' : ($h < 17 ? 'Good afternoon' : 'Good evening'); @endphp
        {{ $greet }}, {{ explode(' ', auth()->user()->name)[0] }}
    </h1>
    <p class="hero-sub">Here's how your shipments are moving today.</p>

    {{-- Compact date filter --}}
    <div class="dash-date-pills">
        @php
            $todayStr = now()->format('Y-m-d');
            $weekStr  = now()->startOfWeek()->format('Y-m-d');
            $monthStr = now()->startOfMonth()->format('Y-m-d');
        @endphp
        <a href="{{ route('dashboard') }}?date_from={{ $todayStr }}&date_to={{ now()->format('Y-m-d') }}" class="dash-date-pill {{ (!$isAllTime && $dateFrom===$todayStr) ? 'active' : '' }}">Today</a>
        <a href="{{ route('dashboard') }}?date_from={{ $weekStr }}&date_to={{ now()->format('Y-m-d') }}" class="dash-date-pill {{ (!$isAllTime && $dateFrom===$weekStr && $dateFrom!==$todayStr) ? 'active' : '' }}">This Week</a>
        <a href="{{ route('dashboard') }}?date_from={{ $monthStr }}&date_to={{ now()->format('Y-m-d') }}" class="dash-date-pill {{ (!$isAllTime && $dateFrom===$monthStr) ? 'active' : '' }}">This Month</a>
        <a href="{{ route('dashboard') }}?range=all" class="dash-date-pill {{ $isAllTime ? 'active' : '' }}">All Time</a>
    </div>
</div>

{{-- Air / Sea cards --}}
<div class="mode-cards-row">
    <div class="mode-card">
        <div class="mode-card-header">Air</div>
        <div class="mode-card-stats">
            <div class="mode-stat-item">
                <div class="mode-stat-value">{{ number_format($airMode['total']) }}</div>
                <div class="mode-stat-label">Total Orders <span class="chg {{ $airMode['total_trend']>=0?'up':'down' }}">{{ $airMode['total_trend']>=0?'+':'' }}{{ $airMode['total_trend'] }}%</span></div>
            </div>
            <div class="mode-stat-item">
                <div class="mode-stat-value">{{ number_format($airMode['in_transit']) }}</div>
                <div class="mode-stat-label">In Transit <span class="chg {{ $airMode['in_transit_trend']>=0?'up':'down' }}">{{ $airMode['in_transit_trend']>=0?'+':'' }}{{ $airMode['in_transit_trend'] }}%</span></div>
            </div>
            <div class="mode-stat-item">
                <div class="mode-stat-value">{{ number_format($airMode['delivered']) }}</div>
                <div class="mode-stat-label">Delivered <span class="chg {{ $airMode['delivered_trend']>=0?'up':'down' }}">{{ $airMode['delivered_trend']>=0?'+':'' }}{{ $airMode['delivered_trend'] }}%</span></div>
            </div>
            <div class="mode-stat-item">
                <div class="mode-stat-value">PKR {{ $airMode['revenue'] >= 1000000 ? number_format($airMode['revenue']/1000000,1).'M' : number_format($airMode['revenue']) }}</div>
                <div class="mode-stat-label">Revenue <span class="chg {{ $airMode['revenue_trend']>=0?'up':'down' }}">{{ $airMode['revenue_trend']>=0?'+':'' }}{{ $airMode['revenue_trend'] }}%</span></div>
            </div>
        </div>
    </div>
    <div class="mode-card">
        <div class="mode-card-header">Sea</div>
        <div class="mode-card-stats">
            <div class="mode-stat-item">
                <div class="mode-stat-value">{{ number_format($seaMode['total']) }}</div>
                <div class="mode-stat-label">Total Orders <span class="chg {{ $seaMode['total_trend']>=0?'up':'down' }}">{{ $seaMode['total_trend']>=0?'+':'' }}{{ $seaMode['total_trend'] }}%</span></div>
            </div>
            <div class="mode-stat-item">
                <div class="mode-stat-value">{{ number_format($seaMode['in_transit']) }}</div>
                <div class="mode-stat-label">In Transit <span class="chg {{ $seaMode['in_transit_trend']>=0?'up':'down' }}">{{ $seaMode['in_transit_trend']>=0?'+':'' }}{{ $seaMode['in_transit_trend'] }}%</span></div>
            </div>
            <div class="mode-stat-item">
                <div class="mode-stat-value">{{ number_format($seaMode['delivered']) }}</div>
                <div class="mode-stat-label">Delivered <span class="chg {{ $seaMode['delivered_trend']>=0?'up':'down' }}">{{ $seaMode['delivered_trend']>=0?'+':'' }}{{ $seaMode['delivered_trend'] }}%</span></div>
            </div>
            <div class="mode-stat-item">
                <div class="mode-stat-value">PKR {{ $seaMode['revenue'] >= 1000000 ? number_format($seaMode['revenue']/1000000,1).'M' : number_format($seaMode['revenue']) }}</div>
                <div class="mode-stat-label">Revenue <span class="chg {{ $seaMode['revenue_trend']>=0?'up':'down' }}">{{ $seaMode['revenue_trend']>=0?'+':'' }}{{ $seaMode['revenue_trend'] }}%</span></div>
            </div>
        </div>
    </div>
</div>

@endsection
