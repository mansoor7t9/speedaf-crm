@extends('layouts.app')
@section('title', 'Customer Lookup')
@section('content')

<style>
.cl-kpi { background:#fff; border:1px solid #f1f5f9; border-radius:14px; padding:14px 16px; height:100%; box-shadow:0 1px 3px rgba(0,0,0,.04); }
.cl-kpi-icon { width:36px;height:36px;border-radius:10px;background:#fff3e6;color:#ff8300;display:flex;align-items:center;justify-content:center;font-size:.92rem;flex-shrink:0; }
.cl-kpi-label { font-size:.66rem;font-weight:600;color:#64748b; }
.cl-kpi-value { font-size:1.05rem;font-weight:800;color:#0f172a;letter-spacing:-.2px; }
.cl-panel { background:#fff; border:1px solid #f1f5f9; border-radius:14px; box-shadow:0 1px 3px rgba(0,0,0,.04); height:100%; }
.cl-panel-head { display:flex;align-items:center;justify-content:space-between;padding:14px 18px 8px; }
.cl-panel-title { font-size:.85rem;font-weight:800;color:#0f172a; }
.cl-status-pill { font-size:.62rem;font-weight:700;padding:3px 9px;border-radius:20px;white-space:nowrap; }
.cl-tier-badge { display:inline-flex;align-items:center;gap:5px;font-size:.68rem;font-weight:800;padding:4px 11px;border-radius:20px;color:#fff; }
</style>

@php
$fmt = fn($n) => 'PKR ' . number_format((float)$n);
$statusColors = [
    'delivered' => ['#d1fae5','#065f46'], 'pending' => ['#fef3c7','#92400e'],
    'cancelled' => ['#fee2e2','#991b1b'], 'resolved' => ['#d1fae5','#065f46'],
];
$pillFor = function($status) use ($statusColors) {
    $s = str_replace('_',' ', $status ?? 'pending');
    [$bg,$fg] = $statusColors[$status] ?? ['#e0f2fe','#075985'];
    return '<span class="cl-status-pill" style="background:'.$bg.';color:'.$fg.';">'.ucwords($s).'</span>';
};
@endphp

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="bi bi-person-lines-fill me-2" style="color:#ff8300;"></i>Customer Lookup</h1>
        <p class="page-subtitle">Search by mobile number, name, WhatsApp or customer code — get the full 360° profile</p>
    </div>
</div>

<div class="card mb-4" style="border-radius:14px;padding:20px;">
    <form action="{{ route('customer-lookup.search') }}" method="POST" class="d-flex gap-2">
        @csrf
        <div style="position:relative;flex:1;">
            <i class="bi bi-search" style="position:absolute;left:16px;top:50%;transform:translateY(-50%);color:#94a3b8;"></i>
            <input type="text" name="query" class="form-control form-control-lg" style="padding-left:42px;border-radius:11px;"
                   placeholder="Enter mobile, name, WhatsApp, or customer code..." value="{{ $q ?? '' }}" required autofocus>
        </div>
        <button type="submit" class="btn btn-crm btn-lg px-4" style="border-radius:11px;"><i class="bi bi-search me-1"></i>Search</button>
    </form>
</div>

@isset($customers)
@if($customers->isEmpty())
<div class="card text-center py-5" style="border-radius:14px;">
    <i class="bi bi-person-x" style="font-size:2.5rem;color:#e2e8f0;display:block;margin-bottom:10px;"></i>
    <div style="color:#94a3b8;">No customer found matching "{{ $q }}"</div>
</div>

@elseif(!$selectedCustomer)
{{-- Multiple results --}}
<div class="card" style="border-radius:14px;overflow:hidden;">
    <div class="card-header py-2 px-4" style="background:#f8fafc;">
        <h6 class="mb-0 fw-600" style="font-size:.82rem;">{{ $customers->count() }} Result(s) Found</h6>
    </div>
    @foreach($customers as $cust)
    <form action="{{ route('customer-lookup.search') }}" method="POST" style="border-bottom:1px solid #f8fafc;">
        @csrf
        <input type="hidden" name="query" value="{{ $q }}">
        <input type="hidden" name="customer_id" value="{{ $cust->id }}">
        <button type="submit" style="width:100%;border:none;background:none;text-align:left;padding:14px 20px;display:flex;align-items:center;gap:12px;cursor:pointer;">
            <div style="width:36px;height:36px;border-radius:10px;background:linear-gradient(135deg,#ff8300,#ffb347);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <span style="font-size:.75rem;font-weight:800;color:#fff;">{{ strtoupper(substr($cust->name,0,2)) }}</span>
            </div>
            <div style="flex:1;">
                <div style="font-weight:700;font-size:.88rem;color:#0f172a;">{{ $cust->name }}</div>
                <div style="font-size:.75rem;color:#94a3b8;">{{ $cust->mobile }} &nbsp;·&nbsp; {{ $cust->customer_code }} &nbsp;·&nbsp; {{ $cust->branch->name ?? '—' }}</div>
            </div>
            <i class="bi bi-chevron-right" style="color:#cbd5e1;"></i>
        </button>
    </form>
    @endforeach
</div>

@else
{{-- ═══ FULL 360° CUSTOMER PROFILE ═══ --}}

{{-- Profile header --}}
<div class="card mb-3" style="border-radius:14px;padding:22px;">
    <div class="d-flex align-items-center gap-3 flex-wrap">
        <div style="width:56px;height:56px;border-radius:14px;background:linear-gradient(135deg,#ff8300,#ffb347);display:flex;align-items:center;justify-content:center;flex-shrink:0;box-shadow:0 4px 12px rgba(255,131,0,.3);">
            <span style="font-size:1.2rem;font-weight:800;color:#fff;">{{ strtoupper(substr($selectedCustomer->name,0,2)) }}</span>
        </div>
        <div style="flex:1;min-width:200px;">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <div style="font-weight:800;font-size:1.15rem;color:#0f172a;">{{ $selectedCustomer->name }}</div>
                @if($tier)
                <span class="cl-tier-badge" style="background:{{ $tier[1] }};"><i class="bi {{ $tier[2] }}"></i>{{ $tier[0] }} Customer</span>
                @endif
                @if($selectedCustomer->company_name)
                <span style="font-size:.7rem;color:#94a3b8;"><i class="bi bi-building me-1"></i>{{ $selectedCustomer->company_name }}</span>
                @endif
            </div>
            <div style="font-size:.8rem;color:#94a3b8;margin-top:3px;">
                <i class="bi bi-phone me-1"></i>{{ $selectedCustomer->mobile }}
                &nbsp;·&nbsp; <i class="bi bi-upc-scan me-1"></i>{{ $selectedCustomer->customer_code }}
                &nbsp;·&nbsp; <i class="bi bi-geo-alt me-1"></i>{{ $selectedCustomer->branch->name ?? '—' }}
                @if($stats['tenure_days'] > 0)
                &nbsp;·&nbsp; <i class="bi bi-calendar-check me-1"></i>Customer for {{ $stats['tenure_days'] }} days
                @endif
            </div>
        </div>
        <div class="d-flex gap-2">
            @if($selectedCustomer->whatsapp)
            <a href="https://wa.me/{{ preg_replace('/[^0-9]/','',$selectedCustomer->whatsapp) }}" target="_blank" class="btn btn-sm" style="background:#25d366;color:#fff;border-radius:9px;"><i class="bi bi-whatsapp me-1"></i>WhatsApp</a>
            @endif
            <a href="tel:{{ $selectedCustomer->mobile }}" class="btn btn-sm" style="background:#f1f5f9;color:#475569;border-radius:9px;"><i class="bi bi-telephone-fill me-1"></i>Call</a>
            <a href="{{ route('customers.edit', $selectedCustomer->id) }}" class="btn btn-sm" style="background:#fff7ed;color:#ff8300;border-radius:9px;"><i class="bi bi-pencil-fill me-1"></i>Edit</a>
        </div>
    </div>
</div>

{{-- KPI strip --}}
<div class="row g-3 mb-3">
    @foreach([
        ['bi-cash-coin','Total Spent (Paid)', $fmt($stats['total_spent']), '#16a34a'],
        ['bi-receipt','Outstanding', $fmt($stats['outstanding']), '#ef4444'],
        ['bi-box-seam','Total Orders', number_format($stats['order_count']), '#ff8300'],
        ['bi-graph-up','Avg. Order Value', $fmt($stats['avg_order']), '#0ea5e9'],
        ['bi-check2-circle','On-Time Delivery', $stats['on_time_rate'].'%', '#8b5cf6'],
        ['bi-headset','Complaints (Open/Resolved)', $stats['open_complaints'].' / '.$stats['resolved_complaints'], '#f59e0b'],
    ] as [$icon,$label,$value,$clr])
    <div class="col-6 col-md-4 col-xxl-2">
        <div class="cl-kpi">
            <div class="d-flex align-items-center gap-2 mb-1">
                <div class="cl-kpi-icon" style="color:{{ $clr }};background:{{ $clr }}1a;"><i class="bi {{ $icon }}"></i></div>
                <div class="cl-kpi-label">{{ $label }}</div>
            </div>
            <div class="cl-kpi-value">{{ $value }}</div>
        </div>
    </div>
    @endforeach
</div>

<div class="row g-3 mb-3">
    {{-- Spend trend --}}
    <div class="col-12 col-lg-4">
        <div class="cl-panel">
            <div class="cl-panel-head"><div class="cl-panel-title">Spend Trend (6 months)</div></div>
            <div style="padding:8px 18px 18px;"><canvas id="spendChart" height="130"></canvas></div>
            <div class="px-3 pb-3 d-flex justify-content-between" style="font-size:.7rem;color:#94a3b8;">
                <span><i class="bi bi-airplane-fill me-1" style="color:#ff8300;"></i>Air: {{ $stats['air_count'] }}</span>
                <span><i class="bi bi-water me-1" style="color:#0ea5e9;"></i>Sea: {{ $stats['sea_count'] }}</span>
                <span>Last order: {{ $stats['last_order_at']?->format('d M Y') ?? '—' }}</span>
            </div>
        </div>
    </div>

    {{-- Order history --}}
    <div class="col-12 col-lg-8">
        <div class="cl-panel">
            <div class="cl-panel-head">
                <div class="cl-panel-title"><i class="bi bi-box-seam me-2" style="color:#ff8300;"></i>Order History ({{ $orders->count() }})</div>
            </div>
            <div class="table-responsive" style="padding:0 8px 8px;">
                <table class="table table-sm mb-0">
                    <thead>
                        <tr style="font-size:.62rem;color:#94a3b8;text-transform:uppercase;">
                            <th class="px-3">Order #</th><th>CPLE #</th><th>Type</th><th>Status</th><th>Date</th><th class="text-end px-3">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($orders as $o)
                        <tr style="font-size:.78rem;">
                            <td class="px-3 fw-600">{{ $o->order_number ?? $o->speedaf_tracking_number ?? ('#'.$o->id) }}</td>
                            <td class="fw-600" style="color:#4338ca;">{{ $o->cple_tracking_number ?? '—' }}</td>
                            <td><i class="bi {{ $o->shipment_type==='sea' ? 'bi-water' : 'bi-airplane-fill' }}" style="color:#ff8300;"></i> {{ strtoupper($o->shipment_type) }}</td>
                            <td>{!! $pillFor($o->shipment_type==='sea' ? ($o->sea_status ?? 'pending') : ($o->status ?? 'pending')) !!}</td>
                            <td style="color:#94a3b8;">{{ $o->created_at?->format('d M Y') }}</td>
                            <td class="text-end px-3 fw-700">{{ $fmt($o->total_amount) }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="text-center py-4" style="color:#94a3b8;">No orders found</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    {{-- Invoice / payment history (new) --}}
    <div class="col-12 col-lg-7">
        <div class="cl-panel">
            <div class="cl-panel-head">
                <div class="cl-panel-title"><i class="bi bi-receipt-cutoff me-2" style="color:#16a34a;"></i>Invoice &amp; Payment History ({{ $invoices->count() }})</div>
                <a href="{{ route('invoices.index') }}" class="panel-link" style="font-size:.7rem;font-weight:700;color:#ff8300;text-decoration:none;">View All</a>
            </div>
            <div class="table-responsive" style="padding:0 8px 8px;">
                <table class="table table-sm mb-0">
                    <thead>
                        <tr style="font-size:.62rem;color:#94a3b8;text-transform:uppercase;">
                            <th class="px-3">Invoice #</th><th>Date</th><th>Status</th><th class="text-end px-3">Total</th><th class="text-end px-3">Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($invoices as $inv)
                        @php
                        $invColors = ['paid'=>['#d1fae5','#065f46'],'partial'=>['#fef3c7','#92400e'],'overdue'=>['#fee2e2','#991b1b'],'sent'=>['#e0f2fe','#075985'],'draft'=>['#f1f5f9','#475569']];
                        [$ibg,$ifg] = $invColors[$inv->status] ?? ['#f1f5f9','#475569'];
                        @endphp
                        <tr style="font-size:.78rem;">
                            <td class="px-3 fw-600">{{ $inv->invoice_number }}</td>
                            <td style="color:#94a3b8;">{{ $inv->invoice_date ? \Carbon\Carbon::parse($inv->invoice_date)->format('d M Y') : '—' }}</td>
                            <td><span class="cl-status-pill" style="background:{{ $ibg }};color:{{ $ifg }};">{{ ucfirst($inv->status) }}</span></td>
                            <td class="text-end px-3 fw-700">{{ $fmt($inv->total_amount) }}</td>
                            <td class="text-end px-3" style="color:{{ $inv->balance_due > 0 ? '#ef4444' : '#16a34a' }};font-weight:700;">{{ $fmt($inv->balance_due) }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center py-4" style="color:#94a3b8;">No invoices found</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Complaint history --}}
    <div class="col-12 col-lg-5">
        <div class="cl-panel">
            <div class="cl-panel-head">
                <div class="cl-panel-title"><i class="bi bi-headset me-2" style="color:#0ea5e9;"></i>Complaint History ({{ $complaints->count() }})</div>
            </div>
            <div style="padding:4px 18px 14px;max-height:320px;overflow-y:auto;">
                @forelse($complaints as $c)
                <div style="padding:10px 0;border-bottom:1px solid #f8fafc;">
                    <div style="display:flex;justify-content:space-between;align-items:center;">
                        <span class="cl-status-pill" style="background:{{ $c->status_color ?? '#f1f5f9' }};color:#fff;">{{ $c->status_label ?? ucfirst($c->status) }}</span>
                        <span style="font-size:.68rem;color:#94a3b8;">{{ $c->created_at->format('d M Y') }}</span>
                    </div>
                    <div style="font-size:.78rem;color:#334155;margin-top:4px;">{{ \Illuminate\Support\Str::limit($c->issue_description, 70) }}</div>
                </div>
                @empty
                <div style="text-align:center;padding:20px;color:#94a3b8;font-size:.83rem;">No complaints on record — clean history 🎉</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

@endif
@endisset

@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
@isset($spark)
const sparkData = {!! json_encode($spark) !!};
const spCtx = document.getElementById('spendChart');
if (spCtx) {
    const g = spCtx.getContext('2d').createLinearGradient(0,0,0,130);
    g.addColorStop(0,'rgba(255,131,0,.28)'); g.addColorStop(1,'rgba(255,131,0,0)');
    new Chart(spCtx, {
        type:'line',
        data:{ labels:['-5mo','-4mo','-3mo','-2mo','-1mo','This mo'], datasets:[{ data:sparkData, borderColor:'#ff8300', backgroundColor:g, fill:true, tension:.4, pointRadius:3, pointBackgroundColor:'#ff8300', borderWidth:2 }] },
        options:{ plugins:{legend:{display:false}}, scales:{ x:{grid:{display:false},ticks:{font:{size:9},color:'#94a3b8'}}, y:{grid:{color:'#f8fafc'},ticks:{font:{size:9},color:'#94a3b8',callback:v=>v>=1e6?(v/1e6)+'M':v>=1e3?(v/1e3)+'K':v}} }, maintainAspectRatio:true, responsive:true }
    });
}
@endisset
</script>
@endpush
