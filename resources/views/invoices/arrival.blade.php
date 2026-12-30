<!doctype html>
<html lang="en"><head><meta charset="utf-8"><title>{{ $invNo }}</title>
<style>
@page{size:A4 portrait;margin:12mm 12mm 30mm}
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
.grid td{padding:6pt 3pt;border:.55pt solid #d7d4d0}
.grid td,.grid th{text-align:right}
.grid .left{text-align:left;padding-left:5pt}.grid .num{text-align:center}
.grid tr{page-break-inside:avoid}
.words{margin:8pt 0 16pt;background:#fcf9f6;border-left:2pt solid #e46011;padding:7pt 9pt}
.summary td{border-bottom:.5pt solid #ddd9d5;padding:7pt 9pt}
.summary .pay td{background:#ef570a;color:white;font-weight:bold;padding:10pt 9pt}
.badge{border:.8pt solid;padding:3pt 7pt;font-weight:bold;letter-spacing:.7pt;font-size:8pt}
.footer{position:fixed;bottom:-20mm;left:0;right:0;border-top:.65pt solid #ddd9d5;padding-top:9pt;font-size:8.4pt;color:#605b56}
.strip{position:fixed;bottom:-30mm;left:-12mm;right:-12mm;height:2mm;background:#ef570a}
.terms{margin-top:12pt;font-size:7.5pt;line-height:1.3;border:.6pt solid #ddd}
.terms th{text-align:left;background:#1b1815;color:white;letter-spacing:.5pt;padding:6pt}
.terms td{padding:5pt 6pt;border-bottom:.5pt solid #ddd;vertical-align:top}
.terms tr{page-break-inside:avoid}
</style></head>
<body>
@php
    $kg = fn($v) => $v > 0 ? number_format($v,2) : '—';
    $header = $headerLines;
    if (!$header || stripos($header[0],'speedaf')!==false) $header = ['Kaixuan Supply Chain Pvt Ltd','1st Floor, JMS Tower, Railway Road, Multan','info@kaixuansupplychain.com','Help line +92 312 8619011 · www.cple.pk'];
$terms=[
'Inspection & Handover'=>'Consignee must inspect all exterior packaging, cartons, and security tape seals prior to taking physical possession. Any outer carton damage, crushing, or seal breakage must be endorsed directly onto this slip before dispatch.',
'Lost Parcel Compensation'=>'In the event of a verified lost parcel, liability and maximum compensation is strictly capped at 1x the freight/delivery fee charged for that specific parcel.',
'Missing Items Compensation'=>'If some items are missing from a parcel, compensation is provided strictly proportional to the shipping fee on that item (e.g. if total shipping is Rs 10,000 for 10 items and 1 is missing, claim value is Rs 1,000).',
'Misdeclaration Policy'=>'Strictly ZERO compensation and NO claims will be entertained if customer misdeclares goods (e.g. declaring one product and sending other goods with it, or concealing items in packaging).',
'Dangerous & Banned Items'=>'Strictly NO claims or compensation in case of sending dangerous goods, lithium batteries without declaration, liquids, chemicals, flammable items, or legally banned products.',
'Claims Notice & Video Proof'=>'All claims must be submitted within 48 hours of cargo receipt accompanied by mandatory unboxing video footage and photographic evidence.',
'Payment & Demurrage Terms'=>'Cargo release requires 100% receipt of all freight charges. Consignees receive 5 calendar days of free warehouse storage; demurrage applies at Rs 100/carton per day thereafter.',
'Claims Support Desk'=>'For claims, disputes, or delivery inquiries, contact us on WhatsApp: +92 312 8619011 or email claims@kaixuansupplychain.com quoting your Job # and Tracking #.',
];
@endphp
<div class="strip"></div>
<div class="footer">
<strong class="orange" style="font-size:9.5pt">Thank you for shipping with CPLE</strong>
<table style="margin-top:4pt"><tr><td style="width:57%">This is a computerized slip and does not need a signature.</td>
<td class="right">Help line +92 312 8619011 · www.cple.pk</td></tr></table>
</div>
<table class="brand"><tr><td style="width:39%">
@if($logo)<img src="{{ $logo }}" style="width:{{ min(60,$logoW) }}mm">
@else <strong style="font-size:30pt;color:#ed5a0a;font-style:italic">CPLE</strong> @endif
</td><td class="right muted">
@foreach($header as $i=>$line)
<div @if(!$i) style="font-size:11pt;font-weight:bold;color:#252321" @endif>{{ $line }}</div>
@endforeach
</td></tr></table>
<table class="title"><tbody><tr><td style="width:66%"><div class="heading">WAREHOUSE ARRIVAL SLIP</div></td>
<td><div class="meta"><table>
<tr><td class="muted" style="width:37%">Slip no.</td><td class="right"><b>{{ $invNo }}</b></td></tr>
<tr><td class="muted">Inbound date</td><td class="right"><b>{{ $inbound?->format('d M Y') ?? '—' }}</b></td></tr>
</table></div></td></tr></tbody></table>
<table><tr>
@foreach(['CUSTOMER'=>$billing,($sea?'SEA PARCEL':'AIR PARCEL')=>$shipment] as $section=>$fields)
@if($loop->last)<td style="width:3.5%"></td>@endif
<td class="box" style="width:48.25%"><div class="cap">{{ $section }}</div><div class="details"><table>
@foreach($fields as $key=>$value)
<tr><td>{{ $key }}</td><td @if($key==='Status') class="orange" @endif>{{ $value ?: '—' }}</td></tr>
@endforeach
</table></div></td>
@endforeach
</tr></table>
<table class="grid"><thead><tr>
<th style="width:6%" class="num">Sr no.</th><th style="width:20%" class="left">Product</th><th style="width:24%" class="left">CN tracking</th>
<th style="width:6%">CTN</th><th style="width:17%">Carton size (cm)</th><th style="width:13%">Gross (kg)</th><th style="width:14%">{{ $sea?'CBM':'Charge wt (kg)' }}</th>
</tr></thead><tbody>
@foreach($rows as $row)
<tr><td class="num">{{ $loop->iteration }}</td><td class="left"><b>{{ $row[0] ?: '—' }}</b></td><td class="left">{{ $row[1] ?: '—' }}</td>
<td>{{ $row[2] ?: '—' }}</td><td>{{ $row[3] ?: '—' }}</td><td>{{ $kg($row[4]) }}</td><td><b>{{ $sea && $row[5] ? number_format($row[5],3) : $kg($row[5]) }}</b></td></tr>
@endforeach
<tr class="total"><td></td><td class="left">Total</td><td></td><td>{{ $ctns ?: '—' }}</td><td></td><td>{{ $kg($gross) }}</td><td>{{ $sea && $measure ? number_format($measure,3) : $kg($measure) }}</td></tr>
</tbody></table>
@if($tracking && in_array(null,array_column($rows,1)))
<div style="margin-top:5pt;word-wrap:break-word">CN tracking · {{ $tracking }}</div>
@endif
<table class="terms"><thead><tr><th colspan="2">RECEIVING TERMS, CLAIMS POLICY &amp; LOGISTICS CONDITIONS</th></tr></thead><tbody>
@foreach($terms as $title=>$body)
<tr><td style="width:24%"><b>{{ $loop->iteration }}. {{ $title }}</b></td><td style="width:76%">{{ $body }}</td></tr>
@endforeach
</tbody></table>
</body></html>
