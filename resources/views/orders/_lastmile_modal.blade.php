{{-- Last Mile popup (air): TCS consignment OR Self Pickup (straight to Delivered).
     Include once per page, then call LastMile.open(orderLabel, submitFn) / LastMile.openDelivered(orderLabel, submitFn).
     submitFn(status, extraData) does the actual PATCH /orders/{id}/status. --}}
<div class="modal fade" id="lastMileModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:420px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header border-0 px-4 pt-4 pb-2" style="background:rgba(139,92,246,.05);border-radius:16px 16px 0 0;">
                <h6 class="modal-title fw-700" id="lmTitle">Last Mile</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4 py-3">
                <div class="p-2 px-3 rounded-3 mb-3" style="background:rgba(139,92,246,.06);border:1px solid rgba(139,92,246,.2);font-size:.82rem;font-weight:600;" id="lmOrderInfo"></div>

                <div class="btn-group w-100 mb-3" role="group" id="lmModeBtns">
                    <input type="radio" class="btn-check" name="lmMode" id="lmModeTcs" value="tcs" autocomplete="off" checked>
                    <label class="btn btn-outline-secondary btn-sm fw-600" for="lmModeTcs"><i class="bi bi-truck me-1"></i>TCS</label>
                    <input type="radio" class="btn-check" name="lmMode" id="lmModeSelf" value="self" autocomplete="off">
                    <label class="btn btn-outline-secondary btn-sm fw-600" for="lmModeSelf"><i class="bi bi-person-check me-1"></i>Self Pickup</label>
                </div>

                <div id="lmTcsBox">
                    <label class="form-label fw-600" style="font-size:.82rem;">TCS Consignment Number *</label>
                    <input type="text" id="lmTcsNumber" class="form-control" placeholder="TCS consignment number" autocomplete="off">
                    <div style="font-size:.72rem;color:#64748b;margin-top:6px;">Is number se CRM khud TCS ki website par track karega aur TCS ke delivered karte hi Delivered mark kar dega.</div>
                </div>

                <div id="lmSelfBox" style="display:none;">
                    <label class="form-label fw-600" style="font-size:.82rem;" id="lmNameLabel">Receiver Name *</label>
                    <input type="text" id="lmName" class="form-control form-control-sm mb-2" placeholder="Jis ne parcel receive kiya" autocomplete="off">
                    <label class="form-label fw-600" style="font-size:.82rem;" id="lmPhoneLabel">Receiver Number *</label>
                    <input type="text" id="lmPhone" class="form-control form-control-sm mb-2" placeholder="03xx xxxxxxx" autocomplete="off">
                    <label style="font-size:.72rem;color:#94a3b8;display:block;margin-bottom:2px;">Delivery Date</label>
                    <input type="date" id="lmDate" class="form-control form-control-sm" value="{{ now()->format('Y-m-d') }}">
                    <div style="font-size:.72rem;color:#64748b;margin-top:6px;" id="lmSelfHint">Parcel seedha Delivered ho jayega. Last Mile status nahi lagega.</div>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-sm fw-600" id="lmSubmit" style="background:#8b5cf6;color:#fff;"><i class="bi bi-truck me-1"></i><span id="lmSubmitText">Dispatch via TCS</span></button>
            </div>
        </div>
    </div>
</div>

<script>
window.LastMile = (function () {
    let submitFn = null, deliverOnly = false;
    const $ = id => document.getElementById(id);
    const mode = () => (document.querySelector('input[name="lmMode"]:checked') || {}).value || 'tcs';

    function paint() {
        const self = deliverOnly || mode() === 'self';
        $('lmTcsBox').style.display  = self ? 'none' : '';
        $('lmSelfBox').style.display = self ? '' : 'none';
        $('lmSubmitText').textContent = deliverOnly ? 'Mark as Delivered' : (self ? 'Mark Delivered' : 'Dispatch via TCS');
        $('lmSubmit').style.background = self ? '#10b981' : '#8b5cf6';
        $('lmPhoneLabel').textContent = deliverOnly ? 'Receiver Number (optional)' : 'Receiver Number *';
        $('lmSelfHint').style.display = deliverOnly ? 'none' : '';
    }
    function show(label, fn, only) {
        submitFn = fn; deliverOnly = only;
        $('lmOrderInfo').textContent = label || '';
        $('lmTitle').textContent = only ? 'Confirm Delivery' : 'Last Mile';
        $('lmModeBtns').style.display = only ? 'none' : '';
        ['lmTcsNumber','lmName','lmPhone'].forEach(i => { $(i).value = ''; $(i).style.borderColor = ''; });
        $('lmModeTcs').checked = true;
        paint();
        new bootstrap.Modal($('lastMileModal')).show();
    }
    function bad(el) { el.style.borderColor = '#ef4444'; el.focus(); }

    document.addEventListener('change', e => { if (e.target.name === 'lmMode') paint(); });
    document.addEventListener('click', e => {
        if (!e.target.closest('#lmSubmit')) return;
        const self = deliverOnly || mode() === 'self';
        let status, extra;
        if (!self) {
            const cn = $('lmTcsNumber').value.trim();
            if (!cn) return bad($('lmTcsNumber'));
            status = 'departed_for_tcs';
            extra = { tcs_tracking_number: cn, local_courier: 'TCS', notes: 'TCS consignment: ' + cn };
        } else {
            const name = $('lmName').value.trim(), phone = $('lmPhone').value.trim(), date = $('lmDate').value;
            if (!name) return bad($('lmName'));
            if (!deliverOnly && !phone) return bad($('lmPhone'));
            status = 'delivered';
            extra = { received_name: name, received_number: phone, delivery_date: date, self_received: deliverOnly ? 0 : 1 };
        }
        bootstrap.Modal.getInstance($('lastMileModal'))?.hide();
        if (submitFn) submitFn(status, extra);
    });

    return {
        open: (label, fn) => show(label, fn, false),
        openDelivered: (label, fn) => show(label, fn, true),
    };
})();
</script>
