@extends('layouts.app')
@section('title', 'Customer Service')
@section('content')

<style>
.cs-kpi { background:#fff;border:1px solid #f1f5f9;border-radius:14px;padding:16px 18px;height:100%;box-shadow:0 1px 3px rgba(0,0,0,.04); }
.cs-kpi-top { display:flex;justify-content:space-between;align-items:flex-start; }
.cs-kpi-label { font-size:.74rem;font-weight:700;color:#475569; }
.cs-kpi-value { font-size:1.5rem;font-weight:800;color:#0f172a;margin-top:6px;letter-spacing:-.3px; }
.cs-kpi-trend { font-size:.66rem;font-weight:700;margin-top:2px; }
.cs-kpi-icon { width:36px;height:36px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:.95rem; }
.cs-wave { margin-top:8px; }

.cs-tabs { display:flex;gap:4px;border-bottom:1px solid #f1f5f9;padding:0 4px; }
.cs-tab { padding:10px 16px;font-size:.78rem;font-weight:700;color:#94a3b8;text-decoration:none;border-bottom:2px solid transparent;white-space:nowrap; }
.cs-tab.active { color:#ff8300;border-color:#ff8300; }

.cs-filter-select { font-size:.72rem;font-weight:600;color:#475569;background:#fff;border:1px solid #e2e8f0;border-radius:9px;padding:6px 10px; }

.tk-panel { background:#fff;border:1px solid #f1f5f9;border-radius:14px;overflow:hidden; }
.tk-row { display:block;padding:12px 14px;border-bottom:1px solid #f8fafc;text-decoration:none;color:inherit;position:relative; }
.tk-row:hover { background:#fafbfc; }
.tk-row.active { background:#fff7ed;border-left:3px solid #ff8300; }
.tk-avatar { width:32px;height:32px;border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:.66rem;font-weight:800;color:#fff;flex-shrink:0; }
.tk-priority { font-size:.6rem;font-weight:800;padding:2px 8px;border-radius:6px;white-space:nowrap; }

.detail-tabs { display:flex;gap:2px;border-bottom:1px solid #f1f5f9;padding:0 16px; overflow-x:auto;}
.detail-tab { padding:10px 12px;font-size:.74rem;font-weight:700;color:#94a3b8;text-decoration:none;border-bottom:2px solid transparent;white-space:nowrap;cursor:pointer; }
.detail-tab.active { color:#0f172a;border-color:#ff8300; }
.detail-tabcontent { display:none; }
.detail-tabcontent.active { display:block; }

.msg-bubble { max-width:78%;padding:10px 14px;border-radius:12px;font-size:.8rem;line-height:1.5; }
.msg-in  { background:#f1f5f9;color:#0f172a;border-bottom-left-radius:3px; }
.msg-out { background:#fff7ed;color:#0f172a;border-bottom-right-radius:3px;border:1px solid #ffe4c4; }
.msg-note{ background:#fef9c3;color:#713f12;border-radius:8px; }
.msg-sys { background:#f8fafc;color:#64748b;border-radius:8px;font-style:italic;font-size:.72rem; }

.side-card { background:#fff;border:1px solid #f1f5f9;border-radius:14px;padding:16px 18px;margin-bottom:14px; }
.side-card-head { display:flex;justify-content:space-between;align-items:center;margin-bottom:10px; }
.side-card-title { font-size:.8rem;font-weight:800;color:#0f172a; }
.side-link { font-size:.66rem;font-weight:700;color:#ff8300;text-decoration:none; }
.info-row { display:flex;justify-content:space-between;padding:6px 0;font-size:.75rem;border-bottom:1px solid #f8fafc; }
.info-row:last-child{border-bottom:none;}
.info-label { color:#94a3b8; }
.info-val { color:#0f172a;font-weight:600;text-align:right; }

.timeline-item { display:flex;gap:10px;padding:10px 0;border-bottom:1px solid #f8fafc; }
.timeline-item:last-child{border-bottom:none;}
.timeline-icon { width:28px;height:28px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:.7rem;color:#fff;flex-shrink:0; }

.qa-btn { display:block;width:100%;text-align:center;padding:9px;border-radius:9px;font-size:.76rem;font-weight:700;border:none;margin-bottom:8px;cursor:pointer;text-decoration:none; }
.star-rate i { font-size:1.3rem;color:#e2e8f0;cursor:pointer; }
.star-rate i.filled { color:#ff8300; }
</style>

@php
$fmt = fn($n) => number_format((float)$n);
$avatarColors = ['#0ea5e9','#8b5cf6','#f59e0b','#10b981','#ef4444','#6366f1','#ff8300'];
$priorityColors = ['urgent'=>['#fee2e2','#991b1b'],'high'=>['#fee2e2','#991b1b'],'medium'=>['#fef3c7','#92400e'],'low'=>['#e0f2fe','#075985']];
$statusColors = ['open'=>['#e0f2fe','#075985'],'in_progress'=>['#fef3c7','#92400e'],'pending'=>['#fef3c7','#92400e'],'resolved'=>['#d1fae5','#065f46'],'closed'=>['#f1f5f9','#475569']];
$trendTag = function($v) {
    if ($v == 0) return '<span style="color:#94a3b8;font-size:.66rem;font-weight:600;">— 0% vs last month</span>';
    $up = $v > 0; $cls = $up ? 'color:#16a34a' : 'color:#dc2626'; $arrow = $up ? '&#8593;' : '&#8595;';
    return '<span style="'.$cls.';font-size:.66rem;font-weight:700;">'.$arrow.' '.abs($v).'% vs last month</span>';
};
$waveColors = ['#ff8300','#ff8300','#f59e0b','#10b981','#8b5cf6'];
@endphp

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div>
        <h1 class="page-title mb-0"><i class="bi bi-headset me-2" style="color:#ff8300;"></i>Customer Service</h1>
        <p class="page-subtitle mb-0">Manage customer service, support tickets, and satisfaction in one place.</p>
    </div>
    <a href="{{ route('crm-tickets.create') }}" class="btn" style="background:#ff8300;color:#fff;border-radius:10px;font-weight:700;font-size:.8rem;padding:9px 18px;">
        <i class="bi bi-plus-lg me-1"></i>New Ticket
    </a>
</div>

{{-- KPI Row --}}
<div class="row g-3 mb-3">
    @foreach([
        ['bi-headset','Total Tickets',$stats['total'],$trends['total'],'#ff8300'],
        ['bi-diagram-3','Open Tickets',$stats['open'],$trends['open'],'#0ea5e9'],
        ['bi-clock-history','In Progress',$stats['in_progress'],$trends['in_progress'],'#f59e0b'],
        ['bi-check-circle-fill','Resolved',$stats['resolved'],$trends['resolved'],'#10b981'],
        ['bi-lock-fill','Closed',$stats['closed'],$trends['closed'],'#8b5cf6'],
    ] as $i => [$icon,$label,$val,$trend,$clr])
    <div class="col-6 col-md-4 col-xl-2">
        <div class="cs-kpi">
            <div class="cs-kpi-top">
                <div>
                    <div class="cs-kpi-label">{{ $label }}</div>
                    <div class="cs-kpi-value">{{ $fmt($val) }}</div>
                </div>
                <div class="cs-kpi-icon" style="background:{{ $clr }}1a;color:{{ $clr }};"><i class="bi {{ $icon }}"></i></div>
            </div>
            {!! $trendTag($trend) !!}
            <svg class="cs-wave" width="100%" height="24" viewBox="0 0 120 24" preserveAspectRatio="none">
                <path d="M0,16 Q15,{{ 4+$i*2 }} 30,14 T60,12 T90,16 T120,8" fill="none" stroke="{{ $waveColors[$i] }}" stroke-width="2"/>
            </svg>
        </div>
    </div>
    @endforeach
    <div class="col-6 col-md-4 col-xl-2">
        <div class="cs-kpi">
            <div class="cs-kpi-label">Satisfaction Rate</div>
            <div class="cs-kpi-value">{{ $stats['avg_rating'] ?: '—' }} <span style="font-size:.85rem;color:#94a3b8;font-weight:600;">/ 5</span></div>
            {!! $trendTag($ratingTrend) !!}
            <div class="mt-1">
                @for($s=1;$s<=5;$s++)
                <i class="bi {{ $s <= round($stats['avg_rating']) ? 'bi-star-fill' : 'bi-star' }}" style="color:#ff8300;font-size:.85rem;"></i>
                @endfor
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    {{-- ═══ LEFT: Ticket List ═══ --}}
    <div class="col-12 col-xl-4">
        <div class="tk-panel">
            <div class="cs-tabs">
                @foreach(['all'=>'All Tickets','mine'=>'My Tickets','unassigned'=>'Unassigned','mentions'=>'Mentions'] as $tk => $tl)
                <a href="{{ route('crm-tickets.index', array_merge(request()->except('page'), ['tab'=>$tk])) }}" class="cs-tab {{ $tab===$tk?'active':'' }}">{{ $tl }}</a>
                @endforeach
            </div>
            <form method="GET" class="d-flex gap-2 flex-wrap p-2" style="border-bottom:1px solid #f8fafc;">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <select name="status" class="cs-filter-select" onchange="this.form.submit()">
                    <option value="">All Status</option>
                    @foreach(['open'=>'Open','in_progress'=>'In Progress','pending'=>'Pending','resolved'=>'Resolved','closed'=>'Closed'] as $sv=>$sl)
                    <option value="{{ $sv }}" {{ request('status')===$sv?'selected':'' }}>{{ $sl }}</option>
                    @endforeach
                </select>
                <select name="priority" class="cs-filter-select" onchange="this.form.submit()">
                    <option value="">All Priority</option>
                    @foreach(['urgent'=>'Urgent','high'=>'High','medium'=>'Medium','low'=>'Low'] as $pv=>$pl)
                    <option value="{{ $pv }}" {{ request('priority')===$pv?'selected':'' }}>{{ $pl }}</option>
                    @endforeach
                </select>
                <input type="text" name="search" class="cs-filter-select" placeholder="Search tickets..." value="{{ request('search') }}" style="flex:1;min-width:110px;">
            </form>
            <div style="max-height:720px;overflow-y:auto;">
                @forelse($tickets as $t)
                @php
                [$pbg,$pfg] = $priorityColors[$t->priority] ?? ['#f1f5f9','#475569'];
                $custName = $t->customer?->name ?? $t->createdBy?->name ?? 'Guest';
                @endphp
                <a href="{{ route('crm-tickets.index', array_merge(request()->except('page'), ['ticket'=>$t->id])) }}" class="tk-row {{ $selected && $selected->id===$t->id ? 'active' : '' }}">
                    <div class="d-flex gap-2">
                        <div class="tk-avatar" style="background:{{ $avatarColors[$t->id % count($avatarColors)] }};">{{ strtoupper(substr($custName,0,2)) }}</div>
                        <div style="flex:1;min-width:0;">
                            <div class="d-flex justify-content-between align-items-center gap-2">
                                <span style="font-size:.72rem;font-weight:800;color:#0f172a;">{{ $t->ticket_number }}</span>
                                <span class="tk-priority" style="background:{{ $pbg }};color:{{ $pfg }};">{{ ucfirst($t->priority) }}</span>
                            </div>
                            <div style="font-size:.66rem;color:#94a3b8;font-weight:600;">{{ $t->category_label }}</div>
                            <div style="font-size:.78rem;font-weight:700;color:#0f172a;margin-top:2px;" class="text-truncate">{{ $t->subject }}</div>
                            <div class="d-flex justify-content-between align-items-center mt-1">
                                <span style="font-size:.7rem;color:#64748b;">{{ $custName }}</span>
                                <span style="font-size:.64rem;color:#cbd5e1;">{{ $t->created_at->diffForHumans(null,true) }}</span>
                            </div>
                        </div>
                    </div>
                </a>
                @empty
                <div class="text-center py-5" style="color:#94a3b8;">
                    <i class="bi bi-inbox" style="font-size:2rem;display:block;margin-bottom:8px;"></i>No tickets found
                </div>
                @endforelse
            </div>
            @if($tickets->hasPages())
            <div class="p-2" style="border-top:1px solid #f8fafc;font-size:.72rem;">{{ $tickets->links() }}</div>
            @endif
        </div>
    </div>

    {{-- ═══ CENTER + RIGHT: Ticket Detail ═══ --}}
    @if($selected)
    @php
    $t = $selected;
    [$sbg,$sfg] = $statusColors[$t->status] ?? ['#f1f5f9','#475569'];
    [$pbg,$pfg] = $priorityColors[$t->priority] ?? ['#f1f5f9','#475569'];
    $custName = $t->customer?->name ?? $t->createdBy?->name ?? 'Guest';
    $timeline = collect();
    foreach ($t->replies as $r) {
        if ($r->old_status !== $r->new_status) $timeline->push(['type'=>'status','r'=>$r]);
        elseif ($r->is_internal) $timeline->push(['type'=>'note','r'=>$r]);
        else $timeline->push(['type'=>'reply','r'=>$r]);
    }
    foreach ($t->attachments as $a) $timeline->push(['type'=>'attachment','a'=>$a]);
    $timeline = $timeline->sortBy(fn($x) => ($x['r'] ?? $x['a'])->created_at)->values();
    @endphp
    <div class="col-12 col-xl-5">
        <div class="tk-panel h-100 d-flex flex-column">
            {{-- Ticket header --}}
            <div class="p-3" style="border-bottom:1px solid #f8fafc;">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span style="font-size:.85rem;font-weight:800;color:#0f172a;">{{ $t->ticket_number }}</span>
                            <span class="tk-priority" style="background:{{ $pbg }};color:{{ $pfg }};"><i class="bi bi-exclamation-triangle-fill me-1"></i>{{ ucfirst($t->priority) }} Priority</span>
                        </div>
                        <div style="font-size:.95rem;font-weight:700;color:#0f172a;margin-top:4px;">{{ $t->subject }}</div>
                    </div>
                    <form method="POST" action="{{ route('crm-tickets.escalate', $t) }}">@csrf<button class="btn btn-sm" style="background:none;border:none;color:#cbd5e1;" title="More"><i class="bi bi-three-dots-vertical"></i></button></form>
                </div>
                <div style="font-size:.72rem;color:#94a3b8;margin-top:6px;">
                    <i class="bi {{ $t->channel_icon }} me-1"></i>{{ $custName }}
                    @if($t->customer?->mobile) &nbsp;·&nbsp; <i class="bi bi-telephone me-1"></i>{{ $t->customer->mobile }} @endif
                    @if($t->customer?->email) &nbsp;·&nbsp; <i class="bi bi-envelope me-1"></i>{{ $t->customer->email }} @endif
                    &nbsp;·&nbsp; Created: {{ $t->created_at->format('d M Y, h:i A') }}
                </div>
            </div>

            {{-- Detail tabs --}}
            <div class="detail-tabs">
                <span class="detail-tab active" data-dt="conversation" onclick="switchDT(this)">Conversation</span>
                <span class="detail-tab" data-dt="details" onclick="switchDT(this)">Details</span>
                <span class="detail-tab" data-dt="history" onclick="switchDT(this)">History</span>
                <span class="detail-tab" data-dt="notes" onclick="switchDT(this)">Notes ({{ $t->replies->where('is_internal',1)->count() }})</span>
                <span class="detail-tab" data-dt="attachments" onclick="switchDT(this)">Attachments ({{ $t->attachments->count() }})</span>
                <span class="detail-tab" data-dt="tasks" onclick="switchDT(this)">Tasks ({{ $t->tasks->count() }})</span>
            </div>

            {{-- Conversation --}}
            <div class="detail-tabcontent active" data-dtc="conversation" style="flex:1;overflow-y:auto;padding:14px 16px;max-height:420px;">
                <div class="msg-bubble msg-sys mb-3">{{ $t->description }}<div style="font-size:.6rem;color:#94a3b8;margin-top:3px;">Original request &middot; {{ $t->created_at->format('d M, h:i A') }}</div></div>
                @forelse($t->replies->where('is_internal',0) as $r)
                @php $out = $r->created_by === auth()->id() || ($r->createdBy?->isAdmin() ?? false); @endphp
                <div class="d-flex mb-3 {{ $out ? 'justify-content-end' : '' }}">
                    <div class="msg-bubble {{ $out ? 'msg-out' : 'msg-in' }}">
                        @if($out)<div style="font-size:.68rem;font-weight:700;color:#ff8300;margin-bottom:3px;">{{ $r->createdBy?->name ?? 'Agent' }}</div>@endif
                        {{ $r->message }}
                        <div style="font-size:.62rem;color:#94a3b8;margin-top:4px;">{{ $r->created_at->format('h:i A') }} <i class="bi bi-check2-all"></i></div>
                    </div>
                </div>
                @empty
                <div class="text-center py-4" style="color:#94a3b8;font-size:.8rem;">No replies yet — start the conversation below</div>
                @endforelse
            </div>

            {{-- Details tab --}}
            <div class="detail-tabcontent" data-dtc="details" style="padding:14px 16px;max-height:420px;overflow-y:auto;">
                <div class="info-row"><span class="info-label">Category</span><span class="info-val">{{ $t->category_label }}</span></div>
                <div class="info-row"><span class="info-label">Channel</span><span class="info-val"><i class="bi {{ $t->channel_icon }} me-1"></i>{{ ucfirst($t->channel ?? 'whatsapp') }}</span></div>
                <div class="info-row"><span class="info-label">Priority</span><span class="info-val">{{ ucfirst($t->priority) }}</span></div>
                <div class="info-row"><span class="info-label">Status</span><span class="info-val">{{ $t->status_label }}</span></div>
                <div class="info-row"><span class="info-label">Assigned To</span><span class="info-val">{{ $t->assignedTo?->name ?? 'Unassigned' }}</span></div>
                <div class="info-row"><span class="info-label">Order</span><span class="info-val">{{ $t->order?->order_number ?? '—' }}</span></div>
                <div class="info-row"><span class="info-label">Due Date</span><span class="info-val">{{ $t->due_date?->format('d M Y') ?? '—' }}</span></div>
                <div class="mt-3" style="font-size:.78rem;color:#334155;background:#f8fafc;border-radius:9px;padding:12px;">{{ $t->description }}</div>
            </div>

            {{-- History tab --}}
            <div class="detail-tabcontent" data-dtc="history" style="padding:14px 16px;max-height:420px;overflow-y:auto;">
                @forelse($t->replies->where('old_status', '!=', null)->filter(fn($r)=>$r->old_status !== $r->new_status) as $r)
                <div class="timeline-item">
                    <div class="timeline-icon" style="background:#8b5cf6;"><i class="bi bi-arrow-repeat"></i></div>
                    <div>
                        <div style="font-size:.76rem;font-weight:700;color:#0f172a;">{{ ucwords(str_replace('_',' ',$r->old_status)) }} &rarr; {{ ucwords(str_replace('_',' ',$r->new_status)) }}</div>
                        <div style="font-size:.68rem;color:#94a3b8;">by {{ $r->createdBy?->name ?? 'System' }} &middot; {{ $r->created_at->format('d M Y, h:i A') }}</div>
                    </div>
                </div>
                @empty
                <div class="text-center py-4" style="color:#94a3b8;font-size:.8rem;">No status changes yet</div>
                @endforelse
            </div>

            {{-- Notes tab --}}
            <div class="detail-tabcontent" data-dtc="notes" style="padding:14px 16px;max-height:420px;overflow-y:auto;">
                @forelse($t->replies->where('is_internal',1) as $r)
                <div class="msg-bubble msg-note mb-2" style="max-width:100%;">
                    <div style="font-size:.68rem;font-weight:700;margin-bottom:3px;">{{ $r->createdBy?->name ?? 'System' }}</div>
                    {{ $r->message }}
                    <div style="font-size:.6rem;color:#a16207;margin-top:3px;">{{ $r->created_at->format('d M, h:i A') }}</div>
                </div>
                @empty
                <div class="text-center py-4" style="color:#94a3b8;font-size:.8rem;">No internal notes yet</div>
                @endforelse
            </div>

            {{-- Attachments tab --}}
            <div class="detail-tabcontent" data-dtc="attachments" style="padding:14px 16px;max-height:420px;overflow-y:auto;">
                @forelse($t->attachments as $a)
                <a href="{{ asset('storage/'.$a->file_path) }}" target="_blank" class="d-flex align-items-center gap-2 mb-2" style="text-decoration:none;color:inherit;padding:8px;border:1px solid #f1f5f9;border-radius:9px;">
                    <i class="bi {{ $a->icon }}" style="font-size:1.1rem;color:#ff8300;"></i>
                    <div style="flex:1;min-width:0;">
                        <div style="font-size:.76rem;font-weight:700;color:#0f172a;" class="text-truncate">{{ $a->file_name }}</div>
                        <div style="font-size:.64rem;color:#94a3b8;">{{ $a->uploadedBy?->name }} &middot; {{ $a->created_at->format('d M Y') }}</div>
                    </div>
                    <i class="bi bi-download" style="color:#94a3b8;"></i>
                </a>
                @empty
                <div class="text-center py-4" style="color:#94a3b8;font-size:.8rem;">No attachments yet</div>
                @endforelse
            </div>

            {{-- Tasks tab --}}
            <div class="detail-tabcontent" data-dtc="tasks" style="padding:14px 16px;max-height:420px;overflow-y:auto;">
                <form method="POST" action="{{ route('crm-tickets.tasks.add', $t) }}" class="d-flex gap-2 mb-3">
                    @csrf
                    <input type="text" name="title" class="form-control form-control-sm" placeholder="Add a task..." required style="border-radius:8px;font-size:.76rem;">
                    <input type="date" name="due_date" class="form-control form-control-sm" style="border-radius:8px;font-size:.76rem;width:130px;">
                    <button class="btn btn-sm" style="background:#ff8300;color:#fff;border-radius:8px;"><i class="bi bi-plus"></i></button>
                </form>
                @forelse($t->tasks as $task)
                <div class="d-flex align-items-center gap-2 mb-2" style="padding:8px;border:1px solid #f1f5f9;border-radius:9px;">
                    <form method="POST" action="{{ route('crm-tickets.tasks.toggle', $task) }}">
                        @csrf
                        <button type="submit" style="border:none;background:none;padding:0;">
                            <i class="bi {{ $task->is_completed ? 'bi-check-square-fill' : 'bi-square' }}" style="font-size:1rem;color:{{ $task->is_completed ? '#16a34a' : '#cbd5e1' }};"></i>
                        </button>
                    </form>
                    <div style="flex:1;">
                        <div style="font-size:.78rem;font-weight:600;color:#0f172a;text-decoration:{{ $task->is_completed?'line-through':'none' }};">{{ $task->title }}</div>
                        <div style="font-size:.64rem;color:#94a3b8;">{{ $task->due_date ? 'Due '.$task->due_date->format('d M Y') : 'No due date' }} &middot; {{ $task->assignedTo?->name }}</div>
                    </div>
                </div>
                @empty
                <div class="text-center py-4" style="color:#94a3b8;font-size:.8rem;">No tasks yet</div>
                @endforelse
            </div>

            {{-- Quick action buttons --}}
            <div class="d-flex gap-2 flex-wrap px-3 py-2" style="border-top:1px solid #f8fafc;">
                <form method="POST" action="{{ route('crm-tickets.status', $t) }}"><input type="hidden" name="status" value="in_progress">@csrf<button class="btn btn-sm" style="background:#f1f5f9;border-radius:8px;font-size:.7rem;font-weight:700;color:#475569;">In Progress</button></form>
                <form method="POST" action="{{ route('crm-tickets.escalate', $t) }}">@csrf<button class="btn btn-sm" style="background:#fee2e2;border-radius:8px;font-size:.7rem;font-weight:700;color:#991b1b;"><i class="bi bi-exclamation-triangle me-1"></i>Escalate</button></form>
                <form method="POST" action="{{ route('crm-tickets.status', $t) }}"><input type="hidden" name="status" value="resolved">@csrf<button class="btn btn-sm" style="background:#d1fae5;border-radius:8px;font-size:.7rem;font-weight:700;color:#065f46;"><i class="bi bi-check2 me-1"></i>Resolve</button></form>
            </div>

            {{-- Reply box --}}
            <div style="border-top:1px solid #f8fafc;padding:12px 16px;">
                <form method="POST" action="{{ route('crm-tickets.reply', $t) }}" enctype="multipart/form-data">
                    @csrf
                    <div class="d-flex gap-2 mb-2">
                        <label style="font-size:.72rem;font-weight:700;color:#0f172a;"><input type="radio" name="is_internal" value="0" checked> Reply</label>
                        <label style="font-size:.72rem;font-weight:700;color:#0f172a;"><input type="radio" name="is_internal" value="1"> Internal Note</label>
                    </div>
                    <textarea name="message" rows="2" class="form-control mb-2" placeholder="Type your message..." required style="border-radius:9px;font-size:.8rem;"></textarea>
                    <div class="d-flex justify-content-between align-items-center">
                        <input type="file" name="attachment" style="font-size:.7rem;max-width:160px;">
                        <div class="d-flex gap-2 align-items-center">
                            <select name="new_status" class="cs-filter-select">
                                <option value="">Keep status</option>
                                @foreach(['open'=>'Open','in_progress'=>'In Progress','pending'=>'Pending','resolved'=>'Resolved','closed'=>'Closed'] as $sv=>$sl)
                                <option value="{{ $sv }}">{{ $sl }}</option>
                                @endforeach
                            </select>
                            <button class="btn btn-sm" style="background:#ff8300;color:#fff;border-radius:8px;font-weight:700;font-size:.76rem;padding:7px 16px;"><i class="bi bi-send-fill me-1"></i>Send</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- ═══ RIGHT SIDEBAR ═══ --}}
    <div class="col-12 col-xl-3">
        {{-- Customer Info --}}
        <div class="side-card">
            <div class="side-card-head">
                <span class="side-card-title">Customer Information</span>
                @if($t->customer)<a href="{{ route('customer-lookup.index') }}" class="side-link">View Full Profile</a>@endif
            </div>
            <div class="d-flex align-items-center gap-2 mb-2">
                <div class="tk-avatar" style="width:38px;height:38px;background:{{ $avatarColors[$t->id % count($avatarColors)] }};font-size:.75rem;">{{ strtoupper(substr($custName,0,2)) }}</div>
                <div>
                    <div style="font-size:.85rem;font-weight:800;color:#0f172a;">{{ $custName }}</div>
                    <span style="font-size:.6rem;font-weight:700;color:#16a34a;background:#d1fae5;padding:1px 7px;border-radius:8px;">Active Customer</span>
                </div>
            </div>
            @if($t->customer?->mobile)<div class="info-row"><span class="info-label"><i class="bi bi-telephone me-1"></i>Mobile</span><span class="info-val">{{ $t->customer->mobile }}</span></div>@endif
            @if($t->customer?->email)<div class="info-row"><span class="info-label"><i class="bi bi-envelope me-1"></i>Email</span><span class="info-val">{{ $t->customer->email }}</span></div>@endif
            @if($t->customer?->city)<div class="info-row"><span class="info-label"><i class="bi bi-geo-alt me-1"></i>City</span><span class="info-val">{{ $t->customer->city }}</span></div>@endif
        </div>

        {{-- Ticket Information --}}
        <div class="side-card">
            <div class="side-card-head"><span class="side-card-title">Ticket Information</span></div>
            <div class="info-row"><span class="info-label">Channel</span><span class="info-val"><i class="bi {{ $t->channel_icon }} me-1"></i>{{ ucfirst($t->channel ?? 'whatsapp') }}</span></div>
            <div class="info-row"><span class="info-label">Category</span><span class="info-val">{{ $t->category_label }}</span></div>
            <div class="info-row"><span class="info-label">Priority</span><span class="info-val"><span class="tk-priority" style="background:{{ $pbg }};color:{{ $pfg }};">{{ ucfirst($t->priority) }}</span></span></div>
            <div class="info-row"><span class="info-label">Status</span><span class="info-val"><span class="tk-priority" style="background:{{ $sbg }};color:{{ $sfg }};">{{ ucwords(str_replace('_',' ',$t->status)) }}</span></span></div>
            <div class="info-row"><span class="info-label">Assigned To</span><span class="info-val">{{ $t->assignedTo?->name ?? 'Unassigned' }}</span></div>
            <div class="info-row"><span class="info-label">Due Date</span><span class="info-val">{{ $t->due_date?->format('d M Y') ?? '—' }}</span></div>
            @if(!$t->assigned_to && ($isAdmin))
            <form method="POST" action="{{ route('crm-tickets.assign', $t) }}" class="d-flex gap-1 mt-2">
                @csrf
                <select name="assigned_to" class="cs-filter-select" style="flex:1;" required>
                    <option value="">Assign to...</option>
                    @foreach($agents as $ag)<option value="{{ $ag->id }}">{{ $ag->name }}</option>@endforeach
                </select>
                <button class="btn btn-sm" style="background:#ff8300;color:#fff;border-radius:8px;font-size:.7rem;">Go</button>
            </form>
            @endif
        </div>

        {{-- Related Information --}}
        @if($t->order)
        <div class="side-card">
            <div class="side-card-head"><span class="side-card-title">Related Information</span></div>
            <div class="info-row"><span class="info-label">Order ID</span><span class="info-val">{{ $t->order->order_number }}</span></div>
            @if($t->order->speedaf_tracking_number)<div class="info-row"><span class="info-label">Tracking ID</span><span class="info-val">{{ $t->order->speedaf_tracking_number }}</span></div>@endif
            <div class="info-row"><span class="info-label">Status</span><span class="info-val">{{ ucwords(str_replace('_',' ', $t->order->shipment_type==='sea' ? $t->order->sea_status : $t->order->status)) }}</span></div>
        </div>
        @endif

        {{-- Activity Timeline --}}
        <div class="side-card">
            <div class="side-card-head"><span class="side-card-title">Activity Timeline</span></div>
            <div style="max-height:220px;overflow-y:auto;">
                <div class="timeline-item">
                    <div class="timeline-icon" style="background:#ff8300;"><i class="bi bi-plus-lg"></i></div>
                    <div><div style="font-size:.74rem;font-weight:700;color:#0f172a;">Ticket Created</div><div style="font-size:.66rem;color:#94a3b8;">by {{ $t->createdBy?->name ?? 'System' }} &middot; {{ $t->created_at->format('d M, h:i A') }}</div></div>
                </div>
                @foreach($timeline as $item)
                @php
                $icn = match($item['type']){'status'=>['bi-arrow-repeat','#8b5cf6'],'note'=>['bi-sticky','#f59e0b'],'attachment'=>['bi-paperclip','#0ea5e9'],default=>['bi-chat-dots','#16a34a']};
                $ts = ($item['r'] ?? $item['a'])->created_at;
                $by = ($item['r'] ?? $item['a'])->createdBy?->name ?? ($item['a'] ?? null)?->uploadedBy?->name ?? 'System';
                @endphp
                <div class="timeline-item">
                    <div class="timeline-icon" style="background:{{ $icn[1] }};"><i class="bi {{ $icn[0] }}"></i></div>
                    <div>
                        <div style="font-size:.74rem;font-weight:700;color:#0f172a;">
                            @if($item['type']==='status') Status Changed
                            @elseif($item['type']==='note') Note Added
                            @elseif($item['type']==='attachment') Attachment Added
                            @else Customer Reply @endif
                        </div>
                        <div style="font-size:.66rem;color:#94a3b8;">by {{ $by }} &middot; {{ $ts->format('d M, h:i A') }}</div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>

        {{-- Tasks summary --}}
        <div class="side-card">
            <div class="side-card-head"><span class="side-card-title">Tasks ({{ $t->tasks->count() }})</span></div>
            @forelse($t->tasks->take(3) as $task)
            <div class="d-flex align-items-center gap-2 mb-2">
                <i class="bi {{ $task->is_completed ? 'bi-check-square-fill' : 'bi-square' }}" style="color:{{ $task->is_completed ? '#16a34a' : '#cbd5e1' }};"></i>
                <div style="flex:1;">
                    <div style="font-size:.74rem;font-weight:600;color:#0f172a;">{{ $task->title }}</div>
                    <div style="font-size:.62rem;color:#94a3b8;">Due {{ $task->due_date?->format('d M Y') ?? '—' }}</div>
                </div>
            </div>
            @empty
            <div style="font-size:.76rem;color:#94a3b8;">No tasks yet</div>
            @endforelse
        </div>

        {{-- Satisfaction rating --}}
        <div class="side-card">
            <div class="side-card-head"><span class="side-card-title">Satisfaction</span></div>
            <div style="font-size:.72rem;color:#94a3b8;margin-bottom:6px;">Rate this conversation</div>
            <form method="POST" action="{{ route('crm-tickets.rate', $t) }}" class="star-rate" id="starForm">
                @csrf
                <input type="hidden" name="rating" id="ratingInput" value="{{ $t->satisfaction_rating }}">
                @for($s=1;$s<=5;$s++)
                <i class="bi bi-star-fill {{ $s <= ($t->satisfaction_rating ?? 0) ? 'filled' : '' }}" data-star="{{ $s }}" onclick="setRating({{ $s }})"></i>
                @endfor
            </form>
            @if($t->satisfaction_rating)
            <div style="font-size:.72rem;color:#94a3b8;margin-top:6px;">{{ number_format($t->satisfaction_rating,1) }} Rating</div>
            @endif
        </div>

        {{-- Quick actions --}}
        <div class="side-card">
            <div class="side-card-head"><span class="side-card-title">Quick Actions</span></div>
            <form method="POST" action="{{ route('crm-tickets.status', $t) }}"><input type="hidden" name="status" value="resolved">@csrf<button class="qa-btn" style="background:#d1fae5;color:#065f46;"><i class="bi bi-check2-circle me-1"></i>Mark as Resolved</button></form>
            <form method="POST" action="{{ route('crm-tickets.escalate', $t) }}"><input type="hidden" name="reason" value="Manually escalated">@csrf<button class="qa-btn" style="background:#fee2e2;color:#991b1b;"><i class="bi bi-arrow-up-circle me-1"></i>Escalate Ticket</button></form>
            <button class="qa-btn" style="background:#e0f2fe;color:#075985;" data-bs-toggle="modal" data-bs-target="#mergeModal{{ $t->id }}"><i class="bi bi-intersect me-1"></i>Merge Ticket</button>
            <form method="POST" action="{{ route('crm-tickets.status', $t) }}"><input type="hidden" name="status" value="closed">@csrf<button class="qa-btn" style="background:#fee2e2;color:#991b1b;"><i class="bi bi-x-circle me-1"></i>Close Ticket</button></form>
        </div>
    </div>

    {{-- Merge modal --}}
    <div class="modal fade" id="mergeModal{{ $t->id }}" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content" style="border-radius:14px;">
                <form method="POST" action="{{ route('crm-tickets.merge', $t) }}">
                    @csrf
                    <div class="modal-header"><h6 class="modal-title">Merge Ticket into...</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        <select name="merge_into" class="form-select" required>
                            <option value="">Select target ticket...</option>
                            @foreach(\App\Models\CrmTicket::where('id','!=',$t->id)->latest()->limit(50)->get() as $ot)
                            <option value="{{ $ot->id }}">{{ $ot->ticket_number }} — {{ \Illuminate\Support\Str::limit($ot->subject,40) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="modal-footer"><button class="btn btn-sm" style="background:#ff8300;color:#fff;">Merge</button></div>
                </form>
            </div>
        </div>
    </div>
    @else
    <div class="col-12 col-xl-8">
        <div class="tk-panel text-center py-5" style="color:#94a3b8;">
            <i class="bi bi-headset" style="font-size:2.5rem;display:block;margin-bottom:10px;"></i>
            Select a ticket from the list to view details
        </div>
    </div>
    @endif
</div>

@endsection

@push('scripts')
<script>
function switchDT(el) {
    const wrap = el.closest('.tk-panel');
    wrap.querySelectorAll('.detail-tab').forEach(t => t.classList.remove('active'));
    wrap.querySelectorAll('.detail-tabcontent').forEach(c => c.classList.remove('active'));
    el.classList.add('active');
    wrap.querySelector('[data-dtc="'+el.dataset.dt+'"]').classList.add('active');
}
function setRating(n) {
    document.getElementById('ratingInput').value = n;
    document.querySelectorAll('.star-rate i').forEach(i => {
        i.classList.toggle('filled', parseInt(i.dataset.star) <= n);
    });
    document.getElementById('starForm').submit();
}
</script>
@endpush
