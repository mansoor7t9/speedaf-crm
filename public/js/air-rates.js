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
            sale+=Math.floor((w*cents(row.sell)+50)/100);
            cost+=Math.floor((w*cents(row.cost)+50)/100);
        }
        return {kg:kg/100,gross:gross/100,bill:(sale+cents(extra))/100,cost:cost/100,profit:(sale-cost)/100};
    }
    function editor(container,refresh){
        const data=row=>{
            const line={};
            for(const field of row.querySelectorAll('[data-rate]'))line[field.dataset.rate]=field.value.trim();
            line.gross=line.gross||line.kg;
            return line;
        };
        function update(){
            [...container.children].forEach((row,i)=>{
                const sums=summary([data(row)],0);
                row.querySelector('strong').textContent='Shipment '+(i+1);
                row.querySelector('button').hidden=container.childElementCount===1||row.dataset.locked==='1';
                row.querySelector('.freight-sub').textContent='Bill '+money(sums.bill)+'  ·  Cost '+money(sums.cost)+'  ·  Profit '+money(sums.profit);
            });
            refresh();
        }
        function add(values={},focus=false,locked=false){
            if(container.childElementCount>=100)return;
            const row=id('airRateRow').content.firstElementChild.cloneNode(true);
            row.dataset.locked=locked?'1':'0';
            for(const input of row.querySelectorAll('[data-rate]')){
                input.value=values[input.dataset.rate]??'';
                input.readOnly=locked;
            }
            row.querySelector('button').onclick=()=>{row.remove();update()};
            container.append(row);
            update();
            if(focus)row.querySelector('input').focus();
        }
        container.oninput=update;
        return {
            add, lines:()=>[...container.children].map(data),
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
            id('shipmentOrder').textContent=record.job+' · Current bill PKR '+money(record.current);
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
