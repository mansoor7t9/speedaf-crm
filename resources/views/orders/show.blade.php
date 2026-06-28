@extends('layouts.app')
@section('title', $order->order_number)
@section('content')

<div class="page-header">
    <div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <h1 class="page-title mb-0">{{ $order->order_number }}</h1>
            <span class="badge bg-{{ $order->status_color }}">{{ $order->status_label }}</span>
            <span class="badge" style="background:rgba(37,99,235,.1);color:#2563eb;">{{ strtoupper($order->shipment_type) }}</span>
            @if($order->payment_received)<span class="badge bg-success">Payment Received</span>@endif
        </div>
        <p class="page-subtitle">{{ $order->customer->name }} &nbsp;·&nbsp; {{ $order->created_at->format('d M Y') }}</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        @if($order->invoice_id)
        <a href="{{ route('invoices.show', $order->invoice_id) }}" class="btn btn-outline-success btn-sm"><i class="bi bi-receipt me-1"></i>Invoice</a>
        @endif
        <a href="{{ route('orders.edit', $order) }}" class="btn btn-crm btn-sm"><i class="bi bi-pencil me-1"></i>Edit</a>
        <a href="{{ route('orders.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a>
    </div>
</div>

{{-- PIPELINE --}}
<div class="card mb-4" style="border:1px solid #f1f5f9;border-radius:16px;">
    <div class="card-body px-4 py-4">
        @php
        $steps = [
            ['pending','Pending'],
            ['shipment_inbound','Inbound'],
            ['clearance_in_process','Clearance'],
            ['delivery_to_airport','To Airport'],
            ['flight_departed','Departed'],
            ['customs','Customs'],
            ['khi_warehouse','KHI WH'],
            ['payment_received','Payment'],
            ['departed_for_tcs','TCS'],
            ['delivered','Delivered'],
        ];
        $currentStep = $order->status_step;
        @endphp
        <div style="display:flex;align-items:flex-start;overflow-x:auto;padding-bottom:8px;">
        @foreach($steps as $i => [$key,$label])
        @php
            $stepNum = $i + 1;
            $done    = $stepNum < $currentStep;
            $active  = $stepNum === $currentStep;
            $leftDone  = $stepNum <= $currentStep;
            $rightDone = $stepNum < $currentStep;
        @endphp
        <div style="flex:1;min-width:70px;text-align:center;position:relative;">
            @if($i > 0)
            <div style="position:absolute;top:13px;left:0;right:50%;height:3px;background:{{ $leftDone ? '#2563eb' : '#e2e8f0' }};z-index:0;"></div>
            @endif
            @if($i < count($steps)-1)
            <div style="position:absolute;top:13px;left:50%;right:0;height:3px;background:{{ $rightDone ? '#2563eb' : '#e2e8f0' }};z-index:0;"></div>
            @endif
            <div style="width:28px;height:28px;border-radius:50%;margin:0 auto 6px;display:flex;align-items:center;justify-content:center;position:relative;z-index:1;
                border:2px solid {{ $done ? '#2563eb' : ($active ? '#2563eb' : '#e2e8f0') }};
                background:{{ $done ? '#2563eb' : ($active ? '#eff6ff' : '#fff') }};">
                @if($done)
                <i class="bi bi-check-lg" style="color:#fff;font-size:.75rem;font-weight:900;"></i>
                @elseif($active)
                <div style="width:10px;height:10px;border-radius:50%;background:#2563eb;"></div>
                @else
                <div style="width:8px;height:8px;border-radius:50%;background:#e2e8f0;"></div>
                @endif
            </div>
            <div style="font-size:.62rem;font-weight:{{ $active ? 700 : 500 }};color:{{ $active ? '#2563eb' : ($done ? '#334155' : '#94a3b8') }};margin-top:2px;">{{ $label }}</div>
        </div>
        @endforeach
        </div>
    </div>
</div>

<div class="row g-4">
<div class="col-lg-8">

