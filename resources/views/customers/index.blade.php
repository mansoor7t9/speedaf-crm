@extends('layouts.app')
@section('title', 'Customers')

@section('content')

<style>
.filter-grid { display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:10px 12px;align-items:end; }
.filter-field label { display:block;font-size:.62rem;font-weight:700;color:var(--primary);text-transform:uppercase;letter-spacing:.4px;margin-bottom:4px; }
.filter-field .form-control,
.filter-field .form-select { height:34px;font-size:.78rem;border-radius:8px;width:100%; }
.filter-actions { display:flex;gap:8px; }

/* ── Summary strip ─────────────────────────── */
.oa-summary {
    display:flex; gap:0; margin-bottom:16px; border-radius:16px; overflow:hidden;
    background:linear-gradient(135deg, rgba(255,106,0,.07), rgba(255,106,0,.015));
    border:1px solid var(--border);
}
.oa-summary-item { flex:1; padding:18px 24px; border-right:1px solid var(--border); }
.oa-summary-item:last-child { border-right:none; }
.oa-summary-value { font-size:1.5rem; font-weight:800; color:var(--dark); line-height:1; }
.oa-summary-label { font-size:.66rem; font-weight:700; color:var(--text-muted); text-transform:uppercase; letter-spacing:.6px; margin-top:5px; }

