const { chromium } = require('playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const read = p => fs.readFileSync(p,'utf8');
const newOrder=read('resources/views/orders/_new.blade.php');
const markup=newOrder.slice(newOrder.indexOf('<div class="modal fade"'),newOrder.indexOf('<script>'))
  .replace(/@foreach[\s\S]*?@endforeach/,'<option value="1" selected>Super Admin (Me)</option>')
  .replace(/{{ now\(\)->format\('Y-m-d'\) }}/g,'2027-01-02');
const script=newOrder.split('<script>')[1].split('</script>')[0]
  .replace(/@if\(!empty\(\$phoneAir\)\)[\s\S]*?@endif/,'')
  .replace(/{{ now\(\)->format\("Y-m-d"\) }}/g,'2027-01-02')
  .replace(/{{ route\("orders.store"\) }}/g,'/orders');
const template=read('resources/views/orders/_air_rates.blade.php').match(/<template[\s\S]*?<\/template>/)[0];
const styles=':root{--ink:#1b1b1b;--surface:white;--paper:#f6f5f4;--edge:#ddd;--tint:#fff1e7;--brand:#ff7518;--accent:#ac4800;--dim:#666}*{box-sizing:border-box}body{margin:0;background:#eee}.modal-dialog{margin:12px auto}.modal-content{display:flex;flex-direction:column;max-height:calc(100dvh - 24px)}.modal-body{overflow:auto}.modal-header{display:flex;justify-content:space-between}.form-control,.form-select{display:block;width:100%;font:inherit}.modal-footer{flex:none}.d-none{display:none}'+read('public/css/air-orders.css')+read('public/css/air-rates.css');
const fixture='<!doctype html><html><head><meta name="viewport" content="width=device-width, initial-scale=1"><style>'+styles+'</style></head><body>'+template+markup+'<script>'+read('public/js/air-rates.js')+'</script><script>'+script+'</script><script>window.$={ajax:opts=>{window.requestPayload=opts.data}};resetNewOrderForm();</script></body></html>';
(async()=>{
 const browser=await chromium.launch({headless:true,args:['--no-sandbox']});
 try {
  for(const width of [1440,390]){
   const p=await browser.newPage({viewport:{width,height:900}});
   const errors=[];p.on('pageerror',e=>errors.push(e.message));
   await p.setContent(fixture);
   await p.locator('#no_deferClient').check();
   await p.locator('#no_deferRates').check();
   for(let i=1;i<10;i++) await p.locator('#addNewRate').click();
   for(let i=0;i<10;i++){
    const row=p.locator('#newRates .freight-row').nth(i);
    await row.locator('[data-rate=gross]').fill('10');
    await row.locator('[data-rate=cartons]').fill('2');
   }
   const codes=Array.from({length:20},(_,i)=>'PK'+(100000+i));
   await p.locator('#no_orderCarrier').fill(codes.slice(0,10).join(', ')+ '\n'+codes.slice(10).join('\n'));
   assert.equal(await p.locator('#no_orderCarrier').count(),1);
   assert.equal(await p.locator('#newRates [data-rate=carrier]:visible').count(),0);
   assert.match(await p.locator('#airTrackingCount').innerText(),/20 numbers/);
   await p.evaluate(()=>submitNewOrder());
   const payload=await p.evaluate(()=>window.requestPayload);
   assert.equal(payload.lines.length,10);
   assert.equal(payload.inbound_speedaf_tracking,codes.join('\n'));
   assert.equal(payload.lines.filter(x=>x.carrier).length,0);
   assert.equal(payload.defer_rates,'1');
   assert.equal(payload.defer_client,'1');
   assert.equal(payload.chargeable_weight_kg,100);
   assert.equal(errors.length,0,errors.join(';'));
   const layout=await p.evaluate(()=>({width:innerWidth,doc:document.documentElement.scrollWidth,body:document.querySelector('.modal-body').scrollWidth,client:document.querySelector('.modal-body').clientWidth}));
   assert.ok(layout.doc<=width+1,JSON.stringify(layout));
   assert.ok(layout.body<=layout.client+1,JSON.stringify(layout));
   await p.evaluate(()=>{resetNewOrderForm();});
   const row=p.locator('#newRates .freight-row').first();
   await row.locator('[data-rate=gross]').fill('10');
   await row.locator('[data-rate=sell]').fill('3000');
   await row.locator('[data-rate=cost]').fill('2200');
   assert.match(await p.locator('.air-line-bill output').innerText(),/30,000\.00/);
   assert.match(await p.locator('#airTotalProfit').innerText(),/8,000\.00/);
   assert.equal(await p.locator('#no_orderCarrier').inputValue(),'');
   await p.locator('#no_markInbound').uncheck();
   assert.equal(await p.locator('#no_orderCarrier').isVisible(),false);
   console.log(JSON.stringify({width,shipments:10,tracking:20,layout}));
   await p.close();
  }
 }finally{await browser.close()}
})().catch(e=>{console.error(e);process.exit(1)});
