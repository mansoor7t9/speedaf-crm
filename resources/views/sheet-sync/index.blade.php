@extends('layouts.app')
@section('title', 'Air Sheet Sync')
@section('content')

@php
    $statusLabels = [
        'pending' => 'Pending', 'shipment_inbound' => 'Inbound', 'clearance_in_process' => 'Clearance',
        'delivery_to_airport' => 'To Airport', 'flight_departed' => 'Flight Departed', 'flight_arrived' => 'Flight Arrived', 'customs' => 'Customs',
        'khi_warehouse' => 'KHI Warehouse', 'payment_received' => 'Payment Received',
        'departed_for_tcs' => 'Last Mile', 'delivered' => 'Delivered',
    ];
    $fieldLabels = [
        'sr_no' => 'Sr No', 'job_no' => 'Job #', 'inbound_date' => 'Inbound Date', 'sales' => 'Sales', 'customer' => 'Customer',
        'phone' => 'Mobile', 'mark' => 'Mark', 'goods' => 'Goods', 'cn_tracking' => 'CN Tracking',
        'pk_tracking' => 'PK Tracking', 'cartons' => 'Cartons', 'gross_weight' => 'Gross Weight', 'size' => 'Carton Size',
        'vol_weight' => 'Vol. Weight', 'charge_weight' => 'Chargeable Weight', 'status' => 'Status', 'rate' => 'Rate / KG',
        'bill' => 'Bill', 'last_mile' => 'Last Mile', 'cost_rate' => 'Cost / KG', 'total_cost' => 'Total Cost',
        'profit' => 'Profit', 'received' => 'Received', 'balance' => 'Balance', 'payment' => 'Payment',
    ];
@endphp

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="bi bi-table me-2" style="color:#ff6a00;"></i>Air Sheet Sync</h1>
        <p class="page-subtitle">Google Sheet ke "Air" tab se Air orders khud CRM mein aate aur update hote hain</p>
    </div>
</div>

@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
@if(session('sync_errors'))<div class="alert alert-danger" style="font-size:.76rem;"><b>Error ki wajah:</b>@foreach(session('sync_errors') as $se)<div style="word-break:break-word;">• {{ \Illuminate\Support\Str::limit($se, 700) }}</div>@endforeach</div>@endif

