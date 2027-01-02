const assert = require('node:assert/strict');
const fs = require('node:fs');
const cp = require('node:child_process');
const read = path => fs.readFileSync(path,'utf8');
for (const [dir,fields] of [
  ['orders',['search','date_from','date_to','company','destination','item','payment','employee_id','per_page','sort','status']],
  ['sea',['search','date_from','date_to','container_number','vessel_name','destination','status','employee_id','per_page']]
]) {
  const source=read('resources/views/'+dir+'/_results.blade.php');
  const form=source.match(/<form id="ordersFilterForm"[\s\S]*?<\/form>/)[0];
  for(const field of fields) assert.equal((form.match(new RegExp('name="'+field+'"','g'))||[]).length,1,dir+' field '+field);
  assert.equal((form.match(/class="ledger-filter-row/g)||[]).length,dir==='orders'?1:2);
  assert.match(source,/class="sheet-wrap table-scroll"/);
  assert.match(source,/class="ledger-heading"/);
  assert.match(source,/auth\(\)->user\(\)->canViewAllData\(\)/);
  assert.match(source,/data-preset="all"/);
}
for(const file of ['public/js/air-ledger.js','public/js/sea-create.js','public/js/cple.js']) cp.execFileSync(process.execPath,['--check',file]);
const layout=read('resources/views/layouts/app.blade.php');
assert.match(layout,/show\.bs\.modal/);assert.match(layout,/hidden\.bs\.modal/);
assert.match(layout,/cpleTabs\.v3\./);assert.match(layout,/crm-flash-stack/);
assert.match(read('public/css/air-ledger.css'),/\.table-scroll\s*\{/);
console.log('CPLE static UI regression checks passed');
