<script>
@php
$noCustomerJson = ($customers ?? collect())->map(function($c) {
    return ['id'=>$c->id,'name'=>$c->name,'mobile'=>$c->mobile,'company'=>$c->company_name,'code'=>$c->customer_code];
})->values()->toJson(JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
@endphp
const noCustomers = {!! $noCustomerJson !!};
</script>
