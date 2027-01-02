@if(auth()->user()->isAdmin())
<link rel="stylesheet" href="{{ \App\Support\PublicAssets::url('css/air-batch.css') }}">
<div class="modal fade" id="airBatchModal" tabindex="-1" aria-labelledby="airBatchTitle"
     data-preview="{{ route('orders.air-batch.preview') }}" data-commit="{{ route('orders.air-batch.commit') }}">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="airBatchTitle">Batch upload parcels <span>AIR</span></h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="air-batch-steps">
                    <div class="air-batch-step"><span class="air-batch-number">1</span><div><strong>Download template</strong><small>3PL: up to 25 codes per parcel</small></div><a class="btn btn-outline-secondary" href="{{ route('orders.air-batch.template') }}">Template .xlsx</a></div>
                    <div class="air-batch-step"><span class="air-batch-number">2</span><div><strong id="airBatchFilename">Upload Excel</strong><small id="airBatchFileInfo">Up to 200 parcels · .xlsx</small></div><label class="btn btn-outline-secondary air-batch-file">Choose file<input id="airBatchFile" type="file" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"></label></div>
                    <div class="air-batch-step active"><span class="air-batch-number">3</span><div><strong>Check and upload</strong><small>Only selected valid parcels are uploaded.</small></div><button class="btn btn-outline-secondary" id="airBatchRecheck" type="button" disabled>Recheck</button></div>
                </div>
                <div id="airBatchMessage" class="air-batch-message" role="status" hidden></div>
                <div class="air-batch-toolbar">
                    <div class="air-batch-counts"><span class="ready" id="airBatchReady">0 ready</span><span class="check" id="airBatchCheck">0 to check</span><span class="fix" id="airBatchFix">0 to fix</span></div>
                    <small>Sales person, customer, selling and cost rates can be completed later.</small>
                </div>
                <div id="airBatchEmpty" class="air-batch-empty"><i class="bi bi-file-earmark-spreadsheet" aria-hidden="true"></i><strong>Upload your inbound Excel file</strong><span>Download the template, enter one parcel per row, then review your batch.</span></div>
                <div id="airBatchTableWrap" class="air-batch-scroll" hidden>
                    <table class="air-batch-table">
                        <thead><tr>
                            <th><input type="checkbox" id="airBatchSelectAll" aria-label="Select all eligible parcels"></th>
                            <th>Inbound Date<small>到仓日期</small></th><th>CN Courier #<small>国内运单号</small></th><th>Shipping Mark<small>唛头</small></th>
                            <th>Packages<small>收货件数</small></th><th>G.W (kg)<small>毛重</small></th><th>Size (cm)<small>尺寸</small></th><th>V.W (kg)<small>体积重</small></th>
                            <th>3PL tracking<small>尾程单号</small></th><th>Check</th>
                        </tr></thead><tbody id="airBatchRows"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <div class="air-batch-summary"><div><small>Selected</small><strong id="airBatchSelected">0 parcels</strong></div><span id="airBatchCartons">0 cartons</span><span id="airBatchKg">0.00 kg chargeable</span><span id="airBatchTracking">0 3PL numbers</span></div>
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-crm" id="airBatchUpload" disabled>Upload parcels</button>
            </div>
        </div>
    </div>
</div>
<script src="{{ \App\Support\PublicAssets::url('js/air-batch.js') }}"></script>
@endif
