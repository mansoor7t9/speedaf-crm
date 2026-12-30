@extends('layouts.app')
@section('title', 'Scanner Scan')
@section('content')

<style>
.scn-header { margin-bottom: 20px; }
.scn-header h1 { font-size: 1.5rem; font-weight: 800; color: #0f172a; margin: 0; }
.scn-header p { font-size: .8rem; color: #94a3b8; margin: 2px 0 0; }

.scn-toggle { display:flex; gap:8px; margin-bottom:20px; }
.scn-toggle button {
    padding:11px 20px; border-radius:12px; border:1.5px solid #e2e8f0; background:#fff;
    font-weight:700; font-size:.85rem; color:#475569; cursor:pointer; transition:all .15s;
}
.scn-toggle button.active { background:#ff8300; border-color:#ff8300; color:#fff; box-shadow:0 3px 10px rgba(255,131,0,.25); }

.scn-scan-card {
    background:#fff; border:1.5px solid #ffead1; border-radius:20px; padding:44px 48px;
    text-align:center; box-shadow:0 4px 16px rgba(0,0,0,.04); margin-bottom:20px;
}
.scn-icon-circle {
    width:72px; height:72px; border-radius:20px; background:#fff7ed; color:#ff8300;
    display:flex; align-items:center; justify-content:center; font-size:1.9rem; margin:0 auto 16px;
}
.scn-input-wrap { max-width:640px; margin:0 auto; }
#scnInput {
    width:100%; padding:16px 20px; border-radius:14px; border:2px solid #ff8300;
    background:#f8fafc; font-size:1rem; font-weight:600; text-align:center; color:#0f172a;
}
#scnInput:focus { outline:none; box-shadow:0 0 0 4px rgba(255,131,0,.12); }
.scn-hint { font-size:.72rem; color:#94a3b8; margin-top:10px; }

.scn-result { background:#fff; border:1.5px solid #d7f7e3; border-radius:18px; padding:28px 32px; margin-bottom:20px; display:none; }
.scn-result.not-found { border-color:#fecaca; }
.scn-result-head { display:flex; justify-content:space-between; align-items:center; margin-bottom:18px; }
.scn-result-label { font-size:.68rem; font-weight:800; letter-spacing:.5px; color:#ff8300; text-transform:uppercase; }
.scn-badge { font-size:.68rem; font-weight:800; padding:5px 12px; border-radius:20px; background:#dcfce7; color:#0e9f6c; }
.scn-badge.miss { background:#fee2e2; color:#b91c1c; }
.scn-info-row { display:flex; gap:40px; flex-wrap:wrap; margin-bottom:18px; }
.scn-info-col label { display:block; font-size:.64rem; font-weight:800; letter-spacing:.4px; color:#94a3b8; text-transform:uppercase; margin-bottom:4px; }
.scn-info-col div { font-size:1rem; font-weight:800; color:#0f172a; }
.scn-transition { display:flex; align-items:center; gap:14px; margin-bottom:20px; }
.scn-pill { padding:11px 18px; border-radius:12px; font-weight:700; font-size:.82rem; background:#f8fafc; color:#64748b; }
.scn-pill.active { background:#ff8300; color:#fff; }
.scn-arrow { font-size:1.2rem; font-weight:800; color:#ff8300; }
.scn-btn { padding:14px 26px; border-radius:14px; border:none; font-weight:700; font-size:.85rem; cursor:pointer; }
.scn-btn-confirm { background:#ff8300; color:#fff; }
.scn-btn-confirm:disabled { opacity:.6; cursor:not-allowed; }
.scn-btn-open { background:#eef2ff; color:#4f46e5; text-decoration:none; display:inline-flex; align-items:center; gap:6px; }
.scn-note { font-size:.76rem; color:#94a3b8; margin-top:4px; }

.scn-inbound-fields { max-width:520px; }
.scn-field-label { display:block; font-size:.64rem; font-weight:800; letter-spacing:.4px; color:#94a3b8; text-transform:uppercase; margin-bottom:4px; text-align:left; }
.scn-inbound-fields .form-control { border-radius:10px; border:1.5px solid #e2e8f0; font-weight:600; }

.scn-recent { background:#fff; border:1px solid #f1f5f9; border-radius:16px; overflow:hidden; }
.scn-recent-title { font-size:.7rem; font-weight:800; letter-spacing:.5px; color:#94a3b8; text-transform:uppercase; padding:18px 24px 8px; }
.scn-recent table { width:100%; border-collapse:collapse; font-size:.8rem; }
.scn-recent th { text-align:left; font-size:.64rem; font-weight:800; color:#94a3b8; text-transform:uppercase; letter-spacing:.4px; padding:8px 24px; }
.scn-recent td { padding:10px 24px; border-top:1px solid #f8fafc; color:#334155; }
.scn-recent tr:nth-child(even) td { background:#fbfcfe; }
.scn-recent .change { color:#ff8300; font-weight:700; }
.scn-empty-recent { padding:40px 20px; text-align:center; color:#cbd5e1; font-size:.82rem; }

.scn-ctn-list { max-height:260px; overflow-y:auto; border:1px solid #f1f5f9; border-radius:12px; margin-bottom:16px; text-align:left; }
.scn-ctn-row { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:10px 16px; border-top:1px solid #f8fafc; font-size:.82rem; }
.scn-ctn-row:first-child { border-top:none; }
.scn-ctn-row .ord { font-weight:700; color:#0f172a; }
.scn-ctn-row .cust { color:#94a3b8; font-size:.74rem; }
.scn-ctn-row .st { font-size:.68rem; font-weight:700; padding:3px 10px; border-radius:20px; background:#f1f5f9; color:#64748b; white-space:nowrap; }
.scn-ctn-apply-row { display:flex; align-items:flex-end; gap:12px; flex-wrap:wrap; text-align:left; }
.scn-ctn-apply-row .scn-field-label { margin-bottom:4px; }
.scn-ctn-apply-row select { border-radius:10px; border:1.5px solid #e2e8f0; font-weight:600; padding:9px 12px; min-width:220px; }
</style>

<div class="scn-header">
    <h1><i class="bi bi-upc-scan me-2" style="color:#ff8300;"></i>Scanner Scan</h1>
    <p>Scan a tracking number to instantly update shipment status — works for Air &amp; Sea orders.</p>
</div>

<div class="scn-toggle">
    <button type="button" id="scnTypeAir" class="active" onclick="scnSetType('air')"><i class="bi bi-airplane-fill me-1"></i>Air Orders</button>
    <button type="button" id="scnTypeSea" onclick="scnSetType('sea')"><i class="bi bi-water me-1"></i>Sea Orders</button>
    <button type="button" id="scnTypeContainer" onclick="scnSetType('container')"><i class="bi bi-box-seam-fill me-1"></i>Container (Bulk)</button>
</div>

<div class="scn-scan-card">
    <div class="scn-icon-circle"><i class="bi bi-upc-scan"></i></div>
    <div class="scn-input-wrap">
        <input type="text" id="scnInput" value="{{ is_string(request('waybill')) ? request('waybill') : '' }}" placeholder="Scan or type tracking number... (e.g. PKS20269675)" autocomplete="off" autofocus>
        <div class="scn-hint" id="scnHint">Works with any USB/Bluetooth barcode scanner (keyboard-wedge) or manual entry — press Enter to scan</div>
    </div>
</div>

<div class="scn-result" id="scnResult"></div>

<div class="scn-recent">
    <div class="scn-recent-title">Recent Scans</div>
    <div id="scnRecentBody">
        <div class="scn-empty-recent">No scans yet this session — scan a tracking number above to get started.</div>
    </div>
</div>

<script>
let scnType = 'air';
let scnLast = null; // last lookup result
const scnRecent = [];

function scnSetType(t) {
    scnType = t;
    document.getElementById('scnTypeAir').classList.toggle('active', t === 'air');
    document.getElementById('scnTypeSea').classList.toggle('active', t === 'sea');
    document.getElementById('scnTypeContainer').classList.toggle('active', t === 'container');
    document.getElementById('scnResult').style.display = 'none';
    scnInput.value = '';
    if (t === 'container') {
        scnInput.placeholder = 'Scan or type container number... (e.g. MSKU1234567)';
        document.getElementById('scnHint').textContent = 'Scans every shipment inside this container so you can push them all to the same status at once';
    } else {
        scnInput.placeholder = 'Scan or type tracking number... (e.g. PKS20269675)';
        document.getElementById('scnHint').textContent = 'Works with any USB/Bluetooth barcode scanner (keyboard-wedge) or manual entry — press Enter to scan';
    }
    scnInput.focus();
}

const scnInput = document.getElementById('scnInput');
if (scnInput.value) {
    const initialNumber = scnInput.value;
    scnSetType(@json(request('mode') === 'sea' ? 'sea' : 'air'));
    scnInput.value = initialNumber;
    scnInput.select();
}
scnInput.addEventListener('keydown', function(e) {
    if (e.key === 'Enter' && scnInput.value.trim()) {
        e.preventDefault();
        if (scnType === 'container') {
            scnLookupContainer(scnInput.value.trim());
        } else {
            scnLookup(scnInput.value.trim());
        }
    }
});

function scnLookup(number) {
    const resEl = document.getElementById('scnResult');
    resEl.style.display = 'block';
    resEl.className = 'scn-result';
    resEl.innerHTML = '<div style="text-align:center;color:#94a3b8;padding:20px;"><span class="spinner-border spinner-border-sm me-2"></span>Looking up ' + number.replace(/</g,'') + '...</div>';

    $.ajax({
        url: '{{ route('operations.scanner.lookup') }}',
        method: 'POST',
        data: { tracking_number: number },
        success: function(res) {
            scnInput.value = '';
            if (!res.found) {
                resEl.className = 'scn-result not-found';
                resEl.innerHTML = '<div style="text-align:center;color:#b91c1c;font-weight:700;padding:12px;"><i class="bi bi-x-circle-fill me-2"></i>' + (res.message || 'No order found for this tracking number.') + '</div>';
                return;
            }
            scnLast = res;
            scnRenderResult(res);
        },
        error: function() {
            resEl.className = 'scn-result not-found';
            resEl.innerHTML = '<div style="text-align:center;color:#b91c1c;font-weight:700;padding:12px;">Lookup failed. Please try again.</div>';
        }
    });
}

function scnRenderResult(r) {
    const resEl = document.getElementById('scnResult');
    resEl.className = 'scn-result';

    let transitionHtml, actionHtml;

    if (r.is_final) {
        transitionHtml = '<div class="scn-pill active"><i class="bi bi-check-circle-fill me-1"></i>' + r.current_label + ' (final status)</div>';
        actionHtml = '<div class="scn-note">This order has already reached its final status.</div>';
    } else {
        transitionHtml =
            '<div class="scn-pill">' + r.current_label + '</div>' +
            '<div class="scn-arrow">&rarr;</div>' +
            '<div class="scn-pill active">' + r.next_label + ' (next)</div>';

        if (r.needs_extra && r.popup_type === 'sea_inbound') {
            var todayStr = new Date().toISOString().slice(0, 10);
            actionHtml =
                '<div class="scn-inbound-fields">' +
                    '<div class="row g-2 mb-2">' +
                        '<div class="col-6"><label class="scn-field-label">Total Cartons *</label><input type="number" min="1" step="1" id="scnCartons" class="form-control form-control-sm"></div>' +
                        '<div class="col-6"><label class="scn-field-label">Total Gross Weight (kg) *</label><input type="number" min="0" step="0.01" id="scnWeight" class="form-control form-control-sm"></div>' +
                        '<div class="col-6"><label class="scn-field-label">CBM *</label><input type="number" min="0" step="0.001" id="scnCbm" class="form-control form-control-sm"></div>' +
                        '<div class="col-6"><label class="scn-field-label">Inbound Date *</label><input type="date" id="scnInboundDate" class="form-control form-control-sm" value="' + todayStr + '"></div>' +
                    '</div>' +
                    '<button type="button" class="scn-btn scn-btn-confirm" id="scnConfirmBtn" onclick="scnConfirmInbound()">' +
                    '<i class="bi bi-check-lg me-1"></i>Confirm Inbound &amp; Advance</button>' +
                '</div>';
        } else if (r.needs_extra) {
            actionHtml =
                '<a href="' + r.show_url + '" class="scn-btn scn-btn-open" target="_blank">' +
                '<i class="bi bi-box-arrow-up-right"></i> Open Full Order to Advance</a>' +
                '<div class="scn-note">This step needs extra details (file, weight, receiver name, etc.) — complete it on the full order page.</div>';
        } else {
            actionHtml =
                '<button type="button" class="scn-btn scn-btn-confirm" id="scnConfirmBtn" onclick="scnConfirmAdvance()">' +
                '<i class="bi bi-check-lg me-1"></i>Confirm &amp; Advance Status</button>';
        }
    }

    resEl.innerHTML =
        '<div class="scn-result-head">' +
            '<div class="scn-result-label">Scanned Order</div>' +
            '<div class="scn-badge"><i class="bi bi-check-circle-fill me-1"></i>Match Found</div>' +
        '</div>' +
        '<div class="scn-info-row">' +
            '<div class="scn-info-col"><label>Order #</label><div>' + r.order_number + '</div></div>' +
            '<div class="scn-info-col"><label>Customer</label><div>' + r.customer_name + '</div></div>' +
            '<div class="scn-info-col"><label>Type</label><div>' + r.shipment_label + '</div></div>' +
        '</div>' +
        '<div class="scn-transition">' + transitionHtml + '</div>' +
        actionHtml;
}

function scnConfirmAdvance() {
    if (!scnLast || !scnLast.next_status) return;
    const btn = document.getElementById('scnConfirmBtn');
    if (btn) { btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Saving...'; }

    $.ajax({
        url: scnLast.status_update_url,
        method: 'PATCH',
        data: { status: scnLast.next_status },
        success: function(res) {
            if (res.success === false) {
                alert(res.error || 'Failed to update status.');
                if (btn) { btn.disabled = false; btn.innerHTML = '<i class="bi bi-check-lg me-1"></i>Confirm &amp; Advance Status'; }
                return;
            }
            scnAddRecent(scnLast);
            document.getElementById('scnResult').style.display = 'none';
            scnInput.focus();
        },
        error: function(xhr) {
            alert(xhr.responseJSON?.error || xhr.responseJSON?.message || 'Failed to update status.');
            if (btn) { btn.disabled = false; btn.innerHTML = '<i class="bi bi-check-lg me-1"></i>Confirm &amp; Advance Status'; }
        }
    });
}

function scnConfirmInbound() {
    if (!scnLast || !scnLast.status_update_url) return;
    const cartons = document.getElementById('scnCartons').value.trim();
    const weight = document.getElementById('scnWeight').value.trim();
    const cbm = document.getElementById('scnCbm').value.trim();
    const inboundDate = document.getElementById('scnInboundDate').value;

    if (!cartons || !weight || !cbm || !inboundDate) {
        alert('Please fill in Total Cartons, Gross Weight, CBM and Inbound Date.');
        return;
    }

    const btn = document.getElementById('scnConfirmBtn');
    if (btn) { btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Saving...'; }

    // Recompute Charge / Total Amount from the order's saved Charge Unit + Charge Rate
    // (set at order creation) so the sea table & Total Revenue don't go blank after Inbound.
    const chargeUnit = scnLast.charge_unit || 'kg';
    const chargeRate = parseFloat(scnLast.charge_rate) || 0;
    const basisVal    = chargeUnit === 'cbm' ? parseFloat(cbm) : parseFloat(weight);
    const freightAmt  = (basisVal || 0) * chargeRate;

    const scnInboundData = {
        status: 'inbound',
        total_weight_kg: weight,
        total_cbm: cbm,
        inbound_date: inboundDate,
        freight_amount: freightAmt,
        total_amount: freightAmt,
        item_data: JSON.stringify([{ cartons: cartons, weight: weight, cbm: cbm, sell: chargeRate, freight: freightAmt }]),
    };
    if (chargeUnit === 'kg') {
        scnInboundData.rate_per_kg = chargeRate;
        scnInboundData.selling_price_per_kg = chargeRate;
    }

    $.ajax({
        url: scnLast.status_update_url,
        method: 'PATCH',
        data: scnInboundData,
        success: function(res) {
            if (res.success === false) {
                alert(res.error || 'Failed to update status.');
                if (btn) { btn.disabled = false; btn.innerHTML = '<i class="bi bi-check-lg me-1"></i>Confirm Inbound &amp; Advance'; }
                return;
            }
            scnAddRecent(scnLast);
            document.getElementById('scnResult').style.display = 'none';
            scnInput.focus();
        },
        error: function(xhr) {
            alert(xhr.responseJSON?.error || xhr.responseJSON?.message || 'Failed to update status.');
            if (btn) { btn.disabled = false; btn.innerHTML = '<i class="bi bi-check-lg me-1"></i>Confirm Inbound &amp; Advance'; }
        }
    });
}

let scnCtnLast = null; // last container lookup result

function scnLookupContainer(number) {
    const resEl = document.getElementById('scnResult');
    resEl.style.display = 'block';
    resEl.className = 'scn-result';
    resEl.innerHTML = '<div style="text-align:center;color:#94a3b8;padding:20px;"><span class="spinner-border spinner-border-sm me-2"></span>Looking up container ' + number.replace(/</g,'') + '...</div>';

    $.ajax({
        url: '{{ route('operations.scanner.lookup-container') }}',
        method: 'POST',
        data: { container_number: number },
        success: function(res) {
            scnInput.value = '';
            if (!res.found) {
                resEl.className = 'scn-result not-found';
                resEl.innerHTML = '<div style="text-align:center;color:#b91c1c;font-weight:700;padding:12px;"><i class="bi bi-x-circle-fill me-2"></i>' + (res.message || 'No shipments found for this container.') + '</div>';
                return;
            }
            scnCtnLast = res;
            scnRenderContainerResult(res);
        },
        error: function() {
            resEl.className = 'scn-result not-found';
            resEl.innerHTML = '<div style="text-align:center;color:#b91c1c;font-weight:700;padding:12px;">Lookup failed. Please try again.</div>';
        }
    });
}

function scnRenderContainerResult(r) {
    const resEl = document.getElementById('scnResult');
    resEl.className = 'scn-result';

    const rows = r.orders.map(function(o) {
        return '<div class="scn-ctn-row">' +
            '<div><div class="ord">' + o.order_number + '</div><div class="cust">' + o.customer + '</div></div>' +
            '<div class="st">' + o.status_label + '</div>' +
        '</div>';
    }).join('');

    const options = Object.keys(r.bulk_statuses).map(function(key) {
        return '<option value="' + key + '">' + r.bulk_statuses[key] + '</option>';
    }).join('');

    resEl.innerHTML =
        '<div class="scn-result-head">' +
            '<div class="scn-result-label">Container ' + r.container_number + '</div>' +
            '<div class="scn-badge"><i class="bi bi-box-seam-fill me-1"></i>' + r.count + ' shipment' + (r.count===1?'':'s') + '</div>' +
        '</div>' +
        '<div class="scn-ctn-list">' + rows + '</div>' +
        '<div class="scn-ctn-apply-row">' +
            '<div>' +
                '<label class="scn-field-label">Push all shipments to</label>' +
                '<select id="scnCtnStatus">' + options + '</select>' +
            '</div>' +
            '<button type="button" class="scn-btn scn-btn-confirm" id="scnCtnApplyBtn" onclick="scnApplyContainer()">' +
            '<i class="bi bi-check-lg me-1"></i>Apply to All</button>' +
        '</div>' +
        '<div class="scn-note">Departed / Loading is set from the Containers page when dispatching; Last Mile needs a courier &amp; tracking # per shipment — use the Sea scan mode for that one.</div>';
}

function scnApplyContainer() {
    if (!scnCtnLast) return;
    const status = document.getElementById('scnCtnStatus').value;
    const codes = scnCtnLast.orders.map(function(o) { return o.order_number; });

    const btn = document.getElementById('scnCtnApplyBtn');
    btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Updating...';

    $.ajax({
        url: '{{ route('bulk-scan.scan-batch') }}',
        method: 'POST',
        data: { type: 'sea', status: status, codes: codes },
        success: function(res) {
            if (!res.success) {
                alert(res.error || 'Bulk update failed.');
                btn.disabled = false; btn.innerHTML = '<i class="bi bi-check-lg me-1"></i>Apply to All';
                return;
            }
            const failed = (res.results || []).filter(function(x) { return !x.success; });
            if (failed.length) {
                alert(failed.length + ' shipment(s) could not be updated: ' + failed.map(function(f) { return f.code + ' — ' + f.error; }).join(', '));
            }
            scnCtnLast.orders.forEach(function(o) {
                scnAddRecent({ order_number: o.order_number, customer_name: o.customer, shipment_label: 'Sea', current_label: o.status_label, next_label: (scnCtnLast.bulk_statuses[status] || status) });
            });
            document.getElementById('scnResult').style.display = 'none';
            scnCtnLast = null;
            scnInput.focus();
        },
        error: function(xhr) {
            alert(xhr.responseJSON?.error || 'Bulk update failed.');
            btn.disabled = false; btn.innerHTML = '<i class="bi bi-check-lg me-1"></i>Apply to All';
        }
    });
}

function scnAddRecent(r) {
    scnRecent.unshift({
        time: new Date().toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'}),
        order: r.order_number,
        customer: r.customer_name,
        type: r.shipment_label,
        change: r.current_label + ' → ' + r.next_label,
    });
    if (scnRecent.length > 15) scnRecent.pop();

    const body = document.getElementById('scnRecentBody');
    body.innerHTML =
        '<table><thead><tr><th>Time</th><th>Order #</th><th>Customer</th><th>Type</th><th>Status Change</th></tr></thead><tbody>' +
        scnRecent.map(function(row) {
            return '<tr><td>' + row.time + '</td><td>' + row.order + '</td><td>' + row.customer + '</td><td>' + row.type + '</td><td class="change">' + row.change + '</td></tr>';
        }).join('') +
        '</tbody></table>';
}
</script>

@endsection

