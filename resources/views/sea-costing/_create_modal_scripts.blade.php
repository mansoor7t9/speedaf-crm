<script>
let scRowIdx = 1;

function openSeaCostingModal() {
    new bootstrap.Modal(document.getElementById('scCreateModal')).show();
}

function scFillCustomer() {
    const sel = document.getElementById('scCustomerSelect');
    const opt = sel.options[sel.selectedIndex];
    document.getElementById('scCustomerId').value = opt.value || '';
    if (!opt.value) return;
    document.getElementById('scCustomerName').value = opt.dataset.name || '';
    document.getElementById('scCustomerMobile').value = opt.dataset.mobile || '';
    document.getElementById('scCustomerEmail').value = opt.dataset.email || '';
}

function scAddGoodsRow() {
    const wrap = document.getElementById('scGoodsWrap');
    const div = document.createElement('div');
    div.className = 'scm-goods-card';
    div.dataset.idx = scRowIdx;
    div.innerHTML = `
        <div class="d-flex justify-content-between align-items-center mb-2">
            <div class="d-flex align-items-center gap-2"><span class="scm-item-num">${scRowIdx + 1}</span><span style="font-size:.8rem;font-weight:800;color:#0f172a;">Item #${scRowIdx + 1}</span></div>
            <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="this.closest('.scm-goods-card').remove()"><i class="bi bi-trash"></i></button>
        </div>
        <div class="row g-2">
            <div class="col-md-4"><label class="scm-label">Goods Name <span class="text-danger">*</span></label><input type="text" name="items[${scRowIdx}][goods_name]" class="form-control form-control-sm" placeholder="Enter goods name" required></div>
            <div class="col-md-2"><label class="scm-label">Quantity</label><input type="number" name="items[${scRowIdx}][quantity]" class="form-control form-control-sm" value="0"></div>
            <div class="col-md-3"><label class="scm-label">Purpose of Use</label><input type="text" name="items[${scRowIdx}][purpose_of_use]" class="form-control form-control-sm" placeholder="e.g. Resale"></div>
            <div class="col-md-3"><label class="scm-label">Material <span style="font-weight:400;color:#94a3b8;">(optional)</span></label><input type="text" name="items[${scRowIdx}][material]" class="form-control form-control-sm" placeholder="e.g. Cotton"></div>

            <div class="col-md-4"><label class="scm-label">Gross Weight (kg)</label><input type="number" step="0.01" name="items[${scRowIdx}][gross_weight]" class="form-control form-control-sm" value="0.00"></div>
            <div class="col-md-4"><label class="scm-label">CBM</label><input type="number" step="0.001" name="items[${scRowIdx}][cbm]" class="form-control form-control-sm" value="0.000"></div>
            <div class="col-md-4"><label class="scm-label">Declared Value (PKR)</label><input type="number" step="0.01" name="items[${scRowIdx}][value]" class="form-control form-control-sm" value="0.00"></div>

            <div class="col-md-6"><label class="scm-label">Packing List <span style="font-weight:400;color:#94a3b8;">(optional)</span></label><input type="file" name="items[${scRowIdx}][packing_list]" class="form-control form-control-sm" accept=".pdf,.xlsx,.xls,.jpg,.jpeg,.png"></div>
            <div class="col-md-6"><label class="scm-label">Picture of Product <span style="font-weight:400;color:#94a3b8;">(optional)</span></label><input type="file" name="items[${scRowIdx}][product_picture]" class="form-control form-control-sm" accept="image/*"></div>
        </div>
    `;
    wrap.appendChild(div);
    scRowIdx++;
}

// If the query was just submitted with validation errors, reopen the modal automatically.
// Note: file inputs can't be restored (browser security), only text fields.
@if($errors->any() && old('customer_mobile'))
document.addEventListener('DOMContentLoaded', function () {
    const errors = @json($errors->all());
    const box = document.getElementById('scCreateErrors');
    box.classList.remove('d-none');
    box.innerHTML = '<strong>Please fix the following:</strong><ul class="mb-0 mt-1">' + errors.map(e => '<li>' + e + '</li>').join('') + '</ul>';

    document.getElementById('scCustomerName').value = @json(old('customer_name'));
    document.getElementById('scCustomerMobile').value = @json(old('customer_mobile'));
    document.getElementById('scCustomerEmail').value = @json(old('customer_email'));
    document.getElementById('scNotes').value = @json(old('notes'));

    openSeaCostingModal();
});
@endif

// Compress product pictures client-side before upload (large phone photos were
// the main reason 'Create Costing Query' felt slow) + show clear loading feedback
async function scCompressImage(file, maxWidth = 1200, quality = 0.72) {
    return new Promise((resolve) => {
        const img = new Image();
        const reader = new FileReader();
        reader.onload = (e) => {
            img.onload = () => {
                let { width, height } = img;
                if (width > maxWidth) {
                    height = Math.round(height * (maxWidth / width));
                    width = maxWidth;
                }
                const canvas = document.createElement('canvas');
                canvas.width = width;
                canvas.height = height;
                canvas.getContext('2d').drawImage(img, 0, 0, width, height);
                canvas.toBlob((blob) => {
                    resolve(blob ? new File([blob], file.name.replace(/\.[^.]+$/, '.jpg'), { type: 'image/jpeg' }) : file);
                }, 'image/jpeg', quality);
            };
            img.onerror = () => resolve(file);
            img.src = e.target.result;
        };
        reader.onerror = () => resolve(file);
        reader.readAsDataURL(file);
    });
}

document.getElementById('scCreateForm').addEventListener('submit', async function (e) {
    e.preventDefault();
    const form = this;
    const submitBtn = form.querySelector('button[type="submit"]');
    const originalLabel = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Uploading &amp; Creating...';

    try {
        const pictureInputs = form.querySelectorAll('input[type="file"][name*="[product_picture]"]');
        for (const input of pictureInputs) {
            if (input.files && input.files.length > 0 && input.files[0].size > 300 * 1024) {
                const compressed = await scCompressImage(input.files[0]);
                const dt = new DataTransfer();
                dt.items.add(compressed);
                input.files = dt.files;
            }
        }
    } catch (err) {
        // If compression fails for any reason, fall back to uploading the original file
        console.warn('Image compression skipped:', err);
    }

    form.submit();
});
</script>
