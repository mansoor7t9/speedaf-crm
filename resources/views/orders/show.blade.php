@extends('layouts.app')
@section('title', $order->order_number)
@section('content')

<style>
.info-row { display:flex;justify-content:space-between;padding:9px 0;border-bottom:1px solid #f8fafc;font-size:.83rem; }
.info-row:last-child { border-bottom:none; }
.tl-dot { width:12px;height:12px;border-radius:50%;flex-shrink:0;margin-top:3px; }
.section-title {
    font-size:.65rem;font-weight:700;color:#94a3b8;
    text-transform:uppercase;letter-spacing:1px;
    padding:12px 20px 8px;border-bottom:1px solid #f8fafc;
    display:flex;align-items:center;gap:6px;
}
.section-title i { color:#ff8300; }
</style>

{{-- Header --}}
<div class="page-header">
    <div>
        <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
            <h1 class="page-title mb-0">{{ $order->order_number }}</h1>
            @php
$statusLabelShort = ['pending'=>'Book Parcel','shipment_inbound'=>'Inbound','clearance_in_process'=>'CN Customs','delivery_to_airport'=>'Awaiting Flight','flight_departed'=>'Departed','flight_arrived'=>'Arrived','customs'=>'PK Customs','khi_warehouse'=>'KHI WH'];
            $sColors=['pending'=>'#94a3b8','shipment_inbound'=>'#ff8300','clearance_in_process'=>'#0ea5e9','delivery_to_airport'=>'#8b5cf6','flight_departed'=>'#6366f1','flight_arrived'=>'#0891b2','customs'=>'#f59e0b','khi_warehouse'=>'#10b981','payment_received'=>'#f59e0b','departed_for_tcs'=>'#8b5cf6','delivered'=>'#10b981','cancelled'=>'#ef4444'];
            $sc = $sColors[$order->status] ?? '#94a3b8';
            @endphp
            <span style="background:{{ $sc }};color:#fff;padding:4px 12px;border-radius:6px;font-size:.78rem;font-weight:700;">{{ $order->status_label }}</span>
            <span style="background:{{ $order->shipment_type==='air'?'rgba(255,131,0,.1)':'rgba(14,165,233,.1)' }};color:{{ $order->shipment_type==='air'?'#ff8300':'#0ea5e9' }};padding:4px 10px;border-radius:6px;font-size:.75rem;font-weight:700;">
                <i class="bi bi-{{ $order->shipment_type==='air'?'airplane':'water' }} me-1"></i>{{ strtoupper($order->shipment_type) }}
            </span>
            @if($order->self_received ?? false)<span style="background:rgba(139,92,246,.1);color:#8b5cf6;padding:4px 10px;border-radius:6px;font-size:.75rem;font-weight:700;"><i class="bi bi-person-check-fill me-1"></i>Self Pickup</span>@endif
            @if($order->payment_received)
            <span style="background:rgba(16,185,129,.1);color:#10b981;padding:4px 10px;border-radius:6px;font-size:.75rem;font-weight:700;"><i class="bi bi-check-circle-fill me-1"></i>Paid</span>
            @endif
        </div>
        <p class="page-subtitle">{{ ($order->customer?->name ?? 'Client pending') }} &nbsp;·&nbsp; {{ $order->created_at->format('d M Y') }}</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        @if($order->invoice_id)
        <a href="{{ route('invoices.show', $order->invoice_id) }}" class="btn btn-outline-success btn-sm"><i class="bi bi-receipt me-1"></i>Invoice</a>
        @endif
        @if($order->next_status && $order->status !== 'delivered' && $order->status !== 'cancelled')
        @php
            $nextBtnColors = ['payment_received'=>'#f59e0b','departed_for_tcs'=>'#8b5cf6','delivered'=>'#10b981','shipment_inbound'=>'#ff8300'];
            $nextBtnColor  = $nextBtnColors[$order->next_status] ?? '#ff8300';
            $canChange     = auth()->user()->isOperationsRole() || auth()->user()->isSuperAdmin() || ($order->next_status === 'shipment_inbound' && auth()->user()->isSales());
        @endphp
        @if($canChange)
        <button onclick="triggerNextFromShow('{{ $order->id }}','{{ $order->next_status }}')"
                id="showNextBtn"
                style="background:{{ $nextBtnColor }};color:#fff;border:none;padding:6px 16px;border-radius:8px;font-weight:700;font-size:.82rem;cursor:pointer;box-shadow:0 2px 8px {{ $nextBtnColor }}40;display:flex;align-items:center;gap:6px;">
            <i class="bi bi-arrow-right-circle-fill"></i>{{ $order->next_status_label }}
        </button>
        @endif
        @endif
        @if($order->status !== 'pending' && $order->history->count() > 0)
        @php $prevStatus = $order->history->first()?->old_status; @endphp
        @if($prevStatus)
        <button onclick="undoStatus()" id="undoBtn"
                style="background:#fff;color:#64748b;border:1.5px solid #e2e8f0;padding:5px 14px;border-radius:8px;font-size:.78rem;font-weight:600;cursor:pointer;display:flex;align-items:center;gap:5px;"
                title="Revert to: {{ ucwords(str_replace('_',' ',$prevStatus)) }}">
            <i class="bi bi-arrow-counterclockwise"></i> Undo
            <span style="font-size:.68rem;color:#94a3b8;">({{ ucwords(str_replace('_',' ',$prevStatus)) }})</span>
        </button>
        @endif
        @endif
        <a href="{{ route('orders.edit', $order) }}" class="btn btn-crm btn-sm"><i class="bi bi-pencil me-1"></i>Edit</a>
        <a href="{{ route('orders.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a>
    </div>
</div>

{{-- Pipeline --}}
<div class="card mb-4" style="border-radius:14px;overflow:hidden;">
    <div class="section-title"><i class="bi bi-geo-alt-fill"></i>Shipment Progress</div>
    <div style="padding:20px 20px 16px;">
    @php
    $steps=[['pending','Pending'],['shipment_inbound','Inbound'],['clearance_in_process','Clearance'],['delivery_to_airport','Airport'],['flight_departed','Departed'],['flight_arrived','Arrived'],['customs','Customs'],['khi_warehouse','KHI WH'],['payment_received','Payment'],['departed_for_tcs','TCS'],['delivered','Delivered']];
    $cur=$order->status_step;
    if (!empty($order->self_received)) {   // self pickup: no Last Mile step
        $steps = array_values(array_filter($steps, fn($x) => $x[0] !== 'departed_for_tcs'));
        if ($order->status === 'delivered') $cur = count($steps);
    }
    @endphp
    <div style="display:flex;overflow-x:auto;padding-bottom:8px;">
    @foreach($steps as $i=>[$k,$l])
    @php $done=$i+1<$cur; $active=$i+1===$cur; @endphp
    <div style="flex:1;min-width:72px;text-align:center;position:relative;">
        @if($i>0)<div style="position:absolute;top:14px;left:0;right:50%;height:3px;background:{{ $done?'#ff8300':'#f1f5f9' }};"></div>@endif
        @if($i<count($steps)-1)<div style="position:absolute;top:14px;left:50%;right:0;height:3px;background:{{ $done?'#ff8300':'#f1f5f9' }};"></div>@endif
        <div style="width:28px;height:28px;border-radius:50%;margin:0 auto 6px;display:flex;align-items:center;justify-content:center;position:relative;z-index:1;
            border:2.5px solid {{ $done?'#ff8300':($active?'#ff8300':'#e2e8f0') }};
            background:{{ $done?'#ff8300':($active?'#fff7ed':'#fff') }};
            {{ $active?'box-shadow:0 0 0 4px rgba(255,131,0,.15);':'' }}">
            @if($done)<i class="bi bi-check" style="color:#fff;font-size:.7rem;font-weight:900;"></i>
            @elseif($active)<div style="width:10px;height:10px;border-radius:50%;background:#ff8300;"></div>
            @else<div style="width:8px;height:8px;border-radius:50%;background:#e2e8f0;"></div>@endif
        </div>
        <div style="font-size:.6rem;font-weight:{{ $active?800:($done?600:400) }};color:{{ $active?'#ff8300':($done?'#334155':'#cbd5e1') }};">{{ $l }}</div>
    </div>
    @endforeach
    </div>
    </div>
</div>

<div class="row g-3">
<div class="col-lg-8">

    @if($order->shipment_type==='air')
    @include('orders._shipment_editor')
    <section class="freight-card">
        <div class="freight-head"><strong>Air shipments · PKR</strong>@include('orders._shipment_button')</div>
        @if($order->air_pricing)
        <div class="table-responsive mt-2">
        <table><thead><tr><th>Shipment</th><th>Gross kg</th><th>Billed kg</th><th>Sell/kg</th><th>Cost/kg</th><th>Bill</th><th>Cost</th><th>Profit</th></tr></thead>
        <tbody>
        @foreach($order->air_pricing['lines'] as $line)
            <tr><td>{{ $line['name'] }}</td>
            @foreach(['gross','kg','sell','cost','bill','expense','profit'] as $field)
                <td>{{ $order->pendingAirRates() && !in_array($field,['gross','kg'],true) ? 'Pending' : number_format($line[$field],2) }}</td>
            @endforeach
            </tr>
        @endforeach
        </tbody></table>
        </div>
        @if($order->pendingAirRates())<div class="freight-sub">Rates pending — set selling and cost rates from shipment editor.</div>@else
        <div class="freight-sub">Total freight PKR {{ number_format($order->air_pricing['bill'],2) }} · Cost {{ number_format($order->air_pricing['expense'],2) }} · Profit {{ number_format($order->air_pricing['profit'],2) }}</div>@endif
        @else
        <small>Current order uses a single rate.</small>
        @endif
    </section>
    @endif
    {{-- Items --}}
    <div class="card mb-3" style="border-radius:14px;overflow:hidden;">
        <div class="section-title"><i class="bi bi-box-seam-fill"></i>Items & Tracking</div>
        <div class="table-responsive">
            <table class="table mb-0" style="font-size:.82rem;">
                <thead>
                    <tr style="background:#fafafa;">
                        <th class="px-4 py-2">Product</th>
                        <th class="py-2">CN Tracking</th>
                        <th class="py-2">Speedaf #</th>
                        <th class="py-2">Qty</th>
                        <th class="py-2">Weight</th>
                        <th class="py-2">Rate</th>
                    </tr>
                </thead>
                <tbody>
                @foreach($order->items as $item)
                @php
                $spd = $item->speedaf_tracking_number ?? $order->speedaf_tracking_number;
                $wt  = $item->weight_kg > 0 ? $item->weight_kg : ($order->items->count()>0 && $order->total_weight_kg>0 ? round($order->total_weight_kg/$order->items->count(),3) : 0);
                $basis = $item->pricing_basis ?? 'kg';
                $rateVal = $basis === 'piece' ? ($item->rate_per_piece ?? 0) : ($item->rate_per_kg ?? 0);
                @endphp
                <tr>
                    <td class="px-4 py-2 fw-700">{{ $item->product_name }}</td>
                    <td class="py-2">
                        @if($item->china_tracking_number)
                        <code style="background:#f1f5f9;color:#334155;padding:2px 7px;border-radius:4px;font-size:.78rem;">{{ $item->china_tracking_number }}</code>
                        @else<span style="color:#cbd5e1;">—</span>@endif
                    </td>
                    <td class="py-2">
                        @if($spd)
                        <code style="background:#fff7ed;color:#ff8300;padding:2px 7px;border-radius:4px;font-size:.78rem;">{{ $spd }}</code>
                        @else<span style="color:#cbd5e1;">—</span>@endif
                    </td>
                    <td class="py-2" style="color:#475569;font-size:.78rem;">{{ $item->quantity ?? 1 }}</td>
                    <td class="py-2 fw-700" style="color:#ff8300;">{{ $order->air_pricing ? 'See shipments' : ($wt>0 ? number_format($wt,2).' kg' : '—') }}</td>
                    <td class="py-2">
                        @if(!$order->air_pricing && $rateVal > 0)
                        <span style="font-weight:700;color:#0f172a;">PKR {{ number_format($rateVal) }}</span>
                        <span style="font-size:.68rem;font-weight:700;padding:1px 6px;border-radius:4px;background:{{ $basis==='piece'?'rgba(139,92,246,.1)':'rgba(14,165,233,.1)' }};color:{{ $basis==='piece'?'#8b5cf6':'#0ea5e9' }};margin-left:4px;">{{ $basis==='piece'?'Per Piece':'Per KG' }}</span>
                        @else<span style="color:#cbd5e1;">—</span>@endif
                    </td>
                </tr>
                @endforeach
                </tbody>
                @if($order->total_weight_kg>0)
                <tfoot style="background:#fff7ed;">
                    <tr>
                        <td class="px-4 py-2 fw-700" colspan="4">Total Weight</td>
                        <td class="py-2 fw-700" style="color:#ff8300;">{{ number_format($order->total_weight_kg,2) }} kg</td>
                        <td class="py-2"></td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>

    @if(auth()->user()->isAdmin())
    {{-- Admin: fix a wrong status (any direction) + what Speedaf actually sent --}}
    <div class="card mb-3" style="border-radius:14px;overflow:hidden;">
        <div class="section-title"><i class="bi bi-sliders"></i>Admin: Status badlo</div>
        <div style="padding:14px 20px;">
            <form method="POST" action="{{ route('orders.force-status', $order) }}" class="d-flex flex-wrap gap-2 align-items-center"
                  onsubmit="return confirm('Status badal dein? Ye timeline mein darj hoga.');">
                @csrf
                <select name="status" class="form-select form-select-sm" style="max-width:240px;">
                    @foreach(['pending','shipment_inbound','clearance_in_process','delivery_to_airport','flight_departed','flight_arrived','customs','khi_warehouse','payment_received','departed_for_tcs','delivered','cancelled'] as $st)
                        <option value="{{ $st }}" @selected($order->status === $st)>{{ ucwords(str_replace('_', ' ', $st)) }}</option>
                    @endforeach
                </select>
                <button class="btn btn-crm btn-sm">Status set karo</button>
                <span class="text-muted" style="font-size:.72rem;">Peeche bhi ja sakta hai. Sirf admin ko dikhta hai.</span>
            </form>
            @php $spScans = json_decode((string) ($order->speedaf_events ?? ''), true) ?: []; @endphp
            @if($spScans)
                <div class="mt-3" style="font-size:.74rem;font-weight:700;color:#475569;">Speedaf ke asli scans (CRM ne kya samjha)</div>
                <div class="table-responsive"><table class="table table-sm mb-0" style="font-size:.72rem;">
                    <thead><tr><th>Time</th><th>Code</th><th>Naam</th><th>Message</th><th>CRM status</th><th>Jagah</th></tr></thead>
                    <tbody>
                    @php $resolved = app(\App\Services\SpeedafStatusUpdater::class)->resolveEvents($spScans, config('speedaf.air_action_map'), $order->shipment_type === 'air'); @endphp
                    @foreach(array_reverse($resolved) as [$e, $st])
                        <tr>
                            <td>{{ $e['time'] ?? '' }}</td><td>{{ $e['action'] ?? '' }}</td><td>{{ $e['actionName'] ?? '' }}</td>
                            <td>{{ $e['message'] ?? '' }}</td>
                            <td>{{ $st ? ucwords(str_replace('_', ' ', $st)) : '—' }}</td>
                            <td class="text-muted">{{ collect((array) ($e['raw'] ?? []))->filter(fn ($v, $k) => is_scalar($v) && preg_match('/loc|city|country|org|site|station|area|place|addr/i', (string) $k))->implode(' · ') }}</td>
                        </tr>
                    @endforeach
                    </tbody></table></div>
            @endif
        </div>
    </div>
    @endif

    {{-- Timeline --}}
    <div class="card" style="border-radius:14px;overflow:hidden;">
        <div class="section-title"><i class="bi bi-clock-history"></i>Shipment Timeline</div>
        <div style="padding:16px 20px;">
        @forelse($order->history as $h)
        @php $isCurrent = $loop->first; @endphp
        <div style="display:flex;gap:14px;{{ !$loop->last?'margin-bottom:16px;':'' }}">
            <div style="display:flex;flex-direction:column;align-items:center;flex-shrink:0;">
                <div style="width:{{ $isCurrent?'14px':'10px' }};height:{{ $isCurrent?'14px':'10px' }};border-radius:50%;
                    background:{{ $isCurrent?'#ff8300':($h->new_status==='delivered'?'#10b981':'#cbd5e1') }};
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
                    <div style="font-size:.68rem;color:#fb923c;margin-top:5px;"><i class="bi bi-clock me-1"></i>{{ \Carbon\Carbon::parse($h->created_at)->format('d M Y, H:i') }}{{ $h->changedBy ? ' · '.$h->changedBy->name : '' }}</div>
                </div>
                @else
                <div>
                    <div style="font-weight:600;font-size:.8rem;color:#475569;">{{ ucwords(str_replace('_',' ',$h->new_status??'')) }}</div>
                    @if($h->notes)<div style="font-size:.72rem;color:#94a3b8;margin-top:1px;">{{ $h->notes }}</div>@endif
                    @if($h->tracking_number)<code style="font-size:.72rem;background:#f1f5f9;color:#334155;padding:1px 6px;border-radius:3px;">{{ $h->tracking_number }}</code>@endif
                    <div style="font-size:.68rem;color:#cbd5e1;margin-top:2px;">{{ \Carbon\Carbon::parse($h->created_at)->format('d M Y, H:i') }}{{ $h->changedBy ? ' · '.$h->changedBy->name : '' }}</div>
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
                <span style="font-weight:800;color:#fff;font-size:.9rem;">{{ strtoupper(substr(($order->customer?->name ?? 'Client pending'),0,2)) }}</span>
            </div>
            <div style="flex:1;min-width:0;">
                <div style="font-weight:800;font-size:.9rem;color:#0f172a;">{{ ($order->customer?->name ?? 'Client pending') }}</div>
                <div style="font-size:.75rem;color:#94a3b8;margin-top:1px;">
                    <i class="bi bi-phone me-1" style="color:#ff8300;"></i>{{ $order->customer?->mobile }}
                    @if($order->customer?->city) &nbsp;·&nbsp; <i class="bi bi-geo-alt me-1" style="color:#ff8300;"></i>{{ $order->customer?->city }}@endif
                </div>
            </div>
        </div>

        {{-- Sales Person --}}
        <div style="padding:10px 16px;border-bottom:1px solid #f8fafc;display:flex;align-items:center;justify-content:space-between;">
            <span style="font-size:.72rem;color:#94a3b8;font-weight:600;text-transform:uppercase;letter-spacing:.3px;">Sales Person</span>
            <span style="font-weight:700;font-size:.82rem;color:#0f172a;">{{ $order->assignedTo?->name ?? '—' }}</span>
        </div>

        {{-- Separator --}}
        <div style="padding:6px 16px 2px;background:#fafafa;">
            <span style="font-size:.6rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:1px;"><i class="bi bi-upc-scan me-1" style="color:#ff8300;"></i>Tracking</span>
        </div>

        @if($order->cple_tracking_number)
        <div style="padding:8px 16px;border-bottom:1px solid #f8fafc;display:flex;justify-content:space-between;align-items:center;">
            <span style="font-size:.72rem;color:#94a3b8;">CPLE #</span>
            <code style="font-size:.78rem;background:#eef2ff;color:#4338ca;padding:2px 8px;border-radius:4px;font-weight:700;">{{ $order->cple_tracking_number }}</code>
        </div>
        @endif

        @if($order->speedaf_tracking_number)
        <div style="padding:8px 16px;border-bottom:1px solid #f8fafc;display:flex;justify-content:space-between;align-items:center;">
            <span style="font-size:.72rem;color:#94a3b8;">Speedaf #</span>
            <code style="font-size:.78rem;background:#fff7ed;color:#ff8300;padding:2px 8px;border-radius:4px;font-weight:700;">{{ $order->speedaf_tracking_number }}</code>
        </div>
        @endif

        @if($order->shipment_type === 'air')
        <div style="padding:8px 16px;border-bottom:1px solid #f8fafc;">
            <div style="font-size:.72rem;color:#94a3b8;margin-bottom:4px;">Speedaf cartons @if($cartons->count() > 1)<b style="color:#0f172a;">({{ $cartons->count() }})</b>@endif</div>
            @if($cartons->count() > 1)
            <div style="max-height:170px;overflow:auto;border:1px solid #f1f5f9;border-radius:8px;margin-bottom:6px;">
                @foreach($cartons as $i => $c)
                <div style="display:flex;justify-content:space-between;gap:8px;padding:4px 8px;font-size:.72rem;border-bottom:1px solid #f8fafc;">
                    <span><b>{{ $i + 1 }}.</b> <code>{{ $c->speedaf_tracking_number }}</code></span>
                    <span style="color:#64748b;text-align:right;">{{ $c->status ? ($statusLabelShort[$c->status] ?? str_replace('_',' ', $c->status)) : '—' }}@if($c->last_event) <span title="{{ $c->last_event }}" style="color:#94a3b8;">· {{ \Illuminate\Support\Str::limit($c->last_event, 28) }}</span>@endif</span>
                </div>
                @endforeach
            </div>
            @endif
            <form method="POST" action="{{ route('orders.cartons.save', $order) }}">
                @csrf
                <textarea name="numbers" rows="2" class="form-control" style="font-size:.74rem;" placeholder="Har carton ka Speedaf number alag line mein (10 ya 200 bhi chalte hain)">{{ $cartons->count() > 1 ? $cartons->pluck('speedaf_tracking_number')->implode("\n") : '' }}</textarea>
                <button class="btn btn-sm btn-outline-secondary mt-1" style="font-size:.72rem;">Cartons save karein</button>
            </form>
        </div>
        @endif

        @if($order->tcs_tracking_number)
        <div style="padding:8px 16px;border-bottom:1px solid #f8fafc;display:flex;justify-content:space-between;align-items:center;">
            <span style="font-size:.72rem;color:#94a3b8;">{{ $order->local_courier ?? 'Courier' }} #</span>
            <code style="font-size:.78rem;background:rgba(16,185,129,.08);color:#10b981;padding:2px 8px;border-radius:4px;font-weight:700;">{{ $order->tcs_tracking_number }}</code>
        </div>
        @endif

        @if($order->status === 'delivered' && $order->received_name)
        <div style="padding:8px 16px;border-bottom:1px solid #f8fafc;display:flex;justify-content:space-between;align-items:center;">
            <span style="font-size:.72rem;color:#94a3b8;">{{ $order->self_received ? 'Self Pickup by' : 'Received by' }}</span>
            <span style="font-weight:700;font-size:.82rem;color:#0f172a;text-align:right;">{{ $order->received_name }}@if($order->received_number)<br><span style="font-weight:500;color:#64748b;font-size:.74rem;">{{ $order->received_number }}</span>@endif</span>
        </div>
        @endif

        <div style="padding:8px 16px;border-bottom:1px solid #f8fafc;display:flex;justify-content:space-between;">
            <span style="font-size:.72rem;color:#94a3b8;">Inbound Date</span>
            <span style="font-weight:600;font-size:.82rem;color:#0f172a;">{{ $order->inbound_date?->format('d M Y') ?? $order->china_received_date?->format('d M Y') ?? '—' }}</span>
        </div>

        {{-- Separator --}}
        <div style="padding:6px 16px 2px;background:#fafafa;">
            <span style="font-size:.6rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:1px;"><i class="bi bi-cash-coin me-1" style="color:#ff8300;"></i>Financials</span>
        </div>

        @foreach([
            ['Weight',     number_format($order->total_weight_kg,2).' kg'],
            [$order->air_pricing?'Avg sell/kg':'Sell/kg',    'PKR '.number_format($order->selling_price_per_kg ?? $order->rate_per_kg,2)],
            [$order->air_pricing?'Avg cost/kg':'Cost/kg',    'PKR '.number_format($order->cost_price_per_kg ?? 0,2)],
            ['Freight',    'PKR '.number_format($order->freight_amount,2)],
            ['Extra',      'PKR '.number_format($order->additional_charges ?? 0,2)],
        ] as [$l,$v])
        <div style="padding:8px 16px;border-bottom:1px solid #f8fafc;display:flex;justify-content:space-between;">
            <span style="font-size:.72rem;color:#94a3b8;">{{ $l }}</span>
            <span style="font-weight:600;font-size:.82rem;color:#0f172a;">{{ $v }}</span>
        </div>
        @endforeach

        {{-- Total --}}
        <div style="padding:12px 16px;background:#fff7ed;border-top:2px solid #fed7aa;display:flex;justify-content:space-between;align-items:center;">
            <span style="font-weight:700;font-size:.88rem;">Total Amount</span>
            <span style="font-weight:800;font-size:1.1rem;color:#ff8300;">PKR {{ number_format($order->total_amount,2) }}</span>
        </div>

        {{-- Profit/Loss --}}
        @php $net = floatval($order->profit_amount??0) - floatval($order->loss_amount??0); @endphp
        @if($order->profit_amount > 0 || $order->loss_amount > 0)
        <div style="padding:10px 16px;background:{{ $net>=0?'rgba(16,185,129,.06)':'rgba(239,68,68,.06)' }};display:flex;justify-content:space-between;align-items:center;">
            <span style="font-size:.72rem;font-weight:700;color:{{ $net>=0?'#10b981':'#ef4444' }};text-transform:uppercase;letter-spacing:.5px;">{{ $net>=0?'Profit':'Loss' }}</span>
            <span style="font-weight:800;font-size:.95rem;color:{{ $net>=0?'#10b981':'#ef4444' }};">PKR {{ number_format(abs($net),2) }}</span>
        </div>
        @endif

    </div>

</div>
</div>


{{-- Inbound Modal --}}
<div class="modal fade" id="showInboundModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:480px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header border-0 px-4 pt-4 pb-2" style="background:rgba(255,131,0,.05);border-radius:16px 16px 0 0;">
                <h6 class="modal-title fw-700">Mark Shipment Inbound</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4 py-3">
                <div class="row g-3">
                    <div class="col-6">
                        <label class="form-label fw-600" style="font-size:.78rem;">Total Weight (kg) *</label>
                        <input type="number" id="si_weight" class="form-control" placeholder="0.00" step="0.01">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-600" style="font-size:.78rem;">Selling Price/kg *</label>
                        <input type="number" id="si_rate" class="form-control" placeholder="0">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-600" style="font-size:.78rem;">Cost Price/kg</label>
                        <input type="number" id="si_cost" class="form-control" placeholder="0">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-600" style="font-size:.78rem;">Extra Charges</label>
                        <input type="number" id="si_extra" class="form-control" placeholder="0" value="0">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-600" style="font-size:.78rem;">Speedaf Tracking *</label>
                        <div class="d-flex gap-2">
                            <input type="text" id="si_spd" class="form-control" placeholder="SPD-AIR-2026-0001">
                            <button type="button" onclick="autoSpdShow()" class="btn btn-primary px-3">Auto</button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-sm fw-600" style="background:#ff8300;color:#fff;" onclick="confirmShowInbound()">
                    <i class="bi bi-check-circle me-1"></i>Mark Inbound
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Payment Modal --}}
<div class="modal fade" id="showPayModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:380px;">
        <div class="modal-content" style="border-radius:16px;border:none;">
            <div class="modal-header border-0 px-4 pt-4 pb-2" style="background:rgba(245,158,11,.05);border-radius:16px 16px 0 0;">
                <h6 class="modal-title fw-700">Payment Collected</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4 py-3">
                <textarea id="si_pay_notes" class="form-control" rows="2" placeholder="Payment notes..."></textarea>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-warning btn-sm fw-600" onclick="confirmShowPayment()"><i class="bi bi-cash-coin me-1"></i>Confirm</button>
            </div>
        </div>
    </div>
