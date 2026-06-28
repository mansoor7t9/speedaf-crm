@extends('layouts.app')
@section('title','Orders')
@section('content')

<style>
/* Remove number input spinners */
input[type=number]::-webkit-inner-spin-button,
input[type=number]::-webkit-outer-spin-button { -webkit-appearance: none; margin: 0; }
input[type=number] { -moz-appearance: textfield; }

.save-bar {
    position:fixed;bottom:0;left:0;right:0;
    background:rgba(30,41,59,0.95);backdrop-filter:blur(16px);
    color:#fff;padding:14px 28px;z-index:999;
    display:none;align-items:center;justify-content:space-between;
    box-shadow:0 -4px 24px rgba(15,23,42,.2);
}
.save-bar.show{display:flex;}
.next-btn {
    font-size:.72rem;padding:4px 12px;border-radius:20px;
    font-weight:600;cursor:pointer;border:none;transition:all .15s;white-space:nowrap;
}
.next-btn:hover{opacity:.85;transform:translateY(-1px);}
.del-btn {
    width:28px;height:28px;border-radius:7px;
    border:1.5px solid rgba(239,68,68,.4);
    background:rgba(239,68,68,.08);color:#ef4444;
    cursor:pointer;display:flex;align-items:center;justify-content:center;
    transition:all .15s;font-size:.8rem;
}
.del-btn:hover{background:rgba(239,68,68,.15);border-color:#ef4444;}
</style>

<div class="page-header">
    <div>
        <h1 class="page-title">Orders</h1>
        <p class="page-subtitle">China to Pakistan shipment management</p>
    </div>
    <div class="d-flex gap-2">
        <button id="saveAllBtn" class="btn btn-success d-none btn-sm" onclick="saveAllChanges()">
            <i class="bi bi-check-circle-fill me-1"></i>Save <span id="changeCount" class="badge bg-white text-success ms-1">0</span>
        </button>
        <a href="{{ route('orders.create') }}" class="btn btn-crm btn-sm">
            <i class="bi bi-plus me-1"></i>New Order
        </a>
    </div>
</div>

{{-- Pipeline Stats --}}
<div class="row g-2 mb-4">
    @php
    $pipes = [
        ['shipment_inbound',     'Inbound',     $stats['shipment_inbound']     ?? 0, '#2563eb'],
        ['clearance_in_process', 'Clearance',   $stats['clearance_in_process'] ?? 0, '#0ea5e9'],
        ['delivery_to_airport',  'To Airport',  $stats['delivery_to_airport']  ?? 0, '#8b5cf6'],
        ['flight_departed',      'In Flight',   $stats['flight_departed']      ?? 0, '#6366f1'],
        ['customs',              'Customs',     $stats['customs']              ?? 0, '#f59e0b'],
        ['khi_warehouse',        'KHI WH',      $stats['khi_warehouse']        ?? 0, '#10b981'],
        ['payment_received',     'Payment',     $stats['payment_received']     ?? 0, '#f59e0b'],
        ['departed_for_tcs',     'TCS',         $stats['departed_for_tcs']     ?? 0, '#8b5cf6'],
        ['delivered',            'Delivered',   $stats['delivered']            ?? 0, '#10b981'],
    ];
    @endphp
    @foreach($pipes as [$status,$label,$count,$color])
    <div class="col">
        <a href="{{ route('orders.index') }}?status={{ $status }}" class="text-decoration-none">
            <div style="background:rgba(255,255,255,0.7);backdrop-filter:blur(16px);border:1px solid rgba(255,255,255,0.6);border-radius:12px;padding:12px 8px;text-align:center;transition:all .2s;" onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform='none'">
                <div style="font-size:1.4rem;font-weight:800;color:{{ $count > 0 ? $color : '#cbd5e1' }};">{{ $count }}</div>
                <div style="font-size:.62rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.5px;margin-top:2px;">{{ $label }}</div>
                <div style="width:6px;height:6px;border-radius:50%;background:{{ $count > 0 ? $color : '#e2e8f0' }};margin:5px auto 0;"></div>
            </div>
        </a>
    </div>
    @endforeach
</div>

{{-- Filters --}}
<div class="card mb-4">
    <div class="card-body py-3 px-4">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <div class="input-group">
                    <span class="input-group-text border-end-0"><i class="bi bi-search" style="font-size:.78rem;color:#94a3b8;"></i></span>
                    <input type="text" name="search" class="form-control border-start-0" placeholder="Order #, customer, tracking..." value="{{ request('search') }}" style="height:36px;">
                </div>
            </div>
            <div class="col-md-2">
                <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}" style="height:36px;">
            </div>
            <div class="col-md-2">
                <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}" style="height:36px;">
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select" style="height:36px;">
                    <option value="">All Status</option>
                    <option value="pending" {{ request('status')==='pending'?'selected':'' }}>Pending</option>
                    <option value="shipment_inbound" {{ request('status')==='shipment_inbound'?'selected':'' }}>Shipment Inbound</option>
                    <option value="clearance_in_process" {{ request('status')==='clearance_in_process'?'selected':'' }}>Clearance</option>
                    <option value="delivery_to_airport" {{ request('status')==='delivery_to_airport'?'selected':'' }}>To Airport</option>
                    <option value="flight_departed" {{ request('status')==='flight_departed'?'selected':'' }}>Flight Departed</option>
                    <option value="customs" {{ request('status')==='customs'?'selected':'' }}>Customs</option>
                    <option value="khi_warehouse" {{ request('status')==='khi_warehouse'?'selected':'' }}>KHI Warehouse</option>
                    <option value="payment_received" {{ request('status')==='payment_received'?'selected':'' }}>Payment Received</option>
                    <option value="departed_for_tcs" {{ request('status')==='departed_for_tcs'?'selected':'' }}>Departed for TCS</option>
                    <option value="delivered" {{ request('status')==='delivered'?'selected':'' }}>Delivered</option>
                </select>
            </div>
            @if(auth()->user()->canViewAllData())
            <div class="col-md-2">
                <select name="employee_id" class="form-select" style="height:36px;">
                    <option value="">All Employees</option>
                    @foreach(\App\Models\User::where('status','active')->whereNotIn('role',['super_admin'])->get() as $emp)
                    <option value="{{ $emp->id }}" {{ request('employee_id')==$emp->id?'selected':'' }}>{{ $emp->name }}</option>
                    @endforeach
                </select>
            </div>
            @endif
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-crm flex-fill" style="height:36px;">Filter</button>
                <a href="{{ route('orders.index') }}" class="btn btn-outline-secondary" style="height:36px;display:flex;align-items:center;"><i class="bi bi-x"></i></a>
            </div>
            {{-- Quick date --}}
            <div class="col-12 d-flex gap-2 flex-wrap">
                <span style="font-size:.7rem;color:#94a3b8;font-weight:600;align-self:center;">Quick:</span>
                @foreach([
                    ['Today', now()->format('Y-m-d'), now()->format('Y-m-d')],
                    ['This Week', now()->startOfWeek()->format('Y-m-d'), now()->format('Y-m-d')],
                    ['This Month', now()->startOfMonth()->format('Y-m-d'), now()->format('Y-m-d')],
                    ['Last Month', now()->subMonth()->startOfMonth()->format('Y-m-d'), now()->subMonth()->endOfMonth()->format('Y-m-d')],
                ] as [$lbl,$from,$to])
                <a href="{{ route('orders.index') }}?date_from={{ $from }}&date_to={{ $to }}"
                   class="btn btn-sm {{ request('date_from')===$from && request('date_to')===$to ? 'btn-primary' : 'btn-outline-secondary' }}"
                   style="font-size:.7rem;padding:3px 10px;border-radius:20px;">{{ $lbl }}</a>
                @endforeach
            </div>
        </form>
    </div>
