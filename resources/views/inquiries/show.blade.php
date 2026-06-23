@extends('layouts.app')
@section('title', $inquiry->inquiry_number)
@section('content')

<div class="page-header">
    <div>
        <div class="d-flex align-items-center gap-3">
            <h1 class="page-title mb-0">{{ $inquiry->inquiry_number }}</h1>
            <span class="badge bg-{{ $inquiry->status_color }} fs-6">{{ $inquiry->status_label }}</span>
        </div>
        <p class="page-subtitle">{{ $inquiry->customer->name }} • Created {{ $inquiry->created_at->format('d M Y') }}</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('quotations.from-inquiry', $inquiry) }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-file-earmark-plus me-1"></i>Create Quotation
        </a>
        <a href="{{ route('inquiries.edit', $inquiry) }}" class="btn btn-crm btn-sm">
            <i class="bi bi-pencil me-1"></i>Edit
        </a>
    </div>
</div>

<div class="row g-4">
<div class="col-lg-4">
  {{-- Customer Info --}}
  <div class="card mb-4">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">Customer</h6></div>
    <div class="card-body px-4 py-3">
      <div class="d-flex align-items-center gap-3 mb-3">
        <img src="https://ui-avatars.com/api/?name={{ urlencode($inquiry->customer->name) }}&background=1a56db&color=fff&size=44" style="width:44px;height:44px;border-radius:12px;">
        <div>
          <a href="{{ route('customers.show', $inquiry->customer) }}" class="fw-600 text-decoration-none" style="font-size:.9rem;">{{ $inquiry->customer->name }}</a>
          <div style="font-size:.75rem;color:var(--crm-muted);">{{ $inquiry->customer->customer_code }}</div>
        </div>
      </div>
      <div class="d-flex align-items-center gap-2 mb-2" style="font-size:.83rem;">
        <i class="bi bi-phone text-primary"></i> {{ $inquiry->customer->mobile }}
      </div>
      @if($inquiry->customer->whatsapp)
      <div class="d-flex align-items-center gap-2 mb-2" style="font-size:.83rem;color:#25d366;">
        <i class="bi bi-whatsapp"></i>
        <a href="https://wa.me/{{ preg_replace('/\D/','',$inquiry->customer->whatsapp) }}" target="_blank" style="color:inherit;text-decoration:none;">{{ $inquiry->customer->whatsapp }}</a>
      </div>
      @endif
      <div class="d-flex align-items-center gap-2 mt-2" style="font-size:.82rem;color:var(--crm-muted);">
        <i class="bi bi-geo-alt"></i> {{ $inquiry->customer->city ?? 'N/A' }}
      </div>
    </div>
  </div>

  {{-- Inquiry Info --}}
  <div class="card mb-4">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">Inquiry Details</h6></div>
    <div class="card-body px-4 py-3">
      @php $rows = [
        ['label'=>'Service','value'=> $inquiry->service_type==='air_cargo' ? '✈ Air Cargo' : '🚢 Sea Cargo'],
        ['label'=>'Origin','value'=> $inquiry->origin_city ?? '—'],
        ['label'=>'Destination','value'=> $inquiry->destination_city ?? '—'],
        ['label'=>'Est. Weight','value'=> $inquiry->estimated_weight ? $inquiry->estimated_weight.' kg' : '—'],
        ['label'=>'Est. CBM','value'=> $inquiry->estimated_cbm ? $inquiry->estimated_cbm.' m³' : '—'],
        ['label'=>'Priority','value'=> ucfirst($inquiry->priority)],
        ['label'=>'Assigned To','value'=> $inquiry->assignedTo?->name ?? 'Unassigned'],
      ]; @endphp
      @foreach($rows as $r)
      <div class="d-flex justify-content-between py-2 border-bottom" style="font-size:.83rem;">
        <span style="color:var(--crm-muted);">{{ $r['label'] }}</span>
        <span class="fw-600 text-end" style="max-width:60%;">{{ $r['value'] }}</span>
      </div>
      @endforeach
    </div>
  </div>

  {{-- Follow-up --}}
  @if($inquiry->follow_up_date)
  <div class="card mb-4" style="{{ $inquiry->follow_up_date->isToday() ? 'border-color:#f59e0b;' : '' }}">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600"><i class="bi bi-alarm me-2 text-warning"></i>Follow-up</h6></div>
    <div class="card-body px-4 py-3">
      <div class="fw-600" style="font-size:.9rem;">{{ $inquiry->follow_up_date->format('l, d F Y') }}</div>
      @if($inquiry->follow_up_time)<div style="font-size:.82rem;color:var(--crm-muted);">at {{ $inquiry->follow_up_time }}</div>@endif
      @if($inquiry->follow_up_notes)<div class="mt-2 p-2 rounded" style="background:#fef9c3;font-size:.8rem;">{{ $inquiry->follow_up_notes }}</div>@endif
    </div>
  </div>
  @endif

  {{-- Quick Status Update --}}
  <div class="card">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">Update Status</h6></div>
    <div class="card-body px-4 py-3">
      <div class="mb-2">
        <select id="quickStatus" class="form-select form-select-sm mb-2">
          @foreach(['new_lead'=>'New Lead','follow_up'=>'Follow Up','quotation_sent'=>'Quotation Sent','negotiation'=>'Negotiation','confirmed'=>'Confirmed','lost'=>'Lost'] as $v=>$l)
          <option value="{{ $v }}" {{ $inquiry->status===$v?'selected':'' }}>{{ $l }}</option>
          @endforeach
        </select>
        <textarea id="quickNotes" class="form-control form-control-sm mb-2" rows="2" placeholder="Notes (optional)..."></textarea>
        <button class="btn btn-crm btn-sm w-100" onclick="quickUpdateStatus()">Update Status</button>
      </div>
    </div>
  </div>
