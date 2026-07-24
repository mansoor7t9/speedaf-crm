@extends('layouts.app')
@section('title', 'WhatsApp Analytics')
@section('content')

<style>
.an-kpi { background:#fff;border:1px solid #f1f5f9;border-radius:14px;padding:16px;height:100%; }
.an-kpi-label { font-size:.72rem;font-weight:700;color:#64748b; }
.an-kpi-value { font-size:1.35rem;font-weight:800;color:#0f172a;margin-top:6px; }
</style>

<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
    <div>
        <h1 class="page-title mb-0"><i class="bi bi-graph-up me-2" style="color:#25d366;"></i>WhatsApp Analytics</h1>
        <p class="page-subtitle mb-0">Volume, response times, and agent performance</p>
    </div>
    <a href="{{ route('whatsapp.index') }}" class="btn btn-sm" style="background:#fff;border:1px solid #e2e8f0;border-radius:9px;font-weight:700;font-size:.78rem;"><i class="bi bi-arrow-left me-1"></i>Back to Inbox</a>
</div>

<form method="GET" class="card mb-3" style="border-radius:14px;padding:14px 16px;">
    <div class="d-flex gap-2 align-items-center flex-wrap">
        <input type="date" name="date_from" class="form-control form-control-sm" style="max-width:160px;" value="{{ $from->format('Y-m-d') }}">
        <span style="font-size:.8rem;color:#94a3b8;">to</span>
        <input type="date" name="date_to" class="form-control form-control-sm" style="max-width:160px;" value="{{ $to->format('Y-m-d') }}">
        <button class="btn btn-sm" style="background:#25d366;color:#fff;border-radius:9px;font-weight:700;font-size:.76rem;">Apply</button>
    </div>
</form>

<div class="row g-3 mb-3">
    @foreach([
        ['bi-chat-dots-fill','New Conversations', $stats['total_conversations'], '#25d366'],
        ['bi-envelope-fill','Total Messages', $stats['total_messages'], '#0ea5e9'],
        ['bi-arrow-down-circle-fill','Inbound', $stats['inbound'], '#8b5cf6'],
        ['bi-arrow-up-circle-fill','Outbound', $stats['outbound'], '#f59e0b'],
        ['bi-stopwatch-fill','Avg. First Response', $avgResponseMinutes !== null ? $avgResponseMinutes.' min' : '—', '#ef4444'],
    ] as [$icon,$label,$val,$clr])
    <div class="col-6 col-md-4 col-xl-2">
        <div class="an-kpi">
            <div class="d-flex align-items-center gap-2"><div style="width:32px;height:32px;border-radius:9px;background:{{ $clr }}1a;color:{{ $clr }};display:flex;align-items:center;justify-content:center;"><i class="bi {{ $icon }}"></i></div><div class="an-kpi-label">{{ $label }}</div></div>
            <div class="an-kpi-value">{{ is_numeric($val) ? number_format($val) : $val }}</div>
        </div>
    </div>
    @endforeach
</div>

<div class="row g-3">
    <div class="col-12 col-xl-8">
        <div class="card" style="border-radius:14px;padding:20px;">
            <div style="font-size:.9rem;font-weight:800;color:#0f172a;margin-bottom:14px;">Daily Message Volume</div>
            <canvas id="volChart" height="90"></canvas>
        </div>
    </div>
    <div class="col-12 col-xl-4">
        <div class="card" style="border-radius:14px;padding:20px;">
            <div style="font-size:.9rem;font-weight:800;color:#0f172a;margin-bottom:14px;">Top Agents (by replies sent)</div>
            @forelse($agentStats->take(8) as $i => $a)
            <div class="d-flex justify-content-between align-items-center" style="padding:8px 0;border-bottom:1px solid #f8fafc;font-size:.82rem;">
                <span><span style="color:#94a3b8;font-weight:700;margin-right:6px;">{{ $i+1 }}.</span>{{ $a['user']?->name ?? 'Unknown' }}</span>
                <span class="fw-800">{{ $a['count'] }}</span>
            </div>
            @empty
            <div style="text-align:center;color:#94a3b8;font-size:.8rem;padding:20px 0;">No replies sent in this range yet</div>
            @endforelse
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('volChart'), {
    type: 'bar',
    data: {
        labels: {!! json_encode(array_keys($daily)) !!},
        datasets: [
            { label: 'Inbound', data: {!! json_encode(array_column($daily, 'inbound')) !!}, backgroundColor: '#8b5cf6', borderRadius: 4 },
            { label: 'Outbound', data: {!! json_encode(array_column($daily, 'outbound')) !!}, backgroundColor: '#25d366', borderRadius: 4 }
        ]
    },
    options: { plugins: { legend: { position: 'top' } }, scales: { x: { grid: { display: false } }, y: { grid: { color: '#f8fafc' } } } }
});
</script>
@endpush
