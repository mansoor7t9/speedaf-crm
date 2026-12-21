@include('orders._directory')
<div class="modal fade" id="newOrderModal" tabindex="-1" aria-labelledby="airCreateTitle">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <i class="bi bi-airplane-fill" aria-hidden="true"></i>
                <div>
                    <h2 id="airCreateTitle">New Air Order</h2>
                    <div class="air-hint">China to Pakistan · Waybill assigned on creation</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="newOrderModalErrorsWrap">
                <div class="air-columns">
                    <div>
                        <section>
                            <h3>Customer</h3>
                            <div class="air-modes">
                                <button type="button" id="no_btn_existing" onclick="setNewOrderMode('existing')" aria-pressed="true">Existing customer</button>
                                <button type="button" id="no_btn_new" onclick="setNewOrderMode('new')" aria-pressed="false">New customer</button>
                            </div>
                            <div id="no_existingSection">
                                <label for="no_customerSearch">Find customer *</label>
                                <input type="search" id="no_customerSearch" class="form-control" placeholder="Name, phone, company or account number" autocomplete="off" oninput="searchNewOrderCustomers(this.value)">
                                <div id="no_customerDropdown" style="display:none"></div>
                                <div id="no_selectedCard" style="display:none">
                                    <span id="no_selAvatar"></span>
                                    <div><b id="no_selName"></b><div id="no_selInfo"></div></div>
                                    <button type="button" aria-label="Clear customer" onclick="clearNewOrderCustomer()">&times;</button>
                                </div>
                                <label for="no_customerAccount">Account number</label>
                                <input id="no_customerAccount" class="form-control" placeholder="Filled when you select a customer" readonly>
                            </div>
                            <div id="no_newSection" style="display:none">
                                <div class="air-pair">
                                    <label>Full name *<input id="no_nc_name" class="form-control" maxlength="200" placeholder="Customer name"></label>
                                    <label>Mobile *<input id="no_nc_mobile" type="tel" class="form-control" maxlength="20" placeholder="03XX XXXXXXX"></label>
                                    <label>City<input id="no_nc_city" class="form-control" placeholder="Karachi"></label>
                                    <label>Company<input id="no_nc_company" class="form-control" placeholder="Optional"></label>
                                </div>
                            </div>
                            <label for="no_assignedTo">Assigned staff *</label>
                            <select id="no_assignedTo" class="form-select">
                                @foreach($employees ?? [] as $emp)
                                    <option value="{{ $emp->id }}" {{ $emp->id === auth()->id() ? 'selected' : '' }}>{{ $emp->name }}{{ $emp->id === auth()->id() ? ' (Me)' : '' }}</option>
                                @endforeach
                            </select>
                        </section>
                        <section>
                            <h3>Warehouse receipt</h3>
                            <label class="air-check"><input type="checkbox" id="no_markInbound" onchange="toggleNewOrderInbound()" checked> Mark as inbound now</label>
                            <div id="no_inboundFields">
                                <label for="no_inb_speedaf">Carrier tracking numbers *</label>
                                <div class="air-track">
                                    <textarea id="no_inb_speedaf" rows="2" class="form-control" placeholder="One tracking number per carton" oninput="updateAirCartons()"></textarea>
                                    <button type="button" onclick="autoNewOrderSpd()" title="Generate a tracking number">Auto</button>
                                </div>
                                <div class="air-hint" id="airCartons" aria-live="polite"></div>
                            </div>
                            <div id="airBooking" class="air-hint" hidden>Save as booked until the warehouse receives the goods.</div>
                        </section>
                    </div>
                    <div>
                        <section>
                            <h3>Shipment details</h3>
                            <label>Goods<input id="no_goods" class="form-control" placeholder="e.g. LED lights" autocomplete="off"></label>
                            <div class="air-pair">
                                <label>Customer mark<input id="no_customerReference" class="form-control" placeholder="Mark or waybill no."></label>
                                <label><span id="airDateLabel">Inbound date *</span><input type="date" id="no_orderDate" class="form-control" value="{{ now()->format('Y-m-d') }}"></label>
                                <label>Gross weight (kg) *<input type="number" step="any" id="no_grossWeight" class="form-control" placeholder="0.00" oninput="recalcNewOrderTotal()"></label>
                                <label>Chargeable weight (kg) *<input type="number" step="any" id="no_chargeableWeight" class="form-control" placeholder="0.00" oninput="recalcNewOrderTotal()"></label>
                            </div>
                        </section>
                        <section>
                            <h3>Charges <small>PKR</small></h3>
                            <div class="air-pair">
                                <label>Sell rate / kg *<input type="number" step="any" id="no_sellRate" class="form-control" placeholder="0.00" oninput="recalcNewOrderTotal()"></label>
                                <label>Cost rate / kg<input type="number" step="any" id="no_costRate" class="form-control" placeholder="0.00"></label>
                            </div>
                            <label>Additional charges<input type="number" step="any" id="no_additionalCharges" class="form-control" placeholder="0.00" oninput="recalcNewOrderTotal()"></label>
                            <div class="air-equation" id="airEquation"></div>
                        </section>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <div class="alert alert-danger d-none" role="alert" id="newOrderModalErrors"></div>
                <div class="air-total">Customer total<strong id="no_totalAmount" aria-live="polite">PKR 0.00</strong></div>
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-crm" id="no_submitBtn" onclick="submitNewOrder()">Create Order</button>
            </div>
        </div>
    </div>
