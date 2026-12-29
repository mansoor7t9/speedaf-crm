<script>
const staffById=id=>document.getElementById(id);
const staffForm=staffById('employeeModalForm'),staffModal=staffById('employeeModal');
const staffField=name=>staffForm.elements.namedItem(name);
const staffPass=staffField('password'),staffConfirm=staffField('password_confirmation');
function staffHint(){
    const role=staffField('role');
    const hint=staffById('staffRoleHint');
    const notes={sales_manager:'Sees assigned parcels only.',sales_head:'Sees all parcels and has access to finance and payroll.',super_admin:'Full CRM access, including employees and settings.'};
    hint.textContent='';
    if(!role.value){hint.textContent='Select a current role before saving.';return}
    const title=document.createElement('strong');
    title.textContent=role.selectedOptions[0].text+' · ';
    hint.append(title,notes[role.value]);
}
function staffPassword(show){
    staffPass.type=staffConfirm.type=show?'text':'password';
    staffById('staffReveal').textContent=show?'Hide':'Show';
    staffById('staffReveal').setAttribute('aria-pressed',String(show));
}
function staffPreview(){
    staffField('username').placeholder=staffField('name').value.toLowerCase().replace(/[^a-z0-9]+/g,'.').replace(/^\.|\.$/g,'').slice(0,50)||'ahmed.raza';
}
function staffOpen(emp={},retry=false){
    staffForm.reset();
    const edit=!!emp.id;
    staffPassword(false);
    staffConfirm.setCustomValidity('');
    staffById('employeeModalTitle').textContent=edit?'Edit employee':'Add employee';
    staffById('employeeModalSubmit').textContent=edit?'Save changes':'Create employee';
    staffById('employeeModalErrors').hidden=!retry;
    staffById('em_employee_id').value=emp.id||'';
    staffById('em_method').value=edit?'PUT':'POST';
    staffForm.action=edit?@json(route('employees.update',['employee'=>'__ID__'])).replace('__ID__',emp.id):@json(route('employees.store'));
    const code=staffById('em_code_display');
    code.value=edit?(emp.employee_code||'Assigned') : code.dataset.next;
    staffById('staffNew').hidden=edit;
    staffById('staffAccess').hidden=!edit;
    staffField('status').disabled=!edit;
    for(const el of [staffPass,staffConfirm,staffField('send_login')])el.disabled=edit;
    for(const opt of staffField('reporting_manager_id').options)opt.disabled=edit&&opt.value===String(emp.id);
    for(const key of ['name','email','mobile','joining_date','branch_id','department','designation','employment_type','reporting_manager_id','employee_status','username','role','status']){
        if(Object.hasOwn(emp,key))staffField(key).value=emp[key]??(key==='employee_status'?'active':'');
    }
    if(retry)staffField('send_login').checked=!!emp.send_login;
    staffPreview();staffHint();
    staffModal.querySelector('.modal-body').scrollTop=0;
    bootstrap.Modal.getOrCreateInstance(staffModal).show();
}
function openCreateEmployeeModal(){staffOpen()}
function openEditEmployeeModal(emp){staffOpen(emp)}
staffById('staffReveal').onclick=()=>staffPassword(staffPass.type==='password');
staffField('role').onchange=staffHint;
staffField('name').oninput=staffPreview;
for(const el of [staffPass,staffConfirm])el.oninput=()=>staffConfirm.setCustomValidity(staffPass.value===staffConfirm.value?'':'Passwords must match.');
staffModal.addEventListener('hidden.bs.modal',()=>{staffPass.value=staffConfirm.value='';staffPassword(false)});
const assignment=staffById('staffAssign');
if(assignment){
    const toggle=staffById('assignToggle');
    toggle.onclick=()=>assignment.open=!assignment.open;
    assignment.ontoggle=()=>toggle.setAttribute('aria-expanded',String(assignment.open));
}
staffById('staff').addEventListener('click',event=>{
    const button=event.target.closest('[data-action]');
    if(!button)return;
    const emp=JSON.parse(button.closest('tr').dataset.employee);
    if(button.dataset.action==='edit')return staffOpen(emp);
    const del=button.dataset.action==='delete',active=emp.status==='active';
    if(del){
        staffById('del_emp_name').textContent=emp.name;
        staffById('deleteEmployeeForm').action=@json(route('employees.destroy',['employee'=>'__ID__'])).replace('__ID__',emp.id);
    }else{
        staffById('pauseEmployeeForm').action=@json(route('employees.toggle',['employee'=>'__ID__'])).replace('__ID__',emp.id);
        const action=active?'Pause':'Resume';
        staffById('pause_title').textContent=action+' employee account';
        staffById('pause_desc').textContent=action+' login access for '+emp.name+'?';
        staffById('pause_icon').className='bi bi-'+(active?'pause':'play')+'-circle';
        staffById('pause_submit_btn').textContent=action;
    }
    bootstrap.Modal.getOrCreateInstance(staffById(del?'deleteEmployeeModal':'pauseEmployeeModal')).show();
});
document.addEventListener('DOMContentLoaded',()=>{
    const params=new URLSearchParams(location.search);
    const row=Array.from(staffById('staff').querySelectorAll('tr[data-key]')).find(el=>el.dataset.key===params.get('edit'));
    @if($errors->any() && old('_staff_form'))
        const retry={{ Illuminate\Support\Js::from(collect(session()->getOldInput())->only(['_employee_id','name','email','mobile','joining_date','branch_id','department','designation','employment_type','reporting_manager_id','employee_status','username','role','status','send_login'])->all()) }};
        retry.id=retry._employee_id;
        staffOpen(retry,true);
    @else
        if(row)staffOpen(JSON.parse(row.dataset.employee));
        else if(params.has('add'))staffOpen();
    @endif
});
</script>
