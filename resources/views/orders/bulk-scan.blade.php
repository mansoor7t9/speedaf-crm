@extends('layouts.app')
@section('title', 'Bulk Status Scan')
@section('content')

<style>
.bs-num { width:26px;height:26px;border-radius:50%;background:#ff8300;color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:.76rem;font-weight:800;flex-shrink:0;margin-right:8px; }
.bs-step-label { font-size:.86rem;font-weight:800;color:#0f172a;display:flex;align-items:center;margin-bottom:12px; }

.bs-type-btn { flex:1;padding:18px;border-radius:12px;border:2px solid #e2e8f0;background:#fff;text-align:center;cursor:pointer;transition:.15s;position:relative; }
.bs-type-btn.active { border-color:#ff8300;background:#fff7ed; }
.bs-type-btn i { font-size:1.7rem;color:#94a3b8; }
.bs-type-btn.active i { color:#ff8300; }
.bs-type-check { position:absolute;top:8px;right:8px;width:20px;height:20px;border-radius:50%;background:#ff8300;color:#fff;display:none;align-items:center;justify-content:center;font-size:.65rem; }
.bs-type-btn.active .bs-type-check { display:flex; }

.bs-panel { background:#fff;border:1px solid #f1f5f9;border-radius:14px;padding:20px; }
.bs-textarea { width:100%;border:2px solid #e2e8f0;border-radius:12px;padding:12px 14px;font-size:.85rem;font-family:monospace;resize:vertical;min-height:130px; }
.bs-textarea:focus { border-color:#ff8300;outline:none;box-shadow:0 0 0 3px rgba(255,131,0,.12); }
.bs-scan-input { width:100%;font-size:1rem;font-weight:700;border:2px solid #e2e8f0;border-radius:12px;padding:12px 14px; }
.bs-scan-input:focus { border-color:#ff8300;outline:none;box-shadow:0 0 0 3px rgba(255,131,0,.12); }
.bs-mode-tab { padding:6px 14px;font-size:.72rem;font-weight:700;color:#94a3b8;border-radius:8px;cursor:pointer; }
.bs-mode-tab.active { background:#ff8300;color:#fff; }
.bs-mode-tab.disabled { opacity:.4;pointer-events:none; }

.bs-stat { background:#fff;border:1px solid #f1f5f9;border-radius:12px;padding:16px;height:100%; }
.bs-stat-icon { width:34px;height:34px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:.9rem;flex-shrink:0; }
.bs-stat-val { font-size:1.5rem;font-weight:800;color:#0f172a; }
.bs-stat-label { font-size:.72rem;color:#94a3b8;font-weight:600; }

.bs-log-row { display:flex;align-items:center;gap:8px;padding:7px 0;border-bottom:1px solid #f8fafc;font-size:.72rem; }
.bs-log-row:last-child{border-bottom:none;}
.bs-log-time { color:#94a3b8;white-space:nowrap;font-size:.66rem; }
.bs-log-badge { font-size:.6rem;font-weight:700;padding:2px 8px;border-radius:10px;white-space:nowrap;margin-left:auto; }
.bs-empty { text-align:center;padding:36px 16px;color:#94a3b8; }
.bs-empty i { font-size:2.2rem;color:#e2e8f0;display:block;margin-bottom:10px; }
.bs-empty .t { font-size:.86rem;font-weight:700;color:#475569; }
.bs-empty .s { font-size:.74rem;color:#94a3b8;margin-top:2px; }

.res-tabs { display:flex;gap:4px;border-bottom:1px solid #f1f5f9;padding:0 4px;overflow-x:auto; }
.res-tab { padding:10px 14px;font-size:.76rem;font-weight:700;color:#94a3b8;cursor:pointer;border-bottom:2px solid transparent;white-space:nowrap; }
.res-tab.active { color:#ff8300;border-color:#ff8300; }
.res-badge { font-size:.62rem;font-weight:700;padding:3px 10px;border-radius:20px;white-space:nowrap; }
.res-filter { font-size:.72rem;font-weight:600;color:#475569;background:#fff;border:1px solid #e2e8f0;border-radius:9px;padding:7px 10px; }
</style>

<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
    <div>
        <h1 class="page-title mb-0"><i class="bi bi-upc-scan me-2" style="color:#ff8300;"></i>Bulk Status Scan</h1>
        <p class="page-subtitle mb-0">Scan multiple tracking numbers at once and get real-time updates</p>
    </div>
</div>

<div class="row g-3">
    {{-- LEFT: controls --}}
    <div class="col-12 col-xl-7">
        <div class="bs-panel">
            <div class="row g-4 mb-2">
                <div class="col-md-6">
                    <div class="bs-step-label"><span class="bs-num">1</span>Shipment Type</div>
                    <div class="d-flex gap-2">
                        <div class="bs-type-btn active" data-type="air" onclick="selectType('air')">
                            <div class="bs-type-check"><i class="bi bi-check-lg"></i></div>
                            <i class="bi bi-airplane-fill d-block mb-1"></i>
                            <span style="font-size:.8rem;font-weight:700;">Air Freight</span>
                        </div>
                        <div class="bs-type-btn" data-type="sea" onclick="selectType('sea')">
                            <div class="bs-type-check"><i class="bi bi-check-lg"></i></div>
                            <i class="bi bi-water d-block mb-1"></i>
                            <span style="font-size:.8rem;font-weight:700;">Sea Freight</span>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="bs-step-label"><span class="bs-num">2</span>Update Status To</div>
                    <select id="statusSelect" class="form-select" style="border-radius:10px;padding:10px 12px;font-size:.86rem;font-weight:700;" onchange="onStatusChange()">
                        <option value="">— Just check current status —</option>
                        <optgroup label="Air Freight" id="airGroup">
                            @foreach($airStatuses as $sv => $sl)
                            <option value="{{ $sv }}">{{ $sl }}</option>
                            @endforeach
                        </optgroup>
                        <optgroup label="Sea Freight" id="seaGroup" style="display:none;">
                            @foreach($seaStatuses as $sv => $sl)
                            <option value="{{ $sv }}">{{ $sl }}</option>
                            @endforeach
                        </optgroup>
                    </select>
                    <div style="font-size:.66rem;color:#94a3b8;margin-top:6px;">Select the status you want to update, or leave blank to just check.</div>
                </div>
            </div>

            {{-- Conditional batch-wide extra fields (e.g. Sea Loading -> Container/Vessel/ETD/ETA) --}}
            <div id="extraFieldsBox" style="display:none;background:#fff7ed;border:1px solid #ffe4c4;border-radius:12px;padding:14px;margin:14px 0;">
                <div style="font-size:.76rem;font-weight:800;color:#c2410c;margin-bottom:10px;"><i class="bi bi-box-seam me-1"></i>This status needs a few details — applied to every shipment scanned below</div>
                <div class="row g-2" id="extraFieldsRow"></div>
            </div>

            <hr class="my-3" style="border-color:#f1f5f9;">

            <div class="d-flex justify-content-between align-items-center mb-2">
                <div class="bs-step-label mb-0"><span class="bs-num">3</span>Enter / Paste Tracking Numbers</div>
                <div class="d-flex gap-1">
                    <span class="bs-mode-tab active" data-mode="paste" onclick="switchMode(this)">Paste Batch</span>
                    <span class="bs-mode-tab" data-mode="live" onclick="switchMode(this)">Live Scan</span>
                </div>
            </div>

            <div id="pasteMode">
                <textarea id="pasteArea" class="bs-textarea" maxlength="8000" placeholder="Enter tracking numbers, order numbers or barcodes..." oninput="updatePasteCount()"></textarea>
                <div class="d-flex justify-content-between align-items-center mt-2">
                    <span style="font-size:.68rem;color:#94a3b8;">One per line &middot; <span id="pasteCount">0</span> / 500</span>
                    <div class="d-flex gap-2">
                        <button class="btn btn-sm" style="background:#f1f5f9;color:#475569;border-radius:9px;font-weight:700;font-size:.78rem;padding:8px 16px;" onclick="resetAll()"><i class="bi bi-arrow-clockwise me-1"></i>Reset</button>
                        <button class="btn btn-sm" style="background:#ff8300;color:#fff;border-radius:9px;font-weight:700;font-size:.78rem;padding:8px 20px;" onclick="startBatchScan()" id="startBtn"><i class="bi bi-play-fill me-1"></i>Start Scan</button>
                    </div>
                </div>
            </div>

            <div id="liveMode" style="display:none;">
                <input type="text" id="scanInput" class="bs-scan-input" placeholder="Scan barcode or type tracking / order number, then press Enter..." autocomplete="off">
                <div style="font-size:.68rem;color:#94a3b8;margin-top:6px;"><i class="bi bi-keyboard me-1"></i>Cursor stays here — keep scanning one after another</div>
            </div>
        </div>
    </div>

    {{-- RIGHT: progress + log --}}
    <div class="col-12 col-xl-5">
        <div class="bs-panel mb-3">
            <div style="font-size:.9rem;font-weight:800;color:#0f172a;margin-bottom:14px;">Scan Progress</div>
            <div class="d-flex align-items-center gap-3">
                <div style="position:relative;width:110px;flex-shrink:0;">
                    <canvas id="progChart"></canvas>
                    <div style="position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;pointer-events:none;">
                        <div style="font-size:1.25rem;font-weight:800;color:#0f172a;" id="progPct">0%</div>
                    </div>
                </div>
                <div style="flex:1;">
                    <div class="d-flex justify-content-between" style="font-size:.78rem;padding:4px 0;"><span><span style="display:inline-block;width:8px;height:8px;border-radius:2px;background:#3b82f6;margin-right:6px;"></span>Scanned</span><b id="legScanned">0 (0%)</b></div>
                    <div class="d-flex justify-content-between" style="font-size:.78rem;padding:4px 0;"><span><span style="display:inline-block;width:8px;height:8px;border-radius:2px;background:#16a34a;margin-right:6px;"></span>Updated</span><b id="legUpdated">0 (0%)</b></div>
                    <div class="d-flex justify-content-between" style="font-size:.78rem;padding:4px 0;"><span><span style="display:inline-block;width:8px;height:8px;border-radius:2px;background:#0ea5e9;margin-right:6px;"></span>Up to Date</span><b id="legSame">0 (0%)</b></div>
                    <div class="d-flex justify-content-between" style="font-size:.78rem;padding:4px 0;"><span><span style="display:inline-block;width:8px;height:8px;border-radius:2px;background:#ef4444;margin-right:6px;"></span>Failed</span><b id="legFailed">0 (0%)</b></div>
                </div>
            </div>
            <div style="font-size:.72rem;color:#94a3b8;margin-top:12px;" id="progStatusLine"><span style="display:inline-block;width:6px;height:6px;border-radius:50%;background:#cbd5e1;margin-right:5px;"></span>Ready to scan</div>
        </div>

        <div class="bs-panel">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div style="font-size:.9rem;font-weight:800;color:#0f172a;">Scan Log</div>
                <button class="btn btn-sm" style="background:#f1f5f9;color:#475569;border-radius:8px;font-size:.68rem;" onclick="clearAll()">Clear Log</button>
            </div>
            <div id="scanLog" style="max-height:230px;overflow-y:auto;">
                <div class="bs-empty" id="logEmpty"><i class="bi bi-search"></i><div class="t">No scans yet</div><div class="s">Your scan activity will appear here</div></div>
            </div>
        </div>
    </div>
</div>

{{-- Stat cards --}}
<div class="row g-3 mt-1">
    <div class="col-6 col-md-3"><div class="bs-stat"><div class="d-flex justify-content-between align-items-start"><div><div class="bs-stat-val" id="statTotal">0</div><div class="bs-stat-label">Total Scanned</div></div><div class="bs-stat-icon" style="background:#eef2ff;color:#4f46e5;"><i class="bi bi-upc-scan"></i></div></div></div></div>
    <div class="col-6 col-md-3"><div class="bs-stat"><div class="d-flex justify-content-between align-items-start"><div><div class="bs-stat-val" id="statOk" style="color:#16a34a;">0</div><div class="bs-stat-label">Successfully Updated</div></div><div class="bs-stat-icon" style="background:#d1fae5;color:#16a34a;"><i class="bi bi-check-circle-fill"></i></div></div></div></div>
    <div class="col-6 col-md-3"><div class="bs-stat"><div class="d-flex justify-content-between align-items-start"><div><div class="bs-stat-val" id="statSame" style="color:#0ea5e9;">0</div><div class="bs-stat-label">Up to Date</div></div><div class="bs-stat-icon" style="background:#e0f2fe;color:#0ea5e9;"><i class="bi bi-info-circle-fill"></i></div></div></div></div>
    <div class="col-6 col-md-3"><div class="bs-stat"><div class="d-flex justify-content-between align-items-start"><div><div class="bs-stat-val" id="statFail" style="color:#ef4444;">0</div><div class="bs-stat-label">Failed / Not Found</div></div><div class="bs-stat-icon" style="background:#fee2e2;color:#ef4444;"><i class="bi bi-x-circle-fill"></i></div></div></div></div>
</div>

{{-- Results table --}}
<div class="card mt-3" style="border-radius:14px;overflow:hidden;">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 p-3" style="border-bottom:1px solid #f8fafc;">
        <div style="font-size:.9rem;font-weight:800;color:#0f172a;">Recent Scan Results</div>
        <div class="d-flex gap-2">
            <button class="btn btn-sm" style="background:#f1f5f9;color:#475569;border-radius:9px;font-size:.72rem;font-weight:700;" onclick="exportCsv()"><i class="bi bi-download me-1"></i>Export Results</button>
            <input type="text" id="resSearch" class="res-filter" placeholder="Search in results..." oninput="renderResults()">
        </div>
    </div>
    <div class="res-tabs">
        <span class="res-tab active" data-tab="all" onclick="switchResTab(this)">All (<span id="tabAllCount">0</span>)</span>
        <span class="res-tab" data-tab="updated" onclick="switchResTab(this)">Updated (<span id="tabUpdatedCount">0</span>)</span>
        <span class="res-tab" data-tab="same" onclick="switchResTab(this)">Up to Date (<span id="tabSameCount">0</span>)</span>
        <span class="res-tab" data-tab="failed" onclick="switchResTab(this)">Failed (<span id="tabFailedCount">0</span>)</span>
    </div>
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead>
                <tr style="font-size:.62rem;color:#94a3b8;text-transform:uppercase;background:#f8fafc;">
                    <th class="px-3 py-2">#</th><th>Tracking / Order #</th><th>Type</th><th>Old Status</th><th>New Status</th><th>Updated At</th><th>Result</th>
                </tr>
            </thead>
            <tbody id="resultsBody" style="font-size:.78rem;">
                <tr><td colspan="7">
                    <div class="bs-empty"><i class="bi bi-box-seam"></i><div class="t">No results to display</div><div class="s">Scan tracking numbers to see results here</div></div>
                </td></tr>
            </tbody>
        </table>
    </div>
</div>

{{-- Per-item details modal (e.g. Last Mile courier/tracking, different per shipment) --}}
<div class="modal fade" id="perItemModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog">
        <div class="modal-content" style="border-radius:14px;">
            <div class="modal-header">
                <h6 class="modal-title"><i class="bi bi-box-seam me-2" style="color:#ff8300;"></i>Shipment Details — <span id="piCode"></span></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" onclick="cancelPerItem()"></button>
            </div>
            <div class="modal-body">
                <div style="font-size:.72rem;color:#94a3b8;margin-bottom:12px;">This status needs a few details specific to this shipment</div>
                <div id="piFieldsRow" class="row g-2"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="cancelPerItem()" data-bs-dismiss="modal">Skip this one</button>
                <button type="button" class="btn btn-sm" style="background:#ff8300;color:#fff;" onclick="confirmPerItem()">Confirm &amp; Update</button>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
const extraFieldsConfig = {!! json_encode($extraFields) !!};
const REQUEST_TIMEOUT_MS = 25000; // hard cap so the UI can never hang forever waiting on a slow/dead request
let currentType = 'air';
let results = [];
let currentTab = 'all';
let queueRunning = false;

let progChart = new Chart(document.getElementById('progChart'), {
    type: 'doughnut',
    data: { datasets: [{ data: [1], backgroundColor: ['#e2e8f0'], borderWidth: 0 }] },
    options: { cutout: '72%', plugins: { legend: { display: false }, tooltip: { enabled: false } } }
});

// fetch wrapper with a hard timeout — this is what actually fixes the "hang" bug:
// a dead/slow request now always fails after REQUEST_TIMEOUT_MS instead of leaving the UI stuck forever
async function fetchJson(url, payload) {
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), REQUEST_TIMEOUT_MS);
    try {
        const r = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            body: JSON.stringify(payload),
            signal: controller.signal,
        });
        clearTimeout(timer);
        if (!r.ok) {
            let msg = 'Server error (' + r.status + ')';
            try { const j = await r.json(); if (j.error) msg = j.error; } catch (e) {}
            return { success: false, error: msg };
        }
        return await r.json();
    } catch (e) {
        clearTimeout(timer);
        if (e.name === 'AbortError') return { success: false, error: 'Request timed out — please try again' };
        return { success: false, error: 'Network error — please try again' };
    }
}

function selectType(type) {
    currentType = type;
    document.querySelectorAll('.bs-type-btn').forEach(b => b.classList.toggle('active', b.dataset.type === type));
    document.getElementById('airGroup').style.display = type === 'air' ? '' : 'none';
    document.getElementById('seaGroup').style.display = type === 'sea' ? '' : 'none';
    document.getElementById('statusSelect').value = '';
    onStatusChange();
}

function onStatusChange() {
    const status = document.getElementById('statusSelect').value;
    const cfg = (extraFieldsConfig[currentType] || {})[status];
    const box = document.getElementById('extraFieldsBox');
    const row = document.getElementById('extraFieldsRow');
    row.innerHTML = '';
    box.style.display = 'none';

    const pasteTab = document.querySelector('.bs-mode-tab[data-mode="paste"]');
    const liveTab = document.querySelector('.bs-mode-tab[data-mode="live"]');
    document.getElementById('perItemNotice')?.remove();

    if (cfg && cfg.scope === 'batch') {
        box.style.display = 'block';
        Object.entries(cfg.fields).forEach(([field, label]) => {
            const isDate = field.includes('date');
            row.innerHTML += `<div class="col-md-6">
                <label style="font-size:.72rem;font-weight:700;color:#334155;display:block;margin-bottom:4px;">${label}</label>
                <input type="${isDate ? 'date' : 'text'}" class="form-control form-control-sm extra-field" data-field="${field}" style="border-radius:8px;" required>
            </div>`;
        });
        pasteTab.classList.remove('disabled');
    } else if (cfg && cfg.scope === 'per_item') {
        switchMode(liveTab);
        pasteTab.classList.add('disabled');
        const notice = document.createElement('div');
        notice.id = 'perItemNotice';
        notice.style.cssText = 'background:#fff7ed;border:1px solid #ffe4c4;border-radius:10px;padding:10px 12px;font-size:.72rem;color:#c2410c;margin-bottom:10px;';
        notice.innerHTML = '<i class="bi bi-info-circle me-1"></i>This status asks for shipment-specific details (courier/rider, tracking #) — you\'ll be prompted after each scan. Paste Batch is disabled for this status.';
        document.getElementById('liveMode').prepend(notice);
    } else {
        pasteTab.classList.remove('disabled');
    }
}

function switchMode(el) {
    document.querySelectorAll('.bs-mode-tab').forEach(t => t.classList.remove('active'));
    el.classList.add('active');
    const mode = el.dataset.mode;
    document.getElementById('pasteMode').style.display = mode === 'paste' ? 'block' : 'none';
    document.getElementById('liveMode').style.display = mode === 'live' ? 'block' : 'none';
    if (mode === 'live') document.getElementById('scanInput').focus();
}

function updatePasteCount() {
    const lines = document.getElementById('pasteArea').value.split('\n').map(l => l.trim()).filter(Boolean);
    document.getElementById('pasteCount').textContent = Math.min(lines.length, 500);
}

function getExtraFieldValues() {
    const status = document.getElementById('statusSelect').value;
    const cfg = (extraFieldsConfig[currentType] || {})[status];
    if (!cfg || cfg.scope !== 'batch') return { ok: true, data: {} };
    const data = {};
    let ok = true;
    document.querySelectorAll('.extra-field').forEach(inp => {
        data[inp.dataset.field] = inp.value;
        if (!inp.value) ok = false;
    });
    return { ok, data };
}

// ── Per-item modal ──
let piResolver = null;
function askPerItemFields(code, cfg) {
    return new Promise(resolve => {
        document.getElementById('piCode').textContent = code;
        const row = document.getElementById('piFieldsRow');
        row.innerHTML = '';
        Object.entries(cfg.fields).forEach(([field, label]) => {
            row.innerHTML += `<div class="col-12">
                <label style="font-size:.74rem;font-weight:700;color:#334155;display:block;margin-bottom:4px;">${label}</label>
                <input type="text" class="form-control form-control-sm pi-field" data-field="${field}" style="border-radius:8px;" required>
            </div>`;
        });
        piResolver = resolve;
        try {
            const modalEl = document.getElementById('perItemModal');
            new bootstrap.Modal(modalEl).show();
            setTimeout(() => row.querySelector('input')?.focus(), 300);
        } catch (e) {
            // Bootstrap failed to init for some reason — never hang, just skip this scan
            resolve(null);
        }
    });
}
function confirmPerItem() {
    const data = {};
    let ok = true;
    document.querySelectorAll('.pi-field').forEach(inp => { data[inp.dataset.field] = inp.value; if (!inp.value) ok = false; });
    if (!ok) { alert('Please fill in all fields.'); return; }
    bootstrap.Modal.getInstance(document.getElementById('perItemModal'))?.hide();
    if (piResolver) piResolver(data);
    piResolver = null;
}
function cancelPerItem() {
    if (piResolver) piResolver(null);
    piResolver = null;
}

async function processOne(code, extraOverride) {
    const status = document.getElementById('statusSelect').value;
    const extraData = extraOverride !== undefined ? extraOverride : getExtraFieldValues().data;
    const data = await fetchJson('{{ route("bulk-scan.scan") }}', { type: currentType, status, tracking_number: code, ...extraData });
    addResult(data, code);
}

function addResult(data, code, skipRender) {
    const now = new Date();
    const timeStr = now.toLocaleTimeString('en-US', { hour:'2-digit', minute:'2-digit', second:'2-digit' });
    let kind = 'failed';
    if (data.success && data.unchanged) kind = 'same';
    else if (data.success) kind = 'updated';

    results.push({
        code: data.code || code, order_number: data.order_number || (data.code || code),
        type: currentType, old_status: data.old_status || '—', new_status: data.new_status || '—',
        time: timeStr, kind: kind, error: data.error || null
    });

    const empty = document.getElementById('logEmpty');
    if (empty) empty.remove();
    const log = document.getElementById('scanLog');
    const row = document.createElement('div');
    row.className = 'bs-log-row';
    const badgeColor = kind === 'updated' ? ['#d1fae5','#065f46','Updated'] : kind === 'same' ? ['#e0f2fe','#075985','Up to Date'] : ['#fee2e2','#991b1b','Failed'];
    row.innerHTML = `<span class="bs-log-time">${timeStr}</span><span>${data.order_number || code}</span><span class="bs-log-badge" style="background:${badgeColor[0]};color:${badgeColor[1]};">${badgeColor[2]}</span>`;
    log.insertBefore(row, log.firstChild);
    while (log.children.length > 200) log.removeChild(log.lastChild);

    if (!skipRender) {
        updateStatsAndChart();
        renderResults();
    }
}

function updateStatsAndChart() {
    const total = results.length;
    const updated = results.filter(r => r.kind === 'updated').length;
    const same = results.filter(r => r.kind === 'same').length;
    const failed = results.filter(r => r.kind === 'failed').length;

    document.getElementById('statTotal').textContent = total;
    document.getElementById('statOk').textContent = updated;
    document.getElementById('statSame').textContent = same;
    document.getElementById('statFail').textContent = failed;

    const pct = n => total ? Math.round(n/total*100) : 0;
    document.getElementById('progPct').textContent = total ? pct(updated+same) + '%' : '0%';
    document.getElementById('legScanned').textContent = `${total} (${total?100:0}%)`;
    document.getElementById('legUpdated').textContent = `${updated} (${pct(updated)}%)`;
    document.getElementById('legSame').textContent = `${same} (${pct(same)}%)`;
    document.getElementById('legFailed').textContent = `${failed} (${pct(failed)}%)`;

    if (total > 0) {
        progChart.data.datasets[0].data = [updated, same, failed].some(v => v > 0) ? [updated, same, failed] : [1];
        progChart.data.datasets[0].backgroundColor = [updated, same, failed].some(v => v > 0) ? ['#16a34a','#0ea5e9','#ef4444'] : ['#e2e8f0'];
    } else {
        progChart.data.datasets[0].data = [1];
        progChart.data.datasets[0].backgroundColor = ['#e2e8f0'];
    }
    progChart.update();

    document.getElementById('tabAllCount').textContent = total;
    document.getElementById('tabUpdatedCount').textContent = updated;
    document.getElementById('tabSameCount').textContent = same;
    document.getElementById('tabFailedCount').textContent = failed;

    const line = document.getElementById('progStatusLine');
    if (queueRunning) {
        line.innerHTML = '<span style="display:inline-block;width:6px;height:6px;border-radius:50%;background:#16a34a;margin-right:5px;"></span>Scanning in progress...';
    } else if (total > 0) {
        line.innerHTML = '<span style="display:inline-block;width:6px;height:6px;border-radius:50%;background:#94a3b8;margin-right:5px;"></span>Scan complete';
    } else {
        line.innerHTML = '<span style="display:inline-block;width:6px;height:6px;border-radius:50%;background:#cbd5e1;margin-right:5px;"></span>Ready to scan';
    }
}

function switchResTab(el) {
    document.querySelectorAll('.res-tab').forEach(t => t.classList.remove('active'));
    el.classList.add('active');
    currentTab = el.dataset.tab;
    renderResults();
}

function renderResults() {
    const search = (document.getElementById('resSearch').value || '').toLowerCase();
    let filtered = results.filter(r => currentTab === 'all' || r.kind === currentTab);
    if (search) filtered = filtered.filter(r => (r.order_number+r.code).toLowerCase().includes(search));
    filtered = filtered.slice().reverse();

    const body = document.getElementById('resultsBody');
    if (!filtered.length) {
        body.innerHTML = '<tr><td colspan="7"><div class="bs-empty"><i class="bi bi-box-seam"></i><div class="t">No results to display</div><div class="s">Scan tracking numbers to see results here</div></div></td></tr>';
        return;
    }
    body.innerHTML = filtered.map((r, i) => {
        const badge = r.kind === 'updated' ? ['#d1fae5','#065f46','<i class="bi bi-check-circle-fill me-1"></i>Updated']
                    : r.kind === 'same' ? ['#e0f2fe','#075985','<i class="bi bi-info-circle-fill me-1"></i>Up to Date']
                    : ['#fee2e2','#991b1b','<i class="bi bi-exclamation-triangle-fill me-1"></i>' + (r.error || 'Failed')];
        return `<tr style="border-top:1px solid #f8fafc;">
            <td class="px-3 py-2">${filtered.length - i}</td>
            <td class="fw-700">${r.order_number}</td>
            <td><span class="res-badge" style="background:#f1f5f9;color:#475569;">${r.type.toUpperCase()}</span></td>
            <td style="color:#64748b;">${r.old_status}</td>
            <td class="fw-600">${r.new_status}</td>
            <td style="color:#94a3b8;">${r.time}</td>
            <td><span class="res-badge" style="background:${badge[0]};color:${badge[1]};">${badge[2]}</span></td>
        </tr>`;
    }).join('');
}

function clearAll() {
    results = [];
    document.getElementById('scanLog').innerHTML = '<div class="bs-empty" id="logEmpty"><i class="bi bi-search"></i><div class="t">No scans yet</div><div class="s">Your scan activity will appear here</div></div>';
    updateStatsAndChart();
    renderResults();
}

function resetAll() {
    clearAll();
    document.getElementById('pasteArea').value = '';
    updatePasteCount();
    document.getElementById('scanInput').value = '';
}

function exportCsv() {
    if (!results.length) { alert('No results to export yet.'); return; }
    let csv = 'Tracking/Order#,Type,Old Status,New Status,Time,Result\n';
    results.forEach(r => { csv += `"${r.order_number}","${r.type}","${r.old_status}","${r.new_status}","${r.time}","${r.kind}"\n`; });
    const blob = new Blob([csv], { type: 'text/csv' });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = 'bulk-scan-results.csv';
    a.click();
}

// ── Batch (paste) mode — always releases the button in `finally`, so it can never stay stuck ──
async function startBatchScan() {
    if (queueRunning) return; // guard against double-click while a batch is already running

    const status = document.getElementById('statusSelect').value;
    const cfg = (extraFieldsConfig[currentType] || {})[status];
    if (cfg && cfg.scope === 'per_item') {
        alert('This status needs different details per shipment. Please switch to Live Scan mode.');
        return;
    }
    const extras = getExtraFieldValues();
    if (!extras.ok) { alert('Please fill in all required details above before scanning.'); return; }

    const lines = document.getElementById('pasteArea').value.split('\n').map(l => l.trim()).filter(Boolean).slice(0, 500);
    if (!lines.length) { alert('Paste at least one tracking number.'); return; }

    queueRunning = true;
    const btn = document.getElementById('startBtn');
    btn.disabled = true;
    btn.innerHTML = `<span class="spinner-border spinner-border-sm me-1"></span>Scanning ${lines.length}...`;
    updateStatsAndChart();

    try {
        const data = await fetchJson('{{ route("bulk-scan.scan-batch") }}', { type: currentType, status, codes: lines, ...extras.data });
        if (data.success && data.results) {
            data.results.forEach(res => addResult(res, res.code, true));
            renderResults();
        } else {
            alert(data.error || 'Batch scan failed. Please try again.');
        }
    } finally {
        queueRunning = false;
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-play-fill me-1"></i>Start Scan';
        updateStatsAndChart();
        document.getElementById('pasteArea').value = '';
        updatePasteCount();
    }
}

// ── Live (single scan) mode — always releases the input in `finally` ──
document.getElementById('scanInput').addEventListener('keydown', async function(e) {
    if (e.key !== 'Enter') return;
    e.preventDefault();
    const code = this.value.trim();
    if (!code || this.disabled) return;
    this.value = '';
    this.disabled = true;

    try {
        const status = document.getElementById('statusSelect').value;
        const cfg = (extraFieldsConfig[currentType] || {})[status];

        if (cfg && cfg.scope === 'per_item') {
            const data = await askPerItemFields(code, cfg);
            if (data !== null) await processOne(code, data);
        } else {
            const extras = getExtraFieldValues();
            if (!extras.ok) { alert('Please fill in all required details above before scanning.'); }
            else await processOne(code);
        }
    } finally {
        this.disabled = false;
        this.focus();
    }
});

onStatusChange();
</script>
@endpush
