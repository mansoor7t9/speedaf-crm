{{-- New Sea Costing Query modal — used from sea-costing/index.blade.php --}}
<style>
.scm-icon { width:52px;height:52px;border-radius:12px;background:#fff7ed;color:#ff8300;display:flex;align-items:center;justify-content:center;font-size:1.4rem;flex-shrink:0; }
.scm-section-title { display:flex;align-items:center;gap:10px;padding:16px 24px;background:#fafbfc;border-bottom:1px solid #f1f5f9;border-top:1px solid #f1f5f9; }
.scm-section-icon { width:30px;height:30px;border-radius:8px;background:#fff7ed;color:#ff8300;display:flex;align-items:center;justify-content:center;font-size:.85rem; }
.scm-label { font-size:.76rem;font-weight:700;color:#334155;margin-bottom:5px;display:block; }
.scm-goods-card { background:#f8fafc;border:1px solid #f1f5f9;border-radius:10px;padding:14px;margin-bottom:10px;position:relative; }
.scm-item-num { width:22px;height:22px;border-radius:50%;background:#ff8300;color:#fff;font-size:.7rem;font-weight:800;display:flex;align-items:center;justify-content:center; }
</style>

<div class="modal fade" id="scCreateModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <div class="modal-content" style="border-radius:18px;border:none;overflow:hidden;">

      <div class="modal-header" style="padding:20px 24px;border-bottom:1px solid #f1f5f9;">
        <div class="d-flex align-items-center gap-3">
          <div class="scm-icon"><i class="bi bi-water"></i></div>
          <div>
            <h5 class="modal-title fw-800 mb-0" style="font-size:1.15rem;">New Sea Costing Query</h5>
            <div style="font-size:.78rem;color:#94a3b8;">Create a new sea costing query to get the best rates</div>
          </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <form id="scCreateForm" method="POST" action="{{ route('sea-costing.store') }}" enctype="multipart/form-data">
        @csrf

        <div class="modal-body p-0">

          <div id="scCreateErrors" class="alert alert-danger d-none mx-4 mt-3" style="border-radius:10px;font-size:.82rem;"></div>

          <div class="scm-section-title"><div class="scm-section-icon"><i class="bi bi-person-lines-fill"></i></div><span class="fw-700" style="font-size:.9rem;">Customer Details</span></div>
          <div class="row g-3 px-4 py-3">
            <div class="col-md-4">
              <label class="scm-label">Existing Customer (optional)</label>
              <select id="scCustomerSelect" class="form-select" onchange="scFillCustomer()">
                <option value="">— New / Manual Entry —</option>
                @foreach($customers as $c)
                <option value="{{ $c->id }}" data-name="{{ $c->name }}" data-mobile="{{ $c->mobile }}" data-email="{{ $c->email }}">{{ $c->name }} ({{ $c->customer_code }})</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-4">
              <label class="scm-label">Customer Name <span class="text-danger">*</span></label>
              <input type="hidden" name="customer_id" id="scCustomerId">
              <input type="text" name="customer_name" id="scCustomerName" class="form-control" placeholder="Enter customer name" required>
            </div>
            <div class="col-md-4">
              <label class="scm-label">Telephone <span class="text-danger">*</span></label>
              <input type="text" name="customer_mobile" id="scCustomerMobile" class="form-control" placeholder="Enter phone number" required>
            </div>

            <div class="col-md-4">
              <label class="scm-label">E-mail</label>
              <input type="email" name="customer_email" id="scCustomerEmail" class="form-control" placeholder="Enter email address">
            </div>
            <div class="col-md-4">
              <label class="scm-label">Origin (China) <span class="text-danger">*</span></label>
              <input type="text" name="origin_city" class="form-control" value="Guangzhou">
            </div>
            <div class="col-md-4">
              <label class="scm-label">Destination <span class="text-danger">*</span></label>
              <input type="text" name="destination_city" class="form-control" value="Karachi">
            </div>
          </div>

          <div class="scm-section-title d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-2"><div class="scm-section-icon"><i class="bi bi-box-seam-fill"></i></div><span class="fw-700" style="font-size:.9rem;">Goods Details</span></div>
            <button type="button" onclick="scAddGoodsRow()" class="btn btn-sm" style="background:#fff;border:1px solid #ff8300;color:#ff8300;border-radius:8px;font-weight:700;font-size:.76rem;"><i class="bi bi-plus-lg me-1"></i>Add Item</button>
          </div>
          <div class="px-4 py-3" id="scGoodsWrap">
            <div class="scm-goods-card" data-idx="0">
              <div class="d-flex align-items-center gap-2 mb-2"><span class="scm-item-num">1</span><span style="font-size:.8rem;font-weight:800;color:#0f172a;">Item #1</span></div>
              <div class="row g-2">
                <div class="col-md-4"><label class="scm-label">Goods Name <span class="text-danger">*</span></label><input type="text" name="items[0][goods_name]" class="form-control form-control-sm" placeholder="Enter goods name" required></div>
                <div class="col-md-2"><label class="scm-label">Quantity</label><input type="number" name="items[0][quantity]" class="form-control form-control-sm" value="0"></div>
                <div class="col-md-3"><label class="scm-label">Purpose of Use</label><input type="text" name="items[0][purpose_of_use]" class="form-control form-control-sm" placeholder="e.g. Resale"></div>
                <div class="col-md-3"><label class="scm-label">Material <span style="font-weight:400;color:#94a3b8;">(optional)</span></label><input type="text" name="items[0][material]" class="form-control form-control-sm" placeholder="e.g. Cotton"></div>

                <div class="col-md-4"><label class="scm-label">Gross Weight (kg)</label><input type="number" step="0.01" name="items[0][gross_weight]" class="form-control form-control-sm" value="0.00"></div>
                <div class="col-md-4"><label class="scm-label">CBM</label><input type="number" step="0.001" name="items[0][cbm]" class="form-control form-control-sm" value="0.000"></div>
                <div class="col-md-4"><label class="scm-label">Declared Value (PKR)</label><input type="number" step="0.01" name="items[0][value]" class="form-control form-control-sm" value="0.00"></div>

                <div class="col-md-6"><label class="scm-label">Packing List <span style="font-weight:400;color:#94a3b8;">(optional)</span></label><input type="file" name="items[0][packing_list]" class="form-control form-control-sm" accept=".pdf,.xlsx,.xls,.jpg,.jpeg,.png"></div>
                <div class="col-md-6"><label class="scm-label">Picture of Product <span style="font-weight:400;color:#94a3b8;">(optional)</span></label><input type="file" name="items[0][product_picture]" class="form-control form-control-sm" accept="image/*"></div>
              </div>
            </div>
          </div>

          <div class="scm-section-title"><div class="scm-section-icon"><i class="bi bi-file-earmark-text-fill"></i></div><span class="fw-700" style="font-size:.9rem;">Documents &amp; Notes</span></div>
          <div class="px-4 py-3">
            <label class="scm-label">Notes (optional)</label>
            <textarea name="notes" id="scNotes" class="form-control" rows="3" maxlength="500" placeholder="Add any additional notes or requirements for this query..." oninput="document.getElementById('scNotesCount').textContent = this.value.length"></textarea>
            <div class="text-end" style="font-size:.7rem;color:#94a3b8;margin-top:4px;"><span id="scNotesCount">0</span> / 500</div>
          </div>

        </div>

        <div class="modal-footer" style="border-top:1px solid #f1f5f9;padding:16px 24px;">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn" style="background:#ff8300;color:#fff;font-weight:700;border-radius:9px;padding:10px 22px;"><i class="bi bi-check-lg me-1"></i>Create Costing Query</button>
        </div>
      </form>
    </div>
  </div>
</div>
