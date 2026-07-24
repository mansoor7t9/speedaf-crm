@extends('layouts.app')
@section('title', 'Canned Replies')
@section('content')

<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
    <div>
        <h1 class="page-title mb-0"><i class="bi bi-chat-square-text me-2" style="color:#25d366;"></i>Canned Replies</h1>
        <p class="page-subtitle mb-0">Saved responses your team can insert with one click while replying on WhatsApp</p>
    </div>
    <a href="{{ route('whatsapp.index') }}" class="btn btn-sm" style="background:#fff;border:1px solid #e2e8f0;border-radius:9px;font-weight:700;font-size:.78rem;"><i class="bi bi-arrow-left me-1"></i>Back to Inbox</a>
</div>

<div class="row g-3">
    <div class="col-12 col-lg-5">
        <div class="card" style="border-radius:14px;padding:20px;">
            <div style="font-size:.9rem;font-weight:800;color:#0f172a;margin-bottom:14px;">Add New Reply</div>
            <form method="POST" action="{{ route('whatsapp.canned-replies.store') }}">
                @csrf
                <label class="form-label fw-600" style="font-size:.8rem;">Title</label>
                <input type="text" name="title" class="form-control mb-3" placeholder="e.g. Greeting, Payment Info" required>
                <label class="form-label fw-600" style="font-size:.8rem;">Message</label>
                <textarea name="message" rows="4" class="form-control mb-3" placeholder="Type the message that will be inserted..." required></textarea>
                <button class="btn btn-sm w-100" style="background:#25d366;color:#fff;border-radius:9px;font-weight:700;font-size:.8rem;padding:10px;"><i class="bi bi-plus-lg me-1"></i>Save Reply</button>
            </form>
        </div>
    </div>
    <div class="col-12 col-lg-7">
        <div class="card" style="border-radius:14px;overflow:hidden;">
            <div class="p-3" style="border-bottom:1px solid #f8fafc;font-size:.82rem;font-weight:800;color:#0f172a;">All Replies ({{ $replies->count() }})</div>
            <div style="max-height:600px;overflow-y:auto;">
                @forelse($replies as $r)
                <div class="d-flex justify-content-between align-items-start gap-2 p-3" style="border-bottom:1px solid #f8fafc;">
                    <div style="flex:1;min-width:0;">
                        <div style="font-size:.84rem;font-weight:700;color:#0f172a;">{{ $r->title }}</div>
                        <div style="font-size:.78rem;color:#64748b;margin-top:2px;">{{ \Illuminate\Support\Str::limit($r->message, 140) }}</div>
                        <div style="font-size:.66rem;color:#94a3b8;margin-top:4px;">Added by {{ $r->createdBy?->name ?? 'System' }} &middot; {{ $r->created_at->diffForHumans() }}</div>
                    </div>
                    <form method="POST" action="{{ route('whatsapp.canned-replies.delete', $r) }}" onsubmit="return confirm('Delete this canned reply?')">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm p-1" style="background:#fee2e2;color:#991b1b;border-radius:6px;"><i class="bi bi-trash"></i></button>
                    </form>
                </div>
                @empty
                <div class="text-center py-5" style="color:#94a3b8;">No canned replies yet — add your first one</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

@endsection
