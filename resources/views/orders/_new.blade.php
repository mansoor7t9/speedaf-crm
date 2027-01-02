@include('orders._air_rates')
@include('orders._directory')
<div class="modal fade" id="newOrderModal" tabindex="-1" aria-labelledby="airCreateTitle">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="airCreateTitle">New air order <span class="air-kind">AIR</span></h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="newOrderModalErrorsWrap">
                <div class="air-booking-layout">
                    <section class="air-booking-section">
                        <div class="air-section-heading">
                            <h3><span class="air-step">1</span> Customer</h3>
                            <div class="air-customer-actions">
                                <div class="air-modes">
                                    <button type="button" id="no_btn_existing" onclick="setNewOrderMode('existing')" aria-pressed="true">Existing customer</button>
                                    <button type="button" id="no_btn_new" onclick="setNewOrderMode('new')" aria-pressed="false">+ New customer</button>
                                </div>
                                <label class="air-check air-switch"><input type="checkbox" id="no_deferClient" aria-label="Add client information later" onchange="toggleDeferredClient()"> Add customer later</label>
                            </div>
                        </div>
                        <div class="air-customer-grid">
                            <div class="air-customer-slot">
                                <div id="no_clientHint" class="air-hint" hidden>Book and track now; assign the client from Edit order later.</div>
                                <div id="no_clientDetails">
                            <div id="no_existingSection">
                                <label for="no_customerSearch">Customer *</label>
                                <input type="search" id="no_customerSearch" class="form-control" placeholder="Name, phone, company or account number" autocomplete="off" oninput="searchNewOrderCustomers(this.value)">
                                <div id="no_customerDropdown" style="display:none"></div>
                                <div id="no_selectedCard" style="display:none">
                                    <span id="no_selAvatar"></span>
                                    <div><b id="no_selName"></b><div id="no_selInfo"></div></div>
                                    <button type="button" aria-label="Clear customer" onclick="clearNewOrderCustomer()">Change</button>
                                </div>
                                <input id="no_customerAccount" type="hidden">
                            </div>
                            <div id="no_newSection" style="display:none">
                                <div class="air-pair">
                                    <label>Full name *<input id="no_nc_name" class="form-control" maxlength="200" placeholder="Customer name"></label>
                                    <label>Mobile *<input id="no_nc_mobile" type="tel" class="form-control" maxlength="20" placeholder="03XX XXXXXXX"></label>
                                    <label>City<input id="no_nc_city" class="form-control" placeholder="Karachi"></label>
                                    <label>Company<input id="no_nc_company" class="form-control" placeholder="Optional"></label>
                                </div>
                            </div>

                                </div>
                            </div>
                            <div><label for="no_assignedTo">Sales person *</label>
                            <select id="no_assignedTo" class="form-select">
                                @foreach($employees ?? [] as $emp)
                                    <option value="{{ $emp->id }}" {{ $emp->id === auth()->id() ? 'selected' : '' }}>{{ $emp->name }}{{ $emp->id === auth()->id() ? ' (Me)' : '' }}</option>
                                @endforeach
                            </select>
                            </div>
                            <div><label>Shipping mark<input id="no_customerReference" class="form-control" maxlength="100" placeholder="e.g. HT-MUL"></label></div>
                        </div>
                        <div class="air-receiving">
                            <div><label class="air-check air-switch"><input type="checkbox" id="no_markInbound" onchange="toggleNewOrderInbound()" checked> Goods already received</label>
                            <div id="airBooking" class="air-hint" hidden>Save as booked until the warehouse receives the goods.</div></div>
                            <label class="air-date"><span id="airDateLabel">Inbound date *</span><input type="date" id="no_orderDate" class="form-control" value="{{ now()->format('Y-m-d') }}"></label>
                        </div>
                    </section>
                    <section class="air-booking-section">
                        <div class="air-section-heading">
                            <h3><span class="air-step">2</span> Shipments</h3>
                            <label class="air-check air-switch"><input type="checkbox" id="no_deferRates" aria-label="Decide cost &amp; selling rate later" onchange="AirRates.refresh()"> Rates later</label>
                        </div>
                        <div id="no_ratesHint" class="air-hint" hidden>Save shipment weights and tracking now. Finalize rates before invoicing.</div>
                        <div id="newRates" class="freight-list"></div>
                        <button type="button" class="freight-add" id="addNewRate">+ Add shipment</button>
                        <div class="air-order-tracking" id="airOrderTracking">
                            <div class="air-tracking-head"><label for="no_orderCarrier">3PL tracking <span id="airTrackingCount"></span></label><button type="button" class="auto-code" id="no_autoCarrier">Auto</button></div>
                            <textarea id="no_orderCarrier" class="form-control" rows="2" placeholder="One per carton, commas or new lines" autocomplete="off" oninput="updateOrderCarrierCount()"></textarea>
                        </div>
                        <details id="airExtraCharges" class="air-extra">
                            <summary>Extra charges</summary>
                            <div class="air-pair">
                                <label>Amount (Rs)<input type="number" min="0" step="0.01" id="no_additionalCharges" class="form-control" placeholder="0" oninput="recalcNewOrderTotal()"></label>
                                <label>Reason<input id="no_reason" class="form-control" maxlength="200" placeholder="e.g. packing, local delivery"></label>
                            </div>
                        </details>
                    </section>
                </div>
            </div>
            <div class="modal-footer">
                <div class="alert alert-danger d-none" role="alert" id="newOrderModalErrors"></div>
                <div class="air-total">Customer pays<strong id="no_totalAmount" aria-live="polite">PKR 0.00</strong></div>
                <div class="air-footer-stats" id="airEquation" aria-live="polite"><span id="airTotalKg"></span><span id="airShipmentCount"></span><span id="airTotalProfit" class="air-profit"></span></div>
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-crm" id="no_submitBtn" onclick="submitNewOrder()">Create Order</button>
            </div>
        </div>
    </div>
