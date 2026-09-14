<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title','Dashboard') — Speedaf CRM</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
<style>
/* ============================================================
   SPEEDAF CRM — GLASSMORPHISM PROFESSIONAL THEME
   ============================================================ */

:root {
    --primary:      #ff6a00;
    --primary-dark: #cc5500;
    --primary-light:#fff3e8;
    --primary-50:   #fff3e8;
    --primary-100:  #ffe0c2;
    --secondary:    #16150f;
    --success:      #10b981;
    --warning:      #f59e0b;
    --danger:       #ef4444;
    --info:         #0ea5e9;
    --dark:         #16150f;
    --text:         #16150f;
    --text-muted:   #6b6a60;
    --border:       #e2ddd0;
    --bg:           #f6f4ee;
    --card:         #ffffff;
    --shadow-sm:    0 1px 3px rgba(0,0,0,.06), 0 1px 2px rgba(0,0,0,.04);
    --shadow:       0 4px 16px rgba(0,0,0,.06);
    --shadow-md:    0 8px 32px rgba(0,0,0,.08);
    --radius:       12px;
    --radius-sm:    8px;
    --sidebar-w:    248px;
    --font:         'Manrope', -apple-system, BlinkMacSystemFont, sans-serif;
}

*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
html { font-size: 14px; }

body {
    font-family: var(--font);
    background: var(--bg);
    color: var(--text);
    min-height: 100vh;
}

/* ── SIDEBAR ─────────────────────────────── */
.sidebar {
    position: fixed;
    top: 0; left: 0; bottom: 0;
    width: var(--sidebar-w);
    background: #16181d;
    border-right: none;
    z-index: 100;
    display: flex;
    flex-direction: column;
    overflow-y: auto;
    overflow-x: hidden;
    box-shadow: 2px 0 16px rgba(0,0,0,.25);
}
.sidebar::-webkit-scrollbar { width: 3px; }
.sidebar::-webkit-scrollbar-thumb { background: rgba(255,255,255,.1); border-radius: 2px; }

