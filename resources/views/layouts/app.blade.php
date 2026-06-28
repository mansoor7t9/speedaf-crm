<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title','Dashboard') — Speedaf CRM</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
<style>
/* ============================================================
   SPEEDAF CRM — GLASSMORPHISM PROFESSIONAL THEME
   ============================================================ */

:root {
    --primary:      #2563eb;
    --primary-dark: #1d4ed8;
    --primary-light:#eff6ff;
    --secondary:    #0ea5e9;
    --success:      #10b981;
    --warning:      #f59e0b;
    --danger:       #ef4444;
    --dark:         #0f172a;
    --text:         #1e293b;
    --muted:        #64748b;
    --border:       rgba(255,255,255,0.18);
    --glass-bg:     rgba(255,255,255,0.72);
    --glass-blur:   blur(20px);
    --shadow:       0 8px 32px rgba(15,23,42,0.08);
    --shadow-md:    0 16px 48px rgba(15,23,42,0.12);
    --radius:       16px;
    --radius-sm:    10px;
    --sidebar-w:    240px;
    --font:         'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
}

/* ── Base ──────────────────────────────────────────────── */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

html { font-size: 14px; }

body {
    font-family: var(--font);
    background: #eef2ff;
    background-image:
        radial-gradient(ellipse at 20% 20%, rgba(37,99,235,0.12) 0%, transparent 60%),
        radial-gradient(ellipse at 80% 80%, rgba(14,165,233,0.10) 0%, transparent 60%),
        radial-gradient(ellipse at 60% 10%, rgba(139,92,246,0.08) 0%, transparent 50%);
    background-attachment: fixed;
    color: var(--text);
    min-height: 100vh;
}

/* ── Sidebar ───────────────────────────────────────────── */
.sidebar {
    position: fixed;
    top: 0; left: 0; bottom: 0;
    width: var(--sidebar-w);
    background: rgba(15,23,42,0.92);
    backdrop-filter: var(--glass-blur);
    -webkit-backdrop-filter: var(--glass-blur);
    border-right: 1px solid rgba(255,255,255,0.08);
    z-index: 100;
    display: flex;
    flex-direction: column;
    overflow-y: auto;
    overflow-x: hidden;
}

.sidebar::-webkit-scrollbar { width: 4px; }
.sidebar::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.1); border-radius: 2px; }

/* Logo */
.sidebar-logo {
    padding: 24px 20px 20px;
    border-bottom: 1px solid rgba(255,255,255,0.06);
}
.sidebar-logo-text {
    font-size: 1.1rem;
    font-weight: 800;
    color: #fff;
    letter-spacing: -.3px;
}
.sidebar-logo-sub {
    font-size: .65rem;
    color: rgba(255,255,255,0.4);
    text-transform: uppercase;
    letter-spacing: 1.5px;
    margin-top: 2px;
}

/* Nav sections */
.sidebar-section-label {
    font-size: .58rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1.5px;
    color: rgba(255,255,255,0.25);
    padding: 16px 20px 6px;
}

.sidebar-link {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 9px 20px;
    color: rgba(255,255,255,0.55);
    text-decoration: none;
    font-size: .82rem;
    font-weight: 500;
    border-radius: 0;
    transition: all .15s;
    position: relative;
    margin: 1px 0;
}
.sidebar-link i { font-size: .95rem; width: 18px; text-align: center; }
.sidebar-link:hover {
    color: rgba(255,255,255,0.9);
    background: rgba(255,255,255,0.06);
}
.sidebar-link.active {
    color: #fff;
    background: rgba(37,99,235,0.35);
    font-weight: 600;
}
.sidebar-link.active::before {
    content: '';
    position: absolute;
    left: 0; top: 0; bottom: 0;
    width: 3px;
    background: var(--primary);
    border-radius: 0 2px 2px 0;
}

