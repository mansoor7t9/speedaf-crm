@include('orders._air_rates')
<div id="airShipmentEditor" class="modal fade" tabindex="-1" aria-labelledby="shipmentEditorTitle">
 <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
  <form class="modal-content" id="shipmentForm">
   <div class="modal-header"><div><h5 id="shipmentEditorTitle" class="mb-1 fw-bold">Air shipments</h5>
    <small id="shipmentOrder"></small></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
   <div class="modal-body">
    <div class="freight-list" id="existingRates"></div>
    <button class="freight-add" id="addExistingRate" type="button">+ Add shipment</button>
    <div class="freight-sub mt-2">Rates are in PKR per chargeable kg. All shipments share this order’s waybill and tracking status.</div>
   </div>
   <div class="modal-footer">
    <div id="shipmentError" class="alert alert-danger w-100" role="alert" hidden></div>
    <div id="shipmentQuote" class="me-auto" aria-live="polite"></div>
    <button class="btn btn-outline-secondary" data-bs-dismiss="modal" type="button">Cancel</button>
    <button class="btn btn-crm" id="saveRates" type="submit">Save shipments</button>
   </div>
  </form>
 </div>
</div>
