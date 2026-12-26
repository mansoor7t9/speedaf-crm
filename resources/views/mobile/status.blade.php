<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#ffffff">
<meta name="referrer" content="no-referrer">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="CPLE Status">
<link rel="apple-touch-icon" href="{{ asset('pwa/apple-touch-icon.png') }}">
<title>Shipment status · CPLE</title>
<link rel="preload" href="{{ asset('fonts/Comfortaa-Bold.ttf') }}" as="font" type="font/ttf" crossorigin>
<link rel="stylesheet" href="{{ asset('css/workspace.css') }}?v=1">
<style>
*{box-sizing:border-box}body{margin:0;background:#faf8f6;color:#28241f;font-size:14px;line-height:1.5}
header{border-top:4px solid #ff710f;border-bottom:1px solid #eee4db;background:#ffffff;color:#261c17;padding-top:env(safe-area-inset-top)}
.wrap,main{max-width:660px;margin:auto;padding:16px}
.row,nav,.search{display:flex;align-items:center;justify-content:space-between;gap:10px}
.brand{display:block;width:103px;height:auto}
button,input,a{font:inherit;touch-action:manipulation}button,a{border:0;background:transparent;text-decoration:none;cursor:pointer;color:inherit;min-height:44px;display:inline-flex;align-items:center;justify-content:center;font-weight:bold}
header button{color:#8f3900;font-size:12px}h1{font-size:24px;margin:13px 0 16px;letter-spacing:-1px}
.search{border:1px solid #eaded4;background:white;border-radius:13px;padding:5px;box-shadow:0 3px 12px #0012}
input{width:100%;min-width:0;border:0;padding:7px;color:#28241f;font-size:16px;border-radius:9px}
.search button{background:#ff781a;border-radius:9px;color:#281609;padding:0 15px}
.help{font-size:12px;color:#76665c;margin:10px 0 1px}
nav{padding:4px;border:1px solid #eee3db;border-radius:13px;background:#fff;gap:4px}
.modes a{flex:1;border-radius:9px;color:#594d45}
.modes a[aria-current]{background:#ff7419;color:#2b1507}
.caption{font-size:12px;font-weight:bold;color:#73665e;margin:9px 0 3px}
.caption a{color:#984009;gap:6px;padding:0 5px}
article,.empty{padding:16px;background:white;border:1px solid #ede5df;border-radius:14px;margin-bottom:10px;overflow-wrap:anywhere}
strong{font-size:15px;letter-spacing:-.3px}.mode{font-size:11px;font-weight:700;background:#fff1e6;color:#a64000;padding:4px 10px;border-radius:6px;letter-spacing:1px}
.sea{background:#fff1e6;color:#a64000}
.state{display:flex;align-items:center;gap:10px;margin:13px 0 8px;font-weight:bold;font-size:15px}
.state:before{content:"";flex:none;width:9px;height:9px;background:#fb741a;border-radius:50%;box-shadow:0 0 0 4px #fff0e5;margin-left:4px}
.done:before{background:#178664;box-shadow:0 0 0 4px #dff6ed}
small,.info,summary{color:#73665e;font-size:12px}
.info{margin-top:6px}
summary{padding:12px 0 4px;cursor:pointer;font-weight:bold}
details p{font-size:12px;border-top:1px solid #eee;padding:7px 0;margin:0}
footer{padding-bottom:calc(18px + env(safe-area-inset-bottom));color:#634f42;font-size:13px}
.pages a{border:1px solid #ece1d9;background:white;border-radius:9px;padding:0 14px}
#wait{position:fixed;top:12px;left:50%;transform:translateX(-50%);padding:10px 16px;border-radius:16px;box-shadow:0 3px 20px #0002;background:white;pointer-events:none;z-index:10;display:grid;place-content:center;justify-items:center;gap:10px}
#wait[hidden]{display:none}
.head h1{margin:10px 0;font-size:21px}
.head button{gap:6px;background:#fff1e7;color:#973b00;border-radius:10px;padding:0 12px;min-height:40px}
.head{margin-bottom:9px}
#more{padding-top:12px}
#more[hidden]{display:none}
.dates{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin-bottom:12px}
label{display:block;font-size:12px;font-weight:bold;color:#655246;min-width:0}
#more input{display:block;min-height:44px;background:#fffaf6;border:1px solid #e7d8ce;margin-top:4px;appearance:none;max-width:100%}
#more button{background:#ff7316;color:#2d1606;padding-inline:16px;border-radius:9px}
#more .row{margin-top:12px}
#more a{font-size:13px;color:#a13f00}
.wrap,main{padding:8px 12px}
.head h1{margin:3px 0;font-size:18px}
.head{margin-bottom:6px}
.head button,.wrap>div:first-child button,.modes a,.caption a{min-height:34px}
.search{padding:3px;gap:3px}
.search button{min-height:36px;font-size:13px}
.modes{padding:3px;font-size:13px}
.stages{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:5px;padding:0;margin-top:7px;border:0;background:transparent}
.stages a,.stages button{min-height:35px;line-height:1.25;gap:4px;padding:4px;font-size:11px;color:#59483d;border:1px solid #eaded4;border-radius:8px;background:white;text-align:center;overflow-wrap:anywhere}
.stages a[hidden]{display:none}
.stages a[aria-current],.stages button{background:#fff2e7;color:#983c00}
.stages a[aria-current]{border-color:#ff7419}
.stages b{font-size:10px;flex:none;font-variant-numeric:tabular-nums}
.caption{margin:4px 0;flex-wrap:wrap;gap:4px}
.caption span{margin-right:auto}
.chosen{display:flex;gap:6px;flex-wrap:wrap;margin-top:10px}
.chosen span{background:#ffebdc;color:#883600;padding:4px 8px;font-size:12px;border-radius:6px;overflow-wrap:anywhere}
:focus-visible{outline:2px solid #b94600;outline-offset:1px}
article{box-shadow:0 3px 10px #43210805}
@media(max-width:365px){.wrap,main{padding:12px}.head h1{font-size:18px}.dates{grid-template-columns:1fr}.search{gap:2px}.search button{padding-inline:10px}}
.contact{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:2px 10px;border-block:1px solid #f1e9e3;margin:11px 0;padding:7px 0}
.contact b{font-size:14px;min-width:0}
.contact a{color:#a64100;font-size:13px;gap:6px;min-height:36px}
.info{display:grid;grid-template-columns:80px minmax(0,1fr);align-items:baseline;gap:8px}
.info span:last-child{color:#362e28;font-weight:700;user-select:text}
.measures{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));border:1px solid #f1e8df;background:#fcfaf8;border-radius:10px;margin:13px 0 0;padding:10px 0}
.measures div{text-align:center;padding:0 4px}
.measures div+div{border-left:1px solid #e8ded4}
.measures dt{font-size:11px;color:#716359}
.measures dd{font-size:14px;font-weight:700;margin:3px 0 0}
.bill{margin:12px 0 10px;padding:10px 12px;background:#fff0e3;color:#893800;border-radius:9px;font-weight:700;font-size:13px}
.bill strong{text-align:right;font-size:16px;color:#803100}
.mode{flex:none}
</style>
</head>
<body>
<div id="results">
@include('mobile._shipments')
</div>
<div id="wait" role="status" hidden><div class="cp-ring"></div>Loading…</div>
<script>
function initFilters(){
const toggle=document.getElementById('filters'), more=document.getElementById('more');
function expand(show){more.hidden=!show;toggle.setAttribute('aria-expanded',String(show))}
expand(false);
toggle.onclick=()=>expand(more.hidden);
const from=more.querySelector('[name=from]'),to=more.querySelector('[name=to]');
function limitDates(){from.max=to.value;to.min=from.value}
from.onchange=to.onchange=limitDates;limitDates();
more.addEventListener('invalid',()=>expand(true),true);
const strip = document.querySelector('.stages');
const tabs = Array.from(strip.querySelectorAll('a'));
if (tabs.length > 5) {
    const visible = new Set([tabs[0], strip.querySelector('[aria-current]') || tabs[0]]);
    for (const tab of [...tabs.filter(a => a.dataset.active === '1'), ...tabs]) {
        if (visible.size === 5) break;
        visible.add(tab);
    }
    const button = document.createElement('button');
    button.type = 'button';
    function showAll(open) {
        tabs.forEach(tab => tab.hidden = !open && !visible.has(tab));
        button.textContent = open ? 'Less −' : 'More +';
        button.setAttribute('aria-expanded', String(open));
    }
    button.onclick = () => showAll(button.getAttribute('aria-expanded') !== 'true');
    strip.append(button);
    showAll(false);
}
}
initFilters();
const results = document.getElementById('results');
const wait = document.getElementById('wait');
let pending;
async function navigate(url, push = true) {
    pending?.abort();
    const request = pending = new AbortController();
    const timer = setTimeout(() => wait.hidden = false, 160);
    results.setAttribute('aria-busy', 'true');
    try {
        const response = await fetch(url, {
            headers: {'X-CPLE-View':'shipments'}, cache:'no-store', signal:request.signal
        });
        if (!response.ok || response.redirected || response.headers.get('X-CPLE-View') !== 'shipments') {
            throw new Error('Full navigation required');
        }
        const html = await response.text();
        if (pending !== request) return;
        if (push && url !== location.href) history.pushState(null, '', url);
        results.innerHTML = html;
        initFilters();
        window.scrollTo(0, 0);
    } catch (error) {
        if (pending === request) location.assign(url);
    } finally {
        clearTimeout(timer);
        if (pending === request) {
            pending = null;
            wait.hidden = true;
            results.removeAttribute('aria-busy');
        }
    }
}
if (window.fetch && window.AbortController) {
    results.addEventListener('click', event => {
        const a = event.target.closest('a[href]');
        if (!a || a.hasAttribute('data-scans') || a.origin !== location.origin ||
            a.pathname !== location.pathname || event.button || event.metaKey || event.ctrlKey ||
            event.shiftKey || event.altKey || event.defaultPrevented) return;
        event.preventDefault();
        navigate(a.href);
    });
    results.addEventListener('submit', event => {
        const form = event.target;
        if (!form.matches('form[role=search]')) return;
        event.preventDefault();
        const url = new URL(form.action);
        url.search = new URLSearchParams(new FormData(form));
        navigate(url.href);
    });
    window.addEventListener('popstate', () => navigate(location.href, false));
    results.addEventListener('toggle', async event => {
        const details = event.target;
        const link = details.querySelector('a[data-scans]');
        if (!details.open || !link || link.dataset.loading) return;
        link.dataset.loading = '1';
        link.textContent = 'Loading scans…';
        try {
            const response = await fetch(link.href, {cache:'no-store'});
            if (!response.ok || response.redirected) throw new Error();
            const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
            const scans = doc.querySelector('#scans');
            if (!scans) throw new Error();
            link.replaceWith(...Array.from(scans.childNodes));
        } catch {
            delete link.dataset.loading;
            link.textContent = 'Open carton scans ↗';
        }
    }, true);
}
</script>
</body>
</html>