/* User info at bottom */
.sidebar-user {
    margin-top: auto;
    padding: 16px 20px;
    border-top: 1px solid rgba(255,255,255,0.06);
}
.sidebar-user-name { font-size: .8rem; font-weight: 600; color: #fff; }
.sidebar-user-role { font-size: .68rem; color: rgba(255,255,255,0.35); }
.sidebar-user-avatar {
    width: 32px; height: 32px; border-radius: 8px;
    background: var(--primary);
    color: #fff;
    display: flex; align-items: center; justify-content: center;
    font-weight: 700; font-size: .78rem;
    flex-shrink: 0;
}

/* ── Main Content ──────────────────────────────────────── */
.main-content {
    margin-left: var(--sidebar-w);
    min-height: 100vh;
}

/* Top navbar */
.topbar {
    background: var(--glass-bg);
    backdrop-filter: var(--glass-blur);
    -webkit-backdrop-filter: var(--glass-blur);
    border-bottom: 1px solid rgba(255,255,255,0.5);
    padding: 0 28px;
    height: 58px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    position: sticky;
    top: 0;
    z-index: 50;
    box-shadow: 0 1px 20px rgba(15,23,42,0.06);
}

.topbar-title {
    font-size: .9rem;
    font-weight: 700;
    color: var(--dark);
    letter-spacing: -.2px;
}

.topbar-actions { display: flex; align-items: center; gap: 8px; }

/* Page content */
.page-content {
    padding: 28px;
}

/* ── Glass Cards ───────────────────────────────────────── */
.glass-card {
    background: var(--glass-bg);
    backdrop-filter: var(--glass-blur);
    -webkit-backdrop-filter: var(--glass-blur);
    border: 1px solid rgba(255,255,255,0.6);
    border-radius: var(--radius);
    box-shadow: var(--shadow);
}

/* Override Bootstrap card */
.card {
    background: var(--glass-bg) !important;
    backdrop-filter: var(--glass-blur);
    -webkit-backdrop-filter: var(--glass-blur);
    border: 1px solid rgba(255,255,255,0.6) !important;
    border-radius: var(--radius) !important;
    box-shadow: var(--shadow) !important;
}
.card:hover { box-shadow: var(--shadow-md) !important; transition: box-shadow .2s; }
.card-header {
    background: rgba(255,255,255,0.5) !important;
    border-bottom: 1px solid rgba(255,255,255,0.4) !important;
    border-radius: var(--radius) var(--radius) 0 0 !important;
    padding: 14px 20px !important;
}
.card-footer {
    background: rgba(255,255,255,0.4) !important;
    border-top: 1px solid rgba(255,255,255,0.4) !important;
    border-radius: 0 0 var(--radius) var(--radius) !important;
}

/* ── KPI / Stat Cards ──────────────────────────────────── */
.kpi-card {
    background: rgba(255,255,255,0.75);
    backdrop-filter: var(--glass-blur);
    border: 1px solid rgba(255,255,255,0.7);
    border-radius: var(--radius);
    padding: 20px;
    box-shadow: var(--shadow);
    transition: all .2s;
    height: 100%;
}
.kpi-card:hover { transform: translateY(-2px); box-shadow: var(--shadow-md); }

.kpi-icon {
    width: 42px; height: 42px;
    border-radius: 11px;
    display: flex; align-items: center; justify-content: center;
    font-size: 1rem;
    margin-bottom: 14px;
}
.kpi-value { font-size: 1.8rem; font-weight: 800; color: var(--dark); line-height: 1; }
.kpi-label { font-size: .68rem; font-weight: 700; color: var(--muted); text-transform: uppercase; letter-spacing: .8px; margin-top: 4px; }
.kpi-sub   { font-size: .72rem; color: var(--success); font-weight: 600; margin-top: 6px; }

/* Pipeline stat cards */
.pipe-card {
    background: rgba(255,255,255,0.65);
    backdrop-filter: var(--glass-blur);
    border: 1px solid rgba(255,255,255,0.6);
    border-radius: var(--radius-sm);
    padding: 14px 10px;
    text-align: center;
    transition: all .2s;
    text-decoration: none;
    display: block;
}
.pipe-card:hover { transform: translateY(-3px); box-shadow: var(--shadow); background: rgba(255,255,255,0.85); }
.pipe-card-value { font-size: 1.6rem; font-weight: 800; color: var(--dark); line-height: 1; }
.pipe-card-label { font-size: .63rem; font-weight: 700; text-transform: uppercase; letter-spacing: .8px; color: var(--muted); margin-top: 4px; }
.pipe-card-dot   { width: 6px; height: 6px; border-radius: 50%; margin: 6px auto 0; }

/* ── Buttons ────────────────────────────────────────────── */
.btn-primary, .btn-crm {
    background: var(--primary) !important;
    border: none !important;
    color: #fff !important;
    font-weight: 600 !important;
    border-radius: var(--radius-sm) !important;
    padding: 8px 18px !important;
    font-size: .82rem !important;
    transition: all .2s !important;
    box-shadow: 0 4px 14px rgba(37,99,235,.25) !important;
}
.btn-primary:hover, .btn-crm:hover {
    background: var(--primary-dark) !important;
    transform: translateY(-1px);
    box-shadow: 0 6px 20px rgba(37,99,235,.35) !important;
}

.btn-outline-primary {
    border: 1.5px solid var(--primary) !important;
    color: var(--primary) !important;
    background: transparent !important;
    font-weight: 600 !important;
    border-radius: var(--radius-sm) !important;
    font-size: .82rem !important;
}
.btn-outline-primary:hover {
    background: var(--primary-light) !important;
}

.btn-outline-secondary {
    border: 1.5px solid #cbd5e1 !important;
    color: var(--muted) !important;
    background: rgba(255,255,255,0.5) !important;
    font-weight: 500 !important;
    border-radius: var(--radius-sm) !important;
    font-size: .82rem !important;
    backdrop-filter: blur(8px);
}
.btn-outline-secondary:hover { background: rgba(255,255,255,0.85) !important; }

.btn-success {
    background: var(--success) !important;
    border: none !important;
    color: #fff !important;
    font-weight: 600 !important;
    border-radius: var(--radius-sm) !important;
    box-shadow: 0 4px 14px rgba(16,185,129,.25) !important;
}

.btn-warning {
    background: var(--warning) !important;
    border: none !important;
    color: #fff !important;
    font-weight: 600 !important;
    border-radius: var(--radius-sm) !important;
}

/* ── Forms ──────────────────────────────────────────────── */
.form-control, .form-select {
    background: rgba(255,255,255,0.7) !important;
    border: 1.5px solid rgba(203,213,225,0.8) !important;
    border-radius: 9px !important;
    font-size: .82rem !important;
    color: var(--text) !important;
    backdrop-filter: blur(8px);
    transition: all .15s !important;
}
.form-control:focus, .form-select:focus {
    background: rgba(255,255,255,0.9) !important;
    border-color: var(--primary) !important;
    box-shadow: 0 0 0 3px rgba(37,99,235,.12) !important;
    outline: none !important;
}
.form-label {
    font-size: .75rem !important;
    font-weight: 700 !important;
    color: var(--text) !important;
    letter-spacing: .2px !important;
    margin-bottom: 5px !important;
}

/* Input group */
.input-group-text {
    background: rgba(255,255,255,0.6) !important;
    border: 1.5px solid rgba(203,213,225,0.8) !important;
    backdrop-filter: blur(8px);
}

/* ── Tables ─────────────────────────────────────────────── */
.table {
    font-size: .82rem !important;
}
.table thead tr th {
    font-size: .63rem !important;
    font-weight: 700 !important;
    text-transform: uppercase !important;
    letter-spacing: 1px !important;
    color: var(--muted) !important;
    background: rgba(248,250,252,0.6) !important;
    border-bottom: 1px solid rgba(226,232,240,0.6) !important;
    padding: 12px 16px !important;
}
.table tbody tr td {
    border-bottom: 1px solid rgba(241,245,249,0.8) !important;
    padding: 12px 16px !important;
    vertical-align: middle !important;
}
.table-hover tbody tr:hover td { background: rgba(255,255,255,0.5) !important; }

/* ── Badges ─────────────────────────────────────────────── */
.badge {
    font-size: .65rem !important;
    font-weight: 700 !important;
    padding: 4px 8px !important;
    border-radius: 6px !important;
    letter-spacing: .3px !important;
}

/* ── Page Header ─────────────────────────────────────────── */
.page-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 24px;
    flex-wrap: wrap;
    gap: 12px;
}
.page-title {
    font-size: 1.3rem;
    font-weight: 800;
    color: var(--dark);
    letter-spacing: -.3px;
    margin: 0;
}
.page-subtitle {
    font-size: .78rem;
    color: var(--muted);
    margin: 3px 0 0;
}

