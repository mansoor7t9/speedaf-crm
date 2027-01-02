<header>
<div class="wrap">
<div class="row"><img class="brand" src="{{ asset('images/branding/cple-logo.png') }}" width="103" height="32" alt="CPLE">
@if(auth()->user()->isAdmin() && $mode==='air')
<a class="phone-book-air" href="{{ route('mobile.air.create') }}">+ New Air Order</a>
@elseif(auth()->user()->isSalesManager())
<a style="color:#a33e00;font-weight:bold" href="{{ route('booking.new',['mode'=>$mode]) }}">+ New {{ ucfirst($mode) }} order</a>
@else
<h1>Shipment status</h1>
@endif
<form action="{{ route('logout') }}" method="POST">@csrf<button>Sign out</button></form></div>
@php
    $extra = array_intersect_key($params,array_flip(['from','to','city']));
    $reset = route('tracking.phone',['mode'=>$mode ?: null]);
@endphp
<form action="{{ route('tracking.phone') }}" method="get" role="search">
@if($mode)<input type="hidden" name="mode" value="{{ $mode }}">@endif
@if($stageFilter)<input type="hidden" name="stage" value="{{ $stageFilter }}">@endif
<div class="search">
<input name="q" type="search" aria-label="Shipment number or mark" maxlength="100" value="{{ $search }}" placeholder="Job, tracking or mark" autocomplete="off" autocapitalize="characters" enterkeyhint="search">
<button>Search</button>
<button type="button" id="filters" aria-label="Date and city filters" aria-controls="more" aria-expanded="true">
<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 7h4m4 0h10M3 17h10m4 0h4"/><circle cx="9" cy="7" r="2"/><circle cx="15" cy="17" r="2"/></svg>
@if($extra)<b>{{ count($extra) }}</b>@endif</button>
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
@if(session('success'))<p role="status">{{ session('success') }}</p>@endif
<nav class="modes" aria-label="Mobile sections">
@foreach(['air'=>'Air','sea'=>'Sea'] as $key=>$label)
<a href="{{ route('tracking.phone', ['mode'=>$key ?: null]+$params) }}" @if($mode===$key) aria-current="page" @endif>{{ $label }}</a>
@endforeach
<a href="{{ route('tracking.phone',['mode'=>'leaderboard']) }}">Leaderboard</a>
<a href="{{ route('tracking.phone',['mode'=>'attendance']) }}">Attendance</a>
</nav>
<nav class="{{ $mode==='air' ? 'stages stages-air' : 'stages' }}" aria-label="Filter by shipment status">
@foreach($labels as $key=>$name)
<a href="{{ route('tracking.phone',$params+['stage'=>$stageFilter===$key ? null : $key]) }}" @if($stageFilter===$key) aria-current="page" @endif>{{ $name }} <b>{{ number_format($counts[$key] ?? 0) }}</b></a>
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
    $phone = trim((string) $order->customer?->mobile);
    $split = fn($values) => $values->filter()->flatMap(fn($v)=>preg_split('/[\s,;|]+/',trim($v),-1,PREG_SPLIT_NO_EMPTY))->unique()->values();
    $china = $split($order->items->pluck('china_tracking_number'));
    $pk = $split($order->items->pluck('speedaf_tracking_number')->prepend($order->speedaf_tracking_number));
    $goods = trim((string) $order->cargo_description);
    if ($goods === '' || strcasecmp($goods, 'Shipment') === 0) {
        $goods = $order->items->pluck('product_name')
            ->map(fn($name) => trim((string) $name))
            ->reject(fn($name) => $name === '' || strcasecmp($name, 'Shipment') === 0)
            ->uniqueStrict()->join(', ');
    }
    $gross = (float) $order->total_weight_kg;
    $bill = $order->card_bill;
@endphp
@include('mobile._air_card')
@empty
<div class="empty">No shipments found. Check the number or try another tab.</div>
@endforelse
<div class="row pages">
@if($orders->previousPageUrl())<a href="{{ $orders->previousPageUrl() }}">← Previous</a>@endif
@if($orders->nextPageUrl())<a style="margin-left:auto" href="{{ $orders->nextPageUrl() }}">Next →</a>@endif
</div>
@if(!auth()->user()->isSalesManager())
<footer class="row">
<span>{{ auth()->user()->isAdmin() && $mode==='air' ? 'Air orders' : 'Read-only view' }}</span>
<form method="POST" action="{{ route('tracking.view') }}">@csrf<button name="view" value="full">Full CRM ↗</button></form>
</footer>
@endif
</main>