</div>

{{-- Orders Table --}}
<div class="card" style="margin-bottom:80px;">
    <div class="table-responsive">
        <table class="table table-hover mb-0" style="font-size:.82rem;">
            <thead>
                <tr>
                    <th class="px-4">Order #</th>
                    <th>Goods</th>
                    <th>Customer</th>
                    <th>CN Tracking</th>
                    <th>Weight</th>
                    <th>Rate/KG</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Next Step</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            @forelse($orders as $order)
            @php
                $firstItem   = $order->items->first();
                $cnTracking  = $firstItem->china_tracking_number ?? null;
                $spdTracking = $order->speedaf_tracking_number ?? $firstItem?->speedaf_tracking_number;
                $firstItemId = $firstItem->id ?? null;
                $totalItems  = $order->items->count();
                $nextStatus  = $order->next_status;
                $nextLabel   = $order->next_status_label;
                $btnColor = match($nextStatus) {
                    'payment_received' => '#f59e0b',
                    'departed_for_tcs' => '#8b5cf6',
                    'delivered'        => '#10b981',
                    'khi_warehouse'    => '#10b981',
                    'shipment_inbound' => '#2563eb',
                    default            => '#2563eb',
                };
            @endphp
            <tr id="row-{{ $order->id }}"
                data-order-id="{{ $order->id }}"
                data-status="{{ $order->status }}"
                data-first-item-id="{{ $firstItemId }}"
                data-ship-type="{{ $order->shipment_type }}"
                data-items='@json($order->items->map(fn($it) => ["name"=>$it->product_name,"cn"=>$it->china_tracking_number??""]))'>

                {{-- Order # --}}
                <td class="px-4 py-3">
                    <div class="fw-700" style="color:#0f172a;font-size:.83rem;">{{ $order->order_number }}</div>
                    <div style="font-size:.68rem;color:#94a3b8;">{{ $order->created_at->format('d M Y') }}</div>
                    <span style="font-size:.65rem;font-weight:700;padding:1px 5px;border-radius:4px;background:{{ $order->shipment_type==='air'?'rgba(37,99,235,.1)':'rgba(14,165,233,.1)' }};color:{{ $order->shipment_type==='air'?'#2563eb':'#0ea5e9' }};">{{ strtoupper($order->shipment_type) }}</span>
                </td>

                {{-- Goods --}}
                <td class="py-3">
                    @if($totalItems > 0)
                    <div style="font-size:.8rem;color:#0f172a;font-weight:600;">{{ $order->items->pluck('product_name')->take(2)->implode(', ') }}</div>
                    @if($totalItems > 2)<div style="font-size:.68rem;color:#94a3b8;">+{{ $totalItems-2 }} more</div>@endif
                    @else
                    <span style="color:#cbd5e1;font-size:.78rem;">—</span>
                    @endif
                </td>

                {{-- Customer --}}
                <td class="py-3">
                    <div class="fw-600" style="font-size:.82rem;">{{ $order->customer->name }}</div>
                    <div style="font-size:.7rem;color:#94a3b8;">{{ $order->customer->mobile }}</div>
                </td>

                {{-- CN Tracking --}}
                <td class="py-3">
                    @if($cnTracking)
                    <code style="font-size:.75rem;background:#f1f5f9;color:#334155;padding:2px 6px;border-radius:4px;">{{ $cnTracking }}</code>
                    @if($totalItems > 1)<div style="font-size:.68rem;color:#94a3b8;">+{{ $totalItems-1 }} more</div>@endif
                    @else
                    <span style="color:#cbd5e1;">—</span>
                    @endif
                </td>

                {{-- Weight --}}
                <td class="py-3">
                    @if($order->total_weight_kg > 0)
                    <div class="fw-600" style="font-size:.82rem;">{{ number_format($order->total_weight_kg,2) }} kg</div>
                    @else
                    <span style="color:#cbd5e1;font-size:.78rem;">—</span>
                    @endif
                </td>

                {{-- Rate/KG --}}
                <td class="py-3">
                    @if($order->rate_per_kg > 0)
                    <div class="fw-600" style="font-size:.82rem;">PKR {{ number_format($order->rate_per_kg) }}</div>
                    @else
                    <span style="color:#cbd5e1;">—</span>
                    @endif
                </td>

                {{-- Amount --}}
                <td class="py-3">
                    @if($order->total_amount > 0)
                    <div class="fw-700" style="color:#2563eb;font-size:.83rem;">PKR {{ number_format($order->total_amount) }}</div>
                    @else
                    <span style="color:#cbd5e1;">—</span>
                    @endif
                    @if($order->payment_received)
                    <div style="font-size:.65rem;color:#10b981;font-weight:600;"><i class="bi bi-check-circle-fill me-1"></i>Paid</div>
                    @endif
                </td>

                {{-- Status --}}
                <td class="py-3">
                    <span class="badge bg-{{ $order->status_color }}">{{ $order->status_label }}</span>
                    @if($order->invoice_id)
                    <div class="mt-1"><a href="{{ route('invoices.show', $order->invoice_id) }}" style="font-size:.68rem;color:#10b981;text-decoration:none;"><i class="bi bi-receipt me-1"></i>Invoice</a></div>
                    @endif
                </td>

                {{-- Next Step --}}
                <td class="py-3">
                    @php
                        $canChangeStatus = auth()->user()->isOperationsRole() || auth()->user()->isSuperAdmin() || ($nextStatus === 'shipment_inbound' && auth()->user()->isSales());
                    @endphp
                    @if($nextStatus && $order->status !== 'delivered' && $order->status !== 'cancelled' && $canChangeStatus)
                    <button onclick="triggerNext({{ $order->id }}, '{{ $nextStatus }}')"
                            class="next-btn"
                            id="nextBtn-{{ $order->id }}"
                            style="background:{{ $btnColor }}18;color:{{ $btnColor }};border:1.5px solid {{ $btnColor }}40;">
                        {{ $nextLabel }}
                    </button>
                    @elseif($order->status === 'delivered')
                    <span style="font-size:.75rem;color:#10b981;font-weight:600;"><i class="bi bi-check-circle-fill me-1"></i>Complete</span>
                    @else
                    <span style="color:#cbd5e1;">—</span>
                    @endif
                </td>

                {{-- Actions --}}
                <td class="py-3">
                    <div class="d-flex gap-1">
                        <a href="{{ route('orders.show', $order) }}" class="btn btn-sm btn-outline-primary py-1 px-2"><i class="bi bi-eye" style="font-size:.8rem;"></i></a>
                        <a href="{{ route('orders.edit', $order) }}" class="btn btn-sm btn-outline-secondary py-1 px-2"><i class="bi bi-pencil" style="font-size:.8rem;"></i></a>
                        @if($order->canGenerateInvoice())
                        <a href="{{ route('orders.invoice', $order) }}" class="btn btn-sm btn-outline-success py-1 px-2" onclick="return confirm('Generate invoice?')" title="Generate Invoice"><i class="bi bi-file-earmark-plus" style="font-size:.8rem;"></i></a>
                        @endif
                        @if($order->invoice_id && $order->status === 'khi_warehouse')
                        <a href="{{ route('invoices.show', $order->invoice_id) }}"
                           class="btn btn-sm py-1 px-2 fw-600"
                           style="background:#2563eb;color:#fff;font-size:.72rem;border:none;"
                           title="Send Invoice to Customer">
                            <i class="bi bi-send-fill" style="font-size:.75rem;"></i>
                        </a>
                        @endif
                        <button onclick="confirmDelete({{ $order->id }}, '{{ $order->order_number }}')" class="del-btn"><i class="bi bi-trash3"></i></button>
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="8" class="text-center py-5" style="color:#94a3b8;">
                    <i class="bi bi-box-seam" style="font-size:2.5rem;display:block;margin-bottom:10px;color:#e2e8f0;"></i>
                    No orders found
                    <div class="mt-2"><a href="{{ route('orders.create') }}" class="btn btn-crm btn-sm">Create First Order</a></div>
                </td>
            </tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($orders->hasPages())
    <div class="card-footer d-flex justify-content-between align-items-center px-4 py-3">
        <div style="font-size:.78rem;color:#94a3b8;">{{ $orders->total() }} orders total</div>
        {{ $orders->withQueryString()->links('pagination::bootstrap-5') }}
    </div>
    @endif
</div>

{{-- Save Bar --}}
<div class="save-bar" id="saveBar">
    <div><div style="font-weight:700;" id="saveBarText">Tracking numbers pending...</div><div style="font-size:.75rem;opacity:.7;">Click Save to apply all at once</div></div>
    <div class="d-flex gap-2">
        <button onclick="location.reload()" class="btn btn-sm" style="background:rgba(255,255,255,.15);color:#fff;border:1px solid rgba(255,255,255,.2);">Discard</button>
        <button onclick="saveAllChanges()" class="btn btn-sm btn-light fw-700" id="saveBtn" style="color:#1e293b;"><i class="bi bi-check-circle-fill me-1"></i>Save All</button>
    </div>
</div>

{{-- Inbound Modal - Per Item Entry --}}
<div class="modal fade" id="inboundModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-xl" style="max-width:960px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header border-0 px-4 pt-4 pb-2" style="background:rgba(37,99,235,.06);border-radius:16px 16px 0 0;">
                <div>
                    <h6 class="modal-title fw-700 mb-0">Shipment Inbound</h6>
                    <div style="font-size:.75rem;color:#64748b;" id="inboundOrderInfo"></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4 py-3">

                {{-- Per item table --}}
                <div style="font-size:.68rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.5px;margin-bottom:8px;">Enter details per tracking / item:</div>
                <div class="table-responsive mb-3">
                    <table class="table table-sm mb-0" style="font-size:.78rem;">
                        <thead style="background:#f8fafc;">
                            <tr>
                                <th style="font-size:.78rem;color:#0f172a;font-weight:700;padding:10px 12px;">CN Tracking / Item</th>
                                <th style="font-size:.78rem;color:#0f172a;font-weight:700;padding:10px 12px;width:110px;">Weight (kg)</th>
                                <th style="font-size:.78rem;color:#0f172a;font-weight:700;padding:10px 12px;width:110px;">Sell/kg (PKR)</th>
                                <th style="font-size:.78rem;color:#0f172a;font-weight:700;padding:10px 12px;width:110px;">Cost/kg (PKR)</th>
                                <th style="font-size:.78rem;color:#0f172a;font-weight:700;padding:10px 12px;width:110px;">Freight (PKR)</th>
                                <th style="font-size:.78rem;color:#0f172a;font-weight:700;padding:10px 12px;width:90px;">Profit</th>
                                <th style="font-size:.78rem;color:#0f172a;font-weight:700;padding:10px 12px;width:130px;">Speedaf Tracking</th>
                                <th style="font-size:.78rem;color:#0f172a;font-weight:700;padding:10px 12px;width:120px;">Inbound Date</th>
                            </tr>
                        </thead>
                        <tbody id="inboundItemsTable">
                            {{-- Filled by JS --}}
                        </tbody>
                        <tfoot style="background:#f0fdf4;border-top:2px solid #bbf7d0;">
                            <tr>
                                <td class="fw-700" style="padding:10px 12px;font-size:.85rem;">TOTAL</td>
                                <td class="fw-700" id="inboundTotalWeight" style="padding:10px 12px;font-size:.85rem;color:#2563eb;">0 kg</td>
                                <td></td>
                                <td></td>
                                <td class="fw-700" id="inboundTotalFreight" style="padding:10px 12px;font-size:.85rem;color:#2563eb;">PKR 0</td>
                                <td class="fw-700" id="inboundTotalProfit" style="padding:10px 12px;font-size:.85rem;color:#10b981;">PKR 0</td>
                                <td></td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label fw-600">Additional Charges (PKR)</label>
                        <input type="number" id="inboundExtra" class="form-control" placeholder="0" value="0" step="1" oninput="calcInboundTotals()">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-600">Grand Total (PKR)</label>
                        <input type="number" id="inboundGrandTotal" class="form-control" readonly style="background:#f0fdf4;font-weight:700;color:#10b981;font-size:1rem;">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-600">Single Speedaf Tracking <span style="font-size:.75rem;color:#94a3b8;font-weight:400;">(agar sab items ki ek hi tracking ho)</span></label>
                        <div class="d-flex gap-2">
                            <input type="text" id="inboundSpeedaf" class="form-control" placeholder="SPD-AIR-2024-0001">
                            <button type="button" onclick="autoInboundTracking()" class="btn btn-primary px-4" style="white-space:nowrap;">Auto Generate</button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary btn-sm fw-600" onclick="confirmInbound()">
                    <i class="bi bi-check-circle me-1"></i>Mark Inbound
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Payment Collected Modal --}}
<div class="modal fade" id="payModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:380px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header border-0 px-4 pt-4 pb-2" style="background:rgba(245,158,11,.06);border-radius:16px 16px 0 0;">
                <h6 class="modal-title fw-700">Payment Collected</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4 py-3">
                <div class="p-3 rounded-3 mb-3" style="background:#fef3c7;border:1px solid #fcd34d;" id="payOrderInfo"></div>
                <div>
                    <label class="form-label fw-600" style="font-size:.82rem;">Payment Notes (optional)</label>
                    <textarea id="payNotes" class="form-control" rows="2" placeholder="e.g. Cash received, JazzCash..."></textarea>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-warning btn-sm fw-600" onclick="confirmPayment()">
                    <i class="bi bi-cash-coin me-1"></i>Confirm Collection
                </button>
            </div>
        </div>
    </div>
