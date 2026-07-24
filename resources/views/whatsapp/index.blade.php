@extends('layouts.app')
@section('title', 'WhatsApp Inbox')
@section('content')

<style>
.wa-kpi { background:#fff;border:1px solid #f1f5f9;border-radius:14px;padding:14px 16px;height:100%; }
.wa-kpi-label { font-size:.7rem;font-weight:700;color:#64748b; }
.wa-kpi-value { font-size:1.3rem;font-weight:800;color:#0f172a;margin-top:4px; }

.wa-tabs { display:flex;gap:4px;border-bottom:1px solid #f1f5f9;padding:0 4px; }
.wa-tab { padding:10px 14px;font-size:.76rem;font-weight:700;color:#94a3b8;text-decoration:none;border-bottom:2px solid transparent;white-space:nowrap; }
.wa-tab.active { color:#25d366;border-color:#25d366; }

.wa-panel { background:#fff;border:1px solid #f1f5f9;border-radius:14px;overflow:hidden; }
.conv-row { display:block;padding:12px 14px;border-bottom:1px solid #f8fafc;text-decoration:none;color:inherit;position:relative; }
.conv-row:hover { background:#fafbfc; }
.conv-row.active { background:#f0fdf4;border-left:3px solid #25d366; }
.conv-avatar { width:38px;height:38px;border-radius:50%;background:linear-gradient(135deg,#25d366,#128c7e);display:flex;align-items:center;justify-content:center;font-size:.78rem;font-weight:800;color:#fff;flex-shrink:0; }
.unread-badge { background:#25d366;color:#fff;font-size:.62rem;font-weight:800;min-width:18px;height:18px;border-radius:9px;display:flex;align-items:center;justify-content:center;padding:0 5px; }

.chat-body { background:#e5ddd5; background-image: linear-gradient(rgba(255,255,255,.4), rgba(255,255,255,.4)); max-height:480px; overflow-y:auto; padding:16px; }
.msg-bubble { max-width:72%;padding:8px 12px;border-radius:9px;font-size:.82rem;line-height:1.45;position:relative;box-shadow:0 1px 1px rgba(0,0,0,.08); }
.msg-in  { background:#fff;color:#111b21;border-top-left-radius:2px; }
.msg-out { background:#d9fdd3;color:#111b21;border-top-right-radius:2px; }
.msg-time { font-size:.62rem;color:#667781;margin-top:3px;text-align:right; }

.side-card { background:#fff;border:1px solid #f1f5f9;border-radius:14px;padding:16px 18px;margin-bottom:14px; }
.side-card-title { font-size:.8rem;font-weight:800;color:#0f172a;margin-bottom:10px; }
.info-row { display:flex;justify-content:space-between;padding:6px 0;font-size:.75rem;border-bottom:1px solid #f8fafc; }
.info-row:last-child{border-bottom:none;}
</style>

@php
$notConfigured = empty(env('WHATSAPP_TOKEN') ?: config('services.whatsapp.token')) || empty(env('WHATSAPP_PHONE_NUMBER_ID') ?: config('services.whatsapp.phone_number_id'));
@endphp

<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
    <div>
        <h1 class="page-title mb-0"><i class="bi bi-whatsapp me-2" style="color:#25d366;"></i>WhatsApp Inbox</h1>
        <p class="page-subtitle mb-0">All customer WhatsApp conversations in one shared team inbox</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('whatsapp.analytics') }}" class="btn btn-sm" style="background:#fff;border:1px solid #e2e8f0;border-radius:9px;font-weight:700;font-size:.78rem;"><i class="bi bi-graph-up me-1"></i>Analytics</a>
        <a href="{{ route('whatsapp.canned-replies') }}" class="btn btn-sm" style="background:#fff;border:1px solid #e2e8f0;border-radius:9px;font-weight:700;font-size:.78rem;"><i class="bi bi-chat-square-text me-1"></i>Canned Replies</a>
        <a href="{{ route('whatsapp.settings') }}" class="btn btn-sm" style="background:#fff;border:1px solid #e2e8f0;border-radius:9px;font-weight:700;font-size:.78rem;"><i class="bi bi-gear-fill me-1"></i>Settings</a>
    </div>
</div>

@if($notConfigured)
<div class="alert alert-warning d-flex align-items-center gap-2 mb-3" style="border-radius:12px;">
    <i class="bi bi-exclamation-triangle-fill"></i>
    <div style="font-size:.82rem;">
        <b>WhatsApp isn't connected yet.</b> Incoming messages will still be received once the webhook is set up, but sending replies needs API credentials.
        Set <code>WHATSAPP_TOKEN</code>, <code>WHATSAPP_PHONE_NUMBER_ID</code> and <code>WHATSAPP_VERIFY_TOKEN</code> in Railway's environment variables, then point Meta's webhook to
        <code>{{ route('whatsapp.webhook') }}</code>.
    </div>
</div>
@endif

<div class="row g-3 mb-3">
    @foreach([
        ['bi-chat-dots-fill','Total Conversations', $stats['total'], '#25d366'],
        ['bi-circle-fill','Open', $stats['open'], '#0ea5e9'],
        ['bi-person-plus','Unassigned', $stats['unassigned'], '#f59e0b'],
        ['bi-envelope-exclamation-fill','Unread Messages', $stats['unread'], '#ef4444'],
    ] as [$icon,$label,$val,$clr])
    <div class="col-6 col-md-3">
        <div class="wa-kpi">
            <div class="d-flex align-items-center gap-2">
                <div style="width:32px;height:32px;border-radius:9px;background:{{ $clr }}1a;color:{{ $clr }};display:flex;align-items:center;justify-content:center;"><i class="bi {{ $icon }}"></i></div>
                <div class="wa-kpi-label">{{ $label }}</div>
            </div>
            <div class="wa-kpi-value">{{ number_format($val) }}</div>
        </div>
    </div>
    @endforeach
</div>

<div class="row g-3">
    {{-- LEFT: conversation list --}}
    <div class="col-12 col-xl-4">
        <div class="wa-panel">
            <div class="wa-tabs">
                @foreach(['all'=>'All','mine'=>'Mine','unassigned'=>'Unassigned','open'=>'Open','closed'=>'Closed'] as $tk=>$tl)
                <a href="{{ route('whatsapp.index', array_merge(request()->except('page'),['tab'=>$tk])) }}" class="wa-tab {{ $tab===$tk?'active':'' }}">{{ $tl }}</a>
                @endforeach
            </div>
            <form method="GET" class="p-2 d-flex gap-2" style="border-bottom:1px solid #f8fafc;">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <input type="text" name="search" class="form-control form-control-sm" placeholder="Search name or number..." value="{{ request('search') }}" style="border-radius:9px;font-size:.8rem;" onchange="this.form.submit()">
                <select name="tag" class="form-select form-select-sm" style="border-radius:9px;font-size:.78rem;max-width:110px;" onchange="this.form.submit()">
                    <option value="">All Tags</option>
                    @foreach($allTags as $t)
                    <option value="{{ $t->id }}" {{ request('tag')==$t->id?'selected':'' }}>{{ $t->name }}</option>
                    @endforeach
                </select>
            </form>
            <div style="max-height:640px;overflow-y:auto;">
                @forelse($conversations as $c)
                <a href="{{ route('whatsapp.index', array_merge(request()->except('page'),['conversation'=>$c->id])) }}" class="conv-row {{ $selected && $selected->id===$c->id ? 'active' : '' }}">
                    <div class="d-flex gap-2">
                        <div class="conv-avatar">{{ strtoupper(substr($c->customer_name ?? $c->wa_id, 0, 2)) }}</div>
                        <div style="flex:1;min-width:0;">
                            <div class="d-flex justify-content-between align-items-center">
                                <span style="font-size:.8rem;font-weight:700;color:#0f172a;" class="text-truncate">{{ $c->customer_name ?: $c->wa_id }}</span>
                                <span style="font-size:.62rem;color:#94a3b8;white-space:nowrap;">{{ $c->last_message_at?->diffForHumans(null,true) }}</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-1">
                                <span style="font-size:.72rem;color:#64748b;" class="text-truncate">{{ \Illuminate\Support\Str::limit($c->lastMessage?->body ?? 'No messages yet', 32) }}</span>
                                @if($c->unread_count > 0)<span class="unread-badge">{{ $c->unread_count }}</span>@endif
                            </div>
                            @if($c->tags->count())
                            <div class="mt-1">
                                @foreach($c->tags as $t)
                                <span style="background:{{ $t->color }}1a;color:{{ $t->color }};font-size:.6rem;font-weight:700;padding:1px 7px;border-radius:9px;margin-right:3px;">{{ $t->name }}</span>
                                @endforeach
                            </div>
                            @endif
                        </div>
                    </div>
                </a>
                @empty
                <div class="text-center py-5" style="color:#94a3b8;"><i class="bi bi-whatsapp" style="font-size:2rem;display:block;margin-bottom:8px;"></i>No conversations yet</div>
                @endforelse
            </div>
            @if($conversations->hasPages())<div class="p-2" style="font-size:.72rem;">{{ $conversations->links() }}</div>@endif
        </div>
    </div>

    {{-- CENTER: chat thread --}}
    @if($selected)
    <div class="col-12 col-xl-5">
        <div class="wa-panel">
            <div class="d-flex justify-content-between align-items-center p-3" style="border-bottom:1px solid #f8fafc;background:#f0fdf4;">
                <div class="d-flex align-items-center gap-2">
                    <div class="conv-avatar">{{ strtoupper(substr($selected->customer_name ?? $selected->wa_id, 0, 2)) }}</div>
                    <div>
                        <div style="font-size:.86rem;font-weight:800;color:#0f172a;">{{ $selected->customer_name ?: 'Unknown' }}</div>
                        <div style="font-size:.7rem;color:#64748b;">{{ $selected->wa_id }}</div>
                    </div>
                </div>
                <span class="res-badge" style="background:{{ $selected->status==='open'?'#d1fae5':($selected->status==='pending'?'#fef3c7':'#f1f5f9') }};color:{{ $selected->status==='open'?'#065f46':($selected->status==='pending'?'#92400e':'#475569') }};padding:4px 10px;border-radius:20px;font-size:.68rem;font-weight:700;">{{ ucfirst($selected->status) }}</span>
            </div>
            <div class="chat-body" id="chatBody">
                @forelse($selected->messages as $m)
                <div class="d-flex mb-2 {{ $m->direction==='outbound' ? 'justify-content-end' : '' }}">
                    <div class="msg-bubble {{ $m->direction==='outbound' ? 'msg-out' : 'msg-in' }}">
                        @if($m->type === 'template')
                        <i class="bi bi-file-text me-1"></i><i>Template: {{ $m->body }}</i>
                        @else
                        {{ $m->body ?: '['.ucfirst($m->type).']' }}
                        @endif
                        <div class="msg-time">
                            {{ $m->created_at->format('h:i A') }}
                            @if($m->direction==='outbound')<i class="bi {{ $m->status_icon }} ms-1"></i>@endif
                        </div>
                    </div>
                </div>
                @empty
                <div class="text-center py-5" style="color:#667781;">No messages in this conversation yet</div>
                @endforelse
            </div>
            <form method="POST" action="{{ route('whatsapp.send', $selected) }}" class="p-3" style="border-top:1px solid #f8fafc;">
                @csrf
                @if($cannedReplies->count())
                <div class="mb-2">
                    <select id="cannedPicker" class="form-select form-select-sm" style="border-radius:9px;font-size:.76rem;max-width:220px;" onchange="insertCanned(this)">
                        <option value="">Quick reply...</option>
                        @foreach($cannedReplies as $cr)
                        <option value="{{ addslashes($cr->message) }}">{{ $cr->title }}</option>
                        @endforeach
                    </select>
                </div>
                @endif
                <div class="d-flex gap-2">
                    <input type="text" id="msgInput" name="message" class="form-control" placeholder="Type a message..." required style="border-radius:20px;font-size:.84rem;" {{ $notConfigured ? 'disabled' : '' }}>
                    <button class="btn" style="background:#25d366;color:#fff;border-radius:50%;width:42px;height:42px;flex-shrink:0;" {{ $notConfigured ? 'disabled' : '' }}><i class="bi bi-send-fill"></i></button>
                </div>
            </form>
        </div>
    </div>

    {{-- RIGHT: contact / conversation info --}}
    <div class="col-12 col-xl-3">
        <div class="side-card">
            <div class="side-card-title">Conversation Info</div>
            <div class="info-row"><span style="color:#94a3b8;">Assigned To</span><span class="fw-600">{{ $selected->assignedAgent?->name ?? 'Unassigned' }}</span></div>
            <div class="info-row"><span style="color:#94a3b8;">Customer</span><span class="fw-600">{{ $selected->customer?->name ?? '— Not linked —' }}</span></div>
            <div class="info-row"><span style="color:#94a3b8;">Total Messages</span><span class="fw-600">{{ $selected->messages->count() }}</span></div>

            <form method="POST" action="{{ route('whatsapp.assign', $selected) }}" class="d-flex gap-1 mt-2">
                @csrf
                <select name="assigned_to" class="form-select form-select-sm" style="border-radius:8px;" required>
                    <option value="">Assign to...</option>
                    @foreach($agents as $ag)<option value="{{ $ag->id }}" {{ $selected->assigned_to==$ag->id?'selected':'' }}>{{ $ag->name }}</option>@endforeach
                </select>
                <button class="btn btn-sm" style="background:#f1f5f9;border-radius:8px;"><i class="bi bi-check"></i></button>
            </form>
        </div>

        <div class="side-card">
            <div class="side-card-title">Status</div>
            <div class="d-flex gap-2 flex-wrap">
                @foreach(['open'=>'Open','pending'=>'Pending','closed'=>'Closed'] as $sv=>$sl)
                <form method="POST" action="{{ route('whatsapp.status', $selected) }}">
                    @csrf<input type="hidden" name="status" value="{{ $sv }}">
                    <button class="btn btn-sm" style="background:{{ $selected->status===$sv ? '#25d366' : '#f1f5f9' }};color:{{ $selected->status===$sv ? '#fff' : '#475569' }};border-radius:8px;font-size:.74rem;font-weight:700;">{{ $sl }}</button>
                </form>
                @endforeach
            </div>
        </div>

        <div class="side-card">
            <div class="side-card-title">Tags</div>
            <div class="d-flex flex-wrap gap-1 mb-2">
                @forelse($allTags as $t)
                @php $has = $selected->tags->contains($t->id); @endphp
                <form method="POST" action="{{ route('whatsapp.toggle-tag', $selected) }}">
                    @csrf<input type="hidden" name="tag_id" value="{{ $t->id }}">
                    <button type="submit" style="background:{{ $has ? $t->color : '#f1f5f9' }};color:{{ $has ? '#fff' : '#64748b' }};border:none;font-size:.68rem;font-weight:700;padding:4px 10px;border-radius:9px;">
                        {{ $has ? '✓ ' : '' }}{{ $t->name }}
                    </button>
                </form>
                @empty
                <span style="font-size:.74rem;color:#94a3b8;">No tags yet</span>
                @endforelse
            </div>
            <button type="button" class="btn btn-sm w-100" style="background:#f8fafc;border:1px dashed #e2e8f0;border-radius:8px;font-size:.72rem;color:#475569;" onclick="document.getElementById('newTagRow').classList.toggle('d-none')"><i class="bi bi-plus"></i> New Tag</button>
            <form method="POST" action="{{ route('whatsapp.tags.store') }}" id="newTagRow" class="d-none mt-2 d-flex gap-1">
                @csrf
                <input type="text" name="name" class="form-control form-control-sm" placeholder="Tag name" required style="border-radius:8px;">
                <input type="color" name="color" value="#ff8300" class="form-control form-control-sm" style="width:40px;padding:2px;border-radius:8px;">
                <button class="btn btn-sm" style="background:#ff8300;color:#fff;border-radius:8px;">Add</button>
            </form>
        </div>

        <div class="side-card">
            <div class="side-card-title">Internal Notes <span style="font-size:.66rem;color:#94a3b8;font-weight:500;">(not visible to customer)</span></div>
            <form method="POST" action="{{ route('whatsapp.add-note', $selected) }}" class="d-flex gap-1 mb-2">
                @csrf
                <textarea name="note" rows="2" class="form-control form-control-sm" placeholder="Add a note for your team..." required style="border-radius:8px;font-size:.78rem;"></textarea>
                <button class="btn btn-sm" style="background:#f1f5f9;border-radius:8px;flex-shrink:0;"><i class="bi bi-plus-lg"></i></button>
            </form>
            <div style="max-height:180px;overflow-y:auto;">
                @forelse($selected->notes as $n)
                <div style="background:#fefce8;border:1px solid #fef08a;border-radius:8px;padding:8px 10px;margin-bottom:6px;">
                    <div style="font-size:.76rem;color:#713f12;">{{ $n->note }}</div>
                    <div style="font-size:.62rem;color:#a16207;margin-top:3px;">{{ $n->createdBy?->name ?? 'System' }} &middot; {{ $n->created_at->diffForHumans() }}</div>
                </div>
                @empty
                <span style="font-size:.74rem;color:#94a3b8;">No notes yet</span>
                @endforelse
            </div>
        </div>

        @if(!$selected->customer_id)
        <div class="side-card">
            <div class="side-card-title">Link to Customer</div>
            <form method="POST" action="{{ route('whatsapp.link-customer', $selected) }}">
                @csrf
                <select name="customer_id" class="form-select form-select-sm mb-2" style="border-radius:8px;" required>
                    <option value="">Search customer...</option>
                    @foreach(\App\Models\Customer::where('mobile','LIKE','%'.substr(preg_replace('/[^0-9]/','',$selected->wa_id),-6).'%')->orWhere('name','LIKE','%'.$selected->customer_name.'%')->limit(20)->get() as $cust)
                    <option value="{{ $cust->id }}">{{ $cust->name }} — {{ $cust->mobile }}</option>
                    @endforeach
                </select>
                <button class="btn btn-sm w-100" style="background:#ff8300;color:#fff;border-radius:8px;">Link</button>
            </form>
        </div>
        @endif
    </div>
    @else
    <div class="col-12 col-xl-8">
        <div class="wa-panel text-center py-5" style="color:#94a3b8;">
            <i class="bi bi-whatsapp" style="font-size:2.5rem;display:block;margin-bottom:10px;color:#25d366;"></i>
            Select a conversation from the list to view messages
        </div>
    </div>
    @endif
</div>

@endsection

@push('scripts')
<script>
const chatBody = document.getElementById('chatBody');
if (chatBody) chatBody.scrollTop = chatBody.scrollHeight;

function insertCanned(el) {
    if (!el.value) return;
    const input = document.getElementById('msgInput');
    if (input) { input.value = el.value; input.focus(); }
    el.selectedIndex = 0;
}
</script>
@endpush
