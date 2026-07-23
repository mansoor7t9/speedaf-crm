@extends('layouts.app')
@section('title', 'Email Activity')
@section('content')

<style>
.ea-kpi { background:#fff;border:1px solid #f1f5f9;border-radius:14px;padding:16px;height:100%; }
.ea-kpi-icon { width:36px;height:36px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:.92rem;flex-shrink:0; }
.ea-kpi-label { font-size:.76rem;font-weight:700;color:#334155; }
.ea-kpi-value { font-size:1.35rem;font-weight:800;color:#0f172a;margin-top:6px; }
.ea-kpi-sub { font-size:.68rem;color:#94a3b8;margin-top:2px; }
.ea-filter { font-size:.72rem;font-weight:600;color:#475569;background:#fff;border:1px solid #e2e8f0;border-radius:9px;padding:7px 10px; }
.type-badge { font-size:.62rem;font-weight:700;padding:3px 10px;border-radius:20px;white-space:nowrap; }
.result-badge { font-size:.68rem;font-weight:700;padding:3px 10px;border-radius:20px;white-space:nowrap;display:inline-flex;align-items:center;gap:4px; }
.avatar-sq { width:32px;height:32px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:.68rem;font-weight:800;color:#fff;flex-shrink:0; }
</style>

@php
$fmt = fn($n) => number_format($n);
$avatarColors = ['#0ea5e9','#8b5cf6','#f59e0b','#10b981','#ef4444','#6366f1'];
@endphp

<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
    <div>
        <h1 class="page-title mb-0"><i class="bi bi-envelope-fill me-2" style="color:#ff8300;"></i>Email Activity</h1>
        <p class="page-subtitle mb-0">Track all automated emails sent based on shipment status changes.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('emails.settings') }}" class="btn btn-sm" style="background:#ff8300;color:#fff;border-radius:9px;font-weight:700;font-size:.78rem;"><i class="bi bi-gear-fill me-1"></i>Notification Settings</a>
        <a href="{{ route('emails.export', request()->query()) }}" class="btn btn-sm" style="background:#fff;border:1px solid #e2e8f0;border-radius:9px;font-weight:700;font-size:.78rem;"><i class="bi bi-download me-1"></i>Export</a>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-md-4 col-xl-2dot4" style="flex:0 0 20%;max-width:20%;">
        <div class="ea-kpi">
            <div class="d-flex align-items-center gap-2"><div class="ea-kpi-icon" style="background:#eef2ff;color:#4f46e5;"><i class="bi bi-envelope-fill"></i></div><div class="ea-kpi-label">Total Emails</div></div>
            <div class="ea-kpi-value">{{ $fmt($stats['total']) }}</div>
            <div class="ea-kpi-sub">All time emails sent</div>
        </div>
    </div>
    <div class="col-6 col-md-4" style="flex:0 0 20%;max-width:20%;">
        <div class="ea-kpi">
            <div class="d-flex align-items-center gap-2"><div class="ea-kpi-icon" style="background:#d1fae5;color:#16a34a;"><i class="bi bi-send-fill"></i></div><div class="ea-kpi-label">Sent Successfully</div></div>
            <div class="ea-kpi-value">{{ $fmt($stats['sent']) }}</div>
            <div class="ea-kpi-sub" style="color:#16a34a;font-weight:700;">{{ $stats['sent_pct'] }}% delivered</div>
        </div>
    </div>
    <div class="col-6 col-md-4" style="flex:0 0 20%;max-width:20%;">
        <div class="ea-kpi">
            <div class="d-flex align-items-center gap-2"><div class="ea-kpi-icon" style="background:#fee2e2;color:#ef4444;"><i class="bi bi-x-octagon-fill"></i></div><div class="ea-kpi-label">Failed</div></div>
            <div class="ea-kpi-value">{{ $fmt($stats['failed']) }}</div>
            <div class="ea-kpi-sub" style="color:#ef4444;font-weight:700;">{{ $stats['failed_pct'] }}% failed</div>
        </div>
    </div>
    <div class="col-6 col-md-4" style="flex:0 0 20%;max-width:20%;">
        <div class="ea-kpi">
            <div class="d-flex align-items-center gap-2"><div class="ea-kpi-icon" style="background:#e0f2fe;color:#0ea5e9;"><i class="bi bi-pencil-square"></i></div><div class="ea-kpi-label">Skipped (No Email)</div></div>
            <div class="ea-kpi-value">{{ $fmt($stats['skipped']) }}</div>
            <div class="ea-kpi-sub">{{ $stats['skipped_pct'] }}% skipped</div>
        </div>
    </div>
    <div class="col-6 col-md-4" style="flex:0 0 20%;max-width:20%;">
        <div class="ea-kpi">
            <div class="d-flex align-items-center gap-2"><div class="ea-kpi-icon" style="background:#fff7ed;color:#ff8300;"><i class="bi bi-calendar-day-fill"></i></div><div class="ea-kpi-label">Sent Today</div></div>
            <div class="ea-kpi-value">{{ $fmt($stats['today']) }}</div>
            <div class="ea-kpi-sub">Today's total</div>
        </div>
    </div>
</div>

<form method="GET" class="card mb-3" style="border-radius:14px;padding:14px 16px;">
    <div class="d-flex gap-2 flex-wrap align-items-center">
        <div style="position:relative;flex:1;min-width:220px;">
            <i class="bi bi-search" style="position:absolute;left:11px;top:50%;transform:translateY(-50%);color:#94a3b8;font-size:.75rem;"></i>
            <input type="text" name="search" class="ea-filter" style="width:100%;padding-left:30px;" placeholder="Search by order #, customer, email, or subject..." value="{{ request('search') }}">
        </div>
        <select name="status" class="ea-filter">
            <option value="">All Status</option>
            <option value="sent" {{ request('status')==='sent'?'selected':'' }}>Sent</option>
            <option value="failed" {{ request('status')==='failed'?'selected':'' }}>Failed</option>
            <option value="skipped" {{ request('status')==='skipped'?'selected':'' }}>Skipped</option>
        </select>
        <select name="type" class="ea-filter">
            <option value="">All Types</option>
            <option value="air" {{ request('type')==='air'?'selected':'' }}>Air</option>
            <option value="sea" {{ request('type')==='sea'?'selected':'' }}>Sea</option>
        </select>
        <input type="date" name="date_from" class="ea-filter" value="{{ request('date_from') }}">
        <input type="date" name="date_to" class="ea-filter" value="{{ request('date_to') }}">
        <button class="btn btn-sm" style="background:#ff8300;color:#fff;border-radius:9px;font-weight:700;font-size:.74rem;"><i class="bi bi-funnel me-1"></i>Filter</button>
        <a href="{{ route('emails.index') }}" class="btn btn-sm" style="background:#f1f5f9;color:#475569;border-radius:9px;font-weight:700;font-size:.74rem;">Reset</a>
    </div>
</form>

<div class="card" style="border-radius:14px;overflow:hidden;">
    <div class="px-3 pt-3" style="font-size:.72rem;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:.5px;">Email Logs</div>
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead>
                <tr style="font-size:.62rem;color:#94a3b8;text-transform:uppercase;">
                    <th class="px-3 py-2">Order #</th><th>Customer</th><th>Email</th><th>Type</th><th>Status Trigger</th><th>Subject</th><th>Sent At</th><th>Result</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $i => $log)
                @php
                [$typeLabel, $typeColor] = $log->sent_status === 'skipped' ? ['Skipped', '#94a3b8'] : (\App\Http\Controllers\EmailController::$typeMap[$log->status_trigger] ?? ['General Info', '#8b5cf6']);
                @endphp
                <tr style="font-size:.8rem;">
                    <td class="px-3 py-2 fw-700">{{ $log->order_number ?? '—' }}</td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <div class="avatar-sq" style="background:{{ $avatarColors[$i % count($avatarColors)] }};">{{ strtoupper(substr($log->customer_name ?? '??', 0, 2)) }}</div>
                            <span class="fw-600">{{ $log->customer_name ?? '—' }}</span>
                        </div>
                    </td>
                    <td style="color:#64748b;">{{ $log->customer_email ?? '—' }}</td>
                    <td><span class="type-badge" style="background:{{ $typeColor }}1a;color:{{ $typeColor }};">{{ $typeLabel }}</span></td>
                    <td style="color:#64748b;">{{ ucwords(str_replace('_',' ', $log->status_trigger ?? '')) }}</td>
                    <td style="max-width:200px;" class="text-truncate">{{ $log->subject }}</td>
                    <td style="color:#94a3b8;white-space:nowrap;">{{ $log->sent_at?->format('d M Y, h:i A') }}</td>
                    <td>
                        @if($log->sent_status === 'sent')
                        <span class="result-badge" style="background:#d1fae5;color:#065f46;"><i class="bi bi-check-circle-fill"></i>Sent</span>
                        @elseif($log->sent_status === 'failed')
                        <span class="result-badge" style="background:#fee2e2;color:#991b1b;" title="{{ $log->error_message }}"><i class="bi bi-x-circle-fill"></i>Failed</span>
                        @else
                        <span class="result-badge" style="background:#f1f5f9;color:#64748b;"><i class="bi bi-dash-circle-fill"></i>Skipped</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center py-5" style="color:#94a3b8;">No email activity yet</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="d-flex justify-content-between align-items-center px-3 py-2" style="border-top:1px solid #f8fafc;font-size:.72rem;color:#94a3b8;">
        <span>Showing {{ $logs->firstItem() ?? 0 }} to {{ $logs->lastItem() ?? 0 }} of {{ $logs->total() }} entries</span>
        {{ $logs->links() }}
    </div>
</div>

@endsection
