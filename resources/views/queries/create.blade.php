@extends('layouts.app')
@section('title','New '.strtoupper($type).' Query')
@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">New {{ ucfirst($type) }} Query</h1>
        <p class="page-subtitle">Add a lead from online or offline market</p>
    </div>
    <a href="{{ route('queries.index', $type) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<form action="{{ route('queries.store', $type) }}" method="POST">
@csrf
<div class="row g-3">
<div class="col-lg-7">

{{-- Customer Details --}}
<div class="card mb-3" style="border-radius:14px;overflow:hidden;">
    <div class="card-header py-2 px-4" style="background:#f8fafc;">
        <h6 class="mb-0 fw-600" style="font-size:.82rem;"><i class="bi bi-person-vcard-fill me-2" style="color:#ff8300;"></i>Customer Details</h6>
    </div>
    <div class="card-body px-4 py-4">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label fw-600" style="font-size:.82rem;">Customer Name *</label>
                <input type="text" name="customer_name" class="form-control" placeholder="Full name" required>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-600" style="font-size:.82rem;">Mobile Number *</label>
                <input type="text" name="mobile" class="form-control" placeholder="03XX-XXXXXXX" required>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-600" style="font-size:.82rem;">WhatsApp</label>
                <input type="text" name="whatsapp" class="form-control" placeholder="Same as mobile if blank">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-600" style="font-size:.82rem;">City</label>
                <select name="city" class="form-select">
                    <option value="">Select city</option>
                    <option>Karachi</option><option>Lahore</option><option>Islamabad</option><option>Rawalpindi</option>
                    <option>Faisalabad</option><option>Multan</option><option>Peshawar</option><option>Quetta</option>
                    <option>Sialkot</option><option>Gujranwala</option><option>Hyderabad</option><option>Bahawalpur</option>
                    <option>Sargodha</option><option>Sukkur</option><option>Larkana</option><option>Sheikhupura</option>
                    <option>Jhang</option><option>Rahim Yar Khan</option><option>Gujrat</option><option>Mardan</option>
                    <option>Kasur</option><option>Dera Ghazi Khan</option><option>Sahiwal</option><option>Nawabshah</option>
                    <option>Okara</option><option>Mingora</option><option>Mirpur Khas</option><option>Chiniot</option>
                    <option>Kamoke</option><option>Hafizabad</option><option>Kohat</option><option>Jacobabad</option>
                    <option>Shikarpur</option><option>Muzaffargarh</option><option>Khanpur</option><option>Gojra</option>
                    <option>Mandi Bahauddin</option><option>Abbottabad</option><option>Turbat</option><option>Dadu</option>
                    <option>Bahawalnagar</option><option>Khairpur</option><option>Khuzdar</option><option>Pakpattan</option>
                    <option>Tando Allahyar</option><option>Vehari</option><option>Daska</option><option>Nowshera</option>
                    <option>Swabi</option><option>Wah Cantt</option><option>Dera Ismail Khan</option><option>Kot Addu</option>
                    <option>Jaranwala</option><option>Khanewal</option><option>Charsadda</option><option>Sadiqabad</option>
                    <option>Ahmedpur East</option><option>Chishtian</option><option>Hasilpur</option><option>Attock</option>
                    <option>Muridke</option><option>Jatoi</option><option>Other</option>
                </select>
            </div>
        </div>
    </div>
</div>

{{-- Query Details --}}
<div class="card mb-3" style="border-radius:14px;overflow:hidden;">
    <div class="card-header py-2 px-4" style="background:#f8fafc;">
        <h6 class="mb-0 fw-600" style="font-size:.82rem;"><i class="bi bi-box-seam-fill me-2" style="color:#ff8300;"></i>Query Details</h6>
    </div>
    <div class="card-body px-4 py-4">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label fw-600" style="font-size:.82rem;">Source *</label>
                <select name="source" class="form-select" required>
                    <option value="social_media">Social Media</option>
                    <option value="offline">Offline Market</option>
                </select>
            </div>
            <div class="col-md-6 d-flex align-items-end">
                <div class="form-check" style="background:#f8fafc;padding:10px 16px;border-radius:8px;width:100%;">
                    <input type="checkbox" name="is_first_time" id="is_first_time" class="form-check-input" value="1">
                    <label class="form-check-label fw-600" for="is_first_time" style="font-size:.82rem;">
                        First time importing goods
                    </label>
                </div>
            </div>
            <div class="col-md-6 d-flex align-items-end">
                <div class="form-check" style="background:#fff7ed;padding:10px 16px;border-radius:8px;width:100%;border:1.5px solid #fed7aa;">
                    <input type="checkbox" name="is_priority" id="is_priority" class="form-check-input" value="1">
                    <label class="form-check-label fw-700" for="is_priority" style="font-size:.82rem;color:#c2410c;">
                        <i class="bi bi-star-fill me-1"></i>Priority Client
                    </label>
                </div>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-600" style="font-size:.82rem;">Expected CBM</label>
                <input type="number" name="expected_cbm" class="form-control" placeholder="0.00" step="0.01">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-600" style="font-size:.82rem;">Expected Weight (kg)</label>
                <input type="number" name="expected_weight" class="form-control" placeholder="0.00" step="0.01">
            </div>
            <div class="col-12">
                <label class="form-label fw-600" style="font-size:.82rem;">Customer Message / Query</label>
                <textarea name="message" class="form-control" rows="3" placeholder="What did the customer ask about?"></textarea>
            </div>
        </div>
    </div>
</div>

</div>

<div class="col-lg-5">
    <div class="card mb-3" style="border-radius:14px;overflow:hidden;border:2px solid {{ $type==='air'?'#ff8300':'#0ea5e9' }};">
        <div class="card-header py-3 px-4" style="background:{{ $type==='air'?'#ff8300':'#0ea5e9' }};">
            <h6 class="mb-0 fw-700 text-white"><i class="bi bi-person-badge-fill me-2"></i>Assign Chat Person</h6>
        </div>
        <div class="card-body px-4 py-3">
            <label class="form-label fw-600" style="font-size:.82rem;">Who will handle this customer?</label>
            <select name="assigned_to" class="form-select">
                <option value="">Leave unassigned for now</option>
                @foreach($employees as $emp)
                <option value="{{ $emp->id }}">{{ $emp->name }} — {{ ucfirst($emp->role) }}</option>
                @endforeach
            </select>
            <div style="font-size:.72rem;color:#94a3b8;margin-top:8px;">
                Selected person will see this query in their assigned list.
            </div>
        </div>
    </div>

    <button type="submit" class="btn btn-crm w-100" style="padding:12px;">
        <i class="bi bi-check-circle-fill me-2"></i>Save Query
    </button>
</div>

</div>
</form>

@endsection