</div>

<script>
// ── New Order popup ─────────────────────────────────────────────
let noMode = 'existing';
AirRates.setup();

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
    document.getElementById('no_deferClient').checked = false;
    document.getElementById('no_deferRates').checked = false;
    toggleDeferredClient();
    setNewOrderMode('existing');
    clearNewOrderCustomer();
    document.getElementById('no_nc_name').value = '';
    document.getElementById('no_nc_mobile').value = '';
    document.getElementById('no_nc_city').value = '';
    document.getElementById('no_nc_company').value = '';
    document.getElementById('no_customerReference').value = '';
    document.getElementById('no_orderDate').value = '{{ now()->format("Y-m-d") }}';
    document.getElementById('no_reason').value = '';
    document.getElementById('airExtraCharges').open = false;
    document.getElementById('no_orderCarrier').value='';
    updateOrderCarrierCount();
    AirRates.reset();
    document.getElementById('no_additionalCharges').value = '';
    recalcNewOrderTotal();
    document.getElementById('no_markInbound').checked = true;
    paintAirFields();
    toggleNewOrderInbound();
    const btn = document.getElementById('no_submitBtn');
    btn.disabled = false;
    btn.innerHTML = '<i class="bi bi-check-circle-fill me-2"></i>Create Order';
}

function toggleDeferredClient() {
    const defer = document.getElementById('no_deferClient').checked;
    document.getElementById('no_clientDetails').hidden = defer;
    document.getElementById('no_clientHint').hidden = !defer;
    for(const key of ['no_btn_existing','no_btn_new']) document.getElementById(key).disabled=defer;
    if (defer) document.getElementById('no_customerDropdown').style.display = 'none';
}

