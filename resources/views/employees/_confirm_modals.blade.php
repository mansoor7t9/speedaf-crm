{{-- Delete / Pause confirmation popups — orange theme, used from employees/index.blade.php --}}
<style>
.cf-icon-circle {
    width:64px;height:64px;border-radius:50%;background:rgba(255,131,0,.12);color:#ff8300;
    display:flex;align-items:center;justify-content:center;font-size:1.6rem;margin:4px auto 18px;
}
.cf-modal .modal-content { border-radius:18px;border:none;padding:8px 4px; }
.cf-modal .modal-body { padding:28px 28px 8px; text-align:center; }
.cf-modal .modal-footer { border-top:none;justify-content:center;gap:10px;padding:18px 28px 26px; }
.cf-modal h5 { font-size:1.05rem;font-weight:800;color:#1a1a0f;margin-bottom:8px; }
.cf-modal p { font-size:.84rem;color:#6b6b5f;margin-bottom:0; }
.cf-modal .btn-crm-solid { background:#ff8300;border-color:#ff8300;color:#fff;font-weight:700; }
.cf-modal .btn-crm-solid:hover { background:#e67600;border-color:#e67600;color:#fff; }
</style>

{{-- Delete confirmation --}}
<div class="modal fade cf-modal" id="deleteEmployeeModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" style="max-width:420px;">
    <div class="modal-content">
      <div class="modal-body">
        <div class="cf-icon-circle"><i class="bi bi-trash3"></i></div>
        <h5>Delete Employee Account</h5>
        <p>Are you sure you want to remove <strong id="del_emp_name"></strong>'s account? Their profile will be deactivated and they will no longer be able to log in.</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <form id="deleteEmployeeForm" method="POST" action="">
          @csrf @method('DELETE')
          <button type="submit" class="btn btn-crm-solid" style="min-width:110px;">Delete</button>
        </form>
      </div>
    </div>
  </div>
</div>

{{-- Pause / Resume confirmation --}}
<div class="modal fade cf-modal" id="pauseEmployeeModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" style="max-width:420px;">
    <div class="modal-content">
      <div class="modal-body">
        <div class="cf-icon-circle"><i class="bi bi-pause-circle" id="pause_icon"></i></div>
        <h5 id="pause_title">Pause Employee Account</h5>
        <p id="pause_desc">Are you sure you want to pause <strong id="pause_emp_name"></strong>'s account? They will be temporarily unable to log in until resumed.</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <form id="pauseEmployeeForm" method="POST" action="">
          @csrf @method('PATCH')
          <button type="submit" class="btn btn-crm-solid" style="min-width:110px;" id="pause_submit_btn">Pause</button>
        </form>
      </div>
    </div>
  </div>
</div>