</div>

{{-- Last Mile popup: TCS / Self Pickup --}}
@include('orders._lastmile_modal')

<div class="modal fade" id="showDeliveredModal" tabindex="-1">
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
                <button class="btn btn-success btn-sm fw-600" onclick="confirmShowDelivered()"><i class="bi bi-check2-circle me-1"></i>Mark as Delivered</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
const showOrderId   = {{ $order->id }};
const showShipType  = '{{ $order->shipment_type }}';

function triggerNextFromShow(orderId, nextStatus) {
    if (nextStatus === 'shipment_inbound') {
        @if($order->air_pricing)
        for(const [field,value] of Object.entries({weight:{{ $order->air_pricing['kg'] }},rate:{{ $order->air_pricing['sell'] }},cost:{{ $order->air_pricing['cost'] }},extra:{{ $order->shipmentExtras() }}})){
            const el=document.getElementById('si_'+field);
            el.value=value;el.readOnly=true;
        }
        @endif
        new bootstrap.Modal(document.getElementById('showInboundModal')).show();
    } else if (nextStatus === 'payment_received') {
        new bootstrap.Modal(document.getElementById('showPayModal')).show();
    } else if (nextStatus === 'departed_for_tcs') {
        LastMile.open(@js($order->order_number), (st, extra) => doShowUpdate(showOrderId, st, extra));
    } else if (nextStatus === 'delivered') {
        new bootstrap.Modal(document.getElementById('showDeliveredModal')).show();
    } else {
        const btn = document.getElementById('showNextBtn');
        if (btn) { btn.disabled=true; btn.innerHTML='<span class="spinner-border spinner-border-sm me-1"></span>Updating...'; }
        doShowUpdate(orderId, nextStatus, {});
    }
}

