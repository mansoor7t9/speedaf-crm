@extends('layouts.app')
@section('title', $q->query_id)
@section('content')

<style>
.sc-card { background:#fff;border:1px solid #f1f5f9;border-radius:14px;padding:20px;margin-bottom:16px; }
.sc-card-title { font-size:.86rem;font-weight:800;color:#0f172a;margin-bottom:14px;display:flex;align-items:center;gap:8px; }
.sc-field-label { font-size:.72rem;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.3px; }
.sc-field-value { font-size:.86rem;font-weight:700;color:#0f172a;margin-top:2px; }
.sc-timeline-item { display:flex;gap:10px;padding-bottom:16px;position:relative; }
.sc-timeline-item:not(:last-child)::before { content:'';position:absolute;left:5px;top:16px;bottom:0;width:1px;background:#f1f5f9; }
.sc-timeline-dot { width:12px;height:12px;border-radius:50%;background:#ff8300;flex-shrink:0;margin-top:3px; }
.quote-card { border:2px solid #f1f5f9;border-radius:12px;padding:16px;height:100%; }
.quote-card.selected { border-color:#ff8300;background:#fff7ed; }
.margin-warn { background:#fee2e2;color:#991b1b;font-size:.7rem;font-weight:700;padding:3px 8px;border-radius:6px;margin-top:6px;display:inline-block; }
.margin-ok { background:#d1fae5;color:#065f46;font-size:.7rem;font-weight:700;padding:3px 8px;border-radius:6px;margin-top:6px;display:inline-block; }
</style>

@php
$user = auth()->user();
$canCosting = $user->isCostingTeam() || $user->isAdmin();
$canApprove = $user->isSalesManager() || $user->isAdmin();
$canSales   = $user->isSales() || $user->isAdmin();
@endphp

<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
    <div>
        <div class="d-flex align-items-center gap-2">
            <h1 class="page-title mb-0">{{ $q->query_id }}</h1>
            <span style="background:{{ $q->status_color }}1a;color:{{ $q->status_color }};font-size:.72rem;font-weight:700;padding:4px 12px;border-radius:20px;">{{ $q->status_label }}</span>
        </div>
        <p class="page-subtitle mb-0">{{ $q->customer_name }} &middot; {{ $q->origin_city }} → {{ $q->destination_city }}</p>
    </div>
    <div class="d-flex gap-2">
        @if($q->status !== 'draft')
        <a href="{{ route('sea-costing.pdf', $q) }}" class="btn btn-sm btn-outline-secondary" style="border-radius:9px;"><i class="bi bi-download me-1"></i>Quotation PDF</a>
        @endif
        <a href="{{ route('sea-costing.index') }}" class="btn btn-sm btn-outline-secondary" style="border-radius:9px;"><i class="bi bi-arrow-left me-1"></i>Back</a>
    </div>
</div>

@if(session('success'))<div class="alert alert-success" style="border-radius:12px;">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger" style="border-radius:12px;"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

<div class="row g-3">
    <div class="col-12 col-xl-8">

        {{-- Shipment Summary --}}
        <div class="sc-card">
            <div class="sc-card-title"><i class="bi bi-info-circle-fill" style="color:#ff8300;"></i>Shipment Summary</div>
            <div class="row g-3">
                <div class="col-6 col-md-3"><div class="sc-field-label">Total Quantity</div><div class="sc-field-value">{{ number_format($q->total_pieces) }}</div></div>
                <div class="col-6 col-md-3"><div class="sc-field-label">Total Items</div><div class="sc-field-value">{{ $q->items->count() }}</div></div>
                <div class="col-6 col-md-3"><div class="sc-field-label">Gross Weight</div><div class="sc-field-value">{{ number_format($q->total_gross_weight,2) }} kg</div></div>
                <div class="col-6 col-md-3"><div class="sc-field-label">Total CBM</div><div class="sc-field-value">{{ number_format($q->total_cbm,3) }} m³</div></div>
                <div class="col-6 col-md-3"><div class="sc-field-label">Chargeable (W/M)</div><div class="sc-field-value" style="color:#ff8300;">{{ number_format($q->chargeable_weight,3) }} R.Ton</div></div>
                <div class="col-6 col-md-3"><div class="sc-field-label">Sales Person</div><div class="sc-field-value">{{ $q->salesPerson?->name ?? '—' }}</div></div>
                <div class="col-6 col-md-3"><div class="sc-field-label">Customer Phone</div><div class="sc-field-value">{{ $q->customer_mobile }}</div></div>
                <div class="col-6 col-md-3"><div class="sc-field-label">Total Cargo Value</div><div class="sc-field-value">PKR {{ number_format($q->items->sum('value')) }}</div></div>
            </div>
        </div>

        {{-- Goods Table --}}
        <div class="sc-card">
            <div class="sc-card-title"><i class="bi bi-box-seam-fill" style="color:#ff8300;"></i>Goods</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr style="font-size:.64rem;color:#94a3b8;text-transform:uppercase;"><th>Goods Name</th><th>Qty</th><th>Purpose</th><th>Material</th><th>Gross Wt</th><th>CBM</th><th>Declared Value</th><th>Files</th></tr></thead>
                    <tbody>
                        @foreach($q->items as $item)
                        <tr style="font-size:.8rem;">
                            <td class="fw-600">{{ $item->goods_name }}</td>
                            <td>{{ $item->quantity ?: $item->pieces ?: '—' }}</td>
                            <td style="color:#64748b;">{{ $item->purpose_of_use ?? '—' }}</td>
                            <td style="color:#64748b;">{{ $item->material ?? '—' }}</td>
                            <td>{{ number_format($item->gross_weight,2) }} kg</td>
                            <td>{{ number_format($item->cbm,3) }}</td>
                            <td>PKR {{ number_format($item->value,2) }}</td>
                            <td>
                                @if($item->packing_list_path)<a href="{{ asset('storage/'.$item->packing_list_path) }}" target="_blank" class="me-2" title="Packing List"><i class="bi bi-file-earmark-text"></i></a>@endif
                                @if($item->product_picture_path)<a href="{{ asset('storage/'.$item->product_picture_path) }}" target="_blank" title="Product Picture"><i class="bi bi-image"></i></a>@endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Customs & Cost Breakdown --}}
        @if(in_array($q->status, ['under_review','costing_completed']) && $canCosting)
        {{-- EDITABLE costing form --}}
        <div class="sc-card">
            <div class="sc-card-title"><i class="bi bi-calculator-fill" style="color:#8b5cf6;"></i>Customs Assessment &amp; Cost Breakdown</div>
            <form method="POST" action="{{ route('sea-costing.save-costing', $q) }}">
                @csrf
                <div class="row g-3">
                    <div class="col-md-4"><label class="sc-field-label d-block mb-1">HS Code</label><input type="text" name="hs_code" class="form-control form-control-sm" value="{{ old('hs_code',$q->hs_code) }}"></div>
                    <div class="col-md-4"><label class="sc-field-label d-block mb-1">Valuation Ruling (VR)</label><input type="text" name="valuation_ruling" class="form-control form-control-sm" value="{{ old('valuation_ruling',$q->valuation_ruling) }}"></div>
                    <div class="col-md-4"><label class="sc-field-label d-block mb-1">Min Margin %</label><input type="number" step="0.01" name="min_margin_percent" class="form-control form-control-sm" value="{{ old('min_margin_percent',$q->min_margin_percent ?? 10) }}"></div>

                    <div class="col-md-3"><label class="sc-field-label d-block mb-1">Duty %</label><input type="number" step="0.01" name="duty_percent" class="form-control form-control-sm" value="{{ old('duty_percent',$q->duty_percent) }}"></div>
                    <div class="col-md-3"><label class="sc-field-label d-block mb-1">Sales Tax %</label><input type="number" step="0.01" name="sales_tax_percent" class="form-control form-control-sm" value="{{ old('sales_tax_percent',$q->sales_tax_percent) }}"></div>
                    <div class="col-md-3"><label class="sc-field-label d-block mb-1">Other Taxes (PKR)</label><input type="number" step="0.01" name="other_taxes_amount" class="form-control form-control-sm" value="{{ old('other_taxes_amount',$q->other_taxes_amount) }}"></div>
                    <div class="col-md-3"></div>

                    <div class="col-md-6"><label class="sc-field-label d-block mb-1">Freight Rate / CBM (PKR)</label><input type="number" step="0.01" name="freight_rate_per_cbm" class="form-control form-control-sm" value="{{ old('freight_rate_per_cbm',$q->freight_rate_per_cbm) }}"></div>
                    <div class="col-md-6"><label class="sc-field-label d-block mb-1">Freight Rate / KG (PKR)</label><input type="number" step="0.01" name="freight_rate_per_kg" class="form-control form-control-sm" value="{{ old('freight_rate_per_kg',$q->freight_rate_per_kg) }}"></div>
                </div>

                <hr>
                <div style="font-size:.8rem;font-weight:800;color:#0f172a;margin-bottom:10px;">Quotation Options (Selling Price to Customer)</div>
                <div class="row g-3">
                    <div class="col-md-4"><label class="sc-field-label d-block mb-1">DDP (Door Delivered)</label><input type="number" step="0.01" name="quotation_ddp_price" class="form-control form-control-sm" value="{{ old('quotation_ddp_price',$q->quotation_ddp_price) }}"></div>
                    <div class="col-md-4"><label class="sc-field-label d-block mb-1">Karachi Warehouse</label><input type="number" step="0.01" name="quotation_warehouse_price" class="form-control form-control-sm" value="{{ old('quotation_warehouse_price',$q->quotation_warehouse_price) }}"></div>
                    <div class="col-md-4"><label class="sc-field-label d-block mb-1">Freight Only</label><input type="number" step="0.01" name="quotation_freight_only_price" class="form-control form-control-sm" value="{{ old('quotation_freight_only_price',$q->quotation_freight_only_price) }}"></div>
                </div>

                <button type="submit" class="btn mt-3" style="background:#8b5cf6;color:#fff;border-radius:9px;font-weight:700;font-size:.8rem;padding:10px 24px;"><i class="bi bi-check-lg me-1"></i>Save Costing &amp; Send for Approval</button>
            </form>
        </div>
        @elseif($q->company_cost)
        {{-- READ-ONLY cost breakdown summary once costing is done --}}
        <div class="sc-card">
            <div class="sc-card-title"><i class="bi bi-calculator-fill" style="color:#8b5cf6;"></i>Customs Assessment &amp; Cost Breakdown</div>
            <div class="row g-3">
                <div class="col-6 col-md-3"><div class="sc-field-label">HS Code</div><div class="sc-field-value">{{ $q->hs_code ?? '—' }}</div></div>
                <div class="col-6 col-md-3"><div class="sc-field-label">Duty</div><div class="sc-field-value">{{ $q->duty_percent }}% (PKR {{ number_format($q->duty_amount,2) }})</div></div>
                <div class="col-6 col-md-3"><div class="sc-field-label">Sales Tax</div><div class="sc-field-value">{{ $q->sales_tax_percent }}% (PKR {{ number_format($q->sales_tax_amount,2) }})</div></div>
                <div class="col-6 col-md-3"><div class="sc-field-label">Other Taxes</div><div class="sc-field-value">PKR {{ number_format($q->other_taxes_amount,2) }}</div></div>
                <div class="col-12"><hr class="my-2"></div>
                <div class="col-6 col-md-4"><div class="sc-field-label">Total Company Cost</div><div class="sc-field-value" style="color:#ef4444;font-size:1.1rem;">PKR {{ number_format($q->company_cost,2) }}</div></div>
            </div>
            @if($q->costingCompletedBy)
            <div class="mt-3" style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:10px 14px;display:flex;align-items:center;gap:10px;">
                <i class="bi bi-person-check-fill" style="color:#16a34a;font-size:1.1rem;"></i>
                <div style="font-size:.8rem;color:#166534;">
                    Costing prepared by <strong>{{ $q->costingCompletedBy->name }}</strong>
                    on {{ $q->costing_completed_at?->format('d M Y, h:i A') }}
                </div>
            </div>
            @endif
        </div>

        {{-- Profit Calculator --}}
        <div class="sc-card">
            <div class="sc-card-title"><i class="bi bi-graph-up-arrow" style="color:#16a34a;"></i>Profit Calculator</div>
            <div class="row g-3">
                @foreach(['ddp'=>'DDP (Door Delivered)','warehouse'=>'Karachi Warehouse','freight_only'=>'Freight Only'] as $type=>$label)
                @php
                    $price = $q->{'quotation_'.$type.'_price'};
                    $margin = $q->marginPercent($type);
                    $isSelected = $q->selected_quotation_type === $type;
                @endphp
                @if($price)
                <div class="col-md-4">
                    <div class="quote-card {{ $isSelected ? 'selected' : '' }}">
                        <div style="font-size:.76rem;font-weight:700;color:#64748b;">{{ $label }}</div>
                        <div style="font-size:1.2rem;font-weight:800;color:#0f172a;margin-top:4px;">PKR {{ number_format($price,2) }}</div>
                        <div style="font-size:.72rem;color:#94a3b8;margin-top:4px;">Margin: {{ $margin }}%</div>
                        @if($q->isBelowMinMargin($type))
                        <span class="margin-warn"><i class="bi bi-exclamation-triangle-fill me-1"></i>Below min. margin ({{ $q->min_margin_percent }}%)</span>
                        @else
                        <span class="margin-ok"><i class="bi bi-check-circle-fill me-1"></i>Healthy margin</span>
                        @endif
                    </div>
                </div>
                @endif
                @endforeach
            </div>
        </div>
        @endif

        @if($q->rejected_reason && $q->status === 'under_review')
        <div class="alert alert-warning" style="border-radius:12px;"><strong>Sent back by Manager:</strong> {{ $q->rejected_reason }}</div>
        @endif

    </div>

    {{-- RIGHT SIDEBAR --}}
    <div class="col-12 col-xl-4">

        {{-- Actions --}}
        <div class="sc-card">
            <div class="sc-card-title"><i class="bi bi-lightning-fill" style="color:#ff8300;"></i>Actions</div>

            @if($q->status === 'draft' && $canSales)
            <form method="POST" action="{{ route('sea-costing.submit', $q) }}">
                @csrf
                <button class="btn w-100" style="background:#0ea5e9;color:#fff;border-radius:9px;font-weight:700;font-size:.82rem;padding:10px;"><i class="bi bi-send-fill me-1"></i>Submit for Costing</button>
            </form>
            @endif

            @if($q->status === 'submitted' && $canCosting)
            <form method="POST" action="{{ route('sea-costing.claim', $q) }}">
                @csrf
                <button class="btn w-100" style="background:#f59e0b;color:#fff;border-radius:9px;font-weight:700;font-size:.82rem;padding:10px;"><i class="bi bi-person-check-fill me-1"></i>Claim &amp; Start Review</button>
            </form>
            @endif

            @if($q->status === 'costing_completed' && $canApprove)
            <form method="POST" action="{{ route('sea-costing.approve', $q) }}" class="mb-2">
                @csrf
                <button class="btn w-100" style="background:#16a34a;color:#fff;border-radius:9px;font-weight:700;font-size:.82rem;padding:10px;"><i class="bi bi-check-circle-fill me-1"></i>Approve Costing</button>
            </form>
            <button type="button" class="btn w-100 btn-outline-danger" style="border-radius:9px;font-weight:700;font-size:.82rem;padding:10px;" data-bs-toggle="modal" data-bs-target="#rejectModal"><i class="bi bi-x-circle me-1"></i>Send Back for Revision</button>
            @endif

            @if($q->status === 'approved' && $canSales)
            <form method="POST" action="{{ route('sea-costing.send-quotation', $q) }}">
                @csrf
                <label class="sc-field-label d-block mb-1">Select Quotation to Send</label>
                <select name="selected_quotation_type" class="form-select form-select-sm mb-2" required>
                    @if($q->quotation_ddp_price)<option value="ddp">DDP — PKR {{ number_format($q->quotation_ddp_price,0) }}</option>@endif
                    @if($q->quotation_warehouse_price)<option value="warehouse">Warehouse — PKR {{ number_format($q->quotation_warehouse_price,0) }}</option>@endif
                    @if($q->quotation_freight_only_price)<option value="freight_only">Freight Only — PKR {{ number_format($q->quotation_freight_only_price,0) }}</option>@endif
                </select>
                <button class="btn w-100" style="background:#ff8300;color:#fff;border-radius:9px;font-weight:700;font-size:.82rem;padding:10px;"><i class="bi bi-envelope-fill me-1"></i>Send Quotation</button>
            </form>
            @endif

            @if($q->status === 'quotation_sent' && $canSales)
            <form method="POST" action="{{ route('sea-costing.mark-accepted', $q) }}">
                @csrf
                <button class="btn w-100" style="background:#059669;color:#fff;border-radius:9px;font-weight:700;font-size:.82rem;padding:10px;"><i class="bi bi-hand-thumbs-up-fill me-1"></i>Customer Accepted</button>
            </form>
            @endif

            @if($q->status === 'accepted' && $canSales)
            <form method="POST" action="{{ route('sea-costing.convert', $q) }}" onsubmit="return confirm('Convert this query to an actual Sea Shipment? This cannot be undone.')">
                @csrf
                <button class="btn w-100" style="background:#065f46;color:#fff;border-radius:9px;font-weight:700;font-size:.82rem;padding:10px;"><i class="bi bi-truck me-1"></i>Convert to Sea Shipment</button>
            </form>
            @endif

            @if($q->status === 'converted' && $q->convertedOrder)
            <a href="{{ route('sea.show', $q->convertedOrder) }}" class="btn w-100" style="background:#f1f5f9;color:#0f172a;border-radius:9px;font-weight:700;font-size:.82rem;padding:10px;"><i class="bi bi-box-arrow-up-right me-1"></i>View Shipment {{ $q->convertedOrder->order_number }}</a>
            @endif

            @if(!in_array($q->status, ['converted','closed']) && $user->isAdmin())
            <form method="POST" action="{{ route('sea-costing.close', $q) }}" class="mt-2" onsubmit="return confirm('Close this query?')">
                @csrf
                <button class="btn w-100 btn-outline-secondary" style="border-radius:9px;font-weight:700;font-size:.78rem;padding:8px;">Close Query</button>
            </form>
            @endif

            @if(!$canSales && !$canCosting && !$canApprove)
            <div style="font-size:.8rem;color:#94a3b8;">No actions available for your role at this stage.</div>
            @endif
        </div>

        {{-- Timeline --}}
        <div class="sc-card">
            <div class="sc-card-title"><i class="bi bi-clock-history" style="color:#64748b;"></i>Activity Timeline</div>
            @foreach($q->activities as $act)
            <div class="sc-timeline-item">
                <div class="sc-timeline-dot"></div>
                <div>
                    <div style="font-size:.8rem;font-weight:700;color:#0f172a;">{{ ucwords(str_replace('_',' ',$act->action)) }}</div>
                    @if($act->notes)<div style="font-size:.76rem;color:#64748b;">{{ $act->notes }}</div>@endif
                    <div style="font-size:.68rem;color:#94a3b8;margin-top:2px;">{{ $act->user?->name ?? 'System' }} &middot; {{ $act->created_at->diffForHumans() }}</div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>

{{-- Reject Modal --}}
<div class="modal fade" id="rejectModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:16px;">
            <form method="POST" action="{{ route('sea-costing.reject', $q) }}">
                @csrf
                <div class="modal-header"><h6 class="modal-title fw-700">Send Back for Revision</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <label class="sc-field-label d-block mb-1">Reason</label>
                    <textarea name="rejected_reason" class="form-control" rows="3" required></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-sm" style="background:#ef4444;color:#fff;">Send Back</button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection
