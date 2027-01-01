@extends('layouts.app')
@section('title','Track shipment')
@section('content')
@include('tracking.style')
<div class="cple-shipment-tracker">
 <form class="tk-search" action="{{ route('tracking.search') }}" method="post" target="_self">
  @csrf
  <div class="tk-heading"><nav aria-label="Breadcrumb" class="small"><a href="{{ route('dashboard') }}">Home</a> › Tracking</nav><h1>Track shipment</h1></div>
  <select name="kind" aria-label="Search type">
   @foreach(['any'=>'Waybill / Job no.','job'=>'Job / CPLE no.','cn'=>'CN tracking','pk'=>'PK tracking','third'=>'3PL tracking','container'=>'Container no.'] as $key=>$name)
    <option value="{{ $key }}" @selected(($kind??'any')===$key)>{{ $name }}</option>
   @endforeach
  </select>
  <input type="search" aria-label="Shipment number" name="query" value="{{ $q??'' }}" maxlength="120" required placeholder="Enter a tracking or job number" @if(!isset($order)) autofocus @endif>
  <button class="go">Search</button>
 </form>
 @if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
 @if(!isset($order))
  @php $list=$matches??$recent??collect(); @endphp
  <section class="tk-panel">
   <div class="tk-title"><b>{{ isset($matches)?'Search results':'Recently updated' }}</b><span>{{ $list->count() }} shipments</span></div>
   @forelse($list as $item)
    <form method="post" action="{{ route('tracking.search') }}" target="_self" class="tk-choice">
     @csrf
     <input type="hidden" name="kind" value="job"><input type="hidden" name="query" value="{{ $item->order_number }}">
     <strong>{{ $item->sheet_job_no ?: $item->order_number }}</strong>
     <span>{{ strtoupper($item->shipment_type) }} · {{ $item->origin_city ?: 'China' }} → {{ $item->destination_city ?: 'Pakistan' }}</span>
     <span>{{ $item->shipment_type==='sea' ? \App\Http\Controllers\TrackingApiController::seaStatusLabel(\App\Http\Controllers\TrackingApiController::resolveSeaStaffKey($item)) : $item->status_label }}</span>
     <button>Track <i class="bi bi-arrow-right"></i></button>
    </form>
   @empty
    <div class="tk-pad">{{ isset($matches)?'No matching shipment. Check the number or change the search type.':'Enter a waybill or job number above.' }}</div>
   @endforelse
   @if(isset($matches) && $matches->hasPages())
   <form class="tk-pad" target="_self" action="{{ route('tracking.search') }}" method="post">
    @csrf
    <input type="hidden" name="kind" value="{{ $kind }}"><input type="hidden" name="query" value="{{ $q }}">
    @if($matches->currentPage()>1)<button name="page" value="{{ $matches->currentPage()-1 }}">Previous</button>@endif
    @if($matches->hasMorePages())<button name="page" value="{{ $matches->currentPage()+1 }}">Next</button>@endif
   </form>
   @endif
  </section>
 @else
 @php
  $job=$order->sheet_job_no ?: $order->order_number;
  $customer=$order->customer;
  $items=$order->items;
  $lines=collect($order->air_pricing['lines']??[]);
  $pk=$items->pluck('speedaf_tracking_number')->prepend($order->speedaf_tracking_number)->filter()->unique();
  $waybill=$pk->first() ?: $order->cple_tracking_number ?: $order->order_number;
  $cn=$items->pluck('china_tracking_number')->merge($lines->pluck('cn'))->filter()->flatMap(fn($n)=>preg_split('/[\s,;|]+/',$n))->filter()->unique()->join(', ');
  $tracking=['CN tracking'=>$cn,'Customer waybill'=>$order->cple_tracking_number,'PK tracking'=>$pk->join(', '),'3PL tracking'=>$order->tcs_tracking_number];
  $gross=(float)$order->total_weight_kg;
  $charge=(float)$order->total_chargeable_weight ?: ($sea?null:$gross);
  $cartons=(int)(($sea?$items->sum('cartons'):$lines->sum('cartons')) ?: $order->total_pieces ?: $items->sum('quantity'));
  $kg=fn($n)=>$n>0 ? number_format($n,2).' kg' : null;
  $money=fn($n)=>$n===null ? null : 'Rs '.number_format($n,round($n,2)==round($n)?0:2);
  $volume=$lines->sum('volume') ?: $order->volumetric_weight_kg;
  $cbm=number_format((float)$order->total_cbm,3);
  $goods=$order->cargo_description ?: $items->pluck('product_name')->filter()->unique()->join(', ') ?: $lines->pluck('name')->filter()->join(', ');
  $origin=$order->origin_city ?: 'China';
  $destination=$order->destination_city ?: 'Pakistan';
  $phone=$customer?->mobile;
  $wa=preg_replace('/\D/','',(string)($customer?->whatsapp ?: $phone));
  if (preg_match('/^0?3\d{9}$/D',$wa)) $wa='92'.ltrim($wa,'0');
  $receiver=['Name'=>$customer?->name,'Telephone'=>$phone,'City'=>$customer?->city ?: $order->destination_city,'Customer code'=>$customer?->customer_code,'Shipping mark'=>$order->customer_reference ?: $items->pluck('mark')->filter()->unique()->join(', '),'Sales person'=>$order->assignedTo?->name,'From'=>$origin,'To'=>$destination];
  $shipment=['Goods'=>$goods,'Cartons'=>$cartons?:null,'Gross weight'=>$kg($gross),'Volume weight'=>$kg($volume),'Chargeable'=>$kg($charge),'CBM'=>$cbm,'Containers'=>$order->container_number ?: '0','Inbound date'=>$inbound?->format('d M Y')];
  $count=$lines->count() ?: $items->count() ?: 1;
  $payment=$order->payment_received || $order->invoice?->status==='paid' ? 'Paid' : ((float)$order->invoice?->paid_amount>0?'Partial':'Unpaid');
  $cards=[
   ['box-seam','Cartons',$cartons?:'—','grey'],['handbag','Gross',$kg($gross),'grey'],
   $sea?['bounding-box','CBM',$cbm,'orange']:['bag','Chargeable',$kg($charge),'orange'],
   ['cash','Freight',$money($order->freight_amount),'green'],['shield','Cargo value',$money($order->cargo_value??$order->declared_value??null),'blue'],
   [$payment==='Paid'?'check-circle':'exclamation-triangle','Payment',$payment,$payment==='Paid'?'green':'orange'],
  ];
  $current=$order->history->firstWhere('new_status',$stage);
  $stamp=$current?->created_at?->copy()->timezone('Asia/Karachi')->format('d M, H:i') ?? ($stamps[$step]??null);
  $location=$current?->location ?: (in_array($step,[1,2])?'China warehouse':($step===5?'Karachi warehouse':null));
  $next=$step>=0 && $step<7 ? $labels[$step+1] : null;
  $progress=max(0,$step)*100/7;
 @endphp
 <section class="tk-panel">
  <div class="tk-hero">
   <div class="tk-id">
    <div><span class="tk-mode">{{ $sea?'SEA':'AIR' }}</span> Job {{ $job }} @if($customer?->customer_code) · {{ $customer->customer_code }} @endif</div>
    <h2 id="tk-number">{{ $waybill }}</h2>
    <div class="tk-live"><strong>{{ $status }}</strong><span>{{ $location?'at '.$location:'' }}{{ $stamp?' · '.$stamp:'' }}</span></div>
    <div class="tk-actions">
     <button type="button" id="tk-copy">Copy no.</button>
     <a target="_blank" rel="noopener" href="{{ route('tracking.export-pdf',['order'=>$order,'print'=>1]) }}">Print waybill</a>
     <a download href="{{ route('tracking.export-pdf',$order) }}">PDF</a>
     @if($customer && in_array($order->shipment_type,['air','sea']))
      <a download href="{{ route('orders.invoice-pdf',['order'=>$order,'document'=>'arrival']) }}">Inbound slip</a>
     @endif
     @if(auth()->user()->canEditOrders())
      <a class="tk-dark" href="{{ route($sea?'sea.edit':'orders.edit',$order) }}">Edit waybill</a>
     @endif
    </div>
   </div>
   <div class="tk-journey" style="--progress:{{ $progress }}%">
    <div class="tk-between"><span>From</span><span>{{ $day ? 'Day '.$day.' of the trip' : $status }}</span><span>To</span></div>
    <div class="tk-between"><b>{{ $origin }}</b><b>{{ $destination }}</b></div>
    <div class="tk-rail"><i class="bi bi-{{ $step===7?'check-lg':($sea?'water':'airplane-fill') }}"></i></div>
    <div class="tk-between"><span>{{ $location ?: $status }}</span><span>{{ $order->eta_date?'ETA '.$order->eta_date->format('d M Y'):($sea?'Usually 45 to 60 days':'Usually 8 to 10 days') }}</span></div>
   </div>
  </div>
  <div class="tk-steps" aria-label="Shipment progress">
   @foreach($labels as $i=>$label)
    <div class="{{ $i<$step?'past':($i===$step?'now':'') }}" @if($i===$step)aria-current="step"@endif>
     <i class="bi bi-{{ $icons[$i] }}"></i><b>{{ $label }}</b>
     <small>{{ $i<=$step?($stamps[$i]??''):($next && $i===$step+1?'Next':'') }}</small>
    </div>
   @endforeach
  </div>
 </section>
 <div class="tk-cards">
  @foreach($cards as [$icon,$label,$value,$tone])
   <div class="tk-panel"><i class="bi bi-{{ $icon }} {{ $tone }}"></i><div>{{ $label }}<strong>{{ $value??'Not added' }}</strong></div></div>
  @endforeach
 </div>
 <div class="tk-detail">
  @foreach(['Receiver'=>$receiver,'Shipment'=>$shipment,'Tracking numbers'=>$tracking] as $heading=>$fields)
  <section class="tk-panel">
   <div class="tk-title"><b>{{ $heading }}</b>
    @if($heading==='Receiver' && $customer)
     <a href="{{ route('customers.show',$customer) }}">View customer</a>
    @elseif($heading==='Shipment')
     <span>{{ $count }} {{ $count===1?'shipment':'shipments' }}</span>
    @elseif($heading==='Tracking numbers')
     <span>{{ count(array_filter($tracking)) }} of 4 added</span>
    @endif
   </div>
   <dl>
    @foreach($fields as $label=>$value)
    <div><dt>{{ $label }}</dt>
     <dd class="{{ blank($value)?'missing':($label==='Chargeable'?'emphasis':'') }}">{{ blank($value)?'Not added':$value }}
     @if($label==='Telephone' && preg_match('/^[1-9]\d{7,14}$/D',$wa))
     <a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener" aria-label="WhatsApp receiver"><i class="bi bi-whatsapp"></i></a>
     @endif
     </dd>
    </div>
    @endforeach
   </dl>
  </section>
  @endforeach
  <section class="tk-panel">
   <div class="tk-title"><b>Scan history</b>
    @if(auth()->user()->canManageOperations() && $next)
     <a class="tk-btn" target="_self" href="{{ route('operations.scanner',['waybill'=>$order->order_number,'mode'=>$order->shipment_type]) }}">+ Add scan</a>
    @endif
   </div>
   <div class="tk-history">
    @if($next)<div class="tk-event waiting"><div class="tk-between"><b>Next · {{ $next }}</b><span>Waiting</span></div>Waiting for the next shipment update.</div>@endif
    @forelse($order->history->sortByDesc('created_at') as $scan)
     <div class="tk-event {{ $loop->first?'latest':'' }}">
      <div class="tk-between"><b>{{ \Illuminate\Support\Str::headline($scan->new_status ?: 'Scan') }}</b><span>{{ $scan->created_at?->copy()->timezone('Asia/Karachi')->format('d M Y, H:i') }}</span></div>
      @if($scan->notes)<div>{{ $scan->notes }}</div>@endif
      <small>{{ collect([$scan->location ?: $order->branch?->name,$scan->tracking_number,'By '.($scan->changedBy?->name ?: 'System')])->filter()->join(' · ') }}</small>
     </div>
    @empty
     <div class="tk-event">No scans recorded yet.</div>
    @endforelse
   </div>
  </section>
 </div>
 <details class="tk-panel tk-pad"><summary>Shipper &amp; delivery details</summary>
  <dl>
   @foreach(['Shipper'=>$order->shipper_name,'Phone'=>$order->shipper_phone,'Email'=>$order->shipper_email,'Address'=>$order->shipper_address,'Receiver email'=>$customer?->email,'Delivery address'=>$customer?->address] as $key=>$value)
    <div><dt>{{ $key }}</dt><dd>{{ $value ?: '—' }}</dd></div>
   @endforeach
  </dl>
 </details>
 <script>
 const tkSteps=document.querySelector('.cple-shipment-tracker .tk-steps');
 const tkCurrent=tkSteps.querySelector('[aria-current="step"]');
 if(tkCurrent)requestAnimationFrame(()=>{
   tkSteps.scrollLeft=tkCurrent.getBoundingClientRect().left-tkSteps.getBoundingClientRect().left+(tkCurrent.offsetWidth-tkSteps.clientWidth)/2;
 });
 document.getElementById('tk-copy').onclick=async function(){
   const n=document.getElementById('tk-number').textContent.trim();
   try{await navigator.clipboard.writeText(n);this.textContent='Copied';setTimeout(()=>this.textContent='Copy no.',1600)}
   catch{window.prompt('Copy waybill number',n)}
 };
 </script>
 @endif
</div>
@endsection