</div>

{{-- TCS Modal --}}
<div class="modal fade" id="tcsModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:400px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header border-0 px-4 pt-4 pb-2" style="background:rgba(139,92,246,.06);border-radius:16px 16px 0 0;">
                <h6 class="modal-title fw-700">Dispatch via TCS</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4 py-3">
                <div class="p-3 rounded-3 mb-3" style="background:rgba(139,92,246,.06);border:1px solid rgba(139,92,246,.2);" id="tcsOrderInfo"></div>
                <div class="mb-3">
                    <label class="form-label fw-600" style="font-size:.82rem;">Courier Service</label>
                    <select id="tcsCourier" class="form-select">
                        <option value="TCS">TCS Courier</option>
                        <option value="Leopards">Leopards</option>
                        <option value="Trax">Trax</option>
                        <option value="Rider">Rider</option>
                        <option value="Swyft">Swyft</option>
                    </select>
                </div>
                <div>
                    <label class="form-label fw-600" style="font-size:.82rem;">Tracking Number *</label>
                    <input type="text" id="tcsTracking" class="form-control" placeholder="Enter courier tracking number">
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-sm fw-600" style="background:#8b5cf6;color:#fff;" onclick="confirmTCS()">
                    <i class="bi bi-truck me-1"></i>Dispatch
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Delete Modal --}}
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:360px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-body px-4 py-4 text-center">
                <div style="width:50px;height:50px;border-radius:13px;background:rgba(239,68,68,.1);display:flex;align-items:center;justify-content:center;margin:0 auto 12px;">
                    <i class="bi bi-trash3-fill" style="font-size:1.2rem;color:#ef4444;"></i>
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
let activeOrderId   = null;
let activeShipType  = 'air';
let pendingChanges  = {};

