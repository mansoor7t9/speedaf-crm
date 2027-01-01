@auth
<script>
window.addEventListener('load',()=>setTimeout(()=>{
    const nav=window.performance?.getEntriesByType?.('navigation')[0];
    const page=@json(request()->route()?->getName());
    if(!page || !nav?.loadEventEnd || nav.loadEventEnd>120000)return;
    fetch('/browser-timing',{method:'POST',keepalive:true,referrerPolicy:'no-referrer',
        headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':@json(csrf_token())},
        body:JSON.stringify({page,first:Math.round(nav.responseStart),load:Math.round(nav.loadEventEnd)})
    }).catch(()=>{});
},0),{once:true});
</script>
@endauth
