@php
    $fmt = fn($value,$scale=2) => rtrim(rtrim(number_format((float)$value,$scale),'0'),'.');
    $url = fn($key) => route('tracking.phone',['mode'=>'leaderboard','period'=>$key]);
@endphp
<header>
<div class="wrap"><div class="row">
<img class="brand" src="{{ asset('images/branding/cple-logo.png') }}" width="103" height="32" alt="CPLE">
<h1>{{ $team ? 'Sales leaderboard' : 'My performance' }}</h1>
<form action="{{ route('logout') }}" method="POST">@csrf<button>Sign out</button></form>
</div></div>
</header>
<main id="sales-board">
<nav class="modes" aria-label="Mobile sections">
<a href="{{ route('tracking.phone',['mode'=>'air']) }}">Air</a>
<a href="{{ route('tracking.phone',['mode'=>'sea']) }}">Sea</a>
<a href="{{ $url($period) }}" aria-current="page">Leaderboard</a>
<a href="{{ route('tracking.phone',['mode'=>'attendance']) }}">Attendance</a>
</nav>
<nav class="periods" aria-label="Order period">
@foreach($periods as $key=>$label)
<a href="{{ $url($key) }}" @if($period===$key) aria-current="page" @endif>{{ $label }}</a>
@endforeach
</nav>
<section class="score" aria-label="Totals">
<div><small>Total weight</small><div class="figure"><strong>{{ $fmt($board['air']['kg']+$board['sea']['kg'],3) }}</strong> <em>kg</em></div></div>
<div><small>Total revenue</small><div class="figure"><em>Rs</em> <strong>{{ $fmt($board['air']['revenue']+$board['sea']['revenue']) }}</strong></div></div>
@foreach($board as $key=>$group)
<div><small>{{ ucfirst($key) }}</small><b>{{ $fmt($group['kg'],3) }} kg</b><span>Rs {{ $fmt($group['revenue']) }}</span></div>
@endforeach
</section>
@foreach($board as $key=>$group)
<section class="ranking {{ $key }}">
<h2>{{ ucfirst($key) }} <span><b>{{ $fmt($group['kg'],3) }} kg</b> · Rs {{ $fmt($group['revenue']) }}</span></h2>
@if($group['people']->isEmpty() && !$group['unassigned'])
<p>No {{ ucfirst($key) }} orders for this period.</p>
@else
<table aria-label="{{ ucfirst($key) }} performance">
<thead><tr><th scope="col">{{ $team ? '#' : '' }}</th><th scope="col">Sales person</th><th scope="col">Kg</th><th scope="col">Revenue</th></tr></thead>
<tbody>
@foreach($group['people'] as $person)
<tr class="{{ $team && $loop->first ? 'first' : '' }}">
<td>{{ $team ? $loop->iteration : '' }}</td><td>{{ $person->name ?: 'Former employee' }}</td>
<td>{{ $fmt($person->kg,3) }}</td><td>{{ $fmt($person->revenue) }}</td>
</tr>
@endforeach
@if($unassigned = $group['unassigned'])
<tr class="unassigned"><td>–</td><td>Unassigned</td><td>{{ $fmt($unassigned->kg,3) }}</td><td>{{ $fmt($unassigned->revenue) }}</td></tr>
@endif
</tbody></table>
@endif
</section>
@endforeach
<div class="row">
<p class="board-note">{{ $team ? 'Ranked by gross weight.' : 'Only your assigned orders.' }} Revenue includes unpaid bills. Cancelled orders excluded.</p>
<a href="{{ $url($period) }}" style="font-size:12px;color:#983e00">Refresh</a>
</div>
</main>
