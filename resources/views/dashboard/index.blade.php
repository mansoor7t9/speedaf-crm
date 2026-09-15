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

.stat-row-card {
    display:flex; border:1px solid var(--border); border-radius:16px; margin:28px 0;
    overflow:hidden; background:#fff;
}
.stat-row-item { flex:1; padding:22px 26px; border-right:1px solid var(--border); }
.stat-row-item:last-child { border-right:none; }
.stat-row-value { font-size:1.7rem; font-weight:800; color:var(--dark); line-height:1; }
.stat-row-label { font-size:.8rem; color:var(--text-muted); margin-top:8px; }
.stat-row-label .chg { font-weight:700; margin-left:4px; }
.stat-row-label .chg.up { color:#10b981; }
.stat-row-label .chg.down { color:#ef4444; }

.fresh-card {
    background:#fff; border:1px solid var(--border); border-radius:16px; padding:24px;
}
.fresh-card-title { font-size:1rem; font-weight:800; color:var(--dark); }
.fresh-view-all { font-size:.8rem; font-weight:700; color:var(--primary); text-decoration:none; }
.fresh-view-all:hover { color:var(--primary-dark); }

.ro-row {
    display:flex; align-items:center; justify-content:space-between;
    padding:14px 0; border-bottom:1px solid var(--border); text-decoration:none;
}
.ro-row:last-child { border-bottom:none; }
.ro-order { font-weight:700; font-size:.88rem; color:var(--dark); }
.ro-cust { font-size:.76rem; color:var(--text-muted); margin-top:2px; }
.ro-badge {
    font-size:.7rem; font-weight:700; padding:5px 12px; border-radius:999px;
    background:var(--primary-light); color:var(--primary-dark); white-space:nowrap;
}

.mix-card { background:var(--dark); border-radius:16px; padding:24px; color:#fff; height:100%; }
.mix-title { font-size:1rem; font-weight:800; color:#fff; margin-bottom:16px; }
.mix-row { display:flex; align-items:center; justify-content:space-between; padding:10px 0; }
.mix-label { font-size:.85rem; color:rgba(255,255,255,.8); }
.mix-pct { font-size:1.05rem; font-weight:800; color:var(--primary); }
.mix-divider { border-top:1px solid rgba(255,255,255,.12); margin:6px 0 14px; }
.mix-note { font-size:.76rem; color:rgba(255,255,255,.5); line-height:1.5; }
</style>

{{-- Hero --}}
<div>
    <div class="hero-date-badge">{{ now()->format('l, M j') }}</div>
    <h1 class="hero-greeting">
        @php $h = (int) now('Asia/Karachi')->format('H'); $greet = $h < 12 ? 'Good morning' : ($h < 17 ? 'Good afternoon' : 'Good evening'); @endphp
        {{ $greet }}, {{ explode(' ', auth()->user()->name)[0] }}
    </h1>
    <p class="hero-sub">Here's how your shipments are moving today.</p>
</div>

{{-- Stat row --}}
<div class="stat-row-card">
    <div class="stat-row-item">
        <div class="stat-row-value">{{ number_format($heroTotalOrders) }}</div>
        <div class="stat-row-label">Total Orders <span class="chg {{ $heroTrends['total_orders']>=0?'up':'down' }}">{{ $heroTrends['total_orders']>=0?'+':'' }}{{ $heroTrends['total_orders'] }}%</span></div>
    </div>
    <div class="stat-row-item">
        <div class="stat-row-value">{{ number_format($heroInTransit) }}</div>
        <div class="stat-row-label">In Transit <span class="chg {{ $heroTrends['in_transit']>=0?'up':'down' }}">{{ $heroTrends['in_transit']>=0?'+':'' }}{{ $heroTrends['in_transit'] }}%</span></div>
    </div>
    <div class="stat-row-item">
        <div class="stat-row-value">{{ number_format($heroDelivered) }}</div>
        <div class="stat-row-label">Delivered <span class="chg {{ $heroTrends['delivered']>=0?'up':'down' }}">{{ $heroTrends['delivered']>=0?'+':'' }}{{ $heroTrends['delivered'] }}%</span></div>
    </div>
    <div class="stat-row-item">
        <div class="stat-row-value">PKR {{ $heroRevenue >= 1000000 ? number_format($heroRevenue/1000000,1).'M' : number_format($heroRevenue) }}</div>
        <div class="stat-row-label">Revenue <span class="chg {{ $heroTrends['revenue']>=0?'up':'down' }}">{{ $heroTrends['revenue']>=0?'+':'' }}{{ $heroTrends['revenue'] }}%</span></div>
    </div>
</div>

{{-- Two column: Recent Orders + Shipment Mix --}}
<div class="row g-3">
    <div class="col-lg-8">
        <div class="fresh-card">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <div class="fresh-card-title">Recent Orders</div>
                <a href="{{ route('orders.index') }}" class="fresh-view-all">View all →</a>
            </div>
            @forelse($recentOrders->take(5) as $order)
            <a href="{{ route('orders.show', $order) }}" class="ro-row">
                <div>
                    <div class="ro-order">{{ $order->order_number }}</div>
                    <div class="ro-cust">{{ $order->customer->name ?? 'Deleted Customer' }}</div>
                </div>
                <span class="ro-badge">{{ $order->status_label }}</span>
            </a>
            @empty
            <div class="text-center py-4" style="color:var(--text-muted);font-size:.85rem;">No orders yet</div>
            @endforelse
        </div>
    </div>
    <div class="col-lg-4">
        <div class="mix-card">
            <div class="mix-title">Shipment Mix</div>
            <div class="mix-row">
                <span class="mix-label">Air Freight</span>
                <span class="mix-pct">{{ $heroAirPct }}%</span>
            </div>
            <div class="mix-row">
                <span class="mix-label">Sea Freight</span>
                <span class="mix-pct">{{ $heroSeaPct }}%</span>
            </div>
            <div class="mix-divider"></div>
            <div class="mix-note">{{ $heroBranchCount }} branch hub{{ $heroBranchCount==1?'':'s' }} across Pakistan feeding this month's volume.</div>
        </div>
    </div>
</div>

@endsection
