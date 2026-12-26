{{-- Shared New/Edit Employee modal — used from employees/index.blade.php --}}
<style>
.em-section-label { font-size:.72rem;font-weight:800;color:var(--primary);text-transform:uppercase;letter-spacing:.5px;margin-bottom:14px; }
.em-divider { border:none;border-top:1px solid #f1f5f9;margin:22px 0; }
#employeeModal .form-label { font-size:.8rem;font-weight:600;color:#334155; }
#employeeModal .form-control,
#employeeModal .form-select { border-radius:10px;border:1.5px solid #e2ddd0;font-size:.85rem; }
#employeeModal .form-control:focus,
#employeeModal .form-select:focus { border-color:var(--primary);box-shadow:0 0 0 4px rgba(255,106,0,.1); }
</style>
<div class="modal fade" id="employeeModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content" style="border-radius:16px;border:none;">
      <div class="modal-header" style="border-bottom:1px solid #f1f5f9;padding:20px 24px;">
        <div>
          <h5 class="modal-title fw-800 mb-0" id="employeeModalTitle" style="font-size:1.1rem;">Add Employee</h5>
          <div style="font-size:.78rem;color:#94a3b8;margin-top:2px;" id="employeeModalSubtitle">Create a new employee account</div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <form id="employeeModalForm" method="POST" action="{{ route('employees.store') }}">
        @csrf
        <input type="hidden" name="_method" id="em_method" value="POST">
        <input type="hidden" name="_employee_id" id="em_employee_id" value="">

        <div class="modal-body" style="padding:24px;">

          <div id="employeeModalErrors" class="alert alert-danger d-none" style="border-radius:10px;font-size:.82rem;"></div>

          {{-- ── BASIC INFO ── --}}
          <div class="em-section-label">Basic Info</div>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Full Name <span class="text-danger">*</span></label>
              <input type="text" name="name" id="em_name" class="form-control" placeholder="e.g. Ahmed Raza" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Official Email <span class="text-danger">*</span></label>
              <input type="email" name="email" id="em_email" class="form-control" placeholder="name@speedaf.pk" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Telephone</label>
              <input type="text" name="mobile" id="em_mobile" class="form-control" placeholder="03XX-XXXXXXX">
            </div>
            <div class="col-md-6">
              <label class="form-label">Employee Code</label>
              <input type="text" id="em_code_display" class="form-control" placeholder="Auto-generated (92xxxxx)" disabled>
            </div>
          </div>

          <hr class="em-divider">

          {{-- ── JOB DETAILS ── --}}
          <div class="em-section-label">Job Details</div>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Related Site</label>
              <select name="branch_id" id="em_branch_id" class="form-select">
                <option value="">— Default —</option>
                @foreach($branches as $br)
                <option value="{{ $br->id }}">{{ $br->name }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Department</label>
              <select name="department" id="em_department" class="form-select">
                <option value="">— None —</option>
                <option value="sales">Sales</option>
                <option value="operations">Operations</option>
                <option value="costing">Costing</option>
                <option value="accounts">Accounts</option>
                <option value="customer_support">Customer Support</option>
                <option value="management">Management</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Employee Type</label>
              <select name="employment_type" id="em_employment_type" class="form-select">
                <option value="full_time">Full Time</option>
                <option value="part_time">Part Time</option>
                <option value="contract">Contract</option>
                <option value="intern">Intern</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Designation</label>
              <input type="text" name="designation" id="em_designation" class="form-control" placeholder="e.g. Sales Executive">
            </div>
            <div class="col-md-6">
              <label class="form-label">Reporting Manager</label>
              <select name="reporting_manager_id" id="em_reporting_manager_id" class="form-select">
                <option value="">— None —</option>
                @foreach(\App\Models\User::whereNotIn('role', ['super_admin'])->orderBy('name')->get() as $mgr)
                <option value="{{ $mgr->id }}">{{ $mgr->name }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Employee Status</label>
              <select name="employee_status" id="em_employee_status" class="form-select">
                <option value="active">Active</option>
                <option value="on_leave">On Leave</option>
                <option value="suspended">Suspended</option>
                <option value="resigned">Resigned</option>
                <option value="terminated">Terminated</option>
              </select>
            </div>
          </div>

          <hr class="em-divider">

          {{-- ── ROLE & LOGIN ── --}}
          <div class="em-section-label">Role &amp; Login</div>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Role <span class="text-danger">*</span></label>
              <select name="role" id="em_role" class="form-select" required>
                <optgroup label="Admin">
                    <option value="admin">Admin</option>
                </optgroup>
                <optgroup label="Sales">
                    <option value="sales_manager">Sales Manager</option>
                    <option value="sales_executive" selected>Sales Executive (assigned parcels only)</option>
                </optgroup>
                <optgroup label="Operations">
                    <option value="operations_manager">Operations Manager</option>
                    <option value="operations_executive">Operations Executive</option>
                </optgroup>
                <optgroup label="Other">
                    <option value="customer_service">Customer Service Agent</option>
                    <option value="costing_team">Costing Team</option>
                    <option value="accounts">Accounts</option>
                    <option value="viewer">Viewer</option>
                    <option value="office_boy">Office Boy</option>
                </optgroup>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Username</label>
              <input type="text" name="username" id="em_username" class="form-control" placeholder="e.g. ahmed.raza">
            </div>
            <div class="col-md-6" id="em_password_wrap">
              <label class="form-label">Password <span class="text-danger">*</span></label>
              <input type="password" name="password" id="em_password" class="form-control" minlength="8">
              <div style="font-size:.7rem;color:#94a3b8;margin-top:4px;">Login details will be emailed to the employee.</div>
            </div>
            <div class="col-md-6" id="em_password_confirm_wrap">
              <label class="form-label">Confirm Password <span class="text-danger">*</span></label>
              <input type="password" name="password_confirmation" id="em_password_confirmation" class="form-control" minlength="8">
            </div>
            <div class="col-md-6" id="em_activation_wrap" style="display:none;">
              <label class="form-label d-block">Activation Status</label>
              <div class="form-check form-switch pt-2">
                <input type="hidden" name="status" value="inactive">
                <input class="form-check-input" type="checkbox" name="status" id="em_status" value="active" checked style="width:44px;height:24px;">
                <label class="form-check-label" for="em_status" style="font-size:.82rem;color:#64748b;" id="em_status_label">Active</label>
              </div>
            </div>
          </div>
        </div>

        <div class="modal-footer" style="border-top:1px solid #f1f5f9;padding:16px 24px;">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-crm" id="employeeModalSubmit">Create Employee</button>
        </div>
      </form>
    </div>
  </div>
</div>
