@php
    $split=$order->air_pricing;
    $editable=$order->canPriceAir();
    $start=$split['lines'] ?? [[
        'name'=>\Illuminate\Support\Str::limit($order->cargo_description ?: 'Shipment 1',135,''),
        'gross'=>$order->total_weight_kg ?: '',
        'kg'=>$order->total_chargeable_weight ?: ($order->total_weight_kg ?: ''),
        'sell'=>$order->rate_per_kg ?: ($order->selling_price_per_kg ?: ''),
        'cost'=>$order->cost_price_per_kg ?? '',
    ]];
    if ($order->pendingAirRates()) $start=array_map(fn($line)=>array_replace($line,['sell'=>'','cost'=>'']),$start);
    $editData=['pendingRates'=>$order->pendingAirRates(),'url'=>route('orders.air-shipments',$order),'job'=>$order->sheet_job_no ?: $order->order_number,
        'editable'=>$editable,'lines'=>$start,'split'=>(bool)$split,'extra'=>$order->shipmentExtras(),
        'version'=>$order->pricingVersion(),'current'=>(float)$order->total_amount];
@endphp
@if($editable || $split)
<button type="button" class="{{ ($onSheet ?? false) ? '' : 'freight-add' }}" data-open-rates="{{ json_encode($editData) }}">{{ !$editable?'View shipments':($order->pendingAirRates()?'Set pending rates':($split?'Add / edit shipments':'+ Add shipment')) }}</button>
@endif
