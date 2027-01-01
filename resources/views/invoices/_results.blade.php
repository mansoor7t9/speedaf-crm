<div id="ordersResults">
<header class="crm-page-heading"><div><nav aria-label="Breadcrumb"><a href="{{ route('dashboard') }}">Home</a> › Finance › Invoices</nav><h1>Invoices</h1></div></header>

{{-- Filters --}}
<div class="card mb-3 p-3 filter-form">
    <form method="GET" action="{{ route('invoices.index') }}" class="filter-grid" id="invoicesFilterForm">
        <input type="hidden" name="tab" value="{{ $tab }}">
        @foreach(['per_page','branch_id','service'] as $field)
        @if(request()->filled($field))<input type="hidden" name="{{ $field }}" value="{{ request($field) }}">@endif
        @endforeach
        <div class="filter-field" style="grid-column:span 2;">
            <label>Search</label>
            <div class="input-group">
                <span class="input-group-text border-end-0 bg-white" style="height:34px;"><i class="bi bi-search" style="font-size:.75rem;color:#94a3b8;"></i></span>
                <input type="text" name="search" class="form-control border-start-0" placeholder="Invoice #, customer..." value="{{ request('search') }}" style="height:34px;">
            </div>
        </div>
        <div class="filter-field">
            <label>Status</label>
            <select name="status" class="form-select">
                <option value="">All</option>
                @foreach(['draft'=>'Draft','created'=>'Created','sent'=>'Sent','partial'=>'Partially Paid','paid'=>'Paid','overdue'=>'Overdue','cancelled'=>'Void'] as $v=>$l)
                <option value="{{ $v }}" {{ request('status')===$v?'selected':'' }}>{{ $l }}</option>
                @endforeach
            </select>
        </div>
        <div class="filter-field">
            <label>Issued From</label>
            <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}">
        </div>
        <div class="filter-field">
            <label>Issued To</label>
            <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}">
        </div>
        @if(auth()->user()->isAdmin() || auth()->user()->isFinance())
        <div class="filter-field">
            <label>Created By</label>
            <select name="employee_id" class="form-select">
                <option value="">All</option>
                @foreach($employees ?? [] as $emp)
                <option value="{{ $emp->id }}" {{ request('employee_id')==$emp->id?'selected':'' }}>{{ $emp->name }}</option>
                @endforeach
            </select>
        </div>
        @endif
        <div class="filter-field filter-actions">
            <label>&nbsp;</label>
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-crm" style="height:34px;"><i class="bi bi-search me-1"></i>Search</button>
                <a href="{{ route('invoices.index') }}" class="btn btn-outline-secondary" style="height:34px;display:flex;align-items:center;"><i class="bi bi-x"></i></a>
            </div>
        </div>
        <div class="filter-field filter-actions">
            <label>&nbsp;</label>
            <div class="d-flex gap-2">
                <div class="dropdown">
                    <button type="button" class="btn btn-outline-secondary" data-bs-toggle="dropdown" data-bs-auto-close="outside">Columns</button>
                    <div class="dropdown-menu p-2" data-invoice-columns style="max-height:55vh;overflow:auto"></div>
                </div>
                @if(auth()->user()->isAdmin() || auth()->user()->isFinance())
                <a class="btn btn-outline-secondary" target="_blank" rel="noopener" download
                   href="{{ route('invoices.index',['export'=>'csv'] + request()->except(['page','export'])) }}">Export CSV</a>
                @endif
            </div>
        </div>
    </form>
</div>

<div class="d-flex justify-content-end mb-3">
    <button type="button" onclick="openNewInvoiceModal()" class="btn btn-crm" style="white-space:nowrap;">
        <i class="bi bi-plus me-1"></i>New Invoice
    </button>
</div>

