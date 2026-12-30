<div class="modal fade" id="employeeModal" tabindex="-1" aria-labelledby="employeeModalTitle" aria-hidden="true">
<div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
<form class="modal-content" id="employeeModalForm" method="post" action="{{ route('employees.store') }}">
@csrf
<input type="hidden" name="_staff_form" value="1">
<input type="hidden" name="_method" id="em_method" value="POST">
<input type="hidden" name="_employee_id" id="em_employee_id">
<header class="modal-header"><h2 id="employeeModalTitle">Add employee</h2><button type="button" class="btn-close" aria-label="Close" data-bs-dismiss="modal"></button></header>
<div class="modal-body">
<div id="employeeModalErrors" role="alert" class="alert alert-danger" hidden>{{ implode(' ', $errors->all()) }}</div>
<section><div><h3>Basic info</h3><small>Who the person is.</small></div>
<div class="staff-fields">
    <label>Full name <b>*</b><input name="name" id="em_name" maxlength="100" placeholder="Ahmed Raza" required autocomplete="off"></label>
    <label>Telephone<input type="tel" name="mobile" maxlength="20" placeholder="03XX XXXXXXX"></label>
    <label>Employee code / Hikvision ID<input id="em_code_display" readonly data-next="{{ $nextCode }}  ·  auto" tabindex="-1"></label>
    <label class="two">Official email <b>*</b><input type="email" name="email" placeholder="name@cple.pk" required autocomplete="off"></label>
    <label>Joining date<input type="date" name="joining_date" value="{{ now('Asia/Karachi')->toDateString() }}"></label>
</div></section>
<section><div><h3>Job details</h3><small>Where they work and who they report to.</small></div>
<div class="staff-fields">
    @foreach(['branch_id'=>['Site',$sites],'department'=>['Department',$departments]] as $key=>$group)
    <label>{{ $group[0] }}<select name="{{ $key }}"><option value="">Not set</option>
    @foreach($group[1] as $value=>$label)
        <option value="{{ $value }}" @selected($key==='branch_id' && (int)auth()->user()->branch_id===(int)$value)>{{ $label }}</option>
    @endforeach
    </select></label>
    @endforeach
    <label>Designation<input name="designation" placeholder="e.g. Sales Executive" maxlength="100"></label>
    <label>Employee type<select name="employment_type">
        @foreach($types as $key=>$label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
        <option value="">Not set</option>
    </select></label>
    <label>Reporting manager<select name="reporting_manager_id"><option value="">Not assigned</option>
        @foreach($managers as $manager)
        <option value="{{ $manager->id }}">{{ $manager->name }} ({{ $roles[$manager->role] ?? $titleCase($manager->role) }})</option>
        @endforeach
    </select></label>
    <label>Status<select name="employee_status">
        @foreach(['active'=>'Active','on_leave'=>'On leave','suspended'=>'Suspended','resigned'=>'Resigned','terminated'=>'Terminated'] as $key=>$label)
        <option value="{{ $key }}">{{ $label }}</option>
        @endforeach
    </select></label>
</div></section>
<section><div><h3>Role and login</h3><small>What they can open in the CRM.</small></div>
<div class="staff-fields">
    <label>Role <b>*</b><select name="role" required>
        @foreach($roles as $key=>$label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
    </select></label>
    <label>Username<input name="username" placeholder="ahmed.raza" maxlength="50" autocomplete="off"></label>
    <label id="staffAccess" hidden>Login access<select name="status"><option value="active">Active</option><option value="inactive">Inactive</option><option value="suspended">Suspended</option></select></label>
    <div id="staffRoleHint" class="full" role="status"></div>
    <div class="staff-fields full" id="staffNew">
        <label>Password <b>*</b><input type="password" name="password" minlength="8" autocomplete="new-password" required></label>
        <label>Confirm password <b>*</b><input type="password" name="password_confirmation" minlength="8" autocomplete="new-password" required></label>
        <button type="button" class="staff-btn" id="staffReveal" aria-pressed="false">Show</button>
        <small class="full">Use at least 8 characters. Leave username blank to generate it from the name. Sign in with the official email.</small>
        <label class="full staff-mail"><input type="checkbox" name="send_login" value="1" checked> Email sign-in instructions to the employee (password excluded)</label>
    </div>
</div></section>
</div>
<footer class="modal-footer"><small class="me-auto">* Required</small>
<button type="button" class="staff-btn" id="em_reset_password_btn" style="display:none" onclick="openEmployeePasswordReset()">Reset password</button>
<button type="button" class="staff-btn" data-bs-dismiss="modal">Cancel</button>
<button class="staff-btn orange" type="submit" id="employeeModalSubmit">Create employee</button></footer>
</form></div></div>
<div class="modal fade" id="employeePasswordResetModal" tabindex="-1" aria-hidden="true">
 <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
 <form id="employeePasswordResetForm" method="POST">
 @csrf
 <div class="modal-header"><h5 class="modal-title">Reset Employee Password</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
 <div class="modal-body">
 <p id="employeePasswordResetName"></p>
 <label class="form-label" for="resetEmployeePassword">New Password</label>
 <input class="form-control mb-3" type="password" id="resetEmployeePassword" name="password" required minlength="8" autocomplete="new-password">
 <label class="form-label" for="resetEmployeePasswordConfirm">Confirm Password</label>
 <input class="form-control" type="password" id="resetEmployeePasswordConfirm" name="password_confirmation" required minlength="8" autocomplete="new-password">
 <label class="mt-2"><input type="checkbox" id="resetEmployeeShowPassword"> Show passwords</label>
 <p class="small text-muted mt-2">Minimum 8 characters. Employee will be required to change the password.</p>
 </div><div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-crm" type="submit">Save Password</button></div>
 </form></div></div>
</div>
<script>
function openEmployeePasswordReset(){
 const id=document.getElementById('em_employee_id').value;
 if(!/^\d+$/.test(id))return;
 const form=document.getElementById('employeePasswordResetForm');
 form.reset();
 const a=document.getElementById('resetEmployeePassword'),b=document.getElementById('resetEmployeePasswordConfirm');
 a.type=b.type='password'; b.setCustomValidity('');
 form.action=@json(route('employees.reset-password',['employee'=>'__ID__'])).replace('__ID__',id);
 document.getElementById('employeePasswordResetName').textContent=document.getElementById('em_name').value;
 const modal=document.getElementById('employeeModal');
 modal.addEventListener('hidden.bs.modal',()=>bootstrap.Modal.getOrCreateInstance(document.getElementById('employeePasswordResetModal')).show(),{once:true});
 bootstrap.Modal.getOrCreateInstance(modal).hide();
}
document.getElementById('resetEmployeeShowPassword').addEventListener('change',function(){
 document.getElementById('resetEmployeePassword').type=document.getElementById('resetEmployeePasswordConfirm').type=this.checked?'text':'password';
});
for(const id of ['resetEmployeePassword','resetEmployeePasswordConfirm'])document.getElementById(id).addEventListener('input',()=>{
 const a=document.getElementById('resetEmployeePassword'),b=document.getElementById('resetEmployeePasswordConfirm');b.setCustomValidity(a.value===b.value?'':'Passwords must match.');
});
document.getElementById('employeePasswordResetModal').addEventListener('hidden.bs.modal',()=>document.getElementById('employeePasswordResetForm').reset());
document.getElementById('employeeModal').addEventListener('show.bs.modal',()=>{document.getElementById('em_reset_password_btn').style.display=document.getElementById('em_employee_id').value?'':'none';});
</script>
