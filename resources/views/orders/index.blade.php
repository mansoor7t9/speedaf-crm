@extends('layouts.app')
@section('title','Orders')
@section('content')

<style>
input[type=number]::-webkit-inner-spin-button,
input[type=number]::-webkit-outer-spin-button { -webkit-appearance:none;margin:0; }
input[type=number] { -moz-appearance:textfield; }

.order-card {
    background:#fff;
    border:1px solid #f1f5f9;
    border-radius:12px;
    overflow:hidden;
    transition:box-shadow .15s, transform .15s;
    margin-bottom:8px;
}
.order-card:hover {
    box-shadow:0 4px 16px rgba(0,0,0,.07);
    transform:translateY(-1px);
}
.next-btn {
    font-size:.72rem;padding:4px 12px;border-radius:20px;
    font-weight:600;cursor:pointer;border:none;transition:all .15s;white-space:nowrap;
}
.del-btn {
    width:26px;height:26px;border-radius:6px;
    border:1px solid rgba(239,68,68,.3);
    background:rgba(239,68,68,.06);color:#ef4444;
    cursor:pointer;display:flex;align-items:center;justify-content:center;
    font-size:.75rem;transition:all .15s;
}
.del-btn:hover{background:rgba(239,68,68,.12);}
.filter-form .form-control,
.filter-form .form-select { height:34px;font-size:.78rem;border-radius:8px; }
.filter-form .btn { height:34px;font-size:.78rem;border-radius:8px; }
.pipe-pill {
    display:inline-flex;flex-direction:column;align-items:center;
    padding:8px 6px;border-radius:10px;text-decoration:none;
    transition:all .15s;min-width:72px;flex:1;
}
.pipe-pill:hover { transform:translateY(-1px); }

