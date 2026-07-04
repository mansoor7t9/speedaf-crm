@extends('layouts.app')
@section('title', 'Track Order')
@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="bi bi-geo-alt-fill me-2" style="color:#ff8300;"></i>Track Order</h1>
        <p class="page-subtitle">Search by Order #, Speedaf Tracking, TCS Tracking, or China Tracking Number</p>
    </div>
</div>

@if(session('error'))
<div class="alert alert-danger">{{ session('error') }}</div>
@endif

<div class="card mb-4" style="border-radius:14px;padding:20px;">
    <form action="{{ route('tracking.search') }}" method="POST" class="d-flex gap-2">
        @csrf
        <input type="text" name="query" class="form-control form-control-lg" placeholder="Enter tracking number or order number..." value="{{ $q ?? old('query') }}" required autofocus>
        <button type="submit" class="btn btn-crm btn-lg px-4"><i class="bi bi-search me-1"></i>Search</button>
    </form>
</div>

@isset($order)
<div class="card" style="border-radius:14px;overflow:hidden;">
    <div class="card-header py-3 px-4" style="background:#fff7ed;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
        <div>
            <span style="font-weight:800;font-size:1.1rem;color:#0f172a;">{{ $order->order_number }}</span>
            <span style="font-size:.7rem;font-weight:700;padding:3px 10px;border-radius:6px;margin-left:8px;background:#ff8300;color:#fff;">{{ strtoupper($order->shipment_type) }}</span>
        </div>
        <span style="font-size:.75rem;font-weight:700;padding:4px 12px;border-radius:6px;background:rgba(255,131,0,.1);color:#c2410c;">{{ ucwords(str_replace('_',' ',$order->status)) }}</span>
    </div>

    <div class="row g-0">
        <div class="col-md-6" style="padding:20px;border-right:1px solid #f8fafc;">
            <div style="font-size:.65rem;color:#94a3b8;font-weight:700;text-transform:uppercase;margin-bottom:10px;">Customer Info</div>
            <div style="margin-bottom:6px;"><i class="bi bi-person me-2" style="color:#ff8300;"></i><strong>{{ $order->customer->name ?? 'Deleted Customer' }}</strong></div>
            <div style="margin-bottom:6px;"><i class="bi bi-phone me-2" style="color:#ff8300;"></i>{{ $order->customer->mobile ?? '—' }}</div>
            <div style="margin-bottom:6px;"><i class="bi bi-geo-alt me-2" style="color:#ff8300;"></i>{{ $order->branch->name ?? '—' }}</div>
            <div><i class="bi bi-person-badge me-2" style="color:#ff8300;"></i>Sales: {{ $order->assignedTo->name ?? '—' }}</div>
        </div>
        <div class="col-md-6" style="padding:20px;">
            <div style="font-size:.65rem;color:#94a3b8;font-weight:700;text-transform:uppercase;margin-bottom:10px;">Tracking Numbers</div>
            @if($order->speedaf_tracking_number)
            <div style="margin-bottom:6px;">Speedaf: <code style="background:#fff7ed;color:#ff8300;padding:2px 8px;border-radius:4px;">{{ $order->speedaf_tracking_number }}</code></div>
            @endif
            @if($order->tcs_tracking_number)
            <div style="margin-bottom:6px;">TCS: <code style="background:#eff6ff;color:#2563eb;padding:2px 8px;border-radius:4px;">{{ $order->tcs_tracking_number }}</code></div>
            @endif
            @foreach($order->items as $item)
            @if($item->china_tracking_number)
            <div style="margin-bottom:6px;">China: <code style="background:#f0fdf4;color:#16a34a;padding:2px 8px;border-radius:4px;">{{ $item->china_tracking_number }}</code> — {{ $item->product_name }}</div>
            @endif
            @endforeach
        </div>
    </div>

    {{-- Timeline --}}
    <div style="padding:20px;border-top:1px solid #f8fafc;">
        <div style="font-size:.65rem;color:#94a3b8;font-weight:700;text-transform:uppercase;margin-bottom:14px;">Status Timeline</div>
        @forelse($order->history as $h)
        <div style="display:flex;gap:12px;margin-bottom:14px;">
            <div style="width:8px;height:8px;border-radius:50%;background:#ff8300;margin-top:5px;flex-shrink:0;"></div>
            <div>
                <div style="font-weight:700;font-size:.85rem;color:#0f172a;">{{ ucwords(str_replace('_',' ',$h->new_status ?? $h->status ?? '')) }}</div>
                <div style="font-size:.72rem;color:#94a3b8;">{{ \Carbon\Carbon::parse($h->created_at)->format('d M Y, H:i') }}</div>
            </div>
        </div>
        @empty
        <div style="color:#94a3b8;font-size:.85rem;">No status history available</div>
        @endforelse
    </div>
</div>
@endisset

@endsection
