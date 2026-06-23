@extends('layouts.app')
@section('title', $shipment->tracking_number)
@section('content')

<div class="page-header">
    <div>
        <div class="d-flex align-items-center gap-3">
            <div style="width:48px;height:48px;border-radius:13px;background:{{ $shipment->shipment_type==='air' ? 'var(--crm-primary)' : 'var(--crm-secondary)' }};color:#fff;display:flex;align-items:center;justify-content:center;font-size:1.3rem;flex-shrink:0;">
                <i class="bi bi-{{ $shipment->shipment_type==='air' ? 'airplane' : 'water' }}"></i>
            </div>
            <div>
                <h1 class="page-title mb-0">{{ $shipment->tracking_number }}</h1>
                <div style="font-size:.82rem;color:var(--crm-muted);">{{ $shipment->customer->name }} • {{ $shipment->origin_city }} → {{ $shipment->destination_city }}</div>
            </div>
        </div>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('shipments.edit', $shipment) }}" class="btn btn-crm btn-sm"><i class="bi bi-pencil me-1"></i>Edit</a>
    </div>
</div>

{{-- Shipment Tracker --}}
<div class="card mb-4">
    <div class="card-header py-3 px-4 d-flex align-items-center justify-content-between">
        <h6 class="mb-0 fw-600">Shipment Progress</h6>
        <span class="badge bg-{{ $shipment->status_color }} fs-6">{{ $shipment->status_label }}</span>
    </div>
    <div class="card-body px-4 py-4">
        @php
        $steps = [
            ['key'=>'pending','label'=>'Pending','icon'=>'clock'],
            ['key'=>'in_warehouse','label'=>'In Warehouse','icon'=>'building'],
            ['key'=>'in_transit','label'=>'In Transit','icon'=>'airplane' ],
            ['key'=>'customs_clearance','label'=>'Customs','icon'=>'shield-check'],
            ['key'=>'out_for_delivery','label'=>'Out for Delivery','icon'=>'truck'],
            ['key'=>'delivered','label'=>'Delivered','icon'=>'check-circle'],
        ];
        $currentStep = $shipment->status_step;
        @endphp
        <div class="track-steps">
            @foreach($steps as $i => $step)
            @php
                $stepNum = $i + 1;
                $done    = $stepNum < $currentStep;
                $active  = $stepNum === $currentStep;
            @endphp
            <div class="track-step {{ $done ? 'done' : ($active ? 'active' : '') }}">
                <div class="track-step-icon">
                    @if($done)
                    <i class="bi bi-check-lg"></i>
                    @else
                    <i class="bi bi-{{ $step['icon'] }}"></i>
                    @endif
                </div>
                <div class="track-step-label d-none d-md-block">{{ $step['label'] }}</div>
            </div>
            @endforeach
        </div>
    </div>
</div>

