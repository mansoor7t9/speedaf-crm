@extends('layouts.app')
@section('title', $crmTicket->ticket_number)
@section('content')

<div class="page-header">
    <div>
        <div class="d-flex align-items-center gap-3">
            <h1 class="page-title mb-0">{{ $crmTicket->ticket_number }}</h1>
            <span class="badge bg-{{ $crmTicket->priority_color }}">{{ ucfirst($crmTicket->priority) }}</span>
            <span class="badge bg-{{ $crmTicket->status_color }}">{{ $crmTicket->status_label }}</span>
        </div>
        <p class="page-subtitle">{{ $crmTicket->subject }}</p>
    </div>
    <a href="{{ route('crm-tickets.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<div class="row g-4">
<div class="col-lg-8">

    {{-- Ticket Detail --}}
    <div class="card mb-4">
        <div class="card-header py-3 px-4 d-flex justify-content-between">
            <h6 class="mb-0 fw-600">🎫 {{ $crmTicket->ticket_number }}</h6>
            <span style="font-size:.78rem;color:var(--crm-muted);">{{ $crmTicket->category_label }}</span>
        </div>
        <div class="card-body px-4 py-4">
            <h6 class="fw-600 mb-3">{{ $crmTicket->subject }}</h6>
            <div style="font-size:.88rem;line-height:1.7;color:#475569;white-space:pre-line;">{{ $crmTicket->description }}</div>
            <div class="d-flex gap-4 mt-4 pt-3 border-top" style="font-size:.78rem;color:var(--crm-muted);">
                <div><i class="bi bi-person me-1"></i>{{ $crmTicket->createdBy?->name }}</div>
                <div><i class="bi bi-calendar me-1"></i>{{ $crmTicket->created_at->format('d M Y, H:i') }}</div>
                @if($crmTicket->order)<div><i class="bi bi-box-seam me-1"></i><a href="{{ route('orders.show',$crmTicket->order) }}">{{ $crmTicket->order->order_number }}</a></div>@endif
            </div>
        </div>
    </div>

    {{-- Conversation --}}
    @foreach($crmTicket->replies as $reply)
    @if(!$reply->is_internal || auth()->user()->canManageCrmTickets())
    <div class="card mb-3" style="{{ $reply->is_internal ? 'border:1px dashed #f59e0b;' : '' }}">
        <div class="card-body px-4 py-3">
            @if($reply->is_internal)
            <div class="mb-2" style="font-size:.72rem;background:#fef3c7;color:#92400e;padding:3px 8px;border-radius:4px;display:inline-block;">🔒 Internal Note</div>
            @endif
            @if($reply->old_status && $reply->old_status !== $reply->new_status)
            <div class="mb-2" style="font-size:.75rem;">
                <span class="badge bg-secondary">{{ $reply->old_status }}</span>
                <i class="bi bi-arrow-right mx-1" style="font-size:.7rem;"></i>
                <span class="badge bg-primary">{{ $reply->new_status }}</span>
            </div>
            @endif
            <div style="font-size:.88rem;line-height:1.7;white-space:pre-line;">{{ $reply->message }}</div>
            <div class="d-flex gap-3 mt-2" style="font-size:.75rem;color:var(--crm-muted);">
                <span>{{ $reply->createdBy?->name }}</span>
                <span>{{ \Carbon\Carbon::parse($reply->created_at)->format('d M Y, H:i') }}</span>
            </div>
        </div>
    </div>
    @endif
    @endforeach

    {{-- Reply Form --}}
    @if(!in_array($crmTicket->status, ['closed']))
    <div class="card">
        <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">💬 Add Reply</h6></div>
        <form action="{{ route('crm-tickets.reply', $crmTicket) }}" method="POST">
        @csrf
        <div class="card-body px-4 py-4">
            <div class="mb-3">
                <textarea name="message" class="form-control" rows="4" placeholder="Type your reply..." required></textarea>
            </div>
            @if(auth()->user()->canManageCrmTickets())
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-600" style="font-size:.82rem;">Update Status</label>
                    <select name="new_status" class="form-select form-select-sm">
                        @foreach(['open'=>'Open','in_progress'=>'In Progress','pending'=>'Pending','resolved'=>'Resolved','closed'=>'Close Ticket'] as $v=>$l)
                        <option value="{{ $v }}" {{ $crmTicket->status===$v?'selected':'' }}>{{ $l }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6 d-flex align-items-end">
                    <div class="form-check">
                        <input type="checkbox" name="is_internal" value="1" class="form-check-input" id="internal">
                        <label class="form-check-label" for="internal" style="font-size:.82rem;">🔒 Internal Note (staff only)</label>
                    </div>
                </div>
            </div>
            @endif
        </div>
        <div class="card-footer bg-white border-top px-4 py-3">
            <button type="submit" class="btn btn-crm"><i class="bi bi-send me-1"></i>Send Reply</button>
        </div>
        </form>
    </div>
    @endif

</div>

<div class="col-lg-4">
    {{-- Ticket Info --}}
    <div class="card mb-4">
        <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">📋 Ticket Info</h6></div>
        <div class="card-body px-4 py-3">
            @foreach([
                ['Ticket #', $crmTicket->ticket_number],
                ['Status', $crmTicket->status_label],
                ['Priority', ucfirst($crmTicket->priority)],
                ['Category', $crmTicket->category_label],
                ['Submitted By', $crmTicket->createdBy?->name],
                ['Assigned To', $crmTicket->assignedTo?->name ?? 'Unassigned'],
                ['Created', $crmTicket->created_at->format('d M Y')],
                ['Resolved', $crmTicket->resolved_at?->format('d M Y') ?? '—'],
            ] as [$l,$v])
            <div class="d-flex justify-content-between py-2 border-bottom" style="font-size:.82rem;">
                <span style="color:var(--crm-muted);">{{ $l }}</span>
                <span class="fw-600">{{ $v }}</span>
            </div>
            @endforeach
        </div>
    </div>

    {{-- Assign (Admin only) --}}
    @if(auth()->user()->canManageCrmTickets())
    <div class="card">
        <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">👤 Assign Ticket</h6></div>
        <form action="{{ route('crm-tickets.assign', $crmTicket) }}" method="POST">
        @csrf
        <div class="card-body px-4 py-3">
            <select name="assigned_to" class="form-select form-select-sm mb-2">
                <option value="">— Select Staff —</option>
                @foreach($admins as $admin)
                <option value="{{ $admin->id }}" {{ $crmTicket->assigned_to==$admin->id?'selected':'' }}>{{ $admin->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-crm btn-sm w-100">Assign</button>
        </div>
        </form>
    </div>
    @endif
</div>
</div>
@endsection
