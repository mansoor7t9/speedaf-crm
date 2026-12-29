@extends('layouts.app')
@section('title','Attendance connector')
@section('content')
<div class="card p-4">
  @if($direct)
  <h1 class="page-title">Hikvision HTTP Listening</h1>
  <p>Open Configuration → Network → Network Service → HTTP(S). Enter these values in HTTP Listening only.</p>
  <dl>
    <dt>Event Alarm IP/Domain Name</dt><dd>opa.cple.pk</dd>
    <dt>URL · shown once</dt><dd><code class="text-break user-select-all">/hik/{{ $key }}</code></dd>
    <dt>Port</dt><dd>443</dd>
    <dt>Protocol</dt><dd>HTTPS</dd>
  </dl>
  <p>Keep this path private. Do not open it in a browser or share screenshots. Save on the terminal and test a linked employee scan. Refresh Attendance to verify.</p>
  @else
  <h1 class="page-title">Attendance sync key</h1>
  <p>Copy this key into the office connector now. It is shown once. You can revoke it in Hikvision settings.</p>
  <code class="text-break user-select-all">{{ $key }}</code>
  @endif
  <a class="mt-4" href="{{ route('hr.attendance') }}">Back to attendance</a>
</div>
@endsection
