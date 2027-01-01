@extends('layouts.app')
@section('title', 'Containers')
@section('content')

<style>
/* ── Dense data table (matches By Air Orders) ── */
.filter-grid { display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:10px 12px;align-items:end; }
.filter-field label { display:block;font-size:.62rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.4px;margin-bottom:4px; }
.filter-field .form-control,
.filter-field .form-select { height:34px;font-size:.78rem;border-radius:4px;width:100%; }
.filter-actions { display:flex;gap:8px; }

.crm-table-wrap { overflow-x:auto; }
.crm-table { width:100%;border-collapse:collapse;font-size:.8rem;min-width:900px; }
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
.status-badge {
    display:inline-flex;align-items:center;gap:5px;font-size:.7rem;font-weight:700;
    padding:4px 10px;border-radius:999px;white-space:nowrap;
}
.status-badge .dot { width:6px;height:6px;border-radius:50%;display:inline-block;flex-shrink:0; }
.cust-name { font-weight:700;font-size:.8rem;color:var(--dark); }
.cust-sub { font-size:.68rem;color:var(--text-muted); }
.row-actions { display:flex;gap:4px;align-items:center;flex-wrap:nowrap; }
.icon-btn {
    width:27px;height:27px;border-radius:6px;border:1px solid var(--border);background:#fff;color:var(--text-muted);
    display:flex;align-items:center;justify-content:center;font-size:.75rem;text-decoration:none;
    cursor:pointer;transition:all .15s;flex-shrink:0;
}
.icon-btn:hover { background:var(--bg-tint);color:var(--dark);border-color:#ffd8ad; }
.crm-table-empty { padding:56px 20px;text-align:center; }
.staff-chip { display:inline-flex;align-items:center;gap:6px;font-size:.76rem;font-weight:600;color:var(--dark); }
.staff-avatar { width:20px;height:20px;border-radius:50%;background:var(--dark);color:var(--primary);font-size:.6rem;font-weight:800;display:flex;align-items:center;justify-content:center;flex-shrink:0; }

/* ── Master-detail layout (matches Figma "Containers") ── */
.ctn-layout { display:flex; gap:16px; align-items:flex-start; }
.ctn-left-card { width:300px; flex-shrink:0; border:1px solid var(--border); border-radius:8px; background:#fff; overflow:hidden; }
.ctn-left-head { padding:12px 16px; border-bottom:1px solid var(--border); display:flex; justify-content:space-between; align-items:center; }
.ctn-left-head .ttl { font-weight:800; font-size:.88rem; color:var(--dark); }
.ctn-left-head .cnt { font-size:.72rem; color:#94a3b8; }
.ctn-left-list { max-height:600px; overflow-y:auto; }
.ctn-row { display:block; padding:12px 16px; border-bottom:1px solid var(--border); border-left:3px solid transparent; cursor:pointer; text-decoration:none; color:inherit; }
.ctn-row:hover { background:var(--bg-tint); }
.ctn-row.active { background:#fff3e8; border-left-color:var(--primary); }
.ctn-row .num { font-weight:800; font-size:.82rem; color:var(--dark); }
.ctn-row.active .num { color:var(--primary-dark); }
.ctn-row .vessel { font-size:.74rem; color:#64748b; margin-top:2px; }
.ctn-row .meta-line { display:flex; justify-content:space-between; align-items:center; margin-top:6px; }
.ctn-row .stage-pill { font-size:.66rem; font-weight:700; }
.ctn-row .cnt-sm { font-size:.72rem; color:#94a3b8; }
.ctn-row .eta-sm { font-size:.68rem; color:#94a3b8; margin-top:2px; }

.ctn-right { flex:1; min-width:0; }
.ctn-detail-card { border:1px solid var(--border); border-radius:8px; background:#fff; padding:20px 24px; margin-bottom:16px; }
.ctn-detail-head { display:flex; justify-content:space-between; align-items:flex-start; }
.ctn-detail-num { font-size:1.2rem; font-weight:800; color:var(--dark); }
.ctn-detail-sub { font-size:.8rem; color:#94a3b8; margin-top:2px; }
.ctn-meta-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:16px; margin-top:18px; }
.ctn-meta-grid .lbl { font-size:.62rem; font-weight:700; color:#94a3b8; text-transform:uppercase; letter-spacing:.5px; }
.ctn-meta-grid .val { font-size:.86rem; font-weight:700; color:var(--dark); margin-top:3px; }

.ctn-pipeline { display:flex; align-items:center; gap:0; background:var(--bg-tint); border-radius:8px; padding:12px 16px; margin-top:16px; flex-wrap:wrap; }
.ctn-step { font-size:.74rem; font-weight:700; color:#94a3b8; display:flex; align-items:center; gap:6px; padding:4px 14px; }
.ctn-step .ic { width:16px; height:16px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:.6rem; flex-shrink:0; background:#e2e8f0; color:#94a3b8; }
.ctn-step.done { color:#10b981; }
.ctn-step.done .ic { background:#10b981; color:#fff; }
.ctn-step.current { color:var(--primary); }
.ctn-step.current .ic { background:var(--primary); color:#fff; }

.ctn-stat-cards { display:flex; gap:16px; margin-bottom:16px; flex-wrap:wrap; }
.ctn-stat-card { flex:1 1 200px; border:1px solid var(--border); border-radius:8px; background:#fff; padding:18px 22px; }
.ctn-stat-card .val { font-size:1.4rem; font-weight:800; color:var(--dark); line-height:1; }
.ctn-stat-card .lbl { font-size:.7rem; font-weight:700; color:#94a3b8; text-transform:uppercase; letter-spacing:.5px; margin-top:6px; }

.ctn-shipments-card { border:1px solid var(--border); border-radius:8px; background:#fff; overflow:hidden; }
.ctn-shipments-head { display:flex; justify-content:space-between; align-items:center; padding:14px 20px; border-bottom:1px solid var(--border); }
.ctn-shipments-head .ttl { font-weight:800; font-size:.9rem; color:var(--dark); }

/* Modal */
.ctn-field-label { font-size:.74rem; font-weight:700; color:#475569; margin-bottom:4px; display:block; }
.ctn-list-card { border:1px solid #e2e8f0; border-radius:8px; max-height:280px; overflow-y:auto; }
.ctn-list-row { display:flex; align-items:center; gap:14px; padding:12px 16px; border-bottom:1px solid #f8fafc; cursor:pointer; }
.ctn-list-row:last-child { border-bottom:none; }
.ctn-list-row input[type=checkbox] { width:18px; height:18px; accent-color:#ff8300; flex-shrink:0; }
.ctn-list-row .info { flex:1; }
.ctn-list-row .ord { font-weight:700; font-size:.82rem; color:#0f172a; }
.ctn-list-row .goods { font-size:.72rem; color:#94a3b8; }
.ctn-list-row .cn { font-size:.68rem; color:#10b981; font-weight:700; margin-top:1px; }
.ctn-list-row .metrics { text-align:right; flex-shrink:0; }
.ctn-list-row .metrics .wt { font-weight:700; font-size:.8rem; color:#475569; }
.ctn-list-row .metrics .cbm { font-size:.68rem; color:#94a3b8; }
.ctn-sel-count { font-size:.76rem; font-weight:700; color:#ff8300; margin-top:8px; }
</style>
<header class="crm-page-heading"><div><nav aria-label="Breadcrumb"><a href="{{ route('dashboard') }}">Home</a> › Operations › Containers</nav><h1>Containers</h1></div></header>

<form method="GET" class="card mb-3 p-3" id="ctnFilterForm" onsubmit="return ctnSubmitFilters(event)">
    <div class="filter-grid">
        <div class="filter-field" style="grid-column:span 2;">
            <label>Search</label>
            <input type="text" name="q" id="ctn_search" class="form-control" placeholder="Container number or vessel..." value="{{ request('q') }}">
        </div>
        <div class="filter-field">
            <label>Status</label>
            <select name="status" class="form-select">
                <option value="">All Statuses</option>
                @foreach($seaLabels as $k => $l)
                <option value="{{ $k }}" {{ request('status')===$k?'selected':'' }}>{{ $l }}</option>
                @endforeach
            </select>
        </div>
        <div class="filter-field">
            <label>Vessel</label>
            <select name="vessel_name" class="form-select">
                <option value="">All Vessels</option>
                @foreach($vesselNames as $v)
                <option value="{{ $v }}" {{ request('vessel_name')===$v?'selected':'' }}>{{ $v }}</option>
                @endforeach
            </select>
        </div>
        <div class="filter-field filter-actions">
            <label>&nbsp;</label>
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-crm" style="height:34px;"><i class="bi bi-search me-1"></i>Search</button>
                <a href="{{ route('containers.index') }}" class="btn btn-outline-secondary" style="height:34px;display:flex;align-items:center;"><i class="bi bi-x"></i></a>
            </div>
        </div>
        <div class="filter-field filter-actions">
            <label>&nbsp;</label>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-outline-secondary" style="height:34px;white-space:nowrap;" data-bs-toggle="modal" data-bs-target="#exportContainersModal"><i class="bi bi-download me-1"></i>Export</button>
                <button type="button" class="btn btn-crm" style="height:34px;white-space:nowrap;display:flex;align-items:center;" data-bs-toggle="modal" data-bs-target="#newContainerModal">
                    <i class="bi bi-plus me-1"></i>New Container Dispatch
                </button>
            </div>
        </div>
    </div>
</form>

<div id="containersResults">
    @include('containers._results')
</div>

{{-- New Container Dispatch Modal --}}
<div class="modal fade" id="newContainerModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered" style="max-width:680px;">
    <div class="modal-content" style="border-radius:8px;border:none;overflow:hidden;">
      <div class="modal-header border-0 px-4 pt-4 pb-3" style="background:#fff7ed;">
        <div>
          <h6 class="modal-title fw-800" style="font-size:1.05rem;">New Container Dispatch</h6>
          <div style="font-size:.78rem;color:#94a3b8;">Group Inbound shipments into one container and move them all to Departed</div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body px-4 py-3" style="max-height:70vh;overflow-y:auto;">

        <div style="font-size:.68rem;font-weight:800;color:#ff8300;text-transform:uppercase;letter-spacing:.5px;margin-bottom:8px;">Container Details</div>
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="ctn-field-label">Container Number *</label>
            <input type="text" id="ctn_number" class="form-control" placeholder="e.g. MSKU1234567">
          </div>
          <div class="col-md-6">
            <label class="ctn-field-label">Vessel / Shipping Line</label>
            <input type="text" id="ctn_vessel" class="form-control" placeholder="e.g. MSC Amelia">
          </div>
          <div class="col-md-6">
            <label class="ctn-field-label">Dispatch Date (ETD)</label>
            <input type="date" id="ctn_etd" class="form-control">
          </div>
          <div class="col-md-6">
            <label class="ctn-field-label">ETA in Customs</label>
            <input type="date" id="ctn_eta" class="form-control">
          </div>
        </div>
        <div style="font-size:.68rem;color:#94a3b8;margin:-4px 0 12px;">Only Container Number is required — everything else here can be added or changed later from the container's Edit Details button.</div>

        <div style="font-size:.68rem;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:.5px;margin-bottom:8px;">Optional Details</div>
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="ctn-field-label">Carrier Name</label>
            <input type="text" id="ctn_carrier" class="form-control" placeholder="e.g. Maersk">
          </div>
          <div class="col-md-6">
            <label class="ctn-field-label">HBL Number</label>
            <input type="text" id="ctn_hbl" class="form-control" placeholder="House B/L number">
          </div>
          <div class="col-md-6">
            <label class="ctn-field-label">Container Code</label>
            <input type="text" id="ctn_code" class="form-control" placeholder="Container / seal code">
          </div>
          <div class="col-md-6">
            <label class="ctn-field-label">Load Date</label>
            <input type="date" id="ctn_load_date" class="form-control">
          </div>
          <div class="col-md-6">
            <label class="ctn-field-label">SO # (Customs)</label>
            <input type="text" id="ctn_so" class="form-control" placeholder="Sales/Shipping order #">
          </div>
        </div>

        <div class="row g-3 mb-1">
          <div class="col-md-12">
            <label class="ctn-field-label">Packing List (Container)</label>
            <input type="file" id="ctn_packing_list" class="form-control" accept=".pdf,.xlsx,.xls,.jpg,.jpeg,.png">
            <div style="font-size:.68rem;color:#94a3b8;margin-top:4px;">PDF, Excel or Image — optional now, can be uploaded later too.</div>
          </div>
        </div>

        <hr class="my-3">
        <div style="font-size:.68rem;font-weight:800;color:#ff8300;text-transform:uppercase;letter-spacing:.5px;margin-bottom:8px;">Select Shipments to Dispatch (Inbound only)</div>
        <div class="ctn-list-card" id="ctnListCard">
            <div style="padding:30px;text-align:center;color:#94a3b8;"><div class="crm-skeleton mx-auto" aria-hidden="true"><i></i><i></i><i></i></div>Loading Inbound shipments…</div>
        </div>
        <div class="ctn-sel-count" id="ctnSelCount">0 shipments selected</div>
      </div>
      <div class="modal-footer border-0 px-4 pb-4 pt-0">
        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-crm" id="ctnDispatchBtn" onclick="ctnDispatch()">Dispatch Shipments</button>
      </div>
    </div>
  </div>
</div>

{{-- Export Containers Modal --}}
<div class="modal fade" id="exportContainersModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered" style="max-width:520px;">
    <div class="modal-content" style="border-radius:8px;border:none;overflow:hidden;">
      <div class="modal-header border-0 px-4 pt-4 pb-3" style="background:#fff7ed;">
        <div>
          <h6 class="modal-title fw-800" style="font-size:1.05rem;">Export Containers</h6>
          <div style="font-size:.78rem;color:#94a3b8;">Search and select the container(s) to export</div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body px-4 py-3">
        <input type="text" id="exportCtnSearch" class="form-control mb-2" placeholder="Search container number or vessel..." oninput="exportCtnFilter()" onkeyup="exportCtnFilter()">
        <div class="d-flex justify-content-between align-items-center mb-2" style="font-size:.75rem;">
          <label class="d-flex align-items-center gap-1 mb-0" style="cursor:pointer;">
            <input type="checkbox" id="exportCtnSelectAll" onchange="exportCtnToggleAll(this)"> Select All
          </label>
          <span id="exportCtnSelCount" style="color:#94a3b8;">0 selected</span>
        </div>
        <div id="exportCtnList" style="max-height:280px;overflow-y:auto;border:1px solid #eee;border-radius:6px;">
          @forelse($containersList as $row)
          <label class="d-flex align-items-center gap-2 px-2 py-2 export-ctn-row mb-0" data-search="{{ strtolower($row['number'].' '.($row['vessel'] ?? '')) }}" style="border-bottom:1px solid #f5f5f5;cursor:pointer;font-size:.8rem;">
            <input type="checkbox" class="export-ctn-check" value="{{ $row['number'] }}" onchange="exportCtnUpdateCount()">
            <span class="fw-700">{{ $row['number'] }}</span>
            <span style="color:#94a3b8;">{{ $row['vessel'] ?? '—' }} &bull; {{ $row['count'] }} shipment{{ $row['count']==1?'':'s' }}</span>
          </label>
          @empty
          <div style="padding:20px;text-align:center;color:#94a3b8;font-size:.8rem;">No containers found.</div>
          @endforelse
        </div>
        <div class="mt-3" style="font-size:.68rem;font-weight:800;color:#ff8300;text-transform:uppercase;letter-spacing:.5px;">Format</div>
        <div class="d-flex gap-3 mt-2">
          <label class="d-flex align-items-center gap-1 mb-0" style="cursor:pointer;font-size:.85rem;">
            <input type="radio" name="exportCtnFormat" value="pdf" checked> PDF
          </label>
          <label class="d-flex align-items-center gap-1 mb-0" style="cursor:pointer;font-size:.85rem;">
            <input type="radio" name="exportCtnFormat" value="excel"> Excel
          </label>
        </div>
      </div>
      <div class="modal-footer border-0 px-4 pb-4">
        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-crm" id="exportCtnSubmitBtn" onclick="submitExportContainers()">
          <i class="bi bi-download me-1"></i>Export
        </button>
      </div>
    </div>
  </div>
</div>

{{-- Delete Container Confirmation Modal --}}
<div class="modal fade" id="deleteContainerModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered" style="max-width:460px;">
    <div class="modal-content" style="border-radius:8px;border:none;overflow:hidden;">
      <div class="modal-header border-0 px-4 pt-4 pb-3">
        <div>
          <h6 class="modal-title fw-800" style="font-size:1.05rem;color:#b91c1c;"><i class="bi bi-exclamation-triangle-fill me-1"></i>Delete Container</h6>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body px-4 py-2" style="font-size:.85rem;">
        <p id="deleteContainerText" style="margin-bottom:0;"></p>
        <p style="color:#94a3b8;font-size:.76rem;margin-top:10px;margin-bottom:0;">This only removes the container grouping — the orders themselves, their status and history are not deleted. They'll just no longer be linked to this container.</p>
      </div>
      <div class="modal-footer border-0 px-4 pb-4">
        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-danger btn-sm" id="deleteContainerConfirmBtn" onclick="ctnDeleteContainer()">
          <i class="bi bi-trash me-1"></i>Delete Container
        </button>
      </div>
    </div>
  </div>
</div>

{{-- Edit Container Details Modal — fill in / change anything left blank at dispatch time --}}
<div class="modal fade" id="editContainerModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered" style="max-width:640px;">
    <div class="modal-content" style="border-radius:8px;border:none;overflow:hidden;">
      <div class="modal-header border-0 px-4 pt-4 pb-3">
        <div>
          <h6 class="modal-title fw-800" style="font-size:1.05rem;">Edit Container Details</h6>
          <div style="font-size:.78rem;color:#94a3b8;">Add or update any detail — nothing here is mandatory.</div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body px-4 py-3">
        <input type="hidden" id="ec_current_number">
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="ctn-field-label">Container Number *</label>
            <input type="text" id="ec_number" class="form-control" placeholder="e.g. MSKU1234567">
          </div>
          <div class="col-md-6">
            <label class="ctn-field-label">Vessel / Shipping Line</label>
            <input type="text" id="ec_vessel" class="form-control" placeholder="e.g. MSC Amelia">
          </div>
          <div class="col-md-6">
            <label class="ctn-field-label">Dispatch Date (ETD)</label>
            <input type="date" id="ec_etd" class="form-control">
          </div>
          <div class="col-md-6">
            <label class="ctn-field-label">ETA in Customs</label>
            <input type="date" id="ec_eta" class="form-control">
          </div>
          <div class="col-md-6">
            <label class="ctn-field-label">Carrier Name</label>
            <input type="text" id="ec_carrier" class="form-control" placeholder="e.g. Maersk">
          </div>
          <div class="col-md-6">
            <label class="ctn-field-label">HBL Number</label>
            <input type="text" id="ec_hbl" class="form-control" placeholder="House B/L number">
          </div>
          <div class="col-md-6">
            <label class="ctn-field-label">Container Code</label>
            <input type="text" id="ec_code" class="form-control" placeholder="Container / seal code">
          </div>
          <div class="col-md-6">
            <label class="ctn-field-label">Load Date</label>
            <input type="date" id="ec_load_date" class="form-control">
          </div>
          <div class="col-md-6">
            <label class="ctn-field-label">SO # (Customs)</label>
            <input type="text" id="ec_so" class="form-control" placeholder="Sales/Shipping order #">
          </div>
        </div>
        <div class="row g-3 mb-1">
          <div class="col-md-12">
            <label class="ctn-field-label">Packing List (Container)</label>
            <input type="file" id="ec_packing_list" class="form-control" accept=".pdf,.xlsx,.xls,.jpg,.jpeg,.png">
          </div>
        </div>
      </div>
      <div class="modal-footer border-0 px-4 pb-4 pt-0">
        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-crm" id="ecSaveBtn" onclick="saveContainerDetails()">Save Changes</button>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="ctnAdvanceModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:380px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header border-0 px-4 pt-4 pb-2"><h6 class="modal-title fw-700">Update container status</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body px-4 py-2">
                <input type="hidden" id="ctnAdvCn">
                <div class="p-2 px-3 rounded-3 mb-3" style="background:rgba(99,102,241,.06);border:1px solid rgba(99,102,241,.2);font-size:.85rem;font-weight:700;" id="ctnAdvLabel"></div>
                <label class="form-label fw-600" style="font-size:.82rem;">Is status ki date *</label>
                <input type="date" id="ctnAdvDate" class="form-control">
                <div style="font-size:.72rem;color:#64748b;margin-top:6px;">Container ke sab shipments ka status badlega, aur ye date cple.pk par customer ko dikhegi.</div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-crm btn-sm fw-600" onclick="ctnConfirmAdvance()">Update Status</button>
            </div>
        </div>
    </div>
</div>

<script>
function openEditContainerModal(meta) {
    document.getElementById('ec_current_number').value = meta.container_number || '';
    document.getElementById('ec_number').value = meta.container_number || '';
    document.getElementById('ec_vessel').value = meta.vessel_name || '';
    document.getElementById('ec_etd').value = (meta.etd_date || '').substring(0,10);
    document.getElementById('ec_eta').value = (meta.eta_date || '').substring(0,10);
    document.getElementById('ec_carrier').value = meta.carrier_name || '';
    document.getElementById('ec_hbl').value = meta.bl_number || '';
    document.getElementById('ec_code').value = meta.container_code || '';
    document.getElementById('ec_load_date').value = (meta.load_date || '').substring(0,10);
    document.getElementById('ec_so').value = meta.so_number || '';
    document.getElementById('ec_packing_list').value = '';
    new bootstrap.Modal(document.getElementById('editContainerModal')).show();
}

function saveContainerDetails() {
    const number = document.getElementById('ec_number').value.trim();
    if (!number) { alert('Container Number is required.'); return; }

    const btn = document.getElementById('ecSaveBtn');
    btn.disabled = true; btn.textContent = 'Saving...';

    const fd = new FormData();
    fd.append('current_container_number', document.getElementById('ec_current_number').value);
    fd.append('container_number', number);
    fd.append('vessel_name', document.getElementById('ec_vessel').value.trim());
    fd.append('etd_date', document.getElementById('ec_etd').value);
    fd.append('eta_date', document.getElementById('ec_eta').value);
    fd.append('carrier_name', document.getElementById('ec_carrier').value.trim());
    fd.append('bl_number', document.getElementById('ec_hbl').value.trim());
    fd.append('container_code', document.getElementById('ec_code').value.trim());
    fd.append('load_date', document.getElementById('ec_load_date').value);
    fd.append('so_number', document.getElementById('ec_so').value.trim());
    const pl = document.getElementById('ec_packing_list').files[0];
    if (pl) fd.append('packing_list', pl);

    $.ajax({
        url: '{{ route('containers.update-details') }}',
        method: 'POST',
        data: fd,
        processData: false,
        contentType: false,
        success: function(res) {
            if (!res.success) { alert(res.error || 'Could not save changes.'); btn.disabled = false; btn.textContent = 'Save Changes'; return; }
            bootstrap.Modal.getInstance(document.getElementById('editContainerModal'))?.hide();
            ctnAjaxNav('{{ route('containers.index') }}?container_number=' + encodeURIComponent(res.container_number));
        },
        error: function(xhr) {
            alert(xhr.responseJSON?.error || 'Could not save changes.');
            btn.disabled = false; btn.textContent = 'Save Changes';
        }
    });
}

function ctnOpenAdvance(containerNumber, label) {
    document.getElementById('ctnAdvCn').value = containerNumber;
    document.getElementById('ctnAdvLabel').textContent = label || '';
    document.getElementById('ctnAdvDate').value = new Date().toISOString().split('T')[0];
    document.getElementById('ctnAdvDate').style.borderColor = '';
    new bootstrap.Modal(document.getElementById('ctnAdvanceModal')).show();
}
function ctnConfirmAdvance() {
    const d = document.getElementById('ctnAdvDate');
    if (!d.value) { d.style.borderColor = '#ef4444'; d.focus(); return; }
    bootstrap.Modal.getInstance(document.getElementById('ctnAdvanceModal'))?.hide();
    ctnAdvanceStatus(document.getElementById('ctnAdvCn').value, d.value);
}
function ctnAdvanceStatus(containerNumber, statusDate) {
    const btn = document.getElementById('ctnAdvanceBtn');
    if (btn) { btn.disabled = true; }
    $.ajax({
        url: '{{ route('containers.advance-status') }}',
        method: 'POST',
        data: { _token: '{{ csrf_token() }}', container_number: containerNumber, status_date: statusDate },
        success: function(res) {
            if (!res.success) { alert(res.error || 'Could not advance status.'); if (btn) btn.disabled = false; return; }
            ctnAjaxNav('{{ route('containers.index') }}?container_number=' + encodeURIComponent(containerNumber));
        },
        error: function(xhr) {
            alert(xhr.responseJSON?.error || 'Could not advance status.');
            if (btn) btn.disabled = false;
        }
    });
}

function ctnUndoStatus(containerNumber) {
    const btn = document.getElementById('ctnUndoBtn');
    if (btn) { btn.disabled = true; }
    $.ajax({
        url: '{{ route('containers.undo-status') }}',
        method: 'POST',
        data: { _token: '{{ csrf_token() }}', container_number: containerNumber },
        success: function(res) {
            if (!res.success) { alert(res.error || 'Could not undo status.'); if (btn) btn.disabled = false; return; }
            ctnAjaxNav('{{ route('containers.index') }}?container_number=' + encodeURIComponent(containerNumber));
        },
        error: function(xhr) {
            alert(xhr.responseJSON?.error || 'Could not undo status.');
            if (btn) btn.disabled = false;
        }
    });
}

// ── Export Containers modal ──
function exportCtnFilter() {
    const q = document.getElementById('exportCtnSearch').value.toLowerCase();
    document.querySelectorAll('.export-ctn-row').forEach(function(row) {
        row.style.display = row.dataset.search.includes(q) ? '' : 'none';
    });
}
function exportCtnToggleAll(cb) {
    document.querySelectorAll('.export-ctn-row').forEach(function(row) {
        if (row.style.display !== 'none') row.querySelector('.export-ctn-check').checked = cb.checked;
    });
    exportCtnUpdateCount();
}
function exportCtnUpdateCount() {
    const n = document.querySelectorAll('.export-ctn-check:checked').length;
    document.getElementById('exportCtnSelCount').textContent = n + ' selected';
}
function submitExportContainers() {
    const checked = Array.from(document.querySelectorAll('.export-ctn-check:checked')).map(function(c) { return c.value; });
    if (!checked.length) { alert('Please select at least one container to export.'); return; }
    const format = document.querySelector('input[name="exportCtnFormat"]:checked').value;
    const base = format === 'pdf' ? '{{ route('export.containers.pdf') }}' : '{{ route('export.containers.excel') }}';
    const params = checked.map(function(n) { return 'container_numbers[]=' + encodeURIComponent(n); }).join('&');
    window.location.href = base + '?' + params;
    bootstrap.Modal.getInstance(document.getElementById('exportContainersModal'))?.hide();
}

// ── Delete Container ──
let ctnPendingDelete = null;
function openDeleteContainerModal(containerNumber, orderCount) {
    ctnPendingDelete = containerNumber;
    document.getElementById('deleteContainerText').innerHTML =
        'Delete container <strong>' + containerNumber + '</strong>? ' +
        'It has <strong>' + orderCount + '</strong> shipment' + (orderCount === 1 ? '' : 's') + ' linked to it.';
    new bootstrap.Modal(document.getElementById('deleteContainerModal')).show();
}
function ctnDeleteContainer() {
    if (!ctnPendingDelete) return;
    const btn = document.getElementById('deleteContainerConfirmBtn');
    btn.disabled = true; btn.textContent = 'Deleting...';
    $.ajax({
        url: '{{ route('containers.delete') }}',
        method: 'POST',
        data: { _token: '{{ csrf_token() }}', container_number: ctnPendingDelete },
        success: function(res) {
            if (!res.success) { alert(res.error || 'Could not delete container.'); btn.disabled = false; btn.innerHTML = '<i class="bi bi-trash me-1"></i>Delete Container'; return; }
            bootstrap.Modal.getInstance(document.getElementById('deleteContainerModal'))?.hide();
            ctnAjaxNav('{{ route('containers.index') }}');
        },
        error: function(xhr) {
            alert(xhr.responseJSON?.error || 'Could not delete container.');
            btn.disabled = false; btn.innerHTML = '<i class="bi bi-trash me-1"></i>Delete Container';
        }
    });
}
</script>

<script>
// ── AJAX partial reload for filters / container selection ──
function ctnAjaxNav(url) {
    const results = document.getElementById('containersResults');
    results.classList.add('crm-tracking-pending');
    results.setAttribute('aria-busy','true');
    $.ajax({
        url: url,
        method: 'GET',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        success: function (html) {
            results.innerHTML = html;
            results.classList.remove('crm-tracking-pending');
            results.removeAttribute('aria-busy');
            window.history.pushState({}, '', url);
        },
        error: function () { window.location = url; }
    });
}

function ctnSubmitFilters(e) {
    e.preventDefault();
    const form = document.getElementById('ctnFilterForm');
    const params = new URLSearchParams(new FormData(form)).toString();
    ctnAjaxNav('{{ route("containers.index") }}?' + params);
    return false;
}

let ctnInboundOrders = [];
let ctnSelected = new Set();

document.getElementById('newContainerModal').addEventListener('show.bs.modal', function() {
    ctnSelected = new Set();
    document.getElementById('ctn_packing_list').value = '';
    ['ctn_carrier','ctn_hbl','ctn_code','ctn_load_date','ctn_so'].forEach(function(id) { document.getElementById(id).value = ''; });
    document.getElementById('ctnListCard').innerHTML = '<div style="padding:30px;text-align:center;color:#94a3b8;"><div class="crm-skeleton mx-auto" aria-hidden="true"><i></i><i></i><i></i></div>Loading Inbound shipments…</div>';
    $.get('{{ route('containers.inbound-orders') }}', function(res) {
        ctnInboundOrders = res.orders || [];
        ctnRenderList();
    }).fail(function() {
        document.getElementById('ctnListCard').innerHTML = '<div style="padding:30px;text-align:center;color:#b91c1c;">Failed to load shipments.</div>';
    });
});

function ctnRenderList() {
    const card = document.getElementById('ctnListCard');
    if (!ctnInboundOrders.length) {
        card.innerHTML = '<div style="padding:30px;text-align:center;color:#94a3b8;">No shipments are currently Inbound and ready to dispatch.</div>';
        return;
    }
    card.innerHTML = ctnInboundOrders.map(function(o) {
        return '<label class="ctn-list-row">' +
            '<input type="checkbox" value="' + o.order_number + '" onchange="ctnToggle(this)">' +
            '<div class="info">' +
                '<div class="ord">' + o.order_number + ' &bull; ' + o.customer + '</div>' +
                '<div class="goods">' + o.goods + '</div>' +
                (o.cn_tracking ? '<div class="cn">CN: ' + o.cn_tracking + '</div>' : '') +
            '</div>' +
            '<div class="metrics"><div class="wt">' + o.weight + '</div><div class="cbm">' + o.cbm + ' CBM</div></div>' +
        '</label>';
    }).join('');
    ctnUpdateCount();
}

function ctnToggle(el) {
    if (el.checked) ctnSelected.add(el.value); else ctnSelected.delete(el.value);
    ctnUpdateCount();
}

function ctnUpdateCount() {
    document.getElementById('ctnSelCount').textContent = ctnSelected.size + ' shipment' + (ctnSelected.size===1?'':'s') + ' selected';
}

function ctnDispatch() {
    const number = document.getElementById('ctn_number').value.trim();
    const vessel = document.getElementById('ctn_vessel').value.trim();
    const etd = document.getElementById('ctn_etd').value;
    const eta = document.getElementById('ctn_eta').value;
    const packingListFile = document.getElementById('ctn_packing_list').files[0];

    if (!number) { alert('Please fill in the Container Number.'); return; }
    if (ctnSelected.size === 0) { alert('Please select at least one Inbound shipment to dispatch.'); return; }

    const btn = document.getElementById('ctnDispatchBtn');
    btn.disabled = true; btn.textContent = 'Dispatching...';

    const fd = new FormData();
    fd.append('type', 'sea');
    fd.append('status', 'loading');
    Array.from(ctnSelected).forEach(function(code) { fd.append('codes[]', code); });
    fd.append('container_number', number);
    if (vessel) fd.append('vessel_name', vessel);
    if (etd) fd.append('etd_date', etd);
    if (eta) fd.append('eta_date', eta);
    if (packingListFile) fd.append('packing_list', packingListFile);
    const ctnCarrier = document.getElementById('ctn_carrier').value.trim();
    const ctnHbl = document.getElementById('ctn_hbl').value.trim();
    const ctnCode = document.getElementById('ctn_code').value.trim();
    const ctnLoadDate = document.getElementById('ctn_load_date').value;
    const ctnSo = document.getElementById('ctn_so').value.trim();
    if (ctnCarrier) fd.append('carrier_name', ctnCarrier);
    if (ctnHbl) fd.append('bl_number', ctnHbl);
    if (ctnCode) fd.append('container_code', ctnCode);
    if (ctnLoadDate) fd.append('load_date', ctnLoadDate);
    if (ctnSo) fd.append('so_number', ctnSo);

    $.ajax({
        url: '{{ route('bulk-scan.scan-batch') }}',
        method: 'POST',
        data: fd,
        processData: false,
        contentType: false,
        success: function(res) {
            if (!res.success) { alert(res.error || 'Dispatch failed.'); btn.disabled = false; btn.textContent = 'Dispatch Shipments'; return; }
            const failed = (res.results || []).filter(r => !r.success);
            if (failed.length) {
                alert(failed.length + ' shipment(s) could not be dispatched: ' + failed.map(f => f.code + ' — ' + f.error).join(', '));
            }
            ctnAjaxNav('{{ route('containers.index') }}?container_number=' + encodeURIComponent(number));
            bootstrap.Modal.getInstance(document.getElementById('newContainerModal'))?.hide();
        },
        error: function(xhr) {
            alert(xhr.responseJSON?.error || 'Dispatch failed.');
            btn.disabled = false; btn.textContent = 'Dispatch Shipments';
        }
    });
}
</script>

@endsection