/* ── Unified pipeline + table card ─────────── */
.oa-card { background:#fff; border:1px solid var(--border); border-radius:16px; overflow:hidden; }
.oa-pipeline { display:flex; gap:4px; padding:14px 20px; overflow-x:auto; border-bottom:1px solid var(--border); }
.oa-pipeline::-webkit-scrollbar { height:0; }
.oa-tab {
    display:flex; align-items:center; gap:7px; padding:8px 14px; border-radius:10px;
    font-size:.78rem; font-weight:700; color:var(--text-muted); text-decoration:none; white-space:nowrap;
    transition:all .15s;
}
.oa-tab:hover { background:var(--bg-tint); color:var(--dark); }
.oa-tab.active { background:var(--primary); color:#fff; box-shadow:0 2px 8px rgba(255,106,0,.3); }
.oa-tab .cnt { font-size:.68rem; opacity:.75; font-weight:700; }
.oa-tab.active .cnt { opacity:.9; }

.oa-toolbar { display:flex; align-items:center; justify-content:space-between; padding:11px 20px; border-bottom:1px solid var(--border); background:var(--bg-tint); flex-wrap:wrap; gap:10px; }
.oa-toolbar-text { font-size:.76rem; color:var(--text-muted); font-weight:600; }

.crm-table-wrap { overflow-x:auto; }
.crm-table { width:100%;border-collapse:collapse;font-size:.8rem;min-width:1180px; }
.crm-table thead th {
    white-space:nowrap;
    font-size:.65rem;font-weight:700;text-transform:uppercase;letter-spacing:.6px;
    color:var(--text-muted);background:var(--bg-tint);padding:10px 12px;border-bottom:1px solid var(--border);text-align:left;
}
.crm-table tbody td { padding:10px 12px;vertical-align:middle;border-bottom:1px solid var(--border);white-space:nowrap; }
.crm-table tbody tr:nth-child(even) { background:#fdfcfa; }
.crm-table tbody tr:hover { background:rgba(255,106,0,.05); }
.cust-name { font-weight:700;font-size:.82rem;color:var(--dark); }
.cust-sub { font-size:.68rem;color:var(--text-muted); }
.status-badge {
    display:inline-flex;align-items:center;gap:5px;font-size:.7rem;font-weight:700;
    padding:4px 10px;border-radius:999px;white-space:nowrap;
}
.status-badge .dot { width:6px;height:6px;border-radius:50%;display:inline-block;flex-shrink:0; }
.label-tag { font-size:.66rem;font-weight:700;padding:3px 9px;border-radius:6px;white-space:nowrap; }
.staff-chip { display:inline-flex;align-items:center;gap:6px;font-size:.76rem;font-weight:600;color:var(--dark); }
.staff-avatar { width:20px;height:20px;border-radius:50%;background:var(--dark);color:var(--primary);font-size:.6rem;font-weight:800;display:flex;align-items:center;justify-content:center;flex-shrink:0; }
.row-actions { display:flex;gap:4px;align-items:center;flex-wrap:nowrap; }
.icon-btn {
    width:27px;height:27px;border-radius:8px;border:1px solid var(--border);background:#fff;color:var(--text-muted);
    display:flex;align-items:center;justify-content:center;font-size:.75rem;text-decoration:none;
    cursor:pointer;transition:all .15s;flex-shrink:0;
}
.icon-btn:hover { background:var(--bg-tint);color:var(--dark);border-color:#ffd8ad; }
.icon-btn.del-icon { border-color:rgba(239,68,68,.3);background:rgba(239,68,68,.06);color:#ef4444; }
.icon-btn.del-icon:hover { background:rgba(239,68,68,.12); }
.crm-table-empty { padding:56px 20px;text-align:center; }
</style>
<header class="crm-page-heading"><div><nav aria-label="Breadcrumb"><a href="{{ route('dashboard') }}">Home</a> › Customers</nav><h1>Customers</h1></div></header>

{{-- Filters --}}
<div class="card mb-3">
    <div class="card-body py-3 px-4">
        <form method="GET" class="filter-grid">
            <div class="filter-field">
                <label>Search</label>
                <input type="text" name="search" class="form-control" placeholder="Name, phone, account..." value="{{ request('search') }}">
            </div>
            <div class="filter-field">
                <label>Service Type</label>
                <select name="service_type" class="form-select">
                    <option value="">All</option>
                    <option value="air_cargo" {{ request('service_type')=='air_cargo'?'selected':'' }}>Air Cargo</option>
                    <option value="sea_cargo" {{ request('service_type')=='sea_cargo'?'selected':'' }}>Sea Cargo</option>
                    <option value="both" {{ request('service_type')=='both'?'selected':'' }}>Air &amp; Sea</option>
                </select>
            </div>
            <div class="filter-field">
                <label>City</label>
                <input type="text" name="city" class="form-control" placeholder="All" value="{{ request('city') }}">
            </div>
            <div class="filter-field">
                <label>Label</label>
                <select name="customer_label" class="form-select">
                    <option value="">All</option>
                    <option value="Lead" {{ request('customer_label')=='Lead'?'selected':'' }}>Lead</option>
                    <option value="VIP" {{ request('customer_label')=='VIP'?'selected':'' }}>VIP</option>
                    <option value="Regular" {{ request('customer_label')=='Regular'?'selected':'' }}>Regular</option>
                    <option value="New" {{ request('customer_label')=='New'?'selected':'' }}>New</option>
                    <option value="At Risk" {{ request('customer_label')=='At Risk'?'selected':'' }}>At Risk</option>
                    <option value="Suspended" {{ request('customer_label')=='Suspended'?'selected':'' }}>Suspended</option>
                </select>
            </div>
            <div class="filter-field">
                <label>Sales Person</label>
                <select name="assigned_to" class="form-select">
                    <option value="">All</option>
                    @foreach($employees as $emp)
                    <option value="{{ $emp->id }}" {{ request('assigned_to')==$emp->id?'selected':'' }}>{{ $emp->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="filter-field filter-actions">
                <label>&nbsp;</label>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-crm" style="height:34px;"><i class="bi bi-search me-1"></i>Search</button>
                    <a href="{{ route('customers.index') }}" class="btn btn-outline-secondary" style="height:34px;display:flex;align-items:center;"><i class="bi bi-x"></i></a>
                </div>
            </div>
            <div class="filter-field filter-actions">
                <label>&nbsp;</label>
                <button type="button" class="btn btn-crm" style="height:34px;white-space:nowrap;" onclick="openCreateCustomerModal()">
                    <i class="bi bi-plus me-1"></i>New Customer
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Summary strip --}}
<div class="oa-summary">
    <div class="oa-summary-item">
        <div class="oa-summary-value">{{ number_format($totalCustomers) }}</div>
        <div class="oa-summary-label">Total Customers</div>
    </div>
    <div class="oa-summary-item">
        <div class="oa-summary-value">{{ number_format($activeCustomers) }}</div>
        <div class="oa-summary-label">Active Customers</div>
    </div>
    <div class="oa-summary-item">
        <div class="oa-summary-value">PKR {{ $totalRevenue >= 1000000 ? number_format($totalRevenue/1000000,1).'M' : number_format($totalRevenue) }}</div>
        <div class="oa-summary-label">Total Revenue</div>
    </div>
</div>

<div class="oa-toolbar" style="border-radius:16px 16px 0 0;border-bottom:none;">
    <div class="oa-toolbar-text">Showing {{ $customers->firstItem() ?? 0 }}–{{ $customers->lastItem() ?? 0 }} of {{ $customers->total() }} customers</div>
</div>

<div class="oa-card" style="border-radius:0 0 16px 16px;border-top:none;">
    {{-- Status pipeline --}}
    <div class="oa-pipeline">
        <a href="{{ route('customers.index', array_merge(request()->except(['status','customer_label','page']), [])) }}" class="oa-tab {{ !request('status') && !request('customer_label') ? 'active' : '' }}">All</a>
        <a href="{{ route('customers.index', array_merge(request()->except(['customer_label','page']), ['status'=>'active'])) }}" class="oa-tab {{ request('status')=='active' ? 'active' : '' }}">Active</a>
        <a href="{{ route('customers.index', array_merge(request()->except(['status','page']), ['customer_label'=>'Lead'])) }}" class="oa-tab {{ request('customer_label')=='Lead' ? 'active' : '' }}">Lead</a>
        <a href="{{ route('customers.index', array_merge(request()->except(['status','page']), ['customer_label'=>'VIP'])) }}" class="oa-tab {{ request('customer_label')=='VIP' ? 'active' : '' }}">VIP</a>
        <a href="{{ route('customers.index', array_merge(request()->except(['status','page']), ['customer_label'=>'New'])) }}" class="oa-tab {{ request('customer_label')=='New' ? 'active' : '' }}">New</a>
        <a href="{{ route('customers.index', array_merge(request()->except(['customer_label','page']), ['status'=>'inactive'])) }}" class="oa-tab {{ request('status')=='inactive' ? 'active' : '' }}">Inactive</a>
        <a href="{{ route('customers.index', array_merge(request()->except(['status','page']), ['customer_label'=>'Suspended'])) }}" class="oa-tab {{ request('customer_label')=='Suspended' ? 'active' : '' }}">Suspended</a>
    </div>

    <div class="crm-table-wrap">
        <table class="crm-table">
            <thead>
                <tr>
                    <th>Customer Code</th>
                    <th>Customer Name</th>
                    <th>Company</th>
                    <th>Phone</th>
                    <th>City</th>
                    <th>Service Type</th>
                    <th>Orders</th>
                    <th>Label</th>
                    <th>Status</th>
                    <th>Sales Person</th>
                    <th>Joined</th>
                    <th style="width:90px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($customers as $cust)
                @php
                    $custJson = $cust->only(['id','name','name_chinese','company_name','mobile','whatsapp','email','city','address','service_type','source','notes','assigned_to','status','customer_label','customer_category']);
                    $custStart = optional($cust->contract_start_date)->format('Y-m-d');
                    $custEnd = optional($cust->contract_end_date)->format('Y-m-d');
                    $labelColors = [
                        'VIP'       => ['bg'=>'rgba(245,158,11,.12)','fg'=>'#b45309'],
                        'Regular'   => ['bg'=>'rgba(14,165,233,.12)','fg'=>'#0369a1'],
                        'New'       => ['bg'=>'rgba(16,185,129,.12)','fg'=>'#047857'],
                        'At Risk'   => ['bg'=>'rgba(239,68,68,.12)','fg'=>'#b91c1c'],
                        'Lead'      => ['bg'=>'rgba(255,106,0,.12)','fg'=>'#c2410c'],
                        'Suspended' => ['bg'=>'rgba(100,116,139,.15)','fg'=>'#334155'],
                    ];
                    $lc = $labelColors[$cust->customer_label] ?? ['bg'=>'#f1f5f9','fg'=>'#64748b'];
                @endphp
                <tr>
                    <td><span class="cust-name">{{ $cust->customer_code }}</span></td>
                    <td>
                        <div class="cust-name">{{ $cust->name }}</div>
                        @if($cust->name_chinese)<div class="cust-sub">{{ $cust->name_chinese }}</div>@endif
                    </td>
                    <td style="font-size:.8rem;">{{ $cust->company_name ?? '—' }}</td>
                    <td>
                        <div style="font-size:.8rem;">{{ $cust->mobile }}</div>
                        @if($cust->whatsapp)<div class="cust-sub" style="color:#25d366;"><i class="bi bi-whatsapp me-1"></i>{{ $cust->whatsapp }}</div>@endif
                    </td>
                    <td style="font-size:.8rem;">{{ $cust->city ?? '—' }}</td>
                    <td style="font-size:.8rem;">{{ $cust->service_type_label }}</td>
                    <td style="font-size:.8rem;">{{ $cust->orders_count }}</td>
                    <td>
                        @if($cust->customer_label)
                        <span class="label-tag" style="background:{{ $lc['bg'] }};color:{{ $lc['fg'] }};">{{ $cust->customer_label }}</span>
                        @else
                        <span class="cust-sub">—</span>
                        @endif
                    </td>
                    <td>
                        <span class="status-badge" style="background:{{ $cust->status==='active' ? 'rgba(16,185,129,.12)' : 'rgba(100,116,139,.12)' }};color:{{ $cust->status==='active' ? '#047857' : '#475569' }};">
                            <span class="dot" style="background:{{ $cust->status==='active' ? '#10b981' : '#64748b' }};"></span>{{ ucfirst($cust->status) }}
                        </span>
                    </td>
                    <td>
                        @if($cust->assignedTo)
                        <span class="staff-chip"><span class="staff-avatar">{{ strtoupper(substr($cust->assignedTo->name,0,1)) }}</span>{{ $cust->assignedTo->name }}</span>
                        @else
                        <span class="cust-sub">Unassigned</span>
                        @endif
                    </td>
                    <td class="cust-sub">{{ $cust->created_at->format('d M Y') }}</td>
                    <td>
                        <div class="row-actions">
                            <a href="{{ route('customers.show', $cust) }}" class="icon-btn" title="View"><i class="bi bi-eye"></i></a>
                            <button type="button" class="icon-btn" title="Edit" onclick='openEditCustomerModal(@json($custJson), @json($custStart), @json($custEnd))'><i class="bi bi-pencil"></i></button>
                            <form action="{{ route('customers.destroy', $cust) }}" method="POST" onsubmit="return confirm('Delete {{ $cust->name }}?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="icon-btn del-icon" title="Delete"><i class="bi bi-trash"></i></button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="12">
                        <div class="crm-table-empty">
                            <i class="bi bi-people" style="font-size:2.5rem;color:#cbd5e1;display:block;margin-bottom:10px;"></i>
                            <div style="font-size:.9rem;color:var(--text-muted);">No customers found</div>
                            <button type="button" class="btn btn-crm btn-sm mt-3" onclick="openCreateCustomerModal()">Add First Customer</button>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($customers->hasPages())
    <div class="d-flex align-items-center justify-content-between px-4 py-3" style="border-top:1px solid var(--border);">
        <div class="oa-toolbar-text">Showing {{ $customers->firstItem() }}–{{ $customers->lastItem() }} of {{ $customers->total() }}</div>
        {{ $customers->withQueryString()->links('pagination::bootstrap-5') }}
    </div>
    @endif
</div>

@include('customers._modal')

@endsection

@push('scripts')
@include('customers._modal_scripts')
@endpush
