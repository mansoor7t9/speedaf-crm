<script>
const EMPLOYEE_STORE_URL = @json(route('employees.store'));
const EMPLOYEE_UPDATE_URL_TEMPLATE = @json(route('employees.update', ['employee' => '__ID__']));
const EMPLOYEE_DELETE_URL_TEMPLATE = @json(route('employees.destroy', ['employee' => '__ID__']));
const EMPLOYEE_TOGGLE_URL_TEMPLATE = @json(route('employees.toggle', ['employee' => '__ID__']));

function resetEmployeeModalForm() {
    const form = document.getElementById('employeeModalForm');
    form.reset();
    document.getElementById('em_employee_id').value = '';
    document.getElementById('employeeModalErrors').classList.add('d-none');
    document.getElementById('employeeModalErrors').innerHTML = '';
    document.getElementById('em_status').checked = true;
    document.getElementById('em_status_label').textContent = 'Active';
}

function openCreateEmployeeModal() {
    resetEmployeeModalForm();
    document.getElementById('employeeModalTitle').textContent = 'Add Employee';
    document.getElementById('employeeModalSubtitle').textContent = 'Create a new employee account';
    document.getElementById('employeeModalForm').action = EMPLOYEE_STORE_URL;
    document.getElementById('em_method').value = 'POST';
    document.getElementById('employeeModalSubmit').textContent = 'Create Employee';
    document.getElementById('em_code_display').value = '';
    document.getElementById('em_code_display').placeholder = 'Auto-generated (92xxxxx)';

    document.getElementById('em_password').required = true;
    document.getElementById('em_password_confirmation').required = true;
    document.getElementById('em_password_wrap').style.display = '';
    document.getElementById('em_password_confirm_wrap').style.display = '';
    document.getElementById('em_activation_wrap').style.display = 'none';

    new bootstrap.Modal(document.getElementById('employeeModal')).show();
}

function openEditEmployeeModal(emp) {
    resetEmployeeModalForm();
    document.getElementById('employeeModalTitle').textContent = 'Edit Employee — ' + emp.name;
    document.getElementById('employeeModalSubtitle').textContent = 'Update this employee\'s profile';
    document.getElementById('employeeModalForm').action = EMPLOYEE_UPDATE_URL_TEMPLATE.replace('__ID__', emp.id);
    document.getElementById('em_method').value = 'PUT';
    document.getElementById('em_employee_id').value = emp.id;
    document.getElementById('employeeModalSubmit').textContent = 'Update Employee';
    document.getElementById('em_code_display').value = emp.employee_code || '';
    document.getElementById('em_code_display').placeholder = '';

    document.getElementById('em_password').required = false;
    document.getElementById('em_password_confirmation').required = false;
    document.getElementById('em_password_wrap').style.display = 'none';
    document.getElementById('em_password_confirm_wrap').style.display = 'none';
    document.getElementById('em_activation_wrap').style.display = '';

    document.getElementById('em_name').value = emp.name || '';
    document.getElementById('em_email').value = emp.email || '';
    document.getElementById('em_mobile').value = emp.mobile || '';
    document.getElementById('em_branch_id').value = emp.branch_id || '';
    document.getElementById('em_department').value = emp.department || '';
    document.getElementById('em_employment_type').value = emp.employment_type || 'full_time';
    document.getElementById('em_designation').value = emp.designation || '';
    document.getElementById('em_reporting_manager_id').value = emp.reporting_manager_id || '';
    document.getElementById('em_employee_status').value = emp.employee_status || 'active';
    document.getElementById('em_role').value = emp.role || 'sales_executive';
    document.getElementById('em_username').value = emp.username || '';
    document.getElementById('em_status').checked = emp.status === 'active';
    document.getElementById('em_status_label').textContent = emp.status === 'active' ? 'Active' : 'Inactive';

    new bootstrap.Modal(document.getElementById('employeeModal')).show();
}

document.getElementById('em_status')?.addEventListener('change', function () {
    document.getElementById('em_status_label').textContent = this.checked ? 'Active' : 'Inactive';
});