/* Logo — orange slanted block like mockup */
.sidebar-logo {
    padding: 22px 20px 26px;
    border-bottom: none;
    background: linear-gradient(135deg, #ff6a00 0%, #ff8a3d 100%);
    clip-path: polygon(0 0, 100% 0, 100% 72%, 0 100%);
    margin-bottom: 4px;
    display: flex;
    align-items: center;
    gap: 10px;
}
.sidebar-logo-icon {
    width: 34px; height: 34px;
    background: #16150f;
    border-radius: 9px;
    display: flex; align-items: center; justify-content: center;
    color: #ff6a00;
    font-weight: 800;
    font-size: 1.15rem;
    flex-shrink: 0;
    box-shadow: 0 2px 8px rgba(0,0,0,.15);
}
.sidebar-logo-icon i { transform: rotate(-45deg); }
.sidebar-logo-text {
    font-size: 1.15rem;
    font-weight: 800;
    color: #fff;
    letter-spacing: -.3px;
    font-style: italic;
    line-height: 1;
}
.sidebar-logo-sub {
    font-size: .58rem;
    color: rgba(255,255,255,.85);
    text-transform: uppercase;
    letter-spacing: 2px;
    margin-top: 3px;
    font-weight: 600;
}

/* Nav sections */
.sidebar-section-label {
    font-size: .58rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1.8px;
    color: rgba(255,255,255,.28);
    padding: 16px 18px 6px;
}

.sidebar-link {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 12px;
    margin: 1px 10px;
    color: rgba(255,255,255,.62);
    text-decoration: none;
    font-size: .82rem;
    font-weight: 500;
    border-radius: 9px;
    transition: all .15s;
    position: relative;
}
.sidebar-link i { font-size: .9rem; width: 18px; text-align: center; color: rgba(255,255,255,.35); transition: color .15s; }
.sidebar-link:hover {
    color: #fff;
    background: rgba(255,255,255,.06);
}
.sidebar-link:hover i { color: #ff8a3d; }
.sidebar-link.active {
    color: #fff;
    background: linear-gradient(90deg, #ff6a00, #ff8a3d);
    font-weight: 700;
    box-shadow: 0 3px 12px rgba(255,131,0,.35);
}
.sidebar-link.active i { color: #fff; }
.sidebar-link.active::before { display: none; }

/* Need Help card */
.sidebar-help {
    margin: 10px 12px;
    background: rgba(255,131,0,.1);
    border: 1px solid rgba(255,131,0,.25);
    border-radius: 12px;
    padding: 12px 14px;
    display: flex;
    align-items: center;
    gap: 10px;
    text-decoration: none;
}
.sidebar-help i { color: #ff8a3d; font-size: 1.2rem; }
.sidebar-help-title { font-size: .76rem; font-weight: 700; color: #ff8a3d; line-height: 1.2; }
.sidebar-help-sub { font-size: .66rem; color: rgba(255,255,255,.45); }

.nav-cat-btn {
    background: #f1f5f9;
    border: 1px solid #e2e8f0;
    color: #475569;
    font-size: .72rem;
    font-weight: 700;
    padding: 7px 12px;
    border-radius: 8px;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 6px;
    transition: all .15s;
    white-space: nowrap;
}
.nav-cat-btn i { font-size: .8rem; }
.nav-cat-btn:hover {
    background: #e2e8f0;
    color: #0f172a;
}
.nav-cat-btn.active-cat {
    background: #ff6a00;
    border-color: #ff6a00;
    color: #fff;
    box-shadow: 0 2px 8px rgba(255,131,0,.4);
}

.history-bar {
    display: flex;
    align-items: center;
    gap: 6px;
    padding: 6px 28px;
    background: #fafafa;
    border-bottom: 1px solid var(--border);
    overflow-x: auto;
    white-space: nowrap;
}
.history-bar::-webkit-scrollbar { height: 3px; }
.history-tab {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    background: #fff;
    border: 1px solid #e2e8f0;
    color: #64748b;
    font-size: .7rem;
    font-weight: 600;
    padding: 4px 10px;
    border-radius: 20px;
    text-decoration: none;
    white-space: nowrap;
    flex-shrink: 0;
    transition: all .15s;
}
.history-tab:hover { background: #f1f5f9; color: #0f172a; }
.history-tab.current-page {
    background: #fff3e8;
    border-color: #ffd8ad;
    color: #ff6a00;
    font-weight: 700;
}
.history-tab i { font-size: .65rem; }

/* User info at bottom */
.sidebar-user {
    margin: auto 12px 12px;
    padding: 12px 14px;
    border-top: none;
    background: rgba(255,255,255,.05);
    border: 1px solid rgba(255,255,255,.08);
    border-radius: 12px;
}
.sidebar-user-name { font-size: .8rem; font-weight: 600; color: #fff; }
.sidebar-user-role { font-size: .68rem; color: rgba(255,255,255,.35); text-transform: capitalize; }
.sidebar-user-avatar {
    width: 32px; height: 32px; border-radius: 8px;
    background: linear-gradient(135deg, var(--primary), #ffb347);
    color: #fff;
    display: flex; align-items: center; justify-content: center;
    font-weight: 700; font-size: .78rem;
    flex-shrink: 0;
}

/* ── MAIN CONTENT ─────────────────────────── */
.main-content {
    margin-left: var(--sidebar-w);
    min-height: 100vh;
    display: flex;
    flex-direction: column;
}

/* ── TOP BAR ──────────────────────────────── */
.topbar {
    position: sticky;
    top: 0;
    z-index: 90;
    background: rgba(255,255,255,.92);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    border-bottom: 1px solid var(--border);
    padding: 0 28px;
    height: 56px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    box-shadow: 0 1px 4px rgba(0,0,0,.04);
}

/* ── PAGE ─────────────────────────────────── */
.page-content {
    padding: 24px 28px;
    flex: 1;
}

/* ── PAGE HEADER ──────────────────────────── */
.page-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    margin-bottom: 24px;
    gap: 16px;
    flex-wrap: wrap;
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
    color: var(--text-muted);
    margin-top: 3px;
}

/* ── CARDS ────────────────────────────────── */
.card {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    box-shadow: var(--shadow-sm);
    transition: box-shadow .2s, border-color .2s;
}
.card:hover {
    box-shadow: var(--shadow);
    border-color: #ffd8ad;
}
.card-header {
    background: #fafafa;
    border-bottom: 1px solid var(--border);
    padding: 12px 20px;
}

/* ── KPI CARDS ────────────────────────────── */
.kpi-card {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 20px;
    display: flex;
    align-items: center;
    gap: 16px;
    box-shadow: var(--shadow-sm);
    transition: box-shadow .2s, border-color .2s, transform .2s;
}
.kpi-card:hover { box-shadow: var(--shadow-md); border-color: #ffd8ad; transform: translateY(-2px); }
.kpi-icon {
    width: 44px; height: 44px;
    border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.1rem;
    flex-shrink: 0;
}
.kpi-value { font-size: 1.6rem; font-weight: 800; color: var(--dark); line-height: 1; }
.kpi-label { font-size: .72rem; color: var(--text-muted); font-weight: 600; text-transform: uppercase; letter-spacing: .5px; margin-top: 3px; }
.kpi-change { font-size: .72rem; font-weight: 600; margin-top: 2px; }

/* ── BUTTONS ──────────────────────────────── */
.btn-crm {
    position: relative;
    overflow: hidden;
    background: var(--primary);
    color: #fff;
    border: none;
    padding: 8px 18px;
    border-radius: 8px;
    font-weight: 600;
    font-size: .82rem;
    cursor: pointer;
    transition: all .15s;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    text-decoration: none;
    box-shadow: 0 2px 8px rgba(255,106,0,.25);
}
.btn-crm::after {
    content: "";
    position: absolute;
    top: 0; left: -60%;
    width: 40%; height: 100%;
    background: linear-gradient(120deg, transparent, rgba(255,255,255,.35), transparent);
    transform: skewX(-20deg);
    transition: left .5s ease;
    pointer-events: none;
}
.btn-crm:hover::after { left: 130%; }
.btn-crm:hover {
    background: var(--primary-dark);
    color: #fff;
    box-shadow: 0 4px 12px rgba(255,106,0,.35);
    transform: translateY(-1px);
}
.btn-crm:active { transform: translateY(0) scale(.97); }

/* ── TABLES ───────────────────────────────── */
.table th {
    font-size: .68rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .8px;
    color: var(--text-muted);
    background: #fafafa;
    border-bottom: 1px solid var(--border);
    padding: 10px 12px;
}
.table td { border-color: #f8fafc; }
.table-hover tbody tr:hover { background: rgba(255,106,0,.05); }

/* ── BADGES ───────────────────────────────── */
.badge { font-weight: 600; letter-spacing: .3px; }
.bg-primary { background: var(--primary) !important; }

/* ── FORMS ────────────────────────────────── */
.form-control:focus, .form-select:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(255,131,0,.12);
}
.form-label { font-weight: 600; font-size: .82rem; color: var(--text); }

/* ── PAGINATION ───────────────────────────── */
.page-link { color: var(--primary); }
.page-item.active .page-link { background: var(--primary); border-color: var(--primary); }

/* ── ALERTS ───────────────────────────────── */
.alert-success { background: #f0fdf4; border-color: #bbf7d0; color: #15803d; }
.alert-danger  { background: #fff1f2; border-color: #fecdd3; color: #dc2626; }

/* ── MOBILE ───────────────────────────────── */
@media (max-width: 768px) {
    .sidebar { transform: translateX(-100%); transition: transform .3s; box-shadow: none; }
    .sidebar.open { transform: translateX(0); box-shadow: 4px 0 20px rgba(0,0,0,.15); }
    .main-content { margin-left: 0; }
    .page-content { padding: 16px; }
    .topbar { padding: 0 16px; }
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
        @php
            $appSettings = \App\Models\InvoiceSetting::getSettings();
            try { $customLogo = \App\Models\Setting::get('app_logo_path'); } catch (\Throwable $e) { $customLogo = null; }
        @endphp
        @if($customLogo)
        <img src="{{ asset('storage/'.$customLogo) }}" style="width:34px;height:34px;object-fit:contain;border-radius:9px;background:#fff;padding:3px;">
        @else
        <div class="sidebar-logo-icon"><i class="bi bi-send-fill"></i></div>
        @endif
        <div>
            <div class="sidebar-logo-text">Speedaf</div>
            <div class="sidebar-logo-sub">CRM System</div>
        </div>
    </div>

    @php
    $cat = 'home';
    if (request()->routeIs(['orders*','sea*']) && !request()->routeIs('invoice-settings*')) $cat = 'operations';
    elseif (request()->routeIs(['shipments*'])) $cat = 'settlement';
    elseif (request()->routeIs(['alerts*','tracking*','customer-lookup*','complaints*','crm-tickets*'])) $cat = 'support';
    elseif (request()->routeIs(['expenses*','invoices*']) && !request()->routeIs('invoice-settings*')) $cat = 'finance';
    elseif (request()->routeIs(['sales*','reports*'])) $cat = 'management';
    elseif (request()->routeIs(['branches*','employees*','lead-import*','invoice-settings*','settings*'])) $cat = 'hq';
    @endphp

    @if(auth()->user()->isOfficeBoy())
    {{-- OFFICE BOY: Only Expenses --}}
    <div class="sidebar-section-label">Main</div>
    <a href="{{ route('expenses.index') }}" class="sidebar-link {{ request()->routeIs('expenses*') ? 'active' : '' }}">
        <i class="bi bi-cash-stack"></i> My Expenses
    </a>
    @elseif(auth()->user()->isCustomerServiceDept())
    {{-- CS DEPARTMENT: Only Complaints --}}
    <div class="sidebar-section-label">Main</div>
    <a href="{{ route('dashboard') }}" class="sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
        <i class="bi bi-speedometer2"></i> Dashboard
    </a>
    <a href="{{ route('crm-tickets.index') }}" class="sidebar-link {{ request()->routeIs('crm-tickets*') ? 'active' : '' }}">
        <i class="bi bi-headset"></i> Customer Service
    </a>
    <a href="{{ route('whatsapp.index') }}" class="sidebar-link {{ request()->routeIs('whatsapp*') ? 'active' : '' }}">
        <i class="bi bi-whatsapp"></i> WhatsApp Inbox
        @php try { $waUnread = \App\Models\WhatsappConversation::sum('unread_count'); } catch(\Exception $e) { $waUnread = 0; } @endphp
        @if($waUnread > 0)
        <span class="badge ms-auto" style="background:rgba(37,211,102,.9);color:#fff;font-size:.58rem;">{{ $waUnread }}</span>
        @endif
    </a>
    <a href="{{ route('emails.index') }}" class="sidebar-link {{ request()->routeIs('emails*') ? 'active' : '' }}">
        <i class="bi bi-envelope-fill"></i> Emails
    </a>
    <a href="{{ route('complaints.index') }}" class="sidebar-link {{ request()->routeIs('complaints*') ? 'active' : '' }}">
        <i class="bi bi-chat-square-text"></i> Complaints
    </a>
    <a href="{{ route('tracking.index') }}" class="sidebar-link {{ request()->routeIs('tracking*') ? 'active' : '' }}">
        <i class="bi bi-geo-alt-fill"></i> Track Order
    </a>
    <a href="{{ route('customer-lookup.index') }}" class="sidebar-link {{ request()->routeIs('customer-lookup*') ? 'active' : '' }}">
        <i class="bi bi-person-lines-fill"></i> Customer Lookup
    </a>
    @else
    {{-- HOME --}}
    <div class="sidebar-group" data-category="home">
        <div class="sidebar-section-label">Main</div>
        <a href="{{ route('dashboard') }}" class="sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <i class="bi bi-grid-1x2-fill"></i> Dashboard
        </a>
        <a href="{{ route('customers.index') }}" class="sidebar-link {{ request()->routeIs('customers*') ? 'active' : '' }}">
            <i class="bi bi-people-fill"></i> Customers
        </a>
        {{-- Hidden from menu on request — data & pages still intact, just re-uncomment to bring back
        <a href="{{ route('inquiries.index') }}" class="sidebar-link {{ request()->routeIs('inquiries*') ? 'active' : '' }}">
            <i class="bi bi-chat-dots-fill"></i> Inquiries
        </a>
        <a href="{{ route('quotations.index') }}" class="sidebar-link {{ request()->routeIs('quotations*') ? 'active' : '' }}">
            <i class="bi bi-file-text-fill"></i> Quotations
        </a>
        <a href="{{ route('queries.index','air') }}" class="sidebar-link {{ request()->routeIs('queries.*') && request()->route('type')==='air' ? 'active' : '' }}">
            <i class="bi bi-airplane"></i> Air Queries
        </a>
        <a href="{{ route('queries.index','sea') }}" class="sidebar-link {{ request()->routeIs('queries.*') && request()->route('type')==='sea' ? 'active' : '' }}">
            <i class="bi bi-water"></i> Sea Queries
        </a>
        --}}
    </div>

    {{-- OPERATIONS --}}
    <div class="sidebar-group" data-category="operations">
        <div class="sidebar-section-label">Operations</div>
        <a href="{{ route('emails.index') }}" class="sidebar-link {{ request()->routeIs('emails*') ? 'active' : '' }}">
            <i class="bi bi-envelope-fill"></i> Emails
        </a>
        @if(!auth()->user()->isCustomerServiceDept() && !auth()->user()->isFinanceDept())
        <a href="{{ route('alerts.index') }}" class="sidebar-link {{ request()->routeIs('alerts*') ? 'active' : '' }}">
            <i class="bi bi-bell-fill"></i> Alerts
            @php
            try {
                $alertUser = auth()->user();
                $alertCount = \App\Models\Order::whereIn('status',['pending','shipment_inbound','clearance_in_process','delivery_to_airport','flight_departed','customs','khi_warehouse','payment_received','departed_for_tcs'])
                    ->when(!$alertUser->seesAllBranches(), fn($q) => $q->where('branch_id', $alertUser->branch_id))
                    ->where('updated_at','<',now()->subDays(2))->count();
            } catch(\Exception $e) { $alertCount = 0; }
            @endphp
            @if($alertCount > 0)
            <span class="badge ms-auto" style="background:rgba(239,68,68,.9);color:#fff;font-size:.58rem;">{{ $alertCount }}</span>
            @endif
        </a>
        @endif
        <a href="{{ route('orders.index') }}" class="sidebar-link {{ request()->routeIs('orders*') && !request()->routeIs('sea.*') ? 'active' : '' }}">
            <i class="bi bi-airplane-fill"></i> By Air Orders
        </a>
        <a href="{{ route('sea.index') }}" class="sidebar-link {{ request()->routeIs('sea.*') ? 'active' : '' }}">
            <i class="bi bi-water"></i> By Sea Orders
        </a>
        <a href="{{ route('bulk-scan.index') }}" class="sidebar-link {{ request()->routeIs('bulk-scan*') ? 'active' : '' }}">
            <i class="bi bi-upc-scan"></i> Bulk Status Scan
        </a>
        <a href="{{ route('tracking.index') }}" class="sidebar-link {{ request()->routeIs('tracking*') ? 'active' : '' }}">
            <i class="bi bi-geo-alt-fill"></i> Track Shipment
        </a>
        <a href="{{ route('customer-lookup.index') }}" class="sidebar-link {{ request()->routeIs('customer-lookup*') ? 'active' : '' }}">
            <i class="bi bi-person-lines-fill"></i> Customer Lookup
        </a>
    </div>

    {{-- COSTINGS — Hidden from menu on request, data & pages still intact, just re-uncomment to bring back
    <div class="sidebar-group" data-category="costings">
        <div class="sidebar-section-label">Costings</div>
        <a href="{{ route('sea-costing.index') }}" class="sidebar-link {{ request()->routeIs('sea-costing.index') ? 'active' : '' }}">
            <i class="bi bi-calculator-fill"></i> Sea Queries
        </a>
        @if(auth()->user()->isCostingTeam() || auth()->user()->isAdmin())
        <a href="{{ route('sea-costing.workspace') }}" class="sidebar-link {{ request()->routeIs('sea-costing.workspace') ? 'active' : '' }}">
            <i class="bi bi-clipboard-data-fill"></i> Sea Costing
        </a>
        @endif
        <a href="{{ route('sea-costing.lookup') }}" class="sidebar-link {{ request()->routeIs('sea-costing.lookup') ? 'active' : '' }}">
            <i class="bi bi-search"></i> Sea Query Lookup
        </a>
    </div>
    --}}

    {{-- SETTLEMENT MANAGEMENT — Hidden from menu on request, data & page still intact
    <div class="sidebar-group" data-category="settlement">
                <a href="{{ route('shipments.index') }}" class="sidebar-link {{ request()->routeIs('shipments*') ? 'active' : '' }}">
            <i class="bi bi-truck-front-fill"></i> Shipments
        </a>
    </div>
    --}}

    {{-- CUSTOMER SERVICE — Hidden from menu on request, data & pages still intact, just re-uncomment to bring back
    <div class="sidebar-group" data-category="support">
        <div class="sidebar-section-label">Customer Service</div>
        <a href="{{ route('complaints.index') }}" class="sidebar-link {{ request()->routeIs('complaints*') ? 'active' : '' }}">
            <i class="bi bi-chat-square-text"></i> Complaints
            @php try { $pendingC = \App\Models\Complaint::where('status','pending')->count(); } catch(\Exception $e) { $pendingC = 0; } @endphp
            @if($pendingC > 0)
            <span class="badge ms-auto" style="background:rgba(239,68,68,.9);color:#fff;font-size:.58rem;">{{ $pendingC }}</span>
            @endif
        </a>
        <a href="{{ route('crm-tickets.index') }}" class="sidebar-link {{ request()->routeIs('crm-tickets*') ? 'active' : '' }}">
            <i class="bi bi-headset"></i> Customer Service
            @php try { $openT = \App\Models\CrmTicket::where('created_by',auth()->id())->whereIn('status',['open','in_progress'])->count(); } catch(\Exception $e) { $openT = 0; } @endphp
            @if($openT > 0)
            <span class="badge ms-auto" style="background:rgba(239,68,68,.9);color:#fff;font-size:.58rem;">{{ $openT }}</span>
            @endif
        </a>
        <a href="{{ route('whatsapp.index') }}" class="sidebar-link {{ request()->routeIs('whatsapp*') ? 'active' : '' }}">
            <i class="bi bi-whatsapp"></i> WhatsApp Inbox
            @php try { $waUnread2 = \App\Models\WhatsappConversation::sum('unread_count'); } catch(\Exception $e) { $waUnread2 = 0; } @endphp
            @if($waUnread2 > 0)
            <span class="badge ms-auto" style="background:rgba(37,211,102,.9);color:#fff;font-size:.58rem;">{{ $waUnread2 }}</span>
            @endif
        </a>
    </div>
    --}}

    @if(auth()->user()->isAdmin() || auth()->user()->isFinance())
    {{-- FINANCE --}}
    <div class="sidebar-group" data-category="finance">
        <div class="sidebar-section-label">Accounting</div>
        <a href="{{ route('expenses.index') }}" class="sidebar-link {{ request()->routeIs('expenses*') ? 'active' : '' }}">
            <i class="bi bi-cash-stack"></i> Expenses
        </a>
        <a href="{{ route('invoices.index') }}" class="sidebar-link {{ request()->routeIs('invoices*') ? 'active' : '' }}">
            <i class="bi bi-receipt-cutoff"></i> Invoices
        </a>
    </div>
    {{-- Hidden from menu on request — data & pages still intact, just re-uncomment to bring back
    <div class="sidebar-group" data-category="management">
                <a href="{{ route('sales.performance') }}" class="sidebar-link {{ request()->routeIs('sales*') ? 'active' : '' }}">
            <i class="bi bi-bar-chart-line-fill"></i> Sales Performance
        </a>
        <a href="{{ route('reports.index') }}" class="sidebar-link {{ request()->routeIs('reports*') ? 'active' : '' }}">
            <i class="bi bi-bar-chart-fill"></i> Reports
        </a>
    </div>
    --}}
    @endif
    {{-- DATABASE (HQ / MY SITE) --}}
    @if(auth()->user()->isHQ())
    <div class="sidebar-group" data-category="hq">
        <div class="sidebar-section-label">Settings</div>
        <a href="{{ route('lead-import.index') }}" class="sidebar-link {{ request()->routeIs('lead-import*') ? 'active' : '' }}">
            <i class="bi bi-cloud-download-fill"></i> Lead Import
        </a>
        <a href="{{ route('employees.index') }}" class="sidebar-link {{ request()->routeIs('employees*') ? 'active' : '' }}">
            <i class="bi bi-person-badge-fill"></i> Employees
        </a>
        <a href="{{ route('settings.index') }}" class="sidebar-link {{ request()->routeIs('settings*') ? 'active' : '' }}">
            <i class="bi bi-gear-fill"></i> Settings
        </a>
        <a href="{{ route('invoices.settings') }}" class="sidebar-link {{ request()->routeIs('invoice-settings*') ? 'active' : '' }}">
            <i class="bi bi-sliders"></i> Invoice Settings
        </a>
        <a href="{{ route('branches.index') }}" class="sidebar-link {{ request()->routeIs('branches*') ? 'active' : '' }}">
            <i class="bi bi-diagram-3-fill"></i> Branch Management
        </a>
    </div>
    @elseif(auth()->user()->isAdmin())
    <div class="sidebar-group" data-category="hq">
        <div class="sidebar-section-label">Settings</div>
        <a href="{{ route('lead-import.index') }}" class="sidebar-link {{ request()->routeIs('lead-import*') ? 'active' : '' }}">
            <i class="bi bi-cloud-download-fill"></i> Lead Import
        </a>
        <a href="{{ route('employees.index') }}" class="sidebar-link {{ request()->routeIs('employees*') ? 'active' : '' }}">
            <i class="bi bi-person-badge-fill"></i> Employees
        </a>
        <a href="{{ route('settings.index') }}" class="sidebar-link {{ request()->routeIs('settings*') ? 'active' : '' }}">
            <i class="bi bi-gear-fill"></i> Settings
        </a>
        <a href="{{ route('invoices.settings') }}" class="sidebar-link {{ request()->routeIs('invoice-settings*') ? 'active' : '' }}">
            <i class="bi bi-sliders"></i> Invoice Settings
        </a>
        <a href="{{ route('branches.index') }}" class="sidebar-link {{ request()->routeIs('branches*') ? 'active' : '' }}">
            <i class="bi bi-diagram-3-fill"></i> My Site Details
        </a>
    </div>
    @endif
    @endif

    {{-- Need Help card --}}
    <a href="{{ route('crm-tickets.index') }}" class="sidebar-help">
        <i class="bi bi-headset"></i>
        <div>
            <div class="sidebar-help-title">Need Help?</div>
            <div class="sidebar-help-sub">Contact Support</div>
        </div>
    </a>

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
        <div class="d-flex align-items-center gap-3" style="min-width:0;flex:1;">
            <button class="btn btn-sm d-md-none" onclick="document.getElementById('sidebar').classList.toggle('open')"
                    style="background:rgba(255,255,255,0.5);border:1px solid rgba(203,213,225,0.5);border-radius:8px;padding:5px 9px;flex-shrink:0;">
                <i class="bi bi-list" style="font-size:1rem;"></i>
            </button>
            @php
                $h = (int) now('Asia/Karachi')->format('H');
                $greet = $h < 12 ? 'Good Morning' : ($h < 17 ? 'Good Afternoon' : 'Good Evening');
            @endphp
            <div style="flex-shrink:0;min-width:0;">
                <div style="font-size:1rem;font-weight:800;color:#0f172a;letter-spacing:-.2px;line-height:1.2;">
                    {{ $greet }}, <span style="color:#ff6a00;">{{ explode(' ', auth()->user()->name)[0] }}!</span> 👋
                </div>
                <div class="d-none d-lg-block" style="font-size:.7rem;color:#94a3b8;">@yield('title','Dashboard') — here's what's happening with your business.</div>
            </div>
        </div>

        <div class="topbar-actions">
            <div class="d-flex align-items-center gap-2">

            {{-- Global search --}}
            <form action="{{ route('customers.index') }}" method="GET" class="d-none d-md-block">
                <div style="position:relative;">
                    <i class="bi bi-search" style="position:absolute;left:11px;top:50%;transform:translateY(-50%);color:#94a3b8;font-size:.78rem;"></i>
                    <input type="text" name="search" placeholder="Search anything..."
                           style="background:#f1f5f9;border:1px solid #e2e8f0;border-radius:10px;height:36px;padding:0 12px 0 30px;font-size:.78rem;width:190px;outline:none;">
                </div>
            </form>

            {{-- Notifications --}}
            @php
                try {
                    $topbarAlerts = \App\Models\Order::whereIn('status',['pending','shipment_inbound','clearance_in_process','delivery_to_airport','flight_departed','customs','khi_warehouse','payment_received','departed_for_tcs'])
                        ->when(!auth()->user()->seesAllBranches(), fn($q) => $q->where('branch_id', auth()->user()->branch_id))
                        ->where('updated_at','<',now()->subDays(2))->count();
                } catch (\Throwable $e) { $topbarAlerts = 0; }
            @endphp
            <a href="{{ route('notifications.index') }}" class="d-none d-sm-flex" title="Notifications"
               style="width:36px;height:36px;border-radius:10px;background:#fff;border:1.5px solid #e2e8f0;align-items:center;justify-content:center;color:#475569;text-decoration:none;position:relative;">
                <i class="bi bi-bell" style="font-size:.9rem;"></i>
                @if($topbarAlerts > 0)
                <span style="position:absolute;top:-5px;right:-5px;background:#ef4444;color:#fff;font-size:.56rem;font-weight:800;min-width:16px;height:16px;border-radius:8px;display:flex;align-items:center;justify-content:center;padding:0 4px;border:2px solid #fff;">{{ $topbarAlerts > 9 ? '9+' : $topbarAlerts }}</span>
                @endif
            </a>

            {{-- Messages / Customer Service --}}
            <a href="{{ route('crm-tickets.index') }}" class="d-none d-md-flex" title="Customer Service"
               style="width:36px;height:36px;border-radius:10px;background:#fff;border:1.5px solid #e2e8f0;align-items:center;justify-content:center;color:#475569;text-decoration:none;">
                <i class="bi bi-chat-dots" style="font-size:.85rem;"></i>
            </a>

            {{-- Calendar / Follow-ups --}}
            <a href="{{ route('inquiries.followups') }}" class="d-none d-md-flex" title="Today's Follow-ups"
               style="width:36px;height:36px;border-radius:10px;background:#fff;border:1.5px solid #e2e8f0;align-items:center;justify-content:center;color:#475569;text-decoration:none;">
                <i class="bi bi-calendar4-week" style="font-size:.82rem;"></i>
            </a>

            {{-- Fullscreen --}}
            <button type="button" class="d-none d-sm-flex" onclick="document.fullscreenElement?document.exitFullscreen():document.documentElement.requestFullscreen()" title="Fullscreen"
                    style="width:36px;height:36px;border-radius:10px;background:#fff;border:1.5px solid #e2e8f0;align-items:center;justify-content:center;color:#475569;cursor:pointer;">
                <i class="bi bi-arrows-fullscreen" style="font-size:.8rem;"></i>
            </button>

            <span style="font-size:1.3rem;line-height:1;" title="Pakistan">🇵🇰</span>

            {{-- Profile Dropdown --}}
            <div class="dropdown">
                <button class="dropdown-toggle d-flex align-items-center gap-2"
                        data-bs-toggle="dropdown"
                        style="background:#fff;border:1.5px solid #e2e8f0;border-radius:10px;height:36px;padding:0 12px;cursor:pointer;font-size:.78rem;font-weight:600;color:#0f172a;">
                    <div style="width:26px;height:26px;border-radius:7px;background:linear-gradient(135deg,#ff6a00,#ff8a3d);display:flex;align-items:center;justify-content:center;color:#fff;font-weight:800;font-size:.7rem;flex-shrink:0;">
                        {{ strtoupper(substr(auth()->user()->name,0,2)) }}
                    </div>
                    <div style="line-height:1;text-align:left;">
                        <div style="font-size:.78rem;font-weight:700;color:#0f172a;">{{ explode(' ',auth()->user()->name)[0] }}</div>
                        <div style="font-size:.62rem;color:#94a3b8;font-weight:500;text-transform:capitalize;">{{ auth()->user()->role }}</div>
                    </div>
                    <i class="bi bi-chevron-down" style="font-size:.65rem;color:#94a3b8;margin-left:2px;"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end mt-1" style="font-size:.82rem;border-radius:12px;border:1px solid #f1f5f9;background:#fff;box-shadow:0 8px 32px rgba(0,0,0,.1);min-width:180px;padding:6px;">
                    <li>
                        <div style="padding:10px 14px 8px;border-bottom:1px solid #f8fafc;margin-bottom:4px;">
                            <div style="font-weight:700;font-size:.83rem;color:#0f172a;">{{ auth()->user()->name }}</div>
                            <div style="font-size:.72rem;color:#94a3b8;">{{ auth()->user()->email }}</div>
                        </div>
                    </li>
                    <li><a class="dropdown-item" href="{{ route('profile') }}" style="border-radius:8px;padding:7px 12px;"><i class="bi bi-person me-2" style="color:#ff6a00;"></i>Profile Settings</a></li>
                    <li><a class="dropdown-item" href="{{ route('invoices.settings') }}" style="border-radius:8px;padding:7px 12px;"><i class="bi bi-gear me-2" style="color:#ff6a00;"></i>App Settings</a></li>
                    <li><hr class="dropdown-divider" style="margin:4px 0;border-color:#f1f5f9;"></li>
                    <li>
                        <a class="dropdown-item text-danger" href="{{ route('logout') }}"
                           style="border-radius:8px;padding:7px 12px;"
                           onclick="event.preventDefault();document.getElementById('lf').submit();">
                            <i class="bi bi-box-arrow-right me-2"></i>Logout
                        </a>
                    </li>
                </ul>
            </div>
            </div>{{-- end flag+profile --}}
        </div>
    </div>

    {{-- Recent Pages History Bar --}}
    <div class="history-bar" id="historyBar"></div>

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

// Recent Pages History Bar
(function() {
    const MAX_HISTORY = 8;
    const currentUrl = window.location.pathname + window.location.search;
    const currentTitle = document.querySelector('.topbar-title')?.textContent?.trim() || document.title;

    let history = JSON.parse(localStorage.getItem('speedafPageHistory') || '[]');

    // Remove existing entry for this exact URL (avoid duplicates), then push to front
    history = history.filter(h => h.url !== currentUrl);
    history.unshift({ url: currentUrl, title: currentTitle });
    history = history.slice(0, MAX_HISTORY);

    localStorage.setItem('speedafPageHistory', JSON.stringify(history));

    const bar = document.getElementById('historyBar');
    if (bar) {
        bar.innerHTML = history.map(h => {
            const isCurrent = h.url === currentUrl;
            return '<a href="' + h.url + '" class="history-tab' + (isCurrent ? ' current-page' : '') + '">' +
                   (isCurrent ? '<i class="bi bi-circle-fill"></i>' : '<i class="bi bi-clock-history"></i>') +
                   h.title + '</a>';
        }).join('');
    }
})();
</script>
@stack('scripts')
</body>
</html>
