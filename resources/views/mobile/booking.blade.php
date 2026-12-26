<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>New {{ ucfirst($mode) }} order · CPLE</title>
<link rel="stylesheet" href="{{ asset('css/workspace.css') }}">
<style>
*{box-sizing:border-box}body{background:#faf8f6;color:#28241f;margin:0;border-top:4px solid #ff7014}
main{max-width:590px;margin:auto;padding:18px}h1{font-size:21px}a{color:#9b3b00}
form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;padding:16px;background:white;border:1px solid #ece4df;border-radius:15px}
label{font-size:13px}input,select,button{display:block;width:100%;border:1px solid #ddd4cb;border-radius:8px;padding:10px;margin-top:5px;font-size:16px}
button,.wide{grid-column:1/-1}button{background:#ff7416;font-weight:bold;border:0;padding:14px;cursor:pointer}
</style></head><body><main>
<a href="{{ route('tracking.phone',['mode'=>$mode]) }}">← My shipments</a>
<h1>New {{ ucfirst($mode) }} order</h1>
@if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
<form method="post" action="{{ route('booking.store') }}">@csrf
<input type="hidden" name="mode" value="{{ $mode }}">
<label class="wide">Assigned customer<select name="customer_id" id="customer">
<option value="">+ New customer</option>
@foreach($customers as $customer)
<option value="{{ $customer->id }}" @selected(old('customer_id')==$customer->id)>{{ $customer->name }} · {{ $customer->mobile }}</option>
@endforeach
</select></label>
<label class="new">Customer name<input name="name" value="{{ old('name') }}"></label>
<label class="new">Phone<input name="mobile" type="tel" value="{{ old('mobile') }}"></label>
<label>Origin city<input required name="origin_city" value="{{ old('origin_city','China') }}"></label>
<label>Destination<input required name="destination_city" value="{{ old('destination_city','Karachi') }}"></label>
<label>Goods name<input required name="goods" value="{{ old('goods') }}"></label>
<label>CN tracking<input name="cn" value="{{ old('cn') }}"></label>
<label>Gross kg<input required type="number" min="0" step=".001" name="weight" value="{{ old('weight') }}"></label>
<label>Cartons<input required type="number" min="1" name="cartons" value="{{ old('cartons',1) }}"></label>
@if($mode==='sea')
<label>CBM<input type="number" min="0" step=".001" name="cbm" value="{{ old('cbm') }}"></label>
<label>Rate per<select name="unit"><option value="kg">KG</option><option value="cbm" @selected(old('unit')==='cbm')>CBM</option></select></label>
@endif
<label class="wide">Sell rate {{ $mode==='air'?'per kg':'' }} (PKR)<input name="rate" required type="number" min="0" step=".01" value="{{ old('rate') }}"></label>
<button>Create {{ ucfirst($mode) }} order</button>
</form></main>
<script>
const customer=document.querySelector('#customer');
function syncCustomer(){document.querySelectorAll('.new').forEach(label=>{label.hidden=!!customer.value;label.querySelector('input').required=!customer.value})}
customer.onchange=syncCustomer;syncCustomer();
</script></body></html>
