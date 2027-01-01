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
<link rel="preload" href="{{ \App\Support\PublicAssets::url('fonts/Comfortaa-Bold.ttf') }}" as="font" type="font/ttf" crossorigin>
<link rel="stylesheet" href="{{ \App\Support\PublicAssets::url('css/workspace.css') }}">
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
article,.empty{padding:9px 11px;background:white;border:1px solid #ede5df;border-radius:11px;margin-bottom:7px;overflow-wrap:anywhere;line-height:1.35}
.jobline,.contact{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:3px 8px}
.jobline strong{font-size:13px;letter-spacing:-.2px}
.mode{display:inline-block;font-size:10px;background:#fff1e6;color:#a64000;padding:3px 5px;border-radius:5px;vertical-align:middle}
.state{display:flex;align-items:center;gap:5px;font-weight:bold;font-size:12px;color:#9a3d00}
.state:before{content:"";flex:none;width:7px;height:7px;background:#fb741a;border-radius:50%}
.done{color:#14634f}.done:before{background:#178664}
small,.info,summary{color:#73665e;font-size:12px}
article>small{display:block;font-size:10.5px;margin-top:5px}
summary{padding:8px 0 3px;cursor:pointer;font-weight:bold}
details p{font-size:12px;border-top:1px solid #eee;padding:7px 0;margin:0}
footer{padding-bottom:calc(18px + env(safe-area-inset-bottom));color:#634f42;font-size:13px}
.pages a{border:1px solid #ece1d9;background:white;border-radius:9px;padding:0 14px}
#wait{position:fixed;top:12px;left:50%;transform:translateX(-50%);padding:10px 16px;border-radius:16px;box-shadow:0 3px 20px #0002;background:white;pointer-events:none;z-index:10;display:grid;place-content:center;justify-items:center;gap:10px}
#wait[hidden]{display:none}
#more{padding-top:12px}
#more[hidden]{display:none}
.dates{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin-bottom:12px}
label{display:block;font-size:12px;font-weight:bold;color:#655246;min-width:0}
#more input{display:block;min-height:44px;background:#fffaf6;border:1px solid #e7d8ce;margin-top:4px;appearance:none;max-width:100%}
#more button{background:#ff7316;color:#2d1606;padding-inline:16px;border-radius:9px}
#more .row{margin-top:12px}
#more a{font-size:13px;color:#a13f00}
.wrap,main{padding:5px 9px}
.brand{width:74px}
.wrap h1{margin:0;font-size:14px;letter-spacing:-.4px}
.wrap>div:first-child button,.caption a{min-height:32px;padding:0 3px;font-size:11px}
.search{margin-top:3px;padding:2px;gap:3px;box-shadow:none;border-radius:10px}
.search button{min-height:34px;font-size:12px;padding:0 10px;border-radius:7px}
#filters{background:#fff1e5;color:#973b00;gap:3px;min-width:36px;padding:0 7px}
.modes{padding:2px;font-size:12px;border-radius:9px}
.modes a{min-height:29px;border-radius:7px}
.stages{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(65px,100%),1fr));gap:1px;padding:1px;margin-top:5px;border:0;background:#ece5df;border-radius:8px;overflow:hidden}
.stages a{flex-direction:column;min-width:0;min-height:32px;line-height:1.15;gap:1px;padding:3px 1px;font-size:10.5px;color:#61564d;background:white;text-align:center;overflow-wrap:anywhere}
.stages b{font-size:11px;color:#28241f;font-variant-numeric:tabular-nums}
.stages a[aria-current]{background:#ffe6cf;color:#8b3400;box-shadow:inset 0 -2px #ff7419}
.stages a[aria-current] b{color:inherit}
.stages a:focus-visible{outline-offset:-2px}
/* Air has exactly 12 existing stage filters: keep all 12 in a 4 × 3 grid. */
.stages-air{grid-template-columns:repeat(4,minmax(0,1fr));grid-auto-rows:minmax(44px,auto);gap:1px}
.stages-air a{min-height:44px;padding:4px 2px;font-size:11px}
.stages-air b{font-size:12px}
.search button,.modes a{min-height:44px}
.caption{margin:1px 0;flex-wrap:wrap;gap:4px;font-size:11px}
.caption span{margin-right:auto}
.chosen{display:flex;gap:6px;flex-wrap:wrap;margin-top:10px}
.chosen span{background:#ffebdc;color:#883600;padding:4px 8px;font-size:12px;border-radius:6px;overflow-wrap:anywhere}
:focus-visible{outline:2px solid #b94600;outline-offset:1px}
article{box-shadow:0 3px 10px #43210805}
@media(max-width:365px){.wrap h1{font-size:12px}.brand{width:63px}.dates{grid-template-columns:1fr}.search{gap:2px}.search button{padding-inline:10px}}
.contact{border-bottom:1px solid #f1e9e3;margin:2px 0 4px;padding-bottom:2px;min-height:29px}
.contact b{font-size:13px}
.contact a{color:#a64100;font-size:12px;gap:5px;min-height:32px}
.facts{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:3px 9px;margin-top:3px}
.info{display:flex;gap:5px;align-items:baseline}
.info span:first-child{font-size:11px;flex:none}
.info span:last-child{min-width:0;color:#362e28;font-weight:700;user-select:text}
.facts .info:last-child:nth-child(odd){grid-column:1/-1}
.measures{display:grid;grid-template-columns:1fr .85fr 1fr 1.65fr;background:#fcf8f5;border-radius:7px;margin:6px 0 3px;overflow:hidden}
.measures div{text-align:center;padding:5px 2px;min-width:0}
.measures div+div{border-left:1px solid #efe6df}
.measures dt{font-size:10px;color:#716359}
.measures dd{font-size:12px;font-weight:700;margin:2px 0 0}
.bill,.bill dt{background:#fff0e3;color:#893800}
@media(max-width:355px){.facts{grid-template-columns:1fr}.measures dd{font-size:11px}}
.aircard{padding:0;overflow:hidden;border:1px solid #e5ded7;color:#252321;font-size:13px;margin:0 0 10px;border-radius:13px}
.aircard small,.aircard dt{display:block;color:#6d655f;font-size:11px;font-weight:500}
.airbar{display:flex;justify-content:space-between;align-items:center;gap:8px;padding:9px 11px;background:#fff4eb;border-bottom:1px solid #efdfd2}
.airbar .state{font-size:13px}.airbar .state+small{margin:2px 0 0 12px}.airbar div+div{text-align:right;max-width:38%}
.airperson{display:flex;align-items:center;gap:7px;padding:11px 0;margin:0 11px;border-bottom:1px solid #eee;font-size:12px}
.airperson div{flex:1;min-width:0}.airperson strong{display:block;font-size:16px;margin-bottom:2px}
.airperson span{background:#f2f1ee;padding:2px 4px;border-radius:4px;font-size:10px;font-weight:bold}
.airperson a{width:44px;height:44px;min-height:44px;display:grid;place-items:center;color:#322f2d;border:1px solid #ddd;border-radius:50%}
.airperson .whats{background:#e6f6ed;color:#146746;border-color:transparent}
.airperson svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-linejoin:round;stroke-width:1.8}
.aircard dl{margin:0;display:grid}.aircard dd{margin:2px 0 0;font-weight:700;user-select:text}
.airfields{grid-template-columns:repeat(2,minmax(0,1fr));gap:9px 12px;padding:10px 11px 12px}
.airbill{grid-template-columns:1fr .88fr .85fr 1.17fr;border-top:1px solid #e5e1dc;background:#f6f5f2;font-variant-numeric:tabular-nums}
.airbill div{padding:8px clamp(4px,2vw,11px);min-width:0}.airbill div+div{border-left:1px solid #e5e1dc}
.airbill div:last-child{background:#fff4eb}.airbill div:last-child dt{color:#914511}
.aircard details{padding:0 11px 6px}
@media(max-width:360px){.aircard,.airbar .state{font-size:12px}.airperson{gap:4px;font-size:11px}.airbill dd{font-size:11px}}
.invoice-actions:not([hidden]){display:flex;align-items:center;flex-wrap:wrap;gap:8px;background:#fff8f1;padding:5px 11px;color:#753000;font-size:12px}
.invoice-actions button,.invoice-actions a{min-height:38px;background:#ffead9;color:#783500;border-radius:8px;padding:0 10px}
.airperson a[aria-busy=true]{opacity:.5;cursor:wait}
.modes a:nth-last-child(-n+2){flex:1.85}
.modes a{min-height:35px;font-size:clamp(10px,3.05vw,12px)}
#phone-attendance{font-variant-numeric:tabular-nums}
.pa-date,.pa-date form,.pa-totals,.pa-times{display:flex;align-items:center;gap:6px}
.pa-date{margin:10px 0}
.pa-date form{flex:1;min-width:0}
.pa-date input,.pa-date a,.pa-date button,.pa-month a{min-height:38px;background:white;border-radius:9px;border:1px solid #eee3db}
.pa-date input{flex:1;width:0;min-width:0;font-size:13px;padding:4px}
.pa-date a,.pa-month a{font-size:22px;width:34px}
.pa-date .pa-refresh,.pa-date button,.pa-back{font-size:12px;color:#8c3800;width:auto;padding:0 8px}
.pa-date button{background:#ffe8d7}
.pa-back{min-height:32px}
.pa-current{background:white;border:1px solid #eee3db;padding:14px;border-radius:14px}
.pa-current p,.pa-line,.pa-times,.pa-current details{font-size:12px;color:#726357;margin:4px 0}
.pa-times{border-top:1px solid #ede6df;margin-top:12px;padding-top:10px}
.pa-times div,.pa-totals div{flex:1;min-width:0}
.pa-times b{display:block;color:#211c17;font-size:clamp(12px,3.6vw,16px)}
.pa-current summary{cursor:pointer;padding-top:6px;color:#943e06}
.pa-scan{display:inline-block;padding:4px 7px;background:#f9f4ef;border-radius:6px;margin:5px 3px 0 0}
.pa-month{margin:10px 0}
.pa-totals{background:#201c19;color:white;gap:0;border-radius:13px;text-align:center;padding:13px 0}
.pa-totals div+div{border-left:1px solid #4a433d}
.pa-totals small{display:block;color:#ede1d9;font-size:clamp(10px,2.9vw,12px)}
.pa-totals strong{display:block;font-size:22px;line-height:1.25;margin-top:4px}
.pa-totals div:nth-child(3) strong{color:#ffa365}
#pa-find{width:calc(100% - 24px);background:#faf8f6;margin:0 12px 8px;border:1px solid #eee3db}
.pa-item{display:block;padding:12px;border-top:1px solid #eee9e5;font-weight:400}
.pa-item[hidden]{display:none}
.pa-item:active{background:#fff6ef}
.pa-item b,.pa-current b{overflow-wrap:anywhere}
.pa-tag{background:#f4f2f0;color:#615952;border-radius:7px;padding:5px 8px;font-size:11px;white-space:nowrap;font-weight:bold}
.pa-tag[data-state="On time"]{background:#e4f6eb;color:#17613b}
.pa-tag[data-state="Late"]{background:#fff0e2;color:#953d00}
.pa-tag[data-state="Absent"]{background:#ffeded;color:#932b29}
#sales-board{font-variant-numeric:tabular-nums;line-height:1.35}
.periods{display:flex;gap:2px;padding:5px 0;border:none;background:none}
.periods a{flex:auto;font-size:11px;min-height:34px;border-radius:7px;color:#625950;text-align:center}
.periods a[aria-current]{background:#ffe5d1;color:#883400}
.score{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));border-radius:15px;background:#1d1916;color:#fff;overflow:hidden}
.score>div{padding:11px 13px;min-width:0;overflow-wrap:anywhere}
.score>div:nth-child(even){border-left:1px solid #433d39}
.score>div:nth-child(n+3){border-top:1px solid #433d39}
.score small,.score span{display:block;color:#d6cec8;font-size:12px}
.score b{display:block;font-size:15px;margin:3px 0}
.score strong{font-size:clamp(15px,4.7vw,23px);letter-spacing:-.55px}
.score em{font-size:12px;color:#e1dbd6;font-style:normal}
.score .figure{margin:5px 0 1px;display:flex;align-items:baseline;gap:4px;flex-wrap:wrap}
.ranking{border-radius:13px;overflow:hidden;margin-top:13px;border:1px solid #e9e4df;background:white}
.ranking h2{display:flex;flex-wrap:wrap;align-items:baseline;justify-content:space-between;gap:4px;margin:0;padding:12px;font-size:16px;border-top:3px solid #ed7926}
.ranking.sea h2{border-color:#35748e}
.ranking h2 span{font-size:12px;color:#6e655e;font-weight:400}
.ranking h2 b{color:#241e19}
.ranking table{width:100%;border-collapse:collapse;table-layout:fixed;font-size:13px}
.ranking th,.ranking td{text-align:right;padding:12px 5px;border-top:1px solid #eeeae7;overflow-wrap:anywhere}
.ranking th{background:#f8f6f3;font-size:10px;text-transform:uppercase;color:#6a615b;letter-spacing:.3px;padding-block:7px}
.ranking tr>:first-child{width:10%;text-align:center;color:#71665c}
.ranking tr>:nth-child(2){width:37%;text-align:left}
.ranking tr>:nth-child(3){width:22%;font-weight:700}
.ranking tr>:last-child{padding-right:10px}
.ranking .first{background:#fff7ef;font-weight:700}
.ranking .first td:first-child{color:#ad4800}
.ranking .unassigned{color:#71665c;background:#fbfaf8}
.ranking p,.board-note{font-size:11px;color:#71665c;margin:9px 4px}
.ranking p{padding:10px;text-align:center}
@media(max-width:380px){.ranking table{font-size:11px}.periods a{font-size:10px}.score>div{padding:9px}.ranking td{padding-inline:3px}}
.wrap .phone-book-air{display:flex;align-items:center;justify-content:center;min-height:42px;padding:7px 12px;border-radius:10px;background:#ff7416;color:#24170e;font-size:13px;font-weight:700;text-align:center;text-decoration:none}
@media(max-width:355px){.wrap .phone-book-air{padding-inline:6px;font-size:12px}}
</style>
@include('layouts.browser_timing')
</head>
<body>
<div id="results">
@include($mode === 'attendance' ? 'mobile._attendance' : ($mode === 'leaderboard' ? 'mobile._leaderboard' : 'mobile._shipments'))
</div>
<div id="wait" role="status" hidden><div class="cp-ring"></div>Loading…</div>
<script>
function initFilters(){
const toggle=document.getElementById('filters'), more=document.getElementById('more');
const finder=document.getElementById('pa-find');
if(finder) finder.oninput=()=>{
    let hits=0;
    document.querySelectorAll('#phone-attendance .pa-item').forEach(item=>{
        item.hidden=!item.querySelector('b').textContent.toLowerCase().includes(finder.value.trim().toLowerCase());
        if(!item.hidden) hits++;
    });
    document.getElementById('pa-none').hidden=hits>0;
};
document.title = document.getElementById('phone-attendance') ? 'Attendance · CPLE' : document.getElementById('sales-board') ? 'Leaderboard · CPLE' : 'Shipment status · CPLE';
if (!toggle || !more) return;
function expand(show){more.hidden=!show;toggle.setAttribute('aria-expanded',String(show))}
expand(false);
toggle.onclick=()=>expand(more.hidden);
const from=more.querySelector('[name=from]'),to=more.querySelector('[name=to]');
function limitDates(){from.max=to.value;to.min=from.value}
from.onchange=to.onchange=limitDates;limitDates();
more.addEventListener('invalid',()=>expand(true),true);

}
initFilters();
const results = document.getElementById('results');
// Fetch only the selected order. Sharing requires a fresh user gesture after PDF generation.
results.addEventListener('click', async event => {
    const link = event.target.closest('a[data-invoice]');
    if (!link || !window.fetch || !URL.createObjectURL || event.ctrlKey || event.metaKey) return;
    event.preventDefault();
    if (link.hasAttribute('aria-busy')) return;
    const panel = link.closest('article').querySelector('.invoice-actions');
    link.setAttribute('aria-busy','true');
    panel.hidden = false;
    const slip = link.hasAttribute('data-slip');
    const label = slip ? 'Inbound slip' : 'Invoice';
    panel.textContent = 'Preparing '+label+'…';
    try {
        const response = await fetch(link.href,{cache:'no-store', credentials:'same-origin'});
        if (!response.ok || response.redirected || !response.headers.get('Content-Type')?.includes('application/pdf')) {
            panel.textContent = response.redirected ? 'Please sign in again.' : label+' unavailable. Check the order and customer assignment.';
            return;
        }
        const pdf = await response.blob();
        if (!pdf.size || !link.isConnected) throw new Error();
        const name = response.headers.get('Content-Disposition')?.match(/(?:INV|WAS)-[a-z0-9._-]+[.]pdf/i)?.[0] || (slip?'CPLE-inbound.pdf':'CPLE-invoice.pdf');
        const save = document.createElement('a');
        save.download = name;
        save.href = URL.createObjectURL(pdf);
        save.textContent = 'Save PDF';
        panel.replaceChildren(save);
        save.click();
        setTimeout(() => { URL.revokeObjectURL(save.href); save.remove(); }, 60000);
        if (navigator.share && navigator.canShare && window.File) {
            const files = [new File([pdf],name,{type:'application/pdf'})];
            if (navigator.canShare({files})) {
                const share = document.createElement('button');
                share.type = 'button';
                share.textContent = 'Share PDF';
                share.onclick = async () => {
                    try { await navigator.share({files, title:name}); }
                    catch (err) {
                        if (err.name !== 'AbortError') share.replaceWith('Share the PDF from Downloads.');
                    }
                };
                panel.append(share);
                return;
            }
        }
        panel.append('Share from Downloads or Files.');
    } catch {
        panel.textContent = 'Could not prepare PDF. Tap again to retry.';
    } finally {
        link.removeAttribute('aria-busy');
    }
});
const wait = document.getElementById('wait');
let pending;
async function navigate(url, push = true) {
    if (pending?.url === url && push) return;
    pending?.abort();
    const request = pending = new AbortController();
    request.url = url;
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
