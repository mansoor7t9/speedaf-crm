const { chromium } = require('playwright');
const fs = require('fs'), cp = require('child_process'), assert = require('node:assert/strict');
const base='d195c1b8c21730faf4535a457cc5b7f4c7c0e102';
const read=(p,before)=>before?cp.execFileSync('git',['show',base+':'+p],{encoding:'utf8'}):fs.readFileSync(p,'utf8');
const styles=s=>[...s.matchAll(/<style>([\s\S]*?)<\/style>/g)].map(m=>m[1]).join('\n');
const current=read('resources/views/orders/_results.blade.php',false);
for(const token of ['ledger-job-sort','>Charge Weight</abbr>','ledger-payment-pill','ledger-carton-badge','ledger-page-total','ledger-summary']) assert.ok(current.includes(token),token);
const head=['Job Number','Sales','Customer','PK Tracking','Gross Weight','Charge Weight','Term','Rate','Bill','Bill Status','Action'];
const keys=['job','sales','customer','pk','gross','weight','unit','rate','bill','payment','action'];
const cell=(tag,k,v)=>'<'+tag+(k==='job'?' class="sticky-l3"':k==='action'?' class="sticky-r"':' data-col="'+k+'"')+'>'+v+'</'+tag+'>';
function fixture(before){
 let css=styles(read('resources/views/layouts/app.blade.php',before))+['public/css/cple.css','public/css/workspace.css','public/css/air-orders.css','public/css/air-ledger.css'].map(p=>read(p,before)).join('\n')+styles(read('resources/views/orders/_sheet_css.blade.php',before));
 for(const name of ['Comfortaa-Regular.ttf','Comfortaa-Bold.ttf']) if(fs.existsSync('public/fonts/'+name)) css=css.replaceAll('../fonts/'+name,'data:font/ttf;base64,'+fs.readFileSync('public/fonts/'+name).toString('base64'));
 const field=(label,control)=>'<label>'+label+control+'</label>';
 const primary=before?'<label class="ledger-search">Job, tracking or phone no.<textarea rows="2" placeholder="One number per line"></textarea></label>'+field('From date','<input type="date">')+field('To date','<input type="date">')+field('Company','<select><option>All companies</option></select>')+field('Destination','<select><option>All cities</option></select>'):
 '<label class="ledger-search"><span class="visually-hidden">Job, tracking or phone no.</span><textarea name="search" rows="1" wrap="off" placeholder="Job / tracking / phone"></textarea></label>'+
 ['date_from','date_to'].map((n,i)=>'<label class="ledger-date-field"><span class="visually-hidden">'+(i?'To date':'From date')+'</span><input name="'+n+'" type="date"></label>').join('')+
 '<label><span class="visually-hidden">Company</span><select name="company"><option>All companies</option></select></label><label><span class="visually-hidden">Destination</span><select name="destination"><option>All cities</option></select></label>';
 const secondary=field('Payment','<select><option>All payments</option></select>')+field('Item','<input placeholder="Any item">')+field('Staff','<select><option>All staff</option></select>');
 const tools=before?['Search','Reset','Export','Choose columns','More','+ Add shipment'].map((x,i)=>'<button class="ledger-btn'+(i===0?' find':i===5?' shipment-picker':'')+'">'+x+'</button>').join(''):
 ['Search','Reset','Export','Choose columns','More Filters'].map((x,i)=>'<button type="button" class="ledger-btn'+(i===0?' find':'')+'" '+(i===4?'popovertarget="ledgerMore"':'')+'>'+x+'</button>').join('')+
 '<div id="ledgerMore" class="ledger-pop ledger-more-filters" popover><strong>More filters</strong><div class="ledger-extra-fields"><label>Payment<select name="payment"><option value="">All payments</option><option value="paid">Paid</option></select></label><label>Item<input name="item"></label><label>Staff<select name="employee_id"><option value="1">Ahmed</option></select></label></div><button type="button" class="ledger-btn">Apply</button></div>';
 const filterMarkup=before?'<div class="ledger-filter-row ledger-filter-primary">'+primary+'</div><div class="ledger-filter-row ledger-filter-secondary">'+secondary+'<div class="ledger-tools">'+tools+'</div></div>':'<div class="ledger-filter-row ledger-filter-primary ledger-compact-row">'+primary+'<div class="ledger-tools ledger-compact-tools">'+tools+'</div></div>';
 const headerActions=before?'<button class="ledger-btn create">+ New air order</button>':'<div class="ledger-heading-actions"><button class="ledger-btn shipment-picker">+ Add shipment</button><button class="ledger-btn create">+ New air order</button></div>';
 const tabs=['All orders 42','Booked 3','Inbound 8','Clearance 6','Outbound 2','In flight 5','Arrived 1','PK customs 5','Karachi WH 7','Payment 2','Last mile 2','Delivered 1'];
 const heads=head.map((v,i)=>cell('th',keys[i],i===0?'<span class="ledger-job-sort">Job Number <a class="quick-date-btn">↓</a></span>':i===4?'Gross':i===5?(before?'Charge':'Charge Weight'):v)).join('');
 const rows=Array.from({length:13},(_,i)=>{
 const pay=['Unpaid','Paid','Partial'][i%3],p=pay.toLowerCase();
 const vals=['<a class="job">CPLE-AIR-00'+(248+i)+'</a><div class="sub ledger-date">21 Dec</div>','Ahmed','<strong>Sample Customer '+(i+1)+'</strong><small>Electronics</small>','PK120174116018'+(i===0?('<div class="ledger-carton-line"><button class="ledger-carton-badge" popovertarget="cartons-test" title="15 cartons total · Awaiting scan 12 · Delivered 3">+14 cartons</button></div><div id="cartons-test" class="ledger-pop ledger-carton-detail" popover>15 cartons total · Awaiting scan 12 · Delivered 3</div>'):''),
 before?'39,444.85':'<span class="ledger-weight-value">39,444.85</span>',before?'<b class="ledger-weight-value">126.60</b><small class="ledger-weight-cartons">56 cartons</small>':'<span class="ledger-weight-pair"><b class="ledger-weight-value">126.60</b> <small class="ledger-weight-cartons">56 ct</small></span>','Per KG','12,500','85,750','<span class="'+'ledger-payment-pill '+'ledger-'+p+'">'+pay+'</span>','<button class="ledger-update">Update</button>'];
 return '<tr><td class="sticky-l"><input type="checkbox"></td>'+vals.map((v,j)=>cell('td',keys[j],v)).join('')+'</tr>';
 }).join('');
 const total=['Page total','','','','512,783.05',before?'512,783.05<small>195 cartons</small>':'<span class="ledger-weight-value">512,783.05</span><small class="ledger-weight-cartons">195 cartons</small>','','','1,114,750','',''];
 const summary=before?'<span><b>512,783.05 kg</b> chargeable, <b>PKR 1,114,750</b> billed</span>':'<span class="ledger-summary"><span><b>512,783.05 kg</b> chargeable</span><span><b>PKR 1,114,750</b> billed</span></span>';
 return '<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1"><style>'+css+'\n:root{--font:Comfortaa,system-ui,sans-serif;--surface:#fff;--ink:#292723;--brand:#f47720;--edge:#e8e5df;--dim:#777;--accent:#df681b} .visually-hidden{position:absolute!important;width:1px!important;height:1px!important;padding:0!important;margin:-1px!important;overflow:hidden!important;clip:rect(0,0,0,0)!important;white-space:nowrap!important;border:0!important} .top-nav{display:flex;align-items:center;padding-inline:20px;font-weight:bold;color:#f47720} </style></head><body><nav class="top-nav">CPLE CRM</nav><div class="main-content"><div class="history-bar-wrap"><a class="history-home-btn">⌂</a><div class="history-bar"><a class="history-tab current-page"><span class="tab-title">Air orders</span><span class="tab-close">×</span></a><a class="history-tab">Sea orders</a></div></div><div class="page-content" id="originPane"><div id="ordersResults" class="air-ledger"><header class="ledger-heading"><div><nav>Home › Orders › Air Orders</nav><h1>Air Orders</h1></div>'+headerActions+'</header><form id="ordersFilterForm" class="ledger-filters">'+filterMarkup+'</form><div class="ledger-strip"><nav>'+tabs.map((v,i)=>'<a class="oa-tab" '+(i===0?'aria-current="page"':'')+'>'+v+'</a>').join('')+'</nav>'+summary+'</div><div class="sheet-wrap table-scroll" tabindex="0"><table class="sheet-table"><thead><tr><th class="sticky-l"><input type="checkbox"></th>'+heads+'</tr></thead><tbody>'+rows+'</tbody><tfoot><tr '+'class="ledger-page-total"'+'><td class="sticky-l"></td>'+total.map((v,i)=>cell('td',keys[i],v)).join('')+'</tr></tfoot></table></div><footer class="ledger-pager">15 / page · Total 42</footer></div></div></div></body></html>';
}
(async()=>{
 const browser=await chromium.launch({headless:true,args:['--no-sandbox']});
 fs.mkdirSync('test-artifacts/air-polish',{recursive:true});
 try {
 for(const [w,h] of [[1600,900],[1100,768],[390,844]]) for(const before of [true,false]){
  const page=await browser.newPage({viewport:{width:w,height:h}});
  await page.setContent(fixture(before));
  await page.evaluate(()=>document.fonts.ready);
  await page.waitForTimeout(250);
  const result=await page.evaluate(()=>{
   const q=s=>document.querySelector(s), rect=s=>q(s).getBoundingClientRect();
   const widths=['gross','weight'].map(k=>rect('thead [data-col='+k+']').width);
   const cells=['gross','weight'].map(k=>q('tbody [data-col='+k+']'));
   const fits=cells.every(c=>{const n=c.querySelector('.ledger-weight-value');return !n||n.scrollWidth<=n.clientWidth+1});
   const tools=q('.ledger-compact-tools,.ledger-filter-secondary>.ledger-tools');const form=q('#ordersFilterForm');
   const footer=[...q('tfoot tr').cells],head=[...q('thead tr').cells];
   const aligned=footer.every((c,i)=>Math.abs(c.getBoundingClientRect().left-head[i].getBoundingClientRect().left)<2 && Math.abs(c.getBoundingClientRect().width-head[i].getBoundingClientRect().width)<2);
   const wrap=q('.sheet-wrap');const top=rect('thead th').top;wrap.scrollTop=150;
   const sticky=Math.abs(rect('thead th').top-top)<2;wrap.scrollTop=0;
   return {overflow:document.documentElement.scrollWidth-innerWidth,widths,fits,aligned,sticky,history:rect('.history-bar-wrap').height,toolbar:Math.round(tools.parentElement.getBoundingClientRect().right-tools.getBoundingClientRect().right),filterHeight:form.getBoundingClientRect().height,searchHeight:rect('.ledger-search textarea').height,tableHeight:wrap.clientHeight,footerBackground:getComputedStyle(q('tfoot [data-col=bill]')).backgroundColor,rateBackground:getComputedStyle(q('tbody [data-col=rate]')).backgroundColor};
  });
  console.log(JSON.stringify({w,h,before,...result}));
  if(!before){
   assert.ok(result.overflow<=1,'page overflow');assert.ok(result.widths.every(n=>n>=109.5),'weight min width');
   assert.ok(result.fits,'weight overflow');assert.ok(result.aligned,'footer aligned');assert.ok(result.sticky,'sticky header');
   if(w>=769) assert.equal(result.history,32);
   if(w>=1050){assert.ok(Math.abs(result.toolbar)<2,'right aligned tools');assert.ok(result.filterHeight>=47&&result.filterHeight<=56,'compact desktop filter height');assert.equal(result.searchHeight,36);}
  }
  const name=(before?'before':'after')+'-'+w;
  await page.screenshot({path:'test-artifacts/air-polish/'+name+'.png'});
  if(w===390){await page.locator('.sheet-wrap').evaluate(el=>el.scrollLeft=el.scrollWidth);await page.screenshot({path:'test-artifacts/air-polish/'+name+'-right.png'});}
  if(!before){await page.locator('[popovertarget=ledgerMore]').click();assert.ok(await page.locator('#ledgerMore').isVisible());await page.locator('[name=payment]').selectOption('paid');await page.locator('[name=item]').fill('sample');await page.locator('[name=search]').fill('ABC\nDEF');assert.deepEqual(await page.evaluate(()=>{const f=new FormData(document.querySelector('#ordersFilterForm'));return [f.get('payment'),f.get('item'),f.get('search')]}),['paid','sample','ABC\nDEF']);await page.screenshot({path:'test-artifacts/air-polish/'+name+'-more-filters.png'});await page.keyboard.press('Escape');}
  if(!before&&w===1600){await page.locator('.ledger-carton-badge').click();assert.ok(await page.locator('#cartons-test').isVisible());await page.keyboard.press('Escape');}
  await page.close();
 }
 } finally {await browser.close();}
})().catch(e=>{console.error(e);process.exit(1)});
