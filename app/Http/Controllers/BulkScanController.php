<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BulkScanController extends Controller
{
    // Statuses that are safe for bulk scanning (no mandatory extra fields like weight/packing-list/TCS tracking)
    public static $airStatuses = [
        'clearance_in_process'  => 'Clearance in Process',
        'delivery_to_airport'   => 'Delivery to Airport',
        'flight_departed'       => 'Flight Departed',
        'flight_arrived'        => 'Flight Arrived',
        'customs'               => 'Customs',
        'khi_warehouse'         => 'Arrived KHI Warehouse',
        'payment_received'      => 'Payment Received',
        'departed_for_tcs'      => 'Departed for TCS / Last Mile',
        'delivered'             => 'Delivered',
    ];

    public static $seaStatuses = [
        'loading'       => 'Departed',
        'customs'       => 'PK Customs',
        'khi_warehouse' => 'KHI WH',
        'last_mile'     => 'Last Mile',
        'payment_received' => 'Payment',
        'delivered'     => 'Delivered',
    ];

    // Maps sea sub-status -> main order.status column, mirrors SeaOrderController logic
    public static $seaToMainStatus = [
        'loading'          => 'clearance_in_process',
        'arrived'          => 'customs',
        'customs'          => 'customs',
        'khi_warehouse'    => 'khi_warehouse',
        'last_mile'        => 'departed_for_tcs',
        'payment_received' => 'payment_received',
        'delivered'        => 'delivered',
    ];

    public static $dateFieldMap = [
        'delivery_to_airport'   => 'departure_date',
        'customs'               => 'customs_clearance_date',
        'khi_warehouse'         => 'karachi_received_date',
        'delivered'             => 'delivery_date',
    ];

    // Extra mandatory fields required for specific statuses.
    // 'batch' scope  = one set of values applied to every shipment in the scan session (e.g. one container).
    // 'per_item' scope = asked separately for EACH shipment as it's scanned (e.g. each parcel has its own rider/courier).
    public static $extraFields = [
        'sea' => [
            'loading' => [
                'scope'  => 'batch',
                'fields' => [
                    'container_number' => 'Container Number',
                    'vessel_name'       => 'Shipping Line / Vessel Name',
                    'etd_date'          => 'ETD (Estimated Departure)',
                    'eta_date'          => 'ETA (Estimated Arrival)',
                ],
            ],
            'last_mile' => [
                'scope'  => 'per_item',
                'fields' => [
                    'local_courier'       => 'Last-Mile Courier / Rider',
                    'tcs_tracking_number' => 'Local Delivery Tracking #',
                ],
            ],
        ],
        'air' => [
            'departed_for_tcs' => [
                'scope'  => 'per_item',
                'fields' => [
                    'tcs_tracking_number' => 'TCS Consignment #',
                ],
            ],
        ],
    ];

    public function index()
    {
        return view('orders.bulk-scan', [
            'airStatuses' => self::$airStatuses,
            'seaStatuses' => self::$seaStatuses,
            'extraFields' => self::$extraFields,
        ]);
    }

    public function scan(Request $request)
    {
        $request->validate([
            'type'            => 'required|in:air,sea',
            'status'          => 'nullable|string',
            'tracking_number' => 'required|string',
        ]);

        $type   = $request->type;
        $status = trim((string) $request->status);
        $code   = trim($request->tracking_number);
        $user   = auth()->user();

        $validStatuses = $type === 'air' ? self::$airStatuses : self::$seaStatuses;

        // Empty status = "check only" mode: just look up and report current status, no update
        if ($status === '') {
            $order = Order::with('customer')
                ->where('shipment_type', $type)
                ->where(function ($q) use ($code) {
                    $q->where('speedaf_tracking_number', $code)
                      ->orWhere('order_number', $code)
                      ->orWhere('tcs_tracking_number', $code);
                })
                ->when(!$user->seesAllBranches(), fn($q) => $q->where('branch_id', $user->branch_id))
                ->first();
            if (!$order) {
                return response()->json(['success' => false, 'error' => "No {$type} shipment found for \"{$code}\"", 'code' => $code], 404);
            }
            $cur = $type === 'air' ? $order->status : ($order->sea_status ?? 'pending');
            return response()->json([
                'success' => true, 'check_only' => true, 'unchanged' => true,
                'code' => $code, 'order_number' => $order->order_number, 'tracking' => $order->speedaf_tracking_number,
                'customer' => $order->customer?->name ?? '—',
                'old_status' => $validStatuses[$cur] ?? ($type === 'air' ? $order->status_label : ucwords(str_replace('_',' ',$cur))),
                'new_status' => '—',
            ]);
        }

        if (!isset($validStatuses[$status])) {
            return response()->json(['success' => false, 'error' => 'Invalid status for bulk scan. Statuses requiring extra details (e.g. Inbound weight, TCS tracking) must be updated individually from the order page.'], 422);
        }

        // Validate extra fields required for this status (e.g. Sea Loading -> container/vessel/ETD/ETA)
        $extraDef = self::$extraFields[$type][$status]['fields'] ?? [];
        $extraData = [];
        foreach ($extraDef as $field => $label) {
            if (empty($request->input($field))) {
                return response()->json(['success' => false, 'error' => "\"{$label}\" is required for this status. Fill it in above before scanning.", 'code' => $code, 'missing_field' => $field], 422);
            }
            $extraData[$field] = $request->input($field);
        }

        $order = Order::with('customer')
            ->where('shipment_type', $type)
            ->where(function ($q) use ($code) {
                $q->where('speedaf_tracking_number', $code)
                  ->orWhere('order_number', $code)
                  ->orWhere('tcs_tracking_number', $code);
            })
            ->when(!$user->seesAllBranches(), fn($q) => $q->where('branch_id', $user->branch_id))
            ->first();

        if (!$order) {
            return response()->json(['success' => false, 'error' => "No {$type} shipment found for \"{$code}\"", 'code' => $code], 404);
        }

        $currentStatus = $type === 'air' ? $order->status : ($order->sea_status ?? 'pending');

        // Already at this status — still apply any extra field updates (e.g. correcting container #), report as "up to date"
        if ($currentStatus === $status) {
            if ($extraData) {
                DB::table('orders')->where('id', $order->id)->update($extraData);
            }
            return response()->json([
                'success'      => true,
                'unchanged'    => true,
                'code'         => $code,
                'order_number' => $order->order_number,
                'tracking'     => $order->speedaf_tracking_number,
                'customer'     => $order->customer?->name ?? '—',
                'old_status'   => $validStatuses[$currentStatus],
                'new_status'   => $validStatuses[$status],
            ]);
        }

        $updateData = $extraData;
        if ($type === 'air') {
            $updateData['status'] = $status;
        } else {
            $updateData['sea_status'] = $status;
            $updateData['status'] = self::$seaToMainStatus[$status] ?? $order->status;
        }
        if (isset(self::$dateFieldMap[$status])) {
            $updateData[self::$dateFieldMap[$status]] = now()->toDateString();
        }
        if ($status === 'payment_received') {
            $updateData['payment_received']    = true;
            $updateData['payment_received_at'] = now();
        }
        if ($type === 'air' && $status === 'departed_for_tcs') {
            $updateData['local_courier'] = 'TCS';   // Last Mile is TCS only
        }

        DB::table('orders')->where('id', $order->id)->update($updateData);

        \App\Services\ShipmentNotificationService::notify($order->fresh(), $status);

        try {
            $notes = 'Bulk scan status update';
            if ($extraData) $notes .= ' — ' . collect($extraDef)->filter(fn($lbl, $f) => array_key_exists($f, $extraData))->map(fn($lbl, $f) => $lbl.': '.$extraData[$f])->implode(', ');
            OrderHistory::create([
                'order_id'        => $order->id,
                'old_status'      => $currentStatus,
                'new_status'      => $status,
                'tracking_number' => $code,
                'notes'           => $notes,
                'changed_by'      => $user->id,
            ]);
        } catch (\Throwable $e) {}

        return response()->json([
            'success'      => true,
            'unchanged'    => false,
            'code'         => $code,
            'order_number' => $order->order_number,
            'tracking'     => $order->speedaf_tracking_number,
            'customer'     => $order->customer?->name ?? '—',
            'old_status'   => $validStatuses[$currentStatus] ?? ($type === 'air' ? \App\Models\Order::make(['status'=>$currentStatus])->status_label : ucwords(str_replace('_',' ',$currentStatus))),
            'new_status'   => $validStatuses[$status],
        ]);
    }

    /**
     * Fast path: process an entire pasted batch (up to 500 codes) in ONE request.
     * Fetches all matching orders in a single query, then loops in-memory —
     * avoids one HTTP round-trip + one SELECT per code (which was the slow part).
     */
    public function scanBatch(Request $request)
    {
        $request->validate([
            'type'   => 'required|in:air,sea',
            'status' => 'nullable|string',
            'codes'  => 'required|array|min:1|max:500',
            'codes.*'=> 'required|string',
        ]);

        $type    = $request->type;
        $status  = trim((string) $request->status);
        $codes   = array_values(array_unique(array_map('trim', $request->codes)));
        $user    = auth()->user();
        $checkOnly = $status === '';
        $validStatuses = $type === 'air' ? self::$airStatuses : self::$seaStatuses;

        if (!$checkOnly && !isset($validStatuses[$status])) {
            return response()->json(['success' => false, 'error' => 'Invalid status.'], 422);
        }
        if (!$checkOnly && (self::$extraFields[$type][$status]['scope'] ?? null) === 'per_item') {
            return response()->json(['success' => false, 'error' => 'This status needs different details per shipment (e.g. courier/rider). Please use Live Scan mode instead of Paste Batch.'], 422);
        }

        // Sea "loading" (container dispatch) — only Container Number is required; every
        // other detail (vessel, ETD/ETA, packing list, carrier, etc.) is optional and can
        // be filled in later by editing the container.
        $isContainerDispatch = !$checkOnly && $type === 'sea' && $status === 'loading';

        $extraDef = $checkOnly ? [] : (self::$extraFields[$type][$status]['fields'] ?? []);
        $extraData = [];
        foreach ($extraDef as $field => $label) {
            if ($isContainerDispatch && $field !== 'container_number') {
                // optional for container dispatch — save only if provided
                if (!empty($request->input($field))) {
                    $extraData[$field] = $request->input($field);
                }
                continue;
            }
            if (empty($request->input($field))) {
                return response()->json(['success' => false, 'error' => "\"{$label}\" is required for this status."], 422);
            }
            $extraData[$field] = $request->input($field);
        }

        // Container Packing List — optional at dispatch time, can be uploaded later via edit
        if ($isContainerDispatch && $request->hasFile('packing_list')) {
            $request->validate([
                'packing_list' => 'file|mimes:pdf,xlsx,xls,jpg,jpeg,png|max:10240',
            ]);
            $extraData['packing_list_path'] = $request->file('packing_list')->store('packing-lists', 'public');
        }

        // Optional container details (sea "loading" batch) — not required, only saved when provided
        if (!$checkOnly && $type === 'sea' && $status === 'loading') {
            \App\Models\Order::ensureContainerDispatchColumns();
            $optionalFields = [
                'carrier_name'   => $request->input('carrier_name'),
                'bl_number'      => $request->input('bl_number'),
                'container_code' => $request->input('container_code'),
                'load_date'      => $request->input('load_date'),
                'so_number'      => $request->input('so_number'),
            ];
            foreach ($optionalFields as $field => $value) {
                if (!empty($value)) {
                    $extraData[$field] = $value;
                }
            }
        }

        // ONE query to fetch every matching order for the whole batch
        $orders = Order::with('customer')
            ->where('shipment_type', $type)
            ->where(function ($q) use ($codes) {
                $q->whereIn('speedaf_tracking_number', $codes)
                  ->orWhereIn('order_number', $codes)
                  ->orWhereIn('tcs_tracking_number', $codes);
            })
            ->when(!$user->seesAllBranches(), fn($q) => $q->where('branch_id', $user->branch_id))
            ->get();

        // Index found orders by every code that could reference them
        $byCode = [];
        foreach ($orders as $o) {
            foreach ([$o->speedaf_tracking_number, $o->order_number, $o->tcs_tracking_number] as $k) {
                if ($k) $byCode[$k] = $o;
            }
        }

        $results = [];
        $historyRows = [];
        $now = now();

        foreach ($codes as $code) {
            $order = $byCode[$code] ?? null;

            if (!$order) {
                $results[] = ['success' => false, 'error' => "No {$type} shipment found for \"{$code}\"", 'code' => $code];
                continue;
            }

            $currentStatus = $type === 'air' ? $order->status : ($order->sea_status ?? 'pending');

            if ($checkOnly) {
                $results[] = [
                    'success' => true, 'check_only' => true, 'unchanged' => true, 'code' => $code,
                    'order_number' => $order->order_number, 'tracking' => $order->speedaf_tracking_number,
                    'customer' => $order->customer?->name ?? '—',
                    'old_status' => $type === 'air' ? $order->status_label : ($validStatuses[$currentStatus] ?? ucwords(str_replace('_',' ',$currentStatus))),
                    'new_status' => '—',
                ];
                continue;
            }

            if ($currentStatus === $status) {
                if ($extraData) DB::table('orders')->where('id', $order->id)->update($extraData);
                $results[] = [
                    'success' => true, 'unchanged' => true, 'code' => $code,
                    'order_number' => $order->order_number, 'tracking' => $order->speedaf_tracking_number,
                    'customer' => $order->customer?->name ?? '—',
                    'old_status' => $validStatuses[$currentStatus], 'new_status' => $validStatuses[$status],
                ];
                continue;
            }

            $updateData = $extraData;
            if ($type === 'air') {
                $updateData['status'] = $status;
            } else {
                $updateData['sea_status'] = $status;
                $updateData['status'] = self::$seaToMainStatus[$status] ?? $order->status;
            }
            if (isset(self::$dateFieldMap[$status])) $updateData[self::$dateFieldMap[$status]] = $now->toDateString();
            if ($status === 'payment_received') {
                $updateData['payment_received']    = true;
                $updateData['payment_received_at'] = $now;
            }

            DB::table('orders')->where('id', $order->id)->update($updateData);

            \App\Services\ShipmentNotificationService::notify($order->fresh(), $status);

            $notes = 'Bulk scan status update';
            if ($extraData) $notes .= ' — ' . collect($extraDef)->filter(fn($lbl, $f) => array_key_exists($f, $extraData))->map(fn($lbl, $f) => $lbl.': '.$extraData[$f])->implode(', ');
            $historyRows[] = [
                'order_id' => $order->id, 'old_status' => $currentStatus, 'new_status' => $status,
                'tracking_number' => $code, 'notes' => $notes, 'changed_by' => $user->id, 'created_at' => $now,
            ];

            $results[] = [
                'success' => true, 'unchanged' => false, 'code' => $code,
                'order_number' => $order->order_number, 'tracking' => $order->speedaf_tracking_number,
                'customer' => $order->customer?->name ?? '—',
                'old_status' => $validStatuses[$currentStatus] ?? ($type === 'air' ? $order->status_label : ucwords(str_replace('_',' ',$currentStatus))),
                'new_status' => $validStatuses[$status],
            ];
        }

        // One bulk insert for all history rows instead of N separate inserts
        if ($historyRows) {
            try { OrderHistory::insert($historyRows); } catch (\Throwable $e) {}
        }

        return response()->json(['success' => true, 'results' => $results]);
    }
}
