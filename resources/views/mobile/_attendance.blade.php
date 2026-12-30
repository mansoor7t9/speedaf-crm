@php
    $url = fn($when,$id=null) => route('tracking.phone',array_filter(['mode'=>'attendance','day'=>$when,'employee'=>$id]));
    $member = $team && $person ? $person->id : null;
@endphp
<header>
  <div class="wrap"><div class="row">
    <img class="brand" src="{{ asset('images/branding/cple-logo.png') }}" width="103" height="32" alt="CPLE">
    <h1>{{ $team ? 'Attendance' : 'My attendance' }}</h1>
    <form action="{{ route('logout') }}" method="POST">@csrf<button>Sign out</button></form>
  </div></div>
</header>
<main id="phone-attendance">
<nav class="modes" aria-label="Mobile sections">
@if(auth()->user()->isOfficeBoy())
  <a href="{{ route('expenses.index') }}">Expenses</a>
@else
  <a href="{{ route('tracking.phone',['mode'=>'air']) }}">Air</a>
  <a href="{{ route('tracking.phone',['mode'=>'sea']) }}">Sea</a>
  <a href="{{ route('tracking.phone',['mode'=>'leaderboard']) }}">Leaderboard</a>
@endif
  <a href="{{ $url($now->toDateString()) }}" aria-current="page">Attendance</a>
</nav>
<div class="pa-date">
  @if($day > '2000-01-01')
    <a aria-label="Previous day" href="{{ $url($date->subDay()->toDateString(),$member) }}">‹</a>
  @endif
  <form role="search" method="GET" action="{{ route('tracking.phone') }}">
    <input type="hidden" name="mode" value="attendance">
    @if($member)<input type="hidden" name="employee" value="{{ $member }}">@endif
    <input type="date" name="day" aria-label="Attendance date" min="2000-01-01" max="2099-12-31" value="{{ $day }}" required>
    <button>Go</button>
  </form>
  @if($day < '2099-12-31')
    <a aria-label="Next day" href="{{ $url($date->addDay()->toDateString(),$member) }}">›</a>
  @endif
  <a class="pa-refresh" href="{{ $url($now->toDateString(),$member) }}">{{ $day === $now->toDateString() ? 'Refresh' : 'Today' }}</a>
</div>
@if(!$ready)
  <p class="empty">Attendance is awaiting setup.</p>
@else
  @if($person)
    @if($team)<a class="pa-back" href="{{ $url($day) }}">‹ All employees</a>@endif
    <section class="pa-current">
      <div class="row"><b>{{ $person->name }}</b><span class="pa-tag" data-state="{{ $daily['status'] }}">{{ $daily['badge'] }}</span></div>
      <p>{{ $date->format('l, j M Y') }} · PKT</p>
      <div class="pa-times">
        <div>First in<b>{{ $daily['first'] ?? '—' }}</b></div>
        <div>Last out<b>{{ $daily['last'] ?? '—' }}</b></div>
        <div>Hours<b>{{ $daily['hours'] }}</b></div>
      </div>
      @if($linked)
        <p>Hikvision ID · {{ $employeeCode }}</p>
      @else
        <p>No employee code. Contact your administrator.</p>
      @endif
      @if($daily['scans'])
        <details><summary>All scans ({{ count($daily['scans']) }})</summary>
          @foreach($daily['scans'] as $scan)
            <span class="pa-scan">{{ $scan['time'] }} · {{ $scan['type'] }}</span>
          @endforeach
        </details>
      @endif
    </section>
    <div class="row pa-month">
      @if($day > '2000-01-31')<a aria-label="Previous month" href="{{ $url($date->subMonthNoOverflow()->toDateString(),$member) }}">‹</a>@endif
      <b>{{ $date->format('F Y') }}</b>
      @if($day < '2099-12-01')<a aria-label="Next month" href="{{ $url($date->addMonthNoOverflow()->toDateString(),$member) }}">›</a>@endif
    </div>
  @endif
  <div class="pa-totals">
    @foreach($stats as $label=>$count)
      <div><small>{{ $label }}</small><strong>{{ $count }}</strong></div>
    @endforeach
  </div>
  <section class="ranking">
    <h2>{{ $person ? 'Scan history' : 'All employees' }} <span>{{ $person ? $date->format('M Y') : $date->format('D, j M') }}</span></h2>
    @if(!$person)
      <input id="pa-find" type="search" aria-label="Find employee" placeholder="Search employee">
      <p id="pa-none" hidden>No matching employee.</p>
    @endif
    @forelse($rows as $item)
      <a class="pa-item" href="{{ $person ? $url($item['day'],$member) : $url($day,$item['id']) }}">
        <div class="row"><b>{{ $item['label'] }}</b>
          <span class="pa-tag" data-state="{{ $item['status'] }}">{{ $item['status']==='Not counted' ? 'No code' : $item['badge'] }}</span>
        </div>
        @if($item['first'] || $item['last'])
          <div class="pa-line">In {{ $item['first'] ? substr($item['first'],0,5) : '—' }} · Out {{ $item['last'] ? substr($item['last'],0,5) : '—' }} · {{ $item['hours'] }}</div>
        @endif
      </a>
    @empty
      <p>No scans for this month.</p>
    @endforelse
  </section>
  <p class="board-note">Arrive by {{ $cutoff }} AM PKT · Hours run from the first to the last scan.
    @if(!$person) Tap an employee for monthly history. @endif
  </p>
@endif
</main>
