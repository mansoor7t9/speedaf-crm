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
    <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
        {{-- Search --}}
        <div class="input-group" style="width:220px;flex-shrink:0;">
            <span class="input-group-text border-end-0 bg-white" style="height:34px;"><i class="bi bi-search" style="font-size:.75rem;color:#94a3b8;"></i></span>
            <input type="text" name="search" class="form-control border-start-0" placeholder="Order #, customer..." value="{{ request('search') }}" style="height:34px;">
        </div>
        {{-- Status --}}
        <select name="status" class="form-select" style="width:140px;flex-shrink:0;">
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
        {{-- Date From --}}
        <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}" style="width:130px;flex-shrink:0;">
        {{-- Date To --}}
        <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}" style="width:130px;flex-shrink:0;">
        {{-- Employee --}}
        @if(auth()->user()->canViewAllData())
        <select name="employee_id" class="form-select" style="width:140px;flex-shrink:0;">
            <option value="">All Staff</option>
            @foreach(\App\Models\User::where('status','active')->whereNotIn('role',['super_admin'])->get() as $emp)
            <option value="{{ $emp->id }}" {{ request('employee_id')==$emp->id?'selected':'' }}>{{ $emp->name }}</option>
            @endforeach
        </select>
        @endif
        {{-- Buttons --}}
        <button type="submit" class="btn btn-crm">Filter</button>
        <a href="{{ route('orders.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-x"></i>
        </a>
        {{-- Quick dates --}}
        <div class="d-flex gap-1 ms-auto flex-shrink-0">
            @foreach([
                ['Today',now()->format('Y-m-d'),now()->format('Y-m-d')],
                ['Week',now()->startOfWeek()->format('Y-m-d'),now()->format('Y-m-d')],
                ['Month',now()->startOfMonth()->format('Y-m-d'),now()->format('Y-m-d')],
            ] as [$lbl,$from,$to])
            @php $isActive = request('date_from')===$from && request('date_to')===$to; @endphp
            <a href="{{ route('orders.index') }}?date_from={{ $from }}&date_to={{ $to }}"
               style="font-size:.72rem;padding:5px 14px;border-radius:7px;text-decoration:none;font-weight:700;
               background:{{ $isActive ? '#ff8300' : '#fff' }};
               color:{{ $isActive ? '#fff' : '#64748b' }};
               border:1.5px solid {{ $isActive ? '#ff8300' : '#e2e8f0' }};
               transition:all .15s;">{{ $lbl }}</a>
            @endforeach
        </div>
    </form>
</div>

{{-- Grand Totals Bar --}}
<div class="card mb-3" style="border:1px solid #f1f5f9;border-radius:10px;background:#fff;">
    <div class="card-body py-2 px-3">
        <div class="d-flex flex-wrap gap-3 align-items-center">
            <div style="font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.5px;">
                {{ $totals['count'] }} Shipments
            </div>
            <div style="width:1px;height:20px;background:#e2e8f0;"></div>
            <div style="display:flex;align-items:center;gap:6px;">
                <i class="bi bi-speedometer2" style="color:#ff8300;font-size:.85rem;"></i>
                <div>
                    <div style="font-size:.65rem;color:#94a3b8;font-weight:600;">Total Weight</div>
                    <div style="font-size:.88rem;font-weight:800;color:#ff8300;">{{ number_format($totals['weight'],2) }} kg</div>
                </div>
            </div>
            <div style="width:1px;height:20px;background:#e2e8f0;"></div>
            <div style="display:flex;align-items:center;gap:6px;">
                <i class="bi bi-cash-coin" style="color:#10b981;font-size:.85rem;"></i>
                <div>
                    <div style="font-size:.65rem;color:#94a3b8;font-weight:600;">Total Amount</div>
                    <div style="font-size:.88rem;font-weight:800;color:#10b981;">PKR {{ number_format($totals['amount']) }}</div>
                </div>
            </div>

        </div>
    </div>
</div>

{{-- Orders --}}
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

