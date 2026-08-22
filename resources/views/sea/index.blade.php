@extends('layouts.app')
@section('title','By Sea Orders')
@section('content')

<style>
.next-btn { font-size:.72rem;padding:5px 14px;border-radius:20px;font-weight:600;cursor:pointer;border:none;white-space:nowrap; }
.del-btn  { width:26px;height:26px;border-radius:6px;border:1px solid rgba(239,68,68,.3);background:rgba(239,68,68,.06);color:#ef4444;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:.75rem; }
</style>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="bi bi-water me-2" style="color:#0ea5e9;"></i>By Sea Orders</h1>
        <p class="page-subtitle">Sea cargo shipment management</p>
    </div>
    <div class="d-flex gap-2">
        <button onclick="openExportModal()" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-download me-1"></i>Export
        </button>
        <a href="{{ route('sea.create') }}" class="btn btn-crm btn-sm">
            <i class="bi bi-plus me-1"></i>New Sea Order
        </a>
    </div>
</div>

{{-- Pipeline Stats --}}
<div class="d-flex gap-2 mb-4 overflow-auto pb-1">
    @php $isAll = !request('status'); @endphp
    @php
    $seaColors = ['pending'=>'#94a3b8','booking_confirmed'=>'#0ea5e9','inbound'=>'#ff8300','loading'=>'#6366f1','arrived'=>'#10b981','customs'=>'#f59e0b','khi_warehouse'=>'#10b981','last_mile'=>'#8b5cf6','delivered'=>'#059669'];
    $seaLabels = ['pending'=>'Pickup','booking_confirmed'=>'Booked','inbound'=>'Picked up','loading'=>'Departed','customs'=>'PK Customs','khi_warehouse'=>'KHI WH','last_mile'=>'Last Mile','delivered'=>'Delivered'];
    @endphp
    @foreach($stats as $status => $count)
    @php $color = $seaColors[$status] ?? '#94a3b8'; $isActive = request('status')===$status; @endphp
    <a href="{{ route('sea.index') }}?status={{ $status }}"
       style="display:inline-flex;flex-direction:column;align-items:center;padding:8px 6px;border-radius:10px;text-decoration:none;min-width:66px;flex:1;
       background:{{ $isActive ? $color : ($count>0 ? $color.'15' : '#f8fafc') }};
       border:1.5px solid {{ $isActive ? $color : 'transparent' }};
       box-shadow:{{ $isActive ? '0 3px 10px '.$color.'40' : 'none' }};">
        <span style="font-size:1.2rem;font-weight:800;color:{{ $isActive ? '#fff' : ($count>0 ? $color : '#cbd5e1') }};line-height:1;">{{ $count }}</span>
        <span style="font-size:.55rem;font-weight:700;color:{{ $isActive ? 'rgba(255,255,255,.85)' : '#94a3b8' }};text-transform:uppercase;margin-top:2px;">{{ $seaLabels[$status]??$status }}</span>
    </a>
    @endforeach
</div>

{{-- Filters --}}
<div class="card mb-3 p-3">
    <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
        <div class="input-group" style="width:220px;">
            <span class="input-group-text border-end-0 bg-white" style="height:34px;"><i class="bi bi-search" style="font-size:.75rem;color:#94a3b8;"></i></span>
            <input type="text" name="search" class="form-control border-start-0" placeholder="Order #, customer, BL#, container..." value="{{ request('search') }}" style="height:34px;font-size:.78rem;">
        </div>
        <select name="status" class="form-select" style="width:150px;height:34px;font-size:.78rem;">
            <option value="">All Status</option>
            @foreach($statuses as $k=>$v)
            <option value="{{ $k }}" {{ request('status')===$k?'selected':'' }}>{{ $v['label'] }}</option>
            @endforeach
        </select>
        @if(auth()->user()->canViewAllData())
        <select name="employee_id" class="form-select" style="width:140px;height:34px;font-size:.78rem;">
            <option value="">All Staff</option>
            @foreach($employees as $emp)
            <option value="{{ $emp->id }}" {{ request('employee_id')==$emp->id?'selected':'' }}>{{ $emp->name }}</option>
            @endforeach
        </select>
        @endif
        {{-- Container Number Filter --}}
        @if($containerNumbers->count() > 0)
        <select name="container_number" class="form-select" style="width:155px;height:34px;font-size:.78rem;flex-shrink:0;">
            <option value="">All Containers</option>
            @foreach($containerNumbers as $cn)
            <option value="{{ $cn }}" {{ request('container_number')===$cn?'selected':'' }}>{{ $cn }}</option>
            @endforeach
        </select>
        @endif
        {{-- Shipped By Filter --}}
        @if($vesselNames->count() > 0)
        <select name="vessel_name" class="form-select" style="width:140px;height:34px;font-size:.78rem;flex-shrink:0;">
            <option value="">Shipped By</option>
            @foreach($vesselNames as $v)
            <option value="{{ $v }}" {{ request('vessel_name')===$v?'selected':'' }}>{{ $v }}</option>
            @endforeach
        </select>
        @endif
        <button type="submit" class="btn btn-crm" style="height:34px;font-size:.78rem;">Filter</button>
        <a href="{{ route('sea.index') }}" class="btn btn-outline-secondary" style="height:34px;font-size:.78rem;display:flex;align-items:center;"><i class="bi bi-x"></i></a>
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
                <i class="bi bi-box-seam" style="color:#0ea5e9;font-size:.85rem;"></i>
                <div>
                    <div style="font-size:.65rem;color:#94a3b8;font-weight:600;">Total CBM</div>
                    <div style="font-size:.88rem;font-weight:800;color:#0ea5e9;">{{ number_format($totals['cbm'],3) }}</div>
                </div>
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
$seaStatus = $order->sea_status ?? 'pending';
$sc = $seaColors[$seaStatus] ?? '#94a3b8';
$nextSt = \App\Http\Controllers\SeaOrderController::nextSeaStatus($seaStatus);
$nextLabel = $nextSt ? ($seaLabels[$nextSt] ?? $nextSt) : null;
$firstItem = $order->items->first();
@endphp
<div style="background:#fff;border-radius:12px;margin-bottom:8px;overflow:hidden;box-shadow:0 1px 4px rgba(0,0,0,.05);border:1px solid #f1f5f9;" id="sea-row-{{ $order->id }}" data-packing="{{ $order->packing_list_path ? '1' : '' }}">
<script>window.seaOrderItems = window.seaOrderItems||{}; window.seaOrderItems[{{ $order->id }}] = @json($order->items->map(fn($it) => ['name'=>$it->product_name,'cn'=>$it->china_tracking_number??'']));</script>
    <div style="display:flex;">
        <div style="width:4px;background:{{ $sc }};flex-shrink:0;"></div>
        <div style="flex:1;padding:12px 16px;">

            <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;flex-wrap:wrap;">
                <span style="font-weight:800;font-size:.88rem;color:#0f172a;">{{ $order->order_number }}</span>
                @if($order->cple_tracking_number)
                <code style="font-size:.7rem;font-weight:700;padding:3px 9px;border-radius:5px;background:#eef2ff;color:#4338ca;">CPLE: {{ $order->cple_tracking_number }}</code>
                @endif
                <span style="font-size:.7rem;font-weight:700;padding:3px 9px;border-radius:5px;background:{{ $sc }};color:#fff;">{{ $statuses[$seaStatus]['label'] ?? $seaStatus }}</span>
                <span style="font-size:.65rem;font-weight:700;padding:2px 7px;border-radius:4px;background:rgba(14,165,233,.1);color:#0ea5e9;"><i class="bi bi-water me-1"></i>SEA</span>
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
                @if($order->container_number)
                <span style="font-size:.72rem;font-weight:700;padding:3px 10px;border-radius:5px;background:rgba(99,102,241,.12);color:#6366f1;display:inline-flex;align-items:center;gap:4px;">
                    <i class="bi bi-box2-fill"></i>{{ $order->container_number }}
                    @if($order->vessel_name)<span style="color:#94a3b8;font-weight:500;">· {{ $order->vessel_name }}</span>@endif
                </span>
                @endif
                @php
                $inboundDt = $order->inbound_date ? \Carbon\Carbon::parse($order->inbound_date) : null;
                $daysInTransit = $inboundDt ? (int) $inboundDt->diffInDays(now()) : null;
                $loadingStartedAt = $order->history->where('new_status','loading')->sortBy('created_at')->first();
                $daysSinceLoading = $loadingStartedAt ? (int) \Carbon\Carbon::parse($loadingStartedAt->created_at)->diffInDays(now()) : null;
                @endphp
                @if($daysInTransit !== null && $seaStatus !== 'delivered')
                <span style="font-size:.7rem;font-weight:700;padding:3px 10px;border-radius:5px;background:rgba(245,158,11,.12);color:#d97706;display:inline-flex;align-items:center;gap:4px;">
                    <i class="bi bi-hourglass-split"></i>{{ $daysInTransit }} {{ $daysInTransit==1?'day':'days' }} in transit
                </span>
                @endif
                @if($daysSinceLoading !== null && in_array($seaStatus, ['loading','arrived','customs']))
                <span style="font-size:.7rem;font-weight:700;padding:3px 10px;border-radius:5px;background:rgba(99,102,241,.12);color:#6366f1;display:inline-flex;align-items:center;gap:4px;">
                    <i class="bi bi-ship"></i>{{ $daysSinceLoading }} {{ $daysSinceLoading==1?'day':'days' }} since loading
                </span>
                @endif
                @if($order->payment_received)<span style="font-size:.65rem;font-weight:700;padding:2px 7px;border-radius:4px;background:rgba(16,185,129,.1);color:#10b981;"><i class="bi bi-check-circle-fill me-1"></i>Paid</span>@endif

                <div style="margin-left:auto;display:flex;gap:5px;align-items:center;">
                    @if($nextSt && $seaStatus !== 'delivered')
                    <button onclick="seaTriggerNext({{ $order->id }},'{{ $nextSt }}')"
                            id="seaNextBtn-{{ $order->id }}"
                            style="background:#ff8300;color:#fff;border:none;padding:5px 14px;border-radius:8px;font-size:.75rem;font-weight:700;cursor:pointer;box-shadow:0 2px 8px rgba(255,131,0,.35);display:flex;align-items:center;gap:5px;">
                        <i class="bi bi-arrow-right-circle-fill"></i>{{ $nextLabel }}
                    </button>
                    @endif
                    <a href="{{ route('sea.show', $order) }}" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size:.75rem;height:26px;display:flex;align-items:center;" title="View"><i class="bi bi-eye"></i></a>
                    <a href="{{ route('sea.edit', $order) }}" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size:.75rem;height:26px;display:flex;align-items:center;" title="Edit"><i class="bi bi-pencil"></i></a>
                    @if($order->invoice_id)
                    <a href="{{ route('invoices.show', $order->invoice_id) }}" class="btn btn-sm btn-outline-success py-0 px-2" style="font-size:.75rem;height:26px;display:flex;align-items:center;" title="Invoice"><i class="bi bi-receipt"></i></a>
                    @endif
                    <button onclick="seaDelete({{ $order->id }},'{{ $order->order_number }}')" style="width:26px;height:26px;border-radius:6px;border:1px solid rgba(239,68,68,.3);background:rgba(239,68,68,.06);color:#ef4444;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:.75rem;" title="Delete"><i class="bi bi-trash3"></i></button>
                </div>
            </div>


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
                {{-- Items with CN tracking + per item details --}}
                <div style="flex:1;min-width:200px;">
                    <div style="font-size:.65rem;color:#94a3b8;font-weight:600;text-transform:uppercase;margin-bottom:4px;">Shipments & Tracking</div>
                    @foreach($order->items as $item)
                    <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin-bottom:4px;padding:4px 8px;background:#f8fafc;border-radius:7px;border-left:3px solid #0ea5e9;">
                        <span style="font-size:.78rem;font-weight:700;color:#0f172a;">{{ $item->product_name }}</span>
                        @if($item->china_tracking_number)
                        <code style="font-size:.68rem;background:#e0f2fe;color:#0369a1;padding:1px 6px;border-radius:4px;">CN: {{ $item->china_tracking_number }}</code>
                        @endif
                        @if($item->weight_kg > 0)
                        <span style="font-size:.68rem;font-weight:600;color:#ff8300;">{{ number_format($item->weight_kg,2) }}kg</span>
                        @endif
                        @if($item->cbm > 0)
                        <span style="font-size:.68rem;font-weight:600;color:#0ea5e9;">{{ number_format($item->cbm,3) }}CBM</span>
                        @endif
                        @if($item->cartons > 0)
                        <span style="font-size:.68rem;font-weight:600;color:#6366f1;">{{ $item->cartons }}Ctns</span>
                        @endif
                    </div>
                    @endforeach
                </div>
                {{-- Totals + Date --}}
                <div style="text-align:right;flex-shrink:0;min-width:110px;">
                    @if($order->total_amount > 0)
                    <div style="font-weight:800;font-size:.95rem;color:#ff8300;">PKR {{ number_format($order->total_amount) }}</div>
                    <div style="font-size:.65rem;color:#94a3b8;margin-bottom:4px;">Grand Total</div>
                    @endif
                    @if($order->total_cbm > 0)
                    <div style="font-size:1rem;font-weight:800;color:#0ea5e9;">
                        <i class="bi bi-box-seam" style="font-size:.75rem;"></i> {{ number_format($order->total_cbm,3) }}
                        <span style="font-size:.65rem;font-weight:600;">CBM</span>
                    </div>
                    @endif
                    <div style="font-size:1rem;font-weight:800;color:#6366f1;margin-top:2px;">
                        <i class="bi bi-speedometer2" style="font-size:.75rem;"></i>
                        {{ $order->total_weight_kg > 0 ? number_format($order->total_weight_kg,2) : '—' }}
                        <span style="font-size:.65rem;font-weight:600;">KG</span>
                    </div>
                    @if($order->eta_date)
                    <div style="font-size:.68rem;color:#94a3b8;margin-top:4px;">ETA: {{ \Carbon\Carbon::parse($order->eta_date)->format('d M Y') }}</div>
                    @endif
                    <div style="font-size:.68rem;color:#cbd5e1;margin-top:2px;">{{ $order->created_at->format('d M Y') }}</div>
                </div>
            </div>
        </div>
    </div>
</div>
@empty
<div class="card text-center py-5">
    <i class="bi bi-water" style="font-size:2.5rem;color:#e2e8f0;display:block;margin-bottom:10px;"></i>
    <div style="color:#94a3b8;font-size:.88rem;">No sea orders found</div>
    <div class="mt-3"><a href="{{ route('sea.create') }}" class="btn btn-crm btn-sm">Create First Sea Order</a></div>
</div>
@endforelse

@if($orders->hasPages())
<div class="d-flex justify-content-between align-items-center mt-3">
    <div style="font-size:.78rem;color:#94a3b8;">{{ $orders->total() }} sea orders</div>
    {{ $orders->withQueryString()->links('pagination::bootstrap-5') }}
</div>
@endif

{{-- Loading Modal --}}
<div class="modal fade" id="seaLoadingModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:480px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header border-0 px-4 pt-4 pb-2" style="background:#fff7ed;border-radius:16px 16px 0 0;">
                <h6 class="modal-title fw-700">Loading Details</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4 py-3">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-600" style="font-size:.82rem;">Container Number *</label>
                        <input type="text" id="sea_container" class="form-control" placeholder="ABCD1234567">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-600" style="font-size:.82rem;">Shipping Line / Vendor *</label>
                        <input type="text" id="sea_vendor" class="form-control" placeholder="e.g. MIT, Sealine, COSCO">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-600" style="font-size:.82rem;">Loading Date</label>
                        <input type="date" id="sea_loading_date" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-600" style="font-size:.82rem;">ETA Karachi</label>
                        <input type="date" id="sea_eta" class="form-control">
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-crm btn-sm fw-600" onclick="seaConfirmLoading()">
                    <i class="bi bi-check-circle me-1"></i>Confirm Loading
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Last Mile Modal --}}
<div class="modal fade" id="seaLastMileModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:400px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header border-0 px-4 pt-4 pb-2" style="background:#fff7ed;border-radius:16px 16px 0 0;">
                <h6 class="modal-title fw-700">Last Mile Dispatch</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4 py-3">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label fw-600" style="font-size:.82rem;">Courier Name</label>
                        <select id="sea_courier" class="form-select">
                            <option>TCS</option><option>Leopards</option><option>Trax</option><option>Rider</option><option>Swyft</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-600" style="font-size:.82rem;">Tracking Number</label>
                        <input type="text" id="sea_courier_tracking" class="form-control" placeholder="Courier tracking number">
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-crm btn-sm fw-600" onclick="seaConfirmLastMile()">
                    <i class="bi bi-truck me-1"></i>Dispatch
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Payment Modal --}}
<div class="modal fade" id="seaPayModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:380px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header border-0 px-4 pt-4 pb-2"><h6 class="modal-title fw-700">Payment Collected</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body px-4 py-3">
                <textarea id="seaPayNotes" class="form-control" rows="2" placeholder="Payment notes..."></textarea>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-warning btn-sm fw-600" onclick="seaConfirmPayment()"><i class="bi bi-cash-coin me-1"></i>Confirm</button>
            </div>
        </div>
    </div>
