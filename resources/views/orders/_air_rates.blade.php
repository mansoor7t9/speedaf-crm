@once
<link rel="stylesheet" href="{{ asset('css/air-rates.css') }}?v=1">
<template id="airRateRow">
    <section class="freight-row">
        <div class="freight-head"><strong></strong><button type="button" class="freight-remove">Remove</button></div>
        <label>Goods / shipment reference<input class="form-control" data-rate="name" maxlength="140" placeholder="e.g. LED lights · CN123"></label>
        <div class="freight-grid">
            <label>Gross kg<input class="form-control" type="number" data-rate="gross" min="0.01" step="0.01" max="999999.99" placeholder="Same as billed"></label>
            <label>Chargeable kg *<input class="form-control" type="number" data-rate="kg" min="0.01" step="0.01" max="999999.99" required placeholder="0.00"></label>
            <label>Sell / kg *<input class="form-control" type="number" data-rate="sell" min="0" step="0.01" max="999999.99" required placeholder="PKR"></label>
            <label>Cost / kg *<input class="form-control" type="number" data-rate="cost" min="0" step="0.01" max="999999.99" required placeholder="PKR"></label>
        </div>
        <div class="freight-sub"></div>
    </section>
</template>
<script src="{{ asset('js/air-rates.js') }}?v=1"></script>
@endonce
