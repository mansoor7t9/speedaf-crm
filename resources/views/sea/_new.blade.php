@php $page = $standalone ?? false; @endphp
@if(!($sharedDirectory ?? false))
    @include('orders._directory')
@endif
<div id="newSeaOrderModal" class="{{ $page ? 'sea-page' : 'modal fade' }}" tabindex="-1" aria-labelledby="seaCreateTitle">
 <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-xl">
  <form class="modal-content" id="smForm" method="post" action="{{ route('sea.store') }}">
   @csrf
   <input type="hidden" name="destination_city" value="Pakistan">
   <input type="hidden" name="mark_inbound" value="1">
   <input type="hidden" name="is_new_customer" value="0">
   <input type="hidden" name="customer_id">
   <div class="modal-header">
    <i class="bi bi-water" aria-hidden="true"></i>
    <div><h2 id="seaCreateTitle">New Sea Order</h2><div class="air-hint">China to Pakistan · Waybill assigned on creation</div></div>
    @if($page)
     <a class="btn-close" aria-label="Back to sea orders" href="{{ route('sea.index') }}"></a>
    @else
     <button class="btn-close" type="button" aria-label="Close" data-bs-dismiss="modal"></button>
    @endif
   </div>
   <div class="modal-body">
    <div class="air-columns">
     <div>
      <section>
       <h3>Customer</h3>
       <div class="air-modes">
        <button type="button" data-mode="existing" aria-pressed="true">Existing customer</button>
        <button type="button" data-mode="new" aria-pressed="false">New customer</button>
       </div>
       <fieldset id="sm_existing">
        <label for="sm_search">Find customer *</label>
        <input type="search" class="form-control" id="sm_search" placeholder="Name, phone, company or account number" autocomplete="off">
        <div id="sm_customerDropdown" hidden></div>
        <div id="sm_selectedCard" hidden><div><b id="sm_name"></b><div id="sm_selInfo"></div></div><button type="button" aria-label="Clear customer" id="sm_clear">×</button></div>
        <label>Account number<input id="sm_code" readonly class="form-control" placeholder="Filled when you select a customer"></label>
       </fieldset>
       <fieldset id="sm_new" hidden disabled>
        <div class="air-pair">
         <label>Name *<input name="new_customer[name]" required class="form-control" maxlength="150"></label>
         <label>Mobile *<input type="tel" name="new_customer[mobile]" required class="form-control"></label>
         <label>City<input name="new_customer[city]" class="form-control" placeholder="Karachi"></label>
         <label>Company<input name="new_customer[company_name]" class="form-control"></label>
        </div>
        <details><summary>Contact details &amp; lead source</summary>
         <div class="air-pair">
          <label>WhatsApp<input name="new_customer[whatsapp]" class="form-control" type="tel"></label>
          <label>Email<input name="new_customer[email]" class="form-control" type="email"></label>
          <label>Address<input name="new_customer[address]" class="form-control"></label>
          <label>Source<select class="form-select" name="new_customer[source]"><option value="offline">Offline market</option><option value="online">Online</option></select></label>
         </div>
        </details>
       </fieldset>
      </section>
      <section>
       <h3>Assignment</h3>
       <div class="air-pair">
        <label>Sales person *
         <select class="form-select" name="assigned_to" required>
          <option value="">Select staff</option>
          @foreach($employees as $emp)
           <option value="{{ $emp->id }}" @selected($emp->id==auth()->id())>{{ $emp->name }}</option>
          @endforeach
         </select>
        </label>
        <label>Costing team
         <select class="form-select" name="costing_team"><option value="">Select team</option>
          @foreach(\App\Models\Order::$seaCostingTeams as $key=>$team)
           <option value="{{ $key }}">{{ $team }}</option>
          @endforeach
         </select>
        </label>
        <label>China warehouse *<input class="form-control" name="origin_city" value="Yiwu" required></label>
        <label>Inbound date *<input class="form-control" name="inbound_date" type="date" value="{{ now()->toDateString() }}" required></label>
       </div>
       <details><summary>Shipper details</summary>
        <div class="air-pair">
         <label>Name<input class="form-control" name="shipper_name"></label>
         <label>Phone<input class="form-control" name="shipper_phone" type="tel"></label>
         <label>Email<input class="form-control" name="shipper_email" type="email"></label>
         <label>Pickup address<input class="form-control" name="shipper_address"></label>
        </div>
       </details>
      </section>
     </div>
     <div>
      <section>
       <h3>Shipment <small id="sm_count"></small></h3>
       <div class="air-hint">Enter total weight and CBM for each row. Press Enter in tracking to add another.</div>
       <div id="sm_items"></div>
       <button type="button" id="sm_add" class="btn btn-outline-secondary btn-sm"><i class="bi bi-plus-lg"></i> Add tracking</button>
       <div id="sm_summary" class="air-equation"></div>
       <label>Cargo description<input class="form-control" name="cargo_description" placeholder="e.g. Garments, machinery"></label>
      </section>
      <section>
       <h3>Billing <small>PKR</small></h3>
       <div class="air-pair">
        <label>Charge unit *
         <select class="form-select" name="charge_unit">
          <option value="kg">Per kg</option><option value="cbm">Per CBM</option><option value="piece">Per piece</option><option value="all_in">All in · flat rate</option>
         </select>
        </label>
        <label>Sell rate *<input type="number" class="form-control" step=".01" min="0" name="charge_rate" required placeholder="0.00"></label>
        <label>Cost rate<input type="number" class="form-control" step=".01" min="0" name="cost_rate" placeholder="0.00"></label>
        <label>Est. profit<input class="form-control" id="sm_profit" readonly></label>
       </div>
       <div class="air-equation" id="sm_basis"></div>
      </section>
     </div>
    </div>
   </div>
   <div class="modal-footer">
    <div id="sm_error" class="alert alert-danger" role="alert" hidden></div>
    <div class="air-total" aria-live="polite">Total billing<strong id="sm_totalAmount">PKR 0.00</strong></div>
    @if($page)
     <a class="btn btn-outline-secondary" href="{{ route('sea.index') }}">Cancel</a>
    @else
     <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button>
    @endif
    <button id="sm_submit" type="submit" class="btn btn-crm">Create Sea Order</button>
   </div>
  </form>
 </div>
</div>
<template id="sm_template">
 <div class="sea-row">
  <div class="air-pair">
   <label>Goods<input class="form-control" data-key="product_name" placeholder="Goods name"></label>
   <label>Mark<input class="form-control" data-key="mark" placeholder="Customer mark"></label>
  </div>
  <label>China tracking<input class="form-control" data-key="china_tracking_number" autocomplete="off" placeholder="Scan or enter tracking number"></label>
  <div class="sea-figures">
   <label>Pieces<input class="form-control" data-key="quantity" value="1" type="number" min="1" required></label>
   <label>Cartons<input class="form-control" data-key="cartons" value="1" type="number" min="0" required></label>
   <label>G.W. (kg)<input class="form-control" data-key="weight_each" type="number" min="0" step=".001" placeholder="0.00"></label>
   <label>CBM<input class="form-control" data-key="cbm_each" type="number" min="0" step=".001" placeholder="0.000"></label>
  </div>
  <button type="button" class="sea-remove" aria-label="Remove tracking row"><i class="bi bi-trash3"></i> Remove</button>
 </div>
</template>
<script src="{{ \App\Support\PublicAssets::url('js/sea-create.js') }}"></script>