function openDeleteConfirm(id, name) {
    document.getElementById('del_emp_name').textContent = name;
    document.getElementById('deleteEmployeeForm').action = EMPLOYEE_DELETE_URL_TEMPLATE.replace('__ID__', id);
    new bootstrap.Modal(document.getElementById('deleteEmployeeModal')).show();
}

function openPauseConfirm(id, name, isActive) {
    document.getElementById('pause_emp_name').textContent = name;
    document.getElementById('pauseEmployeeForm').action = EMPLOYEE_TOGGLE_URL_TEMPLATE.replace('__ID__', id);
    if (isActive) {
        document.getElementById('pause_title').textContent = 'Pause Employee Account';
        document.getElementById('pause_desc').innerHTML = 'Are you sure you want to pause <strong id="pause_emp_name">' + name + '</strong>\'s account? They will be temporarily unable to log in until resumed.';
        document.getElementById('pause_icon').className = 'bi bi-pause-circle';
        document.getElementById('pause_submit_btn').textContent = 'Pause';
    } else {
        document.getElementById('pause_title').textContent = 'Resume Employee Account';
        document.getElementById('pause_desc').innerHTML = 'Are you sure you want to resume <strong id="pause_emp_name">' + name + '</strong>\'s account? They will be able to log in again.';
        document.getElementById('pause_icon').className = 'bi bi-play-circle';
        document.getElementById('pause_submit_btn').textContent = 'Resume';
    }
    new bootstrap.Modal(document.getElementById('pauseEmployeeModal')).show();
}

// If the form was just submitted with validation errors, reopen the modal automatically
@if($errors->any())
document.addEventListener('DOMContentLoaded', function () {
    const errors = @json($errors->all());
    const box = document.getElementById('employeeModalErrors');
    box.classList.remove('d-none');
    box.innerHTML = '<strong>Please fix the following:</strong><ul class="mb-0 mt-1">' + errors.map(e => '<li>' + e + '</li>').join('') + '</ul>';

    @if(old('_employee_id'))
    document.getElementById('employeeModalForm').action = EMPLOYEE_UPDATE_URL_TEMPLATE.replace('__ID__', @json(old('_employee_id')));
    document.getElementById('em_method').value = 'PUT';
    document.getElementById('em_employee_id').value = @json(old('_employee_id'));
    document.getElementById('employeeModalTitle').textContent = 'Edit Employee';
    document.getElementById('employeeModalSubmit').textContent = 'Update Employee';
    document.getElementById('em_password').required = false;
    document.getElementById('em_password_confirmation').required = false;
    document.getElementById('em_password_wrap').style.display = 'none';
    document.getElementById('em_password_confirm_wrap').style.display = 'none';
    document.getElementById('em_activation_wrap').style.display = '';
    @else
    document.getElementById('employeeModalForm').action = EMPLOYEE_STORE_URL;
    document.getElementById('em_method').value = 'POST';
    document.getElementById('employeeModalTitle').textContent = 'Add Employee';
    document.getElementById('employeeModalSubmit').textContent = 'Create Employee';
    @endif

    document.getElementById('em_name').value = @json(old('name'));
    document.getElementById('em_email').value = @json(old('email'));
    document.getElementById('em_mobile').value = @json(old('mobile'));
    document.getElementById('em_branch_id').value = @json(old('branch_id'));
    document.getElementById('em_department').value = @json(old('department'));
    document.getElementById('em_employment_type').value = @json(old('employment_type', 'full_time'));
    document.getElementById('em_designation').value = @json(old('designation'));
    document.getElementById('em_reporting_manager_id').value = @json(old('reporting_manager_id'));
    document.getElementById('em_employee_status').value = @json(old('employee_status', 'active'));
    document.getElementById('em_role').value = @json(old('role', 'sales_executive'));
    document.getElementById('em_username').value = @json(old('username'));
    document.getElementById('em_status').checked = @json(old('status', 'active')) === 'active';

    new bootstrap.Modal(document.getElementById('employeeModal')).show();
});
@endif
</script>