function setNewOrderMode(mode) {
    noMode = mode;
    document.getElementById('no_existingSection').style.display = mode === 'existing' ? 'block' : 'none';
    document.getElementById('no_newSection').style.display      = mode === 'new'      ? 'block' : 'none';
    document.getElementById('no_btn_existing').setAttribute('aria-pressed', String(mode==='existing'));
    document.getElementById('no_btn_new').setAttribute('aria-pressed', String(mode==='new'));
    if (mode === 'new') clearNewOrderCustomer();
}

async function searchNewOrderCustomers(q) {
    const search = document.getElementById('no_customerSearch');
    search.dataset.customerId = '';
    document.getElementById('no_customerAccount').value = '';
    document.getElementById('no_selectedCard').style.display = 'none';
    paintAirFields();
    const dd = document.getElementById('no_customerDropdown');
    dd.replaceChildren();
    const term = q.trim().toLowerCase();
    if (!term) { dd.style.display='none'; return; }
    dd.innerHTML='<div role="status"><div class="crm-skeleton" aria-hidden="true"><i></i><i></i><i></i></div>Loading customers…</div>';dd.style.display='block';
    try{await loadOrderDirectory()}catch{
        if(search.value===q)dd.textContent='Could not load customers. Type again to retry.';
        return;
    }
    if(search.value!==q || search.dataset.customerId || noMode!=='existing' || document.getElementById('no_deferClient').checked)return;
    dd.replaceChildren();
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
    document.getElementById('no_selInfo').textContent = [c.company,c.code ? 'Acc '+c.code : '',c.mobile].filter(Boolean).join(' · ');
    document.getElementById('no_selectedCard').style.display = 'flex';
    paintAirFields();
}

function clearNewOrderCustomer() {
    document.getElementById('no_customerSearch').dataset.customerId = '';
    document.getElementById('no_customerSearch').value = '';
    document.getElementById('no_customerDropdown').style.display = 'none';
    document.getElementById('no_customerAccount').value = '';
    document.getElementById('no_selectedCard').style.display = 'none';
    paintAirFields();
}

document.addEventListener('click', e => {
    if (!e.target.closest('#no_customerSearch') && !e.target.closest('#no_customerDropdown')) {
        const dd = document.getElementById('no_customerDropdown');
        if (dd) dd.style.display = 'none';
    }
});

function recalcNewOrderTotal() {
    paintAirFields();
    const totals=AirRates.totals();
    const pending = document.getElementById('no_deferRates').checked;
    document.getElementById('no_ratesHint').hidden = !pending;
    document.getElementById('airTotalKg').textContent=AirRates.money(totals.kg)+' kg';
    const count=AirRates.lines().length;
    document.getElementById('airShipmentCount').textContent=count+' shipment'+(count===1?'':'s');
    const profit=document.getElementById('airTotalProfit');
    profit.textContent=pending?'Rates pending':'Profit PKR '+AirRates.money(totals.profit);
    profit.classList.toggle('is-loss',!pending&&totals.profit<0);
    profit.classList.toggle('is-pending',pending);
    document.getElementById('no_totalAmount').textContent=pending?'Pending':'PKR '+AirRates.money(totals.bill);
}

function paintAirFields() {
    document.querySelectorAll('#newOrderModal :is(.form-control,.form-select)').forEach(el=>{
        el.classList.toggle('has-value', Boolean(el.value.trim()));
    });
}
const createAirModal=document.getElementById('newOrderModal');
for(const event of ['input','change']) createAirModal.addEventListener(event,paintAirFields);
function orderCarrierCodes() {
    return document.getElementById('no_orderCarrier').value.toUpperCase().split(/[\s,;|]+/).filter(Boolean);
}
function updateOrderCarrierCount() {
    const count=orderCarrierCodes().length;
    document.getElementById('airTrackingCount').textContent=count?' · '+count+' number'+(count===1?'':'s'):' · all shipments';
}
document.getElementById('no_autoCarrier').onclick=()=>{
    const carrier=document.getElementById('no_orderCarrier');
    const code='SPD-AIR-'+new Date().getFullYear()+'-'+String(Math.floor(Math.random()*9000)+1000);
    carrier.value=[carrier.value.trim(),code].filter(Boolean).join(', ');
    updateOrderCarrierCount();
    paintAirFields();
};
function toggleNewOrderInbound() {
    const checked = document.getElementById('no_markInbound').checked;
    document.getElementById('airBooking').hidden = checked;
    document.getElementById('airDateLabel').textContent = checked?'Inbound date *':'Booking date *';
    createAirModal.classList.toggle('booking-only',!checked);
    document.getElementById('airOrderTracking').hidden=!checked;
    document.getElementById('no_orderCarrier').disabled=!checked;
}

