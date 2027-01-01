@once
<style>
.filter-form .quick-dates { margin:0; padding:0; border:0; height:34px; align-items:center; }
.filter-form { padding:12px 16px !important; }
.filter-form .quick-date-btn { padding:6px 12px; }
.oa-toolbar { justify-content:space-between !important; padding:7px 16px !important; }
/* Sheet-style Air Orders table (same look as the KX Ships "Air" sheet) */
.sheet-wrap { overflow:auto; max-height:calc(100dvh - 220px); min-height:0; border-top:1px solid #e2e8f0; }   /* remaining viewport height is set by the ledger flex layout */
.sheet-table { border-collapse:separate; border-spacing:0; font-size:.76rem; width:max-content; min-width:100%; }
.sheet-table thead th {
    position:sticky; top:0; z-index:3; background:#0f2a4a; color:#fff; font-weight:600; font-size:.68rem;
    letter-spacing:.02em; text-transform:uppercase; text-align:center; padding:9px 10px; white-space:nowrap;
    border-right:1px solid rgba(255,255,255,.12);
}
.sheet-table thead th.money { background:#13385f; }
.sheet-table thead th.hl { background:#f5b301; color:#1f2937; }
.sheet-table tbody td {
    padding:7px 10px; border-bottom:1px solid #edf0f4; border-right:1px solid #f1f3f6;
    white-space:nowrap; vertical-align:middle; text-align:center; background:#fff; color:#1e293b;
}
.sheet-table tbody tr:nth-child(even) td { background:#fafbfc; }
.sheet-table tbody tr:hover td { background:#fff7ed; }
.sheet-table td.l { text-align:left; }
.sheet-table td[colspan] .crm-table-empty { position:sticky; left:0; width:min(100%, 70vw); margin:0 auto; }
.sheet-table td.r { text-align:right; font-variant-numeric:tabular-nums; }
.sheet-table td.multi { white-space:normal; min-width:150px; max-width:220px; line-height:1.35; }
.sheet-table .sticky-l { position:sticky; left:0; z-index:2; width:34px; min-width:34px; max-width:34px; padding-left:0; padding-right:0; }
.sheet-table .sticky-l2 { position:sticky; left:34px; z-index:2; width:44px; min-width:44px; max-width:44px; padding-left:4px; padding-right:4px; }
.sheet-table .sticky-l3 { position:sticky; left:34px; z-index:2; box-shadow:2px 0 0 #e2e8f0; }
.sheet-table thead .sticky-l, .sheet-table thead .sticky-l2, .sheet-table thead .sticky-l3 { z-index:4; }
.sheet-table .sticky-r { position:sticky; right:0; z-index:2; box-shadow:-2px 0 0 #e2e8f0; }
.sheet-table thead .sticky-r { z-index:4; }
.sheet-table .job { font-weight:700; color:#0f2a4a; text-decoration:none; }
.sheet-table .job:hover { color:var(--primary); }
.sheet-table .sub { font-size:.66rem; color:#94a3b8; }
.sheet-table .sales-pill { display:inline-block; padding:3px 10px; border-radius:6px; font-weight:600; font-size:.72rem; }
.sheet-table .pay { display:inline-block; min-width:62px; padding:3px 8px; border-radius:6px; font-weight:600; }
.sheet-table .pay-paid { background:#dcfce7; color:#15803d; }
.sheet-table .pay-partial { background:#fef3c7; color:#b45309; }
.sheet-table .pay-unpaid { background:#fee2e2; color:#b91c1c; }
.sheet-table .neg { color:#dc2626; }
.sheet-table tfoot td {
    position:sticky; bottom:0; z-index:2; background:#f1f5f9; font-weight:700; padding:8px 10px;
    border-top:2px solid #cbd5e1; white-space:nowrap; text-align:right; font-variant-numeric:tabular-nums;
}
.sheet-table tfoot td.sticky-l, .sheet-table tfoot td.sticky-l2, .sheet-table tfoot td.sticky-l3, .sheet-table tfoot td.sticky-r { z-index:4; }
.sheet-table .row-actions { justify-content:center; gap:3px; }
.sheet-table td.sticky-r { padding:4px 6px; }
.sheet-table .row-actions .icon-btn { width:22px; height:22px; min-width:22px; font-size:.66rem; border-radius:5px; padding:0; display:inline-flex; align-items:center; justify-content:center; }

/* ── Clean Air Orders look (flat, light, like the reference design) ── */
.filter-form { border:1px solid #e6e6e2 !important; border-radius:6px !important; box-shadow:none !important; background:#fff; }
.filter-field label { color:#55554f !important; font-size:.7rem !important; font-weight:600 !important; text-transform:none !important; letter-spacing:0 !important; }
.filter-form .form-control, .filter-form .form-select { border:1px solid #dcdcd6; border-radius:4px; background-color:#fff; box-shadow:none !important; }
.filter-form .form-control:focus, .filter-form .form-select:focus { border-color:#F84800; }
.filter-form .btn-crm { background:#F84800 !important; border-color:#F84800 !important; color:#fff !important; border-radius:4px; box-shadow:none; }
.filter-form .btn-outline-secondary { background:#fff; border:1px solid #dcdcd6; color:#222; border-radius:4px; }
.filter-form .btn-outline-secondary:hover { background:#f5f5f3; color:#000; }
.filter-form button[onclick^="openNewOrderModal"] { background:#161616 !important; border-color:#161616 !important; }
.oa-card { border:1px solid #e6e6e2 !important; border-radius:6px !important; box-shadow:none !important; background:#fff; }
.oa-pipeline { padding:10px 16px !important; gap:2px !important; border-bottom:0 !important; }
.oa-tab, .oa-tab.active { background:transparent !important; box-shadow:none !important; border:0 !important; border-radius:0 !important; color:#4b4b46 !important; font-weight:500 !important; padding:6px 12px !important; }
.oa-tab .cnt { opacity:1 !important; font-weight:500 !important; color:#4b4b46; margin-left:2px; }
.oa-tab:hover { color:#000 !important; background:transparent !important; }
.oa-tab.active { color:#F84800 !important; font-weight:700 !important; box-shadow:inset 0 -2px 0 #F84800 !important; }
.oa-tab.active .cnt { color:#F84800; }
.oa-toolbar { border-bottom:0 !important; }
.sheet-wrap { border-top:1px solid #e6e6e2; }
.sheet-table { font-size:.8rem; }
.sheet-table thead th { background:#f5f5f2 !important; color:#2a2a26 !important; text-transform:none; letter-spacing:0; font-size:.78rem; font-weight:600; text-align:left; border-right:0; border-bottom:1px solid #e6e6e2; padding:11px 12px; }
.sheet-table thead th.hl, .sheet-table thead th.money { background:#f5f5f2 !important; color:#2a2a26 !important; }
.sheet-table tbody td { text-align:left; border-right:0 !important; border-bottom:1px solid #ececE8; padding:10px 12px; background:#fff !important; color:#1c1c19; }
.sheet-table tbody tr:nth-child(even) td { background:#fff !important; }
.sheet-table tbody tr:hover td { background:#fbfaf8 !important; }
.sheet-table td.r, .sheet-table thead th:nth-child(n+10):nth-child(-n+19) { text-align:right; }
.sheet-table .job { color:#F84800 !important; text-decoration:underline; text-underline-offset:2px; font-weight:700; }
.sheet-table .sub { color:#6b6b64; font-size:.72rem; }
.sheet-table .sales-pill { background:none !important; color:#1c1c19 !important; padding:0; font-weight:500; }
.sheet-table .pay { background:none !important; padding:0; min-width:0; font-weight:600; }
.sheet-table .pay-paid { color:#17803d !important; }
.sheet-table .pay-partial { color:#a8610a !important; }
.sheet-table .pay-unpaid { color:#c2410c !important; }
.sheet-table tfoot td { background:#f5f5f2 !important; border-top:1px solid #e6e6e2; font-weight:600; }
.sheet-table .sticky-l3, .sheet-table .sticky-r { box-shadow:none !important; }
.sheet-table td.sticky-r { padding:6px 10px; }
.sheet-table .row-actions { justify-content:flex-end; gap:6px; }
.sheet-table .row-actions .icon-btn { width:28px; height:28px; min-width:28px; font-size:.82rem; border-radius:6px; background:#fff; border:1px solid #dcdcd6; color:#2a2a26; }
.sheet-table .row-actions .icon-btn:hover { background:#f5f5f2; border-color:#b9b9b2; }
.sheet-table .row-actions .next-icon { background:#F84800 !important; border-color:#F84800 !important; color:#fff !important; }
.sheet-table .row-actions .del-icon { color:#c2410c; }
</style>
@endonce