// ── Trigger Next Status ────────────────────────────
function triggerNext(orderId, nextStatus) {
    activeOrderId  = orderId;
    const row = document.getElementById('row-' + orderId);
    activeShipType = row?.dataset.shipType || 'air';
    const orderNum = row?.querySelector('.fw-700')?.textContent?.trim() || '';

    if (nextStatus === 'shipment_inbound') {
        document.getElementById('inboundOrderInfo').textContent = orderNum;
        document.getElementById('inboundExtra').value   = '0';
        document.getElementById('inboundSpeedaf').value = '';
        // Build per-item table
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
        // Direct status change
        const btn = document.getElementById('nextBtn-' + orderId);
        if (btn) { btn.disabled = true; btn.textContent = 'Saving...'; }
        doStatusUpdate(orderId, nextStatus, {}, btn);
    }
}

// ── Inbound Modal ──────────────────────────────────
// Store order items for inbound modal
let inboundOrderItems = [];

function buildInboundTable(orderId) {
    const row = document.getElementById('row-' + orderId);
    const tbody = document.getElementById('inboundItemsTable');
    tbody.innerHTML = '';
    inboundOrderItems = [];

    // Read items from data attribute
    const itemsData = row.dataset.items ? JSON.parse(row.dataset.items) : null;

    if (itemsData && itemsData.length > 0) {
        // Use server-provided items data
        itemsData.forEach((item, idx) => {
            const cn   = item.cn || '';
            const name = item.name || 'Item ' + (idx+1);
            inboundOrderItems.push({ cn, name });

            tbody.innerHTML += '<tr>' +
            '<td style="font-size:.85rem;padding:10px 12px;">' +
                '<div style="font-weight:700;color:#0f172a;font-size:.88rem;">' + name + '</div>' +
                (cn ? '<code style="font-size:.75rem;background:#f1f5f9;padding:2px 8px;border-radius:4px;color:#334155;">' + cn + '</code>' : '<span style="font-size:.75rem;color:#cbd5e1;">No CN</span>') +
            '</td>' +
            '<td style="padding:8px 12px;"><input type="number" class="form-control item-weight" data-idx="' + idx + '" placeholder="0.00" step="0.01" style="height:38px;font-size:.88rem;" oninput="calcInboundTotals()"></td>' +
            '<td style="padding:8px 12px;"><input type="number" class="form-control item-sell" data-idx="' + idx + '" placeholder="0" step="1" style="height:38px;font-size:.88rem;" oninput="calcInboundTotals()"></td>' +
            '<td style="padding:8px 12px;"><input type="number" class="form-control item-cost" data-idx="' + idx + '" placeholder="0" step="1" style="height:38px;font-size:.88rem;" oninput="calcInboundTotals()"></td>' +
            '<td style="padding:8px 12px;"><input type="number" class="form-control item-freight" data-idx="' + idx + '" readonly style="height:38px;font-size:.88rem;background:#f0fdf4;color:#10b981;font-weight:700;border-color:#bbf7d0;"></td>' +
            '<td style="padding:8px 12px;"><div class="item-profit fw-700" data-idx="' + idx + '" style="font-size:.85rem;color:#10b981;padding-top:10px;">—</div></td>' +
            '<td style="padding:8px 12px;">' +
                '<div class="d-flex gap-1">' +
                    '<input type="text" class="form-control item-spd" data-idx="' + idx + '" placeholder="SPD-..." style="height:38px;font-size:.75rem;width:90px;min-width:0;">' +
                    '<button type="button" onclick="autoItemSpd(' + idx + ')" class="btn btn-primary" style="font-size:.72rem;height:38px;white-space:nowrap;padding:0 8px;">Auto</button>' +
                '</div>' +
            '</td>' +
            '<td style="padding:8px 12px;">' +
                '<input type="date" class="form-control item-inbound-date" data-idx="' + idx + '" style="height:38px;font-size:.78rem;" value="' + new Date().toISOString().split("T")[0] + '">' +
            '</td>' +
        '</tr>';
        });
    } else {
        // Fallback - read from DOM
        const goodsCell = row.querySelectorAll('td')[1];
        const codes = row.querySelectorAll('code');
        let cnTrackings = [];
        codes.forEach(code => {
            const txt = code.textContent.trim();
            if (!txt.startsWith('SPD:') && !txt.startsWith('TCS:')) {
                cnTrackings.push(txt.replace('CN:', '').trim());
            }
        });
        const goodsDiv = goodsCell?.querySelector('div');
        const goodsText = goodsDiv?.textContent?.trim() || 'Item';
        const goodsList = goodsText.split(',').map(g => g.trim()).filter(g => g);
        const count = Math.max(cnTrackings.length, goodsList.length, 1);

        for (let i = 0; i < count; i++) {
            const cn   = cnTrackings[i] || '';
            const name = goodsList[i] || 'Item ' + (i+1);
            const idx  = i;
            inboundOrderItems.push({ cn, name });

            tbody.innerHTML += '<tr>' +
            '<td style="font-size:.85rem;padding:10px 12px;">' +
                '<div style="font-weight:700;color:#0f172a;font-size:.88rem;">' + name + '</div>' +
                (cn ? '<code style="font-size:.75rem;background:#f1f5f9;padding:2px 8px;border-radius:4px;color:#334155;">' + cn + '</code>' : '') +
            '</td>' +
            '<td style="padding:8px 12px;"><input type="number" class="form-control item-weight" data-idx="' + idx + '" placeholder="0.00" step="0.01" style="height:38px;font-size:.88rem;" oninput="calcInboundTotals()"></td>' +
            '<td style="padding:8px 12px;"><input type="number" class="form-control item-sell" data-idx="' + idx + '" placeholder="0" step="1" style="height:38px;font-size:.88rem;" oninput="calcInboundTotals()"></td>' +
            '<td style="padding:8px 12px;"><input type="number" class="form-control item-cost" data-idx="' + idx + '" placeholder="0" step="1" style="height:38px;font-size:.88rem;" oninput="calcInboundTotals()"></td>' +
            '<td style="padding:8px 12px;"><input type="number" class="form-control item-freight" data-idx="' + idx + '" readonly style="height:38px;font-size:.88rem;background:#f0fdf4;color:#10b981;font-weight:700;border-color:#bbf7d0;"></td>' +
            '<td style="padding:8px 12px;"><div class="item-profit fw-700" data-idx="' + idx + '" style="font-size:.85rem;color:#10b981;padding-top:10px;">—</div></td>' +
            '<td style="padding:8px 12px;">' +
                '<div class="d-flex gap-1">' +
                    '<input type="text" class="form-control item-spd" data-idx="' + idx + '" placeholder="SPD-..." style="height:38px;font-size:.75rem;width:90px;min-width:0;">' +
                    '<button type="button" onclick="autoItemSpd(' + idx + ')" class="btn btn-primary" style="font-size:.72rem;height:38px;white-space:nowrap;padding:0 8px;">Auto</button>' +
                '</div>' +
            '</td>' +
            '<td style="padding:8px 12px;">' +
                '<input type="date" class="form-control item-inbound-date" data-idx="' + idx + '" style="height:38px;font-size:.78rem;" value="' + new Date().toISOString().split("T")[0] + '">' +
            '</td>' +
            '</tr>';
        }
    }
}