/* Section label */
.section-label {
    font-size: .6rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1.5px;
    color: var(--muted);
    margin-bottom: 12px;
}

/* ── Leaderboard ─────────────────────────────────────────── */
.lb-row {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 20px;
    border-bottom: 1px solid rgba(241,245,249,0.6);
    transition: background .15s;
}
.lb-row:hover { background: rgba(255,255,255,0.4); }
.lb-avatar {
    width: 34px; height: 34px;
    border-radius: 9px;
    display: flex; align-items: center; justify-content: center;
    font-weight: 700; font-size: .78rem; color: #fff;
    flex-shrink: 0;
}

/* ── Alert / Toast ───────────────────────────────────────── */
.alert {
    border-radius: var(--radius-sm) !important;
    border: 1px solid transparent !important;
    backdrop-filter: blur(8px);
}
.alert-success { background: rgba(16,185,129,.12) !important; border-color: rgba(16,185,129,.25) !important; color: #065f46 !important; }
.alert-danger  { background: rgba(239,68,68,.10)  !important; border-color: rgba(239,68,68,.25)  !important; color: #991b1b !important; }
.alert-warning { background: rgba(245,158,11,.12) !important; border-color: rgba(245,158,11,.25) !important; color: #92400e !important; }
.alert-info    { background: rgba(14,165,233,.10)  !important; border-color: rgba(14,165,233,.25) !important; color: #0c4a6e !important; }

/* ── Modals ──────────────────────────────────────────────── */
.modal-content {
    background: rgba(255,255,255,0.88) !important;
    backdrop-filter: blur(24px) !important;
    border: 1px solid rgba(255,255,255,0.7) !important;
    border-radius: 18px !important;
    box-shadow: 0 32px 80px rgba(15,23,42,0.18) !important;
}
.modal-header { border-bottom: 1px solid rgba(226,232,240,0.5) !important; }
.modal-footer { border-top: 1px solid rgba(226,232,240,0.5) !important; }

/* ── Pagination ──────────────────────────────────────────── */
.pagination .page-link {
    background: rgba(255,255,255,0.6) !important;
    border: 1px solid rgba(203,213,225,0.5) !important;
    color: var(--text) !important;
    border-radius: 8px !important;
    margin: 0 2px !important;
    font-size: .78rem !important;
}
.pagination .page-link:hover { background: rgba(255,255,255,0.9) !important; }
.pagination .active .page-link { background: var(--primary) !important; border-color: var(--primary) !important; color: #fff !important; }

/* ── Scrollbar ───────────────────────────────────────────── */
::-webkit-scrollbar { width: 6px; height: 6px; }
::-webkit-scrollbar-track { background: transparent; }
::-webkit-scrollbar-thumb { background: rgba(100,116,139,0.3); border-radius: 3px; }
::-webkit-scrollbar-thumb:hover { background: rgba(100,116,139,0.5); }

/* ── Utilities ───────────────────────────────────────────── */
.fw-600  { font-weight: 600 !important; }
.fw-700  { font-weight: 700 !important; }
.fw-800  { font-weight: 800 !important; }
.text-primary { color: var(--primary) !important; }
.text-success { color: var(--success) !important; }
.text-warning { color: var(--warning) !important; }
.text-danger  { color: var(--danger)  !important; }
.text-muted   { color: var(--muted)   !important; }

/* Code tags */
code {
    background: rgba(241,245,249,0.8) !important;
    color: var(--primary) !important;
    padding: 2px 7px !important;
    border-radius: 5px !important;
    font-size: .78rem !important;
}

/* ── Responsive ──────────────────────────────────────────── */
@media (max-width: 768px) {
    .sidebar { transform: translateX(-100%); transition: transform .3s; }
    .sidebar.open { transform: translateX(0); }
    .main-content { margin-left: 0; }
}

</style>
<style>
/* Page transition */
.page-content { animation: fadeIn .2s ease; }
@keyframes fadeIn { from { opacity:0; transform:translateY(4px); } to { opacity:1; transform:none; } }
</style>
</head>
<body>

{{-- ── SIDEBAR ── --}}
<aside class="sidebar" id="sidebar">

    {{-- Logo --}}
    <div class="sidebar-logo">
        <div class="d-flex align-items-center gap-2">
            @php $appSettings = \App\Models\InvoiceSetting::getSettings(); @endphp
            @if($appSettings->logo_path)
            <img src="{{ asset('storage/'.$appSettings->logo_path) }}"
                 style="height:36px;width:auto;object-fit:contain;border-radius:6px;"
                 alt="Speedaf Logo">
            @else
            <div style="width:32px;height:32px;border-radius:9px;background:linear-gradient(135deg,#ff8300,#ffb347);display:flex;align-items:center;justify-content:center;">
                <i class="bi bi-box-seam-fill" style="color:#fff;font-size:.9rem;"></i>
            </div>
            @endif
            <div>
                <div class="sidebar-logo-text">Speedaf</div>
                <div class="sidebar-logo-sub">CRM System</div>
            </div>
        </div>
    </div>

    {{-- Main Nav --}}
    <div class="sidebar-section-label">Main</div>

    <a href="{{ route('dashboard') }}" class="sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
        <i class="bi bi-grid-1x2-fill"></i> Dashboard
    </a>

    <a href="{{ route('customers.index') }}" class="sidebar-link {{ request()->routeIs('customers*') ? 'active' : '' }}">
        <i class="bi bi-people-fill"></i> Customers
    </a>

    <a href="{{ route('inquiries.index') }}" class="sidebar-link {{ request()->routeIs('inquiries*') ? 'active' : '' }}">
        <i class="bi bi-chat-dots-fill"></i> Inquiries
    </a>

    <a href="{{ route('quotations.index') }}" class="sidebar-link {{ request()->routeIs('quotations*') ? 'active' : '' }}">
        <i class="bi bi-file-text-fill"></i> Quotations
    </a>

    {{-- Operations --}}
    <div class="sidebar-section-label" style="margin-top:8px;">Operations</div>

    <a href="{{ route('orders.index') }}" class="sidebar-link {{ request()->routeIs('orders*') ? 'active' : '' }}">
        <i class="bi bi-box-seam-fill"></i> Orders
    </a>

    <a href="{{ route('shipments.index') }}" class="sidebar-link {{ request()->routeIs('shipments*') ? 'active' : '' }}">
        <i class="bi bi-truck-front-fill"></i> Shipments
    </a>

    <a href="{{ route('invoices.index') }}" class="sidebar-link {{ request()->routeIs('invoices*') ? 'active' : '' }}">
        <i class="bi bi-receipt-cutoff"></i> Invoices
    </a>

    {{-- Support --}}
    <div class="sidebar-section-label" style="margin-top:8px;">Support</div>

    <a href="{{ route('alerts.index') }}" class="sidebar-link {{ request()->routeIs('alerts*') ? 'active' : '' }}">
        <i class="bi bi-bell-fill"></i> Alerts
        @php
        try {
            $alertCount = \App\Models\Order::whereIn('status',['pending','shipment_inbound','clearance_in_process','delivery_to_airport','flight_departed','customs','khi_warehouse','payment_received','departed_for_tcs'])->where('updated_at','<',now()->subDays(2))->count();
        } catch(\Exception $e) { $alertCount = 0; }
        @endphp
        @if($alertCount > 0)
        <span class="badge ms-auto" style="background:rgba(239,68,68,.9);color:#fff;font-size:.58rem;">{{ $alertCount }}</span>
        @endif
    </a>
    <a href="{{ route('tracking.index') }}" class="sidebar-link {{ request()->routeIs('tracking*') ? 'active' : '' }}">
        <i class="bi bi-geo-alt-fill"></i> Track Shipment
    </a>
    <a href="{{ route('crm-tickets.index') }}" class="sidebar-link {{ request()->routeIs('crm-tickets*') ? 'active' : '' }}">
        <i class="bi bi-headset"></i> Support Tickets
        @php try { $openT = \App\Models\CrmTicket::where('created_by',auth()->id())->whereIn('status',['open','in_progress'])->count(); } catch(\Exception $e) { $openT = 0; } @endphp
        @if($openT > 0)
        <span class="badge ms-auto" style="background:rgba(239,68,68,.9);color:#fff;font-size:.58rem;">{{ $openT }}</span>
        @endif
    </a>

    {{-- Admin --}}
    @if(auth()->user()->isAdmin() || auth()->user()->isFinance())
    <div class="sidebar-section-label" style="margin-top:8px;">Management</div>

    <a href="{{ route('sales.performance') }}" class="sidebar-link {{ request()->routeIs('sales*') ? 'active' : '' }}">
        <i class="bi bi-bar-chart-line-fill"></i> Sales Performance
    </a>
    <a href="{{ route('reports.index') }}" class="sidebar-link {{ request()->routeIs('reports*') ? 'active' : '' }}">
        <i class="bi bi-bar-chart-fill"></i> Reports
    </a>

    <a href="{{ route('employees.index') }}" class="sidebar-link {{ request()->routeIs('employees*') ? 'active' : '' }}">
        <i class="bi bi-person-badge-fill"></i> Employees
    </a>

    <a href="{{ route('invoices.settings') }}" class="sidebar-link {{ request()->routeIs('invoice-settings*') ? 'active' : '' }}">
        <i class="bi bi-sliders"></i> Invoice Settings
    </a>

    <a href="{{ route('settings.index') }}" class="sidebar-link {{ request()->routeIs('settings*') ? 'active' : '' }}">
        <i class="bi bi-gear-fill"></i> Settings
    </a>
    @endif

    {{-- User footer --}}
    <div class="sidebar-user">
        <div class="d-flex align-items-center gap-2">
            <div class="sidebar-user-avatar">{{ strtoupper(substr(auth()->user()->name,0,2)) }}</div>
            <div style="flex:1;min-width:0;">
                <div class="sidebar-user-name text-truncate">{{ auth()->user()->name }}</div>
                <div class="sidebar-user-role">{{ auth()->user()->role_label ?? 'Staff' }}</div>
            </div>
            <a href="{{ route('logout') }}" onclick="event.preventDefault();document.getElementById('lf').submit();"
               style="color:rgba(255,255,255,.3);font-size:.85rem;" title="Logout">
                <i class="bi bi-box-arrow-right"></i>
            </a>
            <form id="lf" action="{{ route('logout') }}" method="POST" style="display:none;">@csrf</form>
        </div>
    </div>
</aside>

{{-- ── MAIN ── --}}
<div class="main-content">

    {{-- Topbar --}}
    <div class="topbar">
        <div class="d-flex align-items-center gap-3">
            <button class="btn btn-sm d-md-none" onclick="document.getElementById('sidebar').classList.toggle('open')"
                    style="background:rgba(255,255,255,0.5);border:1px solid rgba(203,213,225,0.5);border-radius:8px;padding:5px 9px;">
                <i class="bi bi-list" style="font-size:1rem;"></i>
            </button>
            <div class="topbar-title">@yield('title','Dashboard')</div>
        </div>
        <div class="topbar-actions">
            {{-- Quick search --}}
            <div class="input-group" style="width:200px;">
                <span class="input-group-text border-end-0 py-1" style="background:rgba(255,255,255,0.5);"><i class="bi bi-search" style="font-size:.78rem;color:#94a3b8;"></i></span>
                <input type="text" class="form-control border-start-0 py-1" placeholder="Search..." style="font-size:.78rem;height:34px;background:rgba(255,255,255,0.5);">
            </div>
            {{-- New order quick --}}
            <a href="{{ route('orders.create') }}" class="btn btn-crm btn-sm py-1" style="font-size:.78rem;height:34px;display:flex;align-items:center;">
                <i class="bi bi-plus me-1"></i>Order
            </a>
            {{-- Profile --}}
            <div class="dropdown">
                <button class="btn btn-sm dropdown-toggle" style="background:rgba(255,255,255,0.6);border:1px solid rgba(203,213,225,0.5);border-radius:9px;height:34px;font-size:.78rem;font-weight:600;">
                    {{ explode(' ',auth()->user()->name)[0] }}
                </button>
                <ul class="dropdown-menu dropdown-menu-end" style="font-size:.82rem;border-radius:12px;border:1px solid rgba(255,255,255,0.6);background:rgba(255,255,255,0.92);backdrop-filter:blur(16px);box-shadow:0 16px 48px rgba(15,23,42,.12);">
                    <li><a class="dropdown-item" href="{{ route('profile') }}"><i class="bi bi-person me-2"></i>Profile</a></li>
                    <li><hr class="dropdown-divider" style="border-color:rgba(203,213,225,0.4);"></li>
                    <li>
                        <a class="dropdown-item text-danger" href="{{ route('logout') }}"
                           onclick="event.preventDefault();document.getElementById('lf').submit();">
                            <i class="bi bi-box-arrow-right me-2"></i>Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </div>

    {{-- Page Content --}}
    <div class="page-content">

        {{-- Flash messages --}}
        @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show mb-4" role="alert" style="border-radius:12px;">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        @endif
        @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert" style="border-radius:12px;">
            <i class="bi bi-exclamation-circle-fill me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        @endif
        @if(session('info'))
        <div class="alert alert-info alert-dismissible fade show mb-4" role="alert" style="border-radius:12px;">
            <i class="bi bi-info-circle-fill me-2"></i>{{ session('info') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        @endif

        @yield('content')
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// CSRF for AJAX
$.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });
// Auto dismiss alerts
setTimeout(() => { document.querySelectorAll('.alert').forEach(a => { try { bootstrap.Alert.getOrCreateInstance(a).close(); } catch(e){} }); }, 4000);
</script>
@stack('scripts')
</body>
</html>
