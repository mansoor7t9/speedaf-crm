@extends('layouts.app')
@section('title', 'Emails')
@section('content')

<style>
.em-kpi { background:#fff;border:1px solid #f1f5f9;border-radius:14px;padding:14px 16px;height:100%; }
.em-kpi-label { font-size:.7rem;font-weight:700;color:#64748b; }
.em-kpi-value { font-size:1.3rem;font-weight:800;color:#0f172a;margin-top:4px; }
.em-filter { font-size:.72rem;font-weight:600;color:#475569;background:#fff;border:1px solid #e2e8f0;border-radius:9px;padding:7px 10px; }
.status-pill { font-size:.62rem;font-weight:700;padding:3px 10px;border-radius:20px;white-space:nowrap; }
</style>

@php
$statusColors = ['sent'=>['#d1fae5','#065f46'],'failed'=>['#fee2e2','#991b1b'],'skipped'=>['#f1f5f9','#475569']];
@endphp

<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
    <div>
        <h1 class="page-title mb-0"><i class="bi bi-envelope-fill me-2" style="color:#ff8300;"></i>Emails</h1>
        <p class="page-subtitle mb-0">Every automatic email sent to customers on shipment status changes</p>
    </div>
    <a href="{{ route('emails.settings') }}" class="btn btn-sm" style="background:#ff8300;color:#fff;border-radius:9px;font-weight:700;"><i class="bi bi-gear-fill me-1"></i>Notification Settings</a>
</div>

<div class="row g-3 mb-3">
    @foreach([
        ['bi-envelope','Total Emails', $stats['total'], '#4f46e5'],
        ['bi-check-circle-fill','Sent', $stats['sent'], '#16a34a'],
        ['bi-x-circle-fill','Failed', $stats['failed'], '#ef4444'],
        ['bi-slash-circle','Skipped (No Email)', $stats['skipped'], '#94a3b8'],
        ['bi-calendar-day','Sent Today', $stats['today'], '#0ea5e9'],
    ] as [$icon,$label,$val,$clr])
    <div class="col-6 col-md-4 col-xl-2">
        <div class="em-kpi">
            <div class="d-flex align-items-center gap-2">
                <div style="width:32px;height:32px;border-radius:9px;background:{{ $clr }}1a;color:{{ $clr }};display:flex;align-items:center;justify-content:center;"><i class="bi {{ $icon }}"></i></div>
                <div class="em-kpi-label">{{ $label }}</div>
            </div>
            <div class="em-kpi-value">{{ number_format($val) }}</div>
        </div>
    </div>
    @endforeach
</div>

<form method="GET" class="card mb-3" style="border-radius:14px;padding:14px 16px;">
    <div class="d-flex gap-2 flex-wrap align-items-center">
        <input type="text" name="search" class="em-filter" style="flex:1;min-width:180px;" placeholder="Search order #, customer, email..." value="{{ request('search') }}">
        <select name="status" class="em-filter">
            <option value="">All Results</option>
            <option value="sent" {{ request('status')==='sent'?'selected':'' }}>Sent</option>
            <option value="failed" {{ request('status')==='failed'?'selected':'' }}>Failed</option>
            <option value="skipped" {{ request('status')==='skipped'?'selected':'' }}>Skipped</option>
        </select>
        <select name="type" class="em-filter">
            <option value="">Air + Sea</option>
            <option value="air" {{ request('type')==='air'?'selected':'' }}>Air Only</option>
            <option value="sea" {{ request('type')==='sea'?'selected':'' }}>Sea Only</option>
        </select>
        <input type="date" name="date_from" class="em-filter" value="{{ request('date_from') }}">
        <input type="date" name="date_to" class="em-filter" value="{{ request('date_to') }}">
        <button class="btn btn-sm" style="background:#ff8300;color:#fff;border-radius:9px;font-weight:700;font-size:.74rem;">Filter</button>
        <a href="{{ route('emails.index') }}" class="btn btn-sm" style="background:#f1f5f9;color:#475569;border-radius:9px;font-weight:700;font-size:.74rem;">Reset</a>
    </div>
</form>

<div class="card" style="border-radius:14px;overflow:hidden;">
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead>
                <tr style="font-size:.62rem;color:#94a3b8;text-transform:uppercase;background:#f8fafc;">
                    <th class="px-3 py-2">Order #</th><th>Customer</th><th>Email</th><th>Type</th><th>Status Trigger</th><th>Subject</th><th>Sent At</th><th class="px-3">Result</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                @php [$bg,$fg] = $statusColors[$log->sent_status] ?? ['#f1f5f9','#475569']; @endphp
                <tr style="font-size:.78rem;">
                    <td class="px-3 py-2 fw-700">{{ $log->order_number ?? '—' }}</td>
                    <td>{{ $log->customer_name ?? '—' }}</td>
                    <td style="color:#64748b;">{{ $log->customer_email ?? '—' }}</td>
                    <td><span class="status-pill" style="background:#f1f5f9;color:#475569;">{{ strtoupper($log->shipment_type ?? '—') }}</span></td>
                    <td style="color:#64748b;">{{ ucwords(str_replace('_',' ',$log->status_trigger ?? '')) }}</td>
                    <td style="max-width:220px;" class="text-truncate" title="{{ $log->subject }}">{{ $log->subject ?? '—' }}</td>
                    <td style="color:#94a3b8;">{{ $log->sent_at?->format('d M Y, h:i A') }}</td>
                    <td class="px-3">
                        <span class="status-pill" style="background:{{ $bg }};color:{{ $fg }};" title="{{ $log->error_message }}">{{ ucfirst($log->sent_status) }}</span>
                        @if($log->sent_status === 'failed' && $log->error_message)
                        <i class="bi bi-info-circle ms-1" style="color:#ef4444;cursor:help;" title="{{ $log->error_message }}"></i>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center py-5" style="color:#94a3b8;">No emails sent yet</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-2" style="font-size:.72rem;">{{ $logs->links() }}</div>
</div>

@endsection
