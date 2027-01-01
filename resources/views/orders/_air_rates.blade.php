@once
<link rel="stylesheet" href="{{ \App\Support\PublicAssets::url('css/air-rates.css') }}">
<template id="airRateRow">
    <section class="freight-row">
        <div class="freight-head"><strong></strong><button type="button" class="freight-remove">Remove</button></div>
        <div class="rate-fields">
            <label>Goods<input class="form-control" data-rate="name" maxlength="140" placeholder="e.g. Phone cases"></label>
            <label class="cn-field">CN tracking numbers <small></small><input class="form-control" data-rate="cn" maxlength="200" placeholder="Separate with commas"></label>
            <label class="carrier-field">3PL tracking <button type="button" class="auto-code">Auto</button><input class="form-control" data-rate="carrier" placeholder="One per carton, comma separated"></label>
            <label class="short">Cartons<input class="form-control" data-rate="cartons" type="number" min="1" max="9999" placeholder="1"></label>
            <label>Carton size L × W × H (cm)<input class="form-control" data-rate="size" maxlength="40" placeholder="50 × 40 × 35"></label>
            <label class="short">Gross kg<input class="form-control" type="number" data-rate="gross" min="0.01" step="0.01" max="999999.99" placeholder="0.00"></label>
            <label class="short">Volume kg<input class="form-control volume" readonly placeholder="Auto"></label>
            <label class="short">Chargeable kg<input class="form-control" type="number" data-rate="kg" min="0.01" step="0.01" max="999999.99" required placeholder="0.00"></label>
            <div class="rate-type">Rate type<div role="group" aria-label="Rate type">
                <button type="button" data-mode="kg">Per kg</button>
                <button type="button" data-mode="all_in">All in</button>
                <button type="button" data-mode="piece">Per piece</button>
            </div></div>
            <label hidden>Pieces<input class="form-control" type="number" min="1" max="999999" data-rate="pieces"></label>
            <label><span class="sell-label">Sell / kg (Rs)</span><input class="form-control" type="number" data-rate="sell" min="0" step="0.01" max="999999.99" required placeholder="0"></label>
            <label>Cost / kg (Rs)<input class="form-control" type="number" data-rate="cost" min="0" step="0.01" max="999999.99" required placeholder="0"></label>
        </div>
        <div class="freight-sub"></div>
    </section>
</template>
<script src="{{ \App\Support\PublicAssets::url('js/air-rates.js') }}"></script>
@endonce
