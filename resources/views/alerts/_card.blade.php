<div class="alert-card {{ $type }}">
    <div class="d-flex align-items-center gap-4 px-4 py-3 flex-wrap">

        {{-- Days stuck --}}
        <div class="text-center" style="flex-shrink:0;width:60px;">
            <div class="days-badge" style="color:{{ $type==='critical'?'#ef4444':'#f59e0b' }};">{{ $item->days_stuck }}</div>
            <div style="font-size:.62rem;color:#94a3b8;font-weight:700;text-transform:uppercase;">days</div>
        </div>

        {{-- Divider --}}
        <div style="width:1px;height:50px;background:#f1f5f9;flex-shrink:0;"></div>

        {{-- Icon --}}
        <div style="width:38px;height:38px;border-radius:10px;background:{{ $item->color }}18;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
            <i class="bi {{ $item->icon }}" style="color:{{ $item->color }};font-size:1rem;"></i>
        </div>

        {{-- Info --}}
        <div style="flex:1;min-width:220px;">
            <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                <span class="fw-700" style="font-size:.88rem;color:#0f172a;">{{ $item->order_number }}</span>
                <span style="font-size:.68rem;font-weight:700;padding:2px 8px;border-radius:5px;background:{{ $item->color }};color:#fff;">{{ $item->status_display }}</span>
                @if($item->module === 'query')
                <span style="font-size:.62rem;font-weight:700;padding:2px 7px;border-radius:4px;background:#f1f5f9;color:#64748b;">QUERY</span>
                @endif
                @if($type === 'critical')
                <span class="alert-badge-critical"><i class="bi bi-exclamation-triangle-fill me-1"></i>Critical</span>
                @else
                <span class="alert-badge-warning"><i class="bi bi-clock me-1"></i>Warning</span>
                @endif
            </div>
            <div style="font-size:.8rem;color:#475569;">
                <i class="bi bi-person me-1"></i><strong>{{ $item->customer->name ?? '—' }}</strong>
                &nbsp;·&nbsp;
                Sales: {{ $item->assignedTo?->name ?? '—' }}
            </div>
            <div style="font-size:.72rem;color:#94a3b8;margin-top:3px;">
                <i class="bi bi-clock-history me-1"></i>
                Since: {{ \Carbon\Carbon::parse($item->last_changed)->format('d M Y, H:i') }}
            </div>
        </div>

        {{-- Amount (orders only) --}}
        @if($item->module !== 'query')
        <div class="text-end" style="flex-shrink:0;">
            @if($item->total_amount > 0)
            <div class="fw-700" style="color:#ff8300;font-size:.9rem;">PKR {{ number_format($item->total_amount) }}</div>
            @endif
            @if($item->speedaf_tracking_number)
            <code style="font-size:.68rem;background:#fff7ed;color:#ff8300;padding:1px 6px;border-radius:3px;">{{ $item->speedaf_tracking_number }}</code>
            @endif
        </div>
        @endif

        {{-- Action --}}
        <div style="flex-shrink:0;">
            <a href="{{ $item->link }}" class="btn btn-sm py-1 px-3" style="font-size:.78rem;background:{{ $item->color }};color:#fff;">
                View
            </a>
        </div>
    </div>
</div>