/* ── Dense data table (Speedaf OPA-style) ───────────────── */
.filter-grid { display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:10px 12px;align-items:end; }
.filter-field label { display:block;font-size:.62rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.4px;margin-bottom:4px; }
.filter-field .form-control,
.filter-field .form-select { height:34px;font-size:.78rem;border-radius:8px;width:100%; }
.filter-actions { display:flex;gap:8px; }
.quick-dates { display:flex;gap:6px;margin-top:10px;padding-top:10px;border-top:1px solid #f1f5f9; }
.quick-date-btn {
    font-size:.72rem;padding:5px 14px;border-radius:7px;text-decoration:none;font-weight:700;
    border:1.5px solid #e2e8f0;background:#fff;color:#64748b;transition:all .15s;
}
.quick-date-btn.active { background:#ff8300;color:#fff;border-color:#ff8300; }

.crm-table-card { border:1px solid #f1f5f9;border-radius:12px;background:#fff;overflow:hidden; }
.crm-table-wrap { overflow-x:auto; }
.crm-table { width:100%;border-collapse:collapse;font-size:.8rem;min-width:1080px; }
.crm-table thead th {
    position:sticky;top:0;background:#fafafa;z-index:1;white-space:nowrap;
    font-size:.65rem;font-weight:700;text-transform:uppercase;letter-spacing:.6px;
    color:#94a3b8;padding:9px 12px;border-bottom:1px solid #e2e8f0;text-align:left;
}
.crm-table tbody td { padding:8px 12px;vertical-align:middle;border-bottom:1px solid #f1f5f9;white-space:nowrap; }
.crm-table tbody tr:nth-child(even) { background:#fbfcfe; }
.crm-table tbody tr:hover { background:#fff7ed; }
.order-num { font-weight:700;font-size:.82rem;color:#0f172a;text-decoration:none; }
.order-num:hover { color:#ff8300; }
.sub-code { font-size:.65rem;color:#94a3b8;margin-top:2px; }
.mini-badge { font-size:.6rem;font-weight:700;padding:1px 6px;border-radius:4px;margin-left:4px;white-space:nowrap; }
.status-text { font-size:.76rem;font-weight:700;display:inline-flex;align-items:center;gap:5px; }
.status-dot { width:7px;height:7px;border-radius:50%;display:inline-block;flex-shrink:0; }
.cust-name { font-weight:600;font-size:.8rem;color:#0f172a; }
.cust-sub { font-size:.68rem;color:#94a3b8; }
.track-code { font-size:.7rem;background:#fff7ed;color:#ff8300;padding:1px 6px;border-radius:4px;font-family:monospace; }
.track-more { font-size:.65rem;color:#94a3b8;margin-left:2px; }
.row-actions { display:flex;gap:4px;align-items:center;flex-wrap:nowrap; }
.icon-btn {
    width:26px;height:26px;border-radius:6px;border:1px solid #e2e8f0;background:#fff;color:#64748b;
    display:flex;align-items:center;justify-content:center;font-size:.75rem;text-decoration:none;
    cursor:pointer;transition:all .15s;flex-shrink:0;
}
.icon-btn:hover { background:#f8fafc;color:#0f172a;border-color:#cbd5e1; }
.icon-btn.next-icon { color:#fff;border:none;box-shadow:0 2px 6px rgba(0,0,0,.15); }
.icon-btn.del-icon { border-color:rgba(239,68,68,.3);background:rgba(239,68,68,.06);color:#ef4444; }
.icon-btn.del-icon:hover { background:rgba(239,68,68,.12); }
.crm-table-empty { padding:56px 20px;text-align:center; }
</style>

<div class="page-header">
    <div>
        <h1 class="page-title">Orders</h1>
        <p class="page-subtitle">China to Pakistan shipment management</p>
    </div>
    <div class="d-flex gap-2">
        <div class="dropdown">
            <button class="btn btn-outline-secondary btn-sm dropdown-toggle" data-bs-toggle="dropdown">
                <i class="bi bi-download me-1"></i>Export
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="{{ route('export.air.pdf') }}?{{ request()->getQueryString() }}"><i class="bi bi-file-pdf me-2" style="color:#ef4444;"></i>PDF</a></li>
                <li><a class="dropdown-item" href="{{ route('export.air.excel') }}?{{ request()->getQueryString() }}"><i class="bi bi-file-excel me-2" style="color:#10b981;"></i>Excel</a></li>
            </ul>
        </div>
        <a href="{{ route('orders.create') }}" class="btn btn-crm btn-sm">
            <i class="bi bi-plus me-1"></i>New Order
        </a>
    </div>
</div>

{{-- Pipeline Stats --}}
<div class="d-flex gap-2 mb-4 overflow-auto pb-1">
    @php
    $allCount = array_sum(array_values($stats));
    $pipes = [
        [null,                  'All',       $allCount,                         '#0f172a'],
        ['pending',             'Pending',   $stats['pending']??0,              '#94a3b8'],
        ['shipment_inbound',    'Inbound',   $stats['shipment_inbound']??0,     '#ff8300'],
        ['clearance_in_process','Clearance', $stats['clearance_in_process']??0, '#0ea5e9'],
        ['delivery_to_airport', 'Airport',   $stats['delivery_to_airport']??0,  '#8b5cf6'],
        ['flight_departed',     'Departed',  $stats['flight_departed']??0,      '#6366f1'],
        ['customs',             'Customs',   $stats['customs']??0,              '#f59e0b'],
        ['khi_warehouse',       'KHI WH',   $stats['khi_warehouse']??0,        '#10b981'],
        ['payment_received',    'Payment',  $stats['payment_received']??0,      '#f59e0b'],
        ['departed_for_tcs',    'TCS',      $stats['departed_for_tcs']??0,      '#8b5cf6'],
        ['delivered',           'Delivered',$stats['delivered']??0,             '#10b981'],
    ];
    $activeStatus = request('status');
    @endphp
    @foreach($pipes as [$status,$label,$count,$color])
    @php
        $isActive = $status === null ? !$activeStatus : $activeStatus === $status;
        $url      = $status ? route('orders.index').'?status='.$status : route('orders.index');
    @endphp
    <a href="{{ $url }}"
       class="pipe-pill"
       style="background:{{ $isActive ? $color : ($count>0 ? $color.'12' : '#f8fafc') }};
              border:1.5px solid {{ $isActive ? $color : 'transparent' }};
              box-shadow:{{ $isActive ? '0 3px 10px '.$color.'40' : 'none' }};">
        <span style="font-size:1.3rem;font-weight:800;color:{{ $isActive ? '#fff' : ($count>0 ? $color : '#cbd5e1') }};line-height:1;">{{ $count }}</span>
        <span style="font-size:.6rem;font-weight:700;color:{{ $isActive ? 'rgba(255,255,255,.85)' : '#94a3b8' }};text-transform:uppercase;letter-spacing:.3px;margin-top:2px;">{{ $label }}</span>
    </a>
    @endforeach
</div>

{{-- Filters --}}
<div class="card mb-3 p-3 filter-form">
    <form method="GET" class="filter-grid">
        <div class="filter-field" style="grid-column:span 2;">
            <label>Search</label>
            <div class="input-group">
                <span class="input-group-text border-end-0 bg-white" style="height:34px;"><i class="bi bi-search" style="font-size:.75rem;color:#94a3b8;"></i></span>
                <input type="text" name="search" class="form-control border-start-0" placeholder="Order #, customer..." value="{{ request('search') }}" style="height:34px;">
            </div>
        </div>
        <div class="filter-field">
            <label>Status</label>
            <select name="status" class="form-select">
                <option value="">All Status</option>
                @foreach([
                    'pending'=>'Pending',
                    'shipment_inbound'=>'Inbound',
                    'clearance_in_process'=>'Clearance',
                    'delivery_to_airport'=>'To Airport',
                    'flight_departed'=>'Departed',
                    'customs'=>'Customs',
                    'khi_warehouse'=>'KHI WH',
                    'payment_received'=>'Payment',
                    'departed_for_tcs'=>'TCS',
                    'delivered'=>'Delivered',
                ] as $v=>$l)
                <option value="{{ $v }}" {{ request('status')===$v?'selected':'' }}>{{ $l }}</option>
                @endforeach
            </select>
        </div>
        <div class="filter-field">
            <label>Date From</label>
            <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}">
        </div>
        <div class="filter-field">
            <label>Date To</label>
            <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}">
        </div>
        @if(auth()->user()->canViewAllData())
        <div class="filter-field">
            <label>Staff</label>
            <select name="employee_id" class="form-select">
                <option value="">All Staff</option>
                @foreach(\App\Models\User::where('status','active')->whereNotIn('role',['super_admin'])->get() as $emp)
                <option value="{{ $emp->id }}" {{ request('employee_id')==$emp->id?'selected':'' }}>{{ $emp->name }}</option>
                @endforeach
            </select>
        </div>
        @endif
        <div class="filter-field filter-actions">
            <label>&nbsp;</label>
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-crm" style="height:34px;"><i class="bi bi-search me-1"></i>Search</button>
                <a href="{{ route('orders.index') }}" class="btn btn-outline-secondary" style="height:34px;display:flex;align-items:center;"><i class="bi bi-x"></i></a>
            </div>
        </div>
    </form>
    {{-- Quick dates --}}
    <div class="quick-dates">
        @foreach([
            ['Today',now()->format('Y-m-d'),now()->format('Y-m-d')],
            ['Week',now()->startOfWeek()->format('Y-m-d'),now()->format('Y-m-d')],
            ['Month',now()->startOfMonth()->format('Y-m-d'),now()->format('Y-m-d')],
        ] as [$lbl,$from,$to])
        @php $isActive = request('date_from')===$from && request('date_to')===$to; @endphp
        <a href="{{ route('orders.index') }}?date_from={{ $from }}&date_to={{ $to }}" class="quick-date-btn {{ $isActive?'active':'' }}">{{ $lbl }}</a>
        @endforeach
        <div class="ms-auto" style="font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.5px;align-self:center;">
            {{ $totals['count'] }} shipments &middot;
            <span style="color:#ff8300;">{{ number_format($totals['weight'],2) }} kg</span> &middot;
            <span style="color:#10b981;">PKR {{ number_format($totals['amount']) }}</span>
        </div>
    </div>
</div>

{{-- Orders Table --}}
<div class="crm-table-card">
<div class="crm-table-wrap">
<table class="crm-table">
    <thead>
        <tr>
            <th style="width:28px;"><input type="checkbox" onclick="document.querySelectorAll('.order-check').forEach(c=>c.checked=this.checked)"></th>
            <th>Order #</th>
            <th>Tracking</th>
            <th>Status</th>
            <th>Customer</th>
            <th class="text-end">Weight</th>
            <th class="text-end">Amount</th>
            <th>Staff</th>
            <th>Order Date</th>
            <th style="width:150px;">Actions</th>
        </tr>
    </thead>
    <tbody>
@forelse($orders as $order)
@php
$firstItem  = $order->items->first();
$cnTracking = $firstItem->china_tracking_number ?? null;
$spdTracking= $order->speedaf_tracking_number ?? $firstItem?->speedaf_tracking_number;
$totalItems = $order->items->count();
$nextStatus = $order->next_status;
$nextLabel  = $order->next_status_label;
$statusColors = [
    'pending'=>'#94a3b8','shipment_inbound'=>'#ff8300',
    'clearance_in_process'=>'#0ea5e9','delivery_to_airport'=>'#8b5cf6',
    'flight_departed'=>'#6366f1','customs'=>'#f59e0b',
    'khi_warehouse'=>'#10b981','payment_received'=>'#f59e0b',
    'departed_for_tcs'=>'#8b5cf6','delivered'=>'#10b981','cancelled'=>'#ef4444',
];
$sColor = $statusColors[$order->status] ?? '#94a3b8';
$btnColor = $statusColors[$nextStatus] ?? '#ff8300';
@endphp
        <tr id="row-{{ $order->id }}"
            data-order-id="{{ $order->id }}"
            data-status="{{ $order->status }}"
            data-ship-type="{{ $order->shipment_type }}"
            data-items='@json($order->items->map(fn($it) => ["name"=>$it->product_name,"cn"=>$it->china_tracking_number??""]))'>
            <td><input type="checkbox" class="order-check" value="{{ $order->id }}"></td>
            <td>
                <a href="{{ route('orders.show', $order) }}" class="order-num">{{ $order->order_number }}</a>
                @if($order->branch)<span class="mini-badge" style="background:rgba(99,102,241,.1);color:#6366f1;" title="{{ $order->branch->name }}">{{ $order->branch->code }}</span>@endif
                @if($order->payment_received)<span class="mini-badge" style="background:rgba(16,185,129,.1);color:#10b981;"><i class="bi bi-check-circle-fill"></i></span>@endif
                @if($order->cple_tracking_number)<div class="sub-code">CPLE: {{ $order->cple_tracking_number }}</div>@endif
            </td>
            <td>
                @if($cnTracking)<code class="track-code" style="background:#f1f5f9;color:#475569;">CN: {{ $cnTracking }}</code>@endif
                @if($spdTracking)<code class="track-code">SPD: {{ $spdTracking }}</code>@endif
                @if($order->tcs_tracking_number)<code class="track-code" style="background:rgba(16,185,129,.08);color:#10b981;">{{ $order->local_courier ?? 'TCS' }}: {{ $order->tcs_tracking_number }}</code>@endif
                @if($totalItems > 1)<span class="track-more">+{{ $totalItems-1 }} more item{{ $totalItems-1>1?'s':'' }}</span>@endif
            </td>
            <td><span class="status-text" style="color:{{ $sColor }};"><span class="status-dot" style="background:{{ $sColor }};"></span>{{ $order->status_label }}</span></td>
            <td>
                <div class="cust-name">{{ $order->customer->name ?? 'Deleted Customer' }}</div>
                <div class="cust-sub">{{ $order->customer->mobile ?? '' }}</div>
            </td>
            <td class="text-end">{{ $order->total_weight_kg > 0 ? number_format($order->total_weight_kg,2).' kg' : '—' }}</td>
            <td class="text-end" style="font-weight:700;color:{{ $order->total_amount>0?'#ff8300':'#cbd5e1' }};">{{ $order->total_amount > 0 ? 'PKR '.number_format($order->total_amount) : '—' }}</td>
            <td>{{ $order->assignedTo->name ?? '—' }}</td>
            <td>{{ $order->created_at->format('d M Y') }}</td>
            <td>
                <div class="row-actions">
                    @if($nextStatus && $order->status !== 'delivered' && $order->status !== 'cancelled')
                    @php $canChange = auth()->user()->isOperationsRole() || auth()->user()->isSuperAdmin() || ($nextStatus === 'shipment_inbound' && auth()->user()->isSales()); @endphp
                    @if($canChange)
                    <button onclick="triggerNext({{ $order->id }}, '{{ $nextStatus }}')"
                            id="nextBtn-{{ $order->id }}"
                            class="icon-btn next-icon"
                            style="background:{{ $btnColor }};"
                            title="{{ $nextLabel }}">
                        <i class="bi bi-arrow-right-circle-fill"></i>
                    </button>
                    @endif
                    @endif
                    <a href="{{ route('orders.show', $order) }}" class="icon-btn" title="View"><i class="bi bi-eye"></i></a>
                    <a href="{{ route('orders.edit', $order) }}" class="icon-btn" title="Edit"><i class="bi bi-pencil"></i></a>
                    @if($order->invoice_id)
                    <a href="{{ route('invoices.show', $order->invoice_id) }}" class="icon-btn" style="color:#10b981;border-color:rgba(16,185,129,.3);" title="Invoice"><i class="bi bi-receipt"></i></a>
                    @endif
                    <button onclick="confirmDelete({{ $order->id }}, '{{ $order->order_number }}')" class="icon-btn del-icon" title="Delete"><i class="bi bi-trash3"></i></button>
                </div>
            </td>
        </tr>
@empty
        <tr>
            <td colspan="10">
                <div class="crm-table-empty">
                    <i class="bi bi-box-seam" style="font-size:2.5rem;color:#e2e8f0;display:block;margin-bottom:10px;"></i>
                    <div style="color:#94a3b8;font-size:.88rem;">No orders found</div>
                    <div class="mt-3"><a href="{{ route('orders.create') }}" class="btn btn-crm btn-sm">Create First Order</a></div>
                </div>
            </td>
        </tr>
@endforelse
    </tbody>
</table>
</div>
</div>

<div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">
    <div style="font-size:.78rem;color:#94a3b8;">Total {{ $orders->total() }} orders</div>
    @if($orders->hasPages())
    {{ $orders->withQueryString()->links('pagination::bootstrap-5') }}
    @endif
</div>

{{-- Inbound Modal --}}
<div class="modal fade" id="inboundModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-xl" style="max-width:960px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header border-0 px-4 pt-4 pb-2" style="background:rgba(255,131,0,.05);border-radius:16px 16px 0 0;">
                <div>
                    <h6 class="modal-title fw-700 mb-0">Shipment Inbound — Enter Details</h6>
                    <div style="font-size:.75rem;color:#64748b;" id="inboundOrderInfo"></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4 py-3">
                <div style="font-size:.7rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.5px;margin-bottom:8px;">Per item details:</div>
                <div class="table-responsive mb-3">
                    <table class="table mb-0" style="font-size:.83rem;">
                        <thead style="background:#f8fafc;">
                            <tr>
                                <th style="padding:10px 12px;font-size:.75rem;color:#0f172a;font-weight:700;">Item / CN Tracking</th>
                                <th style="padding:10px 12px;font-size:.75rem;color:#0f172a;font-weight:700;width:80px;">Basis</th>
                                <th style="padding:10px 12px;font-size:.75rem;color:#0f172a;font-weight:700;width:90px;">Weight (kg)</th>
                                <th style="padding:10px 12px;font-size:.75rem;color:#0f172a;font-weight:700;width:80px;">Qty (pcs)</th>
                                <th style="padding:10px 12px;font-size:.75rem;color:#0f172a;font-weight:700;width:110px;">Sell Rate (PKR)</th>
                                <th style="padding:10px 12px;font-size:.75rem;color:#0f172a;font-weight:700;width:110px;">Cost Rate (PKR)</th>
                                <th style="padding:10px 12px;font-size:.75rem;color:#0f172a;font-weight:700;width:110px;">Freight (PKR)</th>
                                <th style="padding:10px 12px;font-size:.75rem;color:#0f172a;font-weight:700;width:90px;">Profit</th>
                                <th style="padding:10px 12px;font-size:.75rem;color:#0f172a;font-weight:700;width:150px;">Speedaf Tracking</th>
                                <th style="padding:10px 12px;font-size:.75rem;color:#0f172a;font-weight:700;width:120px;">Inbound Date</th>
                            </tr>
                        </thead>
                        <tbody id="inboundItemsTable"></tbody>
                        <tfoot style="background:#f0fdf4;border-top:2px solid #bbf7d0;">
                            <tr>
                                <td class="fw-700" style="padding:10px 12px;">TOTAL</td>
                                <td class="fw-700" id="inboundTotalWeight" style="padding:10px 12px;color:#ff8300;">0 kg</td>
                                <td></td><td></td>
                                <td class="fw-700" id="inboundTotalFreight" style="padding:10px 12px;color:#ff8300;">PKR 0</td>
                                <td class="fw-700" id="inboundTotalProfit" style="padding:10px 12px;color:#10b981;">PKR 0</td>
                                <td></td><td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label fw-600" style="font-size:.78rem;">Additional Charges (PKR)</label>
                        <input type="number" id="inboundExtra" class="form-control" placeholder="0" value="0" step="1" oninput="calcInboundTotals()">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-600" style="font-size:.78rem;">Grand Total (PKR)</label>
                        <input type="number" id="inboundGrandTotal" class="form-control" readonly style="background:#f0fdf4;font-weight:700;color:#10b981;font-size:1rem;">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-600" style="font-size:.78rem;">Single Speedaf Tracking <span style="font-size:.72rem;color:#94a3b8;font-weight:400;">(agar sab ki ek tracking ho)</span></label>
                        <div class="d-flex gap-2">
                            <input type="text" id="inboundSpeedaf" class="form-control" placeholder="SPD-AIR-2026-0001">
                            <button type="button" onclick="autoInboundTracking()" class="btn btn-primary px-4">Auto</button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-crm btn-sm fw-600" onclick="confirmInbound()">
                    <i class="bi bi-check-circle me-1"></i>Mark Inbound
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Payment Modal --}}
<div class="modal fade" id="payModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:380px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header border-0 px-4 pt-4 pb-2" style="background:rgba(245,158,11,.05);border-radius:16px 16px 0 0;">
                <h6 class="modal-title fw-700">Payment Collected</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4 py-3">
                <div class="p-3 rounded-3 mb-3" style="background:#fef3c7;border:1px solid #fcd34d;" id="payOrderInfo"></div>
                <textarea id="payNotes" class="form-control" rows="2" placeholder="Payment notes..."></textarea>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-warning btn-sm fw-600" onclick="confirmPayment()"><i class="bi bi-cash-coin me-1"></i>Confirm</button>
            </div>
        </div>
    </div>
</div>

{{-- TCS Modal --}}
<div class="modal fade" id="tcsModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:400px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header border-0 px-4 pt-4 pb-2" style="background:rgba(139,92,246,.05);border-radius:16px 16px 0 0;">
                <h6 class="modal-title fw-700">Dispatch via Courier</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4 py-3">
                <div class="p-3 rounded-3 mb-3" style="background:rgba(139,92,246,.06);border:1px solid rgba(139,92,246,.2);" id="tcsOrderInfo"></div>
                <div class="mb-3">
                    <label class="form-label fw-600" style="font-size:.82rem;">Courier</label>
                    <select id="tcsCourier" class="form-select">
                        <option>TCS</option><option>Leopards</option><option>Trax</option><option>Rider</option><option>Swyft</option>
                    </select>
                </div>
                <div>
                    <label class="form-label fw-600" style="font-size:.82rem;">Tracking Number *</label>
                    <input type="text" id="tcsTracking" class="form-control" placeholder="Courier tracking number">
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-sm fw-600" style="background:#8b5cf6;color:#fff;" onclick="confirmTCS()"><i class="bi bi-truck me-1"></i>Dispatch</button>
            </div>
        </div>
    </div>
</div>

{{-- Delete Modal --}}
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:360px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-body px-4 py-4 text-center">
                <div style="width:48px;height:48px;border-radius:12px;background:rgba(239,68,68,.1);display:flex;align-items:center;justify-content:center;margin:0 auto 12px;">
                    <i class="bi bi-trash3-fill" style="font-size:1.1rem;color:#ef4444;"></i>
                </div>
                <h6 class="fw-700 mb-1">Delete Order?</h6>
                <p style="font-size:.83rem;color:#64748b;" id="delOrderNum"></p>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0 justify-content-center gap-2">
                <button class="btn btn-outline-secondary btn-sm px-4" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-danger btn-sm px-4 fw-600" id="doDeleteBtn">Delete</button>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
let activeOrderId = null;
let activeShipType = 'air';
let inboundOrderItems = [];

function triggerNext(orderId, nextStatus) {
    activeOrderId = orderId;
    const row = document.getElementById('row-' + orderId);
    activeShipType = row?.dataset.shipType || 'air';
    const orderNum = row?.querySelector('.order-num')?.textContent?.trim() || '';

    if (nextStatus === 'shipment_inbound') {
        document.getElementById('inboundOrderInfo').textContent = orderNum;
        document.getElementById('inboundExtra').value = '0';
        document.getElementById('inboundSpeedaf').value = '';
        buildInboundTable(orderId);
        new bootstrap.Modal(document.getElementById('inboundModal')).show();
    } else if (nextStatus === 'payment_received') {
        document.getElementById('payOrderInfo').textContent = orderNum;
        document.getElementById('payNotes').value = '';
        new bootstrap.Modal(document.getElementById('payModal')).show();
    } else if (nextStatus === 'departed_for_tcs') {
        document.getElementById('tcsOrderInfo').textContent = orderNum;
        document.getElementById('tcsTracking').value = '';
        new bootstrap.Modal(document.getElementById('tcsModal')).show();
    } else {
        const btn = document.getElementById('nextBtn-' + orderId);
        if (btn) { btn.disabled = true; btn.textContent = 'Saving...'; }
        doStatusUpdate(orderId, nextStatus, {}, btn);
    }
}

function buildInboundTable(orderId) {
    const row = document.getElementById('row-' + orderId);
    const tbody = document.getElementById('inboundItemsTable');
    tbody.innerHTML = '';
    inboundOrderItems = [];
    const itemsData = row.dataset.items ? JSON.parse(row.dataset.items) : null;
    const today = new Date().toISOString().split('T')[0];

    if (itemsData && itemsData.length > 0) {
        itemsData.forEach((item, idx) => {
            inboundOrderItems.push(item);
            tbody.innerHTML += buildItemRow(idx, item.name, item.cn, today);
        });
    } else {
        tbody.innerHTML += buildItemRow(0, 'Item 1', '', today);
    }
}

function buildItemRow(idx, name, cn, today) {
    return '<tr>' +
        '<td style="padding:8px 12px;font-size:.82rem;">' +
            '<div style="font-weight:600;color:#0f172a;">' + name + '</div>' +
            (cn ? '<code style="font-size:.72rem;background:#f1f5f9;padding:1px 5px;border-radius:3px;">' + cn + '</code>' : '') +
        '</td>' +
        '<td style="padding:8px 12px;"><select class="form-select form-select-sm item-basis" data-idx="' + idx + '" style="height:34px;font-size:.75rem;" onchange="calcInboundTotals()">' +
            '<option value="kg">Per KG</option>' +
            '<option value="piece">Per Piece</option>' +
        '</select></td>' +
        '<td style="padding:8px 12px;"><input type="number" class="form-control form-control-sm item-weight" data-idx="' + idx + '" placeholder="0.00" step="0.01" style="height:34px;" oninput="calcInboundTotals()"></td>' +
        '<td style="padding:8px 12px;"><input type="number" class="form-control form-control-sm item-qty" data-idx="' + idx + '" placeholder="0" step="1" style="height:34px;" oninput="calcInboundTotals()"></td>' +
        '<td style="padding:8px 12px;"><input type="number" class="form-control form-control-sm item-sell" data-idx="' + idx + '" placeholder="0" step="1" style="height:34px;" oninput="calcInboundTotals()"></td>' +
        '<td style="padding:8px 12px;"><input type="number" class="form-control form-control-sm item-cost" data-idx="' + idx + '" placeholder="0" step="1" style="height:34px;" oninput="calcInboundTotals()"></td>' +
        '<td style="padding:8px 12px;"><input type="number" class="form-control form-control-sm item-freight" readonly style="height:34px;background:#f0fdf4;color:#10b981;font-weight:600;"></td>' +
        '<td style="padding:8px 12px;"><div class="item-profit fw-700" style="font-size:.8rem;color:#10b981;padding-top:6px;">—</div></td>' +
        '<td style="padding:8px 12px;"><div class="d-flex gap-1"><input type="text" class="form-control form-control-sm item-spd" data-idx="' + idx + '" placeholder="SPD-..." style="height:34px;font-size:.75rem;"><button type="button" onclick="autoItemSpd(' + idx + ')" class="btn btn-sm btn-primary" style="height:34px;padding:0 8px;font-size:.72rem;">Auto</button></div></td>' +
        '<td style="padding:8px 12px;"><input type="date" class="form-control form-control-sm item-inbound-date" style="height:34px;" value="' + today + '"></td>' +
        '</tr>';
}



function autoItemSpd(idx) {
    const type = activeShipType === 'air' ? 'SPD-AIR' : 'SPD-SEA';
    const num  = String(Math.floor(Math.random()*9000)+1000);
    const val  = type + '-' + new Date().getFullYear() + '-' + num;
    document.querySelectorAll('.item-spd')[idx].value = val;
}

function markFieldStatus(el) {
    if (!el) return;
    const filled = el.value !== null && el.value !== '' && parseFloat(el.value) !== 0;
    el.style.borderColor = filled ? '#10b981' : '#ef4444';
    el.style.borderWidth = '1.5px';
}

function calcInboundTotals() {
    let tw = 0, tf = 0, tp = 0, tqty = 0;
    document.querySelectorAll('.item-weight').forEach((el, i) => {
        const basis = document.querySelectorAll('.item-basis')[i]?.value || 'kg';
        const qtyEl = document.querySelectorAll('.item-qty')[i];
        const sellEl = document.querySelectorAll('.item-sell')[i];
        const costEl = document.querySelectorAll('.item-cost')[i];
        const w   = parseFloat(el.value)||0;
        const qty = parseFloat(qtyEl?.value)||0;
        const s = parseFloat(sellEl?.value)||0;
        const c = parseFloat(costEl?.value)||0;
        const basisVal = basis === 'piece' ? qty : w;
        const f = basisVal*s, pr = (s-c)*basisVal;
        const fe = document.querySelectorAll('.item-freight')[i];
        const pe = document.querySelectorAll('.item-profit')[i];
        if (fe) fe.value = f.toFixed(2);
        if (pe) { pe.textContent='PKR '+Math.abs(pr).toFixed(0); pe.style.color=pr>=0?'#10b981':'#ef4444'; }
        tw += w; tqty += qty;
        tf+=f; tp+=pr;

        // Red/Green border feedback based on which field this basis requires
        if (basis === 'piece') { markFieldStatus(qtyEl); }
        else { markFieldStatus(el); }
        markFieldStatus(sellEl);
        markFieldStatus(costEl);
    });
    const extra = parseFloat(document.getElementById('inboundExtra').value)||0;
    let weightLabel = tw.toFixed(2)+' kg';
    if (tqty > 0) weightLabel += ' + '+tqty.toFixed(0)+' pcs';
    document.getElementById('inboundTotalWeight').textContent  = weightLabel;
    document.getElementById('inboundTotalFreight').textContent = 'PKR '+tf.toLocaleString();
    document.getElementById('inboundTotalProfit').textContent  = 'PKR '+Math.abs(tp).toFixed(0);
    document.getElementById('inboundTotalProfit').style.color  = tp>=0?'#10b981':'#ef4444';
    document.getElementById('inboundGrandTotal').value = (tf+extra).toFixed(2);
}

function autoInboundTracking() {
    const prefix = activeShipType==='air'?'SPD-AIR':'SPD-SEA';
    document.getElementById('inboundSpeedaf').value = prefix+'-'+new Date().getFullYear()+'-'+String(Math.floor(Math.random()*9000)+1000);
}

function confirmInbound() {
    const speedaf = document.getElementById('inboundSpeedaf').value.trim();
    const anyItemSpd = Array.from(document.querySelectorAll('.item-spd')).some(el=>el.value.trim());
    if (!speedaf && !anyItemSpd) { alert('Please enter at least one Speedaf tracking number!'); return; }

    let tw=0,tqty=0,tf=0,tp=0,tl=0,avgS=0,avgC=0,cnt=0,pieceNotes=[],itemDataArr=[];
    document.querySelectorAll('.item-weight').forEach((el,i)=>{
        const basis=document.querySelectorAll('.item-basis')[i]?.value||'kg';
        const w=parseFloat(el.value)||0;
        const qty=parseFloat(document.querySelectorAll('.item-qty')[i]?.value)||0;
        const s=parseFloat(document.querySelectorAll('.item-sell')[i]?.value)||0;
        const c=parseFloat(document.querySelectorAll('.item-cost')[i]?.value)||0;
        const basisVal = basis === 'piece' ? qty : w;
        const f=basisVal*s, pr=(s-c)*basisVal;
        tw+=w; tqty+=qty;
        tf+=f;
        if(pr>=0) tp+=pr; else tl+=Math.abs(pr);
        if (basis === 'piece') {
            pieceNotes.push(qty.toFixed(0)+'pcs@'+s);
        } else {
            if(s>0){avgS+=s;cnt++;}
            avgC+=c;
        }
        itemDataArr.push({ basis:basis, weight:w, qty:qty, sell:s, cost:c, freight:f });
    });

    const extra=parseFloat(document.getElementById('inboundExtra').value)||0;
    const rate=cnt>0?avgS/cnt:0;
    const cost=cnt>0?avgC/cnt:0;
    const itemSpdInputs=document.querySelectorAll('.item-spd');
    const itemDateInputs=document.querySelectorAll('.item-inbound-date');
    let extra_data={};
    itemSpdInputs.forEach((el,i)=>{ if(el.value.trim()) extra_data['item_spd_'+i]=el.value.trim(); });
    itemDateInputs.forEach((el,i)=>{ if(el.value) extra_data['item_date_'+i]=el.value; });
    extra_data['inbound_date']=itemDateInputs[0]?.value||new Date().toISOString().split('T')[0];
    extra_data['item_data']=JSON.stringify(itemDataArr);
    const firstSpd=Object.values(extra_data).find(v=>v.startsWith('SPD'))||speedaf;

    bootstrap.Modal.getInstance(document.getElementById('inboundModal'))?.hide();
    doStatusUpdate(activeOrderId,'shipment_inbound',Object.assign({
        total_weight_kg:tw.toFixed(2),rate_per_kg:rate.toFixed(2),
        selling_price_per_kg:rate.toFixed(2),cost_price_per_kg:cost.toFixed(2),
        additional_charges:extra,speedaf_tracking_number:firstSpd,
        profit_amount:tp.toFixed(2),loss_amount:tl.toFixed(2),
        notes:'Inbound: '+tw.toFixed(2)+'kg'+(tqty>0?' + '+tqty.toFixed(0)+'pcs':'')+', PKR '+tf.toFixed(0)+', SPD:'+firstSpd,
    },extra_data));
}

function confirmPayment() {
    bootstrap.Modal.getInstance(document.getElementById('payModal'))?.hide();
    doStatusUpdate(activeOrderId,'payment_received',{notes:'Payment collected. '+(document.getElementById('payNotes').value||'')});
}

function confirmTCS() {
    const t=document.getElementById('tcsTracking').value.trim();
    const courier=document.getElementById('tcsCourier').value;
    if(!t){document.getElementById('tcsTracking').style.borderColor='#ef4444';return;}
    bootstrap.Modal.getInstance(document.getElementById('tcsModal'))?.hide();
    doStatusUpdate(activeOrderId,'departed_for_tcs',{tcs_tracking_number:t,local_courier:courier,notes:courier+' tracking: '+t});
}

function doStatusUpdate(orderId,status,extra,btn) {
    $.ajax({
        url:'/orders/'+orderId+'/status',method:'PATCH',
        data:Object.assign({status:status},extra),
        success:function(res){
            if(res.success){
                document.getElementById('row-'+orderId).style.background='rgba(16,185,129,.05)';
                setTimeout(()=>location.reload(),500);
            } else { alert(res.error||'Failed!'); if(btn)btn.disabled=false; }
        },
        error:function(xhr){
            alert(xhr.responseJSON?.error||xhr.responseJSON?.message||'Failed!');
            if(btn)btn.disabled=false;
        }
    });
}

let delOrderId=null;
function confirmDelete(id,num){
    delOrderId=id;
    document.getElementById('delOrderNum').textContent='Delete order '+num+'? This cannot be undone.';
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
}
document.getElementById('doDeleteBtn').onclick=function(){
    const btn=this; btn.disabled=true; btn.innerHTML='<span class="spinner-border spinner-border-sm"></span>';
    $.ajax({url:'/orders/'+delOrderId,method:'DELETE',
        success:function(){
            bootstrap.Modal.getInstance(document.getElementById('deleteModal'))?.hide();
            const row=document.getElementById('row-'+delOrderId);
            if(row){row.style.opacity='0';row.style.transition='opacity .3s';setTimeout(()=>row.remove(),300);}
            btn.disabled=false;btn.innerHTML='Delete';
        },
        error:function(xhr){alert(xhr.responseJSON?.message||'Cannot delete!');btn.disabled=false;btn.innerHTML='Delete';}
    });
};
</script>
@endpush
