{{-- resources/views/reports/report.blade.php --}}
@extends('layouts.app')
@section('title', $title)
@section('content')
<div class="page-header">
    <div><h1 class="page-title">{{ $title }}</h1>
    <p class="page-subtitle">{{ \Carbon\Carbon::parse($data['from'])->format('d M Y') }} — {{ \Carbon\Carbon::parse($data['to'])->format('d M Y') }}</p></div>
    <div class="d-flex gap-2">
        <a href="{{ route('reports.pdf') }}?period={{ $period }}" class="btn btn-outline-danger btn-sm"><i class="bi bi-file-pdf me-1"></i>Export PDF</a>
        <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a>
    </div>
</div>

<div class="row g-3 mb-4">
    @php
    $cards = [
        ['New Customers','new_customers','primary','people-fill'],
        ['New Inquiries','new_inquiries','warning','chat-dots-fill'],
        ['Quotations','new_quotations','info','file-earmark-text-fill'],
        ['New Shipments','new_shipments','success','truck-front-fill'],
        ['Confirmed Deals','confirmed','success','check-circle-fill'],
        ['Lost Deals','lost','danger','x-circle-fill'],
        ['Air Shipments','air_shipments','primary','airplane-fill'],
        ['Sea Shipments','sea_shipments','info','water'],
    ];
    @endphp
    @foreach($cards as [$label,$key,$color,$icon])
    <div class="col-6 col-md-3">
        <div class="stat-card stat-{{ $color }}">
            <div class="stat-icon"><i class="bi bi-{{ $icon }}"></i></div>
            <div class="stat-value">{{ $data[$key] }}</div>
            <div class="stat-label">{{ $label }}</div>
        </div>
    </div>
    @endforeach
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">Inquiry Breakdown</h6></div>
            <div class="card-body px-4 py-3">
                @php
                $items = [
                    ['New Leads', $data['new_inquiries'], 'primary'],
                    ['Confirmed', $data['confirmed'], 'success'],
                    ['Lost', $data['lost'], 'danger'],
                ];
                $total = max(1, $data['new_inquiries']);
                @endphp
                @foreach($items as [$label,$val,$color])
                <div class="mb-3">
                    <div class="d-flex justify-content-between mb-1" style="font-size:.83rem;">
                        <span>{{ $label }}</span><span class="fw-600">{{ $val }}</span>
                    </div>
                    <div class="progress" style="height:8px;border-radius:4px;">
                        <div class="progress-bar bg-{{ $color }}" style="width:{{ $total > 0 ? round($val/$total*100) : 0 }}%;border-radius:4px;"></div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">Shipment Breakdown</h6></div>
            <div class="card-body px-4 py-3">
                <div class="row g-3 text-center">
                    <div class="col-6">
                        <div style="font-size:2.5rem;font-weight:800;color:var(--crm-primary);">{{ $data['air_shipments'] }}</div>
                        <div style="font-size:.8rem;color:var(--crm-muted);">✈ Air Cargo</div>
                    </div>
                    <div class="col-6">
                        <div style="font-size:2.5rem;font-weight:800;color:var(--crm-secondary);">{{ $data['sea_shipments'] }}</div>
                        <div style="font-size:.8rem;color:var(--crm-muted);">🚢 Sea Cargo</div>
                    </div>
                    <div class="col-6">
                        <div style="font-size:2.5rem;font-weight:800;color:#10b981;">{{ $data['delivered'] }}</div>
                        <div style="font-size:.8rem;color:var(--crm-muted);">✅ Delivered</div>
                    </div>
                    <div class="col-6">
                        <div style="font-size:2.5rem;font-weight:800;color:var(--crm-text);">{{ $data['new_shipments'] }}</div>
                        <div style="font-size:.8rem;color:var(--crm-muted);">📦 Total</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