function autoItemSpd(idx) {
    const row = document.getElementById('row-' + activeOrderId);
    const type = row?.dataset.shipType || 'air';
    const prefix = type === 'air' ? 'SPD-AIR' : 'SPD-SEA';
    const num = String(Math.floor(Math.random()*9000)+1000);
    const tracking = prefix + '-' + new Date().getFullYear() + '-' + num;
    const inputs = document.querySelectorAll('.item-spd');
    if (inputs[idx]) inputs[idx].value = tracking;
}

function calcInboundTotals() {
    let totalWeight = 0, totalFreight = 0, totalProfit = 0;

    document.querySelectorAll('.item-weight').forEach((el, i) => {
        const w    = parseFloat(el.value) || 0;
        const sell = parseFloat(document.querySelectorAll('.item-sell')[i]?.value) || 0;
        const cost = parseFloat(document.querySelectorAll('.item-cost')[i]?.value) || 0;
        const freight = w * sell;
        const profit  = (sell - cost) * w;

        const freightEl = document.querySelectorAll('.item-freight')[i];
        const profitEl  = document.querySelectorAll('.item-profit')[i];

        if (freightEl) freightEl.value = freight.toFixed(2);
        if (profitEl) {
            profitEl.textContent = 'PKR ' + Math.abs(profit).toFixed(0);
            profitEl.style.color = profit >= 0 ? '#10b981' : '#ef4444';
        }

        totalWeight  += w;
        totalFreight += freight;
        totalProfit  += profit;
    });

    const extra = parseFloat(document.getElementById('inboundExtra').value) || 0;
    const grand = totalFreight + extra;

    document.getElementById('inboundTotalWeight').textContent  = totalWeight.toFixed(2) + ' kg';
    document.getElementById('inboundTotalFreight').textContent = 'PKR ' + totalFreight.toLocaleString();
    document.getElementById('inboundTotalProfit').textContent  = 'PKR ' + Math.abs(totalProfit).toFixed(0);
    document.getElementById('inboundTotalProfit').style.color  = totalProfit >= 0 ? '#10b981' : '#ef4444';
    document.getElementById('inboundGrandTotal').value         = grand.toFixed(2);
}

