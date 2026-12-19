@extends('layouts.app')
@section('title','Air Orders')
@section('content')

<style>
input[type=number]::-webkit-inner-spin-button,
input[type=number]::-webkit-outer-spin-button { -webkit-appearance:none;margin:0; }
input[type=number] { -moz-appearance:textfield; }

.del-btn {
    width:26px;height:26px;border-radius:6px;
    border:1px solid rgba(239,68,68,.3);
    background:rgba(239,68,68,.06);color:#ef4444;
    cursor:pointer;display:flex;align-items:center;justify-content:center;
    font-size:.75rem;transition:all .15s;
}
.del-btn:hover{background:rgba(239,68,68,.12);}
.filter-form .form-control,
.filter-form .form-select { height:34px;font-size:.78rem;border-radius:4px; }
.filter-form .btn { height:34px;font-size:.78rem;border-radius:4px; }

/* ── Dense data table (Speedaf OPA-style) ───────────────── */
.filter-grid { display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:10px 12px;align-items:end; }
.filter-field label { display:block;font-size:.62rem;font-weight:700;color:var(--primary);text-transform:uppercase;letter-spacing:.4px;margin-bottom:4px; }
.filter-field .form-control,
.filter-field .form-select { height:34px;font-size:.78rem;border-radius:4px;width:100%; }
.filter-actions { display:flex;gap:8px; }
.quick-dates { display:flex;gap:6px;margin-top:10px;padding-top:10px;border-top:1px solid var(--border); }
.quick-date-btn {
    font-size:.72rem;padding:5px 14px;border-radius:7px;text-decoration:none;font-weight:700;
    border:1.5px solid var(--border);background:#fff;color:var(--text-muted);transition:all .15s;
}
.quick-date-btn.active { background:var(--primary);color:#fff;border-color:var(--primary); }

/* ── Summary strip (legacy full-width — kept for other pages sharing this partial) ── */
.oa-summary {
    display:flex; gap:0; margin-bottom:16px; border-radius:16px; overflow:hidden;
    background:linear-gradient(135deg, rgba(255,106,0,.07), rgba(255,106,0,.015));
    border:1px solid var(--border);
}
.oa-summary-item { flex:1; padding:18px 24px; border-right:1px solid var(--border); }
.oa-summary-item:last-child { border-right:none; }
.oa-summary-value { font-size:1.5rem; font-weight:800; color:var(--dark); line-height:1; }
.oa-summary-label { font-size:.66rem; font-weight:700; color:var(--text-muted); text-transform:uppercase; letter-spacing:.6px; margin-top:5px; }

/* ── Compact summary, docked into the pipeline row's empty space (right end) ── */
.oa-summary-compact { display:flex; align-items:center; gap:16px; flex-shrink:0; margin-left:auto; padding-left:16px; }
.oa-summary-compact-value { font-size:1rem; font-weight:800; color:var(--dark); line-height:1; white-space:nowrap; }
.oa-summary-compact-label { font-size:.58rem; font-weight:700; color:var(--text-muted); text-transform:uppercase; letter-spacing:.5px; margin-top:3px; white-space:nowrap; }
.oa-summary-compact-divider { width:1px; height:24px; background:var(--border); flex-shrink:0; }
@media (max-width: 1100px) {
    .oa-summary-compact { display:none; }
}

/* ── Unified pipeline + table card ─────────── */
.oa-card { background:#fff; border:1px solid var(--border); border-radius:16px; overflow:hidden; }
.oa-pipeline { display:flex; gap:4px; padding:14px 20px; overflow-x:auto; border-bottom:1px solid var(--border); }
.oa-pipeline::-webkit-scrollbar { height:0; }
.oa-tab {
    display:flex; align-items:center; gap:7px; padding:8px 14px; border-radius:10px;
    font-size:.78rem; font-weight:700; color:var(--text-muted); text-decoration:none; white-space:nowrap;
    transition:all .15s;
}
.oa-tab:hover { background:var(--bg-tint); color:var(--dark); }
.oa-tab.active { background:var(--primary); color:#fff; box-shadow:0 2px 8px rgba(255,106,0,.3); }
.oa-tab .cnt { font-size:.68rem; opacity:.75; font-weight:700; }
.oa-tab.active .cnt { opacity:.9; }

.oa-toolbar { display:flex; align-items:center; justify-content:flex-end; padding:11px 20px; border-bottom:1px solid var(--border); background:var(--bg-tint); flex-wrap:wrap; gap:10px; }
.oa-toolbar-text { font-size:.76rem; color:var(--text-muted); font-weight:600; }
.oa-perpage { display:flex; align-items:center; gap:6px; font-size:.76rem; color:var(--text-muted); font-weight:600; }
.oa-perpage select { height:28px; font-size:.74rem; border-radius:6px; border:1px solid var(--border); padding:0 6px; }

.crm-table-wrap { overflow-x:auto; }
.crm-table { width:100%;border-collapse:collapse;font-size:.8rem;min-width:1180px; }
.crm-table thead th {
    white-space:nowrap;
    font-size:.65rem;font-weight:700;text-transform:uppercase;letter-spacing:.6px;
    color:var(--text-muted);background:var(--bg-tint);padding:10px 12px;border-bottom:1px solid var(--border);text-align:left;
}
.crm-table tbody td { padding:10px 12px;vertical-align:middle;border-bottom:1px solid var(--border);white-space:nowrap; }
.crm-table tbody tr:nth-child(even) { background:#fdfcfa; }
.crm-table tbody tr:hover { background:rgba(255,106,0,.05); }
.order-num { font-weight:700;font-size:.82rem;color:var(--dark);text-decoration:none; }
.order-num:hover { color:var(--primary); }
.sub-code { font-size:.65rem;color:var(--text-muted);margin-top:2px; }
.mini-badge { font-size:.6rem;font-weight:700;padding:1px 6px;border-radius:4px;margin-left:4px;white-space:nowrap; }
.status-badge {
    display:inline-flex;align-items:center;gap:5px;font-size:.7rem;font-weight:700;
    padding:4px 10px;border-radius:999px;white-space:nowrap;
}
.status-badge .dot { width:6px;height:6px;border-radius:50%;display:inline-block;flex-shrink:0; }
.cust-name { font-weight:700;font-size:.8rem;color:var(--dark); }
.cust-sub { font-size:.68rem;color:var(--text-muted); }
.track-code { font-size:.7rem;background:var(--primary-light);color:var(--primary-dark);padding:1px 6px;border-radius:4px;font-family:monospace; }
.track-more { font-size:.65rem;color:var(--text-muted);margin-left:2px; }
.row-actions { display:flex;gap:4px;align-items:center;flex-wrap:nowrap; }
.icon-btn {
    width:27px;height:27px;border-radius:8px;border:1px solid var(--border);background:#fff;color:var(--text-muted);
    display:flex;align-items:center;justify-content:center;font-size:.75rem;text-decoration:none;
    cursor:pointer;transition:all .15s;flex-shrink:0;
}
.icon-btn:hover { background:var(--bg-tint);color:var(--dark);border-color:#ffd8ad; }
.icon-btn.next-icon { color:#fff;border:none;box-shadow:0 2px 6px rgba(0,0,0,.15); }
.icon-btn.del-icon { border-color:rgba(239,68,68,.3);background:rgba(239,68,68,.06);color:#ef4444; }
.icon-btn.del-icon:hover { background:rgba(239,68,68,.12); }
.crm-table-empty { padding:56px 20px;text-align:center; }
.staff-chip { display:inline-flex;align-items:center;gap:6px;font-size:.76rem;font-weight:600;color:var(--dark); }
.staff-avatar { width:20px;height:20px;border-radius:50%;background:var(--dark);color:var(--primary);font-size:.6rem;font-weight:800;display:flex;align-items:center;justify-content:center;flex-shrink:0; }
#ordersResults { position:relative; }
#ordersResults.oa-loading > *:not(.oa-spinner-overlay) { opacity:.35; filter:blur(1px); pointer-events:none; transition:opacity .2s,filter .2s; }
.oa-spinner-overlay {
    position:absolute; inset:0; z-index:20; min-height:160px;
    display:flex; align-items:center; justify-content:center; flex-direction:column; gap:10px;
    background:rgba(255,255,255,.6); backdrop-filter:blur(2px); border-radius:16px;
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

/* New Order modal: compact boxes */
#newOrderModal .form-control,#newOrderModal .form-select{padding:.15rem .45rem;font-size:.74rem;min-height:26px;height:auto;border-radius:5px;}
#newOrderModal .row.g-2{--bs-gutter-x:.45rem;--bs-gutter-y:.3rem;}
#newOrderModal .btn-sm{padding:.15rem .5rem;font-size:.72rem;}
#newOrderModal .input-group-text{padding:.28rem .5rem;}
#newOrderModal .field-label{font-size:.68rem;margin-bottom:2px;}
#newOrderModal .no-section-title{margin:10px 0 6px;font-size:.68rem;}
#newOrderModal .mode-btn{padding:6px 10px;font-size:.78rem;display:flex;align-items:center;justify-content:center;gap:6px;}
#newOrderModal .mode-btn i{display:inline !important;margin:0 !important;font-size:.95rem !important;}
#newOrderModal .no-total-box{padding:8px 14px;margin-top:8px;}
#newOrderModal .no-total-box .val{font-size:1.05rem;}
#newOrderModal .no-total-box .sub{display:none;}
#newOrderModal .modal-title{font-size:.95rem;}
#newOrderModal .btn-crm,#newOrderModal .btn-sm{padding:.3rem .9rem;font-size:.8rem;}
/* ── New Order modal (matches Figma "New Order — Modal") ── */
.mode-btn { flex:1; padding:12px 10px; border-radius:6px; border:2px solid #e2e8f0; background:#fff; cursor:pointer; font-weight:700; font-size:.8rem; transition:all .15s; text-align:center; }
.mode-btn.active-existing { border-color:#ff8300; background:#fff7ed; box-shadow:0 3px 10px rgba(255,131,0,.15); }
.mode-btn.active-new { border-color:#10b981; background:#f0fdf4; box-shadow:0 3px 10px rgba(16,185,129,.15); }
.field-label { font-size:.72rem; font-weight:700; color:#475569; margin-bottom:4px; display:block; }
.no-section-title { font-size:.72rem; font-weight:800; color:#ff8300; text-transform:uppercase; letter-spacing:.6px; margin:18px 0 12px; }
.no-section-title:first-child { margin-top:0; }
.no-total-box { background:#fff3e8; border-radius:8px; padding:16px 18px; display:flex; justify-content:space-between; align-items:center; margin-top:14px; }
.no-total-box .lbl { font-size:.82rem; font-weight:700; color:#0f172a; }
.no-total-box .sub { font-size:.72rem; color:#94a3b8; margin-top:2px; }
.no-total-box .val { font-size:1.3rem; font-weight:800; color:#ff8300; }
</style>

<link rel="stylesheet" href="{{ asset('css/air-orders.css') }}">
@include('orders._results')
<script src="{{ asset('js/air-orders.js') }}"></script>


{{-- Inbound Modal --}}
<div class="modal fade" id="inboundModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-xl" style="max-width:960px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header border-0 px-4 pt-4 pb-2" style="background:rgba(255,131,0,.05);border-radius:16px 16px 0 0;">
                <div>
                    <h6 class="modal-title fw-700 mb-0">Shipment Inbound — Enter Details</h6>
                    <div style="font-size:.75rem;color:#64748b;" id="inboundOrderInfo"></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4 py-3">
                <div style="font-size:.7rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.5px;margin-bottom:8px;">Per item details:</div>
                <div class="table-responsive mb-3">
                    <table class="table mb-0" style="font-size:.83rem;">
                        <thead style="background:#f8fafc;">
                            <tr>
                                <th style="padding:10px 12px;font-size:.75rem;color:#0f172a;font-weight:700;">Item / CN Tracking</th>
                                <th style="padding:10px 12px;font-size:.75rem;color:#0f172a;font-weight:700;width:80px;">Basis</th>
                                <th style="padding:10px 12px;font-size:.75rem;color:#0f172a;font-weight:700;width:90px;">Weight (kg)</th>
                                <th style="padding:10px 12px;font-size:.75rem;color:#0f172a;font-weight:700;width:80px;">Qty (pcs)</th>
                                <th style="padding:10px 12px;font-size:.75rem;color:#0f172a;font-weight:700;width:110px;">Sell Rate (PKR)</th>
                                <th style="padding:10px 12px;font-size:.75rem;color:#0f172a;font-weight:700;width:110px;">Cost Rate (PKR)</th>
                                <th style="padding:10px 12px;font-size:.75rem;color:#0f172a;font-weight:700;width:110px;">Freight (PKR)</th>
                                <th style="padding:10px 12px;font-size:.75rem;color:#0f172a;font-weight:700;width:90px;">Profit</th>
                                <th style="padding:10px 12px;font-size:.75rem;color:#0f172a;font-weight:700;width:150px;">Speedaf Tracking</th>
                                <th style="padding:10px 12px;font-size:.75rem;color:#0f172a;font-weight:700;width:120px;">Inbound Date</th>
                            </tr>
                        </thead>
                        <tbody id="inboundItemsTable"></tbody>
                        <tfoot style="background:#f0fdf4;border-top:2px solid #bbf7d0;">
                            <tr>
                                <td class="fw-700" style="padding:10px 12px;">TOTAL</td>
                                <td class="fw-700" id="inboundTotalWeight" style="padding:10px 12px;color:#ff8300;">0 kg</td>
                                <td></td><td></td>
                                <td class="fw-700" id="inboundTotalFreight" style="padding:10px 12px;color:#ff8300;">PKR 0</td>
                                <td class="fw-700" id="inboundTotalProfit" style="padding:10px 12px;color:#10b981;">PKR 0</td>
                                <td></td><td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label fw-600" style="font-size:.78rem;">Additional Charges (PKR)</label>
                        <input type="number" id="inboundExtra" class="form-control" placeholder="0" value="0" step="1" oninput="calcInboundTotals()">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-600" style="font-size:.78rem;">Grand Total (PKR)</label>
                        <input type="number" id="inboundGrandTotal" class="form-control" readonly style="background:#f0fdf4;font-weight:700;color:#10b981;font-size:1rem;">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-600" style="font-size:.78rem;">Single Speedaf Tracking <span style="font-size:.72rem;color:#94a3b8;font-weight:400;">(agar sab ki ek tracking ho)</span></label>
                        <div class="d-flex gap-2">
                            <input type="text" id="inboundSpeedaf" class="form-control" placeholder="SPD-AIR-2026-0001">
                            <button type="button" onclick="autoInboundTracking()" class="btn btn-primary px-4">Auto</button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-crm btn-sm fw-600" onclick="confirmInbound()">
                    <i class="bi bi-check-circle me-1"></i>Mark Inbound
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Payment Modal --}}
<div class="modal fade" id="payModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:380px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header border-0 px-4 pt-4 pb-2" style="background:rgba(245,158,11,.05);border-radius:16px 16px 0 0;">
                <h6 class="modal-title fw-700">Payment Collected</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4 py-3">
                <div class="p-3 rounded-3 mb-3" style="background:#fef3c7;border:1px solid #fcd34d;" id="payOrderInfo"></div>
                <textarea id="payNotes" class="form-control" rows="2" placeholder="Payment notes..."></textarea>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-warning btn-sm fw-600" onclick="confirmPayment()"><i class="bi bi-cash-coin me-1"></i>Confirm</button>
            </div>
        </div>
    </div>
</div>

{{-- Last Mile popup: TCS / Self Pickup --}}
@include('orders._lastmile_modal')

{{-- Delete Modal --}}
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:360px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-body px-4 py-4 text-center">
                <div style="width:48px;height:48px;border-radius:12px;background:rgba(239,68,68,.1);display:flex;align-items:center;justify-content:center;margin:0 auto 12px;">
                    <i class="bi bi-trash3-fill" style="font-size:1.1rem;color:#ef4444;"></i>
                </div>
                <h6 class="fw-700 mb-1">Delete Order?</h6>
                <p style="font-size:.83rem;color:#64748b;" id="delOrderNum"></p>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0 justify-content-center gap-2">
                <button class="btn btn-outline-secondary btn-sm px-4" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-danger btn-sm px-4 fw-600" id="doDeleteBtn">Delete</button>
            </div>
        </div>
    </div>
</div>

{{-- New Order Modal (same-page popup — matches Figma "New Order — Modal") --}}
{{-- Quick Edit Air Order (weight, rates, sales, mark, goods — no separate page) --}}
<div class="modal fade" id="editAirOrderModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered" style="max-width:640px;">
    <form id="ea_form" class="modal-content" style="border-radius:18px;border:none;overflow:hidden;" onsubmit="return submitEditAirOrder(event)">
      @csrf
      <input type="hidden" name="_method" value="PUT">
      <input type="hidden" id="ea_orderId">
      <div class="modal-header border-0 px-4 pt-4 pb-3" style="background:#fff7ed;">
        <div>
          <h6 class="modal-title fw-800" style="font-size:1.05rem;">Edit Air Order <span id="ea_orderNum" style="color:#ff8300;"></span></h6>
          <div style="font-size:.78rem;color:#94a3b8;">Update weight, rates, sales person and goods</div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body px-4 py-3" style="max-height:70vh;overflow-y:auto;">
        <div class="row g-3">
          <div class="col-12">
            <label class="field-label">Client Name</label>
            <select name="customer_id" id="ea_customer" class="form-select">
              @foreach($customers ?? [] as $cu)<option value="{{ $cu->id }}">{{ $cu->name }}@if($cu->company_name) — {{ $cu->company_name }}@endif @if($cu->mobile) ({{ $cu->mobile }})@endif</option>@endforeach
            </select>
          </div>
          <div class="col-md-6">
            <label class="field-label">Sales Person</label>
            <select name="assigned_to" id="ea_assignedTo" class="form-select">
              @foreach($employees ?? [] as $emp)<option value="{{ $emp->id }}">{{ $emp->name }}</option>@endforeach
            </select>
          </div>
          <div class="col-md-6">
            <label class="field-label">Mark</label>
            <input type="text" name="customer_reference" id="ea_mark" class="form-control" placeholder="Customer mark / waybill no.">
          </div>
          <div class="col-12">
            <label class="field-label">China Tracking (CN) <span style="font-weight:500;color:#94a3b8;">— one per line</span></label>
            <textarea name="china_numbers" id="ea_cn" class="form-control" rows="2" style="font-family:ui-monospace,monospace;font-size:.8rem;"></textarea>
          </div>
          <div class="col-12">
            <label class="field-label">Speedaf Tracking Number(s) <span style="font-weight:500;color:#94a3b8;">— one per line (several = cartons)</span></label>
            <textarea name="speedaf_numbers" id="ea_speedaf" class="form-control" rows="2" style="font-family:ui-monospace,monospace;font-size:.8rem;"></textarea>
          </div>
          <div class="col-12">
            <label class="field-label">Goods name</label>
            <input type="text" name="cargo_description" id="ea_goods" class="form-control" placeholder="e.g. Mobile covers, LED lights">
          </div>
        </div>
        <hr class="my-3">
        <div class="row g-3">
          <div class="col-md-4"><label class="field-label">Cartons</label><input type="number" step="1" min="0" name="total_pieces" id="ea_ctns" class="form-control"></div>
          <div class="col-md-4"><label class="field-label">Gross Weight (KG)</label><input type="number" step="0.01" min="0" name="total_weight_kg" id="ea_gw" class="form-control"></div>
          <div class="col-md-4"><label class="field-label">Chargeable Weight (KG)</label><input type="number" step="0.01" min="0" name="pricing[cw]" id="ea_cw" class="form-control" oninput="eaCalc()"></div>
          <div class="col-md-4"><label class="field-label" style="color:#10b981;">Sell Rate (PKR / KG)</label><input type="number" step="0.01" min="0" name="pricing[sell]" id="ea_sell" class="form-control" oninput="eaCalc()"></div>
          <div class="col-md-4"><label class="field-label" style="color:#ef4444;">Client Cost (PKR / KG)</label><input type="number" step="0.01" min="0" name="pricing[cost]" id="ea_cost" class="form-control" oninput="eaCalc()"></div>
          <div class="col-md-4"><label class="field-label">Est. Bill (PKR)</label><input type="text" id="ea_total" class="form-control" disabled placeholder="—"></div>
          <div class="col-12" id="ea_hint" style="font-size:.7rem;color:#94a3b8;"></div>
        </div>
      </div>
      <div class="modal-footer border-0 px-4 pb-4 pt-0">
        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-crm btn-sm fw-700" id="ea_saveBtn"><i class="bi bi-check-circle me-1"></i>Save Changes</button>
      </div>
    </form>
  </div>
</div>

<div class="modal fade" id="newOrderModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-xl" style="max-width:680px;">
        <div class="modal-content" style="border-radius:8px;border:none;">
            <div class="modal-header border-0 px-3 pt-3 pb-1">
                <div>
                    <h6 class="modal-title fw-700 mb-0">New Air Order</h6>
                    <div style="font-size:.75rem;color:#64748b;">Add customer, shipment and billing details to create a waybill.</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-3 py-2" id="newOrderModalErrorsWrap" style="max-height:76vh;overflow-y:auto;">
                <div class="alert alert-danger d-none" id="newOrderModalErrors"></div>

                <div class="no-section-title">Customer & Assignment</div>
                <div class="d-flex gap-2 mb-2">
                    <button type="button" id="no_btn_existing" onclick="setNewOrderMode('existing')" class="mode-btn active-existing">
                        <i class="bi bi-person-check-fill d-block mb-1" style="font-size:1.1rem;color:#ff8300;"></i>Existing Customer
                    </button>
                    <button type="button" id="no_btn_new" onclick="setNewOrderMode('new')" class="mode-btn">
                        <i class="bi bi-person-plus-fill d-block mb-1" style="font-size:1.1rem;color:#10b981;"></i>New Customer
                    </button>
                </div>

                <div id="no_existingSection">
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="field-label">Customer name *</label>
                            <div class="input-group">
                                <span class="input-group-text border-end-0 bg-white"><i class="bi bi-search" style="font-size:.8rem;color:#94a3b8;"></i></span>
                                <input type="text" id="no_customerSearch" class="form-control border-start-0" placeholder="Search or select customer" autocomplete="off" oninput="searchNewOrderCustomers(this.value)">
                            </div>
                            <div id="no_customerDropdown" style="display:none;border:1px solid #e2e8f0;border-radius:8px;background:#fff;box-shadow:0 8px 24px rgba(0,0,0,.12);max-height:200px;overflow-y:auto;z-index:2000;position:relative;"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="field-label">Customer account number</label>
                            <input type="text" id="no_customerAccount" class="form-control" placeholder="Auto-filled from customer" readonly style="background:#f8fafc;">
                        </div>
                        <div class="col-md-6">
                            <label class="field-label">Sales / assigned staff *</label>
                            <select id="no_assignedTo" class="form-select">
                                @foreach($employees ?? [] as $emp)
                                <option value="{{ $emp->id }}" {{ $emp->id === auth()->id() ? 'selected' : '' }}>
                                    {{ $emp->name }}{{ $emp->id === auth()->id() ? ' (Me)' : '' }}
                                </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div id="no_selectedCard" style="display:none;background:#fff7ed;border:1.5px solid #ffd8ad;border-radius:8px;padding:12px 16px;margin-top:10px;align-items:center;gap:12px;">
                        <div id="no_selAvatar" style="width:38px;height:38px;border-radius:8px;background:#ff8300;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:.8rem;flex-shrink:0;">?</div>
                        <div style="flex:1;"><div id="no_selName" class="fw-700" style="font-size:.85rem;"></div><div id="no_selInfo" style="font-size:.74rem;color:#94a3b8;"></div></div>
                        <button type="button" onclick="clearNewOrderCustomer()" style="background:none;border:none;color:#94a3b8;cursor:pointer;font-size:1.2rem;">&times;</button>
                    </div>
                </div>

                <div id="no_newSection" style="display:none;">
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="field-label">Full Name *</label>
                            <input type="text" id="no_nc_name" class="form-control" placeholder="Customer full name">
                        </div>
                        <div class="col-md-6">
                            <label class="field-label">Mobile Number *</label>
                            <input type="text" id="no_nc_mobile" class="form-control" placeholder="03XX-XXXXXXX">
                        </div>
                        <div class="col-md-6">
                            <label class="field-label">City</label>
                            <input type="text" id="no_nc_city" class="form-control" placeholder="e.g. Karachi">
                        </div>
                        <div class="col-md-6">
                            <label class="field-label">Company Name</label>
                            <input type="text" id="no_nc_company" class="form-control" placeholder="Optional">
                        </div>
                    </div>
                </div>

                <div class="no-section-title">Shipment Details</div>
                <div class="row g-2">
                    <div class="col-md-6">
                        <label class="field-label">Waybill number</label>
                        <input type="text" class="form-control" placeholder="Auto-generated" disabled style="background:#f8fafc;">
                    </div>
                    <div class="col-md-6">
                        <label class="field-label">Mark <span style="font-weight:500;color:#94a3b8;">(customer waybill no.)</span></label>
                        <input type="text" id="no_customerReference" class="form-control" placeholder="Customer mark / waybill no.">
                    </div>
                    <div class="col-12">
                        <label class="field-label">Goods name</label>
                        <input type="text" id="no_goods" class="form-control" placeholder="e.g. Mobile covers, LED lights" autocomplete="off">
                    </div>
                    <div class="col-md-6">
                        <label class="field-label">Inbound date *</label>
                        <input type="date" id="no_orderDate" class="form-control" value="{{ now()->format('Y-m-d') }}">
                    </div>
                    <div class="col-md-6">
                        <label class="field-label">Gross weight (kg) *</label>
                        <input type="number" step="0.01" id="no_grossWeight" class="form-control" placeholder="0.00" oninput="recalcNewOrderTotal()">
                    </div>
                    <div class="col-md-6">
                        <label class="field-label">Chargeable weight (kg) *</label>
                        <input type="number" step="0.01" id="no_chargeableWeight" class="form-control" placeholder="0.00" oninput="recalcNewOrderTotal()">
                    </div>
                </div>

                <div class="no-section-title">Charges</div>
                <div class="row g-2">
                    <div class="col-md-4">
                        <label class="field-label">Sell rate / per kg charge (PKR) *</label>
                        <input type="number" step="1" id="no_sellRate" class="form-control" placeholder="0.00" oninput="recalcNewOrderTotal()">
                    </div>
                    <div class="col-md-4">
                        <label class="field-label">Cost rate (PKR / kg)</label>
                        <input type="number" step="1" id="no_costRate" class="form-control" placeholder="0.00">
                    </div>
                    <div class="col-md-4">
                        <label class="field-label">Additional charges (PKR)</label>
                        <input type="number" step="1" id="no_additionalCharges" class="form-control" placeholder="0.00" oninput="recalcNewOrderTotal()">
                    </div>
                </div>

                <div class="no-total-box">
                    <div>
                        <div class="lbl">Total amount</div>
                        <div class="sub">Chargeable weight × sell rate + additional charges</div>
                    </div>
                    <div class="val" id="no_totalAmount">PKR 0.00</div>
                </div>

                <div class="form-check mt-2 mb-1">
                    <input class="form-check-input" type="checkbox" id="no_markInbound" onchange="toggleNewOrderInbound()" checked>
                    <label class="form-check-label fw-700" for="no_markInbound" style="font-size:.85rem;">
                        Mark as Inbound Now <span style="font-weight:500;color:#64748b;">— create directly in Inbound. Leave unchecked to save as Book Parcel.</span>
                    </label>
                </div>
                <div id="no_inboundFields" style="background:#fff7ed;border:1px solid #ffd8ad;border-radius:8px;padding:14px 16px;">
                    <div class="row g-2">
                        <div class="col-12">
                            <label class="field-label">Speedaf tracking number(s) * <span style="font-weight:400;color:#94a3b8;">cartons alag hon to har number nayi line mein</span></label>
                            <div class="d-flex gap-1">
                                <textarea id="no_inb_speedaf" rows="1" class="form-control" style="resize:vertical;min-height:26px;" placeholder="Enter channel tracking number&#10;(10 ya 200 cartons ho to sab paste karein)"></textarea>
                                <button type="button" onclick="autoNewOrderSpd()" class="btn btn-sm btn-primary" style="white-space:nowrap;align-self:flex-start;">Auto</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 px-3 pb-3 pt-1 d-flex justify-content-between align-items-center">
                <div style="font-size:.72rem;color:#94a3b8;">* Required fields</div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-crm" id="no_submitBtn" onclick="submitNewOrder()"><i class="bi bi-check-circle-fill me-2"></i>Create Order</button>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
let activeOrderId = null;
let activeShipType = 'air';
let inboundOrderItems = [];

// ── New Order popup ─────────────────────────────────────────────
@php
$noCustomerJson = ($customers ?? collect())->map(function($c) {
    return ['id'=>$c->id,'name'=>$c->name,'mobile'=>$c->mobile,'company'=>$c->company_name,'code'=>$c->customer_code];
})->values()->toJson(JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
@endphp
const noCustomers = {!! $noCustomerJson !!};
let noMode = 'existing';

function openNewOrderModal() {
    resetNewOrderForm();
    new bootstrap.Modal(document.getElementById('newOrderModal')).show();
}

function resetNewOrderForm() {
    document.getElementById('newOrderModalErrors').classList.add('d-none');
    document.getElementById('newOrderModalErrors').innerHTML = '';
    setNewOrderMode('existing');
    clearNewOrderCustomer();
    document.getElementById('no_nc_name').value = '';
    document.getElementById('no_nc_mobile').value = '';
    document.getElementById('no_nc_city').value = '';
    document.getElementById('no_nc_company').value = '';
    document.getElementById('no_customerReference').value = '';
    document.getElementById('no_orderDate').value = '{{ now()->format("Y-m-d") }}';
    document.getElementById('no_goods').value = '';
    document.getElementById('no_grossWeight').value = '';
    document.getElementById('no_chargeableWeight').value = '';
    document.getElementById('no_sellRate').value = '';
    document.getElementById('no_costRate').value = '';
    document.getElementById('no_additionalCharges').value = '';
    recalcNewOrderTotal();
    document.getElementById('no_markInbound').checked = true;
    document.getElementById('no_inb_speedaf').value = '';
    toggleNewOrderInbound();
    const btn = document.getElementById('no_submitBtn');
    btn.disabled = false;
    btn.innerHTML = '<i class="bi bi-check-circle-fill me-2"></i>Create Order';
}

function setNewOrderMode(mode) {
    noMode = mode;
    document.getElementById('no_existingSection').style.display = mode === 'existing' ? 'block' : 'none';
    document.getElementById('no_newSection').style.display      = mode === 'new'      ? 'block' : 'none';
    document.getElementById('no_btn_existing').classList.toggle('active-existing', mode === 'existing');
    document.getElementById('no_btn_new').classList.toggle('active-new', mode === 'new');
    if (mode === 'new') clearNewOrderCustomer();
}

function searchNewOrderCustomers(q) {
    const dd = document.getElementById('no_customerDropdown');
    if (!q.trim()) { dd.style.display = 'none'; return; }
    const filtered = noCustomers.filter(c =>
        c.name.toLowerCase().includes(q.toLowerCase()) ||
        (c.mobile && c.mobile.includes(q)) ||
        (c.company && c.company.toLowerCase().includes(q.toLowerCase()))
    );
    if (!filtered.length) { dd.style.display = 'none'; return; }
    dd.innerHTML = filtered.slice(0, 30).map(c =>
        '<div onclick="selectNewOrderCustomer(' + c.id + ')" style="padding:9px 16px;cursor:pointer;border-bottom:1px solid #f8fafc;font-size:.82rem;" onmouseover="this.style.background=\'#fff7ed\'" onmouseout="this.style.background=\'#fff\'">' +
        '<div style="font-weight:700;">' + c.name + '</div>' +
        '<div style="font-size:.72rem;color:#94a3b8;">' + (c.mobile||'') + (c.company ? ' - ' + c.company : '') + '</div>' +
        '</div>'
    ).join('');
    dd.style.display = 'block';
}

function selectNewOrderCustomer(id) {
    const c = noCustomers.find(x => x.id === id);
    if (!c) return;
    document.getElementById('no_customerSearch').dataset.customerId = id;
    document.getElementById('no_customerSearch').value = c.name;
    document.getElementById('no_customerDropdown').style.display = 'none';
    document.getElementById('no_customerAccount').value = c.code || '';
    document.getElementById('no_selAvatar').textContent = c.name.substring(0,2).toUpperCase();
    document.getElementById('no_selName').textContent = c.name;
    document.getElementById('no_selInfo').textContent = (c.mobile||'') + (c.company ? ' - ' + c.company : '');
    document.getElementById('no_selectedCard').style.display = 'flex';
}

function clearNewOrderCustomer() {
    document.getElementById('no_customerSearch').dataset.customerId = '';
    document.getElementById('no_customerSearch').value = '';
    document.getElementById('no_customerAccount').value = '';
    document.getElementById('no_selectedCard').style.display = 'none';
}

document.addEventListener('click', e => {
    if (!e.target.closest('#no_customerSearch') && !e.target.closest('#no_customerDropdown')) {
        const dd = document.getElementById('no_customerDropdown');
        if (dd) dd.style.display = 'none';
    }
});

function recalcNewOrderTotal() {
    const chargeable = parseFloat(document.getElementById('no_chargeableWeight').value) || parseFloat(document.getElementById('no_grossWeight').value) || 0;
    const sellRate    = parseFloat(document.getElementById('no_sellRate').value) || 0;
    const extra       = parseFloat(document.getElementById('no_additionalCharges').value) || 0;
    const total = (chargeable * sellRate) + extra;
    document.getElementById('no_totalAmount').textContent = 'PKR ' + total.toLocaleString(undefined, {minimumFractionDigits:2, maximumFractionDigits:2});
}

function toggleNewOrderInbound() {
    const checked = document.getElementById('no_markInbound').checked;
    document.getElementById('no_inboundFields').style.display = checked ? 'block' : 'none';
}

function autoNewOrderSpd() {
    const num = String(Math.floor(Math.random()*9000)+1000);
    document.getElementById('no_inb_speedaf').value = 'SPD-AIR-' + new Date().getFullYear() + '-' + num;
}

// "10*1*13", "10x1x13", "10×1×13", "10 1 13" or "10,1,13" -> ['10','1','13'] (blank when not three numbers)
function parseCartonSize(v) {
    const n = String(v || '').replace(/,/g, '.').match(/\d+(?:\.\d+)?/g) || [];
    return n.length === 3 ? n : ['', '', ''];
}
function submitNewOrder() {
    const errBox = document.getElementById('newOrderModalErrors');
    errBox.classList.add('d-none'); errBox.innerHTML = '';

    const customerId = document.getElementById('no_customerSearch').dataset.customerId || '';
    if (noMode === 'existing' && !customerId) {
        errBox.textContent = 'Please select a customer!'; errBox.classList.remove('d-none'); return;
    }
    if (noMode === 'new') {
        if (!document.getElementById('no_nc_name').value.trim() || !document.getElementById('no_nc_mobile').value.trim()) {
            errBox.textContent = 'Please enter customer name and mobile!'; errBox.classList.remove('d-none'); return;
        }
    }
    if (!document.getElementById('no_grossWeight').value || !document.getElementById('no_chargeableWeight').value) {
        errBox.textContent = 'Please enter gross and chargeable weight!'; errBox.classList.remove('d-none'); return;
    }
    if (!document.getElementById('no_sellRate').value) {
        errBox.textContent = 'Please enter sell rate!'; errBox.classList.remove('d-none'); return;
    }
    const markInbound = document.getElementById('no_markInbound').checked;
    if (markInbound && !document.getElementById('no_inb_speedaf').value.trim()) {
        errBox.textContent = 'Speedaf tracking number is required to mark inbound!'; errBox.classList.remove('d-none'); return;
    }

    const grossWeight      = document.getElementById('no_grossWeight').value || 0;
    const chargeableWeight = document.getElementById('no_chargeableWeight').value || grossWeight;
    const sellRate         = document.getElementById('no_sellRate').value || 0;

    const payload = {
        shipment_type: 'air',
        origin_city: 'China',
        destination_city: 'Pakistan',
        assigned_to: document.getElementById('no_assignedTo').value,
        is_new_customer: noMode === 'new' ? '1' : '0',
        customer_id: customerId,
        customer_reference: document.getElementById('no_customerReference').value || '',
        order_date: document.getElementById('no_orderDate').value || '',
        cargo_description: document.getElementById('no_goods').value.trim(),
        gross_weight_kg: grossWeight,
        chargeable_weight_kg: chargeableWeight,
        // carton count follows the Speedaf numbers pasted (one per line); at least 1
        num_cartons: Math.max(1, (document.getElementById('no_inb_speedaf').value || '').split(/[\s,;|]+/).filter(Boolean).length),
        sell_rate: sellRate,
        cost_rate: document.getElementById('no_costRate').value || 0,
        additional_charges: document.getElementById('no_additionalCharges').value || 0,
        mark_inbound: markInbound ? '1' : '0',
        inbound_total_weight_kg: chargeableWeight,
        inbound_sell_rate: sellRate,
        inbound_cost_rate: document.getElementById('no_costRate').value || 0,
        inbound_additional_charges: document.getElementById('no_additionalCharges').value || 0,
        inbound_speedaf_tracking: document.getElementById('no_inb_speedaf').value || '',
    };
    if (noMode === 'new') {
        payload.new_customer = {
            name: document.getElementById('no_nc_name').value.trim(),
            mobile: document.getElementById('no_nc_mobile').value.trim(),
            city: document.getElementById('no_nc_city').value.trim(),
            company_name: document.getElementById('no_nc_company').value.trim(),
        };
    }

    const btn = document.getElementById('no_submitBtn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Creating...';

    $.ajax({
        url: '{{ route("orders.store") }}',
        method: 'POST',
        data: payload,
        dataType: 'json',
        success: function (res) {
            bootstrap.Modal.getInstance(document.getElementById('newOrderModal'))?.hide();
            ordersAjaxNav(window.location.href);
        },
        error: function (xhr) {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-check-circle-fill me-2"></i>Create Order';
            let msg = xhr.responseJSON?.message || 'Failed to create order!';
            if (xhr.responseJSON?.errors) {
                msg = Object.values(xhr.responseJSON.errors).flat().join(' ');
            }
            errBox.textContent = msg;
            errBox.classList.remove('d-none');
        }
    });
}

// ── keep the Air page in step with Speedaf (and with what customers see on the website) ──
function airLiveRefresh() {
    if (document.hidden) return;
    $.post(@json(route('orders.refresh-live')), function (r) {
        if (r && r.updated > 0) ordersAjaxNav(window.location.href);
    });
}
setTimeout(airLiveRefresh, 1200);
setInterval(airLiveRefresh, 5 * 60 * 1000);

// ── AJAX partial reload for filters / pipeline tabs / per-page / pagination ──
function ensureCustomerOption(sel, id, name) {
    if (!id) return;
    if (![...sel.options].some(o => o.value == id)) { sel.add(new Option(name || ('Customer #' + id), id), 0); }
    sel.value = id;
}
function openEditAirModal(o) {
    document.getElementById('ea_orderId').value = o.id;
    document.getElementById('ea_orderNum').textContent = '— ' + o.order_number;
    document.getElementById('ea_assignedTo').value = o.assigned_to || '';
    ensureCustomerOption(document.getElementById('ea_customer'), o.customer_id, o.customer_name);
    document.getElementById('ea_mark').value = o.customer_reference || '';
    document.getElementById('ea_goods').value = o.cargo_description || '';
    document.getElementById('ea_speedaf').value = o.speedaf || '';
    document.getElementById('ea_cn').value = o.cn || '';
    document.getElementById('ea_ctns').value = o.ctns > 0 ? o.ctns : '';
    document.getElementById('ea_gw').value = o.gw > 0 ? o.gw : '';
    document.getElementById('ea_cw').value = o.cw > 0 ? o.cw : '';
    document.getElementById('ea_sell').value = o.rate > 0 ? o.rate : '';
    document.getElementById('ea_cost').value = o.cost_rate > 0 ? o.cost_rate : '';
    eaCalc();
    new bootstrap.Modal(document.getElementById('editAirOrderModal')).show();
}
function eaCalc() {
    const cw = parseFloat(document.getElementById('ea_cw').value) || 0;
    const sell = parseFloat(document.getElementById('ea_sell').value) || 0;
    const cost = parseFloat(document.getElementById('ea_cost').value) || 0;
    const bill = cw * sell;
    document.getElementById('ea_total').value = bill > 0 ? 'PKR ' + bill.toLocaleString(undefined, {maximumFractionDigits: 2}) : '—';
    const profit = cost > 0 ? bill - cw * cost : null;
    document.getElementById('ea_hint').textContent = profit === null ? '' : 'Profit: PKR ' + profit.toLocaleString(undefined, {maximumFractionDigits: 0}) + ' (saved automatically)';
}
function submitEditAirOrder(e) {
    e.preventDefault();
    const id = document.getElementById('ea_orderId').value;
    const btn = document.getElementById('ea_saveBtn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Saving...';
    fetch('{{ url("/orders") }}/' + id, {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
        body: new FormData(document.getElementById('ea_form'))
    })
    .then(r => r.json().catch(() => ({success: false})))
    .then(res => {
        if (res.success) {
            bootstrap.Modal.getInstance(document.getElementById('editAirOrderModal'))?.hide();
            ordersAjaxNav(window.location.href);
        } else { throw new Error(res.message || 'Could not save changes.'); }
    })
    .catch(err => {
        alert(err.message || 'Could not save changes.');
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-check-circle me-1"></i>Save Changes';
    });
    return false;
}

function ordersAjaxNav(url) {
    const results = document.getElementById('ordersResults');
    if (!results) { window.location = url; return; }
    results.classList.add('oa-loading');
    const overlay = document.createElement('div');
    overlay.className = 'oa-spinner-overlay';
    overlay.innerHTML = '<div class="oa-spinner"><div class="oa-spinner-ring"></div><div class="oa-spinner-dot"></div></div><div class="oa-spinner-label">Loading…</div>';
    results.appendChild(overlay);
    $.ajax({
        url: url,
        method: 'GET',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        success: function (html) {
            const temp = document.createElement('div');
            temp.innerHTML = html;
            const fresh = temp.querySelector('#ordersResults') || temp.firstElementChild;
            if (fresh) {
                results.replaceWith(fresh);
                document.dispatchEvent(new Event("air:updated"));
            } else {
                overlay.remove();
                results.classList.remove('oa-loading');
            }
            window.history.pushState({ ordersAjax: true }, '', url);
        },
        error: function () {
            window.location = url;
        }
    });
}

document.addEventListener('click', function (e) {
    const tab = e.target.closest('#ordersResults .oa-tab, #ordersResults .quick-date-btn, #ordersResults .filter-clear-btn');
    if (tab) {
        e.preventDefault();
        ordersAjaxNav(tab.getAttribute('href'));
        return;
    }
    const pageLink = e.target.closest('#ordersResults .pagination a.page-link');
    if (pageLink) {
        e.preventDefault();
        ordersAjaxNav(pageLink.getAttribute('href'));
    }
});

document.addEventListener('submit', function (e) {
    const form = e.target.closest('#ordersFilterForm');
    if (form) {
        e.preventDefault();
        const params = new URLSearchParams(new FormData(form)).toString();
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

window.addEventListener('popstate', function () {
    ordersAjaxNav(window.location.href);
});

function triggerNext(orderId, nextStatus) {
    activeOrderId = orderId;
    const row = document.getElementById('row-' + orderId);
    activeShipType = row?.dataset.shipType || 'air';
    const orderNum = row?.querySelector('.order-num')?.textContent?.trim() || '';

    if (nextStatus === 'shipment_inbound') {
        document.getElementById('inboundOrderInfo').textContent = orderNum;
        document.getElementById('inboundExtra').value = '0';
        document.getElementById('inboundSpeedaf').value = '';
        buildInboundTable(orderId);
        new bootstrap.Modal(document.getElementById('inboundModal')).show();
    } else if (nextStatus === 'payment_received') {
        document.getElementById('payOrderInfo').textContent = orderNum;
        document.getElementById('payNotes').value = '';
        new bootstrap.Modal(document.getElementById('payModal')).show();
    } else if (nextStatus === 'departed_for_tcs') {
        LastMile.open(orderNum, (st, extra) => doStatusUpdate(orderId, st, extra));
    } else if (nextStatus === 'delivered') {
        LastMile.openDelivered(orderNum, (st, extra) => doStatusUpdate(orderId, st, extra));
    } else {
        const btn = document.getElementById('nextBtn-' + orderId);
        if (btn) { btn.disabled = true; btn.textContent = 'Saving...'; }
        doStatusUpdate(orderId, nextStatus, {}, btn);
    }
}

function buildInboundTable(orderId) {
    const row = document.getElementById('row-' + orderId);
    const tbody = document.getElementById('inboundItemsTable');
    tbody.innerHTML = '';
    inboundOrderItems = [];
    const itemsData = row.dataset.items ? JSON.parse(row.dataset.items) : null;
    const today = new Date().toISOString().split('T')[0];

    if (itemsData && itemsData.length > 0) {
        itemsData.forEach((item, idx) => {
            inboundOrderItems.push(item);
            tbody.innerHTML += buildItemRow(idx, item.name, item.cn, today);
        });
    } else {
        tbody.innerHTML += buildItemRow(0, 'Item 1', '', today);
    }
}

function buildItemRow(idx, name, cn, today) {
    return '<tr>' +
        '<td style="padding:8px 12px;font-size:.82rem;">' +
            '<div style="font-weight:600;color:#0f172a;">' + name + '</div>' +
            (cn ? '<code style="font-size:.72rem;background:#f1f5f9;padding:1px 5px;border-radius:3px;">' + cn + '</code>' : '') +
        '</td>' +
        '<td style="padding:8px 12px;"><select class="form-select form-select-sm item-basis" data-idx="' + idx + '" style="height:34px;font-size:.75rem;" onchange="calcInboundTotals()">' +
            '<option value="kg">Per KG</option>' +
            '<option value="piece">Per Piece</option>' +
        '</select></td>' +
        '<td style="padding:8px 12px;"><input type="number" class="form-control form-control-sm item-weight" data-idx="' + idx + '" placeholder="0.00" step="0.01" style="height:34px;" oninput="calcInboundTotals()"></td>' +
        '<td style="padding:8px 12px;"><input type="number" class="form-control form-control-sm item-qty" data-idx="' + idx + '" placeholder="0" step="1" style="height:34px;" oninput="calcInboundTotals()"></td>' +
        '<td style="padding:8px 12px;"><input type="number" class="form-control form-control-sm item-sell" data-idx="' + idx + '" placeholder="0" step="1" style="height:34px;" oninput="calcInboundTotals()"></td>' +
        '<td style="padding:8px 12px;"><input type="number" class="form-control form-control-sm item-cost" data-idx="' + idx + '" placeholder="0" step="1" style="height:34px;" oninput="calcInboundTotals()"></td>' +
        '<td style="padding:8px 12px;"><input type="number" class="form-control form-control-sm item-freight" readonly style="height:34px;background:#f0fdf4;color:#10b981;font-weight:600;"></td>' +
        '<td style="padding:8px 12px;"><div class="item-profit fw-700" style="font-size:.8rem;color:#10b981;padding-top:6px;">—</div></td>' +
        '<td style="padding:8px 12px;"><div class="d-flex gap-1"><input type="text" class="form-control form-control-sm item-spd" data-idx="' + idx + '" placeholder="SPD-..." style="height:34px;font-size:.75rem;"><button type="button" onclick="autoItemSpd(' + idx + ')" class="btn btn-sm btn-primary" style="height:34px;padding:0 8px;font-size:.72rem;">Auto</button></div></td>' +
        '<td style="padding:8px 12px;"><input type="date" class="form-control form-control-sm item-inbound-date" style="height:34px;" value="' + today + '"></td>' +
        '</tr>';
}



function autoItemSpd(idx) {
    const type = activeShipType === 'air' ? 'SPD-AIR' : 'SPD-SEA';
    const num  = String(Math.floor(Math.random()*9000)+1000);
    const val  = type + '-' + new Date().getFullYear() + '-' + num;
    document.querySelectorAll('.item-spd')[idx].value = val;
}

function markFieldStatus(el) {
    if (!el) return;
    const filled = el.value !== null && el.value !== '' && parseFloat(el.value) !== 0;
    el.style.borderColor = filled ? '#10b981' : '#ef4444';
    el.style.borderWidth = '1.5px';
}

function calcInboundTotals() {
    let tw = 0, tf = 0, tp = 0, tqty = 0;
    document.querySelectorAll('.item-weight').forEach((el, i) => {
        const basis = document.querySelectorAll('.item-basis')[i]?.value || 'kg';
        const qtyEl = document.querySelectorAll('.item-qty')[i];
        const sellEl = document.querySelectorAll('.item-sell')[i];
        const costEl = document.querySelectorAll('.item-cost')[i];
        const w   = parseFloat(el.value)||0;
        const qty = parseFloat(qtyEl?.value)||0;
        const s = parseFloat(sellEl?.value)||0;
        const c = parseFloat(costEl?.value)||0;
        const basisVal = basis === 'piece' ? qty : w;
        const f = basisVal*s, pr = (s-c)*basisVal;
        const fe = document.querySelectorAll('.item-freight')[i];
        const pe = document.querySelectorAll('.item-profit')[i];
        if (fe) fe.value = f.toFixed(2);
        if (pe) { pe.textContent='PKR '+Math.abs(pr).toFixed(0); pe.style.color=pr>=0?'#10b981':'#ef4444'; }
        tw += w; tqty += qty;
        tf+=f; tp+=pr;

        // Red/Green border feedback based on which field this basis requires
        if (basis === 'piece') { markFieldStatus(qtyEl); }
        else { markFieldStatus(el); }
        markFieldStatus(sellEl);
        markFieldStatus(costEl);
    });
    const extra = parseFloat(document.getElementById('inboundExtra').value)||0;
    let weightLabel = tw.toFixed(2)+' kg';
    if (tqty > 0) weightLabel += ' + '+tqty.toFixed(0)+' pcs';
    document.getElementById('inboundTotalWeight').textContent  = weightLabel;
    document.getElementById('inboundTotalFreight').textContent = 'PKR '+tf.toLocaleString();
    document.getElementById('inboundTotalProfit').textContent  = 'PKR '+Math.abs(tp).toFixed(0);
    document.getElementById('inboundTotalProfit').style.color  = tp>=0?'#10b981':'#ef4444';
    document.getElementById('inboundGrandTotal').value = (tf+extra).toFixed(2);
}

function autoInboundTracking() {
    const prefix = activeShipType==='air'?'SPD-AIR':'SPD-SEA';
    document.getElementById('inboundSpeedaf').value = prefix+'-'+new Date().getFullYear()+'-'+String(Math.floor(Math.random()*9000)+1000);
}

function confirmInbound() {
    const speedaf = document.getElementById('inboundSpeedaf').value.trim();
    const anyItemSpd = Array.from(document.querySelectorAll('.item-spd')).some(el=>el.value.trim());
    if (!speedaf && !anyItemSpd) { alert('Please enter at least one Speedaf tracking number!'); return; }

    let tw=0,tqty=0,tf=0,tp=0,tl=0,avgS=0,avgC=0,cnt=0,pieceNotes=[],itemDataArr=[];
    document.querySelectorAll('.item-weight').forEach((el,i)=>{
        const basis=document.querySelectorAll('.item-basis')[i]?.value||'kg';
        const w=parseFloat(el.value)||0;
        const qty=parseFloat(document.querySelectorAll('.item-qty')[i]?.value)||0;
        const s=parseFloat(document.querySelectorAll('.item-sell')[i]?.value)||0;
        const c=parseFloat(document.querySelectorAll('.item-cost')[i]?.value)||0;
        const basisVal = basis === 'piece' ? qty : w;
        const f=basisVal*s, pr=(s-c)*basisVal;
        tw+=w; tqty+=qty;
        tf+=f;
        if(pr>=0) tp+=pr; else tl+=Math.abs(pr);
        if (basis === 'piece') {
            pieceNotes.push(qty.toFixed(0)+'pcs@'+s);
        } else {
            if(s>0){avgS+=s;cnt++;}
            avgC+=c;
        }
        itemDataArr.push({ basis:basis, weight:w, qty:qty, sell:s, cost:c, freight:f });
    });

    const extra=parseFloat(document.getElementById('inboundExtra').value)||0;
    const rate=cnt>0?avgS/cnt:0;
    const cost=cnt>0?avgC/cnt:0;
    const itemSpdInputs=document.querySelectorAll('.item-spd');
    const itemDateInputs=document.querySelectorAll('.item-inbound-date');
    let extra_data={};
    itemSpdInputs.forEach((el,i)=>{ if(el.value.trim()) extra_data['item_spd_'+i]=el.value.trim(); });
    itemDateInputs.forEach((el,i)=>{ if(el.value) extra_data['item_date_'+i]=el.value; });
    extra_data['inbound_date']=itemDateInputs[0]?.value||new Date().toISOString().split('T')[0];
    extra_data['item_data']=JSON.stringify(itemDataArr);
    const firstSpd=Object.values(extra_data).find(v=>v.startsWith('SPD'))||speedaf;

    bootstrap.Modal.getInstance(document.getElementById('inboundModal'))?.hide();
    doStatusUpdate(activeOrderId,'shipment_inbound',Object.assign({
        total_weight_kg:tw.toFixed(2),rate_per_kg:rate.toFixed(2),
        selling_price_per_kg:rate.toFixed(2),cost_price_per_kg:cost.toFixed(2),
        additional_charges:extra,speedaf_tracking_number:firstSpd,
        profit_amount:tp.toFixed(2),loss_amount:tl.toFixed(2),
        notes:'Inbound: '+tw.toFixed(2)+'kg'+(tqty>0?' + '+tqty.toFixed(0)+'pcs':'')+', PKR '+tf.toFixed(0)+', SPD:'+firstSpd,
    },extra_data));
}

function confirmPayment() {
    bootstrap.Modal.getInstance(document.getElementById('payModal'))?.hide();
    doStatusUpdate(activeOrderId,'payment_received',{notes:'Payment collected. '+(document.getElementById('payNotes').value||'')});
}

function doStatusUpdate(orderId,status,extra,btn) {
    $.ajax({
        url:'/orders/'+orderId+'/status',method:'PATCH',
        data:Object.assign({status:status},extra),
        success:function(res){
            if(res.success){
                const row = document.getElementById('row-'+orderId);
                if (row) row.style.background='rgba(16,185,129,.05)';
                setTimeout(()=>ordersAjaxNav(window.location.href),500);
            } else { alert(res.error||'Failed!'); if(btn)btn.disabled=false; }
        },
        error:function(xhr){
            alert(xhr.responseJSON?.error||xhr.responseJSON?.message||'Failed!');
            if(btn)btn.disabled=false;
        }
    });
}

let delOrderId=null;
function confirmDelete(id,num){
    delOrderId=id;
    document.getElementById('delOrderNum').textContent='Delete order '+num+'? This cannot be undone.';
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
}
document.addEventListener('click', function(e){
    if (e.target.closest('#doDeleteBtn')) {
        const btn=document.getElementById('doDeleteBtn');
        btn.disabled=true; btn.innerHTML='<span class="spinner-border spinner-border-sm"></span>';
        $.ajax({url:'/orders/'+delOrderId,method:'DELETE',
            success:function(){
                bootstrap.Modal.getInstance(document.getElementById('deleteModal'))?.hide();
                btn.disabled=false;btn.innerHTML='Delete';
                ordersAjaxNav(window.location.href);
            },
            error:function(xhr){alert(xhr.responseJSON?.message||'Cannot delete!');btn.disabled=false;btn.innerHTML='Delete';}
        });
    }
});
</script>
@endpush
