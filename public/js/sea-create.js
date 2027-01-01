(() => {
    const get = id => document.getElementById('sm_'+id);
    const form = document.getElementById('smForm');
    const fields = form.elements;
    const error = get('error');
    const search = get('search'), dropdown = get('customerDropdown');
    const rows = get('items');
    const number = n => n.toLocaleString('en-US',{maximumFractionDigits:3});
    const money = n => 'PKR '+n.toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
    let next = 0;

    function mode(value) {
        const creating = value === 'new';
        fields.is_new_customer.value = creating ? '1' : '0';
        fields.customer_id.disabled = creating;
        for (const button of form.querySelectorAll('[data-mode]')) {
            button.setAttribute('aria-pressed',String(button.dataset.mode===value));
        }
        for (const name of ['new','existing']) {
            get(name).disabled = get(name).hidden = name !== value;
        }
        error.hidden=true;
        dropdown.hidden=true;
    }
    form.querySelectorAll('[data-mode]').forEach(btn=>btn.onclick=()=>mode(btn.dataset.mode));
    function choose(customer) {
        fields.customer_id.value=customer?.id ?? '';
        get('code').value=customer?.code ?? '';
        get('selectedCard').hidden=!customer;
        get('name').textContent=customer?.name ?? '';
        get('selInfo').textContent=[customer?.mobile,customer?.company].filter(Boolean).join(' · ');
        dropdown.hidden=true;
        if(customer) search.value=customer.name;
    }
    get('clear').onclick=()=>{choose(null); search.value=''; search.focus()};
    search.oninput=async()=>{
        choose(null);
        const query=search.value.trim().toLowerCase();
        if(!query)return;
        dropdown.replaceChildren();
        dropdown.innerHTML='<div role="status"><div class="crm-skeleton" aria-hidden="true"><i></i><i></i><i></i></div>Loading customers…</div>';dropdown.hidden=false;
        try{await loadOrderDirectory()}catch{
            if(search.value.trim().toLowerCase()===query)dropdown.textContent='Could not load customers. Type again to retry.';
            return;
        }
        if(search.value.trim().toLowerCase()!==query || fields.customer_id.value || fields.is_new_customer.value==='1')return;
        dropdown.replaceChildren();
        for (const c of noCustomers) {
            if(![c.name,c.mobile,c.company,c.code].some(v=>String(v??'').toLowerCase().includes(query)))continue;
            const btn=document.createElement('button'), info=document.createElement('span');
            btn.type='button';
            btn.textContent=c.name;
            info.textContent=[c.code,c.company,c.mobile].filter(Boolean).join(' · ');
            btn.append(info);
            btn.onclick=()=>choose(c);
            dropdown.append(btn);
            if(dropdown.childElementCount===30)break;
        }
        if(!dropdown.childElementCount) dropdown.textContent='No matches. Try a phone number or choose New customer.';
        dropdown.hidden=false;
    };
    document.addEventListener('click',e=>{
        if(e.target!==search && !dropdown.contains(e.target)) dropdown.hidden=true;
    });
    search.onkeydown=e=>{
        if(e.key==='Enter'){e.preventDefault();if(!dropdown.hidden)dropdown.querySelector('button')?.focus()}
    };

    function entries(){
        return [...rows.children].map(row=>{
            const item={};
            row.querySelectorAll('input').forEach(input=>item[input.dataset.key]=input.value.trim());
            return item;
        });
    }
    const real = item => item.product_name || item.china_tracking_number;
    function totals(){
        const items=entries().filter(real);
        const sum=key=>Math.round(items.reduce((n,item)=>n+Number(item[key]),0)*1000)/1000;
        const kg=sum('weight_each'),cbm=sum('cbm_each'),pieces=sum('quantity');
        const rate=Number(fields.charge_rate.value),cost=Number(fields.cost_rate.value);
        const unit=fields.charge_unit.value;
        const basis={kg,cbm,piece:pieces||1,all_in:1}[unit];
        const label={kg:'kg',cbm:'CBM',piece:'pcs',all_in:'flat charge'}[unit];
        get('count').textContent=items.filter(i=>i.china_tracking_number).length+' tracking numbers';
        get('summary').textContent=number(sum('cartons'))+' cartons · '+number(kg)+' kg · '+number(cbm)+' CBM';
        get('profit').value=money((rate-cost)*basis);
        get('profit').classList.toggle('text-danger',rate<cost && basis>0);
        get('basis').textContent=basis ? number(basis)+' '+label+' × '+money(rate) : 'Enter '+label+' above to calculate billing.';
        get('totalAmount').textContent=money(rate*basis);
    }
    function addRow(focus) {
        const row=get('template').content.firstElementChild.cloneNode(true);
        const idx=next++;
        row.querySelectorAll('input').forEach(input=>input.name='items['+idx+']['+input.dataset.key+']');
        const tracking=row.querySelector('[data-key=china_tracking_number]');
        tracking.onkeydown=e=>{
            if(e.key==='Enter'){
                e.preventDefault();
                if(tracking.value.trim())addRow(true);
            }
        };
        row.querySelector('button').onclick=()=>{
            row.remove();
            if(!rows.childElementCount)addRow(false);
            totals();
        };
        rows.append(row);
        totals();
        if(focus)tracking.focus();
    }
    get('add').onclick=()=>addRow(true);
    form.oninput=totals;
    form.onchange=totals;
    form.addEventListener('invalid',e=>{
        const details=e.target.closest('details');
        if(details)details.open=true;
    },true);
    function fail(msg) {
        error.textContent=msg;
        error.hidden=false;
    }
    form.onsubmit=async e=>{
        e.preventDefault();
        const submit=get('submit');
        if(submit.disabled)return;
        error.hidden=true;
        if(!fields.customer_id.disabled && !fields.customer_id.value){
            search.focus(); return fail('Select an existing customer or choose New customer.');
        }
        const items=entries();
        if(items.some(i=>!real(i) && (i.mark || i.weight_each || i.cbm_each || i.quantity!=='1' || i.cartons!=='1'))){
            return fail('Add goods or a tracking number to each filled row.');
        }
        if(!items.some(real) && !fields.cargo_description.value.trim())return fail('Enter goods, a tracking number or a cargo description.');
        const codes=items.map(i=>i.china_tracking_number).filter(Boolean);
        if(new Set(codes).size!==codes.length)return fail('Remove duplicate tracking numbers.');
        const data=new FormData(form);
        submit.disabled=true;
        submit.textContent='Creating…';
        try{
            const response=await fetch(form.action,{method:'POST',body:data,headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'}});
            const result=await response.json();
            if(!response.ok || !result.created){
                fail(response.status===422 ? Object.values(result.errors||{}).flat().join(' ') || result.message :
                    'Could not confirm creation. Check Sea Orders before retrying.');
            }else{
                if(typeof window.seaAjaxNav==='function'){
                    submit.disabled=false;
                    submit.textContent='Create Sea Order';
                    bootstrap.Modal.getInstance(document.getElementById('newSeaOrderModal'))?.hide();
                    window.seaAjaxNav(window.cpSheetUrl());
                }else location.assign(result.redirect);
                return;
            }
        }catch{
            fail('Connection interrupted. Check Sea Orders before retrying.');
        }
        submit.disabled=false;
        submit.textContent='Create Sea Order';
    };
    function reset(){
        if(get('submit').disabled)return;
        form.reset();
        form.querySelectorAll('details').forEach(el=>el.open=false);
        mode('existing');
        choose(null);
        rows.replaceChildren();
        next=0;
        addRow(false);
    }
    document.getElementById('newSeaOrderModal').addEventListener('hidden.bs.modal',reset);
    reset();
})();