</div>

<script>
// ── New Order popup ─────────────────────────────────────────────
let noMode = 'existing';

function openNewOrderModal() {
    resetNewOrderForm();
    const modal = document.getElementById('newOrderModal');
    bootstrap.Modal.getOrCreateInstance(modal).show();
    document.getElementById('newOrderModalErrorsWrap').scrollTop = 0;
}

function resetNewOrderForm() {
    document.getElementById('newOrderModalErrors').classList.add('d-none');
    document.getElementById('newOrderModalErrors').innerHTML = '';
    const staff = document.getElementById('no_assignedTo');
    staff.selectedIndex = Math.max(0, Array.from(staff.options).findIndex(opt=>opt.defaultSelected));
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
    document.getElementById('no_btn_existing').setAttribute('aria-pressed', String(mode==='existing'));
    document.getElementById('no_btn_new').setAttribute('aria-pressed', String(mode==='new'));
    if (mode === 'new') clearNewOrderCustomer();
}

function searchNewOrderCustomers(q) {
    const search = document.getElementById('no_customerSearch');
    search.dataset.customerId = '';
    document.getElementById('no_customerAccount').value = '';
    document.getElementById('no_selectedCard').style.display = 'none';
    const dd = document.getElementById('no_customerDropdown');
    dd.replaceChildren();
    const term = q.trim().toLowerCase();
    if (!term) { dd.style.display='none'; return; }
    const matches = noCustomers.filter(c => [c.name,c.mobile,c.company,c.code]
        .some(value => String(value ?? '').toLowerCase().includes(term))).slice(0,30);
    for (const customer of matches) {
        const btn = document.createElement('button');
        btn.type = 'button';
        const name = document.createElement('b');
        name.textContent = customer.name;
        const info = document.createElement('span');
        info.textContent = [customer.code,customer.mobile,customer.company].filter(Boolean).join(' · ');
        btn.append(name,info);
        btn.onclick = () => selectNewOrderCustomer(customer.id);
        dd.append(btn);
    }
    if (!matches.length) dd.textContent='No matches. Check the spelling or choose New customer.';
    dd.style.display = 'block';
}

function selectNewOrderCustomer(id) {
    const c = noCustomers.find(x => x.id === id);
    if (!c) return;
    document.getElementById('no_customerSearch').dataset.customerId = id;
    document.getElementById('no_customerSearch').value = c.name;
    document.getElementById('no_customerDropdown').style.display = 'none';
    document.getElementById('no_customerAccount').value = c.code || '';
    document.getElementById('no_selAvatar').textContent = String(c.name || '').substring(0,2).toUpperCase();
    document.getElementById('no_selName').textContent = c.name;
    document.getElementById('no_selInfo').textContent = (c.mobile||'') + (c.company ? ' - ' + c.company : '');
    document.getElementById('no_selectedCard').style.display = 'flex';
}

