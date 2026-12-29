@extends('layouts.app')
@section('title','Attendance')
@section('content')
@include('hr.attendance-style')
@php
  $urlFor = fn($d) => route('hr.attendance', array_filter(['day'=>$d->toDateString(),'employee'=>$person?->id]));
  $tabs = ['All'=>$rows->count(),'Present'=>$stats['Checked in'],'Late'=>$stats['Late']];
  if (!$person) $tabs += ['Absent'=>$stats['Absent'],'ID not linked'=>$stats['ID not linked']];
@endphp
<section id="at" data-period="{{ $person ? $date->format('Y-m') : $day }}">
  <header class="at-head">
    <div>
      <h1>{{ $person ? $person->name.' · '.$date->format('F Y') : 'Attendance' }}</h1>
      <div class="at-sub">{{ $terminal->label }} · Arrive by {{ ltrim($cutoff,'0') }} AM · Office ends 5:00 PM ·
        {{ !$terminal->token_hash ? 'Sync off' : ($terminal->last_received ? 'Last scan received '.substr($terminal->last_received,11) : 'Waiting for first scan') }}</div>
    </div>
    <form class="at-actions" method="get" action="{{ route('hr.attendance') }}" target="_self">
      @if($person)
        <input type="hidden" name="employee" value="{{ $person->id }}">
        <a class="at-btn" target="_self" href="{{ route('hr.attendance',['day'=>$day]) }}">Daily view</a>
      @endif
      <div class="at-calendar">
        <a class="at-btn" aria-label="Previous period" target="_self" href="{{ $urlFor($person ? $date->subMonthNoOverflow() : $date->subDay()) }}"><i class="bi bi-chevron-left"></i></a>
        <input class="at-btn" type="date" name="day" aria-label="Attendance date" value="{{ $day }}" required>
        <a class="at-btn" aria-label="Next period" target="_self" href="{{ $urlFor($person ? $date->addMonthNoOverflow() : $date->addDay()) }}"><i class="bi bi-chevron-right"></i></a>
      </div>
      <button type="button" class="at-btn" data-settings="">Hikvision settings</button>
      <button type="button" class="at-btn" id="at-export">Export</button>
      <button class="at-btn at-orange">Refresh</button>
    </form>
  </header>
  @if(session('attendance_notice'))
    <div class="alert alert-success">{{ session('attendance_notice') }}</div>
  @endif
  <div class="at-stats">
    @foreach($stats as $label=>$value)
      <div><span>{{ $label }}</span><strong>{{ $value }}</strong></div>
    @endforeach
  </div>
  @if(!$person && $unlinked->isNotEmpty())
    <details class="at-note">
      <summary><i class="bi bi-exclamation-triangle"></i>
        <span><b>{{ $unlinked->sum('total') }} unlinked {{ $unlinked->sum('total') == 1 ? 'scan' : 'scans' }}</b>
        @if($unlinked->count() === 1) from device ID {{ $unlinked->first()->employee_no }} @endif
        excluded. Link the ID to count future scans.</span><b class="at-view">View</b>
      </summary>
      @foreach($unlinked as $held)
        <div>Device ID {{ $held->employee_no }} · {{ $held->total }} received · Latest {{ substr($held->latest,11) }} PKT</div>
      @endforeach
      <button type="button" class="at-link" data-settings="">Manage device IDs</button>
    </details>
  @endif
  @if($feedback)
    <div class="alert alert-warning" role="alert">Scan not saved · {{ $feedback }}</div>
  @endif
  <div class="at-filter">
    <div class="at-tabs" role="group" aria-label="Attendance filters">
      @foreach($tabs as $label=>$value)
        <button type="button" data-filter="{{ $label }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ $label }} {{ $value }}</button>
      @endforeach
    </div>
    <input class="at-btn" id="at-search" type="search" placeholder="{{ $person ? 'Search day' : 'Search employee' }}" aria-label="Search attendance">
  </div>
  <div class="at-scroll">
    <table aria-label="Attendance">
      <thead><tr><th>{{ $person ? 'Date' : 'Employee' }}</th><th>First in</th><th>Arrival</th><th>Last out</th><th>Hours</th><th>All scans</th><th>Action</th></tr></thead>
      <tbody>
      @foreach($rows as $row)
        @php
          $user = $row['user'];
          $code = $mapping[$user->id] ?? null;
          $initials = collect(preg_split('/\s+/u',trim($user->name)))->take(2)->map(fn($s)=>mb_substr($s,0,1))->implode('');
        @endphp
        <tr data-status="{{ $row['status'] }}" data-linked="{{ $code === null ? '0' : '1' }}" data-date="{{ $row['date'] }}" data-code="{{ $code }}" data-name="{{ $user->name }}" data-label="{{ $row['label'] }}">
          <td>
            @if($person)
              <b>{{ $row['label'] }}</b>
            @else
              <div class="at-identity"><span class="at-avatar">{{ mb_strtoupper($initials) }}</span><div><b>{{ $user->name }}</b>
              <small class="{{ $code === null ? 'at-missing' : '' }}">Device ID {{ $code ?? 'not linked' }}</small></div></div>
            @endif
          </td>
          <td>{{ $row['first'] ?? '—' }}</td>
          <td><span class="at-badge">{{ $row['badge'] }}</span></td>
          <td>{{ $row['last'] ?? '—' }}</td>
          <td>{{ $row['hours'] }}</td>
          <td><div class="at-scans">
          @foreach($row['scans'] as $scan)
            <span title="{{ $scan['time'] }} {{ $scan['type'] }}">{{ substr($scan['time'],0,5) }} {{ $scan['type'] }}</span>
          @endforeach
          @if(!$row['scans'] && ($code !== null || $person)) No scan @endif
          </div></td>
          <td>
          @if($person)
            <a class="at-link" target="_self" href="{{ route('hr.attendance',['day'=>$row['date']]) }}">View day</a>
          @elseif($code === null)
            <button type="button" class="at-btn" data-settings="{{ $user->id }}">Link device ID</button>
          @else
            <a class="at-link" target="_self" href="{{ route('hr.attendance',['day'=>$day,'employee'=>$user->id]) }}">View month</a>
          @endif
          </td>
        </tr>
      @endforeach
      <tr id="at-empty" @if($rows->isNotEmpty()) hidden @endif><td colspan="7">No matching records</td></tr>
      </tbody>
    </table>
  </div>
  <footer><span id="at-total" aria-live="polite">{{ $rows->count() }}</span> of {{ $rows->count() }} {{ $person ? 'days' : 'employees' }}. First and last scans show arrival and departure. Hours show elapsed time.
    @if(!$person) Absent means no scan by 5 PM for a linked ID. @endif
  </footer>
  <dialog id="at-settings" aria-labelledby="at-title">
    <div class="at-head"><h2 id="at-title">Hikvision settings</h2><button type="button" class="at-btn" id="at-close">Close</button></div>
    @if($errors->any())
      <div class="alert alert-danger" id="at-error">{{ $errors->first() }}</div>
    @endif
  <div class="row g-4 mt-1">
    <form class="col-lg-6" method="post" target="_self" action="{{ route('hr.attendance.configure') }}">
      @csrf
      <input type="hidden" name="action" value="save">
      <label class="form-label" for="terminal-label">Office name</label>
      <input class="form-control mb-3" id="terminal-label" name="label" required maxlength="80" value="{{ old('label',$terminal->label) }}">
      <h6>Link employee IDs</h6>
      <p class="small text-muted">Enter each person’s employee number exactly as shown on the device. Leave blank to unlink. Saved changes apply to future imports.</p>
      @foreach($staff as $person)
        <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
          <label for="code-{{ $person->id }}">{{ $person->name }} <small>#{{ $person->id }}</small></label>
          <input style="max-width:160px" class="form-control" id="code-{{ $person->id }}" name="codes[{{ $person->id }}]" maxlength="32" placeholder="Device ID" value="{{ old('codes.'.$person->id,$mapping[$person->id] ?? '') }}">
        </div>
      @endforeach
      <button class="btn btn-crm mt-2">Save settings</button>
    </form>
    <div class="col-lg-6">
      <h6>Direct HTTPS · HTTP Listening</h6>
      <p class="small">Link employee IDs first. Use the private URL only on this terminal. Anyone with the URL can submit scans. The path may appear in server logs. Turn off picture uploads before connecting. Use an office connector if images must stay on site.</p>
      @if(!$terminal->token_hash)
        <form method="post" target="_self" action="{{ route('hr.attendance.configure') }}">
          @csrf
          <input type="hidden" name="action" value="direct">
          <button class="btn btn-crm">Create Hikvision URL</button>
        </form>
      @else
        <p>Sync enabled. Revoke the existing key below to switch methods or replace a lost URL.</p>
      @endif
      <hr>
      <h6>Alternative · Office connector</h6>
      <p class="small">For this method a local connector forwards verified scans over HTTPS. Create a key only when the connector is ready. Keep the device password on site.</p>
      <code class="text-break">{{ secure_url('/api/attendance/punch') }}</code>
      <details class="my-3 small"><summary>Connector format</summary>
        POST one JSON event with bearer authentication. Use in, out or scan. Retry the same event after network errors. Resolve unmapped IDs before retrying a 422.
        <code class="d-block text-break">{"employee_no":"001","time":"2026-12-01T09:00:00+05:00","direction":"in"}</code>
      </details>
      <form method="post" target="_self" action="{{ route('hr.attendance.configure') }}">
        @csrf
        <input type="hidden" name="action" value="{{ $terminal->token_hash ? 'disable' : 'issue' }}">
        <button class="btn btn-outline-secondary">{{ $terminal->token_hash ? 'Disable sync and revoke key' : 'Create sync key' }}</button>
      </form>
    </div>
  </div>
  </dialog>
