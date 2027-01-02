(() => {
    const key=(document.getElementById('seaResults')?'cple.sea.':'cple.air.')+document.body.dataset.cpUser+'.';
    function read(name){
        try{return JSON.parse(localStorage.getItem(key+name))}catch{return null}
    }
    function save(name,value){
        try{localStorage.setItem(key+name,JSON.stringify(value));return true}catch{return false}
    }
    function setupWidths(root){
        const table=root.querySelector('table.sheet-table');
        const heads=[...table.tHead.rows[0].cells];
        const getKey=th=>th.dataset.col||(th.classList.contains('sticky-l3')?'job':th.classList.contains('sticky-r')?'actions':'check');
        const fallback={job:136,date:80,customer:190,goods:136,city:115,pk:151,stage:150,weight:105,rate:96,bill:106,payment:102,actions:86};
        // Keep existing user preferences, but prevent unreadably narrow critical Air columns.
        const airMinimum={job:140,gross:110,weight:135,rate:88,payment:110};
        const minimum=th=>getKey(th)==='stage'?110:(root.id==='ordersResults' ? (airMinimum[getKey(th)]||64) : 64);
        let widths=read('widths')||{};
        function apply(){
            let total=0;
            for(const th of heads){
                const id=getKey(th);
                const width=id==='check'?32:Math.max(minimum(th),Number.isFinite(widths[id])?Math.min(800,widths[id]):(fallback[id]||125));
                th.style.width=width+'px';
                if(!th.hidden)total+=width;
                th.querySelector('.air-grip')?.setAttribute('aria-valuenow',String(width));
            }
            table.style.width=total+'px';
            table.classList.add('manual-widths');
        }
        function measure(){
            for(const th of heads){
                if(!th.hidden)widths[getKey(th)]=Math.round(th.getBoundingClientRect().width);
            }
        }
        for(const th of heads){
            const id=getKey(th);
            if(id==='check')continue;
            const grip=document.createElement('span');
            grip.className='air-grip';
            grip.tabIndex=0;
            grip.setAttribute('role','separator');
            grip.setAttribute('aria-orientation','vertical');
            grip.setAttribute('aria-label','Resize '+th.textContent.trim());
            grip.setAttribute('aria-valuemin',String(minimum(th)));
            grip.setAttribute('aria-valuemax','800');
            grip.setAttribute('aria-valuenow',String(Math.round(th.getBoundingClientRect().width)));
            grip.title='Drag to resize · double-click for default width';
            th.append(grip);
            function set(size){
                widths[id]=Math.min(800,Math.max(minimum(th),Math.round(size)));
                apply();
            }
            grip.onpointerdown=e=>{
                if(e.button!==0)return;
                e.preventDefault();e.stopPropagation();
                const drag=th.draggable;
                th.draggable=false;
                measure();
                const start=e.clientX,base=widths[id];
                grip.setPointerCapture(e.pointerId);
                grip.classList.add('moving');
                grip.onpointermove=event=>set(base+(event.clientX-start)*(id==='actions'?-1:1));
                grip.onlostpointercapture=()=>{
                    th.draggable=drag;
                    grip.classList.remove('moving');
                    grip.onpointermove=null;
                    save('widths',widths);
                };
            };
            grip.ondblclick=e=>{
                e.stopPropagation();
                measure();delete widths[id];apply();save('widths',widths);
            };
            grip.onkeydown=e=>{
                if(!['ArrowLeft','ArrowRight'].includes(e.key))return;
                e.preventDefault();measure();
                set(widths[id]+(e.key==='ArrowRight'?10:-10));save('widths',widths);
            };
        }
        root.querySelector('[data-reset-widths]').onclick=()=>{
            widths={};save('widths',null);
            table.classList.remove('manual-widths');
            table.style.removeProperty('width');
            heads.forEach(th=>th.style.removeProperty('width'));
        };
        return ()=>{if(Object.keys(widths).length)apply()};
    }
    function init(){
        const root=document.querySelector('#ordersResults.air-ledger,#seaResults.air-ledger');
        if(!root || root.dataset.initialized)return;
        root.dataset.initialized='true';
        const find=sel=>root.querySelector(sel);
        const all=sel=>Array.from(root.querySelectorAll(sel));
        const form=find('#ordersFilterForm'), more=find('#ledgerMore');
        function dates(){
            form.elements.date_to.min=form.elements.date_from.value;
            form.elements.date_from.max=form.elements.date_to.value;
        }
        form.addEventListener('change',dates);
        form.addEventListener('input',e=>{if(e.target.name)form.dataset.dirty='1'});
        dates();
        form.elements.search.onkeydown=e=>{
            if(e.key==='Enter' && (e.ctrlKey||e.metaKey)){e.preventDefault();form.requestSubmit()}
        };
        all('[data-start]').forEach(b=>b.onclick=()=>{
            form.elements.date_from.value=b.dataset.start;
            form.elements.date_to.value=b.dataset.end;
            dates();
            form.requestSubmit();
        });
        const message=more.querySelector('[role=status]');
        const fields=all('input[type=date],select[name]');
        find('[data-save]').onclick=()=>{
            message.textContent=save('filters',Object.fromEntries(fields.map(f=>[f.name,f.value])))?'Saved on this device.':'Storage unavailable.';
        };
        find('[data-restore]').onclick=()=>{
            const data=read('filters');
            if(!data){message.textContent='No saved filters.';return}
            fields.forEach(f=>{if(typeof data[f.name]==='string')f.value=data[f.name]});
            form.dataset.dirty='1';
            dates();
            message.textContent='Restored. Select Apply to search.';
        };
        find('[data-clear]').onclick=()=>message.textContent=save('filters',null)?'Saved filters cleared.':'Storage unavailable.';
        const boxes=all('[data-choose]');
        const stored=read(root.id==='ordersResults'?'visible-v2':'visible');
        if(Array.isArray(stored)){
    boxes.forEach(b=>b.checked=stored.includes(b.dataset.choose));
  }
  save('transit-columns-v1',true);
        const resize=setupWidths(root);
        function columns(persist){
            const visible=new Set(boxes.filter(b=>b.checked).map(b=>b.dataset.choose));
            all('[data-col]').forEach(el=>el.hidden=!visible.has(el.dataset.col));
            resize();
            if(persist)save(root.id==='ordersResults'?'visible-v2':'visible',[...visible]);
        }
        boxes.forEach(b=>b.onchange=()=>columns(true));
        all('[data-preset]').forEach(b=>b.onclick=()=>{
            boxes.forEach(box=>box.checked=b.dataset.preset==='all'||box.defaultChecked);
            columns(true);
        });
        columns(false);
        const picker=find('#shipmentPicker'),job=find('#shipmentJob'),open=find('#openShipmentJob');
        if (picker && job && open) {
            job.onchange=()=>open.disabled=!job.value;
        picker.addEventListener('beforetoggle',e=>{
            if(e.newState!=='open')return;
            const chosen=all('.order-check:checked');
            job.value=chosen.length===1?chosen[0].value:'';
            job.onchange();
        });
        open.onclick=()=>{
            const button=find('#row-'+job.value+' [data-open-rates]');
            if(!button)return;
            picker.hidePopover();
            button.click();
        };
        }
        const checks=all('.order-check'), master=find('thead input[type=checkbox]');
        function selected(){
            const n=checks.filter(c=>c.checked).length;
            master.checked=n>0&&n===checks.length;
            master.indeterminate=n>0&&n<checks.length;
            master.disabled=!checks.length;
            find('.ledger-bulk').hidden=!n;
            find('.air-selection').textContent=n+' selected';
            const remove=find('.air-remove');
            if(remove)remove.hidden=!n;
        }
        master.onchange=()=>{checks.forEach(c=>c.checked=master.checked);selected()};
        checks.forEach(c=>c.onchange=selected);
        selected();
        const current=find('.ledger-strip nav [aria-current]');
        if(current)current.parentNode.scrollLeft=Math.max(0,current.offsetLeft-current.parentNode.clientWidth/2);
        all('[popovertarget]').forEach(btn=>{
            const menu=document.getElementById(btn.getAttribute('popovertarget'));
            if(!menu || menu.contains(btn))return;
            menu.addEventListener('toggle',e=>{
                if(e.newState!=='open')return;
                const r=btn.getBoundingClientRect();
                const x=btn.classList.contains('ledger-update')?r.right-menu.offsetWidth:r.left;
                menu.style.left=Math.max(8,Math.min(x,innerWidth-menu.offsetWidth-8))+'px';
                const y=r.bottom+5+menu.offsetHeight>innerHeight-8?r.top-menu.offsetHeight-5:r.bottom+5;
                menu.style.top=Math.max(8,Math.min(y,innerHeight-menu.offsetHeight-8))+'px';
            });
        });
        find('.sheet-wrap').addEventListener('scroll',()=>{
            const menu=find('.ledger-menu:popover-open');
            if(menu)menu.hidePopover();
        });
        root.addEventListener('click',e=>{
            const menu=e.target.closest('.ledger-menu');
            if(menu && e.target.closest('button,a'))menu.hidePopover();
        },true);
    }
    document.addEventListener('air:updated',init);
    init();
})();

