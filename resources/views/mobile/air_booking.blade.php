<!doctype html>
<html lang="en"><head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>New Air Order · CPLE</title>
<link rel="stylesheet" href="{{ \App\Support\PublicAssets::url('css/air-orders.css') }}">
<style>
:root{--surface:white;--paper:#f7f7f8;--edge:#e7e5e4;--dim:#66615e;--ink:#251f1a;--tint:#fff4e9;--brand:#ff7216;--accent:#a54100}
*{box-sizing:border-box}body{margin:0;background:var(--paper);color:var(--ink);line-height:1.45}
button,input,select{font:inherit}button{cursor:pointer;border:none;background:transparent;color:inherit}
[hidden],.d-none{display:none!important}
#newOrderModal .modal-dialog{max-width:760px!important;margin:auto}
#newOrderModal .modal-content{box-shadow:none}
#newOrderModal .modal-header{display:flex;align-items:center;justify-content:space-between;border-top:4px solid var(--brand);border-bottom:1px solid var(--edge);padding-top:calc(14px + env(safe-area-inset-top))}
.btn-close:after{content:'×';font-size:26px}
#newOrderModal .modal-footer{position:sticky;bottom:0;z-index:5;display:flex;align-items:center;flex-wrap:wrap;padding-bottom:calc(12px + env(safe-area-inset-bottom));box-shadow:0 -4px 18px #2717060b;border-top:1px solid var(--edge)}
#newOrderModal .modal-footer .btn{min-height:44px;border:1px solid var(--edge);font-weight:700}
#no_submitBtn{background:var(--brand);color:#24170e}button:disabled{opacity:.6}
#newOrderModalErrors{flex:1 0 100%;color:#ac251a;font-size:13px;max-height:16vh;overflow:auto}
#newOrderModal .air-columns{grid-template-columns:minmax(0,1fr)!important}
#newOrderModal .air-columns>div+div{border-left:0}
#newOrderModal :is(.form-control,.form-select){font-size:16px!important;min-height:44px;display:block}
#newOrderModal input{scroll-margin-bottom:170px}
#newOrderModal .air-pair{grid-template-columns:minmax(0,1fr) minmax(0,1fr)}
#newOrderModal .freight-add{min-height:44px}
#newOrderModal .rate-fields{grid-template-columns:repeat(2,minmax(0,1fr))}
#newOrderModal .rate-fields>label:nth-child(5){grid-row:auto;grid-column:span 2}
#newOrderModal .air-total{flex:1 0 100%;display:flex;justify-content:space-between;align-items:center}
#newOrderModal .air-total strong{font-size:16px;color:var(--accent)}
#newOrderModal .modal-footer button{flex:1}
#newOrderModal .air-equation{overflow-wrap:anywhere}
</style>@include('layouts.browser_timing')
</head>
<body>
<main>
@include('orders._new',['phoneAir'=>true])
</main>
<script>
const airList = @json(route('tracking.phone'));
async function savePhoneAir(payload,btn,errBox){
    const exits=createAirModal.querySelectorAll('[data-bs-dismiss]');
    exits.forEach(b=>b.disabled=true);
    try {
        const response=await fetch(@json(route('mobile.air.store')),{
            method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json',
            'X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},
            body:JSON.stringify(payload)
        });
        const result=await response.json();
        if(response.ok && result.success && result.order_number){
            const target=new URL(airList);
            target.searchParams.set('mode','air');
            target.searchParams.set('q',result.order_number);
            location.replace(target.href);
            return;
        }
        errBox.textContent=response.status===422 ? Object.values(result.errors||{}).flat().join(' ') || result.message :
            response.status===419 ? 'Session expired. Sign in again.' : 'Order could not be confirmed. Check Air Orders before retrying.';
    } catch {
        errBox.textContent='Connection interrupted. Check Air Orders before retrying.';
    }
    errBox.classList.remove('d-none');
    exits.forEach(b=>b.disabled=false);
    btn.disabled=false;
    btn.textContent='Create Order';
}
createAirModal.querySelectorAll('[data-bs-dismiss]').forEach(b=>b.onclick=()=>location.replace(airList+'?mode=air'));
resetNewOrderForm();
document.getElementById('no_markInbound').checked=false;
toggleNewOrderInbound();
</script>
</body></html>
