(() => {
    const key='cple.air.'+document.body.dataset.cpUser+'.';
    function read(name){
        try{return JSON.parse(localStorage.getItem(key+name))}catch{return null}
    }
    function save(name,value){
        try{localStorage.setItem(key+name,JSON.stringify(value));return true}catch{return false}
    }
    function init(){
        const root=document.querySelector('#ordersResults.air-ledger');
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
        const stored=read('visible');
        if(Array.isArray(stored))boxes.forEach(b=>b.checked=stored.includes(b.dataset.choose));
        function columns(persist){
            const visible=new Set(boxes.filter(b=>b.checked).map(b=>b.dataset.choose));
            all('[data-col]').forEach(el=>el.hidden=!visible.has(el.dataset.col));
            if(persist)save('visible',[...visible]);
        }
        boxes.forEach(b=>b.onchange=()=>columns(true));
        all('[data-preset]').forEach(b=>b.onclick=()=>{
            boxes.forEach(box=>box.checked=b.dataset.preset==='all'||box.defaultChecked);
            columns(true);
        });
        columns(false);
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
        const current=find('nav [aria-current]');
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