function calcInbound() { calcInboundTotals(); }

function autoInboundTracking() {
    const prefix = activeShipType === 'air' ? 'SPD-AIR' : 'SPD-SEA';
    const num    = String(Math.floor(Math.random()*9000)+1000);
    document.getElementById('inboundSpeedaf').value = prefix + '-' + new Date().getFullYear() + '-' + num;
}

function confirmInbound() {
    const speedaf = document.getElementById('inboundSpeedaf').value.trim();
    // Check if at least one SPD tracking exists (global or per-item)
    const anyItemSpd = Array.from(document.querySelectorAll('.item-spd')).some(el => el.value.trim());
    if (!speedaf && !anyItemSpd) { alert('Please enter at least one Speedaf tracking number!'); return; }

    // Calculate totals from all items
    let totalWeight = 0, totalFreight = 0, totalProfit = 0, totalLoss = 0;
    let avgSell = 0, avgCost = 0, itemCount = 0;

    document.querySelectorAll('.item-weight').forEach((el, i) => {
        const w    = parseFloat(el.value) || 0;
        const sell = parseFloat(document.querySelectorAll('.item-sell')[i]?.value) || 0;
        const cost = parseFloat(document.querySelectorAll('.item-cost')[i]?.value) || 0;
        const freight = w * sell;
        const profit  = (sell - cost) * w;
        totalWeight  += w;
        totalFreight += freight;
        if (profit >= 0) totalProfit += profit;
        else totalLoss += Math.abs(profit);
        if (sell > 0) { avgSell += sell; itemCount++; }
        if (cost > 0) avgCost += cost;
    });

    if (totalWeight <= 0) { alert('Please enter weight for at least one item!'); return; }

    const extra = parseFloat(document.getElementById('inboundExtra').value) || 0;
    const grand = totalFreight + extra;
    const rate  = itemCount > 0 ? (avgSell / itemCount) : 0;
    const cost  = itemCount > 0 ? (avgCost / itemCount) : 0;

    bootstrap.Modal.getInstance(document.getElementById('inboundModal'))?.hide();

    // Collect per-item SPD trackings and dates
    const itemSpdInputs = document.querySelectorAll('.item-spd');
    const itemDateInputs = document.querySelectorAll('.item-inbound-date');
    let itemSpdData = {};
    itemSpdInputs.forEach((el, i) => {
        if (el.value.trim()) itemSpdData['item_spd_' + i] = el.value.trim();
    });
    itemDateInputs.forEach((el, i) => {
        if (el.value) itemSpdData['item_date_' + i] = el.value;
    });
    // Use first date as inbound_date
    const firstDate = itemDateInputs[0]?.value || new Date().toISOString().split('T')[0];
    itemSpdData['inbound_date'] = firstDate;

    // Use global speedaf if no per-item ones set
    const firstSpd = Object.values(itemSpdData)[0] || speedaf;

    doStatusUpdate(activeOrderId, 'shipment_inbound', Object.assign({
        total_weight_kg:         totalWeight.toFixed(2),
        rate_per_kg:             rate.toFixed(2),
        selling_price_per_kg:    rate.toFixed(2),
        cost_price_per_kg:       cost.toFixed(2),
        additional_charges:      extra,
        speedaf_tracking_number: firstSpd,
        profit_amount:           totalProfit.toFixed(2),
        loss_amount:             totalLoss.toFixed(2),
        notes: 'Inbound: ' + totalWeight.toFixed(2) + 'kg, Freight: PKR ' + totalFreight.toFixed(0) + ', SPD: ' + firstSpd,
    }, itemSpdData));
}

