<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>{{ $invNo }}</title>
@php
    $mTop = (int) ($s->margin_top ?: 42); $mBot = (int) ($s->margin_bottom ?: 22); $mX = 14;
    $cur = 'Rs.';
    $fmt = fn($n, $d = 0) => number_format((float) $n, $d);
    $trim = fn($n, $d = 2) => rtrim(rtrim(number_format((float) $n, $d), '0'), '.');
@endphp
<style>
@page { size: A4 portrait; margin: {{ $mTop }}mm {{ $mX }}mm {{ $mBot }}mm {{ $mX }}mm; }
body, h1, div, table, td, th, img { margin:0; padding:0; }
body { font-family: DejaVu Sans, sans-serif; font-size:10px; color:#1e293b; }
.bg { position: fixed; top: -{{ $mTop }}mm; left: -{{ $mX }}mm; width: 210mm; height: 297mm; z-index: -2; }
h1 { font-size:20px; letter-spacing:2px; color:#FF6A00; }
.row { display:table; width:100%; margin-top:10px; }
.col { display:table-cell; vertical-align:top; width:50%; }
.box { border:1px solid #fed7aa; background:#fff7ed; border-radius:4px; padding:7px 9px; }
.lbl { font-size:8px; color:#9a3412; text-transform:uppercase; letter-spacing:.6px; font-weight:bold; margin-bottom:3px; }
.big { font-size:12px; font-weight:bold; }
.muted { color:#64748b; }
table.t { width:100%; border-collapse:collapse; margin-top:12px; }
table.t th { background:#FF6A00; color:#fff; font-size:9px; text-align:left; padding:6px 7px; }
table.t td { border-bottom:1px solid #e2e8f0; padding:6px 7px; font-size:9.5px; }
.r { text-align:right; } .c { text-align:center; }
.tot td { font-weight:bold; background:#fff7ed; border-top:2px solid #FF6A00; font-size:11px; }
.mono { font-family: DejaVu Sans Mono, monospace; font-size:8.8px; }
.pill { font-size:7.5px; font-weight:bold; padding:1px 5px; border-radius:8px; }
.pc { background:#ffedd5; color:#c2410c; } .pk { background:#e0e7ff; color:#3730a3; }
.bank { margin-top:14px; page-break-inside:avoid; }
.foot { margin-top:14px; font-size:8.5px; text-align:center; color:#64748b; }
</style>
</head>
<body>
@if($lh)<img class="bg" src="{{ $lh }}">@endif

<div class="row" style="margin-top:0;">
  <div class="col"><h1>INVOICE</h1></div>
  <div class="col r" style="font-size:9.5px;">
    <div><b>Invoice #:</b> {{ $invNo }}</div>
    <div><b>Date:</b> {{ now()->format('d-M-Y') }}</div>
    <div><b>Shipment:</b> {{ $isSea ? 'Sea Cargo' : 'Air Cargo' }}</div>
  </div>
</div>

<div class="row">
  <div class="col" style="padding-right:6px;">
    <div class="box">
      <div class="lbl">Bill To</div>
      <div class="big">{{ $customer->name ?? '—' }}</div>
      @if(!empty($customer->company_name))<div>{{ $customer->company_name }}</div>@endif
      @if(!empty($customer->mobile))<div class="muted">{{ $customer->mobile }}</div>@endif
    </div>
  </div>
  <div class="col" style="padding-left:6px;">
    <div class="box">
      <div class="lbl">Shipment Details</div>
      <div><b>Inbound Date:</b> {{ $inbound?->format('d-M-Y') }}</div>
      <div><b>Job #:</b> {{ $o->sheet_job_no ?: $o->order_number }}</div>
      <div><b>Rate Type:</b> {{ $unitLabel }}</div>
    </div>
  </div>
</div>

<table class="t">
  <thead><tr><th style="width:30px;">#</th><th>Tracking Number</th><th style="width:70px;">Type</th></tr></thead>
  <tbody>
  @forelse($trackings as $i => $t)
    <tr><td>{{ $i + 1 }}</td><td class="mono">{{ $t['no'] }}</td><td><span class="pill {{ $t['type'] === 'CPLE' ? 'pc' : 'pk' }}">{{ $t['type'] }}</span></td></tr>
  @empty
    <tr><td colspan="3" class="muted">No tracking numbers</td></tr>
  @endforelse
    <tr><td colspan="3" class="r"><b>Total Trackings: {{ $trackings->count() }}</b></td></tr>
  </tbody>
</table>

<table class="t">
  <thead>
  @if($isSea)
    <tr><th>Total Cartons</th><th>Total CBM</th><th>Total Gross Weight</th><th>Rate ({{ $unitLabel }})</th><th class="r">Amount</th></tr>
  @else
    <tr><th>CTN</th><th>Charge Weight</th><th>Rate ({{ $unitLabel }})</th><th class="r">Amount</th></tr>
  @endif
  </thead>
  <tbody>
  @if($isSea)
    <tr><td>{{ $ctns }}</td><td>{{ $trim($cbm, 3) }} CBM</td><td>{{ $trim($gw, 2) }} KG</td>
        <td>{{ $unit === 'all_in' ? 'All In' : $cur . ' ' . $trim($rate) }}</td><td class="r">{{ $cur }} {{ $fmt($amount) }}</td></tr>
  @else
    <tr><td>{{ $ctns }}</td><td>{{ $trim($cw, 2) }} KG</td>
        <td>{{ $cur }} {{ $trim($rate) }} / {{ $unit === 'piece' ? 'piece' : 'kg' }}</td><td class="r">{{ $cur }} {{ $fmt($amount) }}</td></tr>
  @endif
    <tr class="tot"><td colspan="{{ $isSea ? 4 : 3 }}" class="r">TOTAL PAYABLE</td><td class="r">{{ $cur }} {{ $fmt($amount) }}</td></tr>
  </tbody>
</table>

@if(trim((string) $s->bank_details) !== '')
<div class="bank box">
  <div class="lbl">Bank Account Details</div>
  <div style="line-height:1.5;">{!! nl2br(e($s->bank_details)) !!}</div>
</div>
@endif

@if(trim((string) $s->footer_note) !== '')
<div class="foot">{{ $s->footer_note }}</div>
@endif
</body>
</html>
