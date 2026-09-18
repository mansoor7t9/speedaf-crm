<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;

class ContainerController extends Controller
{
    // Sea-status → container pipeline stage rank. Higher = further along.
    const STAGE_RANK = [
        'pending' => 0, 'booking_confirmed' => 1, 'inbound' => 1,
        'loading' => 2, 'customs' => 3,
        'khi_warehouse' => 4, 'payment_received' => 4, 'last_mile' => 4, 'delivered' => 4,
    ];

    // Container's OWN status lifecycle (separate from each order's sea_status).
    // Set manually from the Containers page via advanceStatus(); moving past
    // "Loading" is gated on every order inside the container having already
    // progressed past "Loading" in its own shipment status. Labels here are
    // exactly what the public tracking page shows the customer, per the
    // shipment-status flow Mansoor specified.
    const CONTAINER_STATUS_ORDER = ['loading','dispatched','at_sea','arrived','customs','clearance_completed','closed'];
    const CONTAINER_STATUSES = [
        'loading'              => ['label' => 'Loading Completed',                   'color' => '#6366f1'],
        'dispatched'           => ['label' => 'Goods Dispatched to Port',            'color' => '#0ea5e9'],
        'at_sea'               => ['label' => 'Vessel Departed from Port',           'color' => '#0ea5e9'],
        'arrived'              => ['label' => 'Goods Arrived at Port',               'color' => '#f59e0b'],
        'customs'              => ['label' => 'Customs Clearance Started',           'color' => '#f59e0b'],
        'clearance_completed'  => ['label' => 'Customs Clearance Completed',         'color' => '#10b981'],
        'closed'               => ['label' => 'Shipment Arrived at Karachi Warehouse','color' => '#059669'],
    ];

    // container_status -> sea_status this transition should push every linked
    // order to (only forward, never backward). Statuses not listed here are
    // purely cosmetic/tracking-granularity and don't move the order itself.
    const CONTAINER_STATUS_TO_SEA_STATUS = [
        'customs' => 'customs',
        'closed'  => 'khi_warehouse',
    ];

    // A handful of real containers were advanced under the OLD 6-key status
    // set (loading/departed/port_arrived/customs_clearance/cleared/closed)
    // before the flow was renamed to match the public tracking labels.
    // Remap those stored values onto their nearest new-key equivalent instead
    // of treating them as unrecognized (which would wrongly reset to Loading).
    const LEGACY_STATUS_REMAP = [
        'departed'           => 'dispatched',
        'port_arrived'       => 'arrived',
        'customs_clearance'  => 'customs',
        'cleared'            => 'clearance_completed',
    ];