</div>

{{-- Booking / Inbound Modal --}}
<div class="modal fade" id="seaBookingModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-xl" style="max-width:980px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header border-0 px-4 pt-4 pb-2" style="background:#fff7ed;border-radius:16px 16px 0 0;">
                <div>
                    <h6 class="modal-title fw-700 mb-0">Shipment Inbound — Enter Details</h6>
                    <div style="font-size:.75rem;color:#64748b;" id="seaModalOrderInfo"></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4 py-3">
                <div class="table-responsive mb-3">
                    <table class="table mb-0" style="font-size:.83rem;">
                        <thead style="background:#f8fafc;">
                            <tr>
                                <th style="padding:10px 12px;font-size:.75rem;color:#0f172a;font-weight:700;">Item / CN Tracking</th>
                                <th style="padding:10px 12px;font-size:.75rem;color:#0f172a;font-weight:700;width:80px;">Basis</th>
                                <th style="padding:10px 12px;font-size:.75rem;color:#0f172a;font-weight:700;width:80px;">Weight (kg)</th>
                                <th style="padding:10px 12px;font-size:.75rem;color:#0f172a;font-weight:700;width:75px;">Qty (pcs)</th>
                                <th style="padding:10px 12px;font-size:.75rem;color:#0f172a;font-weight:700;width:80px;">CBM</th>
                                <th style="padding:10px 12px;font-size:.75rem;color:#0f172a;font-weight:700;width:80px;">Cartons</th>
                                <th style="padding:10px 12px;font-size:.75rem;color:#0f172a;font-weight:700;width:110px;">Sell Rate (PKR)</th>
                                <th style="padding:10px 12px;font-size:.75rem;color:#0f172a;font-weight:700;width:110px;">Cost Rate (PKR)</th>
                                <th style="padding:10px 12px;font-size:.75rem;color:#0f172a;font-weight:700;width:100px;">Freight (PKR)</th>
                                <th style="padding:10px 12px;font-size:.75rem;color:#0f172a;font-weight:700;width:80px;">Profit</th>
                            </tr>
                        </thead>
                        <tbody id="seaItemsTable"></tbody>
                        <tfoot style="background:#f0fdf4;border-top:2px solid #bbf7d0;">
                            <tr>
                                <td class="fw-700" style="padding:10px 12px;">TOTAL</td>
                                <td class="fw-700" id="seaTotalWt"  style="padding:10px 12px;color:#ff8300;">0 kg</td>
                                <td class="fw-700" id="seaTotalCbm" style="padding:10px 12px;color:#0ea5e9;">0</td>
                                <td class="fw-700" id="seaTotalCtn" style="padding:10px 12px;color:#6366f1;">0</td>
                                <td></td><td></td>
                                <td class="fw-700" id="seaTotalFrt" style="padding:10px 12px;color:#ff8300;">PKR 0</td>
                                <td class="fw-700" id="seaTotalPrf" style="padding:10px 12px;color:#10b981;">PKR 0</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label fw-600" style="font-size:.78rem;">Grand Total (PKR)</label>
                        <input type="number" id="sea_grand" class="form-control" readonly style="background:#f0fdf4;font-weight:700;color:#10b981;font-size:1rem;">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-600" style="font-size:.78rem;">Inbound Date</label>
                        <input type="date" id="sea_inbound" class="form-control" value="{{ now()->format('Y-m-d') }}">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-600" style="font-size:.78rem;">
                            Packing List <span style="color:#ef4444;">*</span>
                            <span style="font-size:.7rem;color:#94a3b8;font-weight:400;">(PDF, Excel, or Image — required)</span>
                        </label>
                        <input type="file" id="sea_packing_list" class="form-control" accept=".pdf,.xlsx,.xls,.jpg,.jpeg,.png">
                        <div id="packingListExisting" style="font-size:.72rem;color:#10b981;margin-top:4px;"></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-crm btn-sm fw-600" onclick="seaConfirmBooking()">
                    <i class="bi bi-check-circle me-1"></i>Mark Inbound
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Export Options Modal --}}
<div class="modal fade" id="exportModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:440px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header border-0 px-4 pt-4 pb-2" style="background:#f0f9ff;border-radius:16px 16px 0 0;">
                <h6 class="modal-title fw-700"><i class="bi bi-download me-2" style="color:#0ea5e9;"></i>Export Sea Orders</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4 py-3">

                <div class="mb-3">
                    <label class="form-label fw-600" style="font-size:.78rem;">Filter By Customer (optional)</label>
                    <select id="exp_customer" class="form-select form-select-sm">
                        <option value="">All Customers</option>
                        @foreach(\App\Models\Customer::where('status','active')->orderBy('name')->get() as $cust)
                        <option value="{{ $cust->id }}">{{ $cust->name }}{{ $cust->company_name ? ' — '.$cust->company_name : '' }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-600" style="font-size:.78rem;">Filter By Container # (optional)</label>
                    <select id="exp_container" class="form-select form-select-sm">
                        <option value="">All Containers</option>
                        @foreach($containerNumbers as $cn)
                        <option value="{{ $cn }}">{{ $cn }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-600" style="font-size:.78rem;">Filter By Sales Person (optional)</label>
                    <select id="exp_employee" class="form-select form-select-sm">
                        <option value="">All Sales Persons</option>
                        @foreach($employees as $emp)
                        <option value="{{ $emp->id }}">{{ $emp->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-600" style="font-size:.78rem;">Status (optional)</label>
                    <select id="exp_status" class="form-select form-select-sm">
                        <option value="">All Status</option>
                        @foreach($statuses as $k=>$v)
                        <option value="{{ $k }}">{{ $v['label'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div style="background:#f8fafc;padding:10px 14px;border-radius:8px;">
                    <div class="form-check mb-2">
                        <input type="checkbox" id="exp_include_cost" class="form-check-input" checked>
                        <label class="form-check-label fw-600" for="exp_include_cost" style="font-size:.82rem;">
                            Include Cost & Sell Price (per kg)
                        </label>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" id="exp_include_profit" class="form-check-input" checked>
                        <label class="form-check-label fw-600" for="exp_include_profit" style="font-size:.82rem;">
                            Include Profit column
                        </label>
                    </div>
                </div>

            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0 gap-2">
                <button class="btn btn-outline-secondary btn-sm flex-fill" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-sm flex-fill fw-600" style="background:#ef4444;color:#fff;" onclick="doExport('pdf')">
                    <i class="bi bi-file-pdf me-1"></i>PDF
                </button>
                <button class="btn btn-sm flex-fill fw-600" style="background:#10b981;color:#fff;" onclick="doExport('excel')">
                    <i class="bi bi-file-excel me-1"></i>CSV
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Export Options Modal --}}
<div class="modal fade" id="exportModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:440px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header border-0 px-4 pt-4 pb-2" style="background:#f0f9ff;border-radius:16px 16px 0 0;">
                <h6 class="modal-title fw-700"><i class="bi bi-download me-2" style="color:#0ea5e9;"></i>Export Sea Orders</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4 py-3">

                <div class="mb-3">
                    <label class="form-label fw-600" style="font-size:.78rem;">Filter By Customer (optional)</label>
                    <select id="exp_customer" class="form-select form-select-sm">
                        <option value="">All Customers</option>
                        @foreach(\App\Models\Customer::where('status','active')->orderBy('name')->get() as $cust)
                        <option value="{{ $cust->id }}">{{ $cust->name }}{{ $cust->company_name ? ' — '.$cust->company_name : '' }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-600" style="font-size:.78rem;">Filter By Container # (optional)</label>
                    <select id="exp_container" class="form-select form-select-sm">
                        <option value="">All Containers</option>
                        @foreach($containerNumbers as $cn)
                        <option value="{{ $cn }}">{{ $cn }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-600" style="font-size:.78rem;">Filter By Sales Person (optional)</label>
                    <select id="exp_employee" class="form-select form-select-sm">
                        <option value="">All Sales Persons</option>
                        @foreach($employees as $emp)
                        <option value="{{ $emp->id }}">{{ $emp->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-600" style="font-size:.78rem;">Status (optional)</label>
                    <select id="exp_status" class="form-select form-select-sm">
                        <option value="">All Status</option>
                        @foreach($statuses as $k=>$v)
                        <option value="{{ $k }}">{{ $v['label'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div style="background:#f8fafc;padding:10px 14px;border-radius:8px;">
                    <div class="form-check mb-2">
                        <input type="checkbox" id="exp_include_cost" class="form-check-input" checked>
                        <label class="form-check-label fw-600" for="exp_include_cost" style="font-size:.82rem;">
                            Include Cost & Sell Price (per kg)
                        </label>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" id="exp_include_profit" class="form-check-input" checked>
                        <label class="form-check-label fw-600" for="exp_include_profit" style="font-size:.82rem;">
                            Include Profit column
                        </label>
                    </div>
                </div>

            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0 gap-2">
                <button class="btn btn-outline-secondary btn-sm flex-fill" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-sm flex-fill fw-600" style="background:#ef4444;color:#fff;" onclick="doExport('pdf')">
                    <i class="bi bi-file-pdf me-1"></i>PDF
                </button>
                <button class="btn btn-sm flex-fill fw-600" style="background:#10b981;color:#fff;" onclick="doExport('excel')">
                    <i class="bi bi-file-excel me-1"></i>CSV
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Delete Modal --}}
<div class="modal fade" id="seaDeleteModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:360px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-body px-4 py-4 text-center">
                <div style="width:48px;height:48px;border-radius:12px;background:rgba(239,68,68,.1);display:flex;align-items:center;justify-content:center;margin:0 auto 12px;">
                    <i class="bi bi-trash3-fill" style="font-size:1.1rem;color:#ef4444;"></i>
                </div>
                <h6 class="fw-700 mb-1">Delete Sea Order?</h6>
                <p style="font-size:.83rem;color:#64748b;" id="seaDelNum"></p>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0 justify-content-center gap-2">
                <button class="btn btn-outline-secondary btn-sm px-4" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-danger btn-sm px-4 fw-600" id="seaDoDelBtn">Delete</button>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
let seaActiveId = null;

function seaTriggerNext(orderId, nextStatus) {
    seaActiveId = orderId;
    const row = document.getElementById('sea-row-' + orderId);

    if (nextStatus === 'inbound') {
        const orderNum = row?.querySelector('[style*="font-weight:800"]')?.textContent?.trim() || '';
        document.getElementById('seaModalOrderInfo').textContent = orderNum;
        seaBuildItemsTable(row);
        document.getElementById('sea_grand').value = '';
        document.getElementById('sea_inbound').value = new Date().toISOString().split('T')[0];

        document.getElementById('sea_packing_list').value = '';
        window.seaExistingPackingList = window.seaExistingPackingList || {};
        const hasPacking = row?.dataset.packing === '1';
        window.seaExistingPackingList[orderId] = hasPacking;
        document.getElementById('packingListExisting').textContent = hasPacking ? '✓ Packing list already uploaded (optional to replace)' : '';
        document.getElementById('sea_packing_list').required = !hasPacking;
        new bootstrap.Modal(document.getElementById('seaBookingModal')).show();
    } else if (nextStatus === 'loading') {
        // Loading = container, ETA, loading date, vendor
        document.getElementById('sea_loading_date').value = new Date().toISOString().split('T')[0];
        new bootstrap.Modal(document.getElementById('seaLoadingModal')).show();
    } else if (nextStatus === 'last_mile') {
        new bootstrap.Modal(document.getElementById('seaLastMileModal')).show();
    } else {
        const btn = document.getElementById('seaNextBtn-' + orderId);
        if (btn) { btn.disabled=true; btn.textContent='Saving...'; }
        seaDoUpdate(orderId, nextStatus, {});
    }
}

function seaBuildItemsTable(row) {
    const tbody = document.getElementById('seaItemsTable');
    tbody.innerHTML = '';
    const orderId = row.id.replace('sea-row-', '');
    let items = (window.seaOrderItems && window.seaOrderItems[orderId]) || [];
    if (!items.length) items = [{ name: 'Item 1', cn: '' }];
    items.forEach((item, idx) => {
        tbody.innerHTML += `<tr>
            <td style="padding:8px 12px;font-size:.82rem;">
                <div style="font-weight:600;color:#0f172a;">${item.name}</div>
                ${item.cn ? `<code style="font-size:.72rem;background:#f1f5f9;padding:1px 5px;border-radius:3px;">${item.cn}</code>` : ''}
            </td>
            <td style="padding:8px 12px;"><select class="form-select form-select-sm sea-basis" style="height:34px;font-size:.75rem;" onchange="seaCalcTotals()">
                <option value="kg">Per KG</option>
                <option value="piece">Per Piece</option>
            </select></td>
            <td style="padding:8px 12px;"><input type="number" class="form-control form-control-sm sea-iw" placeholder="0.00" step="0.01" style="height:34px;" oninput="seaCalcTotals()"></td>
            <td style="padding:8px 12px;"><input type="number" class="form-control form-control-sm sea-iqty" placeholder="0" step="1" style="height:34px;" oninput="seaCalcTotals()"></td>
            <td style="padding:8px 12px;"><input type="number" class="form-control form-control-sm sea-icbm" placeholder="0.000" step="0.001" style="height:34px;" oninput="seaCalcTotals()"></td>
            <td style="padding:8px 12px;"><input type="number" class="form-control form-control-sm sea-ictn" placeholder="0" step="1" style="height:34px;" oninput="seaCalcTotals()"></td>
            <td style="padding:8px 12px;"><input type="number" class="form-control form-control-sm sea-is" placeholder="0" style="height:34px;" oninput="seaCalcTotals()"></td>
            <td style="padding:8px 12px;"><input type="number" class="form-control form-control-sm sea-ic" placeholder="0" style="height:34px;" oninput="seaCalcTotals()"></td>
            <td style="padding:8px 12px;"><input type="number" class="form-control form-control-sm sea-if" readonly style="height:34px;background:#f0fdf4;color:#10b981;font-weight:600;"></td>
            <td style="padding:8px 12px;"><div class="sea-ip fw-700" style="font-size:.82rem;color:#10b981;padding-top:6px;">—</div></td>
        </tr>`;
    });
}

function seaMarkFieldStatus(el) {
    if (!el) return;
    const filled = el.value !== null && el.value !== '' && parseFloat(el.value) !== 0;
    el.style.borderColor = filled ? '#10b981' : '#ef4444';
    el.style.borderWidth = '1.5px';
}

function seaCalcTotals() {
    let tw=0, tqty=0, tcbm=0, tctn=0, tf=0, tp=0;
    document.querySelectorAll('.sea-iw').forEach((el,i)=>{
        const basis = document.querySelectorAll('.sea-basis')[i]?.value || 'kg';
        const qtyEl = document.querySelectorAll('.sea-iqty')[i];
        const sellEl = document.querySelectorAll('.sea-is')[i];
        const costEl = document.querySelectorAll('.sea-ic')[i];
        const w   = parseFloat(el.value)||0;
        const qty = parseFloat(qtyEl?.value)||0;
        const cbm = parseFloat(document.querySelectorAll('.sea-icbm')[i]?.value)||0;
        const ctn = parseFloat(document.querySelectorAll('.sea-ictn')[i]?.value)||0;
        const s   = parseFloat(sellEl?.value)||0;
        const co  = parseFloat(costEl?.value)||0;
        const basisVal = basis === 'piece' ? qty : w;
        const f = basisVal * s;
        const pr = (s - co) * basisVal;
        const fe=document.querySelectorAll('.sea-if')[i];
        const pe=document.querySelectorAll('.sea-ip')[i];
        if(fe) fe.value=f.toFixed(2);
        if(pe){ pe.textContent='PKR '+Math.abs(pr).toFixed(0); pe.style.color=pr>=0?'#10b981':'#ef4444'; }
        tw += w; tqty += qty;
        tcbm+=cbm; tctn+=ctn; tf+=f; tp+=pr;

        if (basis === 'piece') { seaMarkFieldStatus(qtyEl); }
        else { seaMarkFieldStatus(el); }
        seaMarkFieldStatus(sellEl);
        seaMarkFieldStatus(costEl);
    });
    let wtLabel = tw.toFixed(2)+' kg';
    if (tqty > 0) wtLabel += ' + '+tqty.toFixed(0)+' pcs';
    document.getElementById('seaTotalWt').textContent  = wtLabel;
    document.getElementById('seaTotalCbm').textContent = tcbm.toFixed(3)+' CBM';
    document.getElementById('seaTotalCtn').textContent = tctn+' Ctns';
    document.getElementById('seaTotalFrt').textContent = 'PKR '+tf.toLocaleString();
    document.getElementById('seaTotalPrf').textContent = 'PKR '+Math.abs(tp).toFixed(0);
    document.getElementById('seaTotalPrf').style.color = tp>=0?'#10b981':'#ef4444';
    document.getElementById('sea_grand').value = tf.toFixed(2);
}

function seaConfirmBooking() {
    const packingFile = document.getElementById('sea_packing_list');
    const alreadyHasPackingList = window.seaExistingPackingList && window.seaExistingPackingList[seaActiveId];
    if ((!packingFile || !packingFile.files.length) && !alreadyHasPackingList) {
        alert('Packing list upload karna zaroori hai Inbound mark karne se pehle!');
        return;
    }

    let tw=0,tqty=0,tcbm=0,tctn=0,tf=0,tp=0,tl=0,avgS=0,avgC=0,cnt=0,pieceNotes=[];
    document.querySelectorAll('.sea-iw').forEach((el,i)=>{
        const basis = document.querySelectorAll('.sea-basis')[i]?.value || 'kg';
        const w   = parseFloat(el.value)||0;
        const qty = parseFloat(document.querySelectorAll('.sea-iqty')[i]?.value)||0;
        const cbm = parseFloat(document.querySelectorAll('.sea-icbm')[i]?.value)||0;
        const ctn = parseFloat(document.querySelectorAll('.sea-ictn')[i]?.value)||0;
        const s   = parseFloat(document.querySelectorAll('.sea-is')[i]?.value)||0;
        const co  = parseFloat(document.querySelectorAll('.sea-ic')[i]?.value)||0;
        const basisVal = basis === 'piece' ? qty : w;
        const f = basisVal * s;
        const pr = (s - co) * basisVal;
        tw+=w; tqty+=qty;
        tcbm+=cbm; tctn+=ctn; tf+=f;
        if(pr>=0) tp+=pr; else tl+=Math.abs(pr);
        if (basis === 'piece') {
            pieceNotes.push(qty.toFixed(0)+'pcs@'+s);
        } else {
            if(s>0){avgS+=s;cnt++;}
            avgC+=co;
        }
    });
    const rate=cnt>0?avgS/cnt:0;
    const cost=cnt>0?avgC/cnt:0;
    bootstrap.Modal.getInstance(document.getElementById('seaBookingModal'))?.hide();
    // Collect per-item data
    const itemDataArr = [];
    const itemsRef = window.seaOrderItems[seaActiveId] || [];
    document.querySelectorAll('.sea-iw').forEach((el,i) => {
        const rowBasis = document.querySelectorAll('.sea-basis')[i]?.value || 'kg';
        const rowQty   = parseFloat(document.querySelectorAll('.sea-iqty')[i]?.value)||0;
        const rowSell  = parseFloat(document.querySelectorAll('.sea-is')[i]?.value)||0;
        const rowVal   = rowBasis === 'piece' ? rowQty : (parseFloat(el.value)||0);
        itemDataArr.push({
            name:    itemsRef[i]?.name || '',
            basis:   rowBasis,
            weight:  parseFloat(el.value)||0,
            qty:     rowQty,
            cbm:     parseFloat(document.querySelectorAll('.sea-icbm')[i]?.value)||0,
            cartons: parseInt(document.querySelectorAll('.sea-ictn')[i]?.value)||0,
            sell:    rowSell,
            cost:    parseFloat(document.querySelectorAll('.sea-ic')[i]?.value)||0,
            freight: rowVal * rowSell,
        });
    });

    seaDoUpdate(seaActiveId, 'inbound', {
        total_cbm:            tcbm.toFixed(3),
        total_weight_kg:      tw.toFixed(2),
        rate_per_cbm:         rate.toFixed(2),
        rate_per_kg:          rate.toFixed(2),
        selling_price_per_kg: rate.toFixed(2),
        cost_price_per_kg:    cost.toFixed(2),
        freight_amount:       tf.toFixed(2),
        total_amount:         tf.toFixed(2),
        profit_amount:        tp.toFixed(2),
        loss_amount:          tl.toFixed(2),
        inbound_date:         document.getElementById('sea_inbound').value,
        item_data:            JSON.stringify(itemDataArr),
        notes: 'Inbound. CBM:'+tcbm.toFixed(3)+' | Weight:'+tw.toFixed(2)+'kg'+(tqty>0?' + '+tqty.toFixed(0)+'pcs':'')+' | Cartons:'+tctn+' | PKR '+tf.toFixed(0),
    }, 'sea_packing_list');
}

function seaConfirmPayment() {
    bootstrap.Modal.getInstance(document.getElementById('seaPayModal'))?.hide();
    seaDoUpdate(seaActiveId, 'payment_received', { notes: document.getElementById('seaPayNotes').value });
}

function seaConfirmLoading() {
    const container = document.getElementById('sea_container').value.trim();
    if (!container) { alert('Container number daalo!'); return; }
    bootstrap.Modal.getInstance(document.getElementById('seaLoadingModal'))?.hide();
    seaDoUpdate(seaActiveId, 'loading', {
        container_number: container,
        vessel_name:      document.getElementById('sea_vendor').value,
        eta_date:         document.getElementById('sea_eta').value,
        notes: 'Loading. Container: '+container+' | Line: '+document.getElementById('sea_vendor').value+' | ETA: '+document.getElementById('sea_eta').value,
    });
}

function seaConfirmLastMile() {
    bootstrap.Modal.getInstance(document.getElementById('seaLastMileModal'))?.hide();
    seaDoUpdate(seaActiveId, 'last_mile', {
        local_courier: document.getElementById('sea_courier').value,
        tcs_tracking_number: document.getElementById('sea_courier_tracking').value,
        notes: 'Last mile dispatch via '+document.getElementById('sea_courier').value+': '+document.getElementById('sea_courier_tracking').value,
    });
}

function openExportModal() {
    new bootstrap.Modal(document.getElementById('exportModal')).show();
}

function doExport(type) {
    const params = new URLSearchParams();
    const customer  = document.getElementById('exp_customer').value;
    const container = document.getElementById('exp_container').value;
    const employee  = document.getElementById('exp_employee').value;
    const status    = document.getElementById('exp_status').value;
    const cost      = document.getElementById('exp_include_cost').checked;
    const profit    = document.getElementById('exp_include_profit').checked;

    if (customer)  params.append('customer_id', customer);
    if (container) params.append('container_number', container);
    if (employee)  params.append('employee_id', employee);
    if (status)    params.append('status', status);
    params.append('include_cost', cost ? '1' : '0');
    params.append('include_profit', profit ? '1' : '0');

    const url = type === 'pdf'
        ? '{{ route("export.sea.pdf") }}?' + params.toString()
        : '{{ route("export.sea.excel") }}?' + params.toString();

    window.location.href = url;
    bootstrap.Modal.getInstance(document.getElementById('exportModal'))?.hide();
}

function openExportModal() {
    new bootstrap.Modal(document.getElementById('exportModal')).show();
}

function doExport(type) {
    const params = new URLSearchParams();
    const customer  = document.getElementById('exp_customer').value;
    const container = document.getElementById('exp_container').value;
    const employee  = document.getElementById('exp_employee').value;
    const status    = document.getElementById('exp_status').value;
    const cost      = document.getElementById('exp_include_cost').checked;
    const profit    = document.getElementById('exp_include_profit').checked;

    if (customer)  params.append('customer_id', customer);
    if (container) params.append('container_number', container);
    if (employee)  params.append('employee_id', employee);
    if (status)    params.append('status', status);
    params.append('include_cost', cost ? '1' : '0');
    params.append('include_profit', profit ? '1' : '0');

    const url = type === 'pdf'
        ? '{{ route("export.sea.pdf") }}?' + params.toString()
        : '{{ route("export.sea.excel") }}?' + params.toString();

    window.location.href = url;
    bootstrap.Modal.getInstance(document.getElementById('exportModal'))?.hide();
}

let seaDelId = null;
function seaDelete(id, num) {
    seaDelId = id;
    document.getElementById('seaDelNum').textContent = 'Delete order ' + num + '? This cannot be undone.';
    new bootstrap.Modal(document.getElementById('seaDeleteModal')).show();
}
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('seaDoDelBtn').onclick = function() {
        const btn = this; btn.disabled=true; btn.innerHTML='<span class="spinner-border spinner-border-sm"></span>';
        $.ajax({
            url: '/sea/' + seaDelId,
            method: 'DELETE',
            success: function() {
                bootstrap.Modal.getInstance(document.getElementById('seaDeleteModal'))?.hide();
                const row = document.getElementById('sea-row-' + seaDelId);
                if (row) { row.style.opacity='0'; row.style.transition='opacity .3s'; setTimeout(()=>row.remove(),300); }
                btn.disabled=false; btn.innerHTML='Delete';
            },
            error: function(xhr) { alert(xhr.responseJSON?.message||'Cannot delete!'); btn.disabled=false; btn.innerHTML='Delete'; }
        });
    };
});

function seaDoUpdate(orderId, status, extra, fileInputId) {
    const fileEl = fileInputId ? document.getElementById(fileInputId) : null;
    const hasFile = fileEl && fileEl.files && fileEl.files.length > 0;

    if (hasFile) {
        const fd = new FormData();
        fd.append('_method', 'PATCH');
        fd.append('status', status);
        fd.append('packing_list', fileEl.files[0]);
        Object.keys(extra).forEach(k => fd.append(k, extra[k]));

        $.ajax({
            url: '/sea/'+orderId+'/status', method: 'POST',
            data: fd, processData: false, contentType: false,
            success: function(res) {
                if (res.success) {
                    document.getElementById('sea-row-'+orderId).style.background='rgba(16,185,129,.05)';
                    setTimeout(() => location.reload(), 400);
                } else { alert(res.error || 'Failed!'); }
            },
            error: function(xhr) { alert(xhr.responseJSON?.errors?.packing_list?.[0] || xhr.responseJSON?.error || xhr.responseJSON?.message || 'Failed!'); }
        });
    } else {
        $.ajax({
            url: '/sea/'+orderId+'/status', method: 'PATCH',
            data: Object.assign({ status: status }, extra),
            success: function(res) {
                if (res.success) {
                    document.getElementById('sea-row-'+orderId).style.background='rgba(16,185,129,.05)';
                    setTimeout(() => location.reload(), 400);
                } else { alert(res.error || 'Failed!'); }
            },
            error: function(xhr) { alert(xhr.responseJSON?.errors?.packing_list?.[0] || xhr.responseJSON?.error || xhr.responseJSON?.message || 'Failed!'); }
        });
    }
}
</script>
@endpush
