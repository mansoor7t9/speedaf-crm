const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const page = fs.readFileSync('resources/views/orders/index.blade.php','utf8');
const source = page.slice(page.indexOf('function ensureCustomerOption'),page.indexOf("document.addEventListener('click', function (e)"));
const elements = new Map();
const el = id => {
    if (!elements.has(id)) elements.set(id,{value:'',disabled:false,innerHTML:'',textContent:'',querySelectorAll(){return []},options:[],add(o){this.options.push(o)}});
    return elements.get(id);
};
const requests=[], refreshes=[], alerts=[];
let opens=0,hides=0;
const modal={show(){opens++},hide(){hides++}};
const context = vm.createContext({
    document:{getElementById:el},
    bootstrap:{Modal:{getOrCreateInstance:()=>modal,getInstance:()=>modal}},
    window:{cpSheetUrl:()=>'/orders?company=CPLE&page=2',cpLoadSheet:(url,options)=>refreshes.push([url,options])},
    Option:class {constructor(text,value){this.text=text;this.value=value}},
    FormData:class {get(){return null} delete(){} set(){}},
    fillOrderCustomerSelect(){},
    AirRates:{money:String},
    alert:message=>alerts.push(message),
    fetch:(url,options)=>new Promise((resolve,reject)=>requests.push({url,options,resolve,reject}))
});
vm.runInContext(source,context);
const order = (id,split=false)=>({id,order_number:'AIR-'+id,customer_id:id,customer_name:'Client '+id,gw:5,cw:6,rate:500,cost_rate:400,bill:3000,split});
const open = (id,split)=>context.openEditAirModal(order(id,split));
const save = ()=>context.submitEditAirOrder({preventDefault(){}});
const settle = ()=>new Promise(resolve=>setImmediate(resolve));
(async()=>{
    open(1,true);
    assert.equal(el('ea_cw').disabled,true);
    assert.equal(el('ea_orderId').value,1);
    assert.equal(save(),false);
    assert.equal(el('ea_saveBtn').disabled,true);
    save();open(2,false);
    assert.equal(requests.length,1,'duplicate submission blocked');
    assert.equal(el('ea_orderId').value,1,'cannot change order during save');
    requests[0].resolve({json:async()=>({success:true})});
    await settle();
    assert.equal(el('ea_saveBtn').disabled,false,'save button resets after success');
    assert.match(el('ea_saveBtn').innerHTML,/Save Changes/);
    assert.equal(hides,1);
    assert.equal(refreshes[0][0],'/orders?company=CPLE&page=2');
    assert.equal(refreshes[0][1].preserveScroll,true);
    assert.equal(refreshes[0][1].force,true);
    open(2,false);
    assert.equal(el('ea_orderId').value,2);
    assert.equal(el('ea_cw').disabled,false,'split weight lock resets');
    save();
    assert.match(requests[1].url,/\/2$/);
    requests[1].resolve({json:async()=>({success:true})});
    await settle();
    assert.equal(hides,2);
    assert.equal(el('ea_saveBtn').disabled,false);
    open(3,false);
    save();
    requests[2].resolve({json:async()=>({success:false,message:'Validation error'})});
    await settle();
    assert.equal(el('ea_saveBtn').disabled,false,'failed save can be retried');
    assert.deepEqual(alerts,['Validation error']);
    assert.equal(hides,2,'failure keeps modal open');
    save();
    requests[3].reject(new Error('Network error'));
    await settle();
    assert.equal(el('ea_saveBtn').disabled,false);
    assert.deepEqual(alerts,['Validation error','Network error']);
    save();
    requests[4].resolve({json:async()=>({success:true})});
    await settle();
    assert.equal(hides,3);
    assert.equal(refreshes.length,3);
    assert.equal(opens,3);
    assert.equal(el('ea_saveBtn').disabled,false);
    console.log('Air edit regression: repeated saves, duplicate guard, split fields, validation/network retries, partial refresh passed.');
})().catch(error=>{console.error(error);process.exitCode=1});
