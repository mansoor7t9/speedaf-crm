const {chromium}=require('playwright');
const fs=require('fs'), assert=require('node:assert/strict');
const read=p=>fs.readFileSync(p,'utf8');
const styles=p=>[...read(p).matchAll(/<style>([\s\S]*?)<\/style>/g)].map(m=>m[1]).join('\n');
const ledger=read('public/css/air-ledger.css');
const air=read('resources/views/orders/_results.blade.php');
const status=read('resources/views/mobile/_shipments.blade.php');
assert.match(air,/data-pref-label="{{ \$label }}"/);
assert.match(air,/format\('d M'\)/);
assert.match(air,/'partial'=>'Partial'/);
assert.match(status,/'stages stages-air'/);
assert.match(read('public/js/cple-tables.js'),/dataset\.prefLabel \|\| h\.textContent\.trim\(\)/);
(async()=>{
 const browser=await chromium.launch({headless:true,args:['--no-sandbox'],...(process.env.CPLE_CHROMIUM?{executablePath:process.env.CPLE_CHROMIUM}:{})});
 try{
 for(const width of [320,390,430,660]){
  const page=await browser.newPage({viewport:{width,height:844}});
  await page.setContent('<meta name="viewport" content="width=device-width, initial-scale=1"><style>'+styles('resources/views/mobile/status.blade.php')+'</style><main><nav class="stages stages-air">'+['Booked','Inbound','Clearance','To airport','In flight','Landed','Customs','KHI WH','Payment','Last mile','Delivered','Cancelled'].map((s,i)=>'<a href="#">'+s+'<b>'+i+'</b></a>').join('')+'</nav></main>');
  const result=await page.evaluate(()=>{const links=[...document.querySelectorAll('.stages-air a')];const rows={};for(const a of links){const y=Math.round(a.getBoundingClientRect().top);rows[y]=(rows[y]||0)+1}return {rows:Object.values(rows),height:Math.min(...links.map(a=>a.getBoundingClientRect().height)),overflow:document.documentElement.scrollWidth-innerWidth}});
  assert.deepEqual(result.rows,[4,4,4]);assert.ok(result.height>=44);assert.ok(result.overflow<=1);console.log('Air mobile '+width,JSON.stringify(result));await page.close();
 }
 for(const width of [1100,1440]){
  const page=await browser.newPage({viewport:{width,height:900}});
  await page.setContent('<!doctype html><meta name="viewport" content="width=device-width, initial-scale=1"><style>:root{--ink:#222;--surface:white;--font:Arial;--brand:#f70}*{box-sizing:border-box}'+ledger+'</style><div id="ordersResults" class="air-ledger"><form id="ordersFilterForm" class="ledger-filters"><div class="ledger-filter-row ledger-filter-primary">'+['Job, tracking or phone no.','From date','To date','Company','Destination'].map((s,i)=>'<label'+(i===0?' class="ledger-search"':'')+'>'+s+(i===0?'<textarea></textarea>':'<input>')+'</label>').join('')+'</div></form><div class="sheet-wrap table-scroll"><table class="sheet-table"><thead><tr><th class="sticky-l3">Job Number</th><th data-col="weight">Weight</th><th data-col="rate">Rate</th><th data-col="payment">Bill Status</th></tr></thead><tbody><tr><td class="sticky-l3"><div class="sub ledger-date"><time>21 Dec</time></div></td><td data-col="weight">1,234.56</td><td data-col="rate">12,500.00</td><td data-col="payment"><span>Partial</span></td></tr></tbody></table></div></div>');
  const result=await page.evaluate(()=>{const inputs=[...document.querySelectorAll('.ledger-filter-primary :is(input,textarea)')];return {inputTops:inputs.map(a=>Math.round(a.getBoundingClientRect().top)),inputHeights:inputs.map(a=>Math.round(a.getBoundingClientRect().height)),date:getComputedStyle(document.querySelector('.ledger-date')).whiteSpace,badge:getComputedStyle(document.querySelector('[data-col=payment] span')).whiteSpace}});
  console.log('Air desktop '+width,JSON.stringify(result));assert.ok(Math.max(...result.inputTops)-Math.min(...result.inputTops)<=1, 'aligned inputs');assert.deepEqual(result.inputHeights,[36,36,36,36,36]);assert.equal(result.date,'nowrap');assert.equal(result.badge,'nowrap');await page.close();
 }
 }finally{await browser.close()}
})().catch(e=>{console.error(e);process.exit(1)});
