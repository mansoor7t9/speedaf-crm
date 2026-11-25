@extends('layouts.app')
@section('title','Tracking — '.$order->order_number)
@section('content')

<style>
.track-result-header {
    background: linear-gradient(135deg, #1e40af, #0ea5e9);
    border-radius: 16px;
    padding: 28px 32px;
    color: #fff;
    margin-bottom: 24px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 16px;
}
.status-steps {
    display: flex;
    align-items: center;
    overflow-x: auto;
    padding: 4px 0 8px;
    gap: 0;
}
.step-item {
    flex: 1;
    min-width: 72px;
    text-align: center;
    position: relative;
}
.step-circle {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    margin: 0 auto 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    z-index: 1;
    font-size: .75rem;
}
.step-line-left, .step-line-right {
    position: absolute;
    top: 15px;
    height: 3px;
    z-index: 0;
}
.step-line-left  { left: 0; right: 50%; }
.step-line-right { left: 50%; right: 0; }
.info-row {
    display: flex;
    justify-content: space-between;
    padding: 8px 0;
    border-bottom: 1px solid #f8fafc;
    font-size: .83rem;
}
.info-row:last-child { border-bottom: none; }
.tl-dot {
    width: 12px;
    height: 12px;
    border-radius: 50%;
    flex-shrink: 0;
    margin-top: 4px;
}
</style>

{{-- Search bar --}}
<div class="card mb-4" style="border:1px solid #f1f5f9;border-radius:14px;">
    <div class="card-body py-3 px-4">
        <form action="{{ route('tracking.search') }}" method="GET" class="d-flex gap-2">
            <div class="input-group">
                <span class="input-group-text border-end-0 bg-white"><i class="bi bi-search" style="color:#94a3b8;"></i></span>
                <input type="text" name="q" class="form-control border-start-0" value="{{ $q }}" placeholder="Search again...">
            </div>
            <button type="submit" class="btn btn-crm px-4">Track</button>
            <a href="{{ route('tracking.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
        </form>
    </div>
</div>

{{-- Result Header --}}
<div class="track-result-header">
    <div>
        <div style="font-size:.72rem;opacity:.7;text-transform:uppercase;letter-spacing:1.5px;margin-bottom:4px;">Shipment Found</div>
        <div style="font-size:1.5rem;font-weight:800;">{{ $order->order_number }}</div>
        <div style="font-size:.85rem;opacity:.85;margin-top:4px;">{{ $order->customer->name }} &nbsp;·&nbsp; {{ $order->created_at->format('d M Y') }}</div>
    </div>
    <div class="text-end">
        <div style="font-size:.72rem;opacity:.7;margin-bottom:4px;">Current Status</div>
        <span class="badge bg-white" style="color:#1e40af;font-size:.85rem;padding:6px 14px;">{{ $order->status_label }}</span>
        @if($order->payment_received)
        <div style="font-size:.75rem;margin-top:6px;opacity:.85;"><i class="bi bi-check-circle-fill me-1"></i>Payment Received</div>
        @endif
    </div>
</div>

{{-- Pipeline --}}
<div class="card mb-4" style="border:1px solid #f1f5f9;border-radius:16px;">
    <div class="card-body px-4 py-4">
        @php
        $steps = [
            ['pending','Pending'],
            ['shipment_inbound','Inbound'],
            ['clearance_in_process','Clearance'],
            ['delivery_to_airport','To Airport'],
            ['flight_departed','Departed'],
            ['flight_arrived','Arrived'],
            ['customs','Customs'],
            ['khi_warehouse','KHI WH'],
            ['payment_received','Payment'],
            ['departed_for_tcs','TCS'],
            ['delivered','Delivered'],
        ];
        $currentStep = $order->status_step;
        if (!empty($order->self_received)) {   // self pickup: no Last Mile step
            $steps = array_values(array_filter($steps, fn($x) => $x[0] !== 'departed_for_tcs'));
            if ($order->status === 'delivered') $currentStep = count($steps);
        }
        @endphp
        <div class="status-steps">
        @foreach($steps as $i => [$key,$label])
        @php
            $stepNum  = $i + 1;
            $done     = $stepNum < $currentStep;
            $active   = $stepNum === $currentStep;
        @endphp
        <div class="step-item">
            @if($i > 0)
            <div class="step-line-left" style="background:{{ $done ? '#2563eb' : '#e2e8f0' }};"></div>
            @endif
            @if($i < count($steps)-1)
            <div class="step-line-right" style="background:{{ $done ? '#2563eb' : '#e2e8f0' }};"></div>
            @endif
            <div class="step-circle" style="border:2px solid {{ $done ? '#2563eb' : ($active ? '#2563eb' : '#e2e8f0') }};background:{{ $done ? '#2563eb' : ($active ? '#eff6ff' : '#fff') }};">
                @if($done)
                <i class="bi bi-check-lg" style="color:#fff;font-weight:900;"></i>
                @elseif($active)
                <div style="width:10px;height:10px;border-radius:50%;background:#2563eb;"></div>
                @else
                <div style="width:8px;height:8px;border-radius:50%;background:#e2e8f0;"></div>
                @endif
            </div>
            <div style="font-size:.6rem;font-weight:{{ $active?700:500 }};color:{{ $active?'#2563eb':($done?'#334155':'#94a3b8') }};">{{ $label }}</div>
        </div>
        @endforeach
        </div>
    </div>
</div>

<div class="row g-4">
<div class="col-lg-8">

    {{-- Items --}}
    <div class="card mb-4" style="border:1px solid #f1f5f9;border-radius:16px;overflow:hidden;">
        <div class="card-header py-3 px-4" style="background:#f8fafc;">
            <h6 class="mb-0 fw-600"><i class="bi bi-box-seam me-2 text-primary"></i>Goods & Tracking Numbers</h6>
        </div>
        <div class="table-responsive">
            <table class="table mb-0" style="font-size:.82rem;">
                <thead>
                    <tr style="background:#f8fafc;">
                        <th class="px-4 py-3">Product</th>
                        <th class="py-3">CN Tracking</th>
                        <th class="py-3">Speedaf #</th>
                        <th class="py-3">Inbound Date</th>
                        <th class="py-3">Weight</th>
                    </tr>
                </thead>
                <tbody>
                @foreach($order->items as $item)
                @php
                    $spd  = $item->speedaf_tracking_number ?? $order->speedaf_tracking_number;
                    $wt   = $item->weight_kg > 0 ? $item->weight_kg : ($order->items->count() > 0 && $order->total_weight_kg > 0 ? round($order->total_weight_kg / $order->items->count(), 3) : 0);
                    $inDt = $order->inbound_date ?? $order->china_received_date;
                @endphp
                <tr>
                    <td class="px-4 py-3 fw-600">{{ $item->product_name }}</td>
                    <td class="py-3">
                        @if($item->china_tracking_number)
                        <code style="background:#f1f5f9;color:#334155;padding:2px 7px;border-radius:4px;font-size:.78rem;">{{ $item->china_tracking_number }}</code>
                        @else<span style="color:#cbd5e1;">—</span>@endif
                    </td>
                    <td class="py-3">
                        @if($spd)
                        <code style="background:#eff6ff;color:#2563eb;padding:2px 7px;border-radius:4px;font-size:.78rem;">{{ $spd }}</code>
                        @else<span style="color:#cbd5e1;">—</span>@endif
                    </td>
                    <td class="py-3" style="color:#475569;">
                        {{ $inDt ? \Carbon\Carbon::parse($inDt)->format('d M Y') : '—' }}
                    </td>
                    <td class="py-3 fw-600" style="color:#2563eb;">
                        {{ $wt > 0 ? number_format($wt,2).' kg' : '—' }}
                    </td>
                </tr>
                @endforeach
                </tbody>
                @if($order->total_weight_kg > 0)
                <tfoot style="background:#f0f9ff;">
                    <tr>
                        <td class="px-4 py-2 fw-700" colspan="4">Total Weight</td>
                        <td class="py-2 fw-700" style="color:#2563eb;">{{ number_format($order->total_weight_kg,2) }} kg</td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>

    {{-- Timeline --}}
    <div class="card" style="border:1px solid #f1f5f9;border-radius:16px;overflow:hidden;">
        <div class="card-header py-3 px-4" style="background:#f8fafc;">
            <h6 class="mb-0 fw-600"><i class="bi bi-clock-history me-2 text-primary"></i>Shipment Timeline</h6>
        </div>
        <div class="card-body px-4 py-3">
            @forelse($order->history as $h)
            <div class="d-flex gap-3 mb-3">
                <div style="flex-shrink:0;display:flex;flex-direction:column;align-items:center;">
                    <div class="tl-dot" style="background:{{ $h->new_status==='delivered'?'#10b981':($h->new_status==='cancelled'?'#ef4444':'#2563eb') }};"></div>
                    @if(!$loop->last)<div style="width:2px;flex:1;background:#f1f5f9;margin:3px 0;min-height:18px;"></div>@endif
                </div>
                <div style="flex:1;padding-bottom:4px;">
                    <div class="fw-600" style="font-size:.83rem;color:#0f172a;">
                        {{ ucwords(str_replace('_',' ', $h->new_status ?? '')) }}
                        @if($h->old_status && $h->old_status !== $h->new_status)
                        <span style="font-size:.72rem;color:#94a3b8;font-weight:400;">from {{ ucwords(str_replace('_',' ',$h->old_status)) }}</span>
                        @endif
                    </div>
                    @if($h->notes)<div style="font-size:.78rem;color:#64748b;margin-top:2px;">{{ $h->notes }}</div>@endif
                    @if($h->tracking_number)
                    <code style="font-size:.75rem;background:#eff6ff;color:#2563eb;padding:1px 6px;border-radius:4px;">{{ $h->tracking_number }}</code>
                    @endif
                    <div style="font-size:.7rem;color:#94a3b8;margin-top:3px;">
                        @if(in_array($h->new_status, ['shipment_inbound','inbound'], true) && $order->inbound_date)
                            {{ \Carbon\Carbon::parse($order->inbound_date)->format('d M Y') }}
                        @elseif($h->new_status === 'loading' && $order->load_date)
                            {{ \Carbon\Carbon::parse($order->load_date)->format('d M Y') }}
                        @else
                            {{ \Carbon\Carbon::parse($h->created_at)->format('d M Y, H:i') }}
                        @endif
                        @if($h->changedBy) &nbsp;·&nbsp; {{ $h->changedBy->name }} @endif
                    </div>
                </div>
            </div>
            @empty
            <div class="text-center py-3" style="color:#94a3b8;font-size:.83rem;">No history yet</div>
            @endforelse
        </div>
    </div>

</div>

{{-- RIGHT SIDEBAR --}}
<div class="col-lg-4">

    {{-- Customer --}}
    <div class="card mb-4" style="border:1px solid #f1f5f9;border-radius:16px;">
        <div class="card-header py-3 px-4" style="background:#f8fafc;">
            <h6 class="mb-0 fw-600"><i class="bi bi-person-fill me-2 text-primary"></i>Customer</h6>
        </div>
        <div class="card-body px-4 py-3">
            <div class="fw-700" style="font-size:.95rem;color:#0f172a;">{{ $order->customer->name }}</div>
            <div style="font-size:.82rem;color:#64748b;margin-top:6px;">
                <div class="mb-1"><i class="bi bi-phone me-2"></i>{{ $order->customer->mobile }}</div>
                @if($order->customer->whatsapp)<div class="mb-1"><i class="bi bi-whatsapp me-2" style="color:#25d366;"></i>{{ $order->customer->whatsapp }}</div>@endif
                @if($order->customer->city)<div><i class="bi bi-geo-alt me-2"></i>{{ $order->customer->city }}</div>@endif
            </div>
        </div>
    </div>

    {{-- Sales Person --}}
    <div class="card mb-4" style="border:1px solid #f1f5f9;border-radius:16px;">
        <div class="card-header py-3 px-4" style="background:#f8fafc;">
            <h6 class="mb-0 fw-600"><i class="bi bi-person-badge-fill me-2 text-primary"></i>Sales Person</h6>
        </div>
        <div class="card-body px-4 py-3">
            @if($order->assignedTo)
            <div class="d-flex align-items-center gap-3">
                <div style="width:40px;height:40px;border-radius:10px;background:#eff6ff;color:#2563eb;display:flex;align-items:center;justify-content:center;font-weight:700;">
                    {{ strtoupper(substr($order->assignedTo->name,0,2)) }}
                </div>
                <div>
                    <div class="fw-600" style="font-size:.88rem;">{{ $order->assignedTo->name }}</div>
                    <div style="font-size:.75rem;color:#94a3b8;">{{ $order->assignedTo->role_label ?? 'Staff' }}</div>
                </div>
            </div>
            @else
            <span style="color:#94a3b8;font-size:.83rem;">Not assigned</span>
            @endif
        </div>
    </div>

    {{-- Payment Details --}}
    <div class="card mb-4" style="border:1px solid #f1f5f9;border-radius:16px;">
        <div class="card-header py-3 px-4" style="background:#f8fafc;">
            <h6 class="mb-0 fw-600"><i class="bi bi-cash-coin me-2 text-primary"></i>Payment Details</h6>
        </div>
        <div class="card-body px-4 py-3">
            @foreach([
                ['Weight',    number_format($order->total_weight_kg,2).' kg'],
                ['Rate/kg',   'PKR '.number_format($order->selling_price_per_kg ?? $order->rate_per_kg)],
                ['Freight',   'PKR '.number_format($order->freight_amount)],
                ['Extra',     'PKR '.number_format($order->additional_charges ?? 0)],
            ] as [$l,$v])
            <div class="info-row">
                <span style="color:#64748b;">{{ $l }}</span>
                <span class="fw-600">{{ $v }}</span>
            </div>
            @endforeach
            <div class="d-flex justify-content-between pt-3 mt-1">
                <span class="fw-700 fs-6">Total</span>
                <span class="fw-800 fs-5" style="color:#2563eb;">PKR {{ number_format($order->total_amount) }}</span>
            </div>
            <div class="mt-3 p-3 rounded-3 text-center" style="background:{{ $order->payment_received?'rgba(16,185,129,.08)':'rgba(245,158,11,.08)' }};border:1px solid {{ $order->payment_received?'rgba(16,185,129,.3)':'rgba(245,158,11,.3)' }};">
                @if($order->payment_received)
                <i class="bi bi-check-circle-fill me-1" style="color:#10b981;"></i>
                <span style="color:#10b981;font-weight:700;font-size:.85rem;">Payment Received</span>
                @else
                <i class="bi bi-clock me-1" style="color:#f59e0b;"></i>
                <span style="color:#f59e0b;font-weight:700;font-size:.85rem;">Payment Pending</span>
                @endif
            </div>
        </div>
    </div>

    {{-- Shipment Info --}}
    <div class="card" style="border:1px solid #f1f5f9;border-radius:16px;">
        <div class="card-header py-3 px-4" style="background:#f8fafc;">
            <h6 class="mb-0 fw-600"><i class="bi bi-truck me-2 text-primary"></i>Shipment Info</h6>
        </div>
        <div class="card-body px-4 py-3">
            @foreach([
                ['Type',      strtoupper($order->shipment_type).' Cargo'],
                ['Speedaf #', $order->speedaf_tracking_number ?? '—'],
                ['TCS #',     $order->tcs_tracking_number ?? '—'],
                ['Courier',   !empty($order->self_received) ? 'Self Pickup' : ($order->local_courier ?? '—')],
                ['Received by', $order->status === 'delivered' ? (trim(($order->received_name ?? '') . ($order->received_number ? ' · ' . $order->received_number : '')) ?: '—') : '—'],
                ['Inbound',   $order->inbound_date?->format('d M Y') ?? $order->china_received_date?->format('d M Y') ?? '—'],
                ['Invoice',   $order->invoice_id ? 'Generated' : 'Pending'],
            ] as [$l,$v])
            <div class="info-row">
                <span style="color:#64748b;">{{ $l }}</span>
                <span class="fw-600">{{ $v }}</span>
            </div>
            @endforeach
        </div>
    </div>

</div>
</div>

@endsection
