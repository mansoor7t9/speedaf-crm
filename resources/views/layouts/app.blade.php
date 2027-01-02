<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<link rel="preconnect" href="https://cdn.jsdelivr.net">
<link rel="preconnect" href="https://code.jquery.com">
<title>@yield('title','Dashboard')</title>
<script>
// Page is open inside a CRM tab (iframe): hide the outer chrome (nav + tab bar) — the shell has it.
if (window.self !== window.top) { document.documentElement.classList.add('in-tab'); }
</script>
<style>
html.in-tab .top-nav, html.in-tab .history-bar-wrap { display:none !important; }
html.in-tab .main-content { margin-top:0 !important; height:100vh !important; }
.tab-pane-frame { flex:1; width:100%; border:0; display:block; background:#f8fafc; }
#tabLoading { display:none; position:fixed; top:96px; left:0; right:0; bottom:0; z-index:900; background:rgba(248,250,252,.82); align-items:center; justify-content:center; flex-direction:column; gap:12px; font-weight:600; font-size:.9rem; color:#475569; }
#tabLoading.on { display:flex; }
#tabLoading .tl-spin { width:38px; height:38px; border-radius:50%; border:4px solid #fed7aa; border-top-color:#ff6a00; animation:tlspin .8s linear infinite; }
@keyframes tlspin { to { transform:rotate(360deg); } }
</style>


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
    --bg:           #ffffff;
    --bg-tint:      #f6f4ee;
    --card:         #ffffff;
    --shadow-sm:    0 1px 3px rgba(0,0,0,.06), 0 1px 2px rgba(0,0,0,.04);
    --shadow:       0 4px 16px rgba(0,0,0,.06);
    --shadow-md:    0 8px 32px rgba(0,0,0,.08);
    --radius:       12px;
    --radius-sm:    8px;
    --sidebar-w:    248px;
    --font:         'Comfortaa', -apple-system, BlinkMacSystemFont, sans-serif;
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

.history-bar-wrap {
    display: flex; align-items: center; gap: 8px;
    background: #fff; border-bottom: 1px solid #e8ecf1;
    box-shadow: 0 1px 0 rgba(15,23,42,.02);
    position: fixed; top: 56px; left: 0; right: 0; height: 40px;
    padding: 0 12px; z-index: 105;
}
.history-home-btn {
    display: flex; align-items: center; justify-content: center;
    width: 30px; height: 30px; flex-shrink: 0; border-radius: 9px;
    color: #64748b; background: #f1f5f9; text-decoration: none; font-size: .9rem;
    transition: all .15s;
}
.history-home-btn:hover { background: #e2e8f0; color: var(--dark); }
.history-home-btn.active-home { color: #fff; background: #ff6a00; }
.history-bar {
    display: flex; align-items: center; gap: 6px;
    overflow-x: auto; overflow-y: hidden; white-space: nowrap; flex: 1;
    scrollbar-width: none; padding: 4px 2px;
}
.history-bar::-webkit-scrollbar { display: none; }
.history-tab {
    display: inline-flex; align-items: center; gap: 8px;
    height: 30px; min-width: 110px; max-width: 220px; padding: 0 8px 0 12px; flex-shrink: 0;
    background: #f8fafc; border: 1px solid #e8ecf1; border-radius: 9px;
    color: #475569; font-size: .8rem; font-weight: 600; text-decoration: none;
    transition: background .15s, border-color .15s, color .15s, box-shadow .15s;
}
.history-tab .tab-ico { font-size: .85rem; color: #94a3b8; flex-shrink: 0; }
.history-tab .tab-title { overflow: hidden; text-overflow: ellipsis; flex: 1; }
.history-tab:hover { background: #fff; border-color: #cbd5e1; color: var(--dark); }
.history-tab.current-page { background: #fff1ea; border-color: #ff6a00; color: #C73300; box-shadow: 0 1px 4px rgba(248,72,0,.15); }
.history-tab.current-page .tab-ico { color: #ff6a00; }
.history-tab .tab-close {
    display: inline-flex; align-items: center; justify-content: center;
    width: 20px; height: 20px; border-radius: 6px; flex-shrink: 0;
    font-size: 1rem; color: inherit; opacity: .5; transition: all .15s;
}
.history-tab .tab-close:hover { opacity: 1; background: rgba(0,0,0,.08); }
.history-clear-btn {
    flex-shrink: 0; border: 1px solid #e8ecf1; background: #fff; color: #64748b;
    font-size: .74rem; font-weight: 600; padding: 5px 12px; border-radius: 8px; cursor: pointer;
}
.history-clear-btn:hover { background: #fef2f2; border-color: #fecaca; color: #ef4444; }
/* Compact recent tabs on the Air ledger only; retain matching shell offsets. */
@media (min-width:769px) {
    body:has(#originPane > #ordersResults) .history-bar-wrap {height:32px;padding-inline:10px;gap:6px}
    body:has(#originPane > #ordersResults) .history-bar {padding-block:2px;gap:4px}
    body:has(#originPane > #ordersResults) .history-tab {height:25px;min-width:94px;gap:5px;padding-inline:8px 5px;border-radius:6px}
    body:has(#originPane > #ordersResults) .history-home-btn {width:25px;height:25px;border-radius:6px}
    body:has(#originPane > #ordersResults) .history-clear-btn {padding:3px 8px}
    html:not(.in-tab) body:has(#originPane > #ordersResults) .main-content {margin-top:88px;height:calc(100dvh - 88px)}
    html:not(.in-tab) body:has(#originPane > #ordersResults) #tabLoading {top:88px}
}
.profile-avatar-btn::after { display: none !important; }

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

/* ── TOP NAV (replaces sidebar) ───────────── */
.top-nav {
    position: fixed;
    top: 0; left: 0; right: 0;
    height: 56px;
    z-index: 110;
    background: #fff;
    border-bottom: 1px solid var(--border);
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 32px;
    gap: 24px;
}
.top-nav-logo { display: flex; align-items: center; gap: 10px; text-decoration: none; flex-shrink: 0; }
.top-nav-logo-icon {
    width: 32px; height: 32px; border-radius: 10px;
    background: var(--dark); color: var(--primary);
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0;
}
.top-nav-logo-icon i { transform: rotate(-45deg); font-size: .85rem; }
.top-nav-logo-text { font-weight: 800; font-size: 1.05rem; color: var(--dark); letter-spacing: -.3px; line-height: 1; }
.top-nav-badge { display: inline-flex; align-items: center; gap: 5px; font-size: .62rem; font-weight: 600; color: var(--text-muted); margin-top: 2px; }
.top-nav-badge .dot { width: 5px; height: 5px; border-radius: 50%; background: #10b981; flex-shrink: 0; }
.top-nav-links { display: flex; align-items: center; justify-content: center; gap: 2px; flex: 1; flex-wrap: wrap; overflow: visible; }
.top-nav-right { display: flex; align-items: center; gap: 10px; flex-shrink: 0; }
.nav-pill { position: relative; flex-shrink: 0; }
.nav-pill > a, .nav-pill > button {
    display: flex; align-items: center; gap: 6px;
    padding: 8px 14px; border-radius: 10px;
    color: var(--text-muted); font-weight: 700; font-size: .82rem;
    text-decoration: none; border: none; background: transparent; cursor: pointer;
    white-space: nowrap; font-family: var(--font);
    transition: all .15s;
}
.nav-pill > a:hover, .nav-pill > button:hover { background: var(--bg); color: var(--dark); }
.nav-pill.active > a, .nav-pill.active > button { background: var(--primary-light); color: var(--primary-dark); }
.nav-pill > button i.bi-chevron-down { font-size: .6rem; transition: transform .15s; }
.nav-pill.open > button i.bi-chevron-down { transform: rotate(180deg); }
.nav-flyout {
    position: absolute; top: calc(100% + 8px); left: 0; min-width: 230px;
    background: #fff; border: 1px solid var(--border); border-radius: 12px;
    box-shadow: var(--shadow-md); padding: 8px; display: none; z-index: 120;
}
.nav-pill.open .nav-flyout { display: block; }
.nav-flyout a {
    display: flex; align-items: center; gap: 10px; padding: 9px 12px;
    border-radius: 8px; color: var(--text); font-size: .82rem; font-weight: 600;
    text-decoration: none;
}
.nav-flyout a:hover { background: var(--primary-light); color: var(--primary-dark); }
.nav-flyout a i { width: 16px; text-align: center; color: var(--primary); flex-shrink: 0; }

/* ── MAIN CONTENT ─────────────────────────── */
.main-content {
    margin-left: 0;
    margin-top: 96px;
    height: calc(100vh - 96px);
    display: flex;
    flex-direction: column;
    overflow: hidden;
}

/* ── PAGE ─────────────────────────────────── */
/* Fixed header shell: filters/search cards, summary stat strips, and status
   pipeline tabs (everything above a data table) stay put — only the table
   itself scrolls. .page-content is the outer scroll container (a safe
   fallback for pages that have no scrollable table region at all, so they
   keep scrolling exactly as before). On pages that DO have the standard
   list layout (.oa-card wrapping a .oa-pipeline + .crm-table-wrap, or a
   bare .crm-table-wrap like containers/index.blade.php), that region is
   stretched to fill the remaining height via flex so its own internal
   overflow-y:auto is what scrolls — page-content itself never needs to. */
.page-content {
    padding: 24px 28px;
    flex: 1;
    height: 100%;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
}
.page-content > .oa-card,
.page-content > .crm-table-wrap,
.page-content > #ordersResults {
    flex: 1 1 auto;
    min-height: 0;
}
/* orders/index.blade.php wraps its AJAX-refreshed results (filters + summary +
   table) in #ordersResults instead of putting .oa-card directly under
   .page-content — make that wrapper a flex column too so the .oa-card inside
   it still stretches to fill the remaining height the same way. */
#ordersResults {
    display: flex;
    flex-direction: column;
    min-height: 0;
}
#ordersResults > .oa-card {
    flex: 1 1 auto;
    min-height: 0;
}
.oa-card {
    display: flex;
    flex-direction: column;
    min-height: 0;
}
.oa-card > .crm-table-wrap {
    flex: 1 1 auto;
    min-height: 0;
}
.crm-table-wrap {
    overflow-y: auto;
}
/* Only the designated scroll regions (.oa-card, .crm-table-wrap, #ordersResults)
   are allowed to shrink when space is tight — everything else above the table
   (filter card, summary strip, pipeline row) keeps its natural height so it
   never gets visually squashed/clipped. Without this, flex's default
   flex-shrink:1 on every child fights over space and the summary strip in
   particular ends up compressed. */
.page-content > *,
#ordersResults > *,
.oa-card > * {
    flex-shrink: 0;
}
.page-content > .oa-card,
.page-content > .crm-table-wrap,
.page-content > #ordersResults,
#ordersResults > .oa-card,
.oa-card > .crm-table-wrap {
    flex-shrink: 1;
}

/* ── Square corners, flat white theme on list-page chrome (site-wide) ──────
   Overrides the rounded/pill styling that's duplicated in each page's own
   <style> block (Orders, Sea Orders, Customers, Employees, Containers) —
   !important is needed because those per-page styles render after this one
   and would otherwise win the cascade. */
.oa-card,
.oa-summary {
    border-radius: 4px !important;
}
.oa-summary {
    background: #fff !important;
}
.oa-tab,
.oa-tab.active,
.quick-date-btn,
.quick-date-btn.active {
    border-radius: 4px !important;
}
.filter-grid .btn,
.filter-actions .btn {
    border-radius: 4px !important;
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
    .top-nav { padding: 0 14px; gap: 10px; }
    .top-nav-badge { display: none; }
    .top-nav-links { gap: 0; }
    .page-content { padding: 16px; }
}
</style>
<style>
/* Page transition */
.page-content { animation: fadeIn .2s ease; }
@keyframes fadeIn { from { opacity:0; transform:translateY(4px); } to { opacity:1; transform:none; } }
</style>
<style>
/* System font everywhere (headings, tables, inputs, buttons, tracking codes). Icons are drawn in
   ::before pseudo-elements, which this selector doesn't touch, so Bootstrap Icons keep working. */

</style>
<link rel="stylesheet" href="{{ \App\Support\PublicAssets::url('css/cple.css') }}">
<link rel="icon" href="{{ asset('pwa/icon-192.png') }}">
<link rel="preload" href="{{ \App\Support\PublicAssets::url('fonts/Comfortaa-Regular.ttf') }}" as="font" type="font/ttf" crossorigin>
<link rel="stylesheet" href="{{ \App\Support\PublicAssets::url('css/workspace.css') }}">
@include('layouts.browser_timing')
</head>
<body data-cp-user="{{ auth()->id() }}">

{{-- ── TOP NAV ── --}}
<nav class="top-nav" id="topNav" aria-label="Main navigation">
    @php $u = auth()->user(); @endphp
    <button id="cpMenu" class="cp-icon" type="button" aria-label="Toggle navigation" aria-expanded="false" aria-controls="cpModules"><i class="bi bi-list"></i></button>
    <a class="cp-logo" href="{{ route('dashboard') }}"><img loading="lazy" decoding="async" src="{{ \App\Support\PublicAssets::url('images/branding/cple-logo.png') }}" alt="CPLE"></a>
    <div id="cpModules" class="top-nav-links" aria-label="Workspace">
        @if($u->isOfficeBoy())
            <div class="nav-pill"><a href="{{ route('tracking.phone',['mode'=>'attendance']) }}" target="_self"><i class="bi bi-calendar-check"></i> Attendance</a></div>
            <div class="nav-pill {{ request()->routeIs('expenses*') ? 'active' : '' }}">
                <a href="{{ route('expenses.index') }}"><i class="bi bi-cash-stack"></i> My Expenses</a>
            </div>
        @elseif($u->isCustomerServiceDept())
            <div class="nav-pill"><a href="{{ route('tracking.phone',['mode'=>'attendance']) }}" target="_self"><i class="bi bi-calendar-check"></i> Attendance</a></div>
            <div class="nav-pill {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <a href="{{ route('dashboard') }}"><i class="bi bi-grid-1x2-fill"></i> Home</a>
            </div>
            <div class="nav-pill {{ request()->routeIs('crm-tickets*') ? 'active' : '' }}">
                <a href="{{ route('crm-tickets.index') }}"><i class="bi bi-headset"></i> Customer Service</a>
            </div>
            <div class="nav-pill {{ request()->routeIs('whatsapp*') ? 'active' : '' }}">
                <a href="{{ route('whatsapp.index') }}"><i class="bi bi-whatsapp"></i> WhatsApp</a>
            </div>
            <div class="nav-pill {{ request()->routeIs('emails*') ? 'active' : '' }}">
                <a href="{{ route('emails.index') }}"><i class="bi bi-envelope-fill"></i> Emails</a>
            </div>
            <div class="nav-pill {{ request()->routeIs('complaints*') ? 'active' : '' }}">
                <a href="{{ route('complaints.index') }}"><i class="bi bi-chat-square-text"></i> Complaints</a>
            </div>
            <div class="nav-pill {{ request()->routeIs('tracking*') ? 'active' : '' }}">
                <a href="{{ route('tracking.index') }}"><i class="bi bi-geo-alt-fill"></i> Tracking</a>
            </div>
        @else
            {{-- HOME ▾ --}}
            <div class="nav-pill {{ request()->routeIs(['dashboard','customers*','emails*','employees*','settings*','branches*']) ? 'active' : '' }}">
                <button type="button">Home <i class="bi bi-chevron-down"></i></button>
                <div class="nav-flyout">
                    <a href="{{ route('dashboard') }}"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a>
                    <a href="{{ route('customers.index') }}"><i class="bi bi-people-fill"></i> Customers</a>
                    <a href="{{ route('emails.index') }}"><i class="bi bi-envelope-fill"></i> {{ $u->isSalesHead() ? 'Email log' : 'Email settings' }}</a>
                    @if($u->isSuperAdmin())
                    <a href="{{ route('employees.index') }}"><i class="bi bi-person-badge-fill"></i> Employees</a>
                    <a href="{{ route('system.health') }}"><i class="bi bi-activity"></i> System Health</a>
                    <a href="{{ route('settings.index') }}"><i class="bi bi-gear-fill"></i> Settings</a>
                    <a href="{{ route('branches.index') }}"><i class="bi bi-diagram-3-fill"></i> Branches</a>
                    @endif
                </div>
            </div>

            {{-- ORDERS ▾ --}}
            <div class="nav-pill {{ request()->routeIs(['orders*','sea*','sheet-sync*']) && !request()->routeIs('invoice-settings*') ? 'active' : '' }}">
                <button type="button">Orders <i class="bi bi-chevron-down"></i></button>
                <div class="nav-flyout">
                    <a href="{{ route('orders.index') }}"><i class="bi bi-airplane-fill"></i> Air orders</a>
                    <a href="{{ route('sea.index') }}"><i class="bi bi-water"></i> Sea orders</a>
                    @if($u->isSuperAdmin())
                    <a href="{{ route('sheet-sync.index') }}"><i class="bi bi-table"></i> Air Sheet Sync</a>
                    @endif
                </div>
            </div>

            {{-- OPERATIONS ▾ --}}
            <div class="nav-pill {{ request()->routeIs(['operations*','containers*']) ? 'active' : '' }}">
                <button type="button">Operations <i class="bi bi-chevron-down"></i></button>
                <div class="nav-flyout">
                    <a href="{{ route('operations.scanner') }}"><i class="bi bi-upc-scan"></i> Scanner</a>
                    <a href="{{ route('containers.index') }}"><i class="bi bi-box-seam-fill"></i> Containers</a>
                </div>
            </div>

            @if($u->isSuperAdmin())
            <div class="nav-pill {{ request()->routeIs('hr.*') ? 'active' : '' }}">
                <a href="{{ route('hr.index') }}"><i class="bi bi-person-badge"></i> HR</a>
            </div>
            @endif
            @if($u->isAdmin() || $u->isFinance())
            {{-- FINANCE ▾ --}}
            <div class="nav-pill {{ request()->routeIs(['expenses*','invoices*']) ? 'active' : '' }}">
                <button type="button">Finance <i class="bi bi-chevron-down"></i></button>
                <div class="nav-flyout">
                    <a href="{{ route('expenses.index') }}"><i class="bi bi-cash-stack"></i> Expenses</a>
                    <a href="{{ route('invoices.index') }}"><i class="bi bi-receipt-cutoff"></i> Invoices</a>
@if(!$u->isSalesHead())
                    <a href="{{ route('invoices.settings') }}"><i class="bi bi-sliders"></i> Invoice Settings</a>
@endif
                </div>
            </div>
            @endif

            @if($u->isAdmin())
            <div class="nav-pill">
                <button type="button">Sales &amp; service <i class="bi bi-chevron-down"></i></button>
                <div class="nav-flyout">
                    <a href="{{ route('sea-costing.index') }}"><i class="bi bi-calculator"></i> Sea costing</a>
                    <a href="{{ route('whatsapp.index') }}"><i class="bi bi-whatsapp"></i> WhatsApp</a>
                    <a href="{{ route('reports.index') }}"><i class="bi bi-bar-chart"></i> Reports</a>
                </div>
            </div>
            @endif
            {{-- TRACKING --}}
            <div class="nav-pill {{ request()->routeIs('tracking*') ? 'active' : '' }}">
                <a href="{{ route('tracking.index') }}"><i class="bi bi-geo-alt"></i> Tracking</a>
            </div>
        @endif
    </div>

    <div class="cp-find">
        <i class="bi bi-search"></i><input id="cpFind" type="search" aria-label="Search modules" placeholder="Find a module…" autocomplete="off"><kbd>⌘ K</kbd>
        <div id="cpHits" hidden></div>
    </div>
    <div class="top-nav-right">
        <button class="cp-icon" id="cpLang" type="button" title="Navigation language" aria-label="Navigation language">中</button>
        <button class="cp-icon" id="cpTheme" type="button" aria-label="Dark mode" title="Dark mode"><i class="bi bi-moon-stars"></i></button>
        @if($u->isSuperAdmin())
            <a class="cp-icon text-danger" id="crmErrorAlert" style="display:{{ \App\Support\CrmMonitor::alertSeconds() ? 'inline-flex' : 'none' }}" href="{{ route('system.health') }}" title="Server error in the last 15 minutes" aria-label="Recent server error"><i class="bi bi-exclamation-triangle-fill"></i></a>
            <script defer src="{{ \App\Support\PublicAssets::url('js/crm-health.js') }}"></script>
        @endif
        <a class="cp-icon" href="{{ route('notifications.index') }}" aria-label="Notifications" title="Notifications"><i class="bi bi-bell"></i></a>
        {{-- Profile Dropdown --}}
        <div class="dropdown">
            <button type="button" class="dropdown-toggle profile-avatar-btn" aria-label="Account" data-bs-toggle="dropdown">
                <span class="profile-avatar">{{ strtoupper(substr(auth()->user()->name,0,2)) }}</span>
                <span class="profile-identity"><strong>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->email }}</small></span>
                <i class="bi bi-chevron-down" aria-hidden="true"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end mt-1" style="font-size:.82rem;border-radius:12px;border:1px solid #f1f5f9;background:#fff;box-shadow:0 8px 32px rgba(0,0,0,.1);min-width:220px;padding:8px 0;">
                <li>
                    <div style="padding:10px 14px 8px;border-bottom:1px solid #f8fafc;margin-bottom:4px;">
                        <div style="font-weight:700;font-size:.83rem;color:#0f172a;">{{ auth()->user()->name }}</div>
                        <div style="font-size:.72rem;color:#94a3b8;">{{ auth()->user()->email }}</div>
                    </div>
                </li>
                @unless(auth()->user()->isOfficeBoy())
                <li><form method="POST" target="_top" action="{{ route('tracking.view') }}">
                    @csrf
                    <button class="dropdown-item" name="view" value="status" style="padding:9px 12px"><i class="bi bi-phone me-2" style="color:#ff6a00"></i>Shipment status only</button>
                </form></li>
                @endunless
                <li><a class="dropdown-item" href="{{ route('profile') }}" style="border-radius:8px;padding:7px 12px;"><i class="bi bi-person me-2" style="color:#ff6a00;"></i>Profile Settings</a></li>
                @if(!$u->isSalesHead() && ($u->isAdmin() || $u->isFinance() || $u->isFinanceDept()))
                <li><a class="dropdown-item" href="{{ route('invoices.settings') }}" style="border-radius:8px;padding:7px 12px;"><i class="bi bi-gear me-2" style="color:#ff6a00;"></i>App Settings</a></li>
                @endif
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
    </div>
</nav>
<form id="lf" action="{{ route('logout') }}" method="POST" style="display:none;">@csrf</form>
<script defer src="{{ \App\Support\PublicAssets::url('js/cple.js') }}"></script>
{{-- ── MAIN ── --}}
<div class="main-content">

    {{-- Recent Pages History Bar --}}
    <div class="history-bar-wrap">
        <a href="{{ route('dashboard') }}" class="history-home-btn" id="historyHomeBtn" title="Home"><i class="bi bi-house-door-fill"></i></a>
        <div class="history-bar" id="historyBar" aria-label="Recent pages"></div>
        <script>
        (() => {
            if (window.self !== window.top) return;
            const bar = document.getElementById('historyBar'), current = location.pathname;
            const home = new URL(@json(route('dashboard')), location.origin).pathname;
            let tabs = [];
            try { tabs = JSON.parse(localStorage.getItem('cpleTabs.v3.' + document.body.dataset.cpUser) || '[]'); } catch {}
            if (!Array.isArray(tabs)) tabs = [];
            const valid = tabs.filter((t,i,a) => {
                try { const url = new URL(t.url, location.origin); return url.origin === location.origin && url.pathname === t.path && t.path !== home && !t.path.startsWith('//') && a.findIndex(x=>x?.path===t.path)===i; } catch { return false; }
            }).slice(-10);
            if (current !== home && !valid.some(t=>t.path===current)) valid.push({path:current,url:current+location.search,title:document.title});
            for (const t of valid.slice(-10)) {
                const link = document.createElement('a');
                link.href = new URL(t.url, location.origin).href;
                link.className = 'history-tab' + (t.path === current ? ' current-page' : '');
                if (t.path === current) link.setAttribute('aria-current','page');
                const icon = document.createElement('i'); icon.className = 'bi bi-file-earmark tab-ico';
                const title = document.createElement('span'); title.className = 'tab-title'; title.textContent = t.title || t.path;
                link.append(icon,title); bar.append(link);
            }
            document.getElementById('historyHomeBtn').classList.toggle('active-home', current === home);
        })();
        </script>
        <button type="button" class="history-clear-btn" id="historyClearBtn" title="Close other tabs" onclick="closeAllHistoryTabs()" style="display:none;"><i class="bi bi-x-lg me-1"></i>Close others</button>
    </div>

    {{-- Page Content (the page this window was opened on; other tabs live in iframes next to it) --}}
    <div class="page-content" id="originPane">

        {{-- Flash messages --}}
        <div class="crm-flash-stack" aria-live="polite">
        @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show mb-4 flash-alert" role="alert" style="border-radius:12px;">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        @endif
        @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show mb-4 flash-alert" role="alert" style="border-radius:12px;">
            <i class="bi bi-exclamation-circle-fill me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        @endif
        @if(session('info'))
        <div class="alert alert-info alert-dismissible fade show mb-4 flash-alert" role="alert" style="border-radius:12px;">
            <i class="bi bi-info-circle-fill me-2"></i>{{ session('info') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        @endif

        </div>
        @yield('content')
    </div>
    <div id="tabFrames" style="display:contents;"></div>
    <div id="tabLoading" role="status"><div class="crm-skeleton" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></div><span>Loading…</span></div>
</div>

<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Bootstrap owns body overflow and restoration. Lock scrollable workspace regions
// for the entire modal lifecycle, including transitions, without disabling modal-body scrolling.
document.addEventListener('show.bs.modal', e => {
    queueMicrotask(() => { if (!e.defaultPrevented) document.documentElement.classList.add('crm-modal-open'); });
});
document.addEventListener('hidden.bs.modal', () => {
    if (!document.querySelector('.modal.show')) document.documentElement.classList.remove('crm-modal-open');
});
// CSRF for AJAX
$.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });

// ── Subtle success chime — plays on confirmations / status changes / saves ──
// Synthesized (no audio file), so it works offline with zero extra network requests.
(function () {
    function playSuccessChime() {
        try {
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (!AudioCtx) return;
            if (!window._crmAudioCtx) window._crmAudioCtx = new AudioCtx();
            const ctx = window._crmAudioCtx;
            if (ctx.state === 'suspended') { ctx.resume().catch(() => {}); }
            const now = ctx.currentTime;
            // Light two-note ascending "ding" — kept quiet (low gain) so it's a nice
            // touch, not an annoyance.
            [880, 1174.66].forEach((freq, i) => {
                const osc  = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.value = freq;
                const start = now + i * 0.07;
                gain.gain.setValueAtTime(0, start);
                gain.gain.linearRampToValueAtTime(0.10, start + 0.012);
                gain.gain.exponentialRampToValueAtTime(0.001, start + 0.22);
                osc.connect(gain).connect(ctx.destination);
                osc.start(start);
                osc.stop(start + 0.25);
            });
        } catch (e) {}
    }
    window.playSuccessChime = playSuccessChime;

    // Covers status updates, deletes, saves — any state-changing AJAX call
    // (POST/PUT/PATCH/DELETE) made anywhere in the app via $.ajax.
    $(document).ajaxSuccess(function (event, xhr, settings) {
        const method = (settings.type || settings.method || 'GET').toUpperCase();
        if (method !== 'GET') playSuccessChime();
    });

    // Covers traditional form-submit → redirect-back-with-success flows.
    document.addEventListener('DOMContentLoaded', function () {
        if (document.querySelector('.alert-success.flash-alert')) playSuccessChime();
    });
})();
// Auto dismiss alerts
// Only auto-dismiss real flash-message banners (session success/error/info) — NOT every
// element that happens to use Bootstrap's .alert classes, like hidden error boxes inside
// modals (e.g. #employeeModalErrors, #customerModalErrors), which Bootstrap's Alert.close()
// permanently removes from the DOM the first time this fires, breaking those modals forever.
setTimeout(() => { document.querySelectorAll('.flash-alert').forEach(a => { try { bootstrap.Alert.getOrCreateInstance(a).close(); } catch(e){} }); }, 4000);

// CRM tabs — like browser tabs inside the CRM.
// Each open page is a tab; switching tabs does NOT reload the site: every tab keeps its own page
// (scroll position, filters, half-filled forms) alive in its own frame, and the tab you
// originally opened is kept as-is too. Only the very first page load is a normal load.
(function() {
    if (window.self !== window.top) return;     // inside a tab frame: the outer shell handles tabs

    const MAX_TABS = 10;
    const STORE = 'cpleTabs.v3.' + document.body.dataset.cpUser;
    const originTitle = document.title;
    const HOME_PATH = new URL('{{ route('dashboard') }}', window.location.origin).pathname;
    const LOGIN_PATH = new URL('{{ route('login') }}', window.location.origin).pathname;
    const originPath = window.location.pathname;
    const originUrl = originPath + window.location.search;

    const SECTIONS = [
        [/^\/orders(\/|$)/, 'bi-airplane-fill', 'Air'],
        [/^\/sea(\/|$)/, 'bi-water', 'Sea'],
        [/^\/sheet-sync/, 'bi-table', null],
        [/^\/customers?(\/|$)|^\/customer-lookup/, 'bi-people-fill', null],
        [/^\/invoices?(\/|$)|^\/invoice-settings|^\/credit-notes/, 'bi-receipt', null],
        [/^\/hr(\/|$)/, 'bi-person-badge', null],
        [/^\/expenses/, 'bi-wallet2', null],
        [/^\/containers/, 'bi-box-seam-fill', null],
        [/^\/operations|^\/scanner|^\/bulk-scan/, 'bi-upc-scan', null],
        [/^\/track/, 'bi-geo-alt-fill', null],
        [/^\/whatsapp/, 'bi-whatsapp', null],
        [/^\/emails?/, 'bi-envelope-fill', null],
        [/^\/employees/, 'bi-person-badge-fill', null],
        [/^\/branches/, 'bi-diagram-3-fill', null],
        [/^\/queries|^\/sea-costing|^\/lead-import/, 'bi-chat-square-text-fill', null],
        [/^\/complaints|^\/crm-tickets/, 'bi-headset', null],
        [/^\/reports|^\/sales-report|^\/finance/, 'bi-bar-chart-fill', null],
        [/^\/settings|^\/profile/, 'bi-gear-fill', null],
    ];
    const sectionFor = p => SECTIONS.find(([re]) => re.test(p)) || [null, 'bi-file-earmark', null];
    const esc = t => String(t).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    function niceTitle(p, raw) {
        let t = String(raw || '').replace(/\s+/g, ' ').trim();
        const prefix = sectionFor(p)[2];
        if (prefix && /\/\d+(\/|$)/.test(p) && !t.toLowerCase().startsWith(prefix.toLowerCase())) t = prefix + ' · ' + t;
        return t || p;
    }

    let tabs = [];
    try { tabs = JSON.parse(localStorage.getItem(STORE) || '[]'); } catch (e) { tabs = []; }
    try { localStorage.removeItem('speedafPageHistory'); } catch (e) {}
    if (!Array.isArray(tabs)) tabs = [];
    tabs = tabs.filter((t,i,a) => {
        try {
            const u = new URL(t.url, location.origin);
            return u.origin === location.origin && u.pathname === t.path && t.path !== HOME_PATH
                && !t.path.startsWith('//') && a.findIndex(x=>x?.path===t.path)===i;
        } catch { return false; }
    }).slice(-MAX_TABS);
    const save = () => { try { localStorage.setItem(STORE, JSON.stringify(tabs)); } catch (e) {} };

    // panes: path -> element (the origin page, or an iframe)
    const pending = new Map();
    const panes = Object.create(null);
    const frames = document.getElementById('tabFrames');
    const origin = document.getElementById('originPane');
    panes[originPath] = origin;
    let active = originPath;

    // the page this window was opened on is a tab (Home/dashboard is the pinned Home button)
    if (originPath !== HOME_PATH) upsert(originPath, originUrl, niceTitle(originPath, document.title));
    save();

    function upsert(path, url, title) {
        if (path === HOME_PATH) return;
        const t = tabs.find(t => t.path === path);
        if (t) { t.url = url; if (title) t.title = title; return t; }
        tabs.push({ path, url, title: title || path });
        while (tabs.length > MAX_TABS) {
            const i = tabs.findIndex(x => x.path !== path && x.path !== active);
            const [gone] = tabs.splice(i === -1 ? 0 : i, 1);
            dropPane(gone.path);
        }
        return tabs[tabs.length - 1];
    }


    function dropPane(path) {
        pending.get(path)?.remove();
        pending.delete(path);
        const el = panes[path];
        if (el && el !== origin) el.remove();
        if (el === origin) origin.style.display = 'none';
        delete panes[path];
    }

    function makeFrame(path, url, warm=false) {
        const f = document.createElement('iframe');
        f.className = 'tab-pane-frame';
        f.dataset.path = path;
        f.title = tabs.find(t=>t.path===path)?.title || 'CRM';
        f.dataset.busy = '1';
        f.dataset.url = url;
        if(warm)f.style.display='none';
        f.addEventListener('load', () => onFrameLoad(f));
        panes[path] = f;
        f.src = url;
        frames.appendChild(f);
        return f;
    }

    // "loading…" overlay while a form posts / a page loads in this tab (long syncs no longer look blank)
    let loadingTimer = null;
    function showLoading() {
        document.getElementById('tabLoading')?.classList.add('on');
        clearTimeout(loadingTimer);
        loadingTimer = setTimeout(hideLoading, 90000);   // safety net, e.g. when the response is a file download
    }
    function hideLoading() {
        clearTimeout(loadingTimer);
        document.getElementById('tabLoading')?.classList.remove('on');
    }
    function loadsInPlace(form) {
        const t = form.getAttribute('target');
        if (t && t !== '_self') return false;
        const action = new URL(form.getAttribute('action') || window.location.href, window.location.href);
        return !/\/(logout|login)$|\/export|\/pdf|\/excel|\/download|\/backup|\/storage\//i.test(action.pathname);
    }

    function syncLoading() {
        if (panes[active]?.dataset.busy || pending.has(active)) showLoading();
        else hideLoading();
    }
    function onFrameLoad(f) {
        if (!f.isConnected || panes[f.dataset.path] !== f) return;
        if(f.contentDocument && f.contentDocument===f.cpLoadedDocument)return;
        if(f.contentDocument)f.cpLoadedDocument=f.contentDocument;
        delete f.dataset.busy;
        syncLoading();
        let loc, title;
        try { loc = f.contentWindow.location; title = f.contentDocument.title; } catch (e) { return; }
        // Links inside a tab: another page opens as its own tab (the list stays where it was);
        // the same page with other filters / page number stays in this tab.
        try {
            const doc = f.contentDocument;
            if (!doc.__cpleTabs) {
                f.contentWindow.addEventListener('pagehide', () => {
                    if (f.isConnected) { f.dataset.busy = '1'; syncLoading(); }
                });
                doc.__cpleTabs = true;
                f.contentWindow.addEventListener('submit', e => {
                    if (e.defaultPrevented || !e.target || !e.target.getAttribute) return;
                    if (loadsInPlace(e.target)) { f.dataset.busy='1'; syncLoading(); }
                });
                f.contentWindow.addEventListener('click', e => {
                    const a = e.target.closest && e.target.closest('a');
                    if (!isAppLink(a) || e.defaultPrevented || e.ctrlKey || e.metaKey || e.shiftKey || e.button !== 0) return;
                    const u = new URL(a.href, window.location.origin);
                    if (u.pathname === f.contentWindow.location.pathname) {
                        if (u.hash && u.search===loc.search) return;
                        f.dataset.busy='1'; syncLoading(); return;
                    }
                    e.preventDefault();
                    openUrl(a.href);
                });
            }
        } catch (e) {}
        if (loc.pathname === LOGIN_PATH) { window.location.href = loc.href; return; }   // session expired
        const oldPath = f.dataset.path, newPath = loc.pathname, newUrl = loc.pathname + loc.search;
        if (newPath !== oldPath) {
            // A late redirect must not take over the current sheet or an open editor.
            if (active !== oldPath && panes[newPath]) {
                dropPane(oldPath);
                tabs = tabs.filter(t=>t.path!==oldPath);
                save(); render(); return;
            }
            if (panes[newPath] && panes[newPath] !== f) dropPane(newPath);
            tabs = tabs.filter(t=>t.path!==newPath && !(newPath===HOME_PATH && t.path===oldPath));
            const old=tabs.find(t=>t.path===oldPath);
            if(old) old.path=newPath;
            delete panes[oldPath]; panes[newPath]=f; f.dataset.path=newPath;
            if(active===oldPath) active=newPath;
        }
        f.dataset.url=newUrl;
        f.title=title||newPath;
        upsert(newPath,newUrl,niceTitle(newPath,title));
        save();
        if(active===newPath) activate(newPath,newUrl); else render();
    }

    origin.dataset.url=originUrl;
    window.cpPaneChanged = (source,href) => {
        const pane=source===window?origin:source.frameElement;
        const u=new URL(href,location.origin);
        if(u.origin!==location.origin || panes[u.pathname]!==pane)return;
        pane.dataset.url=u.pathname+u.search;
        const tab=tabs.find(t=>t.path===u.pathname);
        if(tab) tab.url=pane.dataset.url;
        save();
        if(active===u.pathname) history.replaceState(history.state,'',pane.dataset.url);
        render();
    };
    function activate(path, url) {
        const t=tabs.find(t=>t.path===path);
        let pane=panes[path];
        url=url || pane?.dataset.url || t?.url || path;
        if(!pane) pane=makeFrame(path,url);
        else if(url!==pane.dataset.url && !pending.has(path)){
            if(pane===origin) pane=makeFrame(path,url);
            else { pane.dataset.busy='1'; pane.dataset.url=url; pane.src=url; }
        }
        origin.style.display='none';
        for(const el of Object.values(panes)) if(el!==pane) el.style.display='none';
        pane.style.display=pane===origin?'':'block';
        active=path;
        syncLoading();
        window.dispatchEvent(new CustomEvent('cp-route',{detail:path}));
        document.title=pane===origin?originTitle:(pane.title||t?.title||path);
        history.replaceState(null,'',pane.dataset.url||url);
        document.getElementById('historyHomeBtn')?.classList.toggle('active-home',path===HOME_PATH);
        render();
    }

    function openUrl(href) {
        const u=new URL(href,location.origin);
        const path=u.pathname;
        const previous=tabs.find(t=>t.path===path);
        const url=u.search?path+u.search:(panes[path]?.dataset.url||previous?.url||path);
        upsert(path,url,previous?.title||niceTitle(path,sectionFor(path)[2]||path));
        save();
        activate(path,url);
    }

    function closeTab(path) {
        const idx = tabs.findIndex(t => t.path === path);
        if (idx === -1) return;
        tabs.splice(idx, 1);
        save();
        dropPane(path);
        if (path === active) {
            const next = tabs[idx] || tabs[idx - 1];
            next ? activate(next.path, next.url) : activate(HOME_PATH, HOME_PATH);
        } else {
            render();
        }
    }

    window.closeAllHistoryTabs = function () {
        tabs.filter(t=>t.path!==active).forEach(t=>dropPane(t.path));
        tabs=tabs.filter(t=>t.path===active);
        save(); render();
    };

    function render() {
        const bar = document.getElementById('historyBar');
        if (!bar) return;
        bar.innerHTML = tabs.map(t =>
            '<a href="' + esc(t.url) + '" class="history-tab' + (t.path === active ? ' current-page' : '') + '" data-path="' + esc(t.path) + '" title="' + esc(t.title) + '">' +
            '<i class="bi ' + sectionFor(t.path)[1] + ' tab-ico"></i><span class="tab-title">' + esc(t.title) + '</span>' +
            '<span class="tab-close" title="Close"><i class="bi bi-x"></i></span></a>').join('');
        const clr = document.getElementById('historyClearBtn');
        if (clr) clr.style.display = tabs.some(t=>t.path!==active) ? '' : 'none';
        bar.querySelector('.current-page')?.scrollIntoView({ inline: 'nearest', block: 'nearest' });
    }

    // Warm only previously opened tab links when the user pauses over them.
    // Existing live panes stay mounted, including unsaved edits and scroll position.
    let warmTimer;
    function warmPreviousTab(link) {
        clearTimeout(warmTimer);
        if(!link || navigator.connection?.saveData || /(^|-)2g$/.test(navigator.connection?.effectiveType||''))return;
        const url=new URL(link.href,location.origin);
        if(url.origin!==location.origin || !['/','/orders','/sea','/tracking','/customers','/hr','/hr/attendance','/employees'].includes(url.pathname))return;
        const path=url.pathname;
        if(panes[path] || pending.has(path) || (path!==HOME_PATH && !tabs.some(t=>t.path===path)))return;
        warmTimer=setTimeout(()=>{
            if(document.hidden || panes[path] || pending.has(path) || (path!==HOME_PATH && !tabs.some(t=>t.path===path)))return;
            const tab=tabs.find(t=>t.path===path);
            makeFrame(path,tab?.url||path,true);
        },250);
    }
    document.getElementById('historyBar')?.addEventListener('pointerover',e=>{
        if(e.pointerType==='mouse')warmPreviousTab(e.target.closest('a.history-tab'));
    });
    document.getElementById('historyBar')?.addEventListener('pointerout',()=>clearTimeout(warmTimer));
    document.getElementById('historyHomeBtn')?.addEventListener('pointerenter',e=>{
        if(e.pointerType==='mouse')warmPreviousTab(e.currentTarget);
    });
    document.getElementById('historyHomeBtn')?.addEventListener('pointerleave',()=>clearTimeout(warmTimer));
    // tab bar clicks (no page reload)
    const bar = document.getElementById('historyBar');
    bar?.addEventListener('click', e => {
        const tab = e.target.closest('.history-tab');
        if (!tab || e.ctrlKey || e.metaKey || e.shiftKey) return;   // ctrl/cmd-click still opens a real browser tab
        e.preventDefault();
        if (e.target.closest('.tab-close')) closeTab(tab.dataset.path);
        else activate(tab.dataset.path);
    });
    bar?.addEventListener('auxclick', e => {
        const tab = e.target.closest('.history-tab');
        if (tab && e.button === 1) { e.preventDefault(); closeTab(tab.dataset.path); }
    });
    document.getElementById('historyHomeBtn')?.addEventListener('click', e => {
        if (e.ctrlKey || e.metaKey) return;
        e.preventDefault(); activate(HOME_PATH, HOME_PATH);
    });

    // Links/forms that would navigate THIS window open as a tab instead, so other tabs survive.
    function isAppLink(a) {
        if (!a || a.target || a.hasAttribute('download') || a.dataset.bsToggle) return false;
        const href = a.getAttribute('href');
        if (!href || href.startsWith('#') || href.startsWith('javascript:') || href.startsWith('mailto:') || href.startsWith('tel:')) return false;
        const u = new URL(a.href, window.location.origin);
        if (u.origin !== window.location.origin || /[-/](invoice-pdf|pdf|excel|download)(\/|$)/i.test(u.pathname)) return false;
        if (/\/(logout|login)$|\/export|\/pdf|\/excel|\/download|\/backup|\/storage\//i.test(u.pathname)) return false;
        return true;
    }
    document.querySelector('.top-nav')?.addEventListener('click', e => {
        const a = e.target.closest('a');
        if (!isAppLink(a) || e.defaultPrevented || e.ctrlKey || e.metaKey || e.shiftKey || e.button !== 0) return;
        e.preventDefault();
        openUrl(a.href);
    });
    // listen on window (bubble) so the page's own handlers run first and can still cancel
    window.addEventListener('click', e => {
        if (!origin.contains(e.target) || origin.style.display === 'none') return;
        const a = e.target.closest('a');
        if (!isAppLink(a) || e.defaultPrevented || e.ctrlKey || e.metaKey || e.shiftKey || e.button !== 0) return;
        e.preventDefault();
        const u = new URL(a.href, window.location.origin);
        // same page with other filters/page → stays in this tab; another page → its own tab
        if (u.pathname === active && u.hash && u.search===location.search) { location.hash=u.hash; return; }
        if (u.pathname === active) replaceOriginWith(a.href);
        else openUrl(a.href);
    });
    window.addEventListener('submit', e => {
        const form = e.target;
        if (!origin.contains(form) || origin.style.display === 'none') return;
        if (form.target || e.defaultPrevented) return;   // AJAX forms cancel the submit themselves
        if (!loadsInPlace(form)) return;                  // downloads / logout: normal browser behaviour
        // Post into a hidden frame for this tab; this page stays on screen under a
        // "loading…" overlay, and the result replaces it in the same tab once it arrives.
        const path = active;
        if(pending.has(path)){e.preventDefault();return;}
        const f = document.createElement('iframe');
        f.className = 'tab-pane-frame';
        f.dataset.path = path;
        f.name = 'tabframe' + Date.now();
        f.style.display = 'none';
        let swapped = false;
        f.addEventListener('load', () => {
            if (!f.isConnected || f.contentWindow.location.href === 'about:blank') return;
            if (!swapped) {
                if (pending.get(path)!==f) return;
                pending.delete(path);
                swapped = true;
                const old = panes[path];
                if (old === origin) origin.style.display = 'none'; else if (old && old !== f) old.remove();
                panes[path] = f;
                if (active === path) f.style.display = 'block';
            }
            onFrameLoad(f);
        });
        frames.appendChild(f);
        pending.set(path,f);
        form.target = f.name;
        setTimeout(()=>{ if(form.target===f.name)form.removeAttribute('target'); },0);
        setTimeout(()=>{ if(pending.get(path)===f){pending.delete(path);f.remove();syncLoading();} },90000);
        showLoading();
    });

    function replaceOriginWith(href) {
        const u=new URL(href,location.origin);
        makeFrame(active,u.pathname+u.search);
        activate(active);
    }
    window.addEventListener('pageshow', syncLoading);
    // Refresh from the first interactive document, without waiting on images or remote assets.
    window.addEventListener('message', e=>{
        if(e.origin!==location.origin || e.data!=='cp-pane-ready')return;
        const frame=Object.values(panes).find(p=>p!==origin && p.contentWindow===e.source);
        if(frame && frame.dataset.busy && frame.contentDocument?.readyState!=='loading')onFrameLoad(frame);
    });
    render();
    document.getElementById('historyHomeBtn')?.classList.toggle('active-home', originPath === HOME_PATH);
})();
</script>
@stack('scripts')
<script>
if(window!==window.top) document.addEventListener('DOMContentLoaded',()=>window.parent.postMessage('cp-pane-ready',location.origin),{once:true});
// Show preparation feedback without intercepting existing PDF downloads or opening new tabs.
document.addEventListener('click', e => {
    const a = e.target.closest('a[href]');
    if (!a || e.defaultPrevented || e.ctrlKey || e.metaKey || e.shiftKey || e.button !== 0) return;
    const url = new URL(a.href, location.href);
    if (url.origin !== location.origin || !/(?:[-/])(?:invoice-pdf|pdf)(?:\/|$)/i.test(url.pathname)) return;
    const notice = document.createElement('div');
    notice.className = 'crm-download-notice'; notice.setAttribute('role','status');
    notice.innerHTML = '<div class="crm-skeleton" aria-hidden="true"><i></i><i></i><i></i></div><span>Preparing PDF…</span>';
    document.querySelector('.crm-download-notice')?.remove(); document.body.append(notice);
    setTimeout(() => notice.remove(), 5000);
});
document.addEventListener('submit', e => {
    if (!e.target.matches('.cple-shipment-tracker form')) return;
    queueMicrotask(() => {
        if (e.defaultPrevented) return;
        const panel = document.querySelector('.cple-shipment-tracker .tk-panel');
        if (panel) { panel.setAttribute('aria-busy','true'); panel.classList.add('crm-tracking-pending'); }
    });
});
window.addEventListener('pageshow', () => document.querySelectorAll('.crm-tracking-pending').forEach(el => {el.classList.remove('crm-tracking-pending');el.removeAttribute('aria-busy');}));
// Show the same progress cue for slow interactive saves. Ignore polling and quick responses.
(function(){
    const pending=new Set();
    function indicator(){
        let badge=document.getElementById('cpSaveProgress');
        if(!pending.size){badge?.remove();return;}
        if(badge)return;
        badge=document.createElement('div');
        badge.id='cpSaveProgress';
        badge.setAttribute('role','status');
        badge.innerHTML='<div class="cp-ring"></div>Loading…';
        document.getElementById('originPane').appendChild(badge);
    }
    $(document).ajaxSend((event,xhr,settings)=>{
        if(/refresh|poll|heartbeat|notification|unread|keep-alive/i.test(settings.url) || !document.getElementById('originPane').getClientRects().length)return;
        const timer=setTimeout(()=>{pending.add(xhr);indicator();},350);
        xhr.always(()=>{clearTimeout(timer);pending.delete(xhr);indicator();});
    });
})();
</script>
<script src="{{ \App\Support\PublicAssets::url('js/cple-tables.js') }}"></script>
</body>
</html>
