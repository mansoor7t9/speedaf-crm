@extends('layouts.app')
@section('title','System Health')
@section('content')
@php
    $clock = fn($ts)=>gmdate('d M, H:i:s', (int)$ts+18000);
    $issue = collect($health)->contains(fn($check)=>!$check['ok']);
@endphp
<style>
#health{width:100%;max-width:1280px;margin:0 auto 32px;font-size:13px;color:var(--ink,#25221f)}
#health .hd,#health .tools{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px}
#health h1{font-size:24px;font-weight:800;margin:0 0 5px}
#health h2{font-weight:800;font-size:16px;margin:0;padding:18px}
#health small{font-size:12px;opacity:.8}
#health .grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin:16px 0}
#health .box{border:1px solid #8883;border-radius:13px;background:var(--surface,var(--bs-body-bg,#fff));margin-bottom:14px;overflow:hidden}
#health .grid .box{margin:0;padding:16px}
#health .value{display:block;font-size:23px;font-weight:800;margin:6px 0}
#health .leadbox{background:#211e1c;color:#fff;border-top:3px solid #ff7618}
#health .bad{color:#cf4522;font-weight:800}
#health .good{color:#138565;font-weight:800}
#health .tools>*{background:transparent;color:inherit;border:1px solid #9996;border-radius:8px;padding:9px 12px;font-weight:700}
#health .tools button{background:#ea5a0c;border-color:#ea5a0c;color:white}
#health .scroll{overflow:auto}
#health table{width:100%;font-size:13px;white-space:nowrap;font-variant-numeric:tabular-nums}
#health th,#health td{padding:12px 18px;text-align:right;border-top:1px solid #8883}
#health th{background:#8881;font-size:12px}
#health :is(th,td):first-child{text-align:left}
#health .note{padding:14px 18px;border-left:3px solid #fa7317;background:#fc841013;margin:14px 0}
@media(max-width:780px){#health .grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}#health .grid .box{padding:12px}#health .value{font-size:19px}}
</style>
<section id="health">
    <div class="hd">
        <div><h1>System Health</h1><small>{{ $clock($report['from']) }} – {{ $clock(time()) }} PKT</small></div>
        <form class="tools" action="{{ route('system.health') }}" method="get">
            <select name="hours" aria-label="Report period">
                <option value="1" @selected($hours===1)>This hour</option>
                <option value="24" @selected($hours===24)>24 hours incl. current</option>
            </select>
            <button type="submit"><i class="bi bi-arrow-clockwise"></i> Refresh</button>
        </form>
    </div>
    @if($issue || $report['errors'] || $report['limited'])
        <div class="note" role="alert">
            @if($issue) One or more service checks failed. @endif
            @if($report['errors']) {{ number_format($report['errors']) }} server errors in this period. See recent incidents below. @endif
            @if($report['limited']) An hourly recording limit was reached. Counts are incomplete. @endif
        </div>
    @endif
    <div class="grid">
        @foreach($health as $label=>$check)
        <div class="box"><strong>{{ $label }}</strong>
            <div class="{{ $check['ok']?'good':'bad' }} mt-2">● {{ $check['ok']?'Online':'Failed' }}
            @if($label!=='Application') <small> · {{ $check['ms'] }} ms</small> @endif</div>
        </div>
        @endforeach
    </div>
    <div class="grid">
        <div class="box leadbox">Requests<strong class="value">{{ number_format($report['count']) }}</strong><small>Recorded on this server</small></div>
        <div class="box">95th percentile<strong class="value">{{ $report['count'] ? number_format($report['p95']).' ms' : '—' }}</strong><small>95% finished within this time</small></div>
        <div class="box">Slow requests<strong class="value">{{ number_format($report['slow']) }}</strong><small>2 seconds or longer</small></div>
        <div class="box">Server errors<strong class="value {{ $report['errors']?'bad':'' }}">{{ number_format($report['errors']) }}</strong><small>HTTP 5xx responses</small></div>
    </div>
    <div class="box">
        <h2>Recent incidents</h2>
        <div class="scroll"><table><thead><tr><th>Route</th><th>Time (PKT)</th><th>HTTP</th><th>Duration</th></tr></thead><tbody>
        @forelse($report['events'] as $event)
            <tr><td>{{ $event['route'] }}</td><td>{{ $clock($event['at']) }}</td><td class="{{ $event['status']>=500?'bad':'' }}">{{ $event['status'] }}</td><td>{{ number_format($event['ms']) }} ms</td></tr>
        @empty
            <tr><td colspan="4">{{ $report['count']?'No slow requests or server errors recorded.':'Waiting for requests. Refresh after using the CRM.' }}</td></tr>
        @endforelse
        </tbody></table></div>
    </div>
    <div class="box">
        <h2>Performance by route</h2>
        <div class="scroll"><table><thead><tr><th>Route</th><th>Requests</th><th>Average</th><th>P95</th><th>Slow</th><th>Errors</th></tr></thead><tbody>
        @forelse($report['pages'] as $route=>$row)
            <tr><td><strong>{{ $route }}</strong></td><td>{{ number_format($row['count']) }}</td><td>{{ number_format($row['avg']) }} ms</td><td>{{ number_format($row['p95']) }} ms</td><td>{{ $row['slow'] }}</td><td class="{{ $row['errors']?'bad':'' }}">{{ $row['errors'] }}</td></tr>
        @empty
            <tr><td colspan="6">No measurements yet.</td></tr>
        @endforelse
        </tbody></table></div>
    </div>
    <small>Server processing time for named routes. Local samples can reset on deployment. The latest 12 incidents are shown.</small>
</section>
@endsection