function confirmShowDelivered() {
    const name = document.getElementById('sd_received_name').value.trim();
    const date = document.getElementById('sd_delivery_date').value;
    if (!name) { alert('Receiver ka naam likhna zaroori hai!'); return; }
    if (!date) { alert('Delivery ki date likhna zaroori hai!'); return; }
    bootstrap.Modal.getInstance(document.getElementById('showDeliveredModal'))?.hide();
    const btn = document.getElementById('showNextBtn');
    if (btn) { btn.disabled=true; btn.innerHTML='<span class="spinner-border spinner-border-sm me-1"></span>Updating...'; }
    doShowUpdate(showOrderId, 'delivered', { received_name: name, delivery_date: date });
}

function autoSpdShow() {
    const prefix = showShipType === 'air' ? 'SPD-AIR' : 'SPD-SEA';
    document.getElementById('si_spd').value = prefix + '-' + new Date().getFullYear() + '-' + String(Math.floor(Math.random()*9000)+1000);
}

function confirmShowInbound() {
    const w = document.getElementById('si_weight').value;
    const r = document.getElementById('si_rate').value;
    const s = document.getElementById('si_spd').value.trim();
    if (!w || w<=0) { alert('Weight daalo!'); return; }
    if (!r || r<0) { alert('Rate daalo!'); return; }
    if (!s)         { alert('Speedaf tracking daalo!'); return; }
    const c = document.getElementById('si_cost').value || 0;
    const e = document.getElementById('si_extra').value || 0;
    const profit = (parseFloat(r)-parseFloat(c)) * parseFloat(w);
    bootstrap.Modal.getInstance(document.getElementById('showInboundModal'))?.hide();
    doShowUpdate(showOrderId, 'shipment_inbound', {
        total_weight_kg: w, rate_per_kg: r,
        selling_price_per_kg: r, cost_price_per_kg: c,
        additional_charges: e, speedaf_tracking_number: s,
        profit_amount: profit>0?profit.toFixed(2):0,
        loss_amount:   profit<0?Math.abs(profit).toFixed(2):0,
        inbound_date: new Date().toISOString().split('T')[0],
    });
}

