<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#ffffff">
<meta name="referrer" content="no-referrer">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="CPLE Status">
<link rel="apple-touch-icon" href="{{ asset('pwa/apple-touch-icon.png') }}">
<title>Shipment status · CPLE</title>
<link rel="stylesheet" href="{{ asset('css/workspace.css') }}?v=1">
<style>
*{box-sizing:border-box}body{margin:0;background:#faf8f6;color:#28241f;font-size:14px;line-height:1.5}
header{border-top:4px solid #ff710f;border-bottom:1px solid #eee4db;background:#ffffff;color:#261c17;padding-top:env(safe-area-inset-top)}
.wrap,main{max-width:660px;margin:auto;padding:16px}
.row,nav,.search{display:flex;align-items:center;justify-content:space-between;gap:10px}
.brand{display:block;width:103px;height:auto}
button,input,a{font:inherit;touch-action:manipulation}button,a{border:0;background:transparent;text-decoration:none;cursor:pointer;color:inherit;min-height:44px;display:inline-flex;align-items:center;justify-content:center;font-weight:bold}
header button{color:#8f3900;font-size:12px}h1{font-size:24px;margin:13px 0 16px;letter-spacing:-1px}
.search{border:1px solid #eaded4;background:white;border-radius:13px;padding:5px;box-shadow:0 3px 12px #0012}
input{width:100%;min-width:0;border:0;padding:7px;color:#28241f;font-size:16px;border-radius:9px}
.search button{background:#ff781a;border-radius:9px;color:#281609;padding:0 15px}
.help{font-size:12px;color:#76665c;margin:10px 0 1px}
nav{padding:4px;border:1px solid #eee3db;border-radius:13px;background:#fff;gap:4px}
.modes a{flex:1;border-radius:9px;color:#594d45}
.modes a[aria-current]{background:#ff7419;color:#2b1507}
.caption{font-size:12px;font-weight:bold;color:#73665e;margin:9px 0 3px}
.caption a{color:#984009;gap:6px;padding:0 5px}
article,.empty{padding:16px;background:white;border:1px solid #ede5df;border-radius:14px;margin-bottom:10px;overflow-wrap:anywhere}
strong{font-size:15px;letter-spacing:-.3px}.mode{font-size:11px;font-weight:700;background:#fff1e6;color:#a64000;padding:4px 10px;border-radius:6px;letter-spacing:1px}
.sea{background:#fff1e6;color:#a64000}
.state{display:flex;align-items:center;gap:10px;margin:13px 0 8px;font-weight:bold;font-size:15px}
.state:before{content:"";flex:none;width:9px;height:9px;background:#fb741a;border-radius:50%;box-shadow:0 0 0 4px #fff0e5;margin-left:4px}
.done:before{background:#178664;box-shadow:0 0 0 4px #dff6ed}
small,.info,summary{color:#73665e;font-size:12px}
.info{margin-top:6px}
summary{padding:12px 0 4px;cursor:pointer;font-weight:bold}
details p{font-size:12px;border-top:1px solid #eee;padding:7px 0;margin:0}
footer{padding-bottom:calc(18px + env(safe-area-inset-bottom));color:#634f42;font-size:13px}
.pages a{border:1px solid #ece1d9;background:white;border-radius:9px;padding:0 14px}
#wait{position:fixed;inset:0;background:#faf8f6dc;display:grid;place-content:center;justify-items:center;gap:10px}
#wait[hidden]{display:none}
.head h1{margin:10px 0;font-size:21px}
.head button{gap:6px;background:#fff1e7;color:#973b00;border-radius:10px;padding:0 12px;min-height:40px}
.head{margin-bottom:9px}
#more{padding-top:12px}
#more[hidden]{display:none}
.dates{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin-bottom:12px}
label{display:block;font-size:12px;font-weight:bold;color:#655246;min-width:0}
#more input{display:block;min-height:44px;background:#fffaf6;border:1px solid #e7d8ce;margin-top:4px;appearance:none;max-width:100%}
#more button{background:#ff7316;color:#2d1606;padding-inline:16px;border-radius:9px}
#more .row{margin-top:12px}
#more a{font-size:13px;color:#a13f00}
.stages{overflow-x:auto;justify-content:flex-start;gap:20px;scrollbar-width:thin;scrollbar-color:#f5bd96 transparent;padding:4px 0 0;border-radius:0;border:0;border-bottom:1px solid #ebdfd6;background:transparent}
.stages a{flex:none;gap:6px;font-size:13px;color:#68594f;border-bottom:3px solid transparent}
.stages a[aria-current]{color:#ad4300;border-color:#ff6a00}
.stages b{background:#efece9;padding:2px 6px;font-size:11px;border-radius:6px}
.stages a[aria-current] b{background:#ffe1cc}
.caption{margin:4px 0;flex-wrap:wrap;gap:4px}
.caption span{margin-right:auto}
.chosen{display:flex;gap:6px;flex-wrap:wrap;margin-top:10px}
.chosen span{background:#ffebdc;color:#883600;padding:4px 8px;font-size:12px;border-radius:6px;overflow-wrap:anywhere}
:focus-visible{outline:2px solid #b94600;outline-offset:1px}
article{box-shadow:0 3px 10px #43210805}
@media(max-width:365px){.wrap,main{padding:12px}.head h1{font-size:18px}.dates{grid-template-columns:1fr}.search{gap:2px}.search button{padding-inline:10px}}
</style>
</head>
<body>
<header>
<div class="wrap">
<div class="row"><img class="brand" src="{{ asset('images/branding/cple-logo.png') }}" width="103" height="32" alt="CPLE">
<form action="{{ route('logout') }}" method="POST">@csrf<button>Sign out</button></form></div>
@php
    $extra = array_intersect_key($params,array_flip(['from','to','city']));
    $reset = route('tracking.phone',['mode'=>$mode ?: null]);
@endphp
<form action="{{ route('tracking.phone') }}" method="get" role="search">
<div class="row head">
<h1>Shipment status</h1>
<button type="button" id="filters" aria-controls="more" aria-expanded="true">
<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 7h4m4 0h10M3 17h10m4 0h4"/><circle cx="9" cy="7" r="2"/><circle cx="15" cy="17" r="2"/></svg>
Filters{{ count($extra) ? ' ('.count($extra).')' : '' }}</button>
</div>
@if($mode)<input type="hidden" name="mode" value="{{ $mode }}">@endif
@if($stageFilter)<input type="hidden" name="stage" value="{{ $stageFilter }}">@endif
<div class="search">
<input name="q" type="search" aria-label="Shipment number or mark" maxlength="100" value="{{ $search }}" placeholder="Job, tracking or mark" autocomplete="off" autocapitalize="characters" enterkeyhint="search">
<button>Search</button>
</div>
<div id="more">
<div class="dates">
<label>Updated from · PKT<input type="date" name="from" value="{{ $params['from'] ?? '' }}"></label>
<label>Updated to · PKT<input type="date" name="to" value="{{ $params['to'] ?? '' }}"></label>
</div>
<label>Destination city<input name="city" maxlength="80" placeholder="Any city" value="{{ $params['city'] ?? '' }}"></label>
<div class="row"><a href="{{ $reset }}">Reset filters</a><button>Apply filters</button></div>
</div>
</form>
@if($extra)
<div class="chosen">
@foreach(['from'=>'From','to'=>'To','city'=>'City'] as $key=>$name)
@if(isset($extra[$key]))<span>{{ $name }} · {{ $extra[$key] }}</span>@endif
@endforeach
</div>
@endif
</div>
</header>
<main>
<nav class="modes" aria-label="Shipment type">
@foreach([''=>'All','air'=>'Air','sea'=>'Sea'] as $key=>$label)
<a href="{{ route('tracking.phone', ['mode'=>$key ?: null]+$params) }}" @if($mode===$key) aria-current="page" @endif>{{ $label }}</a>
@endforeach
</nav>
<nav class="stages" aria-label="Filter by shipment status">
@foreach([''=>'All orders'] + $labels as $key=>$name)
<a href="{{ route('tracking.phone',$params+['stage'=>$key ?: null]) }}" @if($stageFilter===$key) aria-current="page" @endif>{{ $name }} <b>{{ number_format($counts[$key] ?? 0) }}</b></a>
@endforeach
</nav>
<div class="row caption">
<span>{{ number_format($counts[$stageFilter] ?? 0) }} shipments</span>
@if($search !== '' || $extra || $stageFilter)
<a href="{{ $reset }}">Reset ×</a>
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
const toggle=document.getElementById('filters'), more=document.getElementById('more');
function expand(show){more.hidden=!show;toggle.setAttribute('aria-expanded',String(show))}
expand(false);
toggle.onclick=()=>expand(more.hidden);
const from=more.querySelector('[name=from]'),to=more.querySelector('[name=to]');
function limitDates(){from.max=to.value;to.min=from.value}
from.onchange=to.onchange=limitDates;limitDates();
more.addEventListener('invalid',()=>expand(true),true);
const strip=document.querySelector('.stages'),current=strip.querySelector('[aria-current]');
if(current)strip.scrollLeft=current.getBoundingClientRect().left-strip.getBoundingClientRect().left-(strip.clientWidth-current.offsetWidth)/2;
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
