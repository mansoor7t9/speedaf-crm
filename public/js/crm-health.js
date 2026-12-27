(() => {
    const icon = document.getElementById('crmErrorAlert');
    if (!icon) return;
    const live = document.getElementById('healthLive');
    const frame = window !== window.top;
    let last = Date.now(), next = 0, busy = false, stopped = false, failures = 0;
    const activity = () => {
        if (frame && Date.now() - last > 10000) {
            window.top.postMessage({type:'crm-active'},location.origin);
        }
        last = Date.now();
    };
    for (const event of ['pointerdown','keydown','wheel']) {
        document.addEventListener(event,activity,{passive:true});
    }
    if (frame && !live) return;
    if (!frame) window.addEventListener('message', e=>{
        if (e.origin===location.origin && e.data?.type==='crm-active') activity();
    });
    function alertIcon(message) {
        icon.title = message;
        icon.setAttribute('aria-label',message || 'System Health');
        icon.style.display = message ? '' : 'none';
    }
    async function check() {
        if (document.hidden || busy || stopped || Date.now()<next ||
            (frame && !window.frameElement?.getClientRects().length)) return;
        if (Date.now()-last > 180000) {
            if (live) live.textContent='Updates paused while idle. Interact to resume.';
            return;
        }
        busy = true;
        next = Date.now()+30000;
        const controller = new AbortController();
        const timeout = setTimeout(()=>controller.abort(),10000);
        try {
            const url = new URL(icon.href);
            if (live) {
                url.searchParams.set('fragment','1');
                url.searchParams.set('hours',new URL(location.href).searchParams.get('hours')==='1'?'1':'24');
            } else url.searchParams.set('pulse','1');
            const res = await fetch(url,{cache:'no-store',signal:controller.signal,
                headers:{Accept:live?'text/html':'application/json','X-Requested-With':'XMLHttpRequest'}});
            if (res.redirected || [401,403,419].includes(res.status)) {
                stopped=true;
                if (live) live.textContent='Session ended. Sign in to resume.';
                alertIcon('');
                return;
            }
            if (!res.ok) throw Error();
            if (live) {
                const doc = new DOMParser().parseFromString(await res.text(),'text/html');
                const report=doc.getElementById('healthReport');
                if (!report) throw Error();
                document.getElementById('healthReport').replaceWith(report);
                live.textContent='Live · refreshed every 30s while active';
                if (!frame) alertIcon(report.dataset.alert || '');
            } else {
                const data = await res.json();
                const alerts = Object.keys(data.paused).map(name=>name+' tracking paused');
                if (data.errorSeconds>0) alerts.push('Server error in the last 15 minutes');
                alertIcon(alerts.join(' · '));
            }
            failures=0;
        } catch {
            if (live) live.textContent='Refresh failed. Showing previous data. Retrying in 30s.';
            if (++failures>=2) alertIcon('System monitor unreachable');
        } finally {
            clearTimeout(timeout);
            busy=false;
        }
    }
    if (live) next=Date.now()+30000;
    check();
    setInterval(check,5000);
})();