    public function index(Request $request)
    {
        $user = auth()->user();
        Order::ensureContainerDispatchColumns();

        $containerNumbers = Order::where('shipment_type', 'sea')
            ->whereNotNull('container_number')->where('container_number', '!=', '')
            ->when($user->isSales(), fn($q) => $q->where(fn($q2) => $q2->where('assigned_to', $user->id)->orWhere('created_by', $user->id)))
            ->when(!$user->seesAllBranches(), fn($q) => $q->where('branch_id', $user->branch_id))
            ->orderBy('container_number')->distinct()->pluck('container_number');

        $vesselNames = Order::where('shipment_type', 'sea')
            ->whereNotNull('vessel_name')->where('vessel_name', '!=', '')
            ->when($user->isSales(), fn($q) => $q->where(fn($q2) => $q2->where('assigned_to', $user->id)->orWhere('created_by', $user->id)))
            ->when(!$user->seesAllBranches(), fn($q) => $q->where('branch_id', $user->branch_id))
            ->orderBy('vessel_name')->distinct()->pluck('vessel_name');

        // ── Left panel: one summary row per container ──────────────
        $containerGroups = Order::where('shipment_type', 'sea')
            ->whereNotNull('container_number')->where('container_number', '!=', '')
            ->when($user->isSales(), fn($q) => $q->where(fn($q2) => $q2->where('assigned_to', $user->id)->orWhere('created_by', $user->id)))
            ->when(!$user->seesAllBranches(), fn($q) => $q->where('branch_id', $user->branch_id))
            ->get(['id','container_number','vessel_name','sea_status','eta_date','etd_date','total_weight_kg','total_cbm','total_amount'])
            ->groupBy('container_number');

        $containersList = $containerGroups->map(function ($rows, $number) {
            $maxRank = $rows->max(fn($r) => self::STAGE_RANK[$r->sea_status ?? 'pending'] ?? 0);
            $stageLabels = ['Loading','Loaded','Dispatched','PK Customs','KHI Warehouse'];
            return [
                'number'    => $number,
                'vessel'    => $rows->first()->vessel_name,
                'count'     => $rows->count(),
                'eta_date'  => $rows->first()->eta_date,
                'etd_date'  => $rows->first()->etd_date,
                'stage'     => $maxRank,
                'stage_label' => $stageLabels[$maxRank] ?? 'Loading',
            ];
        })->sortByDesc('etd_date')->values();

        if ($request->filled('q')) {
            $q = strtolower($request->q);
            $containersList = $containersList->filter(fn($row) =>
                str_contains(strtolower($row['number']), $q) || str_contains(strtolower($row['vessel'] ?? ''), $q)
            )->values();
        }
        if ($request->filled('vessel_name')) {
            $containersList = $containersList->where('vessel', $request->vessel_name)->values();
        }

        $orders = collect();
        $totals = ['count' => 0, 'weight' => 0, 'cbm' => 0, 'amount' => 0];
        $containerMeta = null;

        // Auto-select the first (most recent) container so the detail panel
        // is populated on first load, matching the Figma list+detail layout.
        if (!$request->filled('container_number') && $containersList->isNotEmpty()) {
            $request->merge(['container_number' => $containersList->first()['number']]);
        }

        if ($request->filled('container_number')) {
            $query = Order::with(['customer', 'items'])
                ->where('shipment_type', 'sea')
                ->where('container_number', $request->container_number)
                ->when($request->filled('vessel_name'), fn($q) => $q->where('vessel_name', $request->vessel_name))
                ->when($request->filled('status'), fn($q) => $q->where('sea_status', $request->status))
                ->when($user->isSales(), fn($q) =>
                    $q->where(fn($q2) => $q2->where('assigned_to', $user->id)->orWhere('created_by', $user->id))
                )
                ->when(!$user->seesAllBranches(), fn($q) => $q->where('branch_id', $user->branch_id));

            $orders = $query->orderByDesc('created_at')->get();

            $totals = [
                'count'  => $orders->count(),
                'weight' => $orders->sum('total_weight_kg'),
                'cbm'    => $orders->sum('total_cbm'),
                'amount' => $orders->sum('total_amount'),
            ];

            $first = $orders->first();
            if ($first) {
                $rawStatus = $first->container_status ?: 'loading';
                $containerStatus = self::LEGACY_STATUS_REMAP[$rawStatus] ?? $rawStatus;
                $notPastLoading  = $orders->filter(fn($o) => (self::STAGE_RANK[$o->sea_status ?? 'pending'] ?? 0) < self::STAGE_RANK['customs']);
                $csIdx = array_search($containerStatus, self::CONTAINER_STATUS_ORDER);
                $containerMeta = [
                    'container_number' => $first->container_number,
                    'vessel_name'      => $first->vessel_name,
                    'etd_date'         => $first->etd_date,
                    'eta_date'         => $first->eta_date,
                    'carrier_name'     => $first->carrier_name,
                    'bl_number'        => $first->bl_number,
                    'container_code'   => $first->container_code,
                    'load_date'        => $first->load_date,
                    'so_number'        => $first->so_number,
                    'container_status' => $containerStatus,
                    'container_status_label' => self::CONTAINER_STATUSES[$containerStatus]['label'] ?? 'Loading',
                    'container_status_color' => self::CONTAINER_STATUSES[$containerStatus]['color'] ?? '#6366f1',
                    'is_final_status'  => $csIdx === (count(self::CONTAINER_STATUS_ORDER) - 1),
                    'next_status_label'=> $csIdx !== false && $csIdx < count(self::CONTAINER_STATUS_ORDER) - 1
                                          ? (self::CONTAINER_STATUSES[self::CONTAINER_STATUS_ORDER[$csIdx + 1]]['label'] ?? null)
                                          : null,
                    'can_advance'      => $containerStatus !== 'loading' || $notPastLoading->isEmpty(),
                    'orders_not_past_loading' => $notPastLoading->count(),
                    'container_status_history' => $first->container_status_history ?: [],
                    'can_undo'         => $csIdx !== false && $csIdx > 0,
                ];
            }
        }

        $seaLabels = ['pending'=>'Pickup','booking_confirmed'=>'Booked','inbound'=>'Inbound','loading'=>'Departed','customs'=>'PK Customs','khi_warehouse'=>'KHI WH','last_mile'=>'Last Mile','delivered'=>'Delivered'];
        $seaColors = ['pending'=>'#94a3b8','booking_confirmed'=>'#0ea5e9','inbound'=>'#ff8300','loading'=>'#6366f1','arrived'=>'#10b981','customs'=>'#f59e0b','khi_warehouse'=>'#10b981','last_mile'=>'#8b5cf6','delivered'=>'#059669'];

        // Current stage (0-4) for the pipeline strip on the selected container.
        $containerStage = 0;
        if ($request->filled('container_number')) {
            $selected = $containersList->firstWhere('number', $request->container_number);
            $containerStage = $selected['stage'] ?? 0;
        }

        $data = compact('orders', 'totals', 'containerNumbers', 'vesselNames', 'containerMeta', 'seaLabels', 'seaColors', 'containersList', 'containerStage');

        if ($request->ajax()) {
            return view('containers._results', $data);
        }

        return view('containers.index', $data);
    }

