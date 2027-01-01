const { chromium }=require('playwright');
const fs=require('fs'),cp=require('child_process'),assert=require('assert');
const read=(path,old=false)=>old?cp.execFileSync('git',['show','origin/main:'+path],{encoding:'utf8'}):fs.readFileSync(path,'utf8');
const css=(p,old)=>read(p,old);
const extract=(s)=>[...s.matchAll(/<style>([\s\S]*?)<\/style>/g)].map(m=>m[1]).join('\n');
function fixture(mode,old,frame){
 const id=mode==='Air'?'ordersResults':'seaResults',cols=mode==='Air'?['sales','customer','stage','cn','pk','weight','bill','payment','profit']:['sales','customer','stage','cn','container','weight','cbm','bill','payment','profit'];
 const labels=['Job, tracking or phone no.','From date','To date',mode==='Air'?'Company':'Container',mode==='Air'?'Destination':'Vessel','Payment','Item','Staff'];
 const fields=labels.map((s,i)=>'<label'+(i===0?' class="ledger-search"':'')+'>'+s+(i===0?'<textarea name="search"></textarea>':i<=2?'<input type="date">':'<select><option>All</option></select>')+'</label>');
 const tools='<div class="ledger-tools">'+['Search','Reset','Export','Choose columns','Date shortcuts','Add shipment'].map(x=>'<button class="ledger-btn">'+x+'</button>').join('')+'</div>';
 const form=old?fields.slice(0,7).join('')+tools:'<div class="ledger-filter-row ledger-filter-primary">'+fields.slice(0,5).join('')+'</div><div class="ledger-filter-row ledger-filter-secondary">'+fields.slice(5).join('')+tools+'</div>';
 const tr=(t,i)=>'<tr><'+t+' class="sticky-l">✓</'+t+'><'+t+' class="sticky-l3">Job '+i+'</'+t+'>'+cols.map(c=>'<'+t+' data-col="'+c+'">'+(t==='th'?c:'Sample '+i)+'</'+t+'>').join('')+'<'+t+' class="sticky-r">Update</'+t+'></tr>';
 const html='<!doctype html><html '+(frame?'class="in-tab"':'')+'><head><meta name="viewport" content="width=device-width, initial-scale=1"><style>'+extract(read('resources/views/layouts/app.blade.php',old))+css('public/css/cple.css',old)+css('public/css/workspace.css',old)+css('public/css/air-orders.css',old)+css('public/css/air-ledger.css',old)+extract(read('resources/views/orders/_sheet_css.blade.php',old))+'</style></head><body><nav class="top-nav">CPLE</nav><div class="main-content"><div class="history-bar-wrap">History</div><div class="page-content" id="originPane"><div id="'+id+'" class="air-ledger">'+(!old?'<header class="ledger-heading"><div><nav>Home › Orders</nav><h1>'+mode+' Orders</h1></div><button class="ledger-btn create">New order</button></header>':'')+'<form id="ordersFilterForm" class="ledger-filters">'+form+'</form><div class="ledger-strip"><nav>'+Array.from({length:12},(_,i)=>'<a class="oa-tab" '+(i===0?'aria-current="page"':'')+'>Stage '+i+'</a>').join('')+'</nav><span>200 kg • PKR 125000 billed</span></div><div class="sheet-wrap '+(!old?'table-scroll':'')+'" tabindex="0"><table class="sheet-table"><thead>'+tr('th','')+'</thead><tbody>'+Array.from({length:45},(_,i)=>tr('td',i)).join('')+'</tbody></table></div><footer class="ledger-pager">Showing 45 orders · page 1</footer></div></div></div></body></html>';
 return html;
}
(async()=>{const b=await chromium.launch({headless:true,args:['--no-sandbox']});let failures=0;
for(const mode of ['Air','Sea'])for(const [width,height,frame] of [[1440,900,false],[1024,768,false],[900,700,true],[390,844,false]]){
 const p=await b.newPage({viewport:{width,height}});
 const res={};
 for(const old of [false]){
 await p.setContent(fixture(mode,old,frame));
 await p.evaluate(()=>document.fonts.ready);
 await p.evaluate(()=>Promise.all(document.getAnimations().filter(a=>a.effect.getTiming().iterations!==Infinity).map(a=>a.finished.catch(()=>{}))));
 const status=await p.evaluate(()=>{
 const w=document.querySelector('.sheet-wrap'),h=w.querySelector('th'),pane=document.querySelector('#originPane');
 const t1=h.getBoundingClientRect().top;w.scrollTop=200;const t2=h.getBoundingClientRect().top;
 return {documentOverflow:document.documentElement.scrollHeight-innerHeight,bodyHorizontal:document.documentElement.scrollWidth-innerWidth,tableHeight:w.clientHeight,tableScroll:w.scrollTop,sticky:Math.abs(t2-t1)<2,paneOverflow:pane.scrollHeight-pane.clientHeight,footer:Math.round(document.querySelector('.ledger-pager').getBoundingClientRect().bottom),rowCount:w.querySelectorAll('tbody tr').length};
 });
 res[old?'before':'after']=status;
 }
 console.log(JSON.stringify({mode,width,height,frame,...res}));
 const a=res.after;if(a.documentOverflow>1||a.bodyHorizontal>1||a.tableScroll<100||!a.sticky||a.tableHeight<110||(width>=769&&a.paneOverflow>2)){failures++}
 await p.close();
}
await b.close();process.exit(failures?1:0)})().catch(e=>{console.error(e);process.exit(1)})
