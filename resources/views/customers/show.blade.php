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
                    @forelse($customer->shipments as $ship)
                    <a href="{{ route('shipments.show', $ship) }}" class="d-flex align-items-center gap-3 px-4 py-3 border-bottom text-decoration-none"
                       onmouseover="this.style.background='#f8fafc'" onmouseout="this.style.background=''">
                        <div style="width:40px;height:40px;border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:.9rem;
                            background:{{ $ship->shipment_type === 'air' ? 'rgba(26,86,219,.08)' : 'rgba(14,165,233,.08)' }};
                            color:{{ $ship->shipment_type === 'air' ? 'var(--crm-primary)' : 'var(--crm-secondary)' }};">
                            <i class="bi bi-{{ $ship->shipment_type === 'air' ? 'airplane' : 'water' }}"></i>
                        </div>
                        <div class="flex-grow-1">
                            <div class="fw-600" style="font-size:.85rem;color:var(--crm-text);">{{ $ship->tracking_number }}</div>
                            <div style="font-size:.75rem;color:var(--crm-muted);">{{ $ship->origin_city }} → {{ $ship->destination_city }} • PKR {{ number_format($ship->total_cost) }}</div>
                        </div>
                        <span class="badge bg-{{ $ship->status_color }}">{{ $ship->status_label }}</span>
                    </a>
                    @empty
                    <div class="text-center py-5" style="color:var(--crm-muted);">
                        <i class="bi bi-truck" style="font-size:2rem;display:block;margin-bottom:10px;"></i>
                        No shipments yet.
                    </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