<div class="row g-3">
<div class="col-lg-6">
    <div class="card mb-3" style="border-radius:14px;overflow:hidden;">
        <div class="card-header py-2 px-4" style="background:#fff7ed;">
            <h6 class="mb-0 fw-600" style="font-size:.82rem;"><i class="bi bi-gear-fill me-2" style="color:#ff6a00;"></i>Google Sheet Connection</h6>
        </div>
        <div class="card-body px-4 py-4">
            <form action="{{ route('sheet-sync.settings') }}" method="POST">
                @csrf
                <label class="form-label fw-600" style="font-size:.82rem;">Published CSV link ("Air" tab)</label>
                <input type="url" name="csv_url" class="form-control mb-1" required
                       placeholder="https://docs.google.com/spreadsheets/d/e/.../pub?output=csv" value="{{ old('csv_url', $url) }}">
                <div style="font-size:.72rem;color:#94a3b8;margin-bottom:14px;">
                    File → Share → Publish to web → "Air" tab + "Comma-separated values (.csv)" → Publish.
                </div>

                <label class="form-label fw-600" style="font-size:.82rem;">Default branch</label>
                <select name="branch_id" class="form-select mb-1">
                    <option value="">— none —</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}" {{ (string) $branchId === (string) $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                    @endforeach
                </select>
                <div style="font-size:.72rem;color:#94a3b8;margin-bottom:14px;">
                    Order usually SALES wale employee ki branch mein jata hai. Ye sirf tab use hogi jab SALES ka naam kisi CRM user se match na ho.
                </div>

                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" name="enabled" value="1" id="enabled" {{ $enabled ? 'checked' : '' }}>
                    <label class="form-check-label" for="enabled" style="font-size:.82rem;">Automatic sync on (har 15–30 minute)</label>
                </div>
                <button type="submit" class="btn btn-crm btn-sm">Save</button>
            </form>
        </div>
    </div>

    <div class="card mb-3" style="border-radius:14px;overflow:hidden;border:2px solid #0ea5e9;">
        <div class="card-body px-4 py-3">
            <h6 class="fw-600 mb-1" style="font-size:.88rem;"><i class="bi bi-file-earmark-excel me-1" style="color:#16a34a;"></i>Excel file se orders daalein</h6>
            <div style="font-size:.76rem;color:#64748b;" class="mb-2">Template download karein → bharein → upload karein. Phir wohi preview aayega: khali ya galat cheez wahin edit karein, tick karein aur sync karein.
                Volume weight khud banta hai (Cartons × L × W × H ÷ 6000) aur gross se zyada ho to wahi charge hota hai. Status Inbound se shuru hota hai, aage Speedaf se khud.</div>
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <a href="{{ route('sheet-sync.template') }}" class="btn btn-outline-success btn-sm"><i class="bi bi-download me-1"></i>Template download (.xlsx)</a>
                <form action="{{ route('sheet-sync.upload') }}" method="POST" enctype="multipart/form-data" class="d-flex gap-2 align-items-center">@csrf
                    <input type="file" name="file" accept=".xlsx,.csv" class="form-control form-control-sm" style="max-width:280px;" required>
                    <button class="btn btn-crm btn-sm"><i class="bi bi-upload me-1"></i>Upload &amp; Preview</button>
                </form>
            </div>
        </div>
    </div>

    <div class="card" style="border-radius:14px;overflow:hidden;border:2px solid #ff6a00;">
        <div class="card-body px-4 py-4">
            <div class="d-flex gap-2 flex-wrap">
                <form action="{{ route('sheet-sync.preview') }}" method="POST">@csrf
                    <button class="btn btn-outline-dark" {{ $url ? '' : 'disabled' }}><i class="bi bi-eye me-1"></i>Preview (kuch save nahi hoga)</button>
                </form>
                <form action="{{ route('sheet-sync.run') }}" method="POST" onsubmit="this.querySelector('button').disabled=true;this.querySelector('button').innerHTML='Syncing…';">@csrf
                    <button class="btn btn-crm" {{ $url ? '' : 'disabled' }}><i class="bi bi-arrow-repeat me-1"></i>Sync Now (poori sheet)</button>
                </form>
            </div>
            <div style="font-size:.74rem;color:#64748b;margin-top:12px;">
                Sheet master hai: sheet mein jo badlega woh CRM mein update ho jayega. Sheet ka STATUS column use nahi hota —
                naya parcel Inbound se shuru hota hai aur aage ka har status Speedaf tracking se, Speedaf ki dates ke saath, khud lagta hai.
                Pehli dafa poori sheet import hogi, is mein kuch minute lag sakte hain.
            </div>
        </div>
    </div>
</div>

<div class="col-lg-6">
    <div class="card" style="border-radius:14px;overflow:hidden;">
        <div class="card-header py-2 px-4" style="background:#f8fafc;">
            <h6 class="mb-0 fw-600" style="font-size:.82rem;"><i class="bi bi-clock-history me-2"></i>Last sync</h6>
        </div>
        <div class="card-body px-4 py-3" style="font-size:.8rem;">
            @if($last)
                <div class="mb-2"><strong>{{ \Carbon\Carbon::parse($last['ran_at'])->diffForHumans() }}</strong> — {{ $last['rows'] }} rows</div>
                <div class="d-flex gap-3 mb-2">
                    <span class="badge bg-success">{{ $last['created'] }} new</span>
                    <span class="badge bg-primary">{{ $last['updated'] }} updated</span>
                    <span class="badge bg-secondary">{{ $last['unchanged'] }} unchanged</span>
                    <span class="badge bg-danger">{{ count($last['errors']) }} errors</span>
                </div>
                @foreach($last['errors'] as $e)<div class="text-danger" style="font-size:.74rem;">{{ $e }}</div>@endforeach
            @else
                <span class="text-muted">Abhi tak sync nahi hua.</span>
            @endif
        </div>
    </div>
</div>
</div>