// Both sheets share one request owner per document. A late response cannot replace a newer filter.
(() => {
    const rootId=document.getElementById('seaResults')?'seaResults':'ordersResults';
    const root=()=>document.getElementById(rootId);
    const path=location.pathname;
    const visible=()=>!document.hidden && (!window.frameElement || window.frameElement.getClientRects().length>0) && root()?.getClientRects().length && location.pathname===path;
    let current=location.href, request;
    window.cpSheetUrl=()=>current;
    let timer;
    function cancelSearch(){
        clearTimeout(timer);
        if(request?.instant || request?.silent){
            request.abort();
            request=null;
            root()?.removeAttribute('aria-busy');
            root()?.querySelector('.cp-wait')?.remove();
        }
    }
    document.addEventListener('input',event=>{
        const field=event.target, form=field.closest('#ordersFilterForm');
        if(!form || !root()?.contains(form))return;
        cancelSearch();
        if(field.name!=='search' || event.isComposing)return;
        const term=field.value.trim();
        // Keep batch entry explicit so a partial list is never searched.
        if((term.length>0 && term.length<3) || /[\r\n]/.test(field.value))return;
        timer=setTimeout(()=>{
            if(!form.isConnected || !form.checkValidity() || !visible() ||
                document.querySelector('.modal.show, .order-check:checked') ||
                (document.activeElement!==field && document.activeElement!==document.body))return;
            const url=new URL(form.action,current);
            url.search=new URLSearchParams(new FormData(form));
            if(url.href!==current)window.cpLoadSheet(url.href,{instant:true});
        },400);
    });
    window.cpLoadSheet=function(url,{instant=false,silent=false,preserveScroll=false,force=false}={}){
        clearTimeout(timer);
        if(!root())return;
        const target=new URL(url,current);
        if(target.origin!==location.origin || target.pathname!==path)return;
        if(request?.url===target.href && !force)return;
        request?.abort();
        const owner=new AbortController();
        owner.instant=instant;
        owner.silent=silent;
        owner.url=target.href;
        request=owner;
        const results=root();
        const overlay=document.createElement('div');
        overlay.className='cp-wait';
        overlay.setAttribute('role','status');
        overlay.innerHTML='<div class="crm-skeleton" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></div><span>Loading…</span>';
        results.querySelector('.cp-wait')?.remove();
        results.setAttribute('aria-busy','true');
        if(!silent){
            overlay.classList.add('sheet-pending');
            const grid=results.querySelector('.sheet-wrap');
            if(grid)overlay.style.top=(grid.getBoundingClientRect().top-results.getBoundingClientRect().top)+'px';
            results.append(overlay);
        }
        const timeout=setTimeout(()=>owner.abort(),45000);
        fetch(target.href,{signal:owner.signal,headers:{'X-Requested-With':'XMLHttpRequest','Accept':'text/html'}})
        .then(async response=>{
            if(request!==owner)return;
            if(response.redirected && new URL(response.url).pathname==='/login'){
                window.top.location.assign(response.url);return;
            }
            if(!response.ok)throw Error('Load failed');
            const temp=document.createElement('div');
            temp.innerHTML=await response.text();
            if(request!==owner || root()!==results)return;
            const fresh=temp.querySelector('#'+rootId);
            if(!fresh)throw Error('Missing sheet');
            const active=document.activeElement;
            if(silent && (results.contains(active) || results.querySelector('.order-check:checked, [data-dirty]') || document.querySelector('.modal.show')))return;
            const cursor=instant && active===results.querySelector('[name=search]') ?
                [active.selectionStart,active.selectionEnd] : null;
            if(instant && !cursor && results.contains(active))return;
            const oldGrid=preserveScroll && results.querySelector('.sheet-wrap');
            const scroll=oldGrid ? [oldGrid.scrollLeft,oldGrid.scrollTop] : null;
            results.replaceWith(fresh);
            current=target.href;
            if(window!==window.top || !window.cpPaneChanged)history.replaceState(null,'',current);
            window.top.cpPaneChanged?.(window,current);
            document.dispatchEvent(new Event('air:updated'));
            if(scroll){
                const grid=fresh.querySelector('.sheet-wrap');
                if(grid){grid.scrollLeft=scroll[0];grid.scrollTop=scroll[1]}
            }
            if(cursor){
                const input=fresh.querySelector('[name=search]');
                input.focus({preventScroll:true});
                input.setSelectionRange(...cursor);
            }
        }).catch(()=>{
            if(request!==owner)return;
            if(silent)return;
            overlay.classList.remove('sheet-pending');
            overlay.style.removeProperty('top');
            overlay.replaceChildren();
            overlay.textContent='Could not load orders. ';
            for(const [label,action] of [['Retry',()=>window.cpLoadSheet(target.href)],['Dismiss',()=>overlay.remove()]]){
                const btn=document.createElement('button');
                btn.type='button';btn.className='ledger-btn';btn.textContent=label;btn.onclick=action;overlay.append(btn);
            }
        }).finally(()=>{
            clearTimeout(timeout);
            if(request===owner){request=null;results.removeAttribute('aria-busy')}
        });
    };
    const clean=()=>visible() && !request && !document.querySelector('.modal.show, .order-check:checked, #ordersFilterForm[data-dirty], .air-ledger :focus, .air-ledger .cp-wait')
        && !(window.CSS?.supports('selector(:popover-open)') && document.querySelector('.air-ledger [popover]:popover-open'));
    window.cpSheetIdle=clean;
    const endpoint=rootId==='seaResults'?'/orders/refresh-courier':'/orders/refresh-live';
    let version, next=0, queueAt=0, busy=false, dirty=false;
    async function refresh(){
        if(busy || !clean())return;
        if(dirty){
            dirty=false;
            window.cpLoadSheet(current,{silent:true});
            return;
        }
        if(Date.now()<next)return;
        busy=true;
        try{
            const poll=Date.now()<queueAt;
            const response=await fetch(endpoint+(poll?'?poll=1':''),{method:'POST',headers:{
                'Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content
            }});
            if(!response.ok)throw Error();
            const data=await response.json();
            if(!poll)queueAt=Date.now()+300000;
            next=data.pending?Date.now()+45000:queueAt;
            if(version!==undefined && version!==data.version)dirty=true;
            version=data.version;
            if(dirty && clean()){
                dirty=false;
                window.cpLoadSheet(current,{silent:true});
            }
        }catch{next=Date.now()+60000}
        finally{busy=false}
    }
    setTimeout(refresh,3500);
    setInterval(refresh,15000);
})();
