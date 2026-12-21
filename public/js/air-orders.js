(() => {
    const sea = !!document.getElementById('seaResults');
    const key = sea ? 'cple.sea.view' : 'cple.air.view';
    let view = 'overview';
    try { if(localStorage.getItem(key)==='sheet') view='sheet'; } catch {}
    function updateView(root) {
        root.dataset.view = view;
        root.querySelectorAll('[data-air-view]').forEach(btn=>{
            btn.setAttribute('aria-pressed', String(view === btn.dataset.airView));
        });
        root.querySelector('.sheet-wrap').scrollLeft=0;
    }
    function selection(root) {
        const count=root.querySelectorAll('.order-check:checked').length;
        const total=root.querySelectorAll('.order-check').length;
        const all=root.querySelector('thead input[type=checkbox]');
        all.indeterminate=count>0 && count<total;
        all.checked=count>0 && count===total;
        all.disabled=!total;
        root.querySelector('.air-selection').textContent=count ? count+' selected' : '';
        const remove=root.querySelector('.air-remove');
        if(remove) remove.hidden=!count;
    }
    function init() {
        const root=document.getElementById(sea ? 'seaResults' : 'ordersResults');
        if(!root?.classList.contains('air-work')) return;
        const form=root.querySelector('#ordersFilterForm');
        const extra=root.querySelector('#airExtra');
        const toggle=root.querySelector('.air-more');
        toggle.onclick=()=>{
            extra.hidden=!extra.hidden;
            toggle.setAttribute('aria-expanded',String(!extra.hidden));
        };
        root.querySelectorAll('[data-air-start]').forEach(btn=>{
            btn.onclick=()=>{
                form.elements.date_from.value=btn.dataset.airStart;
                form.elements.date_to.value=btn.dataset.airEnd;
                form.requestSubmit();
            };
        });
        root.querySelectorAll('[data-air-view]').forEach(btn=>{
            btn.onclick=()=>{
                view=btn.dataset.airView;
                updateView(root);
                try { localStorage.setItem(key,view); } catch {}
            };
        });
        root.addEventListener('change',e=>{
            if(e.target.matches('input[type=checkbox]')) selection(root);
        });
        updateView(root);
        selection(root);
        const strip=root.querySelector('.oa-pipeline');
        const active=strip.querySelector('.oa-tab.active');
        if(active) strip.scrollLeft=active.getBoundingClientRect().left-strip.getBoundingClientRect().left-strip.clientWidth/2+active.offsetWidth/2;
    }
    document.addEventListener('air:updated',init);
    init();
})();