{{-- Unified pipeline + table card --}}
<div class="oa-card">

    {{-- Status pipeline --}}
    <div class="oa-pipeline">
        @php
        $pipes = [
            ['all',            'All',            $tabCounts['all']],
            ['draft',          'Draft',          $tabCounts['draft']],
            ['unpaid',         'Unpaid',           $tabCounts['unpaid']],
            ['partially_paid', 'Partially Paid', $tabCounts['partially_paid']],
            ['paid',           'Paid',           $tabCounts['paid']],
            ['overdue',        'Overdue',        $tabCounts['overdue']],
            ['void',           'Void',           $tabCounts['void']],
            ['this_month',     'This Month',     $tabCounts['this_month']],
            ['archived',       'Archived',       $tabCounts['archived']],
        ];
        @endphp
        @foreach($pipes as [$key,$label,$count])
        <a href="{{ route('invoices.index', ['tab'=>$key] + request()->only(['search','date_from','date_to','employee_id','branch_id','service','per_page'])) }}" class="oa-tab {{ $tab === $key ? 'active' : '' }}">
            {{ $label }} <span class="cnt">{{ $count }}</span>
        </a>
        @endforeach

        <div class="oa-summary-compact">
            <div>
                <div class="oa-summary-compact-value">{{ $totals['count'] }}</div>
                <div class="oa-summary-compact-label">Invoices</div>
            </div>
            <span class="oa-summary-compact-divider"></span>
            <div>
                <div class="oa-summary-compact-value">PKR {{ number_format($totals['outstanding']/1000000,1) }}M</div>
                <div class="oa-summary-compact-label">Outstanding</div>
            </div>
            <span class="oa-summary-compact-divider"></span>
            <div>
                <div class="oa-summary-compact-value" style="color:#ff8300;">PKR {{ number_format($totals['collected']/1000000,1) }}M</div>
                <div class="oa-summary-compact-label">Collected</div>
            </div>
        </div>
    </div>

    {{-- Toolbar --}}
    <div class="oa-toolbar">
        <div class="oa-perpage">
            Rows per page
            <select class="oa-perpage-select">
                @foreach([10,20,25,50,100] as $pp)
                <option value="{{ $pp }}" {{ (int)request('per_page',25)===$pp?'selected':'' }}>{{ $pp }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div id="invBulkBar" class="d-none align-items-center justify-content-between mb-2" style="background:#fef2f2;border:1px solid #fecaca;border-radius:6px;padding:8px 14px;">
        <span style="font-size:.8rem;color:#991b1b;font-weight:600;"><span id="invBulkCount">0</span> invoice(s) selected</span>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="invClearSelection()">Clear</button>
            <button type="button" class="btn btn-sm btn-danger" onclick="invBulkDelete()"><i class="bi bi-trash me-1"></i>Delete Selected</button>
        </div>
    </div>

<div class="crm-table-wrap">
<table class="crm-table">
    <thead>
        <tr>
            <th style="width:28px;"><input type="checkbox" id="invSelectAllBox" onclick="document.querySelectorAll('.inv-check').forEach(c=>c.checked=this.checked); invUpdateBulkBar();"></th>
            <th>Invoice No.</th>
            <th>Customer</th>
            <th>Status</th>
            <th>Order Ref.</th>
            <th>Account</th>
            <th>Issue Date</th>
            <th>Due Date</th>
            <th class="text-end">Subtotal</th>
            <th class="text-end">Tax</th>
            <th class="text-end">Discount</th>
            <th class="text-end">Items</th>
            <th class="text-end">Paid</th>
            <th class="text-end">Total</th>
            <th>Created By</th>
            <th style="width:50px;">Actions</th>
        </tr>
    </thead>
    <tbody>
@forelse($invoices as $invoice)
@php
$statusColors = [
    'draft'=>'#94a3b8','sent'=>'#0ea5e9','partial'=>'#f59e0b',
    'paid'=>'#10b981','overdue'=>'#ef4444','cancelled'=>'#94a3b8',
];
$sColor = $statusColors[$invoice->status] ?? '#94a3b8';
$firstOrder = $invoice->order ?? $invoice->orders->first();
$orderRef = $firstOrder?->speedaf_tracking_number ?: ($firstOrder?->order_number ?? '—');
@endphp
        <tr>
            <td><input type="checkbox" class="inv-check" value="{{ $invoice->id }}" onchange="invUpdateBulkBar()"></td>
            <td><a href="{{ route('invoices.show', $invoice) }}" class="inv-num">{{ $invoice->invoice_number }}</a></td>
            <td><span class="cust-name">{{ $invoice->customer?->name ?? '—' }}</span></td>
            <td>
                <span class="status-badge" style="background:{{ $sColor }}1a;color:{{ $sColor }};">
                    <span class="dot" style="background:{{ $sColor }};"></span>{{ $invoice->status_label }}
                </span>
            </td>
            <td>{{ $orderRef }}</td>
            <td>{{ $invoice->customer?->customer_code ?? '—' }}</td>
            <td>{{ $invoice->invoice_date?->format('d M') }}</td>
            <td>{{ $invoice->due_date?->format('d M') }}</td>
            <td class="text-end">PKR {{ number_format($invoice->subtotal ?? 0) }}</td>
            <td class="text-end">{{ number_format($invoice->tax_amount ?? 0) }}</td>
            <td class="text-end">{{ number_format($invoice->discount_amount ?? 0) }}</td>
            <td class="text-end">{{ $invoice->items_count ?? $invoice->items()->count() }}</td>
            <td class="text-end">{{ number_format($invoice->paid_amount ?? 0) }}</td>
            <td class="text-end" style="font-weight:700;">PKR {{ number_format($invoice->total_amount ?? 0) }}</td>
            <td>{{ $invoice->createdBy?->name ?? '—' }}</td>
            <td>
                <div class="row-actions">
                    <a href="{{ route('invoices.pdf', $invoice) }}" class="icon-btn" title="Download PDF"><i class="bi bi-file-earmark-pdf"></i></a>
                    <a href="#" class="icon-btn text-danger" title="Delete" onclick="event.preventDefault(); invDeleteOne({{ $invoice->id }}, '{{ $invoice->invoice_number }}');"><i class="bi bi-trash"></i></a>
                </div>
            </td>
        </tr>
@empty
        <tr>
            <td colspan="16">
                <div class="crm-table-empty">
                    <i class="bi bi-receipt" style="font-size:2.5rem;color:#e2e8f0;display:block;margin-bottom:10px;"></i>
                    <div style="color:#94a3b8;font-size:.88rem;">No invoices found</div>
                    <div class="mt-3"><button type="button" onclick="openNewInvoiceModal()" class="btn btn-crm btn-sm">Create First Invoice</button></div>
                </div>
            </td>
        </tr>
@endforelse
    </tbody>
</table>
</div>
</div>{{-- /.oa-card --}}

<div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">
    <div style="font-size:.78rem;color:#94a3b8;">Showing {{ $invoices->firstItem() ?? 0 }}–{{ $invoices->lastItem() ?? 0 }} of {{ $invoices->total() }} invoices</div>
    @if($invoices->hasPages())
    {{ $invoices->withQueryString()->links('pagination::bootstrap-5') }}
    @endif
</div>

</div>
