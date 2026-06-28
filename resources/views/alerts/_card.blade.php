<div class="alert-card {{ $type }}">
    <div class="d-flex align-items-center gap-4 px-4 py-3">

        {{-- Days stuck --}}
        <div class="text-center" style="flex-shrink:0;width:64px;">
            <div class="days-badge" style="color:{{ $type==='critical'?'#ef4444':'#f59e0b' }};">{{ $order->days_stuck }}</div>
            <div style="font-size:.65rem;color:#94a3b8;font-weight:700;text-transform:uppercase;">days</div>
        </div>

        {{-- Divider --}}
        <div style="width:1px;height:50px;background:#f1f5f9;flex-shrink:0;"></div>

        {{-- Order Info --}}
        <div style="flex:1;min-width:0;">
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="fw-700" style="font-size:.88rem;color:#0f172a;">{{ $order->order_number }}</span>
                <span class="badge bg-{{ $order->status_color }}" style="font-size:.65rem;">{{ $order->status_label }}</span>
                @if($type === 'critical')
                <span class="alert-badge-critical"><i class="bi bi-exclamation-triangle-fill me-1"></i>Critical</span>
                @else
                <span class="alert-badge-warning"><i class="bi bi-clock me-1"></i>Warning</span>
                @endif
            </div>
            <div style="font-size:.82rem;color:#475569;">
                <i class="bi bi-person me-1"></i><strong>{{ $order->customer->name }}</strong>
                &nbsp;·&nbsp;
                <i class="bi bi-{{ $order->shipment_type==='air'?'airplane':'water' }} me-1"></i>{{ strtoupper($order->shipment_type) }}
                &nbsp;·&nbsp;
                Sales: {{ $order->assignedTo?->name ?? '—' }}
            </div>
            <div style="font-size:.75rem;color:#94a3b8;margin-top:3px;">
                <i class="bi bi-clock-history me-1"></i>
                Last update: {{ $order->last_changed->format('d M Y, H:i') }}
                &nbsp;({{ $order->last_changed_human }})
            </div>
        </div>

        {{-- Amount --}}
        <div class="text-end" style="flex-shrink:0;">
            <div class="fw-700" style="color:#2563eb;font-size:.9rem;">PKR {{ number_format($order->total_amount) }}</div>
            @if($order->speedaf_tracking_number)
            <div style="margin-top:4px;">
                <code style="font-size:.72rem;background:#eff6ff;color:#2563eb;padding:1px 6px;border-radius:3px;">{{ $order->speedaf_tracking_number }}</code>
            </div>
            @endif
        </div>

        {{-- Action --}}
        <div style="flex-shrink:0;">
            <a href="{{ route('orders.show', $order) }}" class="btn btn-sm btn-crm py-1 px-3" style="font-size:.78rem;">
                View Order
            </a>
        </div>
    </div>
</div>
