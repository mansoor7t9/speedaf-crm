{{-- Shared New/Edit Customer modal — used from customers/index.blade.php --}}
<style>
.cm-section-label { font-size:.72rem;font-weight:800;color:var(--primary);text-transform:uppercase;letter-spacing:.5px;margin-bottom:14px; }
.cm-divider { border:none;border-top:1px solid #f1f5f9;margin:22px 0; }
#customerModal .form-label { font-size:.8rem;font-weight:600;color:#334155; }
#customerModal .form-control,
#customerModal .form-select { border-radius:10px;border:1.5px solid #e2ddd0;font-size:.85rem; }
#customerModal .form-control:focus,
#customerModal .form-select:focus { border-color:var(--primary);box-shadow:0 0 0 4px rgba(255,106,0,.1); }
</style>
<div class="modal fade" id="customerModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content" style="border-radius:16px;border:none;">
      <div class="modal-header" style="border-bottom:1px solid #f1f5f9;padding:20px 24px;">
        <div>
          <h5 class="modal-title fw-800 mb-0" id="customerModalTitle" style="font-size:1.1rem;">New Customer</h5>
          <div style="font-size:.78rem;color:#94a3b8;margin-top:2px;" id="customerModalSubtitle">Create a new customer profile</div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <form id="customerModalForm" method="POST" action="{{ route('customers.store') }}">
        @csrf
        <input type="hidden" name="_method" id="customerModalMethod" value="POST">
        <input type="hidden" name="_customer_id" id="cm_customer_id" value="">

        <div class="modal-body" style="padding:24px;">

          <div id="customerModalErrors" class="alert alert-danger d-none" style="border-radius:10px;font-size:.82rem;"></div>

          {{-- ── BASIC INFO ── --}}
          <div class="cm-section-label">Basic Info</div>
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label">Customer Name <span class="text-danger">*</span></label>
              <input type="text" name="name" id="cm_name" class="form-control" placeholder="Enter full name" required>
            </div>
            <div class="col-md-4">
              <label class="form-label">Customer Name (Chinese)</label>
              <input type="text" name="name_chinese" id="cm_name_chinese" class="form-control">
            </div>
            <div class="col-md-4">
              <label class="form-label">Company Name</label>
              <input type="text" name="company_name" id="cm_company_name" class="form-control" placeholder="Company (optional)">
            </div>
            <div class="col-md-4">
              <label class="form-label">Phone Number <span class="text-danger">*</span></label>
              <input type="text" name="mobile" id="cm_mobile" class="form-control" placeholder="0301-2345678" required>
            </div>
            <div class="col-md-4">
              <label class="form-label">WhatsApp Number</label>
              <input type="text" name="whatsapp" id="cm_whatsapp" class="form-control" placeholder="Same as phone">
            </div>
            <div class="col-md-4">
              <label class="form-label">Email Address</label>
              <input type="email" name="email" id="cm_email" class="form-control" placeholder="name@email.com">
            </div>
          </div>

          <hr class="cm-divider">

          {{-- ── ACCOUNT DETAILS ── --}}
          <div class="cm-section-label">Account Details</div>
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label">City</label>
              <input type="text" name="city" id="cm_city" class="form-control" placeholder="Select city">
            </div>
            <div class="col-md-4">
              <label class="form-label">Service Type <span class="text-danger">*</span></label>
              <select name="service_type" id="cm_service_type" class="form-select" required>
                <option value="air_cargo">Air Cargo</option>
                <option value="sea_cargo">Sea Cargo</option>
                <option value="both">Air &amp; Sea</option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Sales Person</label>
              <select name="assigned_to" id="cm_assigned_to" class="form-select">
                <option value="">— Unassigned —</option>
                @foreach($employees as $emp)
                <option value="{{ $emp->id }}">{{ $emp->name }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Source <span class="text-danger">*</span></label>
              <select name="source" id="cm_source" class="form-select" required>
                <option value="online">Online</option>
                <option value="offline">Offline</option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Contract Start Date</label>
              <input type="date" name="contract_start_date" id="cm_contract_start" class="form-control">
            </div>
            <div class="col-md-4">
              <label class="form-label">Contract End Date</label>
              <input type="date" name="contract_end_date" id="cm_contract_end" class="form-control">
            </div>
          </div>

          <hr class="cm-divider">

          {{-- ── ADDITIONAL ── --}}
          <div class="cm-section-label">Additional</div>
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label">Customer Label</label>
              <select name="customer_label" id="cm_customer_label" class="form-select">
                <option value="">— None —</option>
                <option value="Lead">Lead</option>
                <option value="VIP">VIP</option>
                <option value="Regular">Regular</option>
                <option value="New">New</option>
                <option value="At Risk">At Risk</option>
                <option value="Suspended">Suspended</option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Customer Category</label>
              <select name="customer_category" id="cm_customer_category" class="form-select">
                <option value="">— None —</option>
                <option value="Individual">Individual</option>
                <option value="Business">Business</option>
                <option value="Wholesaler">Wholesaler</option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label d-block">Activation Status</label>
              <div class="form-check form-switch pt-2">
                <input type="hidden" name="status" value="inactive">
                <input class="form-check-input" type="checkbox" name="status" id="cm_status" value="active" checked style="width:44px;height:24px;">
                <label class="form-check-label" for="cm_status" style="font-size:.82rem;color:#64748b;" id="cm_status_label">Active</label>
              </div>
            </div>
            <div class="col-md-6">
              <label class="form-label">Address</label>
              <textarea name="address" id="cm_address" class="form-control" rows="2" maxlength="500"></textarea>
            </div>
            <div class="col-md-6">
              <label class="form-label">Notes</label>
              <textarea name="notes" id="cm_notes" class="form-control" rows="2" maxlength="2000" placeholder="Any additional notes..."></textarea>
            </div>
          </div>
        </div>

        <div class="modal-footer" style="border-top:1px solid #f1f5f9;padding:16px 24px;">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-crm" id="customerModalSubmit">Save Customer</button>
        </div>
      </form>
    </div>
  </div>
</div>