@if($preview)
<div class="card mt-3" style="border-radius:14px;overflow:hidden;">
    <div class="card-header py-2 px-4" style="background:#fff7ed;">
        <h6 class="mb-0 fw-600" style="font-size:.85rem;"><i class="bi bi-eye me-2" style="color:#ff6a00;"></i>Preview — {{ $preview['rows'] }} rows (header row {{ $preview['header_row'] }})</h6>
    </div>
    <div class="card-body px-4 py-3" style="font-size:.8rem;">
        @if(($preview['source'] ?? '') === 'file')
            <div class="alert alert-info py-2 mb-2" style="font-size:.78rem;"><i class="bi bi-file-earmark-excel me-1"></i>Ye <b>upload ki hui Excel file</b> ka preview hai (Google Sheet ka nahi).
                @foreach(($preview['upload_notes'] ?? []) as $n)<div>• {{ $n }}</div>@endforeach</div>
        @endif
        <form id="selForm" action="{{ route('sheet-sync.run') }}" method="POST" onsubmit="return confirmSelected(this);">@csrf
            <input type="hidden" name="selected" value="1">
            @if(($preview['source'] ?? '') === 'file')<input type="hidden" name="source" value="file">@endif
        </form>
        <div class="d-flex flex-wrap align-items-center gap-2 mb-3 p-2" style="background:#fff7ed;border:1px solid #fed7aa;border-radius:10px;">
            <button type="submit" form="selForm" class="btn btn-crm btn-sm" id="selBtn"><i class="bi bi-check2-square me-1"></i>Selected rows sync karo (<span id="selCount">0</span>)</button>
            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="tickRows('new')">Sab naye tick karo</button>
            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="tickRows('none')">Tick hatao</button>
            <span class="text-muted" style="font-size:.74rem;">Sirf tick ki hui rows CRM mein jayengi. Baqi rows preview mein hi rahengi.</span>
            <span class="ms-auto d-flex align-items-center gap-2">
                @if(($preview['hidden_unchanged'] ?? 0) > 0)
                    <span class="text-muted" style="font-size:.74rem;">{{ $preview['hidden_unchanged'] }} rows pehle se poori synced hain (chhupi hui)</span>
                @endif
                <button type="submit" form="toggleForm" class="btn btn-link btn-sm p-0" style="font-size:.74rem;">{{ ($preview['show_all'] ?? false) ? 'Synced rows chhupao' : 'Synced rows bhi dikhao' }}</button>
            </span>
        </div>
        <form id="toggleForm" action="{{ route('sheet-sync.preview') }}" method="POST">@csrf
            @if(($preview['source'] ?? '') === 'file')<input type="hidden" name="source" value="file">@endif
            @if(!($preview['show_all'] ?? false))<input type="hidden" name="show_all" value="1">@endif
        </form>
        <div class="d-flex gap-3 mb-3">
            <span class="badge bg-success">{{ $preview['created'] }} naye orders banenge</span>
            <span class="badge bg-primary">{{ $preview['updated'] }} update honge</span>
            <span class="badge bg-secondary">{{ $preview['unchanged'] }} pehle jaise</span>
        </div>

        @if($preview['missing'])
            <div class="alert alert-warning py-2">Ye columns sheet mein nahi mile: <strong>{{ collect($preview['missing'])->map(fn($m) => $fieldLabels[$m] ?? $m)->join(', ') }}</strong></div>
        @endif
        @if($preview['unknown_sales'])
            <div class="alert alert-warning py-2">Ye SALES naam kisi CRM employee se match nahi hue (order unassigned rahega): <strong>{{ implode(', ', $preview['unknown_sales']) }}</strong></div>
        @endif
        @if($preview['unknown_statuses'])
            <div class="alert alert-warning py-2">Ye STATUS values samajh nahi aayin (status PK tracking ke hisaab se rakha jayega): <strong>{{ implode(', ', $preview['unknown_statuses']) }}</strong></div>
        @endif
        @if(($preview['skipped_no_job'] ?? 0) > 0)
            <div class="alert alert-info py-2">{{ $preview['skipped_no_job'] }} rows mein JOB # nahi hai (sirf PK number) — ye skip ki gayi hain. JOB # likhte hi agli sync mein aa jayengi.</div>
        @endif
        @foreach(array_merge($preview['warnings'], $preview['errors']) as $w)
            <div class="text-danger" style="font-size:.74rem;">{{ $w }}</div>
        @endforeach

        <div class="mb-2 mt-2"><strong>Pehchane gaye columns:</strong>
            @foreach($preview['columns'] as $field => $header)
                <span class="badge bg-light text-dark border me-1 mb-1">{{ $header }} → {{ $fieldLabels[$field] ?? $field }}</span>
            @endforeach
        </div>
        @if($preview['unmapped'])
            <div class="mb-3 text-muted">Ignore kiye gaye columns: {{ implode(', ', $preview['unmapped']) }}</div>
        @endif
        <div class="alert alert-light border py-2 mb-2" style="font-size:.76rem;">
            <i class="bi bi-pencil-square me-1" style="color:#ff6a00;"></i>
            Jo cell sheet mein khali hai (peela) ya jis ka SALES employee nahi mila (laal), wahin type / select kar dein — khud save ho jata hai.
            <strong>Sync Now</strong> par yehi values CRM mein jayengi. Baad mein sheet mein wo cell bhar diya to sheet wali value chalegi.
        </div>

        <div class="table-responsive" style="max-height:70vh;overflow:auto;border:1px solid #e2e8f0;border-radius:10px;">
            <table class="table table-sm table-bordered align-top mb-0" style="font-size:.74rem;white-space:nowrap;">
                <thead style="position:sticky;top:0;z-index:2;">
                    <tr>
                        <th style="background:#0f2a4a;color:#fff;width:34px;"><input type="checkbox" id="tickAll" title="Sab tick / un-tick"></th>
                        @php $shownCols = collect($preview['columns'])->except(\App\Services\AirSheetSyncService::HIDDEN_PREVIEW_FIELDS)->all(); @endphp
                        @foreach($shownCols as $field => $header)
                            <th style="background:#0f2a4a;color:#fff;font-weight:600;">{{ $header }}@if(in_array($field, ['bill','total_cost','profit'], true))<i class="bi bi-calculator ms-1" title="Khud calculate hota hai" style="opacity:.7;"></i>@endif</th>
                        @endforeach
                        <th style="background:#ff6a00;color:#fff;">CRM STATUS</th>
                        <th style="background:#ff6a00;color:#fff;">CRM SALES</th>
                        <th style="background:#ff6a00;color:#fff;">ACTION</th>
                    </tr>
                </thead>
                <tbody>
                @foreach($preview['preview'] as $p)
                    <tr data-job="{{ $p['job'] }}" data-cw="{{ $p['money']['cw'] ?? 0 }}" data-rate="{{ $p['money']['rate'] ?? 0 }}" data-cost="{{ $p['money']['cost_rate'] ?? 0 }}"
                        data-fixed-bill="{{ \App\Services\AirSheetSyncService::num($p['row']['bill'] ?? '') ?: '' }}"
                        data-fixed-cost="{{ \App\Services\AirSheetSyncService::num($p['row']['total_cost'] ?? '') ?: '' }}"
                        data-fixed-profit="{{ trim((string) ($p['row']['profit'] ?? '')) !== '' ? \App\Services\AirSheetSyncService::num($p['row']['profit']) : '' }}">
                        <td class="text-center"><input type="checkbox" class="row-tick" form="selForm" name="jobs[]" value="{{ $p['job'] }}" data-action="{{ $p['action'] }}"></td>
                        @foreach($shownCols as $field => $header)
                            @php
                                $v = $p['row'][$field] ?? '';
                                $wasEdited = in_array($field, $p['edited'] ?? [], true);
                                $editable = !in_array($field, ['job_no', 'sales', 'sr_no'], true) && ($v === '' || $wasEdited);
                            @endphp
                            @if(in_array($field, ['bill', 'total_cost', 'profit'], true))
                                @php $m = $p['money'][$field] ?? 0; @endphp
                                <td class="calc-cell {{ $v === '' ? 'is-auto' : '' }} {{ $field === 'profit' && $m < 0 ? 'neg' : '' }}" data-calc="{{ $field }}">{{ $v !== '' ? $v : ($m ? number_format($m) : '') }}</td>
                            @elseif($field === 'customer')
                                @php $picked = in_array('customer', $p['edited'] ?? [], true); @endphp
                                <td class="p-1" style="min-width:230px;">
                                    <input type="text" list="custList" autocomplete="off"
                                        class="form-control form-control-sm cust-pick {{ $picked ? 'is-edited' : ($p['customer_id'] ?? null ? 'is-linked' : 'is-new') }}"
                                        data-job="{{ $p['job'] }}" data-id="{{ $p['customer_id'] ?? '' }}"
                                        value="{{ ($p['customer_id'] ?? null) ? ($p['customer_name'] . (!empty($p['customer_company']) ? ' — ' . $p['customer_company'] : '') . ' (#' . $p['customer_id'] . ')') : $v }}"
                                        placeholder="Customer chunein…">
                                    @if(!empty($p['customer_company']))<div class="cust-company">{{ $p['customer_company'] }}</div>@endif
                                    <div class="cust-hint">{{ ($p['customer_id'] ?? null) ? 'CRM customer #' . $p['customer_id'] : ($v !== '' ? 'Naya customer banega: ' . $v : '') }}</div>
                                </td>
                            @elseif($field === 'phone' && ($p['customer_id'] ?? null) && ($p['customer_mobile'] ?? ''))
                                <td class="text-muted" data-phone-for="{{ $p['job'] }}">{{ $p['customer_mobile'] }}</td>
                            @elseif($editable)
                                <td class="p-1" @if($field === 'phone') data-phone-for="{{ $p['job'] }}" @endif><input type="text" class="form-control form-control-sm sheet-edit {{ $wasEdited ? 'is-edited' : '' }}"
                                    data-job="{{ $p['job'] }}" data-field="{{ $field }}" value="{{ $v }}" placeholder="—"></td>
                            @else
                                <td class="{{ $field === 'job_no' ? 'fw-600' : '' }}">{!! nl2br(e($v)) !!}</td>
                            @endif
                        @endforeach
                        <td>
                            @if(($p['action'] ?? '') === 'created')
                                Inbound <div class="text-muted" style="font-size:.66rem;">aage Speedaf se</div>
                            @else
                                {{ isset($p['new_status']) ? ($statusLabels[$p['new_status']] ?? $p['new_status']) : '—' }}
                            @endif
                        </td>
                        <td class="p-1" data-sales-for="{{ $p['job'] }}">
                            @if(!empty($p['sales_from_customer']))
                                {{ $p['sales_user'] }} <div class="cust-hint">Customer ka sales person</div>
                            @elseif(!($p['sales_user'] ?? null) || in_array('sales', $p['edited'] ?? [], true))
                                <select class="form-select form-select-sm sheet-edit {{ in_array('sales', $p['edited'] ?? [], true) ? 'is-edited' : 'is-missing' }}"
                                        data-job="{{ $p['job'] }}" data-field="sales_user_id">
                                    <option value="">— select —</option>
                                    @foreach($users as $u)
                                        <option value="{{ $u->id }}" {{ ($p['sales_user_id'] ?? null) == $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                                    @endforeach
                                </select>
                            @else
                                {{ $p['sales_user'] }}
                            @endif
                        </td>
                        <td>
                            @if($p['action'] === 'created')<span class="badge bg-success">New</span>
                            @elseif($p['action'] === 'updated')<span class="badge bg-primary">Update</span>
                            @else<span class="badge bg-secondary">Same</span>@endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
            @if($preview['rows'] > count($preview['preview']))
                <div class="text-muted mt-2" style="font-size:.74rem;">Pehli {{ count($preview['preview']) }} rows dikhayi gayi hain.</div>
            @endif
    </div>
</div>
<datalist id="custList">
    @foreach($customers as $c)
        <option value="{{ $c->name }}{{ $c->company_name ? ' — ' . $c->company_name : '' }} (#{{ $c->id }})">{{ $c->mobile }}{{ $c->customer_code ? ' · ' . $c->customer_code : '' }}</option>
    @endforeach
</datalist>
<script>
window.CUST_MOBILE = @json($customers->pluck('mobile', 'id'));
window.CUST_COMPANY = @json($customers->pluck('company_name', 'id'));
window.CUST_SALES = @json($customers->pluck('assigned_to', 'id'));
window.USER_NAMES = @json($users->pluck('name', 'id'));
</script>
<style>
.cust-pick { font-size:.74rem; height:28px; padding:2px 6px; }
.cust-pick.is-linked { border:1px solid #86efac; background:#f0fdf4; }
.cust-pick.is-new { border:1px dashed #f59e0b; background:#fffbeb; }
.cust-pick.is-edited { border:1px solid #ff6a00; background:#fff7ed; font-weight:600; }
.cust-company { font-size:.68rem; color:#475569; font-weight:600; margin-top:2px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:240px; }
.cust-hint { font-size:.62rem; color:#94a3b8; margin-top:2px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:240px; }
.calc-cell { text-align:right; font-weight:600; }
.calc-cell.is-auto { background:#f0f9ff; color:#0369a1; }
.calc-cell.neg { color:#dc2626; }
.sheet-edit { min-width:110px; font-size:.74rem; padding:2px 6px; height:28px; background:#fffbeb; border:1px dashed #f59e0b; }
.sheet-edit.is-edited { background:#fff7ed; border:1px solid #ff6a00; color:#c2410c; font-weight:600; }
.sheet-edit.is-missing { background:#fef2f2; border:1px dashed #ef4444; }
.sheet-edit.saved { box-shadow:0 0 0 2px rgba(16,185,129,.35); }
</style>
@endif

<div class="card border-danger mt-4"><div class="card-body">
    <h6 class="text-danger mb-2"><i class="bi bi-trash"></i> Purana Air data saaf karo</h6>
    <p class="small text-muted mb-2">Neeche likhe parcels ke ilawa saare Air orders (unke items, history aur sheet-sync wali invoices ke saath) delete honge. Pehle sirf ginti dikhegi.</p>
    <form method="POST" action="{{ route('sheet-sync.purge-air') }}" class="row g-2 align-items-end">@csrf
        <div class="col-md-5"><label class="form-label small mb-0">Rakhne wale PK number (comma se alag)</label>
            <input name="keep" class="form-control form-control-sm" value="{{ session('purge_keep', 'PK20262591') }}" required></div>
        <div class="col-md-3"><label class="form-label small mb-0">Asli delete ke liye <b>DELETE</b> likhein</label>
            <input name="confirm" class="form-control form-control-sm" autocomplete="off" placeholder="khali = sirf ginti"></div>
        <div class="col-md-4"><button class="btn btn-sm btn-outline-danger">Ginti dekho / Delete</button></div>
    </form>
</div></div>
@endsection

@push('scripts')
<script>
async function saveSheetOverride(job, field, value) {
    const res = await fetch(@json(route('sheet-sync.override')), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json',
                   'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
        body: JSON.stringify({ job, field, value })
    });
    if (!res.ok) throw new Error((await res.json()).message || 'Save failed');
}
// Customer picker: choose an existing CRM customer → saved by id, their number shows by itself
document.querySelectorAll('.cust-pick').forEach(el => {
    el.addEventListener('change', async () => {
        const m = el.value.match(/\(#(\d+)\)\s*$/);
        const id = m ? m[1] : '';
        const hint = el.parentElement.querySelector('.cust-hint');
        let co = el.parentElement.querySelector('.cust-company');
        if (!co) { co = document.createElement('div'); co.className = 'cust-company'; hint.before(co); }
        co.textContent = (id && window.CUST_COMPANY[id]) ? window.CUST_COMPANY[id] : '';
        if (el.value.trim() !== '' && !id) {
            hint.textContent = 'List se customer chunein (naam ke saath #id)';
            el.classList.add('is-new'); return;
        }
        try {
            await saveSheetOverride(el.dataset.job, 'customer_id', id);
            el.classList.remove('is-new', 'is-linked'); el.classList.add('is-edited', 'saved');
            hint.textContent = id ? 'CRM customer #' + id + ' — save ho gaya' : 'Sheet wala naam use hoga';
            // customer's own sales person replaces whatever the sheet / dropdown had
            const salesId = id ? window.CUST_SALES[id] : null;
            const salesCell = document.querySelector('[data-sales-for="' + el.dataset.job + '"]');
            if (salesCell && salesId && window.USER_NAMES[salesId]) {
                salesCell.innerHTML = '';
                salesCell.append(window.USER_NAMES[salesId]);
                const h = document.createElement('div'); h.className = 'cust-hint'; h.textContent = 'Customer ka sales person';
                salesCell.append(h);
            }
            const phoneCell = document.querySelector('[data-phone-for="' + el.dataset.job + '"]');
            if (phoneCell && id && window.CUST_MOBILE[id]) {
                phoneCell.className = 'text-muted';
                phoneCell.textContent = window.CUST_MOBILE[id];
            }
        } catch (e) { alert(e.message); }
    });
});
// Row selection: only ticked rows are synced
function refreshTickCount() {
    const n = document.querySelectorAll('.row-tick:checked').length;
    document.getElementById('selCount').textContent = n;
    document.getElementById('selBtn').disabled = n === 0;
}
function tickRows(mode) {
    document.querySelectorAll('.row-tick').forEach(c => { c.checked = mode === 'new' ? c.dataset.action === 'created' : false; });
    refreshTickCount();
}
function confirmSelected(form) {
    const n = document.querySelectorAll('.row-tick:checked').length;
    if (!n) { alert('Pehle kam az kam ek row tick karein.'); return false; }
    const b = document.getElementById('selBtn'); b.disabled = true; b.textContent = 'Syncing…';
    return true;
}
document.querySelectorAll('.row-tick').forEach(c => c.addEventListener('change', refreshTickCount));
document.getElementById('tickAll')?.addEventListener('change', e => {
    document.querySelectorAll('.row-tick').forEach(c => c.checked = e.target.checked);
    refreshTickCount();
});
refreshTickCount();

// Bill = C.W × Rate, Total Cost = C.W × Cost/KG, Profit = Bill − Total Cost (live, as you type)
function sheetNum(v) { const n = parseFloat(String(v ?? '').replace(/,/g, '')); return isNaN(n) ? 0 : n; }
function recalcRow(tr) {
    const val = (f, dflt) => { const i = tr.querySelector('.sheet-edit[data-field="' + f + '"]'); return i ? sheetNum(i.value) : dflt; };
    const gw = val('gross_weight', 0);
    let cw = val('charge_weight', sheetNum(tr.dataset.cw)); if (!cw) cw = gw;
    const rate = val('rate', sheetNum(tr.dataset.rate)), cost = val('cost_rate', sheetNum(tr.dataset.cost));
    const bill = tr.dataset.fixedBill !== '' ? sheetNum(tr.dataset.fixedBill) : cw * rate;
    const total = tr.dataset.fixedCost !== '' ? sheetNum(tr.dataset.fixedCost) : cw * cost;
    const profit = tr.dataset.fixedProfit !== '' ? sheetNum(tr.dataset.fixedProfit) : (bill > 0 && total > 0 ? bill - total : 0);
    const out = { bill, total_cost: total, profit };
    tr.querySelectorAll('.calc-cell.is-auto').forEach(td => {
        const n = Math.round(out[td.dataset.calc] || 0);
        td.textContent = n ? n.toLocaleString('en-US') : '';
        td.classList.toggle('neg', n < 0);
    });
}
document.querySelectorAll('.sheet-edit[data-field="rate"], .sheet-edit[data-field="cost_rate"], .sheet-edit[data-field="charge_weight"], .sheet-edit[data-field="gross_weight"]')
    .forEach(el => el.addEventListener('input', () => recalcRow(el.closest('tr'))));

document.querySelectorAll('.sheet-edit').forEach(el => {
    el.addEventListener('change', async () => {
        el.classList.remove('saved');
        try {
            const res = await fetch(@json(route('sheet-sync.override')), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json',
                           'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                body: JSON.stringify({ job: el.dataset.job, field: el.dataset.field, value: el.value })
            });
            if (!res.ok) throw new Error((await res.json()).message || 'Save failed');
            el.classList.add('saved', 'is-edited');
            el.classList.remove('is-missing');
        } catch (e) { alert(e.message); }
    });
});
</script>
@endpush
