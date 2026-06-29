@extends('layouts.app')
@section('title', $customer->name)

@section('content')
<div class="page-header">
    <div class="d-flex align-items-center gap-3">
        <img src="https://ui-avatars.com/api/?name={{ urlencode($customer->name) }}&background=1a56db&color=fff&size=56"
             style="width:56px;height:56px;border-radius:14px;">
        <div>
            <h1 class="page-title mb-0">{{ $customer->name }}</h1>
            <div style="font-size:.82rem;color:var(--crm-muted);">
                {{ $customer->customer_code }}
                @if($customer->company_name) • {{ $customer->company_name }} @endif
            </div>
        </div>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('inquiries.create') }}?customer_id={{ $customer->id }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-plus me-1"></i>New Inquiry
        </a>
        <a href="{{ route('customers.edit', $customer) }}" class="btn btn-crm btn-sm">
            <i class="bi bi-pencil me-1"></i>Edit
        </a>
    </div>
</div>

<div class="row g-4">
    {{-- Left: Info --}}
    <div class="col-lg-4">
        <div class="card mb-4">
            <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">Contact Details</h6></div>
            <div class="card-body px-4 py-3">
                @if($customer->mobile)
                <div class="d-flex gap-3 mb-3 align-items-start">
                    <div style="width:32px;height:32px;border-radius:8px;background:rgba(26,86,219,.1);color:var(--crm-primary);display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:.85rem;"><i class="bi bi-phone"></i></div>
                    <div><div style="font-size:.72rem;color:var(--crm-muted);">Mobile</div><div style="font-size:.88rem;font-weight:600;">{{ $customer->mobile }}</div></div>
                </div>
                @endif
                @if($customer->whatsapp)
                <div class="d-flex gap-3 mb-3 align-items-start">
                    <div style="width:32px;height:32px;border-radius:8px;background:rgba(37,211,102,.1);color:#25d366;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:.85rem;"><i class="bi bi-whatsapp"></i></div>
                    <div><div style="font-size:.72rem;color:var(--crm-muted);">WhatsApp</div><a href="https://wa.me/{{ preg_replace('/\D/','',$customer->whatsapp) }}" target="_blank" style="font-size:.88rem;font-weight:600;color:#25d366;text-decoration:none;">{{ $customer->whatsapp }}</a></div>
                </div>
                @endif
                @if($customer->email)
                <div class="d-flex gap-3 mb-3 align-items-start">
                    <div style="width:32px;height:32px;border-radius:8px;background:rgba(239,68,68,.1);color:#ef4444;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:.85rem;"><i class="bi bi-envelope"></i></div>
                    <div><div style="font-size:.72rem;color:var(--crm-muted);">Email</div><div style="font-size:.88rem;font-weight:600;">{{ $customer->email }}</div></div>
                </div>
                @endif
                @if($customer->city)
                <div class="d-flex gap-3 mb-3 align-items-start">
                    <div style="width:32px;height:32px;border-radius:8px;background:rgba(16,185,129,.1);color:#10b981;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:.85rem;"><i class="bi bi-geo-alt"></i></div>
                    <div><div style="font-size:.72rem;color:var(--crm-muted);">Location</div><div style="font-size:.88rem;font-weight:600;">{{ $customer->city }}</div>@if($customer->address)<div style="font-size:.75rem;color:var(--crm-muted);">{{ $customer->address }}</div>@endif</div>
                </div>
                @endif
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">Account Info</h6></div>
            <div class="card-body px-4 py-3">
                <div class="mb-3">
                    <div style="font-size:.72rem;color:var(--crm-muted);">Service Type</div>
                    <div class="mt-1">{{ $customer->service_type_label }}</div>
                </div>
                <div class="mb-3">
                    <div style="font-size:.72rem;color:var(--crm-muted);">Lead Source</div>
                    <div class="mt-1 fw-600" style="font-size:.85rem;">{{ ucfirst($customer->source) }}</div>
                </div>
                <div class="mb-3">
                    <div style="font-size:.72rem;color:var(--crm-muted);">Assigned To</div>
                    <div class="mt-1 fw-600" style="font-size:.85rem;">{{ $customer->assignedTo?->name ?? 'Unassigned' }}</div>
                </div>
                <div class="mb-3">
                    <div style="font-size:.72rem;color:var(--crm-muted);">Status</div>
                    <span class="badge {{ $customer->status === 'active' ? 'bg-success' : 'bg-secondary' }} mt-1">{{ ucfirst($customer->status) }}</span>
                </div>
                <div>
                    <div style="font-size:.72rem;color:var(--crm-muted);">Registered</div>
                    <div class="mt-1" style="font-size:.85rem;">{{ $customer->created_at->format('d M Y') }}</div>
                </div>
            </div>
        </div>

        @if($customer->notes)
        <div class="card">
            <div class="card-header py-3 px-4"><h6 class="mb-0 fw-600">Notes</h6></div>
            <div class="card-body px-4 py-3" style="font-size:.85rem;line-height:1.6;">{{ $customer->notes }}</div>
        </div>
        @endif
    </div>

    {{-- Right: Tabs --}}
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header px-4 pt-3 pb-0">
                <ul class="nav nav-tabs card-header-tabs border-0 gap-1">
                    <li class="nav-item">
                        <a class="nav-link active" data-bs-toggle="tab" href="#tab-inquiries">
                            <i class="bi bi-chat-dots me-1"></i>Inquiries
                            <span class="badge bg-primary ms-1">{{ $customer->inquiries->count() }}</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="tab" href="#tab-quotations">
                            <i class="bi bi-file-text me-1"></i>Quotations
                            <span class="badge bg-secondary ms-1">{{ $customer->quotations->count() }}</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="tab" href="#tab-shipments">
                            <i class="bi bi-truck me-1"></i>Shipments
                            <span class="badge bg-secondary ms-1">{{ $customer->shipments->count() }}</span>
                        </a>
                    </li>
                </ul>
            </div>
            <div class="tab-content">
                {{-- Inquiries --}}
                <div class="tab-pane fade show active p-0" id="tab-inquiries">
                    @forelse($customer->inquiries as $inq)
                    <a href="{{ route('inquiries.show', $inq) }}" class="d-flex align-items-center gap-3 px-4 py-3 border-bottom text-decoration-none"
                       onmouseover="this.style.background='#f8fafc'" onmouseout="this.style.background=''">
                        <div style="width:40px;height:40px;border-radius:10px;background:rgba(26,86,219,.08);color:var(--crm-primary);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                            <i class="bi bi-chat-dots"></i>
                        </div>
                        <div class="flex-grow-1">
                            <div class="fw-600" style="font-size:.85rem;color:var(--crm-text);">{{ $inq->inquiry_number }}</div>
                            <div style="font-size:.75rem;color:var(--crm-muted);">{{ ucfirst(str_replace('_',' ',$inq->service_type)) }} • {{ $inq->origin_city }} → {{ $inq->destination_city }}</div>
                        </div>
                        <div class="text-end">
                            <span class="badge bg-{{ $inq->status_color }}">{{ $inq->status_label }}</span>
                            <div style="font-size:.72rem;color:var(--crm-muted);margin-top:3px;">{{ $inq->created_at->format('d M') }}</div>
                        </div>
                    </a>
                    @empty
                    <div class="text-center py-5" style="color:var(--crm-muted);">
                        <i class="bi bi-chat-dots" style="font-size:2rem;display:block;margin-bottom:10px;"></i>
                        No inquiries yet. <a href="{{ route('inquiries.create') }}?customer_id={{ $customer->id }}">Create one?</a>
                    </div>
                    @endforelse
                </div>

                {{-- Quotations --}}
                <div class="tab-pane fade p-0" id="tab-quotations">
                    @forelse($customer->quotations as $qt)
                    <a href="{{ route('quotations.show', $qt) }}" class="d-flex align-items-center gap-3 px-4 py-3 border-bottom text-decoration-none"
                       onmouseover="this.style.background='#f8fafc'" onmouseout="this.style.background=''">
                        <div style="width:40px;height:40px;border-radius:10px;background:rgba(245,158,11,.08);color:#f59e0b;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                            <i class="bi bi-file-earmark-text"></i>
                        </div>
                        <div class="flex-grow-1">
                            <div class="fw-600" style="font-size:.85rem;color:var(--crm-text);">{{ $qt->quotation_number }}</div>
                            <div style="font-size:.75rem;color:var(--crm-muted);">PKR {{ number_format($qt->total_amount) }} • {{ $qt->origin_city }} → {{ $qt->destination_city }}</div>
                        </div>
                        <span class="badge bg-{{ $qt->status_color }}">{{ ucfirst($qt->status) }}</span>
                    </a>
                    @empty
                    <div class="text-center py-5" style="color:var(--crm-muted);">
                        <i class="bi bi-file-earmark" style="font-size:2rem;display:block;margin-bottom:10px;"></i>
                        No quotations yet.
                    </div>
                    @endforelse
                </div>

                {{-- Shipments --}}
                <div class="tab-pane fade p-0" id="tab-shipments">
                    @php
                    $allOrders       = $customer->orders()->with('items')->latest()->get();
                    $pendingOrders   = $allOrders->where('status','pending');
                    $activeOrders    = $allOrders->whereNotIn('status',['pending','delivered','cancelled']);
                    $deliveredOrders = $allOrders->where('status','delivered');
                    $paidOrders      = $allOrders->where('payment_received',true);
                    @endphp

                    {{-- Filter Pills --}}
                    <div style="padding:10px 16px;border-bottom:1px solid #f1f5f9;display:flex;gap:6px;flex-wrap:wrap;background:#fafafa;">
                        @foreach([
                            ['all',       'All',        $allOrders->count(),       '#ff8300'],
                            ['pending',   'Pending',    $pendingOrders->count(),   '#94a3b8'],
                            ['active',    'In Transit', $activeOrders->count(),    '#6366f1'],
                            ['delivered', 'Delivered',  $deliveredOrders->count(), '#10b981'],
                            ['paid',      'Paid',       $paidOrders->count(),      '#f59e0b'],
                        ] as [$key,$lbl,$cnt,$col])
                        <button onclick="switchFilter('{{ $key }}')" id="fbtn-{{ $key }}"
                            style="font-size:.7rem;padding:4px 12px;border-radius:6px;cursor:pointer;font-weight:700;transition:all .15s;
                            border:1.5px solid {{ $key==='all'?'#ff8300':'#e2e8f0' }};
                            background:{{ $key==='all'?'#ff8300':'#fff' }};
                            color:{{ $key==='all'?'#fff':'#64748b' }};">
                            {{ $lbl }} ({{ $cnt }})
                        </button>
                        @endforeach
                    </div>

                    {{-- ALL --}}
                    <div id="fgroup-all">
                        @forelse($allOrders as $order)
                        @include('customers._order_row', ['order'=>$order])
                        @empty
                        <div style="padding:32px;text-align:center;color:#94a3b8;font-size:.83rem;">No orders yet</div>
                        @endforelse
                    </div>

                    {{-- PENDING --}}
                    <div id="fgroup-pending" style="display:none;">
                        @forelse($pendingOrders as $order)
                        @include('customers._order_row', ['order'=>$order])
                        @empty
                        <div style="padding:32px;text-align:center;color:#94a3b8;font-size:.83rem;"><i class="bi bi-inbox" style="display:block;font-size:1.8rem;margin-bottom:8px;color:#e2e8f0;"></i>No pending orders</div>
                        @endforelse
                    </div>

                    {{-- ACTIVE --}}
                    <div id="fgroup-active" style="display:none;">
                        @forelse($activeOrders as $order)
                        @include('customers._order_row', ['order'=>$order])
                        @empty
                        <div style="padding:32px;text-align:center;color:#94a3b8;font-size:.83rem;"><i class="bi bi-airplane" style="display:block;font-size:1.8rem;margin-bottom:8px;color:#e2e8f0;"></i>No in-transit orders</div>
                        @endforelse
                    </div>

                    {{-- DELIVERED --}}
                    <div id="fgroup-delivered" style="display:none;">
                        @forelse($deliveredOrders as $order)
                        @include('customers._order_row', ['order'=>$order])
                        @empty
                        <div style="padding:32px;text-align:center;color:#94a3b8;font-size:.83rem;"><i class="bi bi-check-circle" style="display:block;font-size:1.8rem;margin-bottom:8px;color:#e2e8f0;"></i>No delivered orders</div>
                        @endforelse
                    </div>

                    {{-- PAID --}}
                    <div id="fgroup-paid" style="display:none;">
                        @forelse($paidOrders as $order)
                        @include('customers._order_row', ['order'=>$order])
                        @empty
                        <div style="padding:32px;text-align:center;color:#94a3b8;font-size:.83rem;"><i class="bi bi-cash-coin" style="display:block;font-size:1.8rem;margin-bottom:8px;color:#e2e8f0;"></i>No paid orders</div>
                        @endforelse
                    </div>

                </div>

                        {{-- Main Info --}}
                        <div style="flex:1;min-width:0;">
                            {{-- Row 1: Order # + Status --}}
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <span class="fw-700" style="font-size:.83rem;color:#0f172a;">{{ $order->order_number }}</span>
                                <span class="badge bg-{{ $order->status_color }}" style="font-size:.62rem;">{{ $order->status_label }}</span>
                                <span style="font-size:.68rem;color:#94a3b8;margin-left:auto;">{{ $order->created_at->format('d M Y') }}</span>
                            </div>

                            {{-- Row 2: Items / Goods --}}
                            @php $items = $order->items; @endphp
                            @if($items->count() > 0)
                            <div style="font-size:.75rem;color:#475569;margin-bottom:4px;">
                                <i class="bi bi-box-seam me-1" style="color:#94a3b8;"></i>
                                {{ $items->pluck('product_name')->take(2)->implode(', ') }}
                                @if($items->count() > 2)
                                <span style="color:#94a3b8;">+{{ $items->count()-2 }} more</span>
                                @endif
                            </div>
                            @endif

                            {{-- Row 3: Tracking numbers --}}
                            <div class="d-flex flex-wrap gap-2" style="font-size:.7rem;">
                                @php $firstItem = $items->first(); @endphp
                                @if($firstItem?->china_tracking_number)
                                <span style="background:#f1f5f9;color:#475569;padding:1px 7px;border-radius:4px;font-family:monospace;">
                                    CN: {{ $firstItem->china_tracking_number }}
                                </span>
                                @endif
                                @if($firstItem?->speedaf_tracking_number)
                                <span style="background:rgba(37,99,235,.08);color:#2563eb;padding:1px 7px;border-radius:4px;font-family:monospace;">
                                    SPD: {{ $firstItem->speedaf_tracking_number }}
                                </span>
                                @endif
                                @if($order->tcs_tracking_number)
                                <span style="background:rgba(16,185,129,.08);color:#10b981;padding:1px 7px;border-radius:4px;font-family:monospace;">
                                    {{ $order->local_courier ?? 'TCS' }}: {{ $order->tcs_tracking_number }}
                                </span>
                                @endif
                            </div>
                        </div>

                        {{-- Amount + Weight --}}
                        <div style="text-align:right;flex-shrink:0;">
                            <div class="fw-700" style="font-size:.83rem;color:#2563eb;">PKR {{ number_format($order->total_amount) }}</div>
                            <div style="font-size:.7rem;color:#94a3b8;">{{ number_format($order->total_weight_kg,1) }} kg</div>
                        </div>
                    </a>
                    @empty
                    <div class="text-center py-5" style="color:#94a3b8;">
                        <i class="bi bi-box-seam" style="font-size:2rem;display:block;margin-bottom:10px;color:#e2e8f0;"></i>
                        No orders yet
                    </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@push('scripts')
<script>
function switchFilter(type) {
    // Update buttons
    ['all','pending','active','delivered','paid'].forEach(k => {
        const btn = document.getElementById('fbtn-' + k);
        if (!btn) return;
        btn.style.background = '#fff';
        btn.style.color = '#64748b';
        btn.style.borderColor = '#e2e8f0';
    });
    const active = document.getElementById('fbtn-' + type);
    if (active) {
        active.style.background = '#ff8300';
        active.style.color = '#fff';
        active.style.borderColor = '#ff8300';
    }
    // Show/hide groups
    ['all','pending','active','delivered','paid'].forEach(k => {
        const g = document.getElementById('fgroup-' + k);
        if (g) g.style.display = k === type ? 'block' : 'none';
    });
}
</script>
@endpush

@endsection
