{{-- resources/views/notifications/index.blade.php --}}
@extends('layouts.app')
@section('title','Notifications')
@section('content')
<div class="page-header">
    <div><h1 class="page-title">Notifications</h1><p class="page-subtitle">Your alerts and reminders</p></div>
    <form action="{{ route('notifications.read-all') }}" method="POST">
        @csrf
        <button class="btn btn-outline-secondary btn-sm"><i class="bi bi-check-all me-1"></i>Mark All Read</button>
    </form>
</div>
<div class="card">
  <div class="card-body p-0">
    @forelse($notifications as $notif)
    <div class="d-flex align-items-start gap-3 px-4 py-3 border-bottom {{ !$notif->is_read ? 'bg-light' : '' }}"
         onclick="markRead({{ $notif->id }}, this)" style="cursor:pointer;">
      <div style="width:38px;height:38px;border-radius:10px;flex-shrink:0;display:flex;align-items:center;justify-content:center;font-size:1rem;
        background:{{ $notif->type==='follow_up' ? 'rgba(245,158,11,.12)' : ($notif->type==='shipment_update' ? 'rgba(14,165,233,.12)' : 'rgba(26,86,219,.12)') }};
        color:{{ $notif->type==='follow_up' ? '#f59e0b' : ($notif->type==='shipment_update' ? 'var(--crm-secondary)' : 'var(--crm-primary)') }};">
        <i class="bi bi-{{ $notif->type==='follow_up' ? 'alarm' : ($notif->type==='shipment_update' ? 'truck' : 'bell') }}"></i>
      </div>
      <div class="flex-grow-1">
        <div class="fw-600" style="font-size:.85rem;">{{ $notif->title }}
          @if(!$notif->is_read)<span class="badge bg-primary ms-1" style="font-size:.65rem;">New</span>@endif
        </div>
        <div style="font-size:.8rem;color:var(--crm-muted);margin-top:2px;">{{ $notif->message }}</div>
      </div>
      <div style="font-size:.72rem;color:var(--crm-muted);flex-shrink:0;">{{ \Carbon\Carbon::parse($notif->created_at)->diffForHumans() }}</div>
    </div>
    @empty
    <div class="text-center py-5" style="color:var(--crm-muted);">
      <i class="bi bi-bell-slash" style="font-size:2.5rem;display:block;margin-bottom:10px;color:#cbd5e1;"></i>
      No notifications yet
    </div>
    @endforelse
  </div>
  @if($notifications->hasPages())
  <div class="card-footer bg-white px-4 py-3">{{ $notifications->links('pagination::bootstrap-5') }}</div>
  @endif
</div>
@endsection
@push('scripts')
<script>
function markRead(id, el) {
    $.post('/notifications/'+id+'/read', function() {
        el.classList.remove('bg-light');
        $(el).find('.badge.bg-primary').remove();
    });
}
</script>
@endpush
