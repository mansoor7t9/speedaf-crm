<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#122339">
<meta name="referrer" content="no-referrer">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="CPLE Status">
<link rel="apple-touch-icon" href="{{ asset('pwa/apple-touch-icon.png') }}">
<title>Shipment status · CPLE</title>
<link rel="stylesheet" href="{{ asset('css/workspace.css') }}?v=1">
<style>
*{box-sizing:border-box}body{margin:0;background:#f3f6f9;color:#11243a;font-size:14px;line-height:1.5}
header{background:#122339;color:white;padding-top:env(safe-area-inset-top)}
.wrap,main{max-width:660px;margin:auto;padding:16px}
.row,nav,form.search{display:flex;align-items:center;justify-content:space-between;gap:10px}
.brand{font:bold italic 25px/1 Arial,sans-serif;letter-spacing:-1px;color:#ff842f}
button,input,a{font:inherit;touch-action:manipulation}button,a{border:0;background:transparent;text-decoration:none;cursor:pointer;color:inherit;min-height:44px;display:inline-flex;align-items:center;justify-content:center;font-weight:bold}
header button{color:#d9e3ee;font-size:12px}h1{font-size:24px;margin:13px 0 16px;letter-spacing:-1px}
.search{background:white;border-radius:13px;padding:5px;box-shadow:0 3px 12px #0012}
input{width:100%;min-width:0;border:0;padding:7px;color:#14243b;font-size:16px;border-radius:9px}
.search button{background:#ff781a;border-radius:9px;color:#171a25;padding:0 15px}
.help{font-size:12px;color:#d1dbe8;margin:10px 0 1px}
nav{padding:4px;border:1px solid #dde3ea;border-radius:13px;background:#fff;gap:4px}
nav a{flex:1;border-radius:9px;color:#48586b}
nav a[aria-current]{background:#15293e;color:#fff}
.caption{font-size:12px;font-weight:bold;color:#53657a;margin:9px 0 3px}
.caption a{color:#984009;gap:6px;padding:0 5px}
article,.empty{padding:16px;background:white;border:1px solid #dee5ed;border-radius:14px;margin-bottom:10px;overflow-wrap:anywhere}
strong{font-size:15px;letter-spacing:-.3px}.mode{font-size:11px;font-weight:700;background:#eaf2fd;color:#23568c;padding:4px 10px;border-radius:6px;letter-spacing:1px}
.sea{background:#e3f6f4;color:#176c68}
.state{display:flex;align-items:center;gap:10px;margin:13px 0 8px;font-weight:bold;font-size:15px}
.state:before{content:"";flex:none;width:9px;height:9px;background:#fb741a;border-radius:50%;box-shadow:0 0 0 4px #fff0e5;margin-left:4px}
.done:before{background:#178664;box-shadow:0 0 0 4px #dff6ed}
small,.info,summary{color:#53657a;font-size:12px}
.info{margin-top:6px}
summary{padding:12px 0 4px;cursor:pointer;font-weight:bold}
details p{font-size:12px;border-top:1px solid #eee;padding:7px 0;margin:0}
footer{padding-bottom:calc(18px + env(safe-area-inset-bottom));color:#405771;font-size:13px}
.pages a{border:1px solid #d4dce5;background:white;border-radius:9px;padding:0 14px}
#wait{position:fixed;inset:0;background:#f3f6f9dc;display:grid;place-content:center;justify-items:center;gap:10px}
#wait[hidden]{display:none}
</style>
</head>
<body>
<header>
<div class="wrap">
<div class="row"><span class="brand">CPLE</span>
<form action="{{ route('logout') }}" method="POST">@csrf<button>Sign out</button></form></div>
<h1>Shipment status</h1>
<form action="{{ route('tracking.phone') }}" method="get" class="search" role="search">
@if($mode)<input type="hidden" name="mode" value="{{ $mode }}">@endif
<input name="q" type="search" aria-label="Shipment number or mark" maxlength="100" value="{{ $search }}" placeholder="Job, tracking or mark" autocomplete="off" autocapitalize="characters" enterkeyhint="search">
<button>Search</button>
</form>
<p class="help">Search by job, CPLE, China, PK, TCS, mark or container number.</p>
</div>
</header>
<main>
<nav aria-label="Shipment type">
@foreach([''=>'All','air'=>'Air','sea'=>'Sea'] as $key=>$label)
<a href="{{ route('tracking.phone', ['mode'=>$key ?: null, 'q'=>$search !== '' ? $search : null]) }}" @if($mode===$key) aria-current="page" @endif>{{ $label }}</a>
@endforeach
</nav>
<div class="row caption">
@if($search !== '')
<a href="{{ route('tracking.phone',['mode'=>$mode ?: null]) }}">Clear search ×</a>
@else
<span>Recently updated</span>
@endif
<a href="{{ $orders->url($orders->currentPage()) }}"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 11a8 8 0 1 0-2 7M20 4v7h-7"/></svg>Refresh</a>
</div>
@forelse($orders as $order)
@php
    $sea = $order->shipment_type === 'sea';
    $stage = $sea ? \App\Http\Controllers\TrackingApiController::resolveSeaStaffKey($order) : $order->status;
    $label = $sea ? \App\Http\Controllers\TrackingApiController::seaStatusLabel($stage) : $order->status_label;
    $job = $order->sheet_job_no ?: $order->order_number;
    $numbers = collect(['CPLE'=>$order->cple_tracking_number, 'Job'=>$order->order_number,
        'PK'=>$order->speedaf_tracking_number,'TCS'=>$order->tcs_tracking_number,
        'Container'=>$order->container_number,'Mark'=>$order->customer_reference])
        ->filter(fn($number)=>filled($number) && $number!==$job)->unique();
@endphp
<article>
<div class="row"><strong>{{ $job }}</strong><span class="mode {{ $sea?'sea':'' }}">{{ $sea?'SEA':'AIR' }}</span></div>
@foreach($numbers as $key=>$number)
<div class="info">{{ $key }} · {{ $number }}</div>
@endforeach
<div class="state {{ $stage==='delivered'?'done':'' }}">{{ $label ?: 'Awaiting update' }}</div>
<small>Record updated {{ $order->updated_at?->timezone('Asia/Karachi')->format('d M Y · g:i A') }} PKT</small>
@if(!$sea && $cartons && $order->cartons->isNotEmpty())
<details><summary>Carton scans ({{ $order->cartons->count() }})</summary>
@foreach($order->cartons as $box)
<p>{{ $box->speedaf_tracking_number }} · {{ $box->status ? ucwords(str_replace('_',' ',$box->status)) : 'Awaiting scan' }}</p>
@endforeach
</details>
@endif
</article>
@empty
<div class="empty">No shipments found. Check the number or try another tab.</div>
@endforelse
<div class="row pages">
@if($orders->previousPageUrl())<a href="{{ $orders->previousPageUrl() }}">← Previous</a>@endif
@if($orders->nextPageUrl())<a style="margin-left:auto" href="{{ $orders->nextPageUrl() }}">Next →</a>@endif
</div>
<footer class="row">
<span>Read-only view</span>
<form method="POST" action="{{ route('tracking.view') }}">@csrf<button name="view" value="full">Full CRM ↗</button></form>
</footer>
</main>
<div id="wait" role="status" hidden><div class="cp-ring"></div>Loading…</div>
<script>
const wait=document.getElementById('wait');
let show,reset;
function loading(){
    clearTimeout(show); clearTimeout(reset);
    show=setTimeout(()=>wait.hidden=false,160);
    reset=setTimeout(()=>wait.hidden=true,15000);
}
document.addEventListener('submit',loading);
document.addEventListener('click',e=>{if(e.target.closest('a')&&!e.metaKey&&!e.ctrlKey)loading()});
window.addEventListener('pageshow',()=>{clearTimeout(show);clearTimeout(reset);wait.hidden=true});
</script>
</body>
</html>
