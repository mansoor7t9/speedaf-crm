<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>{{ $invNo }}</title>
@php
    
    $fmt  = fn($n, $d = 0) => number_format((float) $n, $d);
    $trim = fn($n, $d = 2) => rtrim(rtrim(number_format((float) $n, $d), '0'), '.');
    $hasBank = trim($s->bank_name . $s->account_title . $s->account_number . $s->iban) !== '';
    $rateTxt = $unit === 'all_in' ? 'All In' : 'Rs ' . $trim($rate) . ($unit === 'cbm' ? ' / CBM' : ($unit === 'piece' ? ' / Pc' : ' / KG'));
    $cnTrk   = $trackings->where('type', 'China')->pluck('no');
    $cpTrk   = $trackings->where('type', 'CPLE')->pluck('no');
    $rows    = max($cnTrk->count(), $cpTrk->count(), 1);
@endphp
<style>
@font-face { font-family:'Comfortaa'; font-weight:normal; font-style:normal; src:url('{{ public_path('fonts/Comfortaa-Regular.ttf') }}') format('truetype'); }
@font-face { font-family:'Comfortaa'; font-weight:bold; font-style:normal; src:url('{{ public_path('fonts/Comfortaa-Bold.ttf') }}') format('truetype'); }
@page { size: A4 portrait; margin: 12mm 14mm 16mm 14mm; }
body, div, table, td, th, img, p { margin:0; padding:0; }
body { font-family: 'Comfortaa', DejaVu Sans, sans-serif; font-size:9px; color:#3b1305; }
table.g { width:100%; border-collapse:collapse; margin-top:10px; table-layout:fixed; }
table.g td, table.g th { border:1px solid #fbc9b2; padding:6px 7px; vertical-align:middle; }
table.g th { background:#F84800; color:#fff; font-weight:normal; text-align:center; font-size:9.5px; border-color:#F84800; }
.title { background:#F84800; color:#fff; text-align:center; font-size:13px; letter-spacing:.5px; padding:7px; }
.lab { background:#fff0ea; color:#C73300; font-weight:bold; font-size:8.6px; }
.val { background:#fff8f5; }
.ctr { text-align:center; } .r { text-align:right; } .l { text-align:left; }
.ok { background:#dcfce7; color:#166534; text-align:center; }
.due { background:#fee2e2; color:#991b1b; text-align:center; font-weight:bold; }
.grand { background:#F84800; color:#fff; font-weight:bold; font-size:11px; text-align:center; }
.note { background:#fff0ea; color:#B33000; font-style:normal; text-align:center; font-size:8.4px; }
.mono { font-family: 'Comfortaa', DejaVu Sans, sans-serif; font-size:8.4px; }
.empty td { height:17px; background:#fff8f5; }
.head { width:100%; border-collapse:collapse; }
.head td { border:0; padding:0; vertical-align:top; }
.hline { border-top:3px solid #F84800; margin:8px 0 12px; }
.hd-l { font-size:9.6px; line-height:1.6; color:#111827; }
.hd-first { font-size:14.5px; font-weight:bold; color:#111827; margin-bottom:3px; }
.thanks { margin-top:16px; text-align:center; font-style:normal; color:#F84800; font-size:11px; font-weight:bold; border-bottom:1px solid #F84800; padding-bottom:10px; }
</style>
</head>
<body>
<table class="head">
  <tr>
    <td style="width:50%;">@if($logo)<img src="{{ $logo }}" style="width:{{ $logoW }}mm; height:{{ $logoH }}mm;">@endif</td>
    <td style="width:50%;text-align:right;" class="hd-l">
      @foreach($headerLines as $i => $hl)@if($i === 0)<div class="hd-first">{{ $hl }}</div>@else<div>{{ $hl }}</div>@endif @endforeach
    </td>
  </tr>
</table>
<div class="hline"></div>

<table class="g" style="margin-top:0;">
  <tr><td class="title" colspan="5" style="border-color:#F84800;">{{ $isSea ? 'SEA' : 'AIR' }} FREIGHT INVOICE</td></tr>
  <tr>
    <td class="lab ctr" style="width:20%;">INVOICE DATE:</td><td class="val ctr" style="width:20%;">{{ now()->format('Y-m-d') }}</td>
    <td class="val" style="width:20%;"></td>
    <td class="lab ctr" style="width:18%;">INVOICE REF:</td><td class="val ctr" style="width:22%;">{{ $invNo }}</td>
  </tr>
  <tr>
    <td class="lab ctr" style="font-size:10px;">Order #</td><td class="val ctr" colspan="2">{{ $o->sheet_job_no ?: $o->order_number }}</td>
    <td class="ok" colspan="2">{{ $statusLabel }}</td>
  </tr>
</table>

<table class="g">
  <tr><th colspan="2">BILLED TO / RECIPIENT</th><th colspan="2">SHIPMENT &amp; LOGISTICS INFO</th></tr>
  <tr>
    <td class="lab" style="width:17%;">Customer Name:</td><td class="val" style="width:33%;">{{ $customer->name ?? '-' }}</td>
    <td class="lab" style="width:20%;">Inbound Date (CN):</td><td class="val" style="width:30%;">{{ $inbound?->format('d M Y') }}</td>
  </tr>
  <tr>
    <td class="lab">Company:</td><td class="val">{{ $customer->company_name ?: '-' }}</td>
    <td class="lab">Rate Type:</td><td class="val">{{ $unitLabel }}</td>
  </tr>
  <tr>
    <td class="lab">Contact Number:</td><td class="val">{{ $customer->mobile ?: '-' }}</td>
    <td class="lab">Shipping Mark:</td><td class="val">{{ $mark ?: '-' }}</td>
  </tr>
</table>

<table class="g">
  @if($isSea)
  <tr><th class="l" style="width:17%;">PRODUCT / NAME</th><th style="width:9%;">PACKAGES / CTN</th><th style="width:10%;">GROSS WT (KG)</th><th style="width:8%;">CBM</th><th style="width:10%;">RATE TERM</th><th style="width:10%;">RATE</th><th style="width:13%;">TOTAL AMOUNT</th><th style="width:23%;">CHINA CN (CUSTOMER TRACKING)</th></tr>
  <tr>
    <td class="val">{{ $goods ?: 'Sea Cargo' }}</td><td class="val ctr">{{ $ctns }}</td><td class="val ctr">{{ $trim($gw, 2) }}</td><td class="val ctr">{{ $trim($cbm, 3) }}</td>
    <td class="val ctr">{{ $unitLabel }}</td><td class="val ctr">{{ $unit === 'all_in' ? '-' : 'Rs ' . $trim($rate) }}</td><td class="val r">Rs {{ $fmt($amount) }}</td>
    <td class="val ctr mono">{!! $cnTrk->map(fn($t) => e($t))->join('<br>') ?: '-' !!}</td>
  </tr>
  @elseif($o->air_pricing)
  <tr><th>SHIPMENT</th><th>GROSS KG</th><th>CHARGE KG</th><th>RATE / KG</th><th>AMOUNT</th></tr>
  @foreach($o->air_pricing['lines'] as $line)
  <tr><td class="val">{{ $line['name'] }}</td><td class="ctr">{{ $trim($line['gross']) }}</td><td class="ctr">{{ $trim($line['kg']) }}</td><td class="r">{{ $fmt($line['sell'],2) }}</td><td class="r">{{ $fmt($line['bill'],2) }}</td></tr>
  @endforeach
  @if($o->shipmentExtras())
  <tr><td colspan="4">Additional charges</td><td class="r">{{ $fmt($o->shipmentExtras(),2) }}</td></tr>
  @endif
  <tr><td colspan="5">{{ $ctns }} cartons · China CN {{ $cnTrk->join(', ') ?: '—' }}</td></tr>
  @else
  <tr><th class="l" style="width:19%;">PRODUCT / NAME</th><th style="width:10%;">PACKAGES / CTN</th><th style="width:12%;">CHARGE WT (KG)</th><th style="width:11%;">RATE TERM</th><th style="width:10%;">RATE</th><th style="width:14%;">TOTAL AMOUNT</th><th style="width:24%;">CHINA CN (CUSTOMER TRACKING)</th></tr>
  <tr>
    <td class="val">{{ $goods ?: 'Air Cargo' }}</td><td class="val ctr">{{ $ctns }}</td><td class="val ctr">{{ $trim($cw, 2) }}</td>
    <td class="val ctr">{{ $unitLabel }}</td><td class="val ctr">{{ $unit === 'all_in' ? '-' : 'Rs ' . $trim($rate) }}</td><td class="val r">Rs {{ $fmt($amount) }}</td>
    <td class="val ctr mono">{!! $cnTrk->map(fn($t) => e($t))->join('<br>') ?: '-' !!}</td>
  </tr>
  @endif
</table>

<table class="g" style="margin-top:0;">
  <tr>
    <th colspan="2" style="width:50%;">Payment Details</th>
    <td class="lab r" style="width:30%;background:#ffe4d9;">TOTAL AMOUNT DUE:</td>
    <td class="grand" style="width:20%;">Rs {{ $fmt($amount,$o->air_pricing?2:0) }}</td>
  </tr>
  <tr>
    <td class="lab" style="width:17%;">Bank Name:</td><td class="val">{{ $s->bank_name }}</td>
    <td class="lab r">Billing Status:</td><td class="{{ $paid ? 'ok' : 'due' }}">{{ $paid ? 'PAID' : 'PAYMENT DUE' }}</td>
  </tr>
  <tr>
    <td class="lab">Account Title</td><td class="val">{{ $s->account_title }}</td>
    <td class="note" colspan="2" rowspan="3">
      @if(trim((string) $s->payment_notice) !== '')Payment Notice:<br>{{ $s->payment_notice }}@endif
    </td>
  </tr>
  <tr><td class="lab">Account Number</td><td class="val">{{ $s->account_number }}</td></tr>
  <tr><td class="lab">IBAN Number</td><td class="val">{{ $s->iban }}</td></tr>
</table>

@php $__ft = trim((string) $s->invoice_footer); if ($__ft === '' || stripos($__ft, 'speedaf') !== false) { $__ft = 'Thank you for your business'; } @endphp
<div class="thanks">{{ $__ft }}</div>
</body>
</html>
