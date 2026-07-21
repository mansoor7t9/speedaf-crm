@extends('layouts.app')
@section('title', 'Bulk Status Scan')
@section('content')

<style>
.bs-type-btn { flex:1;padding:14px;border-radius:12px;border:2px solid #e2e8f0;background:#fff;text-align:center;cursor:pointer;transition:.15s; }
.bs-type-btn.active { border-color:#ff8300;background:#fff7ed; }
.bs-type-btn i { font-size:1.5rem;color:#94a3b8; }
.bs-type-btn.active i { color:#ff8300; }
.bs-scan-input { width:100%;font-size:1.1rem;font-weight:700;border:2px solid #e2e8f0;border-radius:12px;padding:14px 16px;letter-spacing:.5px; }
.bs-scan-input:focus { border-color:#ff8300;outline:none;box-shadow:0 0 0 3px rgba(255,131,0,.12); }
.bs-row { display:flex;align-items:center;gap:10px;padding:10px 14px;border-bottom:1px solid #f8fafc; }
.bs-row:last-child{border-bottom:none;}
.bs-row.ok { background:#f0fdf4; }
.bs-row.fail { background:#fef2f2; }
.bs-icon { width:28px;height:28px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:.8rem;color:#fff;flex-shrink:0; }
.bs-stat { background:#fff;border:1px solid #f1f5f9;border-radius:12px;padding:14px;text-align:center; }
.bs-stat-val { font-size:1.4rem;font-weight:800;color:#0f172a; }
.bs-stat-label { font-size:.68rem;color:#94a3b8;font-weight:600; }
</style>

<div class="mb-3">
    <h1 class="page-title mb-0"><i class="bi bi-upc-scan me-2" style="color:#ff8300;"></i>Bulk Status Scan</h1>
    <p class="page-subtitle mb-0">Select a status, then scan or type tracking numbers one by one — every shipment updates instantly, everywhere in the system</p>
</div>

<div class="row g-3">
    <div class="col-12 col-lg-7">
        <div class="card" style="border-radius:14px;padding:20px;">
            {{-- Step 1: shipment type --}}
            <div style="font-size:.8rem;font-weight:800;color:#0f172a;margin-bottom:8px;">1. Shipment Type</div>
            <div class="d-flex gap-2 mb-4">
                <div class="bs-type-btn active" data-type="air" onclick="selectType('air')">
                    <i class="bi bi-airplane-fill d-block mb-1"></i>
                    <span style="font-size:.82rem;font-weight:700;">Air Freight</span>
                </div>
                <div class="bs-type-btn" data-type="sea" onclick="selectType('sea')">
                    <i class="bi bi-water d-block mb-1"></i>
                    <span style="font-size:.82rem;font-weight:700;">Sea Freight</span>
                </div>
            </div>

            {{-- Step 2: status --}}
            <div style="font-size:.8rem;font-weight:800;color:#0f172a;margin-bottom:8px;">2. New Status</div>
            <select id="statusSelect" class="form-select mb-4" style="border-radius:10px;padding:10px 12px;font-size:.88rem;font-weight:700;">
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
            <div class="alert alert-info py-2 px-3 mb-4" style="font-size:.72rem;">
                <i class="bi bi-info-circle me-1"></i>
                Statuses needing extra details (Inbound weight/pricing, TCS tracking number) aren't available here — update those individually from the order page.
            </div>

            {{-- Step 3: scan --}}
            <div style="font-size:.8rem;font-weight:800;color:#0f172a;margin-bottom:8px;">3. Scan / Enter Tracking Number</div>
            <input type="text" id="scanInput" class="bs-scan-input" placeholder="Scan barcode or type tracking / order number, then press Enter..." autocomplete="off" autofocus>
            <div style="font-size:.68rem;color:#94a3b8;margin-top:6px;"><i class="bi bi-keyboard me-1"></i>Cursor stays here — just keep scanning one after another</div>
        </div>

        {{-- Stats --}}
        <div class="row g-2 mt-3">
            <div class="col-4"><div class="bs-stat"><div class="bs-stat-val" id="statTotal" style="color:#0f172a;">0</div><div class="bs-stat-label">Scanned</div></div></div>
            <div class="col-4"><div class="bs-stat"><div class="bs-stat-val" id="statOk" style="color:#16a34a;">0</div><div class="bs-stat-label">Updated</div></div></div>
            <div class="col-4"><div class="bs-stat"><div class="bs-stat-val" id="statFail" style="color:#ef4444;">0</div><div class="bs-stat-label">Failed</div></div></div>
        </div>
    </div>

    {{-- Results log --}}
    <div class="col-12 col-lg-5">
        <div class="card" style="border-radius:14px;overflow:hidden;">
            <div class="d-flex justify-content-between align-items-center p-3" style="border-bottom:1px solid #f8fafc;">
                <div style="font-size:.85rem;font-weight:800;color:#0f172a;">Scan Log</div>
                <button class="btn btn-sm" style="background:#f1f5f9;color:#475569;border-radius:8px;font-size:.7rem;" onclick="clearLog()">Clear</button>
            </div>
            <div id="scanLog" style="max-height:520px;overflow-y:auto;">
                <div class="text-center py-5" style="color:#94a3b8;font-size:.82rem;" id="emptyState">
                    <i class="bi bi-upc-scan" style="font-size:2rem;display:block;margin-bottom:8px;"></i>
                    Start scanning to see results here
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
let currentType = 'air';
let stats = { total: 0, ok: 0, fail: 0 };

function selectType(type) {
    currentType = type;
    document.querySelectorAll('.bs-type-btn').forEach(b => b.classList.toggle('active', b.dataset.type === type));
    document.getElementById('airGroup').style.display = type === 'air' ? '' : 'none';
    document.getElementById('seaGroup').style.display = type === 'sea' ? '' : 'none';
    const sel = document.getElementById('statusSelect');
    const firstVisible = sel.querySelector(type === 'air' ? '#airGroup option' : '#seaGroup option');
    if (firstVisible) sel.value = firstVisible.value;
    document.getElementById('scanInput').focus();
}

function clearLog() {
    document.getElementById('scanLog').innerHTML = '<div class="text-center py-5" style="color:#94a3b8;font-size:.82rem;" id="emptyState"><i class="bi bi-upc-scan" style="font-size:2rem;display:block;margin-bottom:8px;"></i>Start scanning to see results here</div>';
    stats = { total: 0, ok: 0, fail: 0 };
    updateStats();
}

function updateStats() {
    document.getElementById('statTotal').textContent = stats.total;
    document.getElementById('statOk').textContent = stats.ok;
    document.getElementById('statFail').textContent = stats.fail;
}

function addLogRow(success, html) {
    const empty = document.getElementById('emptyState');
    if (empty) empty.remove();
    const log = document.getElementById('scanLog');
    const row = document.createElement('div');
    row.className = 'bs-row ' + (success ? 'ok' : 'fail');
    row.innerHTML = html;
    log.insertBefore(row, log.firstChild);
}

const input = document.getElementById('scanInput');
input.addEventListener('keydown', function(e) {
    if (e.key !== 'Enter') return;
    e.preventDefault();
    const code = input.value.trim();
    if (!code) return;
    input.value = '';
    input.disabled = true;

    const status = document.getElementById('statusSelect').value;

    fetch('{{ route("bulk-scan.scan") }}', {
        method: 'POST',
        headers: { 'Content-Type':'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        body: JSON.stringify({ type: currentType, status: status, tracking_number: code })
    })
    .then(r => r.json())
    .then(data => {
        stats.total++;
        if (data.success) {
            stats.ok++;
            addLogRow(true, `
                <div class="bs-icon" style="background:#16a34a;"><i class="bi bi-check-lg"></i></div>
                <div style="flex:1;min-width:0;">
                    <div style="font-size:.78rem;font-weight:700;color:#0f172a;">${data.order_number}</div>
                    <div style="font-size:.68rem;color:#64748b;">${data.customer} &middot; ${data.old_status} &rarr; <b>${data.new_status}</b></div>
                </div>`);
        } else {
            stats.fail++;
            addLogRow(false, `
                <div class="bs-icon" style="background:#ef4444;"><i class="bi bi-x-lg"></i></div>
                <div style="flex:1;min-width:0;">
                    <div style="font-size:.78rem;font-weight:700;color:#991b1b;">${data.code || code}</div>
                    <div style="font-size:.68rem;color:#64748b;">${data.error}</div>
                </div>`);
        }
        updateStats();
    })
    .catch(() => {
        stats.total++; stats.fail++;
        addLogRow(false, `<div class="bs-icon" style="background:#ef4444;"><i class="bi bi-x-lg"></i></div><div><div style="font-size:.78rem;font-weight:700;color:#991b1b;">${code}</div><div style="font-size:.68rem;color:#64748b;">Network error, try again</div></div>`);
        updateStats();
    })
    .finally(() => {
        input.disabled = false;
        input.focus();
    });
});
</script>
@endpush
