@extends('layouts.app')
@section('title',"Today's Follow-ups")
@section('content')
<div class="page-header">
    <div><h1 class="page-title">Today's Follow-ups</h1><p class="page-subtitle">{{ now()->format('l, d F Y') }} — {{ count($inquiries) }} pending follow-ups</p></div>
    <a href="{{ route('inquiries.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>All Inquiries</a>
</div>

@forelse($inquiries as $inq)
<div class="card mb-3" style="border-left:4px solid var(--crm-{{ $inq->priority==='high'?'danger':($inq->priority==='medium'?'accent':'success') ?? 'primary' }});">
  <div class="card-body px-4 py-3">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
      <div class="d-flex align-items-center gap-3">
        <img src="https://ui-avatars.com/api/?name={{ urlencode($inq->customer->name) }}&background=1a56db&color=fff&size=40" style="width:40px;height:40px;border-radius:10px;flex-shrink:0;">
        <div>
          <div class="fw-600">{{ $inq->customer->name }}</div>
          <div style="font-size:.78rem;color:var(--crm-muted);">{{ $inq->inquiry_number }} • {{ $inq->customer->mobile }}</div>
          @if($inq->follow_up_notes)
          <div style="font-size:.8rem;color:var(--crm-text);margin-top:4px;background:#fef9c3;padding:4px 8px;border-radius:6px;">📝 {{ $inq->follow_up_notes }}</div>
          @endif
        </div>
      </div>
      <div class="d-flex align-items-center gap-2">
        @if($inq->customer->whatsapp)
        <a href="https://wa.me/{{ preg_replace('/\D/','',$inq->customer->whatsapp) }}" target="_blank" class="btn btn-sm" style="background:#25d366;color:#fff;border:none;">
          <i class="bi bi-whatsapp me-1"></i>WhatsApp
        </a>
        @endif
        <span class="badge bg-{{ $inq->status_color }}">{{ $inq->status_label }}</span>
        <a href="{{ route('inquiries.show',$inq) }}" class="btn btn-sm btn-crm">View</a>
      </div>
    </div>
  </div>
</div>
@empty
<div class="card">
  <div class="card-body text-center py-5">
    <i class="bi bi-check-all" style="font-size:3rem;color:#10b981;display:block;margin-bottom:12px;"></i>
    <h5 class="fw-600">All clear! No follow-ups today.</h5>
    <p style="color:var(--crm-muted);">You're on top of everything.</p>
    <a href="{{ route('inquiries.index') }}" class="btn btn-crm btn-sm mt-2">View All Inquiries</a>
  </div>
</div>
@endforelse
@endsection
