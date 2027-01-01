@php
    $clock = fn($ts)=>gmdate('d M, H:i:s', (int)$ts+18000);
    $issue = collect($health)->contains(fn($check)=>!$check['ok']);
@endphp
<div id="healthReport" data-alert="{{ ($issue || $paused || \App\Support\CrmMonitor::alertSeconds()) ? 'Recent failure detected' : '' }}">
    <small>{{ $clock($report['from']) }} – {{ $clock(time()) }} PKT</small>
    @foreach($paused as $carrier=>$seconds)
        <div class="note" role="alert">{{ $carrier }} tracking paused after repeated failures. Next request can retry in {{ $seconds }}s.</div>
    @endforeach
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
        <h2>Browser load by page</h2>
        <small>Full pages and CRM tabs, slowest P95 first. First byte includes network time. Background updates are excluded.</small>
        <div class="scroll"><table><thead><tr><th>Page</th><th>Loads</th><th>Avg first byte</th><th>Avg load</th><th>P95 load</th></tr></thead><tbody>
        @forelse($report['browser'] as $page=>$row)
            <tr><td><strong>{{ $page }}</strong></td><td>{{ number_format($row['count']) }}</td><td>{{ number_format($row['first']) }} ms</td><td>{{ number_format($row['avg']) }} ms</td><td class="{{ $row['p95']>=2000?'bad':'' }}">{{ number_format($row['p95']) }} ms</td></tr>
        @empty
            <tr><td colspan="5">Waiting for a browser to finish loading a CRM page.</td></tr>
        @endforelse
        </tbody></table></div>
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
</div>
