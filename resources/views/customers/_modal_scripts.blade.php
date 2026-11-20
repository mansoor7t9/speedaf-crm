<script>
const CUSTOMER_STORE_URL = @json(route('customers.store'));
const CUSTOMER_UPDATE_URL_TEMPLATE = @json(route('customers.update', ['customer' => '__ID__']));

function resetCustomerModalForm() {
    const form = document.getElementById('customerModalForm');
    form.reset();
    document.getElementById('cm_customer_id').value = '';
    document.getElementById('customerModalErrors').classList.add('d-none');
    document.getElementById('customerModalErrors').innerHTML = '';
    document.getElementById('cm_status').checked = true;
    document.getElementById('cm_status_label').textContent = 'Active';
}

function openCreateCustomerModal() {
    resetCustomerModalForm();
    document.getElementById('customerModalTitle').textContent = 'New Customer';
    document.getElementById('customerModalSubtitle').textContent = 'Create a new customer profile';
    document.getElementById('customerModalForm').action = CUSTOMER_STORE_URL;
    document.getElementById('customerModalMethod').value = 'POST';
    document.getElementById('customerModalSubmit').textContent = 'Save Customer';
    new bootstrap.Modal(document.getElementById('customerModal')).show();
}

// Setting a <select> to a value it has no <option> for leaves it blank, and the
// required field then silently blocks the form submit (the 'Edit button does nothing'
// bug for customers imported with source=social_media etc). Keep legacy values selectable.
function setSelectValue(id, value) {
    const sel = document.getElementById(id);
    if (!sel) return;
    value = value == null ? '' : String(value);
    if (value !== '' && !Array.from(sel.options).some(o => o.value === value)) {
        const opt = new Option(value.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase()), value);
        opt.dataset.legacy = '1';
        sel.add(opt);
    }
    sel.value = value;
}

function openEditCustomerModal(cust, contractStart, contractEnd) {
    resetCustomerModalForm();
    document.getElementById('customerModalTitle').textContent = 'Edit Customer — ' + cust.name;
    document.getElementById('customerModalSubtitle').textContent = 'Update this customer\'s profile';
    document.getElementById('customerModalForm').action = CUSTOMER_UPDATE_URL_TEMPLATE.replace('__ID__', cust.id);
    document.getElementById('customerModalMethod').value = 'PUT';
    document.getElementById('cm_customer_id').value = cust.id;
    document.getElementById('customerModalSubmit').textContent = 'Update Customer';

    document.getElementById('cm_name').value = cust.name || '';
    document.getElementById('cm_name_chinese').value = cust.name_chinese || '';
    document.getElementById('cm_company_name').value = cust.company_name || '';
    document.getElementById('cm_contract_start').value = contractStart || '';
    document.getElementById('cm_contract_end').value = contractEnd || '';
    setSelectValue('cm_assigned_to', cust.assigned_to || '');
    setSelectValue('cm_service_type', cust.service_type || 'air_cargo');
    document.getElementById('cm_customer_label').value = cust.customer_label || '';
    document.getElementById('cm_customer_category').value = cust.customer_category || '';
    setSelectValue('cm_source', cust.source || 'offline');
    document.getElementById('cm_city').value = cust.city || '';
    document.getElementById('cm_mobile').value = cust.mobile || '';
    document.getElementById('cm_whatsapp').value = cust.whatsapp || '';
    document.getElementById('cm_email').value = cust.email || '';
    document.getElementById('cm_address').value = cust.address || '';
    document.getElementById('cm_notes').value = cust.notes || '';
    document.getElementById('cm_status').checked = cust.status === 'active';
    document.getElementById('cm_status_label').textContent = cust.status === 'active' ? 'Active' : 'Inactive';

    new bootstrap.Modal(document.getElementById('customerModal')).show();
}

document.getElementById('cm_status')?.addEventListener('change', function () {
    document.getElementById('cm_status_label').textContent = this.checked ? 'Active' : 'Inactive';
});

// If the form was just submitted with validation errors, reopen the modal automatically
@if($errors->any())
document.addEventListener('DOMContentLoaded', function () {
    const errors = @json($errors->all());
    const box = document.getElementById('customerModalErrors');
    box.classList.remove('d-none');
    box.innerHTML = '<strong>Please fix the following:</strong><ul class="mb-0 mt-1">' + errors.map(e => '<li>' + e + '</li>').join('') + '</ul>';

    @if(old('_customer_id'))
    document.getElementById('customerModalForm').action = CUSTOMER_UPDATE_URL_TEMPLATE.replace('__ID__', @json(old('_customer_id')));
    document.getElementById('customerModalMethod').value = 'PUT';
    document.getElementById('cm_customer_id').value = @json(old('_customer_id'));
    document.getElementById('customerModalTitle').textContent = 'Edit Customer';
    document.getElementById('customerModalSubmit').textContent = 'Update Customer';
    @else
    document.getElementById('customerModalForm').action = CUSTOMER_STORE_URL;
    document.getElementById('customerModalMethod').value = 'POST';
    document.getElementById('customerModalTitle').textContent = 'New Customer';
    document.getElementById('customerModalSubmit').textContent = 'Save Customer';
    @endif

    document.getElementById('cm_name').value = @json(old('name'));
    document.getElementById('cm_name_chinese').value = @json(old('name_chinese'));
    document.getElementById('cm_company_name').value = @json(old('company_name'));
    document.getElementById('cm_contract_start').value = @json(old('contract_start_date'));
    document.getElementById('cm_contract_end').value = @json(old('contract_end_date'));
    document.getElementById('cm_assigned_to').value = @json(old('assigned_to'));
    document.getElementById('cm_service_type').value = @json(old('service_type', 'air_cargo'));
    document.getElementById('cm_customer_label').value = @json(old('customer_label'));
    document.getElementById('cm_customer_category').value = @json(old('customer_category'));
    document.getElementById('cm_source').value = @json(old('source', 'offline'));
    document.getElementById('cm_city').value = @json(old('city'));
    document.getElementById('cm_mobile').value = @json(old('mobile'));
    document.getElementById('cm_whatsapp').value = @json(old('whatsapp'));
    document.getElementById('cm_email').value = @json(old('email'));
    document.getElementById('cm_address').value = @json(old('address'));
    document.getElementById('cm_notes').value = @json(old('notes'));
    document.getElementById('cm_status').checked = @json(old('status', 'active')) === 'active';

    new bootstrap.Modal(document.getElementById('customerModal')).show();
});
@endif
</script>
