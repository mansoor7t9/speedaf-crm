(() => {
    const modal=document.getElementById('airBatchModal');
    if(!modal || modal.dataset.bound) return;
    modal.dataset.bound='1';
    const $=id=>document.getElementById(id);
    let rows=[],selected=new Set(),busy=false,dirty=false;
    const csrf=()=>document.querySelector('meta[name=csrf-token]').content;
    const node=(tag,cls,text)=>{const el=document.createElement(tag);if(cls)el.className=cls;if(text!==undefined)el.textContent=text;return el};
    const fmt=n=>(Number(n)||0).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
    function message(text,error=false){const box=$('airBatchMessage');box.hidden=!text;box.textContent=text;box.classList.toggle('error',error)}
    async function post(url,data,file=false){
        const headers={'Accept':'application/json','X-CSRF-TOKEN':csrf()};
        if(!file)headers['Content-Type']='application/json';
        const response=await fetch(url,{method:'POST',headers,body:file?data:JSON.stringify(data)});
        const json=await response.json().catch(()=>null);
        if(!response.ok)throw Error(json?.errors?Object.values(json.errors).flat().join(' '):json?.message||'Request failed. Please try again.');
        return json;
    }
    function setBusy(value){
        busy=value;
        $('airBatchFile').disabled=value;
        modal.querySelectorAll('[data-bs-dismiss="modal"]').forEach(x=>x.disabled=value);
        modal.querySelectorAll('#airBatchRows input,#airBatchRows textarea,#airBatchRows select').forEach(x=>x.disabled=value||x.dataset.fixed==='1'||(dirty&&x.classList.contains('air-batch-tick')));
        update();
    }
    function update(){
        const eligible=rows.filter(r=>r.state!=='fix');
        const chosen=rows.filter(r=>selected.has(r.input.row)&&r.state!=='fix');
        const totals=chosen.reduce((acc,r)=>({cartons:acc.cartons+Number(r.packages||0),kg:acc.kg+Number(r.charge||0),pk:acc.pk+r.pk.length}),{cartons:0,kg:0,pk:0});
        $('airBatchReady').textContent=rows.filter(r=>r.state==='ready').length+' ready';
        $('airBatchCheck').textContent=rows.filter(r=>r.state==='check').length+' to check';
        $('airBatchFix').textContent=rows.filter(r=>r.state==='fix').length+' to fix';
        $('airBatchSelected').textContent=chosen.length+' parcel'+(chosen.length===1?'':'s');
        $('airBatchCartons').textContent=totals.cartons+' cartons';
        $('airBatchKg').textContent=fmt(totals.kg)+' kg chargeable';
        $('airBatchTracking').textContent=totals.pk+' 3PL numbers';
        $('airBatchSelectAll').disabled=busy||dirty||!eligible.length;
        $('airBatchSelectAll').checked=eligible.length>0&&eligible.every(r=>selected.has(r.input.row));
        $('airBatchSelectAll').indeterminate=chosen.length>0&&!$('airBatchSelectAll').checked;
        $('airBatchUpload').disabled=busy||dirty||!chosen.length;
        $('airBatchUpload').textContent=busy?'Working…':chosen.length?'Upload '+chosen.length+' parcel'+(chosen.length===1?'':'s'):'Upload parcels';
        $('airBatchRecheck').disabled=busy||!rows.length;
    }
    function invalidate(){
        dirty=true;selected.clear();
        modal.querySelectorAll('.air-batch-tick').forEach(x=>{x.checked=false;x.disabled=true});
        message('Changes made. Click Recheck before uploading.');
        update();
    }
    function field(row,key,label,wide=false){
        const el=node(wide?'textarea':'input','air-batch-input');
        if(wide)el.rows=2;
        el.value=row.input[key]??'';el.setAttribute('aria-label',label+' — row '+row.input.row);
        el.addEventListener('input',()=>{
            row.input[key]=el.value;
            if(key==='mark')row.input.customer=null;
            invalidate();
        });
        return el;
    }
    function render(){
        const body=$('airBatchRows');body.replaceChildren();
        $('airBatchTableWrap').hidden=!rows.length;$('airBatchEmpty').hidden=!!rows.length;
        for(const row of rows){
            const tr=node('tr','air-batch-row '+row.state);const add=()=>{const td=node('td');tr.append(td);return td};
            const tick=node('input','air-batch-tick');tick.type='checkbox';tick.checked=selected.has(row.input.row);tick.disabled=dirty||busy||row.state==='fix';tick.dataset.fixed=row.state==='fix'?'1':'0';
            tick.setAttribute('aria-label','Select Excel row '+row.input.row);
            tick.addEventListener('change',()=>{if(tick.checked)selected.add(row.input.row);else selected.delete(row.input.row);update()});
            const first=add();first.append(tick,node('small','air-batch-rownum',String(row.input.row)));
            add().append(field(row,'date','Inbound date'));
            add().append(field(row,'cn','CN tracking'));
            const mark=add();mark.append(field(row,'mark','Shipping mark'));
            if(row.options.length){
                const select=node('select','air-batch-input');select.setAttribute('aria-label','Customer — row '+row.input.row);
                const later=node('option','', 'Add customer later');later.value='later';select.append(later);
                for(const c of row.options){const opt=node('option','',c.name);opt.value=c.id;select.append(opt)}
                select.value=row.input.customer||'later';
                select.addEventListener('change',()=>{row.input.customer=select.value;invalidate()});
                mark.append(select);
            }else mark.append(node('small','air-batch-muted','Customer pending'));
            add().append(field(row,'packages','Packages'));
            add().append(field(row,'gross','Gross weight'));
            add().append(field(row,'size','Size'));
            const vw=add();vw.append(field(row,'volume','Excel volume weight'),node('small','air-batch-muted',row.volume===null?'Check size':'Calc. '+fmt(row.volume)+' · CW '+fmt(row.charge)));
            const tracking=add();const chips=node('div','air-batch-chips');
            for(const code of row.pk.slice(0,3))chips.append(node('span','',code));
            if(row.pk.length>3)chips.append(node('span','more','+'+(row.pk.length-3)+' more'));
            tracking.append(chips);
            const details=node('details','air-batch-tracking');details.append(node('summary','',row.pk.length?row.pk.length+' numbers · edit':'Add 3PL tracking'));
            details.append(field(row,'tracking','3PL tracking',true));tracking.append(details);
            const status=add();status.append(node('span','air-batch-badge '+row.state,{ready:'Ready',check:'Check',fix:'Fix'}[row.state]));
            for(const hint of [...row.errors,...row.warnings])status.append(node('small','air-batch-muted',hint));
            if(!row.errors.length&&!row.warnings.length)status.append(node('small','air-batch-muted','All good'));
            body.append(tr);
        }
        update();
    }
    function apply(data,reset=true){
        rows=data.rows;dirty=false;
        if(reset) selected=new Set(rows.filter(r=>r.state==='ready').map(r=>r.input.row));
        else selected=new Set([...selected].filter(id=>rows.some(r=>r.input.row===id&&r.state!=='fix')));
        render();
    }
    function reset(){
        rows=[];selected.clear();dirty=false;$('airBatchFile').value='';
        $('airBatchFilename').textContent='Upload Excel';$('airBatchFileInfo').textContent='Up to 200 parcels · .xlsx';message('');render();
    }
    window.openAirBatchModal=()=>{
        if(busy)return;
        bootstrap.Modal.getOrCreateInstance(modal,{backdrop:'static',keyboard:false}).show();
    };
    $('airBatchFile').addEventListener('change',async()=>{
        const file=$('airBatchFile').files[0];if(!file||busy)return;
        if(rows.length&&!window.confirm('Replace the current preview? Unsaved changes will be lost.')){$('airBatchFile').value='';return}
        reset();$('airBatchFilename').textContent=file.name;message('Reading workbook…');setBusy(true);
        try{
            const form=new FormData();form.append('file',file);
            const data=await post(modal.dataset.preview,form,true);
            apply(data);$('airBatchFileInfo').textContent=rows.length+' rows read';
            message('Review the rows. Select the parcels you want to upload.');
        }catch(e){message(e.message,true);$('airBatchFileInfo').textContent='Upload another file';}
        finally{setBusy(false)}
    });
    $('airBatchSelectAll').addEventListener('change',()=>{
        selected=new Set($('airBatchSelectAll').checked?rows.filter(r=>r.state!=='fix').map(r=>r.input.row):[]);
        render();
    });
    $('airBatchRecheck').addEventListener('click',async()=>{
        if(busy||!rows.length)return;
        setBusy(true);message('Checking existing tracking numbers…');
        try{apply(await post(modal.dataset.preview,{rows:rows.map(r=>r.input)}));message('Review the updated rows.')}
        catch(e){message(e.message,true)}
        finally{setBusy(false)}
    });
    $('airBatchUpload').addEventListener('click',async()=>{
        if(busy||dirty)return;
        const chosen=rows.filter(r=>selected.has(r.input.row)&&r.state!=='fix');
        if(!chosen.length)return;
        setBusy(true);message('Uploading '+chosen.length+' selected parcels…');
        try{
            const result=await post(modal.dataset.commit,{rows:chosen.map(r=>r.input)});
            const done=new Set(result.created.map(r=>r.row));
            rows=rows.filter(r=>!done.has(r.input.row));selected.clear();dirty=!!rows.length;render();
            message(result.created.length+' parcels uploaded. Job numbers: '+result.created.map(r=>r.job).join(', ')+(rows.length?'. Recheck remaining rows before another upload.':''));
            if(typeof ordersAjaxNav==='function')ordersAjaxNav(window.cpSheetUrl(),{force:true});
        }catch(e){invalidate();message(e.message+' No confirmation received; recheck before retrying.',true)}
        finally{setBusy(false)}
    });
    modal.addEventListener('hide.bs.modal',e=>{if(busy)e.preventDefault()});
    render();
})();
