@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Dashboard</h1>
        <p class="page-subtitle">{{ now()->format('l, d F Y') }} — Welcome back, {{ auth()->user()->name }}!</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('inquiries.create') }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i>New Inquiry
        </a>
        <a href="{{ route('customers.create') }}" class="btn btn-crm btn-sm">
            <i class="bi bi-person-plus me-1"></i>Add Customer
        </a>
    </div>
</div>

{{-- Today's Follow-ups Alert --}}
@if($stats['todays_followups'] > 0)
<div class="alert d-flex align-items-center gap-3 mb-4"
     style="background:#fef3c7; border:1px solid #fcd34d; border-radius:12px; padding:14px 18px;">
    <div style="width:38px;height:38px;border-radius:10px;background:#f59e0b;color:#fff;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
        <i class="bi bi-alarm-fill"></i>
    </div>
    <div>
        <strong>{{ $stats['todays_followups'] }} follow-up{{ $stats['todays_followups'] > 1 ? 's' : '' }} due today!</strong>
        <div style="font-size:.82rem;color:#92400e;">Don't miss your scheduled customer follow-ups.</div>
    </div>
    <a href="{{ route('inquiries.followups') }}" class="btn btn-sm ms-auto"
       style="background:#f59e0b;color:#fff;border:none;border-radius:8px;">View All</a>
</div>
@endif

{{-- STAT CARDS ROW 1 --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="stat-card stat-primary">
            <div class="stat-icon"><i class="bi bi-people-fill"></i></div>
            <div class="stat-value">{{ number_format($stats['total_customers']) }}</div>
            <div class="stat-label">Total Customers</div>
            <div class="stat-trend neutral"><i class="bi bi-arrow-right me-1"></i>All registered</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card stat-warning">
            <div class="stat-icon"><i class="bi bi-chat-square-dots-fill"></i></div>
            <div class="stat-value">{{ number_format($stats['total_inquiries']) }}</div>
            <div class="stat-label">Total Inquiries</div>
            <div class="stat-trend up"><i class="bi bi-lightning me-1"></i>{{ $stats['new_leads'] }} new leads</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card stat-info">
            <div class="stat-icon"><i class="bi bi-file-earmark-text-fill"></i></div>
            <div class="stat-value">{{ number_format($stats['total_quotations']) }}</div>
            <div class="stat-label">Quotations Sent</div>
            <div class="stat-trend neutral"><i class="bi bi-file-check me-1"></i>Generated</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card stat-success">
            <div class="stat-icon"><i class="bi bi-truck-front-fill"></i></div>
            <div class="stat-value">{{ number_format($stats['total_shipments']) }}</div>
            <div class="stat-label">Total Shipments</div>
            <div class="stat-trend up"><i class="bi bi-arrow-up me-1"></i>{{ $stats['active_shipments'] }} active</div>
        </div>
    </div>
</div>

{{-- STAT CARDS ROW 2 --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="stat-card stat-info">
            <div class="stat-icon"><i class="bi bi-airplane-fill"></i></div>
            <div class="stat-value text-info">{{ $stats['air_shipments'] }}</div>
            <div class="stat-label">Air Cargo Shipments</div>
            <div class="stat-trend neutral"><i class="bi bi-clock me-1"></i>Fast delivery</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card stat-primary">
            <div class="stat-icon"><i class="bi bi-water"></i></div>
            <div class="stat-value" style="color:var(--crm-secondary);">{{ $stats['sea_shipments'] }}</div>
            <div class="stat-label">Sea Cargo Shipments</div>
            <div class="stat-trend neutral"><i class="bi bi-clock me-1"></i>Cost effective</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card stat-success">
            <div class="stat-icon"><i class="bi bi-check-circle-fill"></i></div>
            <div class="stat-value text-success">{{ $stats['confirmed'] }}</div>
            <div class="stat-label">Confirmed Deals</div>
            <div class="stat-trend up"><i class="bi bi-trophy me-1"></i>Closed won</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card stat-danger">
            <div class="stat-icon"><i class="bi bi-x-circle-fill"></i></div>
            <div class="stat-value text-danger">{{ $stats['lost'] }}</div>
            <div class="stat-label">Lost Inquiries</div>
            <div class="stat-trend neutral"><i class="bi bi-dash me-1"></i>Closed lost</div>
        </div>
    </div>
</div>

{{-- CHARTS + PIPELINE --}}
<div class="row g-3 mb-4">
    {{-- Monthly Shipments Chart --}}
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header d-flex align-items-center justify-content-between py-3 px-4">
                <h6 class="mb-0 fw-600">Shipments Overview (Last 6 Months)</h6>
                <div class="d-flex gap-2">
                    <span class="badge" style="background:rgba(26,86,219,.12);color:var(--crm-primary);">✈ Air</span>
                    <span class="badge" style="background:rgba(14,165,233,.12);color:var(--crm-secondary);">🚢 Sea</span>
                </div>
            </div>
            <div class="card-body p-4">
                <canvas id="shipmentChart" height="100"></canvas>
            </div>
        </div>
    </div>

    {{-- Inquiry Pipeline --}}
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header py-3 px-4">
                <h6 class="mb-0 fw-600">Inquiry Pipeline</h6>
            </div>
            <div class="card-body p-3">
                <canvas id="pipelineChart" height="180"></canvas>
                <div class="mt-3">
                    @php
                    $statusItems = [
                        ['label'=>'New Lead','key'=>'new_lead','color'=>'#1a56db'],
                        ['label'=>'Follow Up','key'=>'follow_up','color'=>'#f59e0b'],
                        ['label'=>'Quotation Sent','key'=>'quotation_sent','color'=>'#0ea5e9'],
                        ['label'=>'Negotiation','key'=>'negotiation','color'=>'#8b5cf6'],
                        ['label'=>'Confirmed','key'=>'confirmed','color'=>'#10b981'],
                        ['label'=>'Lost','key'=>'lost','color'=>'#ef4444'],
                    ];
                    @endphp
                    @foreach($statusItems as $item)
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div class="d-flex align-items-center gap-2">
                            <div style="width:10px;height:10px;border-radius:50%;background:{{ $item['color'] }};flex-shrink:0;"></div>
                            <span style="font-size:.78rem;color:var(--crm-muted);">{{ $item['label'] }}</span>
                        </div>
                        <span style="font-size:.82rem;font-weight:600;">{{ $inquiryStats[$item['key']]->count ?? 0 }}</span>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>

{{-- BOTTOM SECTION --}}
<div class="row g-3">
    {{-- Today's Follow-ups --}}
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header py-3 px-4 d-flex align-items-center justify-content-between">
                <h6 class="mb-0 fw-600">Today's Follow-ups</h6>
                <span class="badge bg-warning text-dark">{{ count($todayFollowUps) }}</span>
            </div>
            <div class="card-body p-0">
                @forelse($todayFollowUps as $inq)
                <a href="{{ route('inquiries.show', $inq) }}"
                   class="d-flex align-items-center gap-3 px-4 py-3 text-decoration-none border-bottom hover-bg"
                   style="transition:background .1s;" onmouseover="this.style.background='#f8fafc'" onmouseout="this.style.background=''">
                    <div style="width:36px;height:36px;border-radius:9px;background:rgba(245,158,11,.1);color:#f59e0b;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                        <i class="bi bi-alarm"></i>
                    </div>
                    <div class="flex-grow-1 min-w-0">
                        <div style="font-size:.82rem;font-weight:600;color:var(--crm-text);" class="text-truncate">{{ $inq->customer->name }}</div>
                        <div style="font-size:.72rem;color:var(--crm-muted);">{{ ucfirst(str_replace('_',' ',$inq->service_type)) }} • {{ $inq->inquiry_number }}</div>
                    </div>
                    <span class="badge bg-{{ $inq->status_color }} text-white" style="font-size:.65rem;">{{ $inq->status_label }}</span>
                </a>
                @empty
                <div class="text-center py-4" style="color:var(--crm-muted);">
                    <i class="bi bi-check-all" style="font-size:2rem;display:block;margin-bottom:8px;color:#10b981;"></i>
                    <span style="font-size:.85rem;">No follow-ups today!</span>
                </div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Recent Shipments --}}
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header py-3 px-4 d-flex align-items-center justify-content-between">
                <h6 class="mb-0 fw-600">Recent Shipments</h6>
                <a href="{{ route('shipments.index') }}" style="font-size:.78rem;color:var(--crm-primary);text-decoration:none;">View all</a>
            </div>
            <div class="card-body p-0">
                @forelse($recentShipments as $ship)
                <a href="{{ route('shipments.show', $ship) }}"
                   class="d-flex align-items-center gap-3 px-4 py-3 text-decoration-none border-bottom"
                   onmouseover="this.style.background='#f8fafc'" onmouseout="this.style.background=''">
                    <div style="width:36px;height:36px;border-radius:9px;flex-shrink:0;display:flex;align-items:center;justify-content:center;font-size:.9rem;
                        background:{{ $ship->shipment_type === 'air' ? 'rgba(26,86,219,.1)' : 'rgba(14,165,233,.1)' }};
                        color:{{ $ship->shipment_type === 'air' ? 'var(--crm-primary)' : 'var(--crm-secondary)' }};">
                        <i class="bi bi-{{ $ship->shipment_type === 'air' ? 'airplane' : 'water' }}"></i>
                    </div>
                    <div class="flex-grow-1 min-w-0">
                        <div style="font-size:.82rem;font-weight:600;color:var(--crm-text);" class="text-truncate">{{ $ship->tracking_number }}</div>
                        <div style="font-size:.72rem;color:var(--crm-muted);">{{ $ship->customer->name }} • {{ $ship->origin_city }} → {{ $ship->destination_city }}</div>
                    </div>
                    <span class="badge bg-{{ $ship->status_color }}" style="font-size:.65rem;">{{ $ship->status_label }}</span>
                </a>
                @empty
                <div class="text-center py-4" style="color:var(--crm-muted);font-size:.85rem;">No shipments yet</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Recent Customers --}}
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header py-3 px-4 d-flex align-items-center justify-content-between">
                <h6 class="mb-0 fw-600">New Customers</h6>
                <a href="{{ route('customers.index') }}" style="font-size:.78rem;color:var(--crm-primary);text-decoration:none;">View all</a>
            </div>
            <div class="card-body p-0">
                @forelse($recentCustomers as $cust)
                <a href="{{ route('customers.show', $cust) }}"
                   class="d-flex align-items-center gap-3 px-4 py-3 text-decoration-none border-bottom"
                   onmouseover="this.style.background='#f8fafc'" onmouseout="this.style.background=''">
                    <img src="https://ui-avatars.com/api/?name={{ urlencode($cust->name) }}&background=1a56db&color=fff&size=36"
                         style="width:36px;height:36px;border-radius:50%;flex-shrink:0;">
                    <div class="flex-grow-1 min-w-0">
                        <div style="font-size:.82rem;font-weight:600;color:var(--crm-text);" class="text-truncate">{{ $cust->name }}</div>
                        <div style="font-size:.72rem;color:var(--crm-muted);">{{ $cust->city }} • {{ $cust->service_type_label }}</div>
                    </div>
                    <span style="font-size:.68rem;color:var(--crm-muted);">{{ $cust->created_at->diffForHumans(null, true) }}</span>
                </a>
                @empty
                <div class="text-center py-4" style="color:var(--crm-muted);font-size:.85rem;">No customers yet</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
// Monthly Shipments Chart
@php
$labels = $monthlyShipments->map(fn($r) => \Carbon\Carbon::createFromDate($r->year, $r->month, 1)->format('M Y'))->toArray();
$airData = $monthlyShipments->pluck('air')->toArray();
$seaData = $monthlyShipments->pluck('sea')->toArray();
@endphp

const ctx = document.getElementById('shipmentChart').getContext('2d');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: @json($labels),
        datasets: [
            {
                label: 'Air Cargo',
                data: @json($airData),
                backgroundColor: 'rgba(26,86,219,0.85)',
                borderRadius: 6,
                borderSkipped: false,
            },
            {
                label: 'Sea Cargo',
                data: @json($seaData),
                backgroundColor: 'rgba(14,165,233,0.85)',
                borderRadius: 6,
                borderSkipped: false,
            }
        ]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { position: 'top', labels: { font: { size: 12 }, usePointStyle: true } },
            tooltip: { mode: 'index', intersect: false }
        },
        scales: {
            x: { grid: { display: false }, border: { display: false } },
            y: { grid: { color: '#f1f5f9' }, border: { display: false }, ticks: { precision: 0 } }
        }
    }
});

// Pipeline Doughnut
@php
$pipelineLabels = ['New Lead','Follow Up','Quotation Sent','Negotiation','Confirmed','Lost'];
$pipelineKeys   = ['new_lead','follow_up','quotation_sent','negotiation','confirmed','lost'];
$pipelineData   = array_map(fn($k) => $inquiryStats[$k]->count ?? 0, $pipelineKeys);
@endphp

const ctx2 = document.getElementById('pipelineChart').getContext('2d');
new Chart(ctx2, {
    type: 'doughnut',
    data: {
        labels: @json($pipelineLabels),
        datasets: [{
            data: @json($pipelineData),
            backgroundColor: ['#1a56db','#f59e0b','#0ea5e9','#8b5cf6','#10b981','#ef4444'],
            borderWidth: 0,
            hoverOffset: 6,
        }]
    },
    options: {
        cutout: '70%',
        plugins: {
            legend: { display: false },
            tooltip: { callbacks: { label: ctx => ` ${ctx.label}: ${ctx.raw}` } }
        }
    }
});
</script>
@endpush
