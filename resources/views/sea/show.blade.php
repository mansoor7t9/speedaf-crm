@extends('layouts.app')
@section('title', $sea->order_number)
@section('content')

<style>
.info-row { display:flex;justify-content:space-between;padding:9px 0;border-bottom:1px solid #f8fafc;font-size:.83rem; }
.info-row:last-child { border-bottom:none; }
.sec-title { font-size:.65rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:1px;padding:12px 20px 8px;border-bottom:1px solid #f8fafc;display:flex;align-items:center;gap:6px; }
.sec-title i { color:#ff8300; }
</style>

<div class="page-header">
    <div>
        <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
            <h1 class="page-title mb-0">{{ $sea->order_number }}</h1>
            @php
            $seaColors=['pending'=>'#94a3b8','inbound'=>'#ff8300','loading'=>'#6366f1','customs'=>'#f59e0b','khi_warehouse'=>'#10b981','last_mile'=>'#8b5cf6','delivered'=>'#059669'];
            $sc = $seaColors[$sea->sea_status ?? 'pending'] ?? '#94a3b8';
            $currentLabel = $statuses[$sea->sea_status ?? 'pending']['label'] ?? 'Pending';
            @endphp
            <span style="background:{{ $sc }};color:#fff;padding:4px 12px;border-radius:6px;font-size:.78rem;font-weight:700;">{{ $currentLabel }}</span>
            <span style="background:rgba(14,165,233,.1);color:#0ea5e9;padding:4px 10px;border-radius:6px;font-size:.75rem;font-weight:700;"><i class="bi bi-water me-1"></i>SEA CARGO</span>
            @if($sea->payment_received)<span style="background:rgba(16,185,129,.1);color:#10b981;padding:4px 10px;border-radius:6px;font-size:.75rem;font-weight:700;"><i class="bi bi-check-circle-fill me-1"></i>Paid</span>@endif
            @if($sea->self_received ?? false)<span style="background:rgba(139,92,246,.1);color:#8b5cf6;padding:4px 10px;border-radius:6px;font-size:.75rem;font-weight:700;" title="{{ $sea->received_name }} — {{ $sea->received_number }}"><i class="bi bi-person-check-fill me-1"></i>Self-Received: {{ $sea->received_name }}</span>@endif
        </div>
        <p class="page-subtitle">{{ $sea->customer->name ?? 'Deleted Customer' }} &nbsp;·&nbsp; {{ $sea->created_at->format('d M Y') }}</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        @if($nextStatus)
        @php $nextColor = $seaColors[$nextStatus] ?? '#ff8300'; $nextLabel = $statuses[$nextStatus]['label'] ?? $nextStatus; @endphp
        <button onclick="triggerSeaNext('{{ $nextStatus }}')" id="seaShowNextBtn"
                style="background:{{ $nextColor }};color:#fff;border:none;padding:6px 16px;border-radius:8px;font-weight:700;font-size:.82rem;cursor:pointer;box-shadow:0 2px 8px {{ $nextColor }}40;display:flex;align-items:center;gap:6px;">
            <i class="bi bi-arrow-right-circle-fill"></i>{{ $nextLabel }}
        </button>
        @endif
        @if(($sea->sea_status ?? 'pending') !== 'pending' && $sea->history->count() > 0)
        @php $prevStatus = $sea->history->sortByDesc('id')->first()?->old_status; @endphp
        @if(!empty($prevStatus))
        <button onclick="undoSeaStatus()" id="seaUndoBtn"
                style="background:#fff;color:#64748b;border:1.5px solid #e2e8f0;padding:5px 14px;border-radius:8px;font-size:.78rem;font-weight:600;cursor:pointer;display:flex;align-items:center;gap:5px;">
            <i class="bi bi-arrow-counterclockwise"></i> Undo
            <span style="font-size:.68rem;color:#94a3b8;">({{ ucwords(str_replace('_',' ',$prevStatus)) }})</span>
        </button>
        @endif
        @endif
        <a href="{{ route('sea.edit', $sea) }}" class="btn btn-crm btn-sm"><i class="bi bi-pencil me-1"></i>Edit</a>
        <a href="{{ route('sea.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a>
    </div>
</div>

{{-- Pipeline --}}
<div class="card mb-4" style="border-radius:14px;overflow:hidden;">
    <div class="sec-title"><i class="bi bi-geo-alt-fill"></i>Shipment Progress</div>
    <div style="padding:20px 20px 16px;">
        <div style="display:flex;overflow-x:auto;padding-bottom:8px;">
        @foreach($statuses as $key => $info)
        @php $done=$info['step']<$currentStep; $active=$info['step']===$currentStep; $color=$seaColors[$key]??'#94a3b8'; @endphp
        <div style="flex:1;min-width:72px;text-align:center;position:relative;">
            @if($info['step']>1)<div style="position:absolute;top:14px;left:0;right:50%;height:3px;background:{{ $done?$color:'#f1f5f9' }};"></div>@endif
            @if($info['step']<count($statuses))<div style="position:absolute;top:14px;left:50%;right:0;height:3px;background:{{ $done?$color:'#f1f5f9' }};"></div>@endif
            <div style="width:28px;height:28px;border-radius:50%;margin:0 auto 6px;display:flex;align-items:center;justify-content:center;position:relative;z-index:1;
                border:2.5px solid {{ $done?$color:($active?$color:'#e2e8f0') }};
                background:{{ $done?$color:($active?'rgba(14,165,233,.1)':'#fff') }};
                {{ $active?'box-shadow:0 0 0 4px rgba(14,165,233,.15);':'' }}">
                @if($done)<i class="bi bi-check" style="color:#fff;font-size:.7rem;font-weight:900;"></i>
                @elseif($active)<div style="width:10px;height:10px;border-radius:50%;background:{{ $color }};"></div>
                @else<div style="width:8px;height:8px;border-radius:50%;background:#e2e8f0;"></div>@endif
            </div>
            <div style="font-size:.58rem;font-weight:{{ $active?800:($done?600:400) }};color:{{ $active?$color:($done?'#334155':'#cbd5e1') }};">{{ $info['label'] }}</div>
        </div>
        @endforeach
        </div>
    </div>
</div>

<div class="row g-3">
<div class="col-lg-8">

    {{-- Items --}}
    <div class="card mb-3" style="border-radius:14px;overflow:hidden;">
        <div class="sec-title"><i class="bi bi-box-seam-fill"></i>Items & Tracking</div>
        <div class="table-responsive">
            <table class="table mb-0" style="font-size:.82rem;">
                <thead>
                    <tr style="background:#fafafa;">
                        <th style="padding:10px 16px;font-size:.72rem;font-weight:700;color:#64748b;">Product</th>
                        <th style="padding:10px 8px;font-size:.72rem;font-weight:700;color:#64748b;">CN Tracking</th>
                        <th style="padding:10px 8px;font-size:.72rem;font-weight:700;color:#0ea5e9;text-align:center;">CBM</th>
                        <th style="padding:10px 8px;font-size:.72rem;font-weight:700;color:#6366f1;text-align:center;">Cartons</th>
                        <th style="padding:10px 8px;font-size:.72rem;font-weight:700;color:#64748b;text-align:center;">Qty</th>
                        <th style="padding:10px 8px;font-size:.72rem;font-weight:700;color:#ff8300;text-align:center;">Weight (kg)</th>
                        <th style="padding:10px 8px;font-size:.72rem;font-weight:700;color:#64748b;text-align:right;">Rate</th>
                        <th style="padding:10px 16px;font-size:.72rem;font-weight:700;color:#64748b;text-align:right;">Freight</th>
                    </tr>
                </thead>
                <tbody>
                @foreach($sea->items as $item)
                @php
                $itemBasis = $item->pricing_basis ?? 'kg';
                $itemRate  = $itemBasis === 'piece' ? ($item->rate_per_piece ?? 0) : ($item->rate_per_kg ?? 0);
                @endphp
                <tr style="border-bottom:1px solid #f8fafc;">
                    <td style="padding:10px 16px;font-weight:700;color:#0f172a;">{{ $item->product_name }}</td>
                    <td style="padding:10px 8px;">
                        @if($item->china_tracking_number)
                        <code style="background:#f1f5f9;color:#334155;padding:2px 7px;border-radius:4px;font-size:.75rem;">{{ $item->china_tracking_number }}</code>
                        @else<span style="color:#cbd5e1;">—</span>@endif
                    </td>
                    <td style="padding:10px 8px;text-align:center;font-weight:700;color:#0ea5e9;">{{ $item->cbm > 0 ? number_format($item->cbm,3) : '—' }}</td>
                    <td style="padding:10px 8px;text-align:center;font-weight:700;color:#6366f1;">{{ $item->cartons > 0 ? $item->cartons : '—' }}</td>
                    <td style="padding:10px 8px;text-align:center;color:#475569;">{{ $item->quantity ?? 1 }}</td>
                    <td style="padding:10px 8px;text-align:center;font-weight:700;color:#ff8300;">{{ $item->weight_kg > 0 ? number_format($item->weight_kg,2) : '—' }}</td>
                    <td style="padding:10px 8px;text-align:right;color:#475569;">
                        @if($itemRate > 0)
                        PKR {{ number_format($itemRate) }}
                        <span style="font-size:.65rem;font-weight:700;padding:1px 5px;border-radius:4px;background:{{ $itemBasis==='piece'?'rgba(139,92,246,.1)':'rgba(14,165,233,.1)' }};color:{{ $itemBasis==='piece'?'#8b5cf6':'#0ea5e9' }};">{{ $itemBasis==='piece'?'Per Piece':'Per KG' }}</span>
                        @else<span style="color:#cbd5e1;">—</span>@endif
                    </td>
                    <td style="padding:10px 16px;text-align:right;font-weight:700;color:#10b981;">{{ $item->freight_amount > 0 ? 'PKR '.number_format($item->freight_amount) : '—' }}</td>
                </tr>
                @endforeach
                </tbody>
                <tfoot>
                    <tr style="background:#fff7ed;border-top:2px solid #fed7aa;">
                        <td style="padding:10px 16px;font-weight:800;">GRAND TOTAL</td>
                        <td></td>
                        <td style="padding:10px 8px;text-align:center;font-weight:800;color:#0ea5e9;">{{ $sea->total_cbm > 0 ? number_format($sea->total_cbm,3).' CBM' : '—' }}</td>
                        <td style="padding:10px 8px;text-align:center;font-weight:800;color:#6366f1;">{{ $sea->items->sum('cartons') > 0 ? $sea->items->sum('cartons').' Ctns' : '—' }}</td>
                        <td style="padding:10px 8px;text-align:center;font-weight:800;color:#64748b;">{{ $sea->items->sum('quantity') > 0 ? $sea->items->sum('quantity').' pcs' : '—' }}</td>
                        <td style="padding:10px 8px;text-align:center;font-weight:800;color:#ff8300;">{{ $sea->total_weight_kg > 0 ? number_format($sea->total_weight_kg,2).' kg' : '—' }}</td>
                        <td></td>
                        <td style="padding:10px 16px;text-align:right;font-weight:800;font-size:.95rem;color:#ff8300;">PKR {{ number_format($sea->total_amount??0) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>


    {{-- Timeline --}}
    <div class="card" style="border-radius:14px;overflow:hidden;">
        <div class="sec-title"><i class="bi bi-clock-history"></i>Shipment Timeline</div>
        <div style="padding:16px 20px;">
        @forelse($sea->history as $h)
        @php $isCurrent=$loop->first; @endphp
        <div style="display:flex;gap:14px;{{ !$loop->last?'margin-bottom:16px;':'' }}">
            <div style="display:flex;flex-direction:column;align-items:center;flex-shrink:0;">
                <div style="width:{{ $isCurrent?'14px':'10px' }};height:{{ $isCurrent?'14px':'10px' }};border-radius:50%;
                    background:{{ $isCurrent?'#ff8300':'#cbd5e1' }};
                    {{ $isCurrent?'box-shadow:0 0 0 3px rgba(255,131,0,.2);margin-top:1px;':'margin-top:3px;' }}
                    flex-shrink:0;"></div>
                @if(!$loop->last)<div style="width:2px;flex:1;background:#f1f5f9;margin:4px 0;min-height:16px;"></div>@endif
            </div>
            <div style="flex:1;">
                @if($isCurrent)
                <div style="background:#fff7ed;border:1.5px solid #fed7aa;border-radius:10px;padding:10px 14px;">
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;">
                        <div>
                            <div style="font-weight:800;font-size:.85rem;color:#ff8300;">{{ ucwords(str_replace('_',' ',$h->new_status??'')) }}</div>
                            @if($h->notes)<div style="font-size:.75rem;color:#ea580c;margin-top:2px;">{{ $h->notes }}</div>@endif
                        </div>
                        <span style="background:#ff8300;color:#fff;font-size:.6rem;font-weight:700;padding:2px 8px;border-radius:20px;flex-shrink:0;margin-left:8px;">Current</span>
                    </div>
                    <div style="font-size:.68rem;color:#fb923c;margin-top:5px;"><i class="bi bi-clock me-1"></i>{{ \Carbon\Carbon::parse($h->created_at)->format('d M Y, H:i') }}</div>
                </div>
                @else
                <div>
                    <div style="font-weight:600;font-size:.8rem;color:#475569;">{{ ucwords(str_replace('_',' ',$h->new_status??'')) }}</div>
                    @if($h->notes)<div style="font-size:.72rem;color:#94a3b8;margin-top:1px;">{{ $h->notes }}</div>@endif
                    <div style="font-size:.68rem;color:#cbd5e1;margin-top:2px;">{{ \Carbon\Carbon::parse($h->created_at)->format('d M Y, H:i') }}</div>
                </div>
                @endif
            </div>
        </div>
        @empty
        <div style="text-align:center;padding:20px;color:#94a3b8;font-size:.83rem;">No history yet</div>
        @endforelse
        </div>
    </div>

</div>

{{-- Sidebar --}}
<div class="col-lg-4">
    <div class="card" style="border-radius:14px;overflow:hidden;">

        {{-- Customer --}}
        <div style="padding:14px 16px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;gap:12px;background:linear-gradient(135deg,#fff7ed,#fff);">
            <div style="width:42px;height:42px;border-radius:12px;background:linear-gradient(135deg,#ff8300,#ffb347);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <span style="font-weight:800;color:#fff;font-size:.9rem;">{{ strtoupper(substr($sea->customer->name ?? 'NA',0,2)) }}</span>
            </div>
            <div>
                <div style="font-weight:800;font-size:.9rem;color:#0f172a;">{{ $sea->customer->name ?? 'Deleted Customer' }}</div>
                <div style="font-size:.75rem;color:#94a3b8;"><i class="bi bi-phone me-1" style="color:#ff8300;"></i>{{ $sea->customer->mobile ?? '' }}</div>
            </div>
        </div>

        {{-- Sales Person --}}
        <div style="padding:8px 16px;border-bottom:1px solid #f8fafc;display:flex;justify-content:space-between;">
            <span style="font-size:.72rem;color:#94a3b8;">Sales Person</span>
            <span style="font-weight:600;font-size:.82rem;">{{ $sea->assignedTo?->name ?? '—' }}</span>
        </div>

        {{-- Sea Info --}}
        <div style="padding:6px 16px 2px;background:#fafafa;"><span style="font-size:.6rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:1px;"><i class="bi bi-water me-1" style="color:#0ea5e9;"></i>Sea Info</span></div>

        @foreach([
            ['Warehouse',    $sea->origin_city ?? '—'],
            ['Destination',  $sea->destination_city ?? '—'],
            ['Container #',  $sea->container_number ?? '—'],
            ['BL Number',    $sea->bl_number ?? '—'],
            ['Vessel',       $sea->vessel_name ?? '—'],
            ['ETA',          $sea->eta_date ? \Carbon\Carbon::parse($sea->eta_date)->format('d M Y') : '—'],
            ['CPLE #',       $sea->cple_tracking_number ?? '—'],
            ['Speedaf #',    $sea->speedaf_tracking_number ?? '—'],
        ] as [$l,$v])
        <div style="padding:8px 16px;border-bottom:1px solid #f8fafc;display:flex;justify-content:space-between;">
            <span style="font-size:.72rem;color:#94a3b8;">{{ $l }}</span>
            <span style="font-weight:600;font-size:.82rem;color:#0f172a;text-align:right;max-width:60%;">{{ $v }}</span>
        </div>
        @endforeach

        @if($sea->packing_list_path)
        <div style="padding:8px 16px;border-bottom:1px solid #f8fafc;display:flex;justify-content:space-between;align-items:center;">
            <span style="font-size:.72rem;color:#94a3b8;">Packing List</span>
            <a href="{{ asset('storage/'.$sea->packing_list_path) }}" target="_blank" class="btn btn-sm" style="background:#0ea5e9;color:#fff;font-size:.7rem;padding:3px 10px;">
                <i class="bi bi-download me-1"></i>Download
            </a>
        </div>
        @endif

        {{-- Financials --}}
        <div style="padding:6px 16px 2px;background:#fafafa;"><span style="font-size:.6rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:1px;"><i class="bi bi-cash-coin me-1" style="color:#ff8300;"></i>Financials</span></div>

        @foreach([
            ['Total CBM',   number_format($sea->total_cbm??0,2).' CBM'],
            ['Rate/CBM',    'PKR '.number_format($sea->rate_per_cbm??0)],
            ['Freight',     'PKR '.number_format($sea->freight_amount??0)],
        ] as [$l,$v])
        <div style="padding:8px 16px;border-bottom:1px solid #f8fafc;display:flex;justify-content:space-between;">
            <span style="font-size:.72rem;color:#94a3b8;">{{ $l }}</span>
            <span style="font-weight:600;font-size:.82rem;">{{ $v }}</span>
        </div>
        @endforeach

        <div style="padding:12px 16px;background:#fff7ed;border-top:2px solid #fed7aa;display:flex;justify-content:space-between;align-items:center;">
            <span style="font-weight:700;font-size:.88rem;">Total</span>
            <span style="font-weight:800;font-size:1.1rem;color:#ff8300;">PKR {{ number_format($sea->total_amount??0) }}</span>
        </div>

    </div>
</div>
</div>

{{-- Booking / Inbound Modal --}}
<div class="modal fade" id="seaShowBookingModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-xl" style="max-width:980px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header border-0 px-4 pt-4 pb-2" style="background:#fff7ed;border-radius:16px 16px 0 0;">
                <div>
                    <h6 class="modal-title fw-700 mb-0">Shipment Inbound — Enter Details</h6>
                    <div style="font-size:.75rem;color:#64748b;">Per tracking / item details</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4 py-3">

                @if(($sea->charge_unit ?? 'kg') === 'all_in')
                <div class="alert" style="background:#eff6ff;border:1px solid #bfdbfe;color:#1d4ed8;border-radius:10px;padding:10px 14px;font-size:.8rem;margin-bottom:14px;">
                    <i class="bi bi-info-circle-fill me-1"></i>
                    This order is priced <strong>All In (flat rate)</strong> — PKR {{ number_format($sea->charge_rate ?? 0, 2) }} total. Weight entered below is for record only — it will <strong>not</strong> be multiplied into the total.
                </div>
                @endif

                {{-- Per item table --}}
                <div class="table-responsive mb-3">
                    <table class="table mb-0" style="font-size:.83rem;">
                        <thead style="background:#f8fafc;">
                            <tr>
                                <th style="padding:10px 12px;font-size:.75rem;color:#0f172a;font-weight:700;">Item / CN Tracking</th>
                                <th style="padding:10px 12px;font-size:.75rem;color:#0f172a;font-weight:700;width:110px;">Weight (kg)</th>
                                <th style="padding:10px 12px;font-size:.75rem;color:#0f172a;font-weight:700;width:120px;">Sell/kg (PKR)</th>
                                <th style="padding:10px 12px;font-size:.75rem;color:#0f172a;font-weight:700;width:120px;">Cost/kg (PKR)</th>
                                <th style="padding:10px 12px;font-size:.75rem;color:#0f172a;font-weight:700;width:110px;">Freight (PKR)</th>
                                <th style="padding:10px 12px;font-size:.75rem;color:#0f172a;font-weight:700;width:85px;">Profit</th>
                            </tr>
                        </thead>
                        <tbody id="seaInboundTable"></tbody>
                        <tfoot style="background:#f0fdf4;border-top:2px solid #bbf7d0;">
                            <tr>
                                <td class="fw-700" style="padding:10px 12px;">TOTAL</td>
                                <td class="fw-700" id="seaTotalWeight" style="padding:10px 12px;color:#ff8300;">0 kg</td>
                                <td></td><td></td>
                                <td class="fw-700" id="seaTotalFreight" style="padding:10px 12px;color:#ff8300;">PKR 0</td>
                                <td class="fw-700" id="seaTotalProfit" style="padding:10px 12px;color:#10b981;">PKR 0</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label fw-600" style="font-size:.78rem;">Total CBM *</label>
                        <input type="number" id="ss_cbm" class="form-control" placeholder="0.00" step="0.01">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-600" style="font-size:.78rem;">Total Cartons</label>
                        <input type="number" id="ss_cartons" class="form-control" placeholder="0">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-600" style="font-size:.78rem;">Grand Total (PKR)</label>
                        <input type="number" id="ss_grand" class="form-control" readonly style="background:#f0fdf4;font-weight:700;color:#10b981;">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-600" style="font-size:.78rem;">Inbound Date</label>
                        <input type="date" id="ss_inbound" class="form-control" value="{{ now()->format('Y-m-d') }}">
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-crm btn-sm fw-600" onclick="confirmSeaBooking()">
                    <i class="bi bi-check-circle me-1"></i>Mark Inbound
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Payment Modal --}}
<div class="modal fade" id="seaShowPayModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:380px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header border-0 px-4 pt-4 pb-2" style="background:rgba(245,158,11,.05);border-radius:16px 16px 0 0;">
                <h6 class="modal-title fw-700">Payment Collected</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4 py-3">
                <textarea id="ss_pay_notes" class="form-control" rows="2" placeholder="Payment notes..."></textarea>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-warning btn-sm fw-600" onclick="confirmSeaPay()"><i class="bi bi-cash-coin me-1"></i>Confirm</button>
            </div>
        </div>
    </div>
</div>

{{-- Last Mile: courier delivery vs customer self-pickup from warehouse --}}
<div class="modal fade" id="seaShowDeliveryModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:420px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header border-0 px-4 pt-4 pb-2" style="background:rgba(139,92,246,.05);border-radius:16px 16px 0 0;">
                <h6 class="modal-title fw-700">How is this shipment being delivered?</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4 py-3">

                <button class="btn btn-outline-secondary w-100 mb-3 text-start d-flex align-items-center gap-2" style="border-radius:10px;padding:12px 14px;" onclick="confirmSeaCourier()">
                    <i class="bi bi-truck" style="font-size:1.2rem;color:#8b5cf6;"></i>
                    <div>
                        <div class="fw-700" style="font-size:.85rem;">Send via Courier</div>
                        <div style="font-size:.72rem;color:#94a3b8;">Moves to Last Mile — a courier company will deliver it</div>
                    </div>
                </button>

                <hr class="my-2">
                <div class="fw-700 mb-2" style="font-size:.82rem;"><i class="bi bi-person-check me-1" style="color:#10b981;"></i>Customer Self-Pickup</div>
                <div style="font-size:.72rem;color:#94a3b8;margin-bottom:10px;">Customer received it themselves from the warehouse — this marks the shipment Delivered directly.</div>
                <input type="text" id="ss_received_name" class="form-control form-control-sm mb-2" placeholder="Receiver's full name">
                <input type="text" id="ss_received_number" class="form-control form-control-sm mb-2" placeholder="Receiver's phone number">
                <label style="font-size:.72rem;color:#94a3b8;display:block;margin-bottom:2px;">Delivery Date</label>
                <input type="date" id="ss_delivery_date" class="form-control form-control-sm mb-3" value="{{ now()->format('Y-m-d') }}">
                <button class="btn btn-success btn-sm w-100 fw-600" onclick="confirmSeaSelfReceive()"><i class="bi bi-check2-circle me-1"></i>Mark as Delivered (Self-Received)</button>
            </div>
        </div>
    </div>
</div>

{{-- Confirm final delivery (courier already delivered it) --}}
<div class="modal fade" id="seaShowDeliveredModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:380px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header border-0 px-4 pt-4 pb-2" style="background:rgba(16,185,129,.05);border-radius:16px 16px 0 0;">
                <h6 class="modal-title fw-700">Confirm Delivery</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4 py-3">
                <input type="text" id="sd_received_name" class="form-control form-control-sm mb-2" placeholder="Receiver's full name">
                <label style="font-size:.72rem;color:#94a3b8;display:block;margin-bottom:2px;">Delivery Date</label>
                <input type="date" id="sd_delivery_date" class="form-control form-control-sm" value="{{ now()->format('Y-m-d') }}">
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-success btn-sm fw-600" onclick="confirmSeaDelivered()"><i class="bi bi-check2-circle me-1"></i>Mark as Delivered</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
const seaId = {{ $sea->id }};
// "All In" orders are priced as a single flat total, not per-kg — the
// booking/inbound calc below must never multiply this rate by weight.
const seaChargeUnit = {{ json_encode($sea->charge_unit ?? 'kg') }};
const seaFlatSell = {{ floatval($sea->charge_rate ?? 0) }};
const seaFlatCost = {{ floatval($sea->cost_rate ?? 0) }};

function undoSeaStatus() {
    if (!confirm('Status revert karein?')) return;
    const btn = document.getElementById('seaUndoBtn');
    if (btn) { btn.disabled=true; btn.innerHTML='<span class="spinner-border spinner-border-sm"></span>'; }
    $.ajax({
        url: '/sea/'+seaId+'/undo', method: 'PATCH',
        success: function(res) {
            if (res.success) location.reload();
            else { alert(res.error||'Failed!'); if(btn) btn.disabled=false; }
        },
        error: function() { alert('Cannot undo!'); if(btn) btn.disabled=false; }
    });
}

function undoSeaStatus() {
    if (!confirm('Status revert karein?')) return;
    const btn = document.getElementById('seaUndoBtn');
    if (btn) { btn.disabled=true; btn.innerHTML='<span class="spinner-border spinner-border-sm"></span>'; }
    $.ajax({
        url: '/sea/'+seaId+'/undo', method: 'PATCH',
        success: function(res) {
            if (res.success) location.reload();
            else { alert(res.error||'Failed!'); if(btn) btn.disabled=false; }
        },
        error: function() { alert('Cannot undo!'); if(btn) btn.disabled=false; }
    });
}

function triggerSeaNext(nextStatus) {
    if (nextStatus === 'booking_confirmed') {
        buildSeaInboundTable();
        new bootstrap.Modal(document.getElementById('seaShowBookingModal')).show();
    } else if (nextStatus === 'payment_received') {
        new bootstrap.Modal(document.getElementById('seaShowPayModal')).show();
    } else if (nextStatus === 'last_mile') {
        new bootstrap.Modal(document.getElementById('seaShowDeliveryModal')).show();
    } else if (nextStatus === 'delivered') {
        new bootstrap.Modal(document.getElementById('seaShowDeliveredModal')).show();
    } else {
        const btn = document.getElementById('seaShowNextBtn');
        if (btn) { btn.disabled=true; btn.innerHTML='<span class="spinner-border spinner-border-sm me-1"></span>Updating...'; }
        doSeaUpdate(nextStatus, {});
    }
}

function confirmSeaCourier() {
    bootstrap.Modal.getInstance(document.getElementById('seaShowDeliveryModal'))?.hide();
    const btn = document.getElementById('seaShowNextBtn');
    if (btn) { btn.disabled=true; btn.innerHTML='<span class="spinner-border spinner-border-sm me-1"></span>Updating...'; }
    doSeaUpdate('last_mile', { delivery_method: 'courier' });
}

function confirmSeaSelfReceive() {
    const name = document.getElementById('ss_received_name').value.trim();
    const number = document.getElementById('ss_received_number').value.trim();
    const date = document.getElementById('ss_delivery_date').value;
    if (!name) { alert('Receiver ka naam likhna zaroori hai!'); return; }
    if (!number) { alert('Receiver ka phone number likhna zaroori hai!'); return; }
    if (!date) { alert('Delivery ki date likhna zaroori hai!'); return; }
    bootstrap.Modal.getInstance(document.getElementById('seaShowDeliveryModal'))?.hide();
    const btn = document.getElementById('seaShowNextBtn');
    if (btn) { btn.disabled=true; btn.innerHTML='<span class="spinner-border spinner-border-sm me-1"></span>Updating...'; }
    // Note: backend converts this straight to 'delivered' status when delivery_method=self
    doSeaUpdate('last_mile', { delivery_method: 'self', received_name: name, received_number: number, delivery_date: date });
}

function confirmSeaDelivered() {
    const name = document.getElementById('sd_received_name').value.trim();
    const date = document.getElementById('sd_delivery_date').value;
    if (!name) { alert('Receiver ka naam likhna zaroori hai!'); return; }
    if (!date) { alert('Delivery ki date likhna zaroori hai!'); return; }
    bootstrap.Modal.getInstance(document.getElementById('seaShowDeliveredModal'))?.hide();
    const btn = document.getElementById('seaShowNextBtn');
    if (btn) { btn.disabled=true; btn.innerHTML='<span class="spinner-border spinner-border-sm me-1"></span>Updating...'; }
    doSeaUpdate('delivered', { received_name: name, delivery_date: date });
}



function buildSeaInboundTable() {
    const tbody = document.getElementById('seaInboundTable');
    tbody.innerHTML = '';
    const items = @json($sea->items->map(fn($it) => ['name'=>$it->product_name,'cn'=>$it->china_tracking_number??'']));
    items.forEach((item, idx) => {
        tbody.innerHTML += `<tr>
            <td style="padding:8px 12px;font-size:.82rem;">
                <div style="font-weight:600;">${item.name}</div>
                ${item.cn ? `<code style="font-size:.72rem;background:#f1f5f9;padding:1px 5px;border-radius:3px;">${item.cn}</code>` : ''}
            </td>
            <td style="padding:8px 12px;"><input type="number" class="form-control form-control-sm sea-weight" placeholder="0.00" step="0.01" style="height:34px;" oninput="calcSeaTotals()"></td>
            <td style="padding:8px 12px;"><input type="number" class="form-control form-control-sm sea-sell" placeholder="0" style="height:34px;" oninput="calcSeaTotals()"></td>
            <td style="padding:8px 12px;"><input type="number" class="form-control form-control-sm sea-cost" placeholder="0" style="height:34px;" oninput="calcSeaTotals()"></td>
            <td style="padding:8px 12px;"><input type="number" class="form-control form-control-sm sea-freight" readonly style="height:34px;background:#f0fdf4;color:#10b981;font-weight:600;"></td>
            <td style="padding:8px 12px;"><div class="sea-profit fw-700" style="font-size:.82rem;color:#10b981;padding-top:6px;">—</div></td>
        </tr>`;
    });
}

function calcSeaTotals() {
    let tw=0, tf=0, tp=0;
    document.querySelectorAll('.sea-weight').forEach((el,i) => {
        const w = parseFloat(el.value)||0;
        const s = parseFloat(document.querySelectorAll('.sea-sell')[i]?.value)||0;
        const co= parseFloat(document.querySelectorAll('.sea-cost')[i]?.value)||0;
        const f = seaChargeUnit === 'all_in' ? 0 : w*s;
        const pr = seaChargeUnit === 'all_in' ? 0 : (s-co)*w;
        const fe=document.querySelectorAll('.sea-freight')[i];
        const pe=document.querySelectorAll('.sea-profit')[i];
        if(fe) fe.value=f.toFixed(2);
        if(pe){ pe.textContent='PKR '+Math.abs(pr).toFixed(0); pe.style.color=pr>=0?'#10b981':'#ef4444'; }
        tw+=w; tf+=f; tp+=pr;
    });
    if (seaChargeUnit === 'all_in') {
        // Flat rate — total is the order's fixed sell/cost, never weight × rate.
        tf = seaFlatSell;
        tp = seaFlatSell - seaFlatCost;
    }
    document.getElementById('seaTotalWeight').textContent  = tw.toFixed(2)+' kg';
    document.getElementById('seaTotalFreight').textContent = 'PKR '+tf.toLocaleString();
    document.getElementById('seaTotalProfit').textContent  = 'PKR '+Math.abs(tp).toFixed(0);
    document.getElementById('seaTotalProfit').style.color  = tp>=0?'#10b981':'#ef4444';
    document.getElementById('ss_grand').value = tf.toFixed(2);
}

function confirmSeaBooking() {
    const cbm = document.getElementById('ss_cbm').value;
    if (!cbm||cbm<=0) { alert('Please enter Total CBM!'); return; }

    let tw=0, tf=0, tp=0, tl=0, avgS=0, avgC=0, cnt=0;
    document.querySelectorAll('.sea-weight').forEach((el,i) => {
        const w=parseFloat(el.value)||0;
        const s=parseFloat(document.querySelectorAll('.sea-sell')[i]?.value)||0;
        const co=parseFloat(document.querySelectorAll('.sea-cost')[i]?.value)||0;
        const f = seaChargeUnit === 'all_in' ? 0 : w*s; // weight × rate per kg — skipped for flat "All In" orders
        const pr = seaChargeUnit === 'all_in' ? 0 : (s-co)*w;
        tw+=w; tf+=f;
        if(pr>=0) tp+=pr; else tl+=Math.abs(pr);
        if(s>0){avgS+=s;cnt++;}
        avgC+=co;
    });

    let rate = cnt>0?avgS/cnt:0;
    let cost = cnt>0?avgC/cnt:0;

    if (seaChargeUnit === 'all_in') {
        // Flat "All In" rate — one total price for the whole order, so the
        // freight/total must be the saved charge_rate, never weight × rate.
        tf = seaFlatSell;
        const net = seaFlatSell - seaFlatCost;
        tp = net >= 0 ? net : 0;
        tl = net < 0 ? Math.abs(net) : 0;
        rate = 0;
        cost = 0;
    }

    bootstrap.Modal.getInstance(document.getElementById('seaShowBookingModal'))?.hide();
    doSeaUpdate('booking_confirmed', {
        total_cbm:          cbm,
        total_weight_kg:    tw.toFixed(2),
        rate_per_cbm:       rate.toFixed(2),
        rate_per_kg:        rate.toFixed(2),
        selling_price_per_kg: rate.toFixed(2),
        cost_price_per_kg:  cost.toFixed(2),
        freight_amount:     tf.toFixed(2),
        total_amount:       tf.toFixed(2),
        profit_amount:      tp.toFixed(2),
        loss_amount:        tl.toFixed(2),
        inbound_date:       document.getElementById('ss_inbound').value,
        notes: 'Inbound. CBM:'+cbm+' | Weight:'+tw.toFixed(2)+'kg | Cartons:'+document.getElementById('ss_cartons').value+' | Freight:PKR '+tf.toFixed(0),
    });
}

function confirmSeaPay() {
    bootstrap.Modal.getInstance(document.getElementById('seaShowPayModal'))?.hide();
    doSeaUpdate('payment_received', { notes: document.getElementById('ss_pay_notes').value });
}

function doSeaUpdate(status, extra) {
    $.ajax({
        url: '/sea/'+seaId+'/status', method: 'PATCH',
        data: Object.assign({ status: status }, extra),
        success: function(res) {
            if (res.success) location.reload();
            else alert(res.error||'Failed!');
        },
        error: function(xhr) { alert(xhr.responseJSON?.error||'Failed!'); }
    });
}
</script>
@endpush

@endsection
