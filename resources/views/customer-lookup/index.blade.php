@extends('layouts.app')
@section('title', 'Customer Lookup')
@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="bi bi-person-lines-fill me-2" style="color:#ff8300;"></i>Customer Lookup</h1>
        <p class="page-subtitle">Search by mobile number, name, or customer code</p>
    </div>
</div>

<div class="card mb-4" style="border-radius:14px;padding:20px;">
    <form action="{{ route('customer-lookup.search') }}" method="POST" class="d-flex gap-2">
        @csrf
        <input type="text" name="query" class="form-control form-control-lg" placeholder="Enter mobile, name, or customer code..." value="{{ $q ?? '' }}" required autofocus>
        <button type="submit" class="btn btn-crm btn-lg px-4"><i class="bi bi-search me-1"></i>Search</button>
    </form>
</div>

@isset($customers)
@if($customers->isEmpty())
<div class="card text-center py-5">
    <i class="bi bi-person-x" style="font-size:2.5rem;color:#e2e8f0;display:block;margin-bottom:10px;"></i>
    <div style="color:#94a3b8;">No customer found matching "{{ $q }}"</div>
</div>
@elseif(!$selectedCustomer)
{{-- Multiple results - let CS pick one --}}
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
{{-- Selected customer - full history --}}
<div class="card mb-3" style="border-radius:14px;padding:20px;">
    <div style="display:flex;align-items:center;gap:14px;">
        <div style="width:50px;height:50px;border-radius:12px;background:linear-gradient(135deg,#ff8300,#ffb347);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
            <span style="font-size:1.1rem;font-weight:800;color:#fff;">{{ strtoupper(substr($selectedCustomer->name,0,2)) }}</span>
        </div>
        <div style="flex:1;">
            <div style="font-weight:800;font-size:1.1rem;color:#0f172a;">{{ $selectedCustomer->name }}</div>
            <div style="font-size:.8rem;color:#94a3b8;">
                <i class="bi bi-phone me-1"></i>{{ $selectedCustomer->mobile }}
                &nbsp;·&nbsp; {{ $selectedCustomer->customer_code }}
                &nbsp;·&nbsp; <i class="bi bi-geo-alt me-1"></i>{{ $selectedCustomer->branch->name ?? '—' }}
            </div>
        </div>
        @if($selectedCustomer->whatsapp)
        <a href="https://wa.me/{{ preg_replace('/[^0-9]/','',$selectedCustomer->whatsapp) }}" target="_blank" class="btn btn-sm" style="background:#25d366;color:#fff;"><i class="bi bi-whatsapp me-1"></i>WhatsApp</a>
        @endif
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card" style="border-radius:14px;overflow:hidden;">
            <div class="card-header py-2 px-4" style="background:#fff7ed;">
                <h6 class="mb-0 fw-600" style="font-size:.82rem;"><i class="bi bi-box-seam me-2" style="color:#ff8300;"></i>Order History ({{ $orders->count() }})</h6>
            </div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead>
                        <tr style="font-size:.62rem;color:#94a3b8;text-transform:uppercase;">
                            <th class="px-3">Order #</th><th>Type</th><th>Status</th><th class="text-end px-3">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($orders as $o)
                        <tr style="font-size:.78rem;">
                            <td class="px-3 fw-600">{{ $o->order_number }}</td>
                            <td>{{ strtoupper($o->shipment_type) }}</td>
                            <td><span style="font-size:.65rem;padding:2px 8px;border-radius:5px;background:#fff7ed;color:#c2410c;">{{ ucwords(str_replace('_',' ',$o->status)) }}</span></td>
                            <td class="text-end px-3">Rs. {{ number_format($o->total_amount) }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="text-center py-4" style="color:#94a3b8;">No orders found</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card" style="border-radius:14px;overflow:hidden;">
            <div class="card-header py-2 px-4" style="background:#f0f9ff;">
                <h6 class="mb-0 fw-600" style="font-size:.82rem;"><i class="bi bi-headset me-2" style="color:#0ea5e9;"></i>Complaint History ({{ $complaints->count() }})</h6>
            </div>
            <div style="padding:8px 0;">
                @forelse($complaints as $c)
                <div style="padding:10px 16px;border-bottom:1px solid #f8fafc;">
                    <div style="display:flex;justify-content:space-between;align-items:center;">
                        <span style="font-size:.68rem;font-weight:700;padding:2px 8px;border-radius:5px;background:{{ $c->status_color }};color:#fff;">{{ $c->status_label }}</span>
                        <span style="font-size:.68rem;color:#94a3b8;">{{ $c->created_at->format('d M Y') }}</span>
                    </div>
                    <div style="font-size:.78rem;color:#334155;margin-top:4px;">{{ \Illuminate\Support\Str::limit($c->issue_description, 60) }}</div>
                </div>
                @empty
                <div style="text-align:center;padding:20px;color:#94a3b8;font-size:.83rem;">No complaints on record</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endif
@endisset

@endsection
