<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<style>
body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; margin: 0; padding: 20px; }
h2 { font-size: 14px; color: #2563eb; margin: 0 0 4px; }
.sub { font-size: 9px; color: #94a3b8; margin-bottom: 16px; }
table { width: 100%; border-collapse: collapse; margin-top: 10px; }
thead tr { background: #2563eb; color: #fff; }
thead th { padding: 7px 8px; text-align: left; font-size: 9px; font-weight: 700; text-transform: uppercase; letter-spacing: .5px; }
tbody tr:nth-child(even) { background: #f8fafc; }
tbody td { padding: 6px 8px; border-bottom: 1px solid #e2e8f0; font-size: 9px; }
.badge { padding: 2px 6px; border-radius: 4px; font-size: 8px; font-weight: 700; }
.badge-success { background: #dcfce7; color: #065f46; }
.badge-warning { background: #fef3c7; color: #92400e; }
.badge-primary { background: #dbeafe; color: #1e40af; }
.badge-info    { background: #e0f2fe; color: #0c4a6e; }
.badge-secondary { background: #f1f5f9; color: #475569; }
.footer { margin-top: 20px; font-size: 8px; color: #94a3b8; border-top: 1px solid #e2e8f0; padding-top: 8px; }
code { background: #f1f5f9; padding: 1px 4px; border-radius: 3px; font-family: monospace; }
</style>
</head>
<body>

<h2>{{ $customer->name }} — {{ ucfirst($type) }} Report</h2>
<div class="sub">
    {{ $customer->mobile }}
    @if($customer->company_name) &nbsp;·&nbsp; {{ $customer->company_name }}@endif
    &nbsp;·&nbsp; Exported: {{ now()->format('d M Y, H:i') }}
</div>

@if($type === 'orders')
<table>
    <thead>
        <tr>
            <th>Order #</th>
            <th>Date</th>
            <th>Type</th>
            <th>Goods</th>
            <th>CN Tracking</th>
            <th>Speedaf Tracking</th>
            <th>Weight</th>
            <th>Amount (PKR)</th>
            <th>Status</th>
        </tr>
    </thead>
    <tbody>
    @forelse($customer->orders as $order)
    @php $firstItem = $order->items->first(); @endphp
    <tr>
        <td><strong>{{ $order->order_number }}</strong></td>
        <td>{{ $order->created_at->format('d M Y') }}</td>
        <td>{{ strtoupper($order->shipment_type) }}</td>
        <td>{{ $order->items->pluck('product_name')->take(3)->implode(', ') }}</td>
        <td><code>{{ $firstItem?->china_tracking_number ?? '—' }}</code></td>
        <td><code>{{ $firstItem?->speedaf_tracking_number ?? '—' }}</code></td>
        <td>{{ number_format($order->total_weight_kg, 2) }} kg</td>
        <td><strong>{{ number_format($order->total_amount) }}</strong></td>
        <td>{{ preg_replace('/[^\x20-\x7E]/', '', $order->status_label) }}</td>
    </tr>
    @empty
    <tr><td colspan="9" style="text-align:center;color:#94a3b8;padding:20px;">No orders found</td></tr>
    @endforelse
    </tbody>
</table>
@php $totalAmt = $customer->orders->sum('total_amount'); $totalWt = $customer->orders->sum('total_weight_kg'); @endphp
<div style="margin-top:10px;text-align:right;font-size:10px;">
    <strong>Total Orders: {{ $customer->orders->count() }}</strong> &nbsp;|&nbsp;
    <strong>Total Weight: {{ number_format($totalWt, 2) }} kg</strong> &nbsp;|&nbsp;
    <strong>Total Amount: PKR {{ number_format($totalAmt) }}</strong>
</div>

@elseif($type === 'inquiries')
<table>
    <thead>
        <tr>
            <th>Inquiry #</th><th>Date</th><th>Service</th>
            <th>Origin</th><th>Destination</th><th>Status</th><th>Notes</th>
        </tr>
    </thead>
    <tbody>
    @forelse($customer->inquiries as $inq)
    <tr>
        <td><strong>{{ $inq->inquiry_number ?? '—' }}</strong></td>
        <td>{{ $inq->created_at->format('d M Y') }}</td>
        <td>{{ $inq->service_type ?? '—' }}</td>
        <td>{{ $inq->origin_city ?? '—' }}</td>
        <td>{{ $inq->destination_city ?? '—' }}</td>
        <td>{{ ucfirst($inq->status) }}</td>
        <td>{{ Str::limit($inq->notes ?? '—', 40) }}</td>
    </tr>
    @empty
    <tr><td colspan="7" style="text-align:center;color:#94a3b8;padding:20px;">No inquiries found</td></tr>
    @endforelse
    </tbody>
</table>

@elseif($type === 'quotations')
<table>
    <thead>
        <tr>
            <th>Quotation #</th><th>Date</th><th>Valid Until</th>
            <th>Amount (PKR)</th><th>Status</th>
        </tr>
    </thead>
    <tbody>
    @forelse($customer->quotations as $qt)
    <tr>
        <td><strong>{{ $qt->quotation_number }}</strong></td>
        <td>{{ $qt->created_at->format('d M Y') }}</td>
        <td>{{ $qt->valid_until?->format('d M Y') ?? '—' }}</td>
        <td><strong>{{ number_format($qt->total_amount ?? 0) }}</strong></td>
        <td>{{ ucfirst($qt->status) }}</td>
    </tr>
    @empty
    <tr><td colspan="5" style="text-align:center;color:#94a3b8;padding:20px;">No quotations found</td></tr>
    @endforelse
    </tbody>
</table>
@endif

<div class="footer">
    Speedaf Logistics CRM &nbsp;·&nbsp; {{ now()->format('d M Y') }} &nbsp;·&nbsp; Confidential
</div>
</body>
</html>