    // AJAX: shipments available to add to a new container dispatch (sea, currently Inbound)
    public function inboundOrders(Request $request)
    {
        $user = auth()->user();

        $orders = Order::with(['customer', 'items'])
            ->where('shipment_type', 'sea')
            ->where('sea_status', 'inbound')
            ->when($user->isSales(), fn($q) =>
                $q->where(fn($q2) => $q2->where('assigned_to', $user->id)->orWhere('created_by', $user->id))
            )
            ->when(!$user->seesAllBranches(), fn($q) => $q->where('branch_id', $user->branch_id))
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'orders' => $orders->map(function ($o) {
                $firstItem = $o->items->first();
                return [
                    'id'           => $o->id,
                    'order_number' => $o->order_number,
                    'customer'     => $o->customer->name ?? 'Deleted Customer',
                    'goods'        => $firstItem->product_name ?? '—',
                    'weight'       => $o->total_weight_kg > 0 ? number_format($o->total_weight_kg, 2) . ' kg' : '—',
                    'cn_tracking'  => $firstItem->china_tracking_number ?? null,
                    'cbm'          => $o->total_cbm > 0 ? number_format($o->total_cbm, 3) : '—',
                ];
            })->values(),
        ]);
    }

    // Update a container's metadata (vessel, ETD/ETA, carrier, HBL, container code, load
    // date, SO#, packing list) after it has already been dispatched. Every field is optional
    // — this is exactly how the "not mandatory at dispatch, fill in later" flow is completed.
    // Applies to every order sharing the given (current) container number.
    public function updateDetails(Request $request)
    {
        Order::ensureContainerDispatchColumns();

        $request->validate([
            'current_container_number' => 'required|string',
            'container_number'         => 'required|string',
            'vessel_name'              => 'nullable|string',
            'etd_date'                 => 'nullable|date',
            'eta_date'                 => 'nullable|date',
            'carrier_name'             => 'nullable|string',
            'bl_number'                => 'nullable|string',
            'container_code'           => 'nullable|string',
            'load_date'                => 'nullable|date',
            'so_number'                => 'nullable|string',
            'packing_list'             => 'nullable|file|mimes:pdf,xlsx,xls,jpg,jpeg,png|max:10240',
        ]);

        $user = auth()->user();
        $orders = Order::where('shipment_type', 'sea')
            ->where('container_number', $request->current_container_number)
            ->when(!$user->seesAllBranches(), fn($q) => $q->where('branch_id', $user->branch_id))
            ->get();

        if ($orders->isEmpty()) {
            return response()->json(['success' => false, 'error' => 'Container not found.'], 404);
        }

        $update = [
            'container_number' => $request->container_number,
            'vessel_name'      => $request->vessel_name,
            'etd_date'         => $request->etd_date,
            'eta_date'         => $request->eta_date,
            'carrier_name'     => $request->carrier_name,
            'bl_number'        => $request->bl_number,
            'container_code'   => $request->container_code,
            'load_date'        => $request->load_date,
            'so_number'        => $request->so_number,
        ];

        if ($request->hasFile('packing_list')) {
            $update['packing_list_path'] = $request->file('packing_list')->store('packing-lists', 'public');
        }

        foreach ($orders as $order) {
            $order->update($update);
        }

        return response()->json(['success' => true, 'container_number' => $request->container_number]);
    }

    // Advance the container's OWN status by one step. Moving off "Loading" is
    // blocked until every order inside the container has itself progressed
    // past "Loading" in its sea_status — the container can't be "Departed"
    // while shipments inside it are still sitting at Loading.
    public function advanceStatus(Request $request)
    {
        Order::ensureContainerDispatchColumns();

        $request->validate(['container_number' => 'required|string']);

        $user = auth()->user();
        $orders = Order::where('shipment_type', 'sea')
            ->where('container_number', $request->container_number)
            ->when(!$user->seesAllBranches(), fn($q) => $q->where('branch_id', $user->branch_id))
            ->get();

        if ($orders->isEmpty()) {
            return response()->json(['success' => false, 'error' => 'Container not found.'], 404);
        }

        $rawCurrent = $orders->first()->container_status ?: 'loading';
        $current = self::LEGACY_STATUS_REMAP[$rawCurrent] ?? $rawCurrent;
        $idx = array_search($current, self::CONTAINER_STATUS_ORDER);
        if ($idx === false || $idx >= count(self::CONTAINER_STATUS_ORDER) - 1) {
            return response()->json(['success' => false, 'error' => 'Container is already at its final status.'], 422);
        }

        if ($current === 'loading') {
            $notReady = $orders->filter(fn($o) => (self::STAGE_RANK[$o->sea_status ?? 'pending'] ?? 0) < self::STAGE_RANK['customs']);
            if ($notReady->isNotEmpty()) {
                return response()->json([
                    'success' => false,
                    'error'   => 'Container status can only move past "Loading" once every order inside it has moved past "Loading" in its own shipment status. '.$notReady->count().' order(s) are still at Loading or earlier.',
                ], 422);
            }
        }

        $next = self::CONTAINER_STATUS_ORDER[$idx + 1];
        $now = now();
        $targetSeaStatus = self::CONTAINER_STATUS_TO_SEA_STATUS[$next] ?? null;
        $seaStatusMap = ['customs' => 'customs', 'khi_warehouse' => 'khi_warehouse'];
        $bumpedOrders = 0;

        foreach ($orders as $order) {
            $history = $order->container_status_history ?: [];
            $history[$next] = $now->toIso8601String();

            $update = ['container_status' => $next, 'container_status_history' => $history];

            // Auto-advance the order's own sea_status when this container step
            // lands on one of the real order-level milestones (Customs, KHI WH) —
            // this is the "container is master, shipment status follows" flow.
            // Never move an order backward, and never touch one that's already
            // further along on its own (e.g. already Delivered).
            if ($targetSeaStatus) {
                $oldSeaStatus = $order->sea_status ?? 'pending';
                $oldRank = self::STAGE_RANK[$oldSeaStatus] ?? 0;
                $newRank = self::STAGE_RANK[$targetSeaStatus] ?? 0;
                if ($newRank > $oldRank) {
                    $update['sea_status'] = $targetSeaStatus;
                    if (isset($seaStatusMap[$targetSeaStatus])) {
                        $update['status'] = $seaStatusMap[$targetSeaStatus];
                    }
                    $order->update($update);

                    \DB::table('order_history')->insert([
                        'order_id'   => $order->id,
                        'old_status' => $oldSeaStatus,
                        'new_status' => $targetSeaStatus,
                        'notes'      => 'Container '.$request->container_number.' advanced to "'.self::CONTAINER_STATUSES[$next]['label'].'"',
                        'changed_by' => auth()->id(),
                        'created_at' => $now,
                    ]);

                    try {
                        \App\Services\ShipmentNotificationService::notify($order->fresh(), $targetSeaStatus);
                    } catch (\Throwable $e) {}

                    $bumpedOrders++;
                    continue;
                }
            }

            $order->update($update);
        }

        return response()->json([
            'success' => true,
            'status'  => $next,
            'label'   => self::CONTAINER_STATUSES[$next]['label'],
            'color'   => self::CONTAINER_STATUSES[$next]['color'],
            'is_final_status' => $idx + 1 === count(self::CONTAINER_STATUS_ORDER) - 1,
            'orders_bumped'   => $bumpedOrders,
        ]);
    }

    // Step the container's status back by one — e.g. it was advanced by
    // mistake. Mirrors advanceStatus() in reverse: removes that stage's
    // timestamp, and if the stage being undone had auto-bumped orders'
    // sea_status, reverts that too — but ONLY for an order that's still
    // exactly at the status this action set it to (i.e. nothing has moved
    // it further since), so a genuine later update never gets clobbered.
    public function undoStatus(Request $request)
    {
        Order::ensureContainerDispatchColumns();

        $request->validate(['container_number' => 'required|string']);

        $user = auth()->user();
        $orders = Order::where('shipment_type', 'sea')
            ->where('container_number', $request->container_number)
            ->when(!$user->seesAllBranches(), fn($q) => $q->where('branch_id', $user->branch_id))
            ->get();

        if ($orders->isEmpty()) {
            return response()->json(['success' => false, 'error' => 'Container not found.'], 404);
        }

        $rawCurrent = $orders->first()->container_status ?: 'loading';
        $current = self::LEGACY_STATUS_REMAP[$rawCurrent] ?? $rawCurrent;
        $idx = array_search($current, self::CONTAINER_STATUS_ORDER);
        if ($idx === false || $idx <= 0) {
            return response()->json(['success' => false, 'error' => 'Container is already at its first status — nothing to undo.'], 422);
        }

        $prev = self::CONTAINER_STATUS_ORDER[$idx - 1];
        $revertSeaStatus = self::CONTAINER_STATUS_TO_SEA_STATUS[$current] ?? null;
        $prevStatusMap = ['loading' => 'clearance_in_process', 'customs' => 'customs'];

        foreach ($orders as $order) {
            $history = $order->container_status_history ?: [];
            unset($history[$current]);
            $update = ['container_status' => $prev, 'container_status_history' => $history];

            if ($revertSeaStatus && ($order->sea_status ?? null) === $revertSeaStatus) {
                $lastHist = \DB::table('order_history')->where('order_id', $order->id)->orderByDesc('id')->first();
                if ($lastHist && $lastHist->new_status === $revertSeaStatus && str_starts_with($lastHist->notes ?? '', 'Container ')) {
                    $update['sea_status'] = $lastHist->old_status;
                    if (isset($prevStatusMap[$lastHist->old_status])) {
                        $update['status'] = $prevStatusMap[$lastHist->old_status];
                    }
                    \DB::table('order_history')->where('id', $lastHist->id)->delete();
                    \DB::table('order_history')->insert([
                        'order_id'   => $order->id,
                        'old_status' => $revertSeaStatus,
                        'new_status' => $lastHist->old_status,
                        'notes'      => 'Container status reverted (Undo)',
                        'changed_by' => auth()->id(),
                        'created_at' => now(),
                    ]);
                }
            }

            $order->update($update);
        }

        return response()->json([
            'success' => true,
            'status'  => $prev,
            'label'   => self::CONTAINER_STATUSES[$prev]['label'],
            'color'   => self::CONTAINER_STATUSES[$prev]['color'],
        ]);
    }

    /**
     * Delete a container — this only removes the container GROUPING from its
     * linked orders (container_number, vessel/BL/carrier fields, container
     * status + history). It never deletes the orders themselves or touches
     * their sea_status/order_history — each order simply goes back to being
     * unassigned to any container and can be added to a new one later.
     */
    public function deleteContainer(Request $request)
    {
        Order::ensureContainerDispatchColumns();

        $request->validate(['container_number' => 'required|string']);

        $user = auth()->user();
        $orders = Order::where('shipment_type', 'sea')
            ->where('container_number', $request->container_number)
            ->when($user->isSales(), fn($q) =>
                $q->where(fn($q2) => $q2->where('assigned_to', $user->id)->orWhere('created_by', $user->id))
            )
            ->when(!$user->seesAllBranches(), fn($q) => $q->where('branch_id', $user->branch_id))
            ->get();

        if ($orders->isEmpty()) {
            return response()->json(['success' => false, 'error' => 'Container not found.'], 404);
        }

        $containerNumber = $request->container_number;
        $count = $orders->count();

        foreach ($orders as $order) {
            $order->update([
                'container_number'         => null,
                'vessel_name'              => null,
                'etd_date'                 => null,
                'carrier_name'             => null,
                'bl_number'                => null,
                'container_code'           => null,
                'load_date'                => null,
                'so_number'                => null,
                'packing_list_path'        => null,
                'container_status'         => null,
                'container_status_history' => null,
            ]);
            \DB::table('order_history')->insert([
                'order_id'   => $order->id,
                'old_status' => $order->sea_status,
                'new_status' => $order->sea_status,
                'notes'      => 'Removed from container '.$containerNumber.' (container deleted)',
                'changed_by' => auth()->id(),
                'created_at' => now(),
            ]);
        }

        return response()->json(['success' => true, 'orders_affected' => $count]);
    }
}