{{-- ITEMS TABLE --}}
<div class="card mb-4" style="border:1px solid #f1f5f9;border-radius:16px;overflow:hidden;">
    <div class="card-header py-3 px-4" style="background:#f8fafc;">
        <h6 class="mb-0 fw-600">Items & Tracking</h6>
    </div>
    <div class="table-responsive">
        <table class="table mb-0" style="font-size:.82rem;">
            <thead>
                <tr style="background:#f8fafc;">
                    <th class="px-4 py-3">Product / Goods</th>
                    <th class="py-3">CN Tracking</th>
                    <th class="py-3">Speedaf Tracking</th>
                    <th class="py-3">Weight (kg)</th>
                </tr>
            </thead>
            <tbody>
            @foreach($order->items as $item)
            @php $spd = $item->speedaf_tracking_number ?? $order->speedaf_tracking_number ?? null; @endphp
            <tr>
                <td class="px-4 py-3 fw-600">{{ $item->product_name }}</td>
                <td class="py-3">
                    @if($item->china_tracking_number)
                    <code style="background:#f1f5f9;color:#334155;padding:2px 7px;border-radius:4px;font-size:.78rem;">{{ $item->china_tracking_number }}</code>
                    @else <span style="color:#cbd5e1;">—</span> @endif
                </td>
                <td class="py-3">
                    @if($spd)
                    <code style="background:#eff6ff;color:#2563eb;padding:2px 7px;border-radius:4px;font-size:.78rem;">{{ $spd }}</code>
                    @else <span style="color:#cbd5e1;">—</span> @endif
                </td>
                <td class="py-3 fw-600">
                    {{ $item->weight_kg > 0 ? number_format($item->weight_kg,2).' kg' : '—' }}
                </td>
            </tr>
            @endforeach
            </tbody>
            <tfoot style="background:#f0f9ff;">
                <tr>
                    <td class="px-4 py-2 fw-700" colspan="3">Total Weight</td>
                    <td class="py-2 fw-700" style="color:#2563eb;">{{ number_format($order->total_weight_kg,2) }} kg</td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

{{-- TIMELINE --}}
<div class="card" style="border:1px solid #f1f5f9;border-radius:16px;overflow:hidden;">
    <div class="card-header py-3 px-4" style="background:#f8fafc;">
        <h6 class="mb-0 fw-600">Shipment Timeline</h6>
    </div>
    <div class="card-body px-4 py-3">
        @forelse($order->history as $h)
        <div class="d-flex gap-3 mb-3">
            <div style="flex-shrink:0;display:flex;flex-direction:column;align-items:center;">
                <div style="width:10px;height:10px;border-radius:50%;background:{{ $h->new_status==='delivered'?'#10b981':($h->new_status==='cancelled'?'#ef4444':'#2563eb') }};margin-top:4px;"></div>
                @if(!$loop->last)<div style="width:2px;flex:1;background:#f1f5f9;margin:3px 0;min-height:18px;"></div>@endif
            </div>
            <div style="flex:1;">
                <div class="fw-600" style="font-size:.83rem;color:#0f172a;">
                    {{ ucwords(str_replace('_',' ', $h->new_status ?? '')) }}
                    @if($h->old_status && $h->old_status !== $h->new_status)
                    <span style="font-size:.72rem;color:#94a3b8;font-weight:400;">from {{ ucwords(str_replace('_',' ',$h->old_status)) }}</span>
                    @endif
                </div>
                @if($h->notes)<div style="font-size:.78rem;color:#64748b;margin-top:2px;">{{ $h->notes }}</div>@endif
                @if($h->tracking_number)<code style="font-size:.75rem;background:#eff6ff;color:#2563eb;padding:1px 6px;border-radius:4px;">{{ $h->tracking_number }}</code>@endif
                <div style="font-size:.7rem;color:#94a3b8;margin-top:3px;">
                    {{ \Carbon\Carbon::parse($h->created_at)->format('d M Y, H:i') }}
                    @if($h->changedBy) · {{ $h->changedBy->name }} @endif
                </div>
            </div>
        </div>
        @empty
        <div class="text-center py-3" style="color:#94a3b8;font-size:.83rem;">No history yet</div>
        @endforelse
    </div>
</div>

</div>

