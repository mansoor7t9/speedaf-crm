(() => {
    const id=s=>document.getElementById(s);
    const money=n=>n.toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
    const cents=v=>Math.round((Number(v)||0)*100);
    function summary(lines,extra){
        let kg=0,gross=0,sale=0,cost=0;
        for(const row of lines){
            const w=cents(row.kg);
            kg+=w;
            gross+=cents(row.gross||row.kg);
            const units=row.mode==='all_in'?100:row.mode==='piece'?100*Number(row.pieces):w;
            sale+=Math.floor((units*cents(row.sell)+50)/100);
            cost+=Math.floor((w*cents(row.cost)+50)/100);
        }
        return {kg:kg/100,gross:gross/100,bill:(sale+cents(extra))/100,cost:cost/100,profit:(sale-cost)/100};
    }
    function editor(container,refresh){
        const creating=container.id==='newRates';
        const field=(row,key)=>row.querySelector('[data-rate="'+key+'"]');
        const data=row=>{
            const line={mode:row.dataset.mode};
            for(const input of row.querySelectorAll('[data-rate]')){
                line[input.dataset.rate]=input.disabled?'':input.value.trim();
            }
            line.gross=line.gross||line.kg;
            return line;
        };
        function compute(row){
            const mode=row.dataset.mode;
            if(creating){
                const pending=id('no_deferRates')?.checked;
                for(const key of ['sell','cost']) {const input=field(row,key);input.disabled=!!pending;input.required=!pending;}
            }
            const pieces=field(row,'pieces'),size=field(row,'size'),kg=field(row,'kg'),gross=field(row,'gross');
            for(const button of row.querySelectorAll('[data-mode]')){
                button.setAttribute('aria-pressed',String(button.dataset.mode===mode));
            }
            pieces.parentElement.hidden=pieces.disabled=mode!=='piece';
            pieces.required=!pieces.disabled;
            row.querySelector('.sell-label').textContent={kg:'Sell / kg (Rs)',piece:'Sell / piece (Rs)',all_in:'All in amount (Rs)'}[mode];
            const dims=size.value.trim().split(/\s*[xX×*,]\s*|\s+/);
            const valid=dims.length===3&&dims.every(n=>/^\d+(\.\d{1,2})?$/.test(n)&&+n>0&&+n<=9999);
            size.setCustomValidity(size.value.trim()&&!valid?'Enter three positive dimensions, e.g. 50 × 40 × 35.':'');
            const volume=valid?dims.reduce((a,n)=>a*Number(n),Number(field(row,'cartons').value||1))/6000:0;
            const rounded=Math.round(volume*100+1e-8)/100;
            row.querySelector('.volume').value=valid?rounded.toFixed(2):'';
            if(creating||size.value.trim()||row.dataset.autoWeight){
                kg.readOnly=true;
                gross.required=true;
                kg.value=gross.value||rounded?Math.max(Number(gross.value),rounded).toFixed(2):'';
                row.dataset.autoWeight='1';
            }
            gross.setCustomValidity(rounded>999999.99?'Check carton size and quantity.':'');
            const count=field(row,'cn').value.split(/[\s,;|]+/).filter(Boolean).length;
            row.querySelector('.cn-field small').textContent=count?count+' number'+(count===1?'':'s'):'';
        }
        function update(){
            [...container.children].forEach((row,i)=>{
                compute(row);
                const sums=summary([data(row)],0);
                row.querySelector('strong').textContent='Shipment '+(i+1);
                row.querySelector('.freight-remove').hidden=container.childElementCount===1||row.dataset.locked==='1';
                const detail=row.querySelector('.freight-sub');
                if(creating){
                    const pending=id('no_deferRates')?.checked;
                    row.querySelector('.air-line-bill output').textContent=pending?'Pending':'Rs '+money(sums.bill);
                    const profit=row.querySelector('.air-line-profit');
                    profit.textContent=pending?'Rates pending':'Profit Rs '+money(sums.profit);
                    profit.classList.toggle('is-loss',!pending&&sums.profit<0);
                    profit.classList.toggle('is-pending',pending);
                    const line=data(row);
                    row.querySelector('.air-line-equation').textContent=pending?'Finalize rates later':(line.mode==='all_in'?'All in':line.mode==='piece'?money(Number(line.pieces)||0)+' pieces × Rs '+money(Number(line.sell)||0):money(sums.kg)+' kg × Rs '+money(Number(line.sell)||0))+' · Cost Rs '+money(sums.cost);
                    const source=row.querySelector('.air-weight-source');
                    source.textContent=field(row,'kg').value?(Number(row.querySelector('.volume').value)>Number(field(row,'gross').value)?'VOL':'GROSS'):'';
                }else{
                    detail.textContent='Bill '+money(sums.bill)+'  ·  Cost '+money(sums.cost)+'  ·  Profit '+money(sums.profit);
                }
            });
            refresh();
        }
        function add(values={},focus=false,locked=false){
            if(container.childElementCount>=100)return;
            const row=id('airRateRow').content.firstElementChild.cloneNode(true);
            row.dataset.locked=locked?'1':'0';
            if(creating){
                const bill=document.createElement('div');
                bill.className='air-line-bill';
                bill.innerHTML='<span>Bill</span><output>Rs 0.00</output>';
                row.querySelector('.rate-fields').append(bill);
                row.querySelector('.freight-sub').innerHTML='<span class="air-line-equation"></span><span class="air-line-profit air-profit"></span>';
                const weight=document.createElement('small');
                weight.className='air-weight-source';
                field(row,'kg').parentElement.append(weight);
            }
            for(const input of row.querySelectorAll('[data-rate]')){
                input.value=values[input.dataset.rate]??'';
                input.readOnly=locked;
            }
            row.querySelector('.freight-remove').onclick=()=>{row.remove();update()};
            row.dataset.mode=values.mode||'kg';
            for(const button of row.querySelectorAll('[data-mode]')){
                button.disabled=locked;
                button.onclick=()=>{row.dataset.mode=button.dataset.mode;update()};
            }
            const carrier=field(row,'carrier');
            carrier.disabled=creating;
            row.querySelector('.auto-code').onclick=()=>{
                const code='SPD-AIR-'+new Date().getFullYear()+'-'+String(Math.floor(Math.random()*9000)+1000);
                carrier.value=[carrier.value.trim(),code].filter(Boolean).join(', ');
                update();
            };
            container.append(row);
            update();
            if(focus)row.querySelector('input').focus();
        }
        container.oninput=update;
        return {
            add, refresh:update, lines:()=>[...container.children].map(data),
            valid:()=>[...container.querySelectorAll('input')].every(field=>field.reportValidity()),
            load(lines,locked=false){
                container.replaceChildren();
                lines.forEach(line=>add(line,false,locked));
            }
        };
    }
    let current;
    window.AirRates={
        setup(){
            current=editor(id('newRates'),()=>window.recalcNewOrderTotal());
            id('addNewRate').onclick=()=>current.add({},true);
        },
        reset(){current.load([{}])},
        refresh(){current.refresh()},
        lines(){return current.lines()},
        valid(){return current.valid()},
        totals(){return summary(current.lines(),id('no_additionalCharges').value)},
        money
    };
    document.addEventListener('DOMContentLoaded',()=>{
        const form=id('shipmentForm');
        if(!form)return;
        let record;
        const modal=id('airShipmentEditor'),save=id('saveRates'),err=id('shipmentError');
        const edit=editor(id('existingRates'),()=>{
            const total=summary(edit.lines(),record.extra);
            id('shipmentQuote').textContent=money(total.kg)+' kg · Bill PKR '+money(total.bill)+' (incl. '+money(record.extra)+' extra) · Freight profit '+money(total.profit);
        });
        id('addExistingRate').onclick=()=>edit.add({},true);
        document.addEventListener('click',e=>{
            const btn=e.target.closest('[data-open-rates]');
            if(!btn||save.disabled)return;
            record=JSON.parse(btn.dataset.openRates);
            id('shipmentOrder').textContent=record.job+' · '+(record.pendingRates?'Rates pending':'Current bill PKR '+money(record.current));
            save.hidden=id('addExistingRate').hidden=!record.editable;
            err.hidden=true;
            edit.load(record.lines,!record.editable);
            if(record.editable&&!record.split)edit.add();
            bootstrap.Modal.getOrCreateInstance(modal).show();
        });
        form.onsubmit=async e=>{
            e.preventDefault();
            if(!record?.editable||save.disabled||!edit.valid())return;
            save.disabled=true;
            err.hidden=true;
            try{
                const res=await fetch(record.url,{method:'PUT',headers:{'Content-Type':'application/json',Accept:'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content},body:JSON.stringify({version:record.version,lines:edit.lines()})});
                const json=await res.json();
                if(!res.ok||!json.success)throw Error(json.message||'Could not save shipments.');
                bootstrap.Modal.getInstance(modal)?.hide();
                if(typeof ordersAjaxNav==='function')ordersAjaxNav(window.cpSheetUrl());
                else location.reload();
            }catch(error){
                err.textContent=error instanceof SyntaxError?'Could not confirm save. Refresh and check the order.':error.message;
                err.hidden=false;
            }finally{save.disabled=false}
        };
    });
})();