<div style="background:#fff;border-radius:12px;margin-bottom:8px;overflow:hidden;box-shadow:0 1px 4px rgba(0,0,0,.05);border:1px solid #f1f5f9;" id="row-{{ $order->id }}"
     data-order-id="{{ $order->id }}"
     data-status="{{ $order->status }}"
     data-ship-type="{{ $order->shipment_type }}"
     data-items='@json($order->items->map(fn($it) => ["name"=>$it->product_name,"cn"=>$it->china_tracking_number??""]))'>
    <div style="display:flex;">
        <div style="width:4px;background:{{ $sColor }};flex-shrink:0;"></div>
        <div style="flex:1;padding:12px 16px;">

            {{-- Row 1: Order# + Badges + Actions --}}
            <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;flex-wrap:wrap;">
                <span style="font-weight:800;font-size:.88rem;color:#0f172a;">{{ $order->order_number }}</span>
                @if($order->cple_tracking_number)
                <code style="font-size:.7rem;font-weight:700;padding:3px 9px;border-radius:5px;background:#eef2ff;color:#4338ca;">CPLE: {{ $order->cple_tracking_number }}</code>
                @endif
                <span style="font-size:.7rem;font-weight:700;padding:3px 9px;border-radius:5px;background:{{ $sColor }};color:#fff;">{{ $order->status_label }}</span>
                <span style="font-size:.65rem;font-weight:700;padding:2px 7px;border-radius:4px;background:rgba(255,131,0,.1);color:#ff8300;">
                    <i class="bi bi-airplane-fill me-1"></i>AIR
                </span>
                @if($order->branch)
                <span style="font-size:.65rem;font-weight:700;padding:2px 7px;border-radius:4px;background:rgba(99,102,241,.1);color:#6366f1;" title="{{ $order->branch->name }}">
                    <i class="bi bi-geo-alt-fill me-1"></i>{{ $order->branch->code }}
                </span>
                @endif
                @if($order->assignedTo)
                <span style="font-size:.65rem;font-weight:700;padding:2px 7px;border-radius:4px;background:rgba(16,185,129,.1);color:#10b981;">
                    <i class="bi bi-person-badge-fill me-1"></i>{{ $order->assignedTo->name }}
                </span>
                @endif
                @if($order->payment_received)
                <span style="font-size:.65rem;font-weight:700;padding:2px 7px;border-radius:4px;background:rgba(16,185,129,.1);color:#10b981;">
                    <i class="bi bi-check-circle-fill me-1"></i>Paid
                </span>
                @endif

                <div style="margin-left:auto;display:flex;gap:5px;align-items:center;flex-shrink:0;">
                    @if($nextStatus && $order->status !== 'delivered' && $order->status !== 'cancelled')
                    @php $canChange = auth()->user()->isOperationsRole() || auth()->user()->isSuperAdmin() || ($nextStatus === 'shipment_inbound' && auth()->user()->isSales()); @endphp
                    @if($canChange)
                    <button onclick="triggerNext({{ $order->id }}, '{{ $nextStatus }}')"
                            id="nextBtn-{{ $order->id }}"
                            style="background:#ff8300;color:#fff;border:none;padding:5px 14px;border-radius:8px;font-size:.75rem;font-weight:700;cursor:pointer;box-shadow:0 2px 8px rgba(255,131,0,.35);display:flex;align-items:center;gap:5px;">
                        <i class="bi bi-arrow-right-circle-fill"></i>{{ $nextLabel }}
                    </button>
                    @endif
                    @endif
                    <a href="{{ route('orders.show', $order) }}" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size:.75rem;height:26px;display:flex;align-items:center;" title="View"><i class="bi bi-eye"></i></a>
                    <a href="{{ route('orders.edit', $order) }}" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size:.75rem;height:26px;display:flex;align-items:center;" title="Edit"><i class="bi bi-pencil"></i></a>
                    @if($order->invoice_id)
                    <a href="{{ route('invoices.show', $order->invoice_id) }}" class="btn btn-sm btn-outline-success py-0 px-2" style="font-size:.75rem;height:26px;display:flex;align-items:center;" title="Invoice"><i class="bi bi-receipt"></i></a>
                    @endif
                    <button onclick="confirmDelete({{ $order->id }}, '{{ $order->order_number }}')" class="del-btn" title="Delete"><i class="bi bi-trash3"></i></button>
                </div>
            </div>

            {{-- Row 2: Customer | Items+Tracking | Totals --}}
            <div style="display:flex;flex-wrap:wrap;gap:16px;align-items:flex-start;">
                {{-- Customer --}}
                <div style="min-width:120px;flex-shrink:0;">
                    <div style="font-size:.65rem;color:#94a3b8;font-weight:600;text-transform:uppercase;margin-bottom:2px;">Customer</div>
                    <div style="font-weight:700;font-size:.82rem;color:#0f172a;">{{ $order->customer->name ?? 'Deleted Customer' }}</div>
                    @if($order->customer?->company_name)
                    <div style="font-size:.7rem;color:#ff8300;font-weight:600;">{{ $order->customer->company_name }}</div>
                    @endif
                    <div style="font-size:.7rem;color:#94a3b8;">{{ $order->customer->mobile ?? '' }}</div>
                </div>

                {{-- Items with tracking --}}
                <div style="flex:1;min-width:200px;">
                    <div style="font-size:.65rem;color:#94a3b8;font-weight:600;text-transform:uppercase;margin-bottom:4px;">Shipments & Tracking</div>
                    @foreach($order->items as $item)
                    <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin-bottom:4px;padding:4px 8px;background:#f8fafc;border-radius:7px;border-left:3px solid #ff8300;">
                        <span style="font-size:.78rem;font-weight:700;color:#0f172a;">{{ $item->product_name }}</span>
                        @if($item->china_tracking_number)
                        <code style="font-size:.68rem;background:#f1f5f9;color:#475569;padding:1px 6px;border-radius:4px;">CN: {{ $item->china_tracking_number }}</code>
                        @endif
                        @if($item->speedaf_tracking_number)
                        <code style="font-size:.68rem;background:#fff7ed;color:#ff8300;padding:1px 6px;border-radius:4px;">SPD: {{ $item->speedaf_tracking_number }}</code>
                        @endif
                        @if($item->weight_kg > 0)
                        <span style="font-size:.68rem;font-weight:600;color:#ff8300;">{{ number_format($item->weight_kg,2) }}kg</span>
                        @endif
                    </div>
                    @endforeach
                    {{-- Order level tracking --}}
                    @if($order->speedaf_tracking_number && !$order->items->filter(fn($i) => $i->speedaf_tracking_number)->count())
                    <div style="margin-bottom:3px;">
                        <code style="font-size:.68rem;background:#fff7ed;color:#ff8300;padding:1px 6px;border-radius:4px;">SPD: {{ $order->speedaf_tracking_number }}</code>
                    </div>
                    @endif
                    @if($order->tcs_tracking_number)
                    <div style="margin-top:3px;">
                        <code style="font-size:.68rem;background:rgba(16,185,129,.08);color:#10b981;padding:1px 6px;border-radius:4px;">{{ $order->local_courier ?? 'TCS' }}: {{ $order->tcs_tracking_number }}</code>
                    </div>
                    @endif
                </div>

                {{-- Totals --}}
                <div style="text-align:right;flex-shrink:0;min-width:110px;">
                    @if($order->total_amount > 0)
                    <div style="font-weight:800;font-size:.95rem;color:#ff8300;">PKR {{ number_format($order->total_amount) }}</div>
                    <div style="font-size:.65rem;color:#94a3b8;margin-bottom:4px;">Grand Total</div>
                    @endif
                    @if($order->total_weight_kg > 0)
                    <div style="font-size:1rem;font-weight:800;color:#6366f1;">
                        <i class="bi bi-speedometer2" style="font-size:.75rem;"></i>
                        {{ number_format($order->total_weight_kg,2) }}
                        <span style="font-size:.65rem;font-weight:600;">KG</span>
                    </div>
                    @endif
                    <div style="font-size:.68rem;color:#cbd5e1;margin-top:4px;">{{ $order->created_at->format('d M Y') }}</div>
                </div>
            </div>

        </div>
    </div>
</div>
@empty
<div class="card text-center py-5">
    <i class="bi bi-box-seam" style="font-size:2.5rem;color:#e2e8f0;display:block;margin-bottom:10px;"></i>
    <div style="color:#94a3b8;font-size:.88rem;">No orders found</div>
    <div class="mt-3"><a href="{{ route('orders.create') }}" class="btn btn-crm btn-sm">Create First Order</a></div>
</div>
@endforelse

@if($orders->hasPages())
<div class="d-flex justify-content-between align-items-center mt-3">
    <div style="font-size:.78rem;color:#94a3b8;">{{ $orders->total() }} total orders</div>
    {{ $orders->withQueryString()->links('pagination::bootstrap-5') }}
</div>
@endif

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
    const orderNum = row?.querySelector('.fw-700')?.textContent?.trim() || '';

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
