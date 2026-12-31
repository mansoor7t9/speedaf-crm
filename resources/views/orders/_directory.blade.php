<script>
let noCustomers = [];
let airDirectoryRequest = null;
let airDirectoryReady = false;
// Load only when the user opens a dialog. Share one request between dialogs.
function loadAirCustomerDirectory() {
    if (airDirectoryReady) return Promise.resolve(noCustomers);
    if (airDirectoryRequest) return airDirectoryRequest;
    airDirectoryRequest = fetch(@json(route('orders.customer-directory')), {
        headers: {'Accept':'application/json'}, credentials:'same-origin'
    }).then(response => {
        if (!response.ok || response.redirected) throw Error('Customer directory unavailable');
        return response.json();
    }).then(rows => {
        if (!Array.isArray(rows)) throw Error('Invalid customer directory');
        noCustomers = rows;
        const select = document.getElementById('ea_customer');
        if (select) {
            const selected = select.value;
            const fragment = document.createDocumentFragment();
            for (const c of rows) {
                const label = [c.name, c.company, c.mobile ? '('+c.mobile+')' : ''].filter(Boolean).join(' · ');
                fragment.append(new Option(label, String(c.id)));
            }
            // Keep the current order's customer even if it is no longer active.
            const existing = select.selectedOptions[0];
            if (selected && !rows.some(c => String(c.id) === selected) && existing) {
                fragment.append(existing.cloneNode(true));
            }
            select.replaceChildren(fragment);
            if (selected) select.value = selected;
        }
        airDirectoryReady = true;
        return rows;
    }).finally(() => { airDirectoryRequest = null; });
    return airDirectoryRequest;
}
</script>
