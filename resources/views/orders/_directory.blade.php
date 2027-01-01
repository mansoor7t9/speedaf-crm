<script>
@php
$noCustomerJson = ($customers ?? collect())->map(function($c) {
    return ['id'=>$c->id,'name'=>$c->name,'mobile'=>$c->mobile,'company'=>$c->company_name,'code'=>$c->customer_code];
})->values()->toJson(JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
@endphp
let noCustomers = {!! $noCustomerJson !!};
let directoryRequest;
let directoryLoaded = @json(empty($lazyDirectory));
function loadOrderDirectory(){
    if(directoryLoaded)return Promise.resolve(noCustomers);
    if(!directoryRequest)directoryRequest=fetch(@json(route('orders.directory')),{
        headers:{Accept:'application/json'}, cache:'no-store'
    }).then(async r=>{
        if(!r.ok)throw Error('Could not load customers');
        const data=await r.json();
        if(!Array.isArray(data))throw Error('Could not load customers');
        noCustomers=data;directoryLoaded=true;return data;
    }).finally(()=>directoryRequest=null);
    return directoryRequest;
}
async function fillOrderCustomerSelect(select){
    if(!select)return;
    try{
        const customers=await loadOrderDirectory();
        const existing=new Set([...select.options].map(o=>o.value));
        const fragment=document.createDocumentFragment();
        for(const c of customers){
            if(existing.has(String(c.id)))continue;
            fragment.append(new Option([c.name,c.company,c.mobile].filter(Boolean).join(' — '),c.id));
        }
        select.append(fragment);
    }catch{
        // Preserve current customer and allow retry by reopening the editor.
        select.title='Customer list unavailable. Reopen the editor to retry.';
    }
}
</script>