function confirmShowPayment() {
    bootstrap.Modal.getInstance(document.getElementById('showPayModal'))?.hide();
    doShowUpdate(showOrderId, 'payment_received', { notes: document.getElementById('si_pay_notes').value });
}

function undoStatus() {
    if (!confirm('Status revert karein? Ye action undo nahi ho sakta!')) return;
    const btn = document.getElementById('undoBtn');
    if (btn) { btn.disabled=true; btn.innerHTML='<span class="spinner-border spinner-border-sm"></span>'; }
    $.ajax({
        url: '/orders/' + showOrderId + '/undo-status',
        method: 'PATCH',
        success: function(res) {
            if (res.success) { location.reload(); }
            else { alert(res.error || 'Failed!'); if(btn) btn.disabled=false; }
        },
        error: function(xhr) {
            alert(xhr.responseJSON?.error || 'Cannot undo!');
            if(btn) btn.disabled=false;
        }
    });
}

function doShowUpdate(id, status, extra) {
    $.ajax({
        url: '/orders/' + id + '/status',
        method: 'PATCH',
        data: Object.assign({ status: status }, extra),
        success: function(res) {
            if (res.success) { location.reload(); }
            else { alert(res.error || 'Failed!'); }
        },
        error: function(xhr) {
            alert(xhr.responseJSON?.error || 'Failed!');
        }
    });
}
</script>
@endpush
@endsection
