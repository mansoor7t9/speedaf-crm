@extends('layouts.app')
@section('title','Order Invoice Settings')
@section('content')
<div style="max-width:760px;margin:0 auto;">
  <h4 style="font-weight:700;margin-bottom:4px;">Order Invoice Settings</h4>
  <p class="text-muted" style="font-size:.85rem;">Yeh details Air / Sea order page ke <b>Invoice</b> button se download hone wali PDF par chhapti hain.</p>
  @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
  @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
  <form method="POST" action="{{ route('order-invoice.settings.save') }}" enctype="multipart/form-data" class="card p-3">
    @csrf
    <div class="fw-semibold mb-1">Bank Account Details</div>
    <div class="row g-2">
      <div class="col-md-6"><label class="form-label">Bank Name</label><input name="bank_name" class="form-control" value="{{ old('bank_name', $s->bank_name) }}"></div>
      <div class="col-md-6"><label class="form-label">Account Title</label><input name="account_title" class="form-control" value="{{ old('account_title', $s->account_title) }}"></div>
      <div class="col-md-6"><label class="form-label">Account Number</label><input name="account_number" class="form-control" value="{{ old('account_number', $s->account_number) }}"></div>
      <div class="col-md-6"><label class="form-label">IBAN Number</label><input name="iban" class="form-control" value="{{ old('iban', $s->iban) }}"></div>
    </div>
    <label class="form-label fw-semibold mt-3">Payment Notice</label>
    <textarea name="payment_notice" rows="3" class="form-control">{{ old('payment_notice', $s->payment_notice) }}</textarea>
    <label class="form-label fw-semibold mt-3">Footer Note</label>
    <input type="text" name="footer_note" class="form-control" value="{{ old('footer_note', $s->footer_note) }}">
    <label class="form-label fw-semibold mt-3">Letter Pad (JPG / PNG, A4)</label>
    <input type="file" name="letterhead" accept="image/png,image/jpeg" class="form-control">
    <div class="form-text">{{ $s->letterhead_data ? 'Custom letter pad uploaded.' : 'Abhi CPLE ka default letter pad use ho raha hai.' }}</div>
    @if($s->letterhead_data)<label class="mt-1" style="font-size:.85rem;"><input type="checkbox" name="reset_letterhead" value="1"> Default letter pad par wapas jao</label>@endif
    <div class="row mt-3">
      <div class="col"><label class="form-label">Top margin (mm)</label><input type="number" name="margin_top" class="form-control" value="{{ old('margin_top', $s->margin_top) }}"></div>
      <div class="col"><label class="form-label">Bottom margin (mm)</label><input type="number" name="margin_bottom" class="form-control" value="{{ old('margin_bottom', $s->margin_bottom) }}"></div>
    </div>
    <div class="mt-3"><button class="btn btn-primary">Save</button></div>
  </form>
</div>
@endsection