function clearNewOrderCustomer() {
    document.getElementById('no_customerSearch').dataset.customerId = '';
    document.getElementById('no_customerSearch').value = '';
    document.getElementById('no_customerDropdown').style.display = 'none';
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
    const weight = Number(document.getElementById('no_chargeableWeight').value);
    const rate = Number(document.getElementById('no_sellRate').value);
    const extra = Number(document.getElementById('no_additionalCharges').value);
    const money = n => n.toLocaleString('en-US', {minimumFractionDigits:2, maximumFractionDigits:2});
    document.getElementById('airEquation').textContent = weight+' kg × '+money(rate)+' + '+money(extra);
    document.getElementById('no_totalAmount').textContent = 'PKR '+money(weight*rate+extra);
}

function updateAirCartons() {
    const codes = document.getElementById('no_inb_speedaf').value.split(/[\s,;|]+/).filter(Boolean);
    document.getElementById('airCartons').textContent = codes.length ? codes.length+' tracking number'+(codes.length===1?'':'s') : 'Paste one tracking number per line.';
    return codes;
}

function toggleNewOrderInbound() {
    const checked = document.getElementById('no_markInbound').checked;
    document.getElementById('no_inboundFields').hidden = !checked;
    document.getElementById('airBooking').hidden = checked;
    document.getElementById('airDateLabel').textContent = checked?'Inbound date *':'Booking date *';
    updateAirCartons();
}

function autoNewOrderSpd() {
    const field=document.getElementById('no_inb_speedaf');
    const code='SPD-AIR-' + new Date().getFullYear() + '-' + String(Math.floor(Math.random()*9000)+1000);
    field.value = [field.value.trim(),code].filter(Boolean).join('\n');
    updateAirCartons();
}

// "10*1*13", "10x1x13", "10×1×13", "10 1 13" or "10,1,13" -> ['10','1','13'] (blank when not three numbers)
function parseCartonSize(v) {
    const n = String(v || '').replace(/,/g, '.').match(/\d+(?:\.\d+)?/g) || [];
    return n.length === 3 ? n : ['', '', ''];
}
function submitNewOrder() {
    if (document.getElementById('no_submitBtn').disabled) return;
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
    function fail(id,message) {
        errBox.textContent=message;
        errBox.classList.remove('d-none');
        document.getElementById(id).focus();
    }
    const input = id => document.getElementById(id);
    if (!input('no_assignedTo').value) return fail('no_assignedTo','Select the assigned staff member.');
    if (!input('no_orderDate').value) return fail('no_orderDate','Select an order date.');
    for (const id of ['no_grossWeight','no_chargeableWeight']) {
        if (!(Number(input(id).value)>0)) return fail(id,'Enter both weights in kg, greater than zero.');
    }
    if (!input('no_sellRate').value || Number(input('no_sellRate').value)<0) return fail('no_sellRate','Enter a valid sell rate.');
    if (Number(input('no_costRate').value)<0) return fail('no_costRate','Cost rate cannot be negative.');
    const markInbound = input('no_markInbound').checked;
    const codes = markInbound ? updateAirCartons() : [];
    if (markInbound && !codes.length) return fail('no_inb_speedaf','Enter the carrier tracking number for inbound cargo.');
    if (new Set(codes).size !== codes.length) return fail('no_inb_speedaf','Remove duplicate tracking numbers.');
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
        num_cartons: Math.max(1,codes.length),
        sell_rate: sellRate,
        cost_rate: document.getElementById('no_costRate').value || 0,
        additional_charges: document.getElementById('no_additionalCharges').value || 0,
        mark_inbound: markInbound ? '1' : '0',
        inbound_total_weight_kg: chargeableWeight,
        inbound_sell_rate: sellRate,
        inbound_cost_rate: document.getElementById('no_costRate').value || 0,
        inbound_additional_charges: document.getElementById('no_additionalCharges').value || 0,
        inbound_speedaf_tracking: codes.join('\n'),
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
            if (typeof ordersAjaxNav === 'function') ordersAjaxNav(window.location.href);
            else window.location.reload();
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

</script>