{{-- SIDEBAR --}}
<div class="col-lg-4">

    {{-- Customer --}}
    <div class="card mb-4" style="border:1px solid #f1f5f9;border-radius:16px;">
        <div class="card-header py-3 px-4" style="background:#f8fafc;"><h6 class="mb-0 fw-600">Customer</h6></div>
        <div class="card-body px-4 py-3">
            <div class="fw-700" style="font-size:.9rem;">{{ $order->customer->name }}</div>
            <div style="font-size:.82rem;color:#64748b;margin-top:4px;">
                <i class="bi bi-phone me-1"></i>{{ $order->customer->mobile }}<br>
                @if($order->customer->city)<i class="bi bi-geo-alt me-1"></i>{{ $order->customer->city }}@endif
            </div>
        </div>
    </div>

    {{-- Tracking Info --}}
    <div class="card mb-4" style="border:1px solid #f1f5f9;border-radius:16px;">
        <div class="card-header py-3 px-4" style="background:#f8fafc;"><h6 class="mb-0 fw-600">Tracking & Info</h6></div>
        <div class="card-body px-4 py-3">
            @foreach([
                ['Sales Person',     $order->assignedTo?->name ?? '—'],
                ['Speedaf Tracking', $order->speedaf_tracking_number ?? '—'],
                ['TCS / Courier',    ($order->local_courier ?? '').($order->tcs_tracking_number ? ': '.$order->tcs_tracking_number : '') ?: '—'],
                ['Inbound Date', $order->inbound_date ? $order->inbound_date->format('d M Y') : ($order->china_received_date ? $order->china_received_date->format('d M Y') : '—')],
            ] as [$l,$v])
            <div class="d-flex justify-content-between py-2 border-bottom" style="font-size:.82rem;border-color:#f8fafc!important;">
                <span style="color:#64748b;">{{ $l }}</span>
                <span class="fw-600 text-end" style="max-width:60%;">{{ $v }}</span>
            </div>
            @endforeach
        </div>
    </div>

    {{-- Financials --}}
    <div class="card mb-4" style="border:1px solid #f1f5f9;border-radius:16px;">
        <div class="card-header py-3 px-4" style="background:#f8fafc;"><h6 class="mb-0 fw-600">Financials</h6></div>
        <div class="card-body px-4 py-3">
            @foreach([
                ['Weight',          number_format($order->total_weight_kg,2).' kg'],
                ['Selling Price/kg','PKR '.number_format($order->selling_price_per_kg ?? $order->rate_per_kg)],
                ['Cost Price/kg',   'PKR '.number_format($order->cost_price_per_kg ?? 0)],
                ['Freight',         'PKR '.number_format($order->freight_amount)],
                ['Extra Charges',   'PKR '.number_format($order->additional_charges ?? 0)],
            ] as [$l,$v])
            <div class="d-flex justify-content-between py-2 border-bottom" style="font-size:.82rem;border-color:#f8fafc!important;">
                <span style="color:#64748b;">{{ $l }}</span>
                <span class="fw-600">{{ $v }}</span>
            </div>
            @endforeach
            <div class="d-flex justify-content-between pt-3">
                <span class="fw-700">Total</span>
                <span class="fw-800" style="font-size:1.1rem;color:#2563eb;">PKR {{ number_format($order->total_amount) }}</span>
            </div>
            @php $net = floatval($order->profit_amount??0) - floatval($order->loss_amount??0); @endphp
            @if($order->profit_amount > 0 || $order->loss_amount > 0)
            <div class="p-2 rounded-3 text-center mt-2" style="background:{{ $net>=0?'rgba(16,185,129,.08)':'rgba(239,68,68,.08)' }};border:1px solid {{ $net>=0?'rgba(16,185,129,.3)':'rgba(239,68,68,.3)' }};">
                <div style="font-size:.7rem;color:#64748b;">{{ $net>=0?'Profit':'Loss' }}</div>
                <div class="fw-700" style="color:{{ $net>=0?'#10b981':'#ef4444' }};">PKR {{ number_format(abs($net)) }}</div>
            </div>
            @endif
        </div>
    </div>

</div>
</div>
@endsection
