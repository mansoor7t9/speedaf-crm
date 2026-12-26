<!doctype html>
<html lang="en"><head><meta charset="utf-8"><title>{{ $invNo }}</title>
<style>
@page{size:A4 portrait;margin:17mm 12mm 30mm}
body{margin:0;font:9pt/1.32 Helvetica,sans-serif;color:#201e1b}
table{border-collapse:collapse;table-layout:fixed;width:100%}
td,th{padding:0;vertical-align:middle;word-wrap:break-word}
.right{text-align:right}.muted{color:#686460}.orange{color:#9d430c}
.brand{border-bottom:2pt solid #de5a0d;margin-bottom:10pt}
.brand td{padding-bottom:16pt;line-height:1.6}
.heading{font-size:15pt;font-weight:bold;letter-spacing:1.25pt;border-left:4pt solid #ee5b10;padding-left:8pt;line-height:1.15}
.title{border-bottom:.65pt solid #d9d6d3;margin-bottom:16pt}
.title>tbody>tr>td{padding-bottom:10pt}
.meta{background:#f5f3f0;padding:6pt 8pt;font-size:8.5pt}
.box{border:.65pt solid #d9d6d3;vertical-align:top}
.cap,.total{background:#f4f2ef;font-weight:bold}
.cap{font-size:8pt;letter-spacing:.65pt;padding:6pt 9pt;border-bottom:.65pt solid #d9d6d3}
.details{padding:6pt 9pt}
.details td{padding:2.8pt 0;vertical-align:top;font-weight:bold}
.details td:first-child{color:#686460;font-weight:normal;width:33%}
.grid{margin-top:16pt;font-size:8.3pt}
.grid th{font-size:7.3pt;background:#1b1815;color:white;border:.5pt solid #1b1815;padding:8pt 2pt}
.grid td{padding:9pt 3pt;border:.55pt solid #d7d4d0}
.grid td,.grid th{text-align:right}
.grid .left{text-align:left;padding-left:5pt}.grid .num{text-align:center}
.grid tr{page-break-inside:avoid}
.words{margin:8pt 0 16pt;background:#fcf9f6;border-left:2pt solid #e46011;padding:7pt 9pt}
.summary td{border-bottom:.5pt solid #ddd9d5;padding:7pt 9pt}
.summary .pay td{background:#ef570a;color:white;font-weight:bold;padding:10pt 9pt}
.badge{border:.8pt solid;padding:3pt 7pt;font-weight:bold;letter-spacing:.7pt;font-size:8pt}
.footer{position:fixed;bottom:-20mm;left:0;right:0;border-top:.65pt solid #ddd9d5;padding-top:9pt;font-size:8.4pt;color:#605b56}
.strip{position:fixed;bottom:-30mm;left:-12mm;right:-12mm;height:2mm;background:#ef570a}
</style></head>
<body>
@php
    $money = fn($v) => number_format((float)$v, round((float)$v,2)==round((float)$v) ? 0 : 2);
    $kg = fn($v) => $v > 0 ? number_format($v,2) : '—';
    $cn = $trackings->where('type','China')->pluck('no')->join(', ');
    $number = $o->sheet_job_no ?: $o->order_number;
    $partial = !$paid && $paidAmount > 0;
    $vol = $o->volumetric_weight_kg ?? $o->volume_weight_kg ?? $o->vol_weight_kg ?? null;
    $title = $isSea ? 'SEA' : 'AIR';
    $bank = ['Bank'=>$s->bank_name,'Account title'=>$s->account_title,'Account no.'=>$s->account_number,'IBAN'=>$s->iban];
    $billing = array_filter(['Customer'=>$customer->name,'Company'=>$customer->company_name,'Contact'=>$customer->mobile,'Sales person'=>$o->assignedTo?->name]);
    $shipment = ['Order no.'=>$number,'Shipping mark'=>$mark,($isSea?'Consol no.':'PK tracking')=>($isSea?$o->container_code:$pkTracking),'Inbound date'=>$inbound?->format('d M Y'),'Status'=>$statusLabel];
    $header = $headerLines;
    if (!$header || stripos($header[0],'speedaf')!==false) $header = ['Kaixuan Supply Chain Pvt Ltd','1st Floor, JMS Tower, Railway Road, Multan','info@kaixuansupplychain.com','Help line +92 312 8619011 · www.cple.pk'];
    $footer = trim((string)$s->invoice_footer);
    if (!$footer || stripos($footer,'speedaf')!==false) $footer = 'Thank you for your business';
    $multi = !empty($rows);
    if (!$multi) $rows = [[$goods,$cn,$ctns,$gw,$isSea?$cbm:$cw,$rate,$amount]];
@endphp
<div class="strip"></div>
<div class="footer">
<strong class="orange" style="font-size:9.5pt">{{ $footer }}</strong>
<table style="margin-top:4pt"><tr><td style="width:57%">This is a computerized invoice and does not need a signature.</td>
<td class="right">Questions? Call {{ $s->company_phone ?: '+92 312 8619011' }} · www.cple.pk</td></tr></table>
</div>
<table class="brand"><tr><td style="width:39%">
@if($logo)<img src="{{ $logo }}" style="width:{{ min(60,$logoW) }}mm">
@else <strong style="font-size:30pt;color:#ed5a0a;font-style:italic">CPLE</strong> @endif
</td><td class="right muted">
@foreach($header as $i=>$line)
<div @if(!$i) style="font-size:11pt;font-weight:bold;color:#252321" @endif>{{ $line }}</div>
@endforeach
</td></tr></table>
<table class="title"><tbody><tr><td style="width:66%"><div class="heading">{{ $title }} FREIGHT INVOICE</div></td>
<td><div class="meta"><table>
<tr><td class="muted" style="width:37%">Invoice no.</td><td class="right"><b>{{ $invNo }}</b></td></tr>
<tr><td class="muted">Invoice date</td><td class="right"><b>{{ $invoiceDate->format('d M Y') }}</b></td></tr>
</table></div></td></tr></tbody></table>
<table><tr>
@foreach(['BILLED TO'=>$billing,'SHIPMENT'=>$shipment] as $section=>$fields)
@if($loop->last)<td style="width:3.5%"></td>@endif
<td class="box" style="width:48.25%"><div class="cap">{{ $section }}</div><div class="details"><table>
@foreach($fields as $key=>$value)
<tr><td>{{ $key }}</td><td @if($key==='Status') class="orange" @endif>{{ $value ?: '—' }}</td></tr>
@endforeach
</table></div></td>
@endforeach
</tr></table>
<table class="grid"><thead><tr>
<th class="num" style="width:6%">Sr no.</th><th class="left" style="width:17%">Product</th><th class="left" style="width:18%">CN tracking</th>
@if($isSea)
<th style="width:11%">Gross (kg)</th><th style="width:6%">CTN</th><th style="width:9%">CBM</th><th style="width:10%">Term</th><th style="width:10%">Rate</th>
@else
<th style="width:6%">CTN</th><th style="width:10%">Gross (kg)</th><th style="width:10%">Vol. wt (kg)</th><th style="width:11%">Charge (kg)</th><th style="width:9%">Rate / {{ $unit==='piece'?'pc':'kg' }}</th>
@endif
<th style="width:13%">Amount (Rs)</th></tr></thead><tbody>
@foreach($rows as $row)
<tr><td class="num">{{ $loop->iteration }}</td><td class="left"><b>{{ $row[0] ?: '—' }}</b></td><td class="left">{{ $row[1] ?: '—' }}</td>
@if($isSea)
<td>{{ $kg($row[3]) }}</td><td>{{ $row[2] ?: '—' }}</td><td>{{ $row[4] ? number_format($row[4],3) : '—' }}</td><td>{{ $unitLabel }}</td>
@else
<td>{{ $row[2] ?: '—' }}</td><td>{{ $kg($row[3]) }}</td><td>{{ $multi?'—':$kg($vol) }}</td><td>{{ $kg($row[4]) }}</td>
@endif
<td>{{ $unit==='all_in' || !$row[5] ? '—' : $money($row[5]) }}</td><td>{{ $money($row[6]) }}</td></tr>
@endforeach
@if($multi && $o->shipmentExtras()!=0)
<tr><td colspan="8" class="left">Additional charges</td><td>{{ $money($o->shipmentExtras()) }}</td></tr>
@endif
<tr class="total"><td></td><td class="left">Total</td><td></td>
@if($isSea)
<td>{{ $kg($gw) }}</td><td>{{ $ctns }}</td><td>{{ number_format($cbm,3) }}</td><td></td>
@else
<td>{{ $ctns }}</td><td>{{ $kg($gw) }}</td><td>{{ $kg($vol) }}</td><td>{{ $kg($cw) }}</td>
@endif
<td></td><td>{{ $money($amount) }}</td></tr></tbody></table>
@if($multi && $cn && !array_filter(array_column($rows,1)))
<div style="margin-top:7pt;word-wrap:break-word">CN tracking · {{ $cn }}</div>
@endif
<div style="page-break-inside:avoid">
<div class="words"><span class="muted">Amount in words:</span> <b>{{ \App\Support\FreightInvoice::words($amount) }}</b></div>
<table><tr><td class="box" style="width:48.25%">
<div class="cap">BANK DETAILS</div><div class="details"><table>
@foreach($bank as $key=>$value)
<tr><td>{{ $key }}</td><td>{{ $value ?: '—' }}</td></tr>
@endforeach
</table></div></td><td style="width:3.5%"></td>
<td class="box" style="width:48.25%"><table class="summary">
<tr><td class="muted" style="width:40%">Subtotal</td><td class="right">Rs {{ $money($amount) }}</td></tr>
<tr><td class="muted">Paid</td><td class="right">Rs {{ $money($paidAmount) }}</td></tr>
<tr class="pay"><td>{{ $paid?'TOTAL':'TOTAL DUE' }}</td><td class="right" style="font-size:14pt">Rs {{ $money($paid?$amount:$due) }}</td></tr>
<tr><td class="muted" style="padding:10pt 9pt">Billing status</td><td class="right"><span class="badge" style="color:{{ $paid?'#16614c':'#943c0d' }}">{{ $paid?'PAID':($partial?'PART PAID':'UNPAID') }}</span></td></tr>
</table></td></tr></table>
</div>
@if(trim((string)$s->payment_notice)!=='')
<div class="muted" style="margin-top:10pt;font-size:8pt">{{ $s->payment_notice }}</div>
@endif
</body></html>
