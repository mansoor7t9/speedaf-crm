@extends('layouts.app')
@section('title','Invoices')
@section('content')

<style>
.filter-form .form-control,
.filter-form .form-select { height:34px;font-size:.78rem;border-radius:4px; }
.filter-form .btn { height:34px;font-size:.78rem;border-radius:4px; }

.filter-grid { display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:10px 12px;align-items:end; }
.filter-field label { display:block;font-size:.62rem;font-weight:700;color:var(--primary);text-transform:uppercase;letter-spacing:.4px;margin-bottom:4px; }
.filter-field .form-control,
.filter-field .form-select { height:34px;font-size:.78rem;border-radius:4px;width:100%; }
.filter-actions { display:flex;gap:8px; }

.oa-summary-compact { display:flex; align-items:center; gap:16px; flex-shrink:0; margin-left:auto; padding-left:16px; }
.oa-summary-compact-value { font-size:1rem; font-weight:800; color:var(--dark); line-height:1; white-space:nowrap; }
.oa-summary-compact-label { font-size:.58rem; font-weight:700; color:var(--text-muted); text-transform:uppercase; letter-spacing:.5px; margin-top:3px; white-space:nowrap; }
.oa-summary-compact-divider { width:1px; height:24px; background:var(--border); flex-shrink:0; }
@media (max-width: 1100px) { .oa-summary-compact { display:none; } }

