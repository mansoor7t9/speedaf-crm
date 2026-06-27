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
<link href="{{ asset('css/glassmorphism.css') }}" rel="stylesheet">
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
            <div style="width:32px;height:32px;border-radius:9px;background:linear-gradient(135deg,#2563eb,#0ea5e9);display:flex;align-items:center;justify-content:center;">
                <i class="bi bi-box-seam-fill" style="color:#fff;font-size:.9rem;"></i>
            </div>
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

    <a href="{{ route('crm-tickets.index') }}" class="sidebar-link {{ request()->routeIs('crm-tickets*') ? 'active' : '' }}">
        <i class="bi bi-headset"></i> Support Tickets
        @php try { $openT = \App\Models\CrmTicket::where('created_by',auth()->id())->whereIn('status',['open','in_progress'])->count(); } catch(\Exception $e) { $openT = 0; } @endphp
        @if($openT > 0)
        <span class="badge ms-auto" style="background:rgba(239,68,68,.9);color:#fff;font-size:.58rem;">{{ $openT }}</span>
        @endif
    </a>

    {{-- Admin --}}
    @if(auth()->user()->isAdmin())
    <div class="sidebar-section-label" style="margin-top:8px;">Admin</div>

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
