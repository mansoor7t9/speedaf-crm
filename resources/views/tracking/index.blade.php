@extends('layouts.app')
@section('title', 'Track Shipment')
@section('content')

<style>
.tk-search-bar { background:#fff;border:1px solid #f1f5f9;border-radius:14px;padding:14px 16px;display:flex;gap:10px;align-items:center; }
.tk-search-select { border:1px solid #e2e8f0;border-radius:9px;padding:9px 12px;font-size:.82rem;font-weight:600;color:#475569;background:#f8fafc;min-width:120px; }
.tk-icon-box { width:44px;height:44px;border-radius:11px;background:#e0f2fe;color:#0ea5e9;display:flex;align-items:center;justify-content:center;font-size:1.1rem;flex-shrink:0; }
.tk-info-label { font-size:.68rem;color:#94a3b8;font-weight:600;text-transform:uppercase;letter-spacing:.3px; }
.tk-info-value { font-size:.92rem;font-weight:700;color:#0f172a;margin-top:2px; }
.tk-stat { background:#fff;border:1px solid #f1f5f9;border-radius:12px;padding:14px 16px;display:flex;align-items:center;gap:12px;height:100%; }
.tk-stat-icon { width:38px;height:38px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:1rem;flex-shrink:0; }
.qa-btn-tk { display:flex;align-items:center;gap:8px;padding:9px 4px;font-size:.82rem;font-weight:600;color:#334155;text-decoration:none;border-bottom:1px solid #f8fafc; }
.qa-btn-tk:last-child { border-bottom:none; }
.qa-btn-tk:hover { color:#ff8300; }
</style>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="bi bi-geo-alt-fill me-2" style="color:#ff8300;"></i>Track Shipment</h1>
        <p class="page-subtitle">Operations &nbsp;<i class="bi bi-chevron-right" style="font-size:.6rem;"></i>&nbsp; Track Shipment @isset($order)&nbsp;<i class="bi bi-chevron-right" style="font-size:.6rem;"></i>&nbsp; Waybill Details @endisset</p>
    </div>
    @isset($order)
    <div class="d-flex gap-2 align-items-center">
        <button onclick="window.print()" class="btn btn-sm" style="background:#fff;border:1px solid #e2e8f0;border-radius:9px;font-weight:700;font-size:.78rem;"><i class="bi bi-printer me-1"></i>Print</button>
        <div class="dropdown">
            <button class="btn btn-sm" style="background:#fff;border:1px solid #e2e8f0;border-radius:9px;font-weight:700;font-size:.78rem;" data-bs-toggle="dropdown"><i class="bi bi-three-dots"></i></button>
            <ul class="dropdown-menu dropdown-menu-end" style="font-size:.8rem;">
                <li><a class="dropdown-item" href="#" onclick="copyWaybill(event)"><i class="bi bi-clipboard me-2"></i>Copy Waybill No.</a></li>
                <li><a class="dropdown-item" href="{{ route('tracking.index') }}"><i class="bi bi-arrow-clockwise me-2"></i>New Search</a></li>
            </ul>
        </div>
        @php
        $editRoute = $order->shipment_type === 'sea' ? route('sea.edit', $order) : route('orders.edit', $order);
        @endphp
        <a href="{{ $editRoute }}" class="btn btn-sm" style="background:#ff8300;color:#fff;border-radius:9px;font-weight:700;font-size:.78rem;"><i class="bi bi-pencil-fill me-1"></i>Edit Waybill</a>
    </div>
    @endisset
</div>

@if(session('error'))
<div class="alert alert-danger" style="border-radius:12px;">{{ session('error') }}</div>
@endif

{{-- Search bar --}}
<div class="tk-search-bar mb-4">
    <select class="tk-search-select" disabled>
        <option>Tracking / Waybill No.</option>
    </select>
    <form action="{{ route('tracking.search') }}" method="POST" class="d-flex gap-2 flex-1" style="flex:1;">
        @csrf
        <input type="text" name="query" class="form-control" placeholder="Enter tracking number, order number, or container..." value="{{ $q ?? old('query') }}" required autofocus style="border-radius:9px;">
        <button type="submit" class="btn" style="background:#ff8300;color:#fff;border-radius:9px;font-weight:700;padding:8px 24px;white-space:nowrap;"><i class="bi bi-search me-1"></i>Search</button>
    </form>
</div>

@isset($order)
@php
$statusLabel = ucwords(str_replace('_',' ', $order->shipment_type === 'sea' ? ($order->sea_status ?? 'pending') : ($order->status ?? 'pending')));
$totalCharges = ($order->freight_amount ?? 0) + ($order->customs_charges ?? 0) + ($order->handling_charges ?? 0) + ($order->delivery_charges ?? 0) + ($order->additional_charges ?? 0);
$waybillNo = $order->speedaf_tracking_number ?: $order->order_number;
@endphp

{{-- Header card --}}
<div class="row g-3 mb-3">
    <div class="col-12 col-xl-9">
        <div class="card" style="border-radius:14px;padding:22px;">
            <div class="d-flex gap-3 align-items-start flex-wrap">
                <div class="tk-icon-box"><i class="bi bi-box-seam-fill"></i></div>
                <div style="flex:1;min-width:220px;">
                    <div style="font-size:1.15rem;font-weight:800;color:#0f172a;">Waybill No. {{ $waybillNo }}</div>
                    <div style="font-size:.76rem;color:#94a3b8;margin-top:2px;">{{ $order->order_number }} &middot; {{ strtoupper($order->shipment_type) }} FREIGHT</div>
                </div>
            </div>

            <div class="row g-3 mt-1">
                <div class="col-6 col-md-3">
                    <div class="tk-info-label">Waybill No.</div>
                    <div class="tk-info-value">{{ $waybillNo }}</div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="tk-info-label">Customer Waybill No.</div>
                    <div class="tk-info-value">{{ $order->tcs_tracking_number ?: '—' }}</div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="tk-info-label">Customer</div>
                    <div class="tk-info-value">{{ $order->customer->customer_code ?? $order->customer->name ?? '—' }}</div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="tk-info-label">Freight</div>
                    <div class="tk-info-value">{{ number_format($order->freight_amount ?? 0) }}</div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="tk-info-label">COD</div>
                    <div class="tk-info-value">0</div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="tk-info-label">Total Cargo Value</div>
                    <div class="tk-info-value">{{ number_format($order->total_amount ?? 0) }}</div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="tk-info-label">Waybill Status</div>
                    <div class="tk-info-value"><span style="background:#fff7ed;color:#c2410c;padding:3px 10px;border-radius:6px;font-size:.75rem;">{{ $statusLabel }}</span></div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="tk-info-label">Weight (KG) / Qty</div>
                    <div class="tk-info-value">{{ number_format($order->total_weight_kg ?? $order->weight_kg ?? 0, 2) }} / {{ $order->total_pieces ?: $order->items->count() }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-3">
        <div class="card" style="border-radius:14px;padding:18px;height:100%;">
            <div style="font-size:.82rem;font-weight:800;color:#0f172a;margin-bottom:8px;">Quick Actions</div>
            <a href="javascript:window.print()" class="qa-btn-tk"><i class="bi bi-printer" style="color:#0ea5e9;"></i>Print Waybill</a>
            <a href="{{ route('tracking.export-pdf', $order) }}" class="qa-btn-tk"><i class="bi bi-file-earmark-pdf" style="color:#ef4444;"></i>Download PDF</a>
            <a href="#" onclick="copyWaybill(event)" class="qa-btn-tk"><i class="bi bi-clipboard-check" style="color:#8b5cf6;"></i>Copy Waybill No.</a>
        </div>
    </div>
</div>

{{-- Shipping Info + Receiver Details --}}
<div class="row g-3 mb-3">
    <div class="col-12 col-lg-6">
        <div class="card" style="border-radius:14px;overflow:hidden;">
            <div class="d-flex justify-content-between align-items-center px-3 py-3" style="border-bottom:1px solid #f8fafc;">
                <div class="d-flex align-items-center gap-2">
                    <div style="width:32px;height:32px;border-radius:9px;background:#eff6ff;color:#3b82f6;display:flex;align-items:center;justify-content:center;"><i class="bi bi-box-seam"></i></div>
                    <span style="font-weight:800;font-size:.9rem;color:#0f172a;">Shipping Information</span>
                </div>
            </div>
            <div class="px-3 py-3">
                <div class="row g-3">
                    <div class="col-6"><div class="tk-info-label">Name</div><div class="tk-info-value">{{ $order->shipper_name ?? '—' }}</div></div>
                    <div class="col-6"><div class="tk-info-label">Telephone</div><div class="tk-info-value">{{ $order->shipper_phone ?? '—' }}</div></div>
                    <div class="col-6"><div class="tk-info-label">E-mail</div><div class="tk-info-value">{{ $order->shipper_email ?? '—' }}</div></div>
                    <div class="col-6"><div class="tk-info-label">Country / City</div><div class="tk-info-value">China / {{ $order->origin_city ?: '—' }}</div></div>
                    <div class="col-12"><div class="tk-info-label">Address</div><div class="tk-info-value" style="font-weight:600;font-size:.82rem;">{{ $order->shipper_address ?? '—' }}</div></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-6">
        <div class="card" style="border-radius:14px;overflow:hidden;">
            <div class="d-flex justify-content-between align-items-center px-3 py-3" style="border-bottom:1px solid #f8fafc;">
                <div class="d-flex align-items-center gap-2">
                    <div style="width:32px;height:32px;border-radius:9px;background:#f5f3ff;color:#8b5cf6;display:flex;align-items:center;justify-content:center;"><i class="bi bi-person-fill"></i></div>
                    <span style="font-weight:800;font-size:.9rem;color:#0f172a;">Receiver Details</span>
                </div>
                <a href="{{ route('customer-lookup.index') }}" style="font-size:.72rem;color:#ff8300;font-weight:700;text-decoration:none;">View Profile</a>
            </div>
            <div class="px-3 py-3">
                <div class="row g-3">
                    <div class="col-6"><div class="tk-info-label">Name</div><div class="tk-info-value">{{ $order->customer->name ?? '—' }}</div></div>
                    <div class="col-6"><div class="tk-info-label">Telephone</div><div class="tk-info-value">{{ $order->customer->mobile ?? '—' }} @if($order->customer->whatsapp)<i class="bi bi-whatsapp text-success ms-1"></i>@endif</div></div>
                    <div class="col-6"><div class="tk-info-label">E-mail</div><div class="tk-info-value">{{ $order->customer->email ?? '—' }}</div></div>
                    <div class="col-6"><div class="tk-info-label">Country / City</div><div class="tk-info-value">Pakistan / {{ $order->customer->city ?? $order->destination_city ?? '—' }}</div></div>
                    <div class="col-12"><div class="tk-info-label">Address</div><div class="tk-info-value" style="font-weight:600;font-size:.82rem;">{{ $order->customer->address ?? '—' }}</div></div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Stats row --}}
<div class="row g-3 mb-3">
    @foreach([
        ['bi-boxes','Total Shipments', $order->items->count() ?: 1, '#0ea5e9'],
        ['bi-speedometer2','Total Weight', number_format($order->total_weight_kg ?? $order->weight_kg ?? 0, 2).' kg', '#f59e0b'],
        ['bi-arrows-angle-expand','Total CBM', number_format($order->total_cbm ?? 0, 3), '#8b5cf6'],
        ['bi-cash-stack','Total Charges (Est.)', 'PKR '.number_format($totalCharges), '#16a34a'],
        ['bi-box-fill','Total Containers', $order->container_number ? 1 : 0, '#f97316'],
        ['bi-flag-fill','Status', $statusLabel, '#ef4444'],
    ] as [$icon,$label,$val,$clr])
    <div class="col-6 col-md-4 col-xl-2">
        <div class="tk-stat">
            <div class="tk-stat-icon" style="background:{{ $clr }}1a;color:{{ $clr }};"><i class="bi {{ $icon }}"></i></div>
            <div style="min-width:0;">
                <div style="font-size:.68rem;color:#94a3b8;font-weight:600;">{{ $label }}</div>
                <div style="font-size:.88rem;font-weight:800;color:#0f172a;" class="text-truncate">{{ $val }}</div>
            </div>
        </div>
    </div>
    @endforeach
</div>

{{-- Scan Record --}}
<div class="card" style="border-radius:14px;overflow:hidden;">
    <div class="d-flex justify-content-between align-items-center px-3 py-3" style="border-bottom:1px solid #f8fafc;">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-list-check" style="color:#ff8300;"></i>
            <a href="#" style="font-weight:800;font-size:.88rem;color:#0f172a;text-decoration:underline;">{{ $waybillNo }}</a>
            <span style="font-weight:800;font-size:.88rem;color:#0f172a;">Scan Record</span>
        </div>
        <a href="#" style="font-size:.76rem;font-weight:700;color:#475569;text-decoration:none;"><i class="bi bi-arrow-up-right-square me-1"></i>View Full Timeline</a>
    </div>
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead>
                <tr style="font-size:.62rem;color:#94a3b8;text-transform:uppercase;background:#f8fafc;">
                    <th class="px-3 py-2">#</th><th>Scanned Site</th><th>Time of Scan</th><th>Weight</th><th>Scan Record</th><th>Source</th><th class="px-3">Photo</th>
                </tr>
            </thead>
            <tbody>
                @forelse($order->history->sortByDesc('created_at')->values() as $i => $h)
                <tr style="font-size:.8rem;">
                    <td class="px-3 py-2" style="color:#94a3b8;">{{ $i+1 }}</td>
                    <td>{{ $h->location ?: ($order->branch->name ?? '—') }}</td>
                    <td style="color:#64748b;">{{ $h->created_at?->format('Y-m-d H:i:s') }}</td>
                    <td>{{ number_format($order->total_weight_kg ?? 0, 0) }}</td>
                    <td style="max-width:320px;">{{ ucwords(str_replace('_',' ', $h->new_status ?? '')) }}{{ $h->notes ? ' — '.\Illuminate\Support\Str::limit($h->notes, 60) : '' }}</td>
                    <td><span style="font-size:.68rem;font-weight:700;color:#94a3b8;">{{ $h->changedBy?->name ? strtoupper($h->changedBy->name) : 'SYSTEM' }}</span></td>
                    <td class="px-3"><i class="bi bi-image" style="color:#cbd5e1;"></i></td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center py-5" style="color:#94a3b8;">No scan records yet</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($order->history->count())
    <div class="px-3 py-2" style="font-size:.72rem;color:#94a3b8;border-top:1px solid #f8fafc;">Showing 1 to {{ $order->history->count() }} of {{ $order->history->count() }} records</div>
    @endif
</div>
@endisset

@endsection

@push('scripts')
<script>
function copyWaybill(e) {
    e.preventDefault();
    const text = @json($waybillNo ?? '');
    if (!text) return;
    navigator.clipboard.writeText(text).then(() => {
        e.target.closest('a').innerHTML = '<i class="bi bi-check2 me-2"></i>Copied!';
    });
}
</script>
@endpush
