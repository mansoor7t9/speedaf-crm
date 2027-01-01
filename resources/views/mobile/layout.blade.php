<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#ffffff">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title','CPLE') — CPLE CRM</title>
<link rel="manifest" href="/manifest.json">
<link rel="apple-touch-icon" href="/pwa/apple-touch-icon.png">
<link rel="icon" type="image/png" sizes="192x192" href="/pwa/icon-192.png">


<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
<style>
:root {
    --primary: #ff8300;
    --primary-light: #ff9d33;
    --success: #10b981;
    --warning: #f59e0b;
    --danger: #ef4444;
    --bg: #f0f4ff;
    --card: #fff;
    --text: #0f172a;
    --muted: #64748b;
    --radius: 14px;
}

* { margin:0; padding:0; box-sizing:border-box; -webkit-tap-highlight-color:transparent; }
html, body { height:100%; font-family:'Comfortaa',sans-serif; background:var(--bg); color:var(--text); overflow-x:hidden; }

/* Top bar */
.topbar {
    background: linear-gradient(135deg, #ff8300, #ff9d33);
    color: #fff;
    padding: 48px 20px 20px;
    position: sticky;
    top: 0;
    z-index: 100;
}
.topbar-inner { display:flex; align-items:center; justify-content:space-between; }
.topbar-title { font-size:1.1rem; font-weight:700; }
.topbar-sub { font-size:.72rem; opacity:.8; margin-top:2px; }
.topbar-avatar {
    width:36px; height:36px; border-radius:10px;
    background:rgba(255,255,255,.2);
    display:flex; align-items:center; justify-content:center;
    font-weight:700; font-size:.85rem;
}

/* Content */
.content { padding:16px; padding-bottom:90px; }

/* Cards */
.card {
    background: var(--card);
    border-radius: var(--radius);
    box-shadow: 0 2px 12px rgba(0,0,0,.06);
    overflow: hidden;
    margin-bottom: 14px;
}
.card-title {
    font-size:.65rem; font-weight:700; color:var(--muted);
    text-transform:uppercase; letter-spacing:1px;
    padding:14px 16px 8px;
    border-bottom:1px solid #f1f5f9;
}

/* Stat grid */
.stat-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:10px; margin-bottom:14px; }
.stat-item {
    background:var(--card);
    border-radius:var(--radius);
    padding:14px 10px;
    text-align:center;
    box-shadow:0 2px 8px rgba(0,0,0,.05);
}
.stat-num { font-size:1.6rem; font-weight:800; line-height:1; }
.stat-lbl { font-size:.62rem; color:var(--muted); font-weight:600; text-transform:uppercase; letter-spacing:.3px; margin-top:3px; }

/* Forms */
.form-group { margin-bottom:14px; }
.form-label { font-size:.78rem; font-weight:600; color:var(--text); display:block; margin-bottom:6px; }
.form-control, .form-select {
    width:100%; padding:12px 14px;
    border:1.5px solid #e2e8f0; border-radius:10px;
    font-size:.88rem; font-family:'Comfortaa',sans-serif;
    background:#fff; color:var(--text);
    appearance:none; -webkit-appearance:none;
    outline:none; transition:border-color .15s;
}
.form-control:focus, .form-select:focus { border-color:var(--primary); }

