<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — Speedaf CRM</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Select2 -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet">

    <style>
        :root {
            --crm-primary:    #1a56db;
            --crm-primary-d:  #1246c0;
            --crm-secondary:  #0ea5e9;
            --crm-accent:     #f59e0b;
            --crm-success:    #10b981;
            --crm-danger:     #ef4444;
            --crm-sidebar-bg: #0f172a;
            --crm-sidebar-w:  260px;
            --crm-topbar-h:   64px;
            --crm-text:       #1e293b;
            --crm-muted:      #64748b;
            --crm-border:     #e2e8f0;
            --crm-card-bg:    #ffffff;
            --crm-body-bg:    #f1f5f9;
        }

        * { box-sizing: border-box; }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--crm-body-bg);
            color: var(--crm-text);
            min-height: 100vh;
        }

        /* ── SIDEBAR ─────────────────────────────── */
        .crm-sidebar {
            position: fixed; top: 0; left: 0;
            width: var(--crm-sidebar-w);
            height: 100vh;
            background: var(--crm-sidebar-bg);
            display: flex; flex-direction: column;
            z-index: 1040;
            transition: transform .25s ease;
            overflow-y: auto;
            scrollbar-width: none;
        }
        .crm-sidebar::-webkit-scrollbar { display: none; }

        .sidebar-brand {
            padding: 20px 20px 16px;
            border-bottom: 1px solid rgba(255,255,255,.08);
        }
        .sidebar-brand .brand-logo {
            display: flex; align-items: center; gap: 10px;
            text-decoration: none;
        }
        .brand-icon {
            width: 40px; height: 40px; border-radius: 10px;
            background: linear-gradient(135deg, var(--crm-primary), var(--crm-secondary));
            display: flex; align-items: center; justify-content: center;
            font-size: 1.2rem; color: #fff; flex-shrink: 0;
        }
        .brand-text { line-height: 1; }
        .brand-name {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-weight: 800; font-size: .95rem; color: #fff; letter-spacing: -.3px;
        }
        .brand-sub { font-size: .68rem; color: #94a3b8; letter-spacing: .5px; text-transform: uppercase; }

        .sidebar-nav { padding: 12px 12px; flex: 1; }
        .nav-section-label {
            font-size: .65rem; font-weight: 600; letter-spacing: 1px;
            text-transform: uppercase; color: #475569;
            padding: 16px 8px 6px; margin: 0;
        }
        .sidebar-link {
            display: flex; align-items: center; gap: 10px;
            padding: 9px 12px; border-radius: 8px;
            color: #94a3b8; text-decoration: none;
            font-size: .85rem; font-weight: 500;
            transition: all .15s; margin-bottom: 2px;
        }
        .sidebar-link:hover { background: rgba(255,255,255,.07); color: #e2e8f0; }
        .sidebar-link.active { background: var(--crm-primary); color: #fff; }
        .sidebar-link .bi { font-size: 1rem; flex-shrink: 0; }
        .sidebar-link .badge { margin-left: auto; font-size: .65rem; }

        .sidebar-footer {
            padding: 12px; border-top: 1px solid rgba(255,255,255,.08);
        }
        .sidebar-user {
            display: flex; align-items: center; gap: 10px;
            padding: 8px 10px; border-radius: 8px;
            cursor: pointer; text-decoration: none;
            transition: background .15s;
        }
        .sidebar-user:hover { background: rgba(255,255,255,.07); }
        .sidebar-user img { width: 34px; height: 34px; border-radius: 50%; object-fit: cover; }
        .sidebar-user .user-info { flex: 1; min-width: 0; }
        .sidebar-user .user-name { font-size: .82rem; font-weight: 600; color: #e2e8f0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .sidebar-user .user-role { font-size: .7rem; color: #64748b; }

        /* ── TOPBAR ─────────────────────────────── */
        .crm-topbar {
            position: fixed; top: 0; left: var(--crm-sidebar-w); right: 0;
            height: var(--crm-topbar-h);
            background: #fff; border-bottom: 1px solid var(--crm-border);
            display: flex; align-items: center; gap: 16px;
            padding: 0 24px; z-index: 1030;
        }
        .topbar-toggle {
            display: none; background: none; border: none;
            font-size: 1.3rem; color: var(--crm-muted); cursor: pointer;
            padding: 4px 8px; border-radius: 6px;
        }
        .topbar-toggle:hover { background: var(--crm-body-bg); }
        .topbar-search {
            flex: 1; max-width: 400px;
            position: relative;
        }
        .topbar-search input {
            padding-left: 36px; border-radius: 8px; border: 1px solid var(--crm-border);
            background: var(--crm-body-bg); font-size: .85rem;
            height: 38px; width: 100%;
        }
        .topbar-search input:focus { outline: none; border-color: var(--crm-primary); background: #fff; box-shadow: 0 0 0 3px rgba(26,86,219,.1); }
        .topbar-search .bi { position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: var(--crm-muted); }
        .topbar-actions { margin-left: auto; display: flex; align-items: center; gap: 8px; }
        .topbar-btn {
            width: 38px; height: 38px; border-radius: 8px; border: 1px solid var(--crm-border);
            background: #fff; color: var(--crm-muted); display: flex; align-items: center;
            justify-content: center; cursor: pointer; position: relative; transition: all .15s;
            text-decoration: none;
        }
        .topbar-btn:hover { border-color: var(--crm-primary); color: var(--crm-primary); background: rgba(26,86,219,.05); }
        .topbar-btn .notif-badge {
            position: absolute; top: -4px; right: -4px;
            background: var(--crm-danger); color: #fff;
            font-size: .6rem; font-weight: 700;
            width: 16px; height: 16px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
        }

        /* ── MAIN CONTENT ─────────────────────────── */
        .crm-main {
            margin-left: var(--crm-sidebar-w);
            padding-top: var(--crm-topbar-h);
            min-height: 100vh;
        }
        .crm-content { padding: 24px; }

        /* ── CARDS ─────────────────────────────── */
        .card { border: 1px solid var(--crm-border); border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,.06); }
        .card-header { background: #fff; border-bottom: 1px solid var(--crm-border); border-radius: 12px 12px 0 0 !important; }

        /* ── STAT CARDS ─────────────────────────── */
        .stat-card {
            border-radius: 14px; border: 1px solid var(--crm-border);
            background: #fff; padding: 20px 22px;
            position: relative; overflow: hidden;
            transition: transform .2s, box-shadow .2s;
        }
        .stat-card:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(0,0,0,.08); }
        .stat-card .stat-icon {
            width: 48px; height: 48px; border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.3rem; margin-bottom: 14px;
        }
        .stat-card .stat-value { font-size: 2rem; font-weight: 700; line-height: 1; margin-bottom: 4px; }
        .stat-card .stat-label { font-size: .8rem; color: var(--crm-muted); font-weight: 500; }
        .stat-card .stat-trend { font-size: .75rem; margin-top: 10px; }
        .stat-card .stat-trend.up { color: var(--crm-success); }
        .stat-card .stat-trend.neutral { color: var(--crm-muted); }

        .stat-primary .stat-icon { background: rgba(26,86,219,.1); color: var(--crm-primary); }
        .stat-success .stat-icon { background: rgba(16,185,129,.1); color: var(--crm-success); }
        .stat-warning .stat-icon { background: rgba(245,158,11,.1); color: var(--crm-accent); }
        .stat-info    .stat-icon { background: rgba(14,165,233,.1); color: var(--crm-secondary); }
        .stat-danger  .stat-icon { background: rgba(239,68,68,.1); color: var(--crm-danger); }
        .stat-purple  .stat-icon { background: rgba(139,92,246,.1); color: #8b5cf6; }

        /* ── PAGE HEADER ─────────────────────────── */
        .page-header {
            display: flex; align-items: center; justify-content: space-between;
            margin-bottom: 24px; flex-wrap: wrap; gap: 12px;
        }
        .page-title { font-family: 'Plus Jakarta Sans', sans-serif; font-size: 1.4rem; font-weight: 700; margin: 0; }
        .page-subtitle { font-size: .82rem; color: var(--crm-muted); margin: 2px 0 0; }

        /* ── TABLES ─────────────────────────────── */
        .table { font-size: .85rem; }
        .table th { font-weight: 600; font-size: .75rem; text-transform: uppercase; letter-spacing: .5px; color: var(--crm-muted); border-top: none; }
        .table td { vertical-align: middle; }
        .table > :not(caption) > * > * { padding: 12px 16px; }

        /* ── BADGES ─────────────────────────────── */
        .status-badge {
            display: inline-flex; align-items: center; gap: 5px;
            padding: 4px 10px; border-radius: 20px; font-size: .72rem; font-weight: 600;
        }
        .status-badge::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: currentColor; }

        /* ── SHIPMENT TRACKER ─────────────────────── */
        .track-steps { display: flex; align-items: center; }
        .track-step { flex: 1; text-align: center; position: relative; }
        .track-step::before {
            content: ''; position: absolute; top: 18px; left: -50%; right: 50%;
            height: 3px; background: var(--crm-border);
        }
        .track-step:first-child::before { display: none; }
        .track-step.done::before { background: var(--crm-primary); }
        .track-step-icon {
            width: 38px; height: 38px; border-radius: 50%; margin: 0 auto 6px;
            display: flex; align-items: center; justify-content: center;
            font-size: .9rem; border: 3px solid var(--crm-border);
            background: #fff; position: relative; z-index: 1;
        }
        .track-step.done .track-step-icon { border-color: var(--crm-primary); background: var(--crm-primary); color: #fff; }
        .track-step.active .track-step-icon { border-color: var(--crm-primary); color: var(--crm-primary); }
        .track-step-label { font-size: .7rem; font-weight: 500; color: var(--crm-muted); }
        .track-step.done .track-step-label, .track-step.active .track-step-label { color: var(--crm-primary); font-weight: 600; }

        /* ── MOBILE ─────────────────────────────── */
        @media (max-width: 991.98px) {
            .crm-sidebar { transform: translateX(-100%); }
            .crm-sidebar.open { transform: translateX(0); }
            .crm-topbar { left: 0; }
            .topbar-toggle { display: flex; }
            .crm-main { margin-left: 0; }
            .sidebar-overlay {
                display: none; position: fixed; inset: 0;
                background: rgba(0,0,0,.5); z-index: 1039;
            }
            .sidebar-overlay.show { display: block; }
        }
        @media (max-width: 576px) {
            .crm-content { padding: 16px; }
            .stat-value { font-size: 1.6rem !important; }
        }

        /* ── UTILITIES ─────────────────────────── */
        .text-crm-primary { color: var(--crm-primary) !important; }
        .bg-crm-primary   { background: var(--crm-primary) !important; }
        .btn-crm { background: var(--crm-primary); color: #fff; border: none; }
        .btn-crm:hover { background: var(--crm-primary-d); color: #fff; }
        .avatar-sm { width: 32px; height: 32px; border-radius: 50%; object-fit: cover; }
        .avatar-md { width: 42px; height: 42px; border-radius: 50%; object-fit: cover; }
        .rotate-0 { transform: rotate(0deg); }
        .fw-600 { font-weight: 600; }
    </style>

    @stack('styles')
</head>
<body>

<!-- Sidebar Overlay (mobile) -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

<!-- SIDEBAR -->
<aside class="crm-sidebar" id="crmSidebar">
    <div class="sidebar-brand">
        <a class="brand-logo" href="{{ route('dashboard') }}">
            <div class="brand-icon"><i class="bi bi-box-seam-fill"></i></div>
            <div class="brand-text">
                <div class="brand-name">Speedaf CRM</div>
                <div class="brand-sub">Logistics Management</div>
            </div>
        </a>
    </div>

    <nav class="sidebar-nav">
        <p class="nav-section-label">Overview</p>
        <a href="{{ route('dashboard') }}" class="sidebar-link {{ request()->routeIs('dashboard*') ? 'active' : '' }}">
            <i class="bi bi-grid-1x2-fill"></i> Dashboard
        </a>

        <p class="nav-section-label">Operations</p>
        <a href="{{ route('customers.index') }}" class="sidebar-link {{ request()->routeIs('customers*') ? 'active' : '' }}">
            <i class="bi bi-people-fill"></i> Customers
        </a>
        <a href="{{ route('inquiries.index') }}" class="sidebar-link {{ request()->routeIs('inquiries*') ? 'active' : '' }}">
            <i class="bi bi-chat-square-dots-fill"></i> Inquiries
            @php $followCount = \App\Models\Inquiry::where('follow_up_date', today())->whereNotIn('status',['confirmed','lost'])->count() @endphp
            @if($followCount > 0)
                <span class="badge bg-warning text-dark">{{ $followCount }}</span>
            @endif
        </a>
        <a href="{{ route('quotations.index') }}" class="sidebar-link {{ request()->routeIs('quotations*') ? 'active' : '' }}">
            <i class="bi bi-file-earmark-text-fill"></i> Quotations
        </a>
        <a href="{{ route('shipments.index') }}" class="sidebar-link {{ request()->routeIs('shipments*') ? 'active' : '' }}">
            <i class="bi bi-truck-front-fill"></i> Shipments
        </a>
        <a href="{{ route('orders.index') }}" class="sidebar-link {{ request()->routeIs('orders*') ? 'active' : '' }}">
            <i class="bi bi-box-seam-fill"></i> Orders
        </a>

        <p class="nav-section-label">Analytics</p>
        <a href="{{ route('crm-tickets.index') }}" class="sidebar-link {{ request()->routeIs('crm-tickets*') ? 'active' : '' }}">
                    <i class="bi bi-ticket-perforated-fill"></i> Support Tickets
                </a>
                <a href="{{ route('reports.index') }}" class="sidebar-link {{ request()->routeIs('reports*') ? 'active' : '' }}">
            <i class="bi bi-bar-chart-fill"></i> Reports
        </a>
        <a href="{{ route('notifications.index') }}" class="sidebar-link {{ request()->routeIs('notifications*') ? 'active' : '' }}">
            <i class="bi bi-bell-fill"></i> Notifications
            @php $unread = 0 @endphp
            @if($unread > 0)
                <span class="badge bg-danger">{{ $unread }}</span>
            @endif
        </a>

        @if(auth()->user()->isAdmin())
        <p class="nav-section-label">Admin</p>
        <a href="{{ route('employees.index') }}" class="sidebar-link {{ request()->routeIs('employees*') ? 'active' : '' }}">
            <i class="bi bi-person-badge-fill"></i> Employees
        </a>
        <a href="{{ route('audit-logs.index') }}" class="sidebar-link {{ request()->routeIs('audit-logs*') ? 'active' : '' }}">
            <i class="bi bi-journal-text"></i> Audit Logs
        </a>
        <a href="{{ route('settings.index') }}" class="sidebar-link {{ request()->routeIs('settings*') ? 'active' : '' }}">
            <i class="bi bi-gear-fill"></i> Settings
        </a>
        @endif
    </nav>

    <div class="sidebar-footer">
        <a href="{{ route('profile') }}" class="sidebar-user">
            <img src="{{ auth()->user()->avatar_url }}" alt="avatar">
            <div class="user-info">
                <div class="user-name">{{ auth()->user()->name }}</div>
                <div class="user-role">{{ ucfirst(auth()->user()->role) }}</div>
            </div>
            <i class="bi bi-chevron-right" style="color:#475569; font-size:.75rem;"></i>
        </a>
    </div>
</aside>

<!-- TOPBAR -->
<header class="crm-topbar">
    <button class="topbar-toggle" onclick="toggleSidebar()">
        <i class="bi bi-list"></i>
    </button>

    <div class="topbar-search">
        <i class="bi bi-search"></i>
        <input type="text" placeholder="Search customers, shipments..." id="globalSearch" autocomplete="off">
    </div>

    <div class="topbar-actions">
        <!-- Notifications -->
        <a href="{{ route('notifications.index') }}" class="topbar-btn">
            <i class="bi bi-bell"></i>
            @if(isset($unread) && $unread > 0)
                <span class="notif-badge">{{ $unread > 9 ? '9+' : $unread }}</span>
            @endif
        </a>

        <!-- Profile dropdown -->
        <div class="dropdown">
            <button class="topbar-btn" data-bs-toggle="dropdown">
                <img src="{{ auth()->user()->avatar_url }}" alt="" class="avatar-sm">
            </button>
            <ul class="dropdown-menu dropdown-menu-end" style="min-width:200px; border-radius:12px; border: 1px solid var(--crm-border); box-shadow: 0 10px 30px rgba(0,0,0,.1);">
                <li class="px-3 py-2 border-bottom">
                    <div class="fw-600 text-sm">{{ auth()->user()->name }}</div>
                    <div style="font-size:.75rem; color:var(--crm-muted);">{{ auth()->user()->email }}</div>
                </li>
                <li><a class="dropdown-item" href="{{ route('profile') }}"><i class="bi bi-person me-2"></i>Profile</a></li>
                @if(auth()->user()->isAdmin())
                <li><a class="dropdown-item" href="{{ route('settings.index') }}"><i class="bi bi-gear me-2"></i>Settings</a></li>
                @endif
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="dropdown-item text-danger">
                            <i class="bi bi-box-arrow-right me-2"></i>Sign Out
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>

<!-- MAIN -->
<main class="crm-main">
    <div class="crm-content">

        {{-- Flash messages --}}
        @if(session('success'))
        <div class="alert alert-success alert-dismissible d-flex align-items-center mb-3" role="alert" style="border-radius:10px; border:none; background:rgba(16,185,129,.1); color:#065f46;">
            <i class="bi bi-check-circle-fill me-2"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        @endif
        @if(session('error'))
        <div class="alert alert-danger alert-dismissible d-flex align-items-center mb-3" role="alert" style="border-radius:10px;">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        @endif

        @yield('content')
    </div>
</main>

<!-- Scripts -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<script>
// Sidebar toggle
function toggleSidebar() {
    document.getElementById('crmSidebar').classList.toggle('open');
    document.getElementById('sidebarOverlay').classList.toggle('show');
}
function closeSidebar() {
    document.getElementById('crmSidebar').classList.remove('open');
    document.getElementById('sidebarOverlay').classList.remove('show');
}

// Global search
$('#globalSearch').on('keyup', function() {
    const q = $(this).val();
    if (q.length < 2) return;
    $.get('/customers/search?q=' + encodeURIComponent(q), function(data) {
        // Basic implementation — extend with dropdown
        console.log(data);
    });
});

// Initialize Select2
$(document).ready(function() {
    $('.select2').select2({ theme: 'bootstrap-5' });
    $('[data-bs-toggle="tooltip"]').tooltip();
});

// CSRF for AJAX
$.ajaxSetup({
    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') }
});
</script>
@stack('scripts')
</body>
</html>
