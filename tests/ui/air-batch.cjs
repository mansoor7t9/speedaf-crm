const assert = require('node:assert/strict');
const fs = require('node:fs');
const {chromium} = require('playwright');
const view=fs.readFileSync('resources/views/orders/_air_batch.blade.php','utf8')
  .replace(/@if\([^\n]*\)|@endif/g,'').replace(/<link[^>]*>/g,'').replace(/<script[^>]*><\/script>/g,'')
  .replace(/\{\{\s*route\('orders.air-batch.(\w+)'\)\s*\}\}/g,'/$1');
const css=fs.readFileSync('public/css/air-batch.css','utf8');
const js=fs.readFileSync('public/js/air-batch.js','utf8');
const make=(id,state)=>({input:{row:id,date:'2026-12-30',cn:'CN'+id,mark:'HT-MUL',packages:'10',gross:'30',size:'50 x 40 x 35',volume:'',tracking:'000123456781,000123456782',customer:'later'},state,errors:state==='fix'?['Duplicate CN tracking']:[],warnings:state==='check'?['Customer pending']:[],options:[],volume:116.67,charge:116.67,packages:10,pk:Array.from({length:10},(_,i)=>'00012345678'+i)});
(async()=>{
  const browser=await chromium.launch({headless:true});
  for(const width of [1440,390]){
    const page=await browser.newPage({viewport:{width,height:900}});
    await page.setContent('<meta name="csrf-token" content="test"><style>*{box-sizing:border-box}body{margin:0;--ink:#222;--surface:#fff;--edge:#ddd;--dim:#777;--brand:#ff7100;--accent:#a34600;--tint:#fff5ef}.modal-dialog{margin:8px auto}.modal-content{display:flex;flex-direction:column;max-height:95vh}.modal-body{overflow:auto}.modal-header,.modal-footer{display:flex;justify-content:space-between;align-items:center;gap:8px}.btn{padding:8px}.btn-close{width:20px}'+css+'</style>'+view);
    await page.evaluate(rows=>{
      window.fetch=async(url,opts)=>{
        if(url==='/commit'){
          const payload=JSON.parse(opts.body);window.sent=payload.rows;
          return {ok:true,json:async()=>({created:payload.rows.map(r=>({row:r.row,job:'JOB'+r.row}))})};
        }
        return {ok:true,json:async()=>({rows})};
      };
    },[make(2,'ready'),make(3,'check'),make(4,'fix')]);
    await page.addScriptTag({content:js});
    await page.locator('#airBatchFile').setInputFiles({name:'inbound.xlsx',mimeType:'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',buffer:Buffer.from('test')});
    await page.waitForFunction(()=>document.querySelector('#airBatchReady').textContent==='1 ready');
    assert.equal(await page.getByLabel('Select Excel row 2').isChecked(),true);
    assert.equal(await page.getByLabel('Select Excel row 3').isChecked(),false);
    assert.equal(await page.getByLabel('Select Excel row 4').isDisabled(),true);
    await page.getByLabel('Select Excel row 3').check();
    assert.equal(await page.locator('#airBatchSelected').textContent(),'2 parcels');
    assert.equal(await page.locator('#airBatchTracking').textContent(),'20 3PL numbers');
    assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),true);
    await page.screenshot({path:'test-artifacts/air-polish/batch-'+width+'.png'});
    await page.locator('#airBatchUpload').click();
    await page.waitForFunction(()=>window.sent?.length===2);
    assert.deepEqual(await page.evaluate(()=>window.sent.map(r=>r.row)),[2,3]);
    await page.close();
  }
  await browser.close();
  console.log('Air batch desktop/mobile preview, selection, and final payload passed');
})().catch(e=>{console.error(e);process.exit(1)});
