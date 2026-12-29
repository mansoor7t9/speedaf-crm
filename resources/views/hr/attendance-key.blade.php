@extends('layouts.app')
@section('title','Attendance connector')
@section('content')
<div class="card p-4">
  <h1 class="page-title">Attendance sync key</h1>
  <p>Copy this key into the office connector now. It is shown once. You can revoke it in Hikvision settings.</p>
  <code class="text-break user-select-all">{{ $key }}</code>
  <a class="mt-4" href="{{ route('hr.attendance') }}">Back to attendance</a>
</div>
@endsection
