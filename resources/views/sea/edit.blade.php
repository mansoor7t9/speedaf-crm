@extends('layouts.app')
@section('title','Edit Sea Order')
@section('content')

<div class="page-header">
    <div><h1 class="page-title">Edit — {{ $sea->order_number }}</h1></div>
    <a href="{{ route('sea.show', $sea) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<form action="{{ route('sea.update', $sea) }}" method="POST">
@csrf @method('PUT')
<div class="row g-3">
<div class="col-lg-8">

    <div class="card mb-3" style="border-radius:12px;overflow:hidden;">
        <div class="card-header py-2 px-4" style="background:#f8fafc;">
            <h6 class="mb-0 fw-600" style="font-size:.82rem;">Cargo Details</h6>
        </div>
        <div class="card-body px-4 py-3">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-600" style="font-size:.78rem;">China Warehouse</label>
                    <select name="origin_city" class="form-select form-select-sm">
                        @foreach(['Yiwu','Foshan','Guangzhou','Shenzhen','Shanghai','Ningbo','Tianjin','Qingdao','Dongguan','Hangzhou'] as $w)
                        <option {{ $sea->origin_city===$w?'selected':'' }}>{{ $w }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-600" style="font-size:.78rem;">Destination</label>
                    <select name="destination_city" class="form-select form-select-sm">
                        <option {{ $sea->destination_city==='Karachi'?'selected':'' }}>Karachi</option>
                        <option {{ $sea->destination_city==='Port Qasim'?'selected':'' }}>Port Qasim</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-600" style="font-size:.78rem;">ETA</label>
                    <input type="date" name="eta_date" class="form-control form-control-sm" value="{{ $sea->eta_date?->format('Y-m-d') }}">
                </div>
                <div class="col-12">
                    <label class="form-label fw-600" style="font-size:.78rem;">Cargo Description</label>
                    <textarea name="cargo_description" class="form-control form-control-sm" rows="2">{{ $sea->cargo_description }}</textarea>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-3" style="border-radius:12px;overflow:hidden;">
        <div class="px-3 py-2" style="background:#f8fafc;font-weight:800;font-size:.82rem;color:#0f172a;"><i class="bi bi-box-seam me-2" style="color:#ff8300;"></i>Shipping Information (Sender)</div>
        <div class="row g-3 p-3">
            <div class="col-md-6">
                <label class="form-label fw-600" style="font-size:.78rem;">Shipper Name</label>
                <input type="text" name="shipper_name" class="form-control form-control-sm" value="{{ $sea->shipper_name }}">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-600" style="font-size:.78rem;">Shipper Telephone</label>
                <input type="text" name="shipper_phone" class="form-control form-control-sm" value="{{ $sea->shipper_phone }}">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-600" style="font-size:.78rem;">Shipper E-mail</label>
                <input type="email" name="shipper_email" class="form-control form-control-sm" value="{{ $sea->shipper_email }}">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-600" style="font-size:.78rem;">Shipper Address</label>
                <input type="text" name="shipper_address" class="form-control form-control-sm" value="{{ $sea->shipper_address }}">
            </div>
        </div>
    </div>

    <div class="card mb-3" style="border-radius:12px;overflow:hidden;">
        <div class="card-header py-2 px-4 d-flex justify-content-between align-items-center" style="background:#f8fafc;">
            <h6 class="mb-0 fw-600" style="font-size:.82rem;">Items</h6>
            <button type="button" onclick="addItem()" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size:.75rem;"><i class="bi bi-plus me-1"></i>Add</button>
        </div>
        <div class="card-body p-0" id="itemsContainer">
            @foreach($sea->items as $i => $item)
            <div class="d-flex gap-2 align-items-center px-4 py-2 border-bottom item-row">
                <input type="hidden" name="items[{{ $i }}][id]" value="{{ $item->id }}">
                <div style="flex:3;"><input type="text" name="items[{{ $i }}][product_name]" class="form-control form-control-sm" value="{{ $item->product_name }}" required></div>
                <div style="flex:2;"><input type="text" name="items[{{ $i }}][china_tracking_number]" class="form-control form-control-sm" value="{{ $item->china_tracking_number }}" placeholder="CN tracking"></div>
                <div style="width:28px;"><button type="button" onclick="removeItem(this)" style="width:26px;height:26px;border-radius:6px;border:1px solid #fca5a5;background:#fff;color:#ef4444;cursor:pointer;"><i class="bi bi-x"></i></button></div>
            </div>
            @endforeach
        </div>
    </div>

</div>
<div class="col-lg-4">
    <div class="card mb-3" style="border-radius:12px;overflow:hidden;">
        <div class="card-header py-2 px-4" style="background:#ff8300;">
            <h6 class="mb-0 fw-700 text-white" style="font-size:.82rem;">Sales Person</h6>
        </div>
        <div class="card-body px-4 py-3">
            <select name="assigned_to" class="form-select form-select-sm">
                @foreach($employees as $emp)
                <option value="{{ $emp->id }}" {{ $sea->assigned_to==$emp->id?'selected':'' }}>{{ $emp->name }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <button type="submit" class="btn fw-600 w-100" style="background:#ff8300;color:#fff;border:none;padding:12px;border-radius:8px;">
        <i class="bi bi-check-circle-fill me-2"></i>Save Changes
    </button>
</div>
</div>
</form>

@push('scripts')
<script>
let idx = {{ $sea->items->count() }};
function addItem() {
    document.getElementById('itemsContainer').insertAdjacentHTML('beforeend',
        '<div class="d-flex gap-2 align-items-center px-4 py-2 border-bottom item-row">'+
        '<div style="flex:3;"><input type="text" name="items['+idx+'][product_name]" class="form-control form-control-sm" placeholder="Product" required></div>'+
        '<div style="flex:2;"><input type="text" name="items['+idx+'][china_tracking_number]" class="form-control form-control-sm" placeholder="CN tracking"></div>'+
        '<div style="width:28px;"><button type="button" onclick="removeItem(this)" style="width:26px;height:26px;border-radius:6px;border:1px solid #fca5a5;background:#fff;color:#ef4444;cursor:pointer;"><i class="bi bi-x"></i></button></div>'+
        '</div>');
    idx++;
}
function removeItem(btn) {
    if (document.querySelectorAll('.item-row').length<=1) { alert('At least one item!'); return; }
    btn.closest('.item-row').remove();
}
</script>
@endpush
@endsection
