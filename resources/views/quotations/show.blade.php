@extends('layouts.app')
@section('title', $quotation->quotation_number)
@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title mb-0">{{ $quotation->quotation_number }}</h1>
        <p class="page-subtitle">{{ $quotation->customer->name }} • {{ $quotation->origin_city }} → {{ $quotation->destination_city }}</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('quotations.pdf', $quotation) }}" class="btn btn-outline-danger btn-sm">
            <i class="bi bi-file-pdf me-1"></i>Export PDF
        </a>
        <a href="{{ route('quotations.edit', $quotation) }}" class="btn btn-crm btn-sm">
            <i class="bi bi-pencil me-1"></i>Edit
        </a>
    </div>
</div>

<div class="row g-4">
<div class="col-lg-4">
  <div class="card mb-4">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">Quotation Info</h6></div>
    <div class="card-body px-4 py-3">
      @php $rows = [
        ['Number',$quotation->quotation_number],
        ['Service', $quotation->service_type==='air_cargo' ? '✈ Air Cargo' : '🚢 Sea Cargo'],
        ['Origin',$quotation->origin_city.', China'],
        ['Destination',$quotation->destination_city.', Pakistan'],
        ['Transit',$quotation->transit_days ? $quotation->transit_days.' days' : '—'],
        ['Valid Until',$quotation->validity_date?->format('d M Y') ?? '—'],
        ['Created By',$quotation->createdBy?->name ?? '—'],
        ['Created On',$quotation->created_at->format('d M Y')],
      ]; @endphp
      @foreach($rows as [$l,$v])
      <div class="d-flex justify-content-between py-2 border-bottom" style="font-size:.82rem;">
        <span style="color:var(--crm-muted);">{{ $l }}</span>
        <span class="fw-600 text-end">{{ $v }}</span>
      </div>
      @endforeach
      <div class="mt-3">
        <label class="form-label fw-600" style="font-size:.8rem;">Update Status</label>
        <select class="form-select form-select-sm" id="qtStatus">
          @foreach(['draft'=>'Draft','sent'=>'Sent','accepted'=>'Accepted','rejected'=>'Rejected','expired'=>'Expired'] as $v=>$l)
          <option value="{{ $v }}" {{ $quotation->status===$v?'selected':'' }}>{{ $l }}</option>
          @endforeach
        </select>
        <button class="btn btn-crm btn-sm w-100 mt-2" onclick="updateQtStatus()">Update</button>
      </div>
    </div>
  </div>

  <div class="card mb-4" style="border:2px solid var(--crm-primary);">
    <div class="card-body px-4 py-4 text-center">
      <div style="font-size:.8rem;color:var(--crm-muted);">TOTAL AMOUNT</div>
      <div style="font-size:2rem;font-weight:800;color:var(--crm-primary);">PKR {{ number_format($quotation->total_amount) }}</div>
      <span class="badge bg-{{ $quotation->status_color }} mt-2">{{ ucfirst($quotation->status) }}</span>
    </div>
  </div>
</div>

<div class="col-lg-8">
  {{-- Cost Breakdown --}}
  <div class="card mb-4">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">Cost Breakdown</h6></div>
    <div class="card-body px-4 py-3">
      @php $costs = [
        ['Freight Charges','freight_charges'],
        ['Customs Charges','customs_charges'],
        ['Handling Charges','handling_charges'],
        ['Delivery Charges','delivery_charges'],
        ['Other Charges','other_charges'],
      ]; @endphp
      @foreach($costs as [$label,$field])
      @if($quotation->$field > 0)
      <div class="d-flex justify-content-between py-3 border-bottom" style="font-size:.88rem;">
        <span>{{ $label }}</span>
        <span class="fw-600">PKR {{ number_format($quotation->$field) }}</span>
      </div>
      @endif
      @endforeach
      @if($quotation->discount > 0)
      <div class="d-flex justify-content-between py-3 border-bottom text-success" style="font-size:.88rem;">
        <span>Discount</span>
        <span class="fw-600">- PKR {{ number_format($quotation->discount) }}</span>
      </div>
      @endif
      <div class="d-flex justify-content-between py-3" style="font-size:1rem;">
        <span class="fw-600">Total Amount</span>
        <span class="fw-600" style="color:var(--crm-primary);font-size:1.1rem;">PKR {{ number_format($quotation->total_amount) }}</span>
      </div>
    </div>
  </div>

  @if($quotation->service_type === 'air_cargo' && $quotation->chargeable_weight)
  <div class="card mb-4">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">Air Cargo Details</h6></div>
    <div class="card-body px-4 py-3 row g-3">
      @if($quotation->weight_kg)<div class="col-md-4"><div style="font-size:.72rem;color:var(--crm-muted);">Actual Weight</div><div class="fw-600">{{ $quotation->weight_kg }} kg</div></div>@endif
      @if($quotation->chargeable_weight)<div class="col-md-4"><div style="font-size:.72rem;color:var(--crm-muted);">Chargeable Weight</div><div class="fw-600">{{ $quotation->chargeable_weight }} kg</div></div>@endif
      @if($quotation->rate_per_kg)<div class="col-md-4"><div style="font-size:.72rem;color:var(--crm-muted);">Rate / kg</div><div class="fw-600">PKR {{ number_format($quotation->rate_per_kg) }}</div></div>@endif
    </div>
  </div>
  @endif

  @if($quotation->terms_conditions)
  <div class="card mb-4">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">Terms & Conditions</h6></div>
    <div class="card-body px-4 py-3" style="font-size:.83rem;line-height:1.8;white-space:pre-line;">{{ $quotation->terms_conditions }}</div>
  </div>
  @endif

  @if($quotation->notes)
  <div class="card">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">Internal Notes</h6></div>
    <div class="card-body px-4 py-3" style="font-size:.83rem;">{{ $quotation->notes }}</div>
  </div>
  @endif
</div>
</div>
@endsection
@push('scripts')
<script>
function updateQtStatus() {
    $.ajax({
        url: '/quotations/{{ $quotation->id }}/status',
        method: 'PATCH',
        data: { status: document.getElementById('qtStatus').value },
        success: () => { location.reload(); },
        error: () => alert('Failed to update.')
    });
}
</script>
@endpush
