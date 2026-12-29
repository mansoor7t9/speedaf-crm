@extends('layouts.app')
@section('title','Settings')
@section('content')
<div class="page-header">
    <div><h1 class="page-title">Settings</h1><p class="page-subtitle">System configuration and preferences</p></div>
  @if(auth()->user()->isHQ())
    <a class="btn btn-crm" href="{{ route('hr.attendance') }}"><i class="bi bi-fingerprint me-1"></i>Hikvision attendance</a>
  @endif
</div>
<div class="row g-4">
<div class="col-lg-8">
  <div class="card mb-4">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600"><i class="bi bi-palette-fill me-2" style="color:#ff8300;"></i>Branding — Logo &amp; Login Page</h6></div>
    <div class="card-body px-4 py-4">
      <form action="{{ route('settings.branding') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="row g-4">
          <div class="col-md-6">
            <label class="form-label fw-600">App Logo</label>
            <p style="font-size:.78rem;color:var(--crm-muted);margin-top:-4px;">Used in the sidebar and login page. Square image recommended (PNG/SVG, transparent background), max 2MB.</p>
            @php $logoPath = \App\Models\Setting::get('app_logo_path'); @endphp
            @if($logoPath)
            <div class="d-flex align-items-center gap-3 mb-2">
                <img src="{{ asset('storage/'.$logoPath) }}" style="width:64px;height:64px;object-fit:contain;border:1px solid #e2e8f0;border-radius:10px;padding:6px;background:#fff;">
                <label class="d-flex align-items-center gap-1" style="font-size:.78rem;color:#ef4444;cursor:pointer;">
                    <input type="checkbox" name="remove_logo" value="1"> Remove current logo
                </label>
            </div>
            @endif
            <input type="file" name="app_logo" class="form-control" accept="image/png,image/jpeg,image/svg+xml">
          </div>
          <div class="col-md-6">
            <label class="form-label fw-600">Login Page Background Image</label>
            <p style="font-size:.78rem;color:var(--crm-muted);margin-top:-4px;">Shown on the right side of the login screen. Portrait/tall image works best, max 5MB.</p>
            @php $bgPath = \App\Models\Setting::get('login_bg_path'); @endphp
            @if($bgPath)
            <div class="d-flex align-items-center gap-3 mb-2">
                <img src="{{ asset('storage/'.$bgPath) }}" style="width:64px;height:64px;object-fit:cover;border:1px solid #e2e8f0;border-radius:10px;">
                <label class="d-flex align-items-center gap-1" style="font-size:.78rem;color:#ef4444;cursor:pointer;">
                    <input type="checkbox" name="remove_login_bg" value="1"> Remove current image
                </label>
            </div>
            @endif
            <input type="file" name="login_bg" class="form-control" accept="image/png,image/jpeg">
          </div>
          <div class="col-md-6">
            <label class="form-label fw-600">Login Headline</label>
            <input type="text" name="login_headline" class="form-control" placeholder="Welcome Back!" value="{{ \App\Models\Setting::get('login_headline') }}">
          </div>
          <div class="col-md-6">
            <label class="form-label fw-600">Login Subtext</label>
            <input type="text" name="login_subtext" class="form-control" placeholder="Sign in to your account and continue managing your logistics operations." value="{{ \App\Models\Setting::get('login_subtext') }}">
          </div>
          <div class="col-12">
            <button type="submit" class="btn" style="background:#ff8300;color:#fff;"><i class="bi bi-check-circle-fill me-2"></i>Save Branding</button>
            <a href="{{ route('login') }}" target="_blank" class="btn btn-outline-secondary"><i class="bi bi-eye me-2"></i>Preview Login Page</a>
          </div>
        </div>
      </form>
    </div>
  </div>
  <div class="card mb-4">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600"><i class="bi bi-building me-2 text-primary"></i>Company Information</h6></div>
    <div class="card-body px-4 py-4">
      <form action="{{ route('settings.update') }}" method="POST">
      @csrf
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label fw-600">Company Name</label>
          <input type="text" name="company_name" class="form-control" value="{{ $settings['company_name'] ?? '' }}">
        </div>
        <div class="col-md-6">
          <label class="form-label fw-600">Company Phone</label>
          <input type="text" name="company_phone" class="form-control" value="{{ $settings['company_phone'] ?? '' }}">
        </div>
        <div class="col-md-6">
          <label class="form-label fw-600">Company Email</label>
          <input type="email" name="company_email" class="form-control" value="{{ $settings['company_email'] ?? '' }}">
        </div>
        <div class="col-md-6">
          <label class="form-label fw-600">Default Currency</label>
          <select name="currency" class="form-select">
            <option value="PKR" {{ ($settings['currency']??'PKR')==='PKR'?'selected':'' }}>PKR — Pakistani Rupee</option>
            <option value="USD" {{ ($settings['currency']??'')==='USD'?'selected':'' }}>USD — US Dollar</option>
          </select>
        </div>
        <div class="col-12">
          <label class="form-label fw-600">Company Address</label>
          <textarea name="company_address" class="form-control" rows="2">{{ $settings['company_address'] ?? '' }}</textarea>
        </div>
        <div class="col-md-4">
          <label class="form-label fw-600">Quotation Prefix</label>
          <input type="text" name="quotation_prefix" class="form-control" value="{{ $settings['quotation_prefix'] ?? 'QT' }}">
        </div>
        <div class="col-md-4">
          <label class="form-label fw-600">Inquiry Prefix</label>
          <input type="text" name="inquiry_prefix" class="form-control" value="{{ $settings['inquiry_prefix'] ?? 'INQ' }}">
        </div>
        <div class="col-md-4">
          <label class="form-label fw-600">Quotation Validity (days)</label>
          <input type="number" name="quotation_validity_days" class="form-control" value="{{ $settings['quotation_validity_days'] ?? 7 }}">
        </div>
        <div class="col-12">
          <button type="submit" class="btn btn-crm"><i class="bi bi-check-circle-fill me-2"></i>Save Settings</button>
        </div>
      </div>
      </form>
    </div>
  </div>
</div>
<div class="col-lg-4">
  <div class="card mb-4">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600"><i class="bi bi-database me-2 text-success"></i>Database Backup</h6></div>
    <div class="card-body px-4 py-4">
      <p style="font-size:.85rem;color:var(--crm-muted);">Download a full backup of the MySQL database. Store it safely.</p>
      <form action="{{ route('settings.backup') }}" method="POST">
        @csrf
        <button type="submit" class="btn btn-success w-100"><i class="bi bi-download me-2"></i>Download Backup</button>
      </form>
    </div>
  </div>
  <div class="card">
    <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600"><i class="bi bi-info-circle me-2 text-info"></i>System Info</h6></div>
    <div class="card-body px-4 py-3">
      @php $rows = [
        ['PHP Version', phpversion()],
        ['Laravel Version', app()->version()],
        ['Environment', config('app.env')],
        ['Timezone', config('app.timezone')],
        ['Database', config('database.default')],
      ]; @endphp
      @foreach($rows as [$l,$v])
      <div class="d-flex justify-content-between py-2 border-bottom" style="font-size:.82rem;">
        <span style="color:var(--crm-muted);">{{ $l }}</span>
        <span class="fw-600">{{ $v }}</span>
      </div>
      @endforeach
    </div>
  </div>
</div>
</div>
@endsection