</div>

<div class="col-lg-8">
  {{-- Cargo Description --}}
  @if($inquiry->cargo_description)
  <div class="card mb-4">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">Cargo Description</h6></div>
    <div class="card-body px-4 py-3" style="font-size:.88rem;line-height:1.7;">{{ $inquiry->cargo_description }}</div>
  </div>
  @endif

  {{-- Linked Quotations --}}
  <div class="card mb-4">
    <div class="card-header py-3 px-4 d-flex justify-content-between">
      <h6 class="mb-0 fw-600">Quotations ({{ $inquiry->quotations->count() }})</h6>
      <a href="{{ route('quotations.from-inquiry', $inquiry) }}" class="btn btn-sm btn-outline-primary">
        <i class="bi bi-plus me-1"></i>Create Quotation
      </a>
    </div>
    <div class="card-body p-0">
      @forelse($inquiry->quotations as $qt)
      <div class="d-flex align-items-center gap-3 px-4 py-3 border-bottom">
        <div style="width:38px;height:38px;border-radius:9px;background:rgba(245,158,11,.1);color:#f59e0b;display:flex;align-items:center;justify-content:center;flex-shrink:0;"><i class="bi bi-file-earmark-text"></i></div>
        <div class="flex-grow-1">
          <div class="fw-600" style="font-size:.85rem;">{{ $qt->quotation_number }}</div>
          <div style="font-size:.75rem;color:var(--crm-muted);">PKR {{ number_format($qt->total_amount) }} • Valid: {{ $qt->validity_date?->format('d M Y') ?? 'N/A' }}</div>
        </div>
        <div class="d-flex align-items-center gap-2">
          <span class="badge bg-{{ $qt->status_color }}">{{ ucfirst($qt->status) }}</span>
          <a href="{{ route('quotations.show', $qt) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
          <a href="{{ route('quotations.pdf', $qt) }}" class="btn btn-sm btn-outline-danger"><i class="bi bi-file-pdf"></i></a>
        </div>
      </div>
      @empty
      <div class="text-center py-4" style="color:var(--crm-muted);font-size:.85rem;">No quotations yet</div>
      @endforelse
    </div>
  </div>

  {{-- History Timeline --}}
  <div class="card">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">Activity History</h6></div>
    <div class="card-body px-4 py-3">
      @forelse($inquiry->history as $h)
      <div class="d-flex gap-3 mb-3">
        <div style="width:32px;flex-shrink:0;text-align:center;">
          <div style="width:10px;height:10px;border-radius:50%;background:var(--crm-primary);margin:5px auto;"></div>
          @if(!$loop->last)<div style="width:2px;height:calc(100% + 8px);background:var(--crm-border);margin:0 auto;"></div>@endif
        </div>
        <div class="flex-grow-1 pb-3">
          <div style="font-size:.82rem;font-weight:600;">
            @if($h->old_status)
              <span class="badge bg-secondary me-1">{{ str_replace('_',' ',ucfirst($h->old_status)) }}</span>
              <i class="bi bi-arrow-right text-muted mx-1" style="font-size:.7rem;"></i>
            @endif
            <span class="badge bg-primary">{{ str_replace('_',' ',ucfirst($h->new_status)) }}</span>
          </div>
          @if($h->notes)<div style="font-size:.78rem;color:var(--crm-text);margin-top:4px;">{{ $h->notes }}</div>@endif
          <div style="font-size:.72rem;color:var(--crm-muted);margin-top:4px;">
            {{ $h->changedBy?->name }} • {{ \Carbon\Carbon::parse($h->created_at)->format('d M Y, H:i') }}
          </div>
        </div>
      </div>
      @empty
      <div class="text-center py-3" style="color:var(--crm-muted);font-size:.85rem;">No history yet</div>
      @endforelse
    </div>
  </div>
</div>
</div>
@endsection

@push('scripts')
<script>
function quickUpdateStatus() {
    const status = document.getElementById('quickStatus').value;
    const notes  = document.getElementById('quickNotes').value;
    $.ajax({
        url: '/inquiries/{{ $inquiry->id }}/status',
        method: 'PATCH',
        data: { status, notes },
        success: () => location.reload(),
        error: () => alert('Failed to update status.')
    });
}
</script>
@endpush
