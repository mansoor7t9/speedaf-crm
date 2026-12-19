(() => {
    const html = document.documentElement, el = id => document.getElementById(id);
    const rail = el('cpRail'), menu = el('cpMenu'), find = el('cpFind'), results = el('cpHits');
    const narrow = matchMedia('(max-width: 960px)');
    const read = key => { try { return localStorage.getItem('cple.'+key); } catch {} };
    const save = (key,value) => { try { localStorage.setItem('cple.'+key,value); } catch {} };
    function theme(dark) {
        html.classList.toggle('cp-night',dark);
        html.dataset.bsTheme = dark?'dark':'light';
        el('cpTheme').setAttribute('aria-pressed',dark);
        el('cpTheme').firstElementChild.className = dark?'bi bi-sun':'bi bi-moon-stars';
    }
    theme(read('theme')==='night');
    el('cpTheme').onclick = () => {
        const dark = !html.classList.contains('cp-night');
        theme(dark);
        save('theme',dark?'night':'day');
    };
    window.addEventListener('storage',e => { if(e.key==='cple.theme') theme(e.newValue==='night'); });
    function show(open) {
        html.classList.toggle('cp-open',open);
        menu.setAttribute('aria-expanded',open);
        rail.inert = !open;
    }
    const restore = () => show(!narrow.matches && read('rail')!=='closed');
    restore();
    narrow.addEventListener('change',restore);
    menu.onclick = () => {
        show(!html.classList.contains('cp-open'));
        if(!narrow.matches) save('rail',rail.inert?'closed':'open');
    };
    el('cpShade').onclick = () => show(false);
    rail.querySelectorAll('.nav-pill > button').forEach(button => {
        button.setAttribute('aria-expanded',true);
        button.onclick = () => {
            const section = button.nextElementSibling;
            section.hidden = !section.hidden;
            button.setAttribute('aria-expanded',!section.hidden);
        };
    });
    const links = [...rail.querySelectorAll('a')];
    function mark(path) {
        if(path === '/dashboard') path = '/';
        const current = links.filter(a => a.pathname === path || path.startsWith(a.pathname+'/'))
            .sort((a,b)=>b.pathname.length-a.pathname.length)[0];
        links.forEach(a => a === current ? a.setAttribute('aria-current','page') : a.removeAttribute('aria-current'));
    }
    mark(location.pathname);
    window.addEventListener('cp-route',e=>mark(e.detail));
    function suggest() {
        const matches = links.filter(a => a.textContent.toLowerCase().includes(find.value.trim().toLowerCase()));
        results.replaceChildren(...matches.map(a => a.cloneNode(true)));
        if(!matches.length) results.textContent='No matching module';
        results.hidden=false;
    }
    find.oninput = find.onfocus = suggest;
    find.onkeydown = e => {
        if(e.key==='Enter') results.querySelector('a')?.click();
        if(e.key==='ArrowDown') { e.preventDefault(); results.querySelector('a')?.focus(); }
    };
    document.addEventListener('click', e => {
        if(!e.target.closest('.cp-find') || e.target.closest('a')) results.hidden=true;
        if(e.target.closest('a')) {
            if(narrow.matches) show(false);
            find.value='';
            find.blur();
        }
    });
    document.addEventListener('keydown',e=>{
        if(e.key==='Escape') { results.hidden=true; find.blur(); if(narrow.matches) show(false); }
        if((e.ctrlKey || e.metaKey) && e.key.toLowerCase()==='k') {
            e.preventDefault();
            (html.classList.contains('in-tab') ? parent.document.getElementById('cpFind') : find)?.focus();
        }
    });
})();

(() => {
    const dictionary = {
        'Home':'首页','Dashboard':'仪表盘','Customers':'客户','Email settings':'邮件设置',
        'Employees':'员工','Settings':'设置','Branches':'分公司','Orders':'订单',
        'Air orders':'空运订单','Sea orders':'海运订单','Air Sheet Sync':'空运表格同步',
        'Operations':'运营','Scanner':'扫描','Containers':'集装箱','Finance':'财务',
        'Expenses':'费用','Invoices':'发票','Invoice Settings':'发票设置','Tracking':'物流追踪',
        'Sales & service':'销售与服务','Inquiries':'询盘','Sea costing':'海运成本',
        'Quotations':'报价','Reports':'报告','Customer Service':'客户服务','Emails':'邮件',
        'Complaints':'投诉','My Expenses':'我的费用'
    };
    const toggle = document.querySelector('#cpLang');
    const texts = [];
    for(const a of document.querySelectorAll('#cpRail a,#cpRail button')) {
        for(const node of a.childNodes) {
            if(node.nodeType===3 && dictionary[node.textContent.trim()]) texts.push([node,node.textContent]);
        }
    }
    function set(zh) {
        texts.forEach(([node,en]) => node.textContent=zh?' '+dictionary[en.trim()]:en);
        toggle.textContent = zh?'EN':'中';
        document.querySelector('#cpFind').placeholder=zh?'查找模块…':'Find a module…';
        document.querySelector('#cpRail').lang=zh?'zh':'en';
        try { localStorage.setItem('cple.navLang',zh?'zh':'en'); } catch {}
    }
    toggle.onclick = () => set(toggle.textContent==='中');
    try { set(localStorage.getItem('cple.navLang')==='zh'); } catch {}
})();