.oa-card { background:#fff; border:1px solid var(--border); border-radius:4px; overflow:hidden; }
.oa-pipeline { display:flex; gap:4px; padding:14px 20px; overflow-x:auto; border-bottom:1px solid var(--border); align-items:center; }
.oa-pipeline::-webkit-scrollbar { height:0; }
.oa-tab {
    display:flex; align-items:center; gap:7px; padding:8px 14px; border-radius:4px;
    font-size:.78rem; font-weight:700; color:var(--text-muted); text-decoration:none; white-space:nowrap;
    transition:all .15s;
}
.oa-tab:hover { background:var(--bg-tint); color:var(--dark); }
.oa-tab.active { background:var(--primary); color:#fff; box-shadow:0 2px 8px rgba(255,106,0,.3); }
.oa-tab .cnt { font-size:.68rem; opacity:.75; font-weight:700; }
.oa-tab.active .cnt { opacity:.9; }

.oa-toolbar { display:flex; align-items:center; justify-content:flex-end; padding:11px 20px; border-bottom:1px solid var(--border); background:var(--bg-tint); flex-wrap:wrap; gap:10px; }
.oa-perpage { display:flex; align-items:center; gap:6px; font-size:.76rem; color:var(--text-muted); font-weight:600; }
.oa-perpage select { height:28px; font-size:.74rem; border-radius:4px; border:1px solid var(--border); padding:0 6px; }

.crm-table-wrap { overflow-x:auto; }
.crm-table { width:100%;border-collapse:collapse;font-size:.8rem;min-width:1300px; }
.crm-table thead th {
    white-space:nowrap;
    font-size:.65rem;font-weight:700;text-transform:uppercase;letter-spacing:.6px;
    color:var(--text-muted);background:var(--bg-tint);padding:10px 12px;border-bottom:1px solid var(--border);text-align:left;
}
.crm-table tbody td { padding:10px 12px;vertical-align:middle;border-bottom:1px solid var(--border);white-space:nowrap; }
.crm-table tbody tr:nth-child(even) { background:#fdfcfa; }
.crm-table tbody tr:hover { background:rgba(255,106,0,.05); }
.inv-num { font-weight:700;font-size:.82rem;color:var(--dark);text-decoration:none; }
.inv-num:hover { color:var(--primary); }
.status-badge {
    display:inline-flex;align-items:center;gap:5px;font-size:.7rem;font-weight:700;
    padding:4px 10px;border-radius:999px;white-space:nowrap;
}
.status-badge .dot { width:6px;height:6px;border-radius:50%;display:inline-block;flex-shrink:0; }
.cust-name { font-weight:700;font-size:.8rem;color:var(--dark); }
.row-actions { display:flex;gap:4px;align-items:center;flex-wrap:nowrap; }
.icon-btn {
    width:27px;height:27px;border-radius:4px;border:1px solid var(--border);background:#fff;color:var(--text-muted);
    display:flex;align-items:center;justify-content:center;font-size:.75rem;text-decoration:none;
    cursor:pointer;transition:all .15s;flex-shrink:0;
}
.icon-btn:hover { background:var(--bg-tint);color:var(--dark);border-color:#ffd8ad; }
.crm-table-empty { padding:56px 20px;text-align:center; }
#ordersResults { position:relative; }
#ordersResults.oa-loading > *:not(.oa-spinner-overlay) { opacity:.35;  pointer-events:none; transition:opacity .2s,filter .2s; }
.oa-spinner-overlay {
    position:absolute; inset:0; z-index:20; min-height:160px;
    display:flex; align-items:center; justify-content:center; flex-direction:column; gap:10px;
    background:rgba(255,255,255,.6); backdrop-filter:blur(2px); border-radius:4px;
    animation:oa-fade-in .15s ease;
}
.oa-spinner { position:relative; width:48px; height:48px; }
.oa-spinner-ring {
    position:absolute; inset:0; border-radius:50%;
    border:3px solid rgba(255,106,0,.15);
    border-top-color:var(--primary); border-right-color:var(--primary);
    animation:oa-spin .75s cubic-bezier(.5,0,.5,1) infinite;
}
.oa-spinner-dot {
    position:absolute; top:50%; left:50%; width:10px; height:10px; margin:-5px 0 0 -5px;
    border-radius:50%; background:var(--primary); box-shadow:0 0 12px rgba(255,106,0,.65);
    animation:oa-pulse 1s ease-in-out infinite;
}
.oa-spinner-label { font-size:.7rem; font-weight:700; color:var(--primary-dark); letter-spacing:.5px; text-transform:uppercase; }
@keyframes oa-spin { to { transform:rotate(360deg); } }
@keyframes oa-pulse { 0%,100% { transform:scale(.65); opacity:.55; } 50% { transform:scale(1); opacity:1; } }
@keyframes oa-fade-in { from { opacity:0; } to { opacity:1; } }

/* ── New Invoice modal ─────────────────────── */
.mode-btn { flex:1; padding:12px 10px; border-radius:4px; border:2px solid #e2e8f0; background:#fff; cursor:pointer; font-weight:700; font-size:.8rem; transition:all .15s; text-align:center; }
.mode-btn.active-existing { border-color:#ff8300; background:#fff7ed; box-shadow:0 3px 10px rgba(255,131,0,.15); }
.field-label { font-size:.72rem; font-weight:700; color:#475569; margin-bottom:4px; display:block; }
.ni-section-title { font-size:.7rem; font-weight:700; color:#ff8300; text-transform:uppercase; letter-spacing:.5px; }
.ni-track-table { width:100%; border-collapse:collapse; font-size:.8rem; }
.ni-track-table thead th { font-size:.62rem; font-weight:700; text-transform:uppercase; letter-spacing:.5px; color:#94a3b8; text-align:left; padding:8px 10px; border-bottom:1px solid #e2e8f0; }
.ni-track-table tbody td { padding:9px 10px; border-bottom:1px solid #f1f5f9; font-size:.8rem; }
.ni-track-table tbody tr.ni-selected { background:#fff7ed; }
.ni-track-table tbody tr:hover { background:#fafafa; }
.ni-totals-box { background:var(--bg-tint); border-radius:4px; padding:16px 18px; }
.ni-totals-row { display:flex; justify-content:space-between; font-size:.82rem; color:#475569; margin-bottom:8px; }
.ni-totals-row.total { font-weight:800; font-size:1.1rem; color:#ff8300; border-top:1px solid var(--border); padding-top:10px; margin-top:6px; }
</style>

@include('invoices._results')

{{-- New Invoice Modal --}}
<div class="modal fade" id="newInvoiceModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-xl" style="max-width:980px;">
        <div class="modal-content" style="border-radius:4px;border:none;">
            <div class="modal-header border-0 px-4 pt-4 pb-2">
                <div>
                    <h6 class="modal-title fw-700 mb-0">New Invoice</h6>
                    <div style="font-size:.75rem;color:#64748b;">Choose a customer and combine one or more trackings into an invoice.</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4 py-3">
                <div class="alert alert-danger d-none" id="niErrors"></div>

                <div class="d-flex gap-2 mb-3">
                    <button type="button" id="ni_btn_customer" onclick="setNiMode('customer')" class="mode-btn active-existing">By customer</button>
                    <button type="button" id="ni_btn_tracking" onclick="setNiMode('tracking')" class="mode-btn">By tracking number</button>
                </div>

                <div class="row g-3">
                    <div class="col-md-6" id="ni_customerFieldWrap">
                        <label class="field-label">Customer *</label>
                        <div class="input-group">
                            <input type="text" id="ni_customerSearch" class="form-control" placeholder="Search by name or account number..." autocomplete="off" oninput="searchNiCustomers(this.value)">
                        </div>
                        <div id="ni_customerDropdown" style="display:none;border:1px solid #e2e8f0;border-radius:4px;background:#fff;box-shadow:0 8px 24px rgba(0,0,0,.12);max-height:200px;overflow-y:auto;z-index:2000;position:relative;"></div>
                        <div style="font-size:.72rem;color:#94a3b8;margin-top:4px;">Search by customer name or account number. Only this customer's unbilled trackings are shown.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="field-label">Bill To</label>
                        <input type="text" id="ni_billTo" class="form-control" readonly style="background:#f8fafc;color:#64748b;" placeholder="Select a customer first">
                    </div>
                </div>

                <div class="row g-3 mt-1">
                    <div class="col-md-3">
                        <label class="field-label">Issue Date</label>
                        <input type="date" id="ni_issueDate" class="form-control">
                    </div>
                    <div class="col-md-3">
                        <label class="field-label">Due Date</label>
                        <input type="date" id="ni_dueDate" class="form-control">
                    </div>
                    <div class="col-md-3">
                        <label class="field-label">Currency</label>
                        <select id="ni_currency" class="form-select">
                            <option value="PKR">PKR</option>
                        </select>
                    </div>
                </div>

                <hr class="my-3">

                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="ni-section-title">Select Trackings</span>
                    <span style="font-size:.76rem;color:#94a3b8;" id="ni_selectedCountLabel">0 selected · 0 available</span>
                </div>

                <div class="row g-3 mb-2">
                    <div class="col-md-6">
                        <label class="field-label">Search trackings</label>
                        <input type="text" id="ni_trackSearch" class="form-control" placeholder="Tracking no. or customer reference..." oninput="renderNiTrackTable()">
                    </div>
                    <div class="col-md-3">
                        <label class="field-label">Service</label>
                        <select id="ni_trackService" class="form-select" onchange="loadNiTrackings()">
                            <option value="">All services</option>
                            <option value="air">Air</option>
                            <option value="sea">Sea</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="field-label">Date range</label>
                        <select id="ni_trackDateRange" class="form-select" onchange="loadNiTrackings()">
                            <option value="">All dates</option>
                            <option value="30">Last 30 days</option>
                            <option value="90">Last 90 days</option>
                        </select>
                    </div>
                </div>

                <div style="border:1px solid var(--border);border-radius:4px;max-height:260px;overflow-y:auto;background:var(--bg-tint);">
                    <table class="ni-track-table">
                        <thead>
                            <tr>
                                <th style="width:28px;"><input type="checkbox" id="ni_selectAllBox" onclick="toggleNiSelectAll(this)"></th>
                                <th>Tracking Number</th>
                                <th>Service</th>
                                <th>Goods</th>
                                <th>Weight / CBM</th>
                                <th>Arrival</th>
                                <th class="text-end">Amount (PKR)</th>
                            </tr>
                        </thead>
                        <tbody id="ni_trackTbody">
                            <tr><td colspan="7" style="text-align:center;color:#94a3b8;padding:24px;">Select a customer to see their unbilled trackings.</td></tr>
                        </tbody>
                    </table>
                </div>
                <div style="font-size:.76rem;margin-top:6px;">
                    <a href="#" onclick="selectAllNiTrackings(event)" style="color:#ff8300;font-weight:700;text-decoration:none;">Select all</a>
                    <span style="color:#cbd5e1;">·</span>
                    <a href="#" onclick="clearNiSelection(event)" style="color:#94a3b8;font-weight:700;text-decoration:none;">Clear selection</a>
                    <span style="color:#94a3b8;">· Selected trackings must belong to the same customer and currency.</span>
                </div>

                <hr class="my-3">

                <div class="row g-3">
                    <div class="col-md-8">
                        <div class="ni-section-title mb-2">Charges & Notes</div>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="field-label">Extra charges (PKR)</label>
                                <input type="number" step="1" id="ni_extraCharges" class="form-control" placeholder="0" oninput="recalcNiTotals()">
                            </div>
                            <div class="col-md-4">
                                <label class="field-label">Discount (PKR)</label>
                                <input type="number" step="1" id="ni_discount" class="form-control" placeholder="0" oninput="recalcNiTotals()">
                            </div>
                            <div class="col-md-4">
                                <label class="field-label">Tax (%)</label>
                                <input type="number" step="0.1" id="ni_tax" class="form-control" placeholder="0" oninput="recalcNiTotals()">
                            </div>
                            <div class="col-12">
                                <label class="field-label">Notes / payment instructions (shown on invoice)</label>
                                <textarea id="ni_notes" class="form-control" rows="2" placeholder="Payment due within 7 days..."></textarea>
                            </div>
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="ni_separateLines" checked>
                                    <label class="form-check-label" for="ni_separateLines" style="font-size:.8rem;">Show each tracking as a separate invoice line</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="ni-totals-box">
                            <div class="ni-totals-row"><span>Tracking subtotal</span><span id="ni_totSubtotal">PKR 0</span></div>
                            <div class="ni-totals-row"><span>Extra charges</span><span id="ni_totExtra">+ 0</span></div>
                            <div class="ni-totals-row"><span>Discount</span><span id="ni_totDiscount">− 0</span></div>
                            <div class="ni-totals-row"><span>Tax (<span id="ni_totTaxPct">0</span>%)</span><span id="ni_totTax">0</span></div>
                            <div class="ni-totals-row total"><span>Total amount</span><span id="ni_totGrand">PKR 0</span></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0 d-flex justify-content-between">
                <div style="font-size:.78rem;color:#94a3b8;" id="ni_footerSummary">0 trackings selected</div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="ni_saveDraftBtn" onclick="submitNewInvoice('draft')">Save Draft</button>
                    <button type="button" class="btn btn-crm" id="ni_createBtn" onclick="submitNewInvoice('sent')"><i class="bi bi-check-circle-fill me-2"></i>Create Invoice</button>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
let niMode = 'customer';
let niSelectedCustomerId = null;
let niAllTrackings = [];
let niSelectedIds = new Set();

@php
$niCustomerJson = ($customers ?? collect())->map(function($c) {
    return ['id'=>$c->id,'name'=>$c->name,'code'=>$c->customer_code,'city'=>$c->city];
})->values()->toJson(JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
@endphp
const niCustomers = {!! $niCustomerJson !!};

function setupInvoiceColumns() {
    const root = document.getElementById('ordersResults');
    const table = root.querySelector('table.crm-table');
    const menu = root.querySelector('[data-invoice-columns]');
    if (!table || !menu) return;
    const storageKey = 'cple.invoice.columns.' + document.body.dataset.cpUser;
    let hidden = new Set();
    try { hidden = new Set(JSON.parse(localStorage.getItem(storageKey) || '[]')); } catch {}
    const heads = [...table.tHead.rows[0].cells];
    heads.forEach((head,i) => {
        if (i < 2 || i === heads.length - 1) return;
        const name = head.textContent.trim();
        const label = document.createElement('label');
        label.className = 'dropdown-item';
        const check = document.createElement('input');
        check.type = 'checkbox';
        check.checked = !hidden.has(name);
        const apply = () => {
            for (const row of table.rows) {
                if (row.cells.length === heads.length) row.cells[i].hidden = !check.checked;
            }
        };
        check.onchange = () => {
            check.checked ? hidden.delete(name) : hidden.add(name);
            apply();
            try { localStorage.setItem(storageKey,JSON.stringify([...hidden])); } catch {}
        };
        label.append(check, ' ' + name);
        menu.append(label);
        apply();
    });
}
setupInvoiceColumns();
const invoicePath = location.pathname;
let invoiceUrl = location.href, invoiceRequest;
async function ordersAjaxNav(url, push = true) {
    const target = new URL(url, invoiceUrl);
    if (target.origin !== location.origin || target.pathname !== invoicePath) return;
    if (push && invoiceRequest?.url === target.href) return;
    invoiceRequest?.abort();
    const owner = invoiceRequest = new AbortController();
    owner.url = target.href;
    const results = document.getElementById('ordersResults');
    results.querySelector('[data-retry]')?.remove();
    results.querySelector('.cp-wait')?.remove();
    const overlay = document.createElement('div');
    overlay.className = 'cp-wait';
    overlay.setAttribute('role','status');
    overlay.innerHTML = '<div class="crm-skeleton" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></div>Loading…';
    results.style.position = 'relative';
    results.append(overlay);
    const timeout = setTimeout(() => owner.abort(), 30000);
    try {
        const response = await fetch(target.href, {headers:{'X-Requested-With':'XMLHttpRequest'}, signal:owner.signal});
        if (invoiceRequest !== owner) return;
        if (response.redirected && new URL(response.url).pathname === '/login') {
            window.top.location.assign(response.url);
            return;
        }
        if (!response.ok || response.redirected) throw Error();
        const temp = document.createElement('div');
        temp.innerHTML = await response.text();
        if (invoiceRequest !== owner) return;
        const fresh = temp.querySelector('#ordersResults');
        if (!fresh) throw Error();
        results.replaceWith(fresh);
        setupInvoiceColumns();
        invoiceUrl = target.href;
        if (push && location.pathname === invoicePath && invoiceUrl !== location.href) {
            history.pushState(history.state, '', invoiceUrl);
        }
        window.top.cpPaneChanged?.(window,invoiceUrl);
    } catch {
        if (invoiceRequest !== owner) return;
        overlay.remove();
        const retry = document.createElement('button');
        retry.type = 'button';
        retry.className = 'btn btn-outline-secondary';
        retry.textContent = 'Invoices could not load. Retry';
        retry.onclick = () => ordersAjaxNav(target.href, push);
        results.prepend(retry);
        retry.dataset.retry = '1';
    } finally {
        clearTimeout(timeout);
        if (invoiceRequest === owner) invoiceRequest = null;
    }
}
document.addEventListener('click', e => {
    const a = e.target.closest('#ordersResults .oa-tab, #ordersResults .pagination a, #invoicesFilterForm a.btn-outline-secondary:not([download])');
    if (!a || e.defaultPrevented || e.button || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    e.preventDefault();
    ordersAjaxNav(a.href);
});

document.addEventListener('submit', function (e) {
    const form = e.target.closest('#invoicesFilterForm');
    if (form) {
        e.preventDefault();
        const fields = new URLSearchParams(new FormData(form));
        if (fields.get('status') && fields.get('tab') !== 'archived') fields.set('tab','all');
        const params = fields.toString();
        const url = form.getAttribute('action') + (params ? '?' + params : '');
        ordersAjaxNav(url);
    }
});

document.addEventListener('change', function (e) {
    if (e.target.matches('.oa-perpage-select')) {
        const u = new URL(window.location);
        u.searchParams.set('per_page', e.target.value);
        u.searchParams.delete('page');
        ordersAjaxNav(u.toString());
    }
});

window.addEventListener('popstate', () => ordersAjaxNav(location.href, false));

// ── Delete (single + bulk) ───────────────────────────────────────
function invUpdateBulkBar() {
    const checked = document.querySelectorAll('.inv-check:checked');
    const bar = document.getElementById('invBulkBar');
    const countEl = document.getElementById('invBulkCount');
    if (!bar) return;
    if (checked.length > 0) {
        bar.classList.remove('d-none');
        bar.classList.add('d-flex');
        countEl.textContent = checked.length;
    } else {
        bar.classList.add('d-none');
        bar.classList.remove('d-flex');
    }
    const selectAll = document.getElementById('invSelectAllBox');
    const all = document.querySelectorAll('.inv-check');
    if (selectAll) selectAll.checked = all.length > 0 && checked.length === all.length;
}

function invClearSelection() {
    document.querySelectorAll('.inv-check').forEach(c => c.checked = false);
    invUpdateBulkBar();
}

function invDeleteOne(id, number) {
    if (!confirm('Delete invoice ' + number + '? This cannot be undone — any linked trackings will become unbilled again.')) return;
    $.ajax({
        url: '{{ route("invoices.bulk-delete") }}', method: 'POST',
        data: { ids: [id] },
        success: function () { ordersAjaxNav(invoiceUrl); },
        error: function (xhr) { alert('Delete failed: ' + (xhr.responseJSON?.message || 'Unknown error')); }
    });
}

function invBulkDelete() {
    const ids = Array.from(document.querySelectorAll('.inv-check:checked')).map(c => c.value);
    if (!ids.length) return;
    if (!confirm('Delete ' + ids.length + ' selected invoice(s)? This cannot be undone — any linked trackings will become unbilled again.')) return;
    $.ajax({
        url: '{{ route("invoices.bulk-delete") }}', method: 'POST',
        data: { ids: ids },
        success: function () { ordersAjaxNav(invoiceUrl); },
        error: function (xhr) { alert('Delete failed: ' + (xhr.responseJSON?.message || 'Unknown error')); }
    });
}

// ── New Invoice popup ────────────────────────────────────────────
function openNewInvoiceModal() {
    resetNiForm();
    new bootstrap.Modal(document.getElementById('newInvoiceModal')).show();
}

function resetNiForm() {
    document.getElementById('niErrors').classList.add('d-none');
    document.getElementById('niErrors').innerHTML = '';
    setNiMode('customer');
    niSelectedCustomerId = null;
    niAllTrackings = [];
    niSelectedIds = new Set();
    document.getElementById('ni_customerSearch').value = '';
    document.getElementById('ni_billTo').value = '';
    document.getElementById('ni_issueDate').value = new Date().toISOString().split('T')[0];
    document.getElementById('ni_dueDate').value = new Date(Date.now() + 7*86400000).toISOString().split('T')[0];
    document.getElementById('ni_extraCharges').value = '';
    document.getElementById('ni_discount').value = '';
    document.getElementById('ni_tax').value = '';
    document.getElementById('ni_notes').value = '';
    document.getElementById('ni_trackSearch').value = '';
    renderNiTrackTable();
    recalcNiTotals();
    const btn = document.getElementById('ni_createBtn');
    btn.disabled = false;
    btn.innerHTML = '<i class="bi bi-check-circle-fill me-2"></i>Create Invoice';
}

function setNiMode(mode) {
    niMode = mode;
    document.getElementById('ni_btn_customer').classList.toggle('active-existing', mode === 'customer');
    document.getElementById('ni_btn_tracking').classList.toggle('active-existing', mode === 'tracking');
    document.getElementById('ni_customerSearch').placeholder = mode === 'customer'
        ? 'Search by name or account number...'
        : 'Type a tracking number to find its customer...';
}

function searchNiCustomers(q) {
    const dd = document.getElementById('ni_customerDropdown');
    if (niMode === 'tracking') {
        // Global tracking search — look up unbilled orders directly by tracking number
        if (!q.trim()) { dd.style.display = 'none'; return; }
        dd.style.display = 'none';
        $.ajax({
            url: '{{ route("invoices.unbilled-trackings") }}', method: 'GET', data: { q: q },
            success: function (rows) {
                if (!rows.length) return;
                selectNiCustomer(rows[0].customer_id, null);
            }
        });
        return;
    }
    if (!q.trim()) { dd.style.display = 'none'; return; }
    const filtered = niCustomers.filter(c =>
        c.name.toLowerCase().includes(q.toLowerCase()) ||
        (c.code && c.code.toLowerCase().includes(q.toLowerCase()))
    );
    if (!filtered.length) { dd.style.display = 'none'; return; }
    dd.innerHTML = filtered.slice(0, 30).map(c =>
        '<div onclick="selectNiCustomer(' + c.id + ',\'' + c.name.replace(/\'/g,"\\'") + ' \\u00b7 ' + (c.code||'') + '\')" style="padding:9px 16px;cursor:pointer;border-bottom:1px solid #f8fafc;font-size:.82rem;" onmouseover="this.style.background=\'#fff7ed\'" onmouseout="this.style.background=\'#fff\'">' +
        '<div style="font-weight:700;">' + c.name + '</div>' +
        '<div style="font-size:.72rem;color:#94a3b8;">' + (c.code||'') + (c.city ? ' · ' + c.city : '') + '</div>' +
        '</div>'
    ).join('');
    dd.style.display = 'block';
}

function selectNiCustomer(id, label) {
    niSelectedCustomerId = id;
    document.getElementById('ni_customerDropdown').style.display = 'none';
    const c = niCustomers.find(x => x.id === id);
    if (c) {
        document.getElementById('ni_customerSearch').value = c.name + ' · ' + (c.code || '');
        document.getElementById('ni_billTo').value = c.name + (c.city ? ' · ' + c.city : '');
    } else if (label) {
        document.getElementById('ni_customerSearch').value = label;
    }
    loadNiTrackings();
}

document.addEventListener('click', e => {
    if (!e.target.closest('#ni_customerSearch') && !e.target.closest('#ni_customerDropdown')) {
        const dd = document.getElementById('ni_customerDropdown');
        if (dd) dd.style.display = 'none';
    }
});

function loadNiTrackings() {
    if (!niSelectedCustomerId) return;
    const tbody = document.getElementById('ni_trackTbody');
    tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;color:#94a3b8;padding:24px;"><div class="crm-skeleton mx-auto" aria-hidden="true"><i></i><i></i><i></i></div>Loading…</td></tr>';
    const params = { customer_id: niSelectedCustomerId };
    if (document.getElementById('ni_trackService').value) params.service = document.getElementById('ni_trackService').value;
    const dr = document.getElementById('ni_trackDateRange').value;
    if (dr) { params.date_from = new Date(Date.now() - dr*86400000).toISOString().split('T')[0]; }
    $.ajax({
        url: '{{ route("invoices.unbilled-trackings") }}', method: 'GET', data: params,
        success: function (rows) {
            niAllTrackings = rows;
            niSelectedIds = new Set(rows.map(r => r.id));
            renderNiTrackTable();
            recalcNiTotals();
        },
        error: function () { tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;color:#ef4444;padding:24px;">Failed to load trackings.</td></tr>'; }
    });
}

function renderNiTrackTable() {
    const tbody = document.getElementById('ni_trackTbody');
    const q = (document.getElementById('ni_trackSearch').value || '').toLowerCase();
    const rows = niAllTrackings.filter(r => !q || r.tracking.toLowerCase().includes(q) || r.goods.toLowerCase().includes(q));
    if (!niAllTrackings.length) {
        tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;color:#94a3b8;padding:24px;">' +
            (niSelectedCustomerId ? 'No unbilled trackings for this customer.' : 'Select a customer to see their unbilled trackings.') + '</td></tr>';
    } else if (!rows.length) {
        tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;color:#94a3b8;padding:24px;">No trackings match your search.</td></tr>';
    } else {
        tbody.innerHTML = rows.map(r => {
            const checked = niSelectedIds.has(r.id) ? 'checked' : '';
            const cls = niSelectedIds.has(r.id) ? 'ni-selected' : '';
            return '<tr class="' + cls + '">' +
                '<td><input type="checkbox" ' + checked + ' onchange="toggleNiRow(' + r.id + ',this)"></td>' +
                '<td style="font-weight:700;">' + r.tracking + '</td>' +
                '<td>' + r.service + '</td>' +
                '<td>' + r.goods + '</td>' +
                '<td>' + r.weight_cbm + '</td>' +
                '<td>' + r.arrival + '</td>' +
                '<td class="text-end">' + Number(r.amount).toLocaleString() + '</td>' +
                '</tr>';
        }).join('');
    }
    document.getElementById('ni_selectAllBox').checked = niAllTrackings.length > 0 && niSelectedIds.size === niAllTrackings.length;
    document.getElementById('ni_selectedCountLabel').textContent = niSelectedIds.size + ' selected · ' + niAllTrackings.length + ' available';
}

function toggleNiRow(id, el) {
    if (el.checked) niSelectedIds.add(id); else niSelectedIds.delete(id);
    renderNiTrackTable();
    recalcNiTotals();
}

function toggleNiSelectAll(el) {
    niSelectedIds = el.checked ? new Set(niAllTrackings.map(r => r.id)) : new Set();
    renderNiTrackTable();
    recalcNiTotals();
}

function selectAllNiTrackings(e) { e.preventDefault(); niSelectedIds = new Set(niAllTrackings.map(r => r.id)); renderNiTrackTable(); recalcNiTotals(); }
function clearNiSelection(e) { e.preventDefault(); niSelectedIds = new Set(); renderNiTrackTable(); recalcNiTotals(); }

function recalcNiTotals() {
    const selected = niAllTrackings.filter(r => niSelectedIds.has(r.id));
    const subtotal = selected.reduce((s, r) => s + Number(r.amount), 0);
    const extra = parseFloat(document.getElementById('ni_extraCharges').value) || 0;
    const discount = parseFloat(document.getElementById('ni_discount').value) || 0;
    const taxPct = parseFloat(document.getElementById('ni_tax').value) || 0;
    const tax = (subtotal + extra - discount) * (taxPct / 100);
    const grand = subtotal + extra - discount + tax;

    document.getElementById('ni_totSubtotal').textContent = 'PKR ' + subtotal.toLocaleString();
    document.getElementById('ni_totExtra').textContent = '+ ' + extra.toLocaleString();
    document.getElementById('ni_totDiscount').textContent = '− ' + discount.toLocaleString();
    document.getElementById('ni_totTaxPct').textContent = taxPct;
    document.getElementById('ni_totTax').textContent = Math.round(tax).toLocaleString();
    document.getElementById('ni_totGrand').textContent = 'PKR ' + Math.round(grand).toLocaleString();
    document.getElementById('ni_footerSummary').textContent = selected.length + ' trackings' + (niSelectedCustomerId ? ' · ' + (document.getElementById('ni_billTo').value.split(' · ')[0] || '') : '');
}

function submitNewInvoice(status) {
    const errBox = document.getElementById('niErrors');
    errBox.classList.add('d-none'); errBox.innerHTML = '';

    if (!niSelectedCustomerId) { errBox.textContent = 'Please select a customer!'; errBox.classList.remove('d-none'); return; }
    const selected = niAllTrackings.filter(r => niSelectedIds.has(r.id));
    if (!selected.length) { errBox.textContent = 'Please select at least one tracking!'; errBox.classList.remove('d-none'); return; }

    const items = [];
    const separateLines = document.getElementById('ni_separateLines').checked;
    if (separateLines) {
        selected.forEach(r => {
            items.push({ description: r.goods + ' (' + r.tracking + ')', tracking_number: r.tracking, quantity: 1, unit: 'pcs', unit_price: r.amount });
        });
    } else {
        const subtotal = selected.reduce((s, r) => s + Number(r.amount), 0);
        items.push({ description: selected.length + ' trackings for this customer', quantity: 1, unit: 'pcs', unit_price: subtotal });
    }
    const extra = parseFloat(document.getElementById('ni_extraCharges').value) || 0;
    if (extra > 0) items.push({ description: 'Extra Charges', quantity: 1, unit: 'pcs', unit_price: extra });

    const payload = {
        customer_id: niSelectedCustomerId,
        invoice_date: document.getElementById('ni_issueDate').value,
        due_date: document.getElementById('ni_dueDate').value,
        discount_type: 'fixed',
        discount_value: parseFloat(document.getElementById('ni_discount').value) || 0,
        tax_percentage: parseFloat(document.getElementById('ni_tax').value) || 0,
        notes: document.getElementById('ni_notes').value,
        status: status,
        items: items,
        order_ids: selected.map(r => r.id),
    };

    const btn = status === 'draft' ? document.getElementById('ni_saveDraftBtn') : document.getElementById('ni_createBtn');
    btn.disabled = true;
    const originalHtml = btn.innerHTML;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Saving...';

    $.ajax({
        url: '{{ route("invoices.store") }}', method: 'POST', data: payload, dataType: 'json',
        success: function () {
            bootstrap.Modal.getInstance(document.getElementById('newInvoiceModal'))?.hide();
            ordersAjaxNav(invoiceUrl);
        },
        error: function (xhr) {
            btn.disabled = false; btn.innerHTML = originalHtml;
            let msg = xhr.responseJSON?.message || 'Failed to create invoice!';
            if (xhr.responseJSON?.errors) msg = Object.values(xhr.responseJSON.errors).flat().join(' ');
            errBox.textContent = msg;
            errBox.classList.remove('d-none');
        }
    });
}
</script>
@endpush