function confirmPayment() {
    bootstrap.Modal.getInstance(document.getElementById('payModal'))?.hide();
    doStatusUpdate(activeOrderId, 'payment_received', {
        notes: 'Payment collected. ' + (document.getElementById('payNotes').value || '')
    });
}

function confirmTCS() {
    const tracking = document.getElementById('tcsTracking').value.trim();
    const courier  = document.getElementById('tcsCourier').value;
    if (!tracking) { document.getElementById('tcsTracking').style.borderColor='#ef4444'; return; }
    bootstrap.Modal.getInstance(document.getElementById('tcsModal'))?.hide();
    doStatusUpdate(activeOrderId, 'departed_for_tcs', {
        tcs_tracking_number: tracking,
        local_courier:       courier,
        notes: courier + ' tracking: ' + tracking,
    });
}

// ── Do Status Update ───────────────────────────────
function doStatusUpdate(orderId, status, extra, btn) {
    $.ajax({
        url: '/orders/' + orderId + '/status',
        method: 'PATCH',
        data: Object.assign({ status: status }, extra),
        success: function(res) {
            if (res.success) {
                document.getElementById('row-' + orderId).style.background = 'rgba(16,185,129,.08)';
                setTimeout(() => location.reload(), 500);
            } else {
                alert(res.error || 'Failed!');
                if (btn) { btn.disabled = false; }
            }
        },
        error: function(xhr) {
            const msg = xhr.responseJSON?.error || xhr.responseJSON?.message || JSON.stringify(xhr.responseJSON) || 'Failed! Status: ' + xhr.status;
            alert('Error: ' + msg);
            console.error('Status update error:', xhr.responseJSON, xhr.status, xhr.responseText);
            if (btn) { btn.disabled = false; }
        }
    });
}

// ── Delete ─────────────────────────────────────────
let delOrderId = null;
function confirmDelete(id, num) {
    delOrderId = id;
    document.getElementById('delOrderNum').textContent = 'Delete order ' + num + '? This cannot be undone.';
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
}
document.getElementById('doDeleteBtn').onclick = function() {
    const btn = this;
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>';
    $.ajax({
        url: '/orders/' + delOrderId,
        method: 'DELETE',
        success: function() {
            const modal = bootstrap.Modal.getInstance(document.getElementById('deleteModal'));
            modal?.hide();
            document.querySelector('.modal-backdrop')?.remove();
            document.body.classList.remove('modal-open');
            document.body.style.removeProperty('overflow');
            document.body.style.removeProperty('padding-right');
            const row = document.getElementById('row-' + delOrderId);
            if (row) { row.style.opacity='0'; row.style.transition='opacity .3s'; setTimeout(()=>row.remove(),300); }
            btn.disabled = false;
            btn.innerHTML = 'Delete';
        },
        error: function(xhr) {
            alert(xhr.responseJSON?.message || 'Cannot delete!');
            btn.disabled = false;
            btn.innerHTML = 'Delete';
        }
    });
};

async function saveAllChanges() {
    location.reload();
}
</script>
@endpush