<div class="row g-4">
<div class="col-lg-4">
  {{-- Customer --}}
  <div class="card mb-4">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">Customer</h6></div>
    <div class="card-body px-4 py-3">
        <div class="d-flex align-items-center gap-3 mb-3">
            <img src="https://ui-avatars.com/api/?name={{ urlencode($shipment->customer->name) }}&background=1a56db&color=fff&size=44" style="width:44px;height:44px;border-radius:12px;">
            <div>
                <a href="{{ route('customers.show', $shipment->customer) }}" class="fw-600 text-decoration-none" style="font-size:.9rem;">{{ $shipment->customer->name }}</a>
                <div style="font-size:.75rem;color:var(--crm-muted);">{{ $shipment->customer->mobile }}</div>
            </div>
        </div>
        @if($shipment->customer->whatsapp)
        <a href="https://wa.me/{{ preg_replace('/\D/','',$shipment->customer->whatsapp) }}" target="_blank" class="btn btn-sm w-100" style="background:#25d366;color:#fff;border:none;">
            <i class="bi bi-whatsapp me-1"></i>WhatsApp Customer
        </a>
        @endif
    </div>
  </div>

  {{-- Shipment Info --}}
  <div class="card mb-4">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">Shipment Info</h6></div>
    <div class="card-body px-4 py-3">
        @php $infoRows = [
            ['Type', $shipment->shipment_type === 'air' ? '✈ Air Cargo' : '🚢 Sea Cargo'],
            ['Origin', $shipment->origin_city.', China'],
            ['Destination', $shipment->destination_city.', Pakistan'],
            ['Weight', $shipment->weight_kg ? $shipment->weight_kg.' kg' : '—'],
            ['Volume', $shipment->cbm ? $shipment->cbm.' m³' : '—'],
            ['Pieces', $shipment->pieces ?? '—'],
            ['Departure', $shipment->departure_date?->format('d M Y') ?? '—'],
            ['Est. Arrival', $shipment->estimated_arrival?->format('d M Y') ?? '—'],
            ['Assigned To', $shipment->assignedTo?->name ?? 'Unassigned'],
        ]; @endphp
        @foreach($infoRows as [$label,$value])
        <div class="d-flex justify-content-between py-2 border-bottom" style="font-size:.82rem;">
            <span style="color:var(--crm-muted);">{{ $label }}</span>
            <span class="fw-600">{{ $value }}</span>
        </div>
        @endforeach
    </div>
  </div>

  {{-- Cost Breakdown --}}
  <div class="card mb-4">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">Cost Breakdown</h6></div>
    <div class="card-body px-4 py-3">
        @php $costs = [
            ['Freight','freight_cost'],
            ['Customs','customs_cost'],
            ['Handling','handling_cost'],
            ['Delivery','delivery_cost'],
        ]; @endphp
        @foreach($costs as [$label,$field])
        @if($shipment->$field > 0)
        <div class="d-flex justify-content-between py-2 border-bottom" style="font-size:.82rem;">
            <span style="color:var(--crm-muted);">{{ $label }}</span>
            <span>PKR {{ number_format($shipment->$field) }}</span>
        </div>
        @endif
        @endforeach
        <div class="d-flex justify-content-between py-3" style="font-size:.9rem;">
            <span class="fw-600">Total</span>
            <span class="fw-600" style="color:var(--crm-primary);">PKR {{ number_format($shipment->total_cost) }}</span>
        </div>
    </div>
  </div>

  {{-- Quick Status Update --}}
  <div class="card">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">Update Status</h6></div>
    <div class="card-body px-4 py-3">
        <select id="qs" class="form-select form-select-sm mb-2">
            @foreach(['pending'=>'Pending','in_warehouse'=>'In Warehouse','in_transit'=>'In Transit','customs_clearance'=>'Customs Clearance','out_for_delivery'=>'Out for Delivery','delivered'=>'Delivered','cancelled'=>'Cancelled'] as $v=>$l)
            <option value="{{ $v }}" {{ $shipment->status===$v?'selected':'' }}>{{ $l }}</option>
            @endforeach
        </select>
        <input type="text" id="qloc" class="form-control form-control-sm mb-2" placeholder="Current location...">
        <textarea id="qn" class="form-control form-control-sm mb-2" rows="2" placeholder="Notes..."></textarea>
        <button class="btn btn-crm btn-sm w-100" onclick="quickShipStatus()">Update Status</button>
    </div>
  </div>
</div>

<div class="col-lg-8">
  {{-- Cargo Description --}}
  @if($shipment->cargo_description)
  <div class="card mb-4">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">Cargo Description</h6></div>
    <div class="card-body px-4 py-3" style="font-size:.88rem;line-height:1.7;">{{ $shipment->cargo_description }}</div>
  </div>
  @endif

  {{-- Status Timeline --}}
  <div class="card">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">Shipment Timeline</h6></div>
    <div class="card-body px-4 py-3">
        @forelse($shipment->history as $h)
        <div class="d-flex gap-3 mb-3">
            <div style="flex-shrink:0;width:36px;text-align:center;">
                <div style="width:12px;height:12px;border-radius:50%;background:{{ in_array($h->new_status,['delivered']) ? '#10b981' : 'var(--crm-primary)' }};margin:4px auto;"></div>
                @if(!$loop->last)<div style="width:2px;height:calc(100% + 8px);background:var(--crm-border);margin:0 auto;"></div>@endif
            </div>
            <div class="flex-grow-1 pb-3">
                <div class="d-flex align-items-center gap-2 mb-1">
                    @if($h->old_status)<span class="badge bg-secondary" style="font-size:.7rem;">{{ str_replace('_',' ',ucfirst($h->old_status)) }}</span>
                    <i class="bi bi-arrow-right" style="font-size:.7rem;color:var(--crm-muted);"></i>@endif
                    <span class="badge bg-primary" style="font-size:.7rem;">{{ str_replace('_',' ',ucfirst($h->new_status)) }}</span>
                </div>
                @if($h->location)<div style="font-size:.82rem;font-weight:600;color:var(--crm-text);"><i class="bi bi-geo-alt me-1 text-primary"></i>{{ $h->location }}</div>@endif
                @if($h->notes)<div style="font-size:.78rem;color:var(--crm-muted);">{{ $h->notes }}</div>@endif
                <div style="font-size:.72rem;color:var(--crm-muted);margin-top:3px;">{{ $h->changedBy?->name }} • {{ \Carbon\Carbon::parse($h->created_at)->format('d M Y, H:i') }}</div>
            </div>
        </div>
        @empty
        <div class="text-center py-3" style="color:var(--crm-muted);">No history yet</div>
        @endforelse
    </div>
  </div>
</div>
</div>
@endsection

@push('scripts')
<script>
function quickShipStatus() {
    $.ajax({
        url: '/shipments/{{ $shipment->id }}/status',
        method: 'PATCH',
        data: {
            status: document.getElementById('qs').value,
            location: document.getElementById('qloc').value,
            notes: document.getElementById('qn').value,
        },
        success: () => location.reload(),
        error: () => alert('Failed to update.')
    });
}
</script>
@endpush