/* Buttons */
.btn {
    display:block; width:100%; padding:14px;
    border-radius:12px; border:none;
    font-size:.92rem; font-weight:700;
    font-family:'Comfortaa',sans-serif;
    cursor:pointer; transition:all .15s;
    text-align:center; text-decoration:none;
}
.btn-primary { background:var(--primary); color:#fff; box-shadow:0 4px 14px rgba(255,131,0,.3); }
.btn-primary:active { transform:scale(.98); }
.btn-outline { background:#fff; color:var(--primary); border:2px solid var(--primary); }

/* Bottom nav */
.bottom-nav {
    position:fixed; bottom:0; left:0; right:0;
    background:#fff;
    border-top:1px solid #f1f5f9;
    display:flex;
    box-shadow:0 -4px 20px rgba(0,0,0,.08);
    z-index:200;
    padding-bottom:env(safe-area-inset-bottom);
}
.nav-item {
    flex:1; display:flex; flex-direction:column;
    align-items:center; justify-content:center;
    padding:10px 0;
    font-size:.62rem; font-weight:600; color:var(--muted);
    text-decoration:none; transition:color .15s;
}
.nav-item i { font-size:1.3rem; display:block; margin-bottom:3px; }
.nav-item.active { color:var(--primary); }
.nav-item.active i { color:var(--primary); }

/* Order list item */
.order-item {
    display:flex; align-items:center; gap:12px;
    padding:14px 16px;
    border-bottom:1px solid #f8fafc;
    text-decoration:none; color:inherit;
}
.order-item:last-child { border-bottom:none; }
.order-icon {
    width:38px; height:38px; border-radius:10px;
    display:flex; align-items:center; justify-content:center;
    flex-shrink:0; font-size:.85rem; font-weight:700;
}
.order-num { font-weight:700; font-size:.85rem; color:var(--text); }
.order-cust { font-size:.72rem; color:var(--muted); }
.badge {
    display:inline-block; padding:3px 8px;
    border-radius:20px; font-size:.62rem; font-weight:700;
    background:rgba(255,131,0,.1); color:var(--primary);
}
.badge-success { background:rgba(16,185,129,.1); color:#10b981; }
.badge-warning { background:rgba(245,158,11,.1); color:#d97706; }
.badge-info    { background:rgba(14,165,233,.1); color:#0284c7; }
.badge-secondary{ background:#f1f5f9; color:#64748b; }

/* Track result */
.track-step { display:flex; gap:12px; margin-bottom:16px; }
.track-dot { width:12px; height:12px; border-radius:50%; background:var(--primary); flex-shrink:0; margin-top:3px; }
.track-line { width:2px; background:#f1f5f9; margin:3px auto; min-height:20px; }

/* Alert */
.alert { padding:12px 16px; border-radius:10px; margin-bottom:14px; font-size:.83rem; }
.alert-danger { background:rgba(239,68,68,.1); color:#dc2626; border:1px solid rgba(239,68,68,.2); }
.alert-success { background:rgba(16,185,129,.1); color:#065f46; border:1px solid rgba(16,185,129,.2); }

/* Input search */
.search-wrap { position:relative; }
.search-wrap i { position:absolute; left:14px; top:50%; transform:translateY(-50%); color:var(--muted); font-size:1rem; }
.search-input { padding-left:40px !important; }

/* Desktop look: white, orange #ff6a00, dark text, thin warm borders */
:root { --primary:#ff6a00; --primary-light:#ff6a00; --bg:#fff; --text:#16150f; --muted:#6b6a60; }
.topbar { background:#fff !important; color:#16150f !important; border-bottom:1px solid #e2ddd0; padding:44px 18px 14px !important; }
.topbar-sub { opacity:1 !important; color:#6b6a60; }
.topbar-avatar { background:#ff6a00 !important; color:#fff; }
.card { box-shadow:none !important; border:1px solid #e2ddd0; border-radius:16px; }
.btn-primary, .btn.btn-primary { background:#ff6a00 !important; }
</style>
<script>
// Register service worker
if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('/sw.js').then(reg => {
        console.log('SW registered');
    });
}

// Auto redirect mobile users to /mobile if on desktop routes
if (window.location.pathname === '/' || window.location.pathname === '/dashboard') {
    window.location.replace('/mobile');
}

// Hide address bar on PWA
window.addEventListener('load', () => {
    setTimeout(() => window.scrollTo(0, 1), 100);
});

// ── Install App prompt (Android / Chrome) ──
let deferredInstallPrompt = null;
const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
const dismissed = localStorage.getItem('speedaf_install_dismissed');

window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    deferredInstallPrompt = e;
    if (!isStandalone && !dismissed) {
        document.getElementById('installBanner').style.display = 'flex';
    }
});

function installPWA() {
    document.getElementById('installBanner').style.display = 'none';
    if (deferredInstallPrompt) {
        deferredInstallPrompt.prompt();
        deferredInstallPrompt.userChoice.then(() => { deferredInstallPrompt = null; });
    }
}

function dismissInstallBanner() {
    document.getElementById('installBanner').style.display = 'none';
    localStorage.setItem('speedaf_install_dismissed', '1');
}

window.addEventListener('appinstalled', () => {
    document.getElementById('installBanner').style.display = 'none';
});
</script>
<style>
/* System font everywhere (headings, tables, inputs, buttons, tracking codes). Icons are drawn in
   ::before pseudo-elements, which this selector doesn't touch, so Bootstrap Icons keep working. */


/* ── App feel ───────────────────────────────────────── */
html { -webkit-text-size-adjust:100%; }
body { -webkit-touch-callout:none; -webkit-user-select:none; user-select:none; }
input, textarea, select { -webkit-user-select:text; user-select:text; }
.content { animation:pageIn .22s ease-out both; }
@keyframes pageIn { from { opacity:0; transform:translateY(6px); } to { opacity:1; transform:none; } }
.nav-item, .btn, .card, a { transition:transform .12s ease, opacity .12s ease; }
.nav-item:active, .btn:active, .mc:active, .vr:active { transform:scale(.96); opacity:.8; }
body.leaving .content { opacity:.35; transition:opacity .15s; }
#navBar { position:fixed; top:0; left:0; height:3px; width:0; background:#ff6a00; z-index:9999; transition:width .35s ease, opacity .3s; opacity:0; }
#ptr { position:fixed; top:-46px; left:50%; width:36px; height:36px; margin-left:-18px; border-radius:50%; background:#fff; border:1px solid #e2ddd0; box-shadow:0 4px 14px rgba(0,0,0,.12); display:flex; align-items:center; justify-content:center; z-index:9998; color:#ff6a00; transition:top .2s; }
#ptr.spin i { animation:spin .7s linear infinite; }
@keyframes spin { to { transform:rotate(360deg); } }
#offlineBar { position:fixed; left:12px; right:12px; bottom:84px; background:#16150f; color:#fff; border-radius:12px; padding:11px 14px; font-size:.78rem; font-weight:600; display:none; z-index:9997; align-items:center; gap:10px; }
.app .topbar { padding-top:14px !important; }
.app #installBanner { display:none !important; }
</style>
<style>
body{font-family:system-ui,sans-serif;background:#f5f7fb}
.topbar{background:#18243b}.topbar-title{font-weight:750}
.topbar-inner{gap:12px}.topbar-inner>div:first-of-type{flex:1}
</style><link rel="preload" href="{{ \App\Support\PublicAssets::url('fonts/Comfortaa-Regular.ttf') }}" as="font" type="font/ttf" crossorigin>
<link rel="stylesheet" href="{{ \App\Support\PublicAssets::url('css/workspace.css') }}">
@include('layouts.browser_timing')
</head>
<body>

{{-- Top bar --}}
<div class="topbar">
    <div class="topbar-inner"><img style="background:white;padding:5px;border-radius:7px;width:78px" src="/images/branding/cple-logo.png" alt="CPLE">
        <div>
            <div class="topbar-title">@yield('topbar-title','CPLE CRM')</div>
            <div class="topbar-sub">@yield('topbar-sub', auth()->user()->name ?? '')</div>
        </div>
        {{-- Profile dropdown --}}
        <div style="position:relative;">
            <button onclick="toggleProfileMenu()" style="background:rgba(255,255,255,.2);border:1.5px solid rgba(255,255,255,.3);border-radius:10px;padding:5px 10px;display:flex;align-items:center;gap:8px;cursor:pointer;">
                <div style="width:28px;height:28px;border-radius:8px;background:rgba(255,255,255,.25);display:flex;align-items:center;justify-content:center;font-weight:800;font-size:.75rem;color:#fff;">
                    {{ strtoupper(substr(auth()->user()->name ?? 'U',0,2)) }}
                </div>
                <i class="bi bi-chevron-down" style="color:rgba(255,255,255,.8);font-size:.65rem;"></i>
            </button>

            {{-- Dropdown Menu --}}
            <div id="profileMenu" style="display:none;position:absolute;right:0;top:calc(100% + 8px);background:#fff;border-radius:12px;box-shadow:0 8px 32px rgba(0,0,0,.15);min-width:200px;z-index:999;border:1px solid #f1f5f9;overflow:hidden;">
                {{-- User Info --}}
                <div style="padding:12px 16px;background:#fff7ed;border-bottom:1px solid #fed7aa;">
                    <div style="font-weight:800;font-size:.85rem;color:#0f172a;">{{ auth()->user()->name }}</div>
                    <div style="font-size:.72rem;color:#94a3b8;margin-top:1px;">{{ auth()->user()->email }}</div>
                    <span style="font-size:.65rem;font-weight:700;background:#ff8300;color:#fff;padding:1px 8px;border-radius:20px;margin-top:4px;display:inline-block;text-transform:capitalize;">{{ auth()->user()->role }}</span>
                </div>
                {{-- Menu Items --}}
                <a href="{{ route('dashboard') }}" style="display:flex;align-items:center;gap:10px;padding:11px 16px;color:#475569;text-decoration:none;font-size:.82rem;font-weight:500;border-bottom:1px solid #f8fafc;">
                    <i class="bi bi-grid-1x2" style="color:#ff8300;width:16px;"></i>Dashboard
                </a>
                <a href="{{ route('orders.index') }}" style="display:flex;align-items:center;gap:10px;padding:11px 16px;color:#475569;text-decoration:none;font-size:.82rem;font-weight:500;border-bottom:1px solid #f8fafc;">
                    <i class="bi bi-box-seam" style="color:#ff8300;width:16px;"></i>All Orders
                </a>
                <a href="{{ route('profile') }}" style="display:flex;align-items:center;gap:10px;padding:11px 16px;color:#475569;text-decoration:none;font-size:.82rem;font-weight:500;border-bottom:1px solid #f8fafc;">
                    <i class="bi bi-person" style="color:#ff8300;width:16px;"></i>Profile Settings
                </a>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" style="display:flex;align-items:center;gap:10px;padding:11px 16px;color:#ef4444;font-size:.82rem;font-weight:600;border:none;background:none;width:100%;cursor:pointer;">
                        <i class="bi bi-box-arrow-right" style="width:16px;"></i>Logout
                    </button>
                </form>
            </div>
        </div>
    </div>
    @yield('topbar-extra')
</div>

<script>
function toggleProfileMenu() {
    const menu = document.getElementById('profileMenu');
    menu.style.display = menu.style.display === 'none' ? 'block' : 'none';
}
document.addEventListener('click', function(e) {
    if (!e.target.closest('#profileMenu') && !e.target.closest('button[onclick="toggleProfileMenu()"]')) {
        const menu = document.getElementById('profileMenu');
        if (menu) menu.style.display = 'none';
    }
});
</script>

{{-- Install App banner (shown only when installable and not already installed) --}}
<div id="installBanner" style="display:none;background:linear-gradient(90deg,#ff8300,#ff9d33);color:#fff;padding:10px 16px;align-items:center;justify-content:space-between;gap:10px;position:sticky;top:0;z-index:200;">
    <div style="display:flex;align-items:center;gap:10px;">
        <i class="bi bi-download" style="font-size:1.1rem;"></i>
        <span style="font-size:.82rem;font-weight:600;">Install CPLE CRM on your phone</span>
    </div>
    <div style="display:flex;gap:8px;">
        <button onclick="installPWA()" style="background:#fff;color:#ff8300;border:none;border-radius:8px;padding:6px 14px;font-size:.78rem;font-weight:700;">Install</button>
        <button onclick="dismissInstallBanner()" style="background:transparent;color:#fff;border:none;font-size:1.1rem;padding:0 4px;">&times;</button>
    </div>
</div>

{{-- Content --}}
<div class="content">
    @if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
    @endif
    @yield('content')
</div>

{{-- Bottom Nav --}}
@if(auth()->user()->isOfficeBoy())
<nav class="bottom-nav">
    <a href="{{ route('tracking.phone',['mode'=>'attendance']) }}" class="nav-item"><i class="bi bi-calendar-check"></i>Attendance</a>
    <a href="{{ route('mobile.officeboy') }}" class="nav-item {{ request()->routeIs('mobile.officeboy') ? 'active' : '' }}">
        <i class="bi bi-wallet2"></i>My Balance
    </a>
    <a href="{{ route('expenses.create') }}" class="nav-item {{ request()->routeIs('expenses.create') ? 'active' : '' }}">
        <i class="bi bi-plus-circle-fill"></i>Add Expense
    </a>
    <a href="{{ route('expenses.index') }}" class="nav-item {{ request()->routeIs('expenses.index') ? 'active' : '' }}">
        <i class="bi bi-list-ul"></i>All Expenses
    </a>
</nav>
@else
<nav class="bottom-nav">
    <a href="{{ route('tracking.phone',['mode'=>'attendance']) }}" class="nav-item"><i class="bi bi-calendar-check"></i>Attendance</a>
    <a href="{{ route('mobile.dashboard') }}" class="nav-item {{ request()->routeIs('mobile.dashboard') ? 'active' : '' }}">
        <i class="bi bi-grid-1x2-fill"></i>Dashboard
    </a>
    <a href="{{ route('mobile.new-order') }}" class="nav-item {{ request()->routeIs('mobile.new-order') ? 'active' : '' }}">
        <i class="bi bi-plus-circle-fill"></i>New Order
    </a>
    <a href="{{ route('mobile.track') }}" class="nav-item {{ request()->routeIs('mobile.track') ? 'active' : '' }}">
        <i class="bi bi-geo-alt-fill"></i>Track
    </a>
    <a href="{{ route('mobile.orders') }}" class="nav-item {{ request()->routeIs('mobile.orders') ? 'active' : '' }}">
        <i class="bi bi-box-seam"></i>Orders
    </a>
</nav>
@endif

@stack('scripts')

<div id="navBar"></div>
<div id="ptr"><i class="bi bi-arrow-clockwise"></i></div>
<div id="offlineBar"><i class="bi bi-wifi-off"></i><span>Internet nahi hai. Wapas aane par khud chal jayega.</span></div>
<script>
(function () {
    if (/(CPLEApp|SpeedafApp)/i.test(navigator.userAgent)) document.documentElement.classList.add('app');

    // thin progress bar + soft fade when moving between screens
    var bar = document.getElementById('navBar');
    function startNav() { document.body.classList.add('leaving'); bar.style.opacity = 1; bar.style.width = '70%'; }
    document.addEventListener('click', function (e) {
        var a = e.target.closest && e.target.closest('a[href]');
        if (!a || a.target === '_blank' || e.defaultPrevented || e.metaKey || e.ctrlKey) return;
        var h = a.getAttribute('href');
        if (!h || h.charAt(0) === '#' || h.indexOf('javascript:') === 0) return;
        startNav();
    });
    window.addEventListener('pageshow', function () { document.body.classList.remove('leaving'); bar.style.width = 0; bar.style.opacity = 0; });

    // pull down from the top to refresh
    var ptr = document.getElementById('ptr'), y0 = null, pull = 0;
    document.addEventListener('touchstart', function (e) {
        y0 = (window.scrollY <= 0 && e.touches.length === 1) ? e.touches[0].clientY : null; pull = 0;
    }, { passive: true });
    document.addEventListener('touchmove', function (e) {
        if (y0 === null) return;
        pull = e.touches[0].clientY - y0;
        if (pull > 0) { ptr.style.transition = 'none'; ptr.style.top = Math.min(pull * 0.5, 70) - 46 + 'px'; ptr.firstChild.style.transform = 'rotate(' + pull * 3 + 'deg)'; }
    }, { passive: true });
    document.addEventListener('touchend', function () {
        if (y0 === null) return;
        ptr.style.transition = '';
        if (pull > 110) { ptr.style.top = '16px'; ptr.classList.add('spin'); startNav(); location.reload(); }
        else { ptr.style.top = '-46px'; }
        y0 = null; pull = 0;
    });

    // offline notice instead of a dead screen
    var off = document.getElementById('offlineBar');
    function net() { off.style.display = navigator.onLine ? 'none' : 'flex'; }
    window.addEventListener('online', net); window.addEventListener('offline', net); net();
})();
</script>
</body>
</html>
