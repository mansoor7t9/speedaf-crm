@php
// New container-status pipeline (7 stages) — matches the public tracking flow.
$ctnStatusOrder  = ['loading','dispatched','at_sea','arrived','customs','clearance_completed','closed'];
$ctnStatusShort  = ['loading'=>'Loading','dispatched'=>'Dispatched','at_sea'=>'At Sea','arrived'=>'Arrived','customs'=>'Customs','clearance_completed'=>'Clearance Done','closed'=>'Closed'];
$ctnCurrentIdx   = $containerMeta ? array_search($containerMeta['container_status'] ?? 'loading', $ctnStatusOrder) : false;
$ctnHistory      = $containerMeta['container_status_history'] ?? [];
@endphp

<div class="ctn-layout">
    <div class="ctn-left-card">
        <div class="ctn-left-head">
            <span class="ttl">Containers</span>
            <span class="cnt">{{ $containersList->count() }} results</span>
        </div>
        <div class="ctn-left-list">
            @forelse($containersList as $row)
            @php $isActive = request('container_number', $containersList->first()['number'] ?? null) === $row['number']; @endphp
            <a href="javascript:void(0)" onclick="ctnAjaxNav('{{ route('containers.index') }}?container_number={{ urlencode($row['number']) }}')" class="ctn-row {{ $isActive ? 'active' : '' }}">
                <div class="num">{{ $row['number'] }}</div>
                <div class="vessel">{{ $row['vessel'] ?? '—' }}</div>
                <div class="meta-line">
                    <span class="stage-pill" style="color:{{ $row['stage']>=4?'#10b981':'#ff8300' }};">{{ $row['stage_label'] }}</span>
                    <span class="cnt-sm">{{ $row['count'] }} shipment{{ $row['count']==1?'':'s' }}</span>
                </div>
                <div class="eta-sm">ETA {{ $row['eta_date'] ? \Carbon\Carbon::parse($row['eta_date'])->format('d M Y') : '—' }}</div>
            </a>
            @empty
            <div class="crm-table-empty"><i class="bi bi-box-seam"></i><strong>No containers found</strong><p>Try clearing your filters or create a dispatch.</p><button type="button" class="btn btn-crm" data-bs-toggle="modal" data-bs-target="#newContainerModal">New dispatch</button></div>
            @endforelse
        </div>
    </div>

    <div class="ctn-right">
        @if($containerMeta)
        <div class="ctn-detail-card">
            <div class="ctn-detail-head">
                <div>
                    <div class="ctn-detail-num">{{ $containerMeta['container_number'] }}</div>
                    <div class="ctn-detail-sub">{{ $containerMeta['vessel_name'] ?? '—' }} &bull; {{ $totals['count'] }} linked shipment{{ $totals['count']==1?'':'s' }}</div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="status-badge" style="background:{{ $containerMeta['container_status_color'] }}26;color:{{ $containerMeta['container_status_color'] }};">
                        <span class="dot" style="background:{{ $containerMeta['container_status_color'] }};"></span>
                        {{ $containerMeta['container_status_label'] }}
                    </span>
                    @if($containerMeta['can_undo'])
                    <button type="button" class="btn btn-outline-secondary btn-sm" style="white-space:nowrap;" id="ctnUndoBtn"
                            title="Step the container's status back by one"
                            onclick="ctnUndoStatus('{{ $containerMeta['container_number'] }}')">
                        <i class="bi bi-arrow-counterclockwise me-1"></i>Undo
                    </button>
                    @endif
                    @if(!$containerMeta['is_final_status'])
                    <button type="button" class="btn btn-crm btn-sm" style="white-space:nowrap;" id="ctnAdvanceBtn"
                            {{ $containerMeta['can_advance'] ? '' : 'disabled title="'.$containerMeta['orders_not_past_loading'].' order(s) inside this container are still at Loading or earlier — advance their shipment status first."' }}
                            onclick="ctnOpenAdvance('{{ $containerMeta['container_number'] }}', @js($containerMeta['next_status_label']))">
                        <i class="bi bi-arrow-right-circle me-1"></i>Advance to {{ $containerMeta['next_status_label'] }}
                    </button>
                    @endif
                    <button type="button" class="btn btn-outline-secondary btn-sm" style="white-space:nowrap;" onclick="openEditContainerModal({!! htmlspecialchars(json_encode($containerMeta), ENT_QUOTES) !!})">
                        <i class="bi bi-pencil-square me-1"></i>Edit Details
                    </button>
                    <button type="button" class="btn btn-outline-danger btn-sm" style="white-space:nowrap;"
                            onclick="openDeleteContainerModal('{{ $containerMeta['container_number'] }}', {{ $totals['count'] }})">
                        <i class="bi bi-trash me-1"></i>Delete
                    </button>
                </div>
            </div>
            @if(!$containerMeta['can_advance'])
            <div class="px-1" style="font-size:.72rem;color:#f59e0b;margin-top:-4px;">
                <i class="bi bi-info-circle me-1"></i>Container status can move past "Loading" once every order inside it has moved past "Loading" in its own shipment status ({{ $containerMeta['orders_not_past_loading'] }} order(s) still at Loading or earlier).
            </div>
            @endif

            <div class="ctn-meta-grid">
                <div>
                    <div class="lbl">Vessel</div>
                    <div class="val">{{ $containerMeta['vessel_name'] ?? '—' }}</div>
                </div>
                <div>
                    <div class="lbl">Dispatched</div>
                    <div class="val">{{ $containerMeta['etd_date'] ? \Carbon\Carbon::parse($containerMeta['etd_date'])->format('d M Y') : '—' }}</div>
                </div>
                <div>
                    <div class="lbl">ETA - PK Customs</div>
                    <div class="val">{{ $containerMeta['eta_date'] ? \Carbon\Carbon::parse($containerMeta['eta_date'])->format('d M Y') : '—' }}</div>
                </div>
                <div>
                    <div class="lbl">Current Stage</div>
                    <div class="val">{{ $containerMeta['container_status_label'] }}</div>
                </div>
            </div>

            <div class="ctn-pipeline">
                @foreach($ctnStatusOrder as $i => $key)
                @php
                    $state = $ctnCurrentIdx === false ? '' : ($i < $ctnCurrentIdx ? 'done' : ($i === $ctnCurrentIdx ? 'current' : ''));
                    $ts = $ctnHistory[$key] ?? null;
                @endphp
                <span class="ctn-step {{ $state }}" title="{{ $ts ? \Carbon\Carbon::parse($ts)->format('d M Y, h:i A') : '' }}">
                    <span class="ic">{{ $state==='done' ? '✓' : '' }}</span>{{ $ctnStatusShort[$key] }}
                    @if($ts)<div style="font-size:.6rem;color:#94a3b8;font-weight:400;">{{ \Carbon\Carbon::parse($ts)->format('d M, h:i A') }}</div>@endif
                </span>
                @endforeach
            </div>
        </div>

        <div class="ctn-stat-cards">
            <div class="ctn-stat-card">
                <div class="val">{{ $totals['count'] }}</div>
                <div class="lbl">Shipments</div>
            </div>
            <div class="ctn-stat-card">
                <div class="val" style="color:var(--primary-dark);">{{ number_format($totals['weight'],2) }} kg</div>
                <div class="lbl">Gross Weight</div>
            </div>
            <div class="ctn-stat-card">
                <div class="val" style="color:var(--primary-dark);">{{ number_format($totals['cbm'],2) }} CBM</div>
                <div class="lbl">Total Volume</div>
            </div>
            <div class="ctn-stat-card">
                <div class="val" style="color:#10b981;">PKR {{ number_format($totals['amount']) }}</div>
                <div class="lbl">Revenue</div>
            </div>
        </div>

        <div class="ctn-shipments-card">
            <div class="ctn-shipments-head">
                <span class="ttl">Shipments in this container</span>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm"><i class="bi bi-search me-1"></i>Search shipments</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm"><i class="bi bi-download me-1"></i>Export manifest</button>
                </div>
            </div>

            @if($orders->isEmpty())
            <div class="crm-table-empty">
                <i class="bi bi-box-seam" style="font-size:2.5rem;color:#e2e8f0;display:block;margin-bottom:10px;"></i>
                <div style="color:#94a3b8;font-size:.88rem;">No shipments found for this container.</div>
            </div>
            @else
            <div class="crm-table-wrap">
            <table class="crm-table">
                <thead>
                    <tr>
                        <th>Order Number</th>
                        <th>CN Tracking</th>
                        <th>Customer</th>
                        <th>Goods</th>
                        <th class="text-end">Qty</th>
                        <th class="text-end">Gross Weight</th>
                        <th class="text-end">CBM</th>
                        <th>Status</th>
                        <th>ETA Customs</th>
                        <th style="width:50px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                @foreach($orders as $order)
                @php
                    $firstItem = $order->items->first();
                    $sc = $seaColors[$order->sea_status ?? 'pending'] ?? '#94a3b8';
                @endphp
                <tr>
                    <td>
                        <a href="{{ route('sea.show', $order) }}" class="order-num">{{ $order->order_number }}</a>
                        @if($order->cple_tracking_number && $order->cple_tracking_number !== $order->order_number)<div class="sub-code">CPLE: {{ $order->cple_tracking_number }}</div>@endif
                    </td>
                    <td>{{ $firstItem->china_tracking_number ?? '—' }}</td>
                    <td>
                        <div class="cust-name">{{ $order->customer->name ?? 'Deleted Customer' }}</div>
                        <div class="cust-sub">{{ $order->customer->mobile ?? '' }}</div>
                    </td>
                    <td>{{ $firstItem->product_name ?? '—' }}</td>
                    <td class="text-end">{{ $order->items->sum('quantity') ?: '—' }}</td>
                    <td class="text-end">{{ $order->total_weight_kg > 0 ? number_format($order->total_weight_kg,2).' kg' : '—' }}</td>
                    <td class="text-end">{{ $order->total_cbm > 0 ? number_format($order->total_cbm,3) : '—' }}</td>
                    <td><span class="status-badge" style="background:{{ $sc }}1a;color:{{ $sc }};"><span class="dot" style="background:{{ $sc }};"></span>{{ $seaLabels[$order->sea_status ?? 'pending'] ?? $order->sea_status }}</span></td>
                    <td>{{ $order->eta_date ? \Carbon\Carbon::parse($order->eta_date)->format('d M Y') : '—' }}</td>
                    <td>
                        <div class="row-actions">
                            <a href="{{ route('sea.show', $order) }}" class="icon-btn" title="View"><i class="bi bi-eye"></i></a>
                        </div>
                    </td>
                </tr>
                @endforeach
                </tbody>
            </table>
            </div>
            <div style="padding:12px 20px;font-size:.78rem;color:#94a3b8;">Showing all {{ $orders->count() }} shipment{{ $orders->count()==1?'':'s' }} &bull; {{ $orders->sum(fn($o)=>$o->items->sum('quantity')) }} packages &bull; {{ number_format($totals['weight'],2) }} kg &bull; {{ number_format($totals['cbm'],2) }} CBM</div>
            @endif
        </div>
        @else
        <div class="ctn-shipments-card">
            <div class="crm-table-empty">
                <i class="bi bi-box-seam" style="font-size:2.5rem;color:#e2e8f0;display:block;margin-bottom:10px;"></i>
                <div style="color:#94a3b8;font-size:.88rem;">Select a container to see its shipments.</div>
            </div>
        </div>
        @endif
    </div>
</div>
