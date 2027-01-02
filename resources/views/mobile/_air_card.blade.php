@php
    $sea = $order->shipment_type === 'sea';
    $wa = preg_replace('/\D/', '', $phone);
    if (str_starts_with($wa,'00')) $wa = substr($wa,2);
    if (preg_match('/^0?3\d{9}$/D',$wa)) $wa = '92'.ltrim($wa,'0');
    $carrier = trim((string)$order->local_courier);
    $thirdParty = trim((string)$order->tcs_tracking_number);
    if ($carrier && $thirdParty && !str_starts_with(strtoupper($thirdParty),strtoupper($carrier))) {
        $thirdParty = $carrier.' '.$thirdParty;
    }
@endphp
<article class="aircard">
  <div class="airbar">
    <div>
      <strong class="state {{ $stage==='delivered'?'done':'' }}">{{ $label ?: 'Awaiting update' }}</strong>
      <small>Updated {{ $order->updated_at?->timezone('Asia/Karachi')->format('d M Y, g:i A') }}</small>
    </div>
    <div><small>Sales person</small><b>{{ $order->assignedTo?->name ?: 'Unassigned' }}</b></div>
  </div>
  <div class="airperson">
    <div><strong>{{ $order->customer?->name ?: ($order->pendingAirClient()?'Client details pending':'Customer unavailable') }}</strong>
      {{ $phone ?: 'No phone' }} · <span>{{ $sea ? 'SEA' : 'AIR' }}</span> {{ $job }}
    </div>
    @if(preg_match('/^[1-9]\d{7,14}$/D',$wa))
    <a class="whats" href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener noreferrer" aria-label="WhatsApp {{ $phone }}">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4.2 17A9.6 9.6 0 1 1 8 20.6L2 22Z"/><path fill="currentColor" stroke="none" d="M8 6.8q-2 1-1 4c1 3 4 6 8 6q2 0 2.5-2.5l-3-1.5-1.5 1.5q-2.4-1.2-3.5-3.5L11 9.5 9.5 6.8Z"/></svg>
    </a>
    @endif
    @if(!$order->pendingAirDetails())
    <a data-invoice download href="{{ route('orders.invoice-pdf',$order) }}" aria-label="Download and share invoice {{ $job }}" title="Download invoice PDF">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 2h10l4 4v16l-3.5-2-3.5 2-3.5-2L5 22Z M14 2v5h5 M9 11h6 M9 15h4"/></svg>
    </a>
    @endif
  </div>
  <div class="invoice-actions" hidden role="status"></div>
  <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;padding:0 12px;border-bottom:1px solid #eee;background:#fff9f4;font-size:12px;font-weight:700">
 <span>Transit days · {{ $order->card_days ?? '—' }}</span>
 <a data-invoice data-slip download href="{{ route('orders.invoice-pdf',['order'=>$order,'document'=>'arrival']) }}" style="color:#a54300;padding:11px 0">Inbound slip ↓</a>
</div>
<dl class="airfields">
    <div><dt>Goods name</dt><dd>{{ $goods ?: '—' }}</dd></div>
    @if($sea)
    <div><dt>Inbound date</dt><dd>{{ ($order->inbound_date ?? $order->china_received_date)?->format('d M Y') ?: '—' }}</dd></div>
    <div><dt>China warehouse</dt><dd>{{ $order->origin_city ?: '—' }}</dd></div>

    <div><dt>Container no.</dt><dd>{{ $order->container_number ?: '—' }}</dd></div>
    <div><dt>Consol no.</dt><dd @if(!$order->container_code) style="color:#78736f" @endif>{{ $order->container_code ?: 'Not added' }}</dd></div>
    <div><dt>3PL tracking</dt><dd>{{ $thirdParty ?: '—' }}</dd></div>
    <div><dt>CN tracking</dt><dd>{{ $china->join(', ') ?: '—' }}</dd></div>
    @else
    <div><dt>Inbound date</dt><dd>{{ ($order->inbound_date ?? $order->china_received_date)?->format('d M Y') ?: '—' }}</dd></div>
    <div><dt>Charge weight</dt><dd>{{ number_format((float)$order->total_chargeable_weight ?: $gross,2) }} kg</dd></div>
  <div><dt>PK tracking</dt><dd>{{ $pk->join(', ') ?: '—' }}</dd></div>
    <div><dt>3PL tracking</dt><dd>{{ $thirdParty ?: '—' }}</dd></div>
    <div style="grid-column:1/-1"><dt>CN trackings ({{ $china->count() }})</dt><dd>{{ $china->join(', ') ?: '—' }}</dd></div>
    @endif
  </dl>
  <dl class="airbill">
    <div><dt>Gross</dt><dd>{{ $gross > 0 ? ($sea ? number_format($gross,2) : rtrim(rtrim(number_format($gross,3),'0'),'.')).' kg' : '—' }}</dd></div>
    <div><dt>Cartons</dt><dd>{{ $order->card_cartons ?: '—' }}</dd></div>
    <div><dt>CBM</dt><dd>{{ $order->card_volume > 0 ? ($order->card_volume < .001 ? '<0.001' : number_format($order->card_volume,3)) : '—' }}</dd></div>
    <div><dt>Bill (PKR)</dt><dd>{{ $order->pendingAirRates() ? 'Pending' : ($bill === null ? '—' : number_format($bill, $bill == round($bill) ? 0 : 2)) }}</dd></div>
  </dl>
  @if(!$sea && $cartons && $order->cartons_count)
    <details><summary>Carton scans ({{ $order->cartons_count }})</summary>
    <div aria-live="polite"><a data-scans href="{{ route('tracking.phone',['scans'=>$order->id]) }}">View carton scans</a></div></details>
  @endif
</article>