</section>
<script>
(() => {
  const root = document.querySelector('#at');
  const dialog = root.querySelector('#at-settings');
  const search = root.querySelector('#at-search');
  const rows = [...root.querySelectorAll('tbody tr[data-status]')];
  const tabs = [...root.querySelectorAll('[data-filter]')];
  const day = root.querySelector('[name=day]');
  day.addEventListener('change', () => { if(day.value && day.validity.valid) day.form.requestSubmit(); });
  root.querySelectorAll('[data-settings]').forEach(btn => btn.addEventListener('click', () => {
    dialog.showModal();
    dialog.scrollTop = 0;
    const input = document.getElementById('code-' + btn.dataset.settings);
    if (input) {
      input.scrollIntoView({block:'center'});
      input.focus();
    }
  }));
  root.querySelector('#at-close').onclick = () => dialog.close();
  if (dialog.querySelector('#at-error')) dialog.showModal();
  function filter() {
    const mode = tabs.find(t => t.getAttribute('aria-pressed') === 'true').dataset.filter;
    let count = 0;
    rows.forEach(row => {
      const r = row.dataset;
      const match = mode === 'All' || mode === r.status ||
        (mode === 'Present' && ['On time','Late'].includes(r.status)) ||
        (mode === 'ID not linked' && r.linked === '0');
      row.hidden = !match || !(r.label+' '+r.code+' '+r.date).toLowerCase().includes(search.value.trim().toLowerCase());
      if(!row.hidden) count++;
    });
    root.querySelector('#at-total').textContent = count;
    root.querySelector('#at-empty').hidden = count > 0;
    root.querySelector('#at-export').disabled = !count;
  }
  tabs.forEach(btn => btn.onclick = () => {
    tabs.forEach(t => t.setAttribute('aria-pressed', String(t === btn)));
    filter();
  });
  search.addEventListener('input', filter);
  filter();
  root.querySelector('#at-export').onclick = () => {
    const data = [['Date (PKT)','Employee','Device ID','First in','Arrival','Last out','Hours','All scans']];
    rows.filter(row => !row.hidden).forEach(row => {
      const r = row.dataset;
      data.push([r.date,r.name,r.code,...[1,2,3,4].map(i=>row.cells[i].textContent.trim()),
        [...row.querySelectorAll('.at-scans span')].map(s=>s.title).join(' | ')]);
    });
    const quote = value => '"' + (/^\s*[=+\-@]/.test(value) ? "'" : '') + value.replaceAll('"','""') + '"';
    const csv = data.map(line=>line.map(quote).join(',')).join('\r\n');
    const link = document.createElement('a');
    link.download = 'CPLE-attendance-' + root.dataset.period + '.csv';
    link.href = URL.createObjectURL(new Blob(['\uFEFF',csv],{type:'text/csv;charset=utf-8'}));
    document.body.appendChild(link);
    link.click();
    link.remove();
    setTimeout(()=>URL.revokeObjectURL(link.href),30000);
  };
})();
</script>
@endsection