function submitNewOrder() {
    if (document.getElementById('no_submitBtn').disabled) return;
    const errBox = document.getElementById('newOrderModalErrors');
    errBox.classList.add('d-none'); errBox.innerHTML = '';

    const deferClient = document.getElementById('no_deferClient').checked;
    const deferRates = document.getElementById('no_deferRates').checked;
    const customerId = deferClient?'':(document.getElementById('no_customerSearch').dataset.customerId || '');
    if (!deferClient && noMode === 'existing' && !customerId) {
        errBox.textContent = 'Please select a customer!'; errBox.classList.remove('d-none'); return;
    }
    if (!deferClient && noMode === 'new') {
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
    if(!AirRates.valid())return;
    if(!input('no_additionalCharges').validity.valid){input('airExtraCharges').open=true;input('no_additionalCharges').reportValidity();return;}
    const markInbound = input('no_markInbound').checked;
    const lines=AirRates.lines().map(line=>deferRates?{...line,sell:0,cost:0}:line);
    const codes=markInbound?orderCarrierCodes():[];
    if(markInbound && (!codes.length || new Set(codes).size!==codes.length || codes.some(c=>c.length>50))){
        errBox.textContent='Enter unique 3PL tracking numbers, up to 50 characters each.';
        errBox.classList.remove('d-none');
        return;
    }
    const totals=AirRates.totals();
    const grossWeight=totals.gross,chargeableWeight=totals.kg,sellRate=lines[0].sell;

    const payload = {
        lines,
        shipment_type: 'air',
        origin_city: 'China',
        destination_city: 'Pakistan',
        assigned_to: document.getElementById('no_assignedTo').value,
        defer_client: deferClient ? '1' : '0',
        defer_rates: deferRates ? '1' : '0',
        is_new_customer: !deferClient && noMode === 'new' ? '1' : '0',
        customer_id: customerId,
        customer_reference: document.getElementById('no_customerReference').value || '',
        order_date: document.getElementById('no_orderDate').value || '',
        cargo_description: lines.map(l=>l.name).filter(Boolean).join(', ').slice(0,200),
        gross_weight_kg: grossWeight,
        chargeable_weight_kg: chargeableWeight,
        num_cartons: lines.reduce((sum,l)=>sum+Number(l.cartons||1),0),
        additional_charges_note: input('no_reason').value.trim(),
        sell_rate: sellRate,
        cost_rate: lines[0].cost,
        additional_charges: document.getElementById('no_additionalCharges').value || 0,
        mark_inbound: markInbound ? '1' : '0',
        inbound_total_weight_kg: chargeableWeight,
        inbound_sell_rate: sellRate,
        inbound_cost_rate: lines[0].cost,
        inbound_additional_charges: document.getElementById('no_additionalCharges').value || 0,
        inbound_speedaf_tracking: codes.join('\n'),
    };
    if (!deferClient && noMode === 'new') {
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

    @if(!empty($phoneAir))
    savePhoneAir(payload,btn,errBox);
    return;
    @endif
    $.ajax({
        url: '{{ route("orders.store") }}',
        method: 'POST',
        data: payload,
        dataType: 'json',
        success: function (res) {
            bootstrap.Modal.getInstance(document.getElementById('newOrderModal'))?.hide();
            if (typeof ordersAjaxNav === 'function') ordersAjaxNav(window.cpSheetUrl());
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
