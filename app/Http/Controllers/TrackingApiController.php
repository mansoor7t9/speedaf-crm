<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderHistory;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class TrackingApiController extends Controller
{
    // Mirrors Order::getStatusLabelAttribute() — Air freight status flow
    private const AIR_STEPS = [
        'pending'               => 'Order Received',
        'shipment_inbound'      => 'Shipment Inbound',
        'clearance_in_process'  => 'Clearance in Process',
        'delivery_to_airport'   => 'Delivery to Airport',
        'flight_departed'       => 'Flight Departed',
        'flight_arrived'        => 'Flight Arrived',
        'customs'               => 'Customs',
        'khi_warehouse'         => 'Arrived KHI Warehouse',
        // Payment is an internal step - customers never see it (it counts as 'Arrived KHI Warehouse').
        'departed_for_tcs'      => 'Departed for TCS',
        'delivered'             => 'Delivered',
    ];

    // Public sea-freight tracking flow, per the flow Mansoor specified.
    // 'pending' (internal "Pickup" stage) is deliberately NOT customer-facing:
    // nothing is shown to the client until the shipment is inbound at the China
    // warehouse, so the public tracker's first visible step is 'inbound'.
    //
    // Steps 2-7 ("Loading Completed" .. "Customs Clearance Completed") are NOT
    // driven by sea_status — sea_status only has one 'loading' and one 'customs'
    // value, too coarse for these. They're driven by the order's container_status
    // instead (ContainerController::CONTAINER_STATUS_ORDER), which is finer-
    // grained and is what actually gets advanced from the Containers page.
    private const SEA_STEPS = [
        'inbound'              => 'Inbound at China Warehouse',
        'loading'               => 'Loading Completed',
        'dispatched'            => 'Goods Dispatched to Port',
        'at_sea'                => 'Vessel Departed from Port',
        'arrived'               => 'Goods Arrived at Port',
        'customs'               => 'Customs Clearance Started',
        'clearance_completed'   => 'Customs Clearance Completed',
        'khi_warehouse'         => 'Arrived at Karachi Warehouse',
        'last_mile'             => 'Dispatched for Last-Mile Delivery',
        'delivered'             => 'Delivered',
    ];

    // Same flow as SEA_STEPS, plus the internal-only pre-inbound "Pickup" stage,
    // in display order. This is the single source of truth for both the public
    // tracking page and the staff-facing Sea Orders CRM table/tabs/filters, so
    // the two never show different wording for the same order again.
    public const SEA_FLOW_KEYS = [
        'inbound','loading','dispatched','at_sea','arrived',
        'customs','clearance_completed','khi_warehouse','last_mile','delivered',
    ];
    // Staff-only view of the same flow: Payment is an internal step (set per shipment by hand,
    // like on Air orders) and is never shown on the public tracking page.
    public const SEA_STAFF_KEYS = [
        'inbound','loading','dispatched','at_sea','arrived',
        'customs','clearance_completed','khi_warehouse','payment_received','last_mile','delivered',
    ];
    private const SEA_SHORT_LABELS = [
        'inbound' => 'Inbound', 'loading' => 'Loading', 'dispatched' => 'To Port', 'at_sea' => 'Departed',
        'arrived' => 'At Port', 'customs' => 'Customs', 'clearance_completed' => 'Cleared', 'khi_warehouse' => 'KHI WH',
        'payment_received' => 'Payment', 'last_mile' => 'Last Mile', 'delivered' => 'Delivered', 'pending' => 'Inbound',
    ];
    private const SEA_FLOW_LABELS = [
        'pending'              => 'Pickup',
        'inbound'              => 'Inbound at China Warehouse',
        'loading'               => 'Loading Completed',
        'dispatched'            => 'Goods Dispatched to Port',
        'at_sea'                => 'Vessel Departed from Port',
        'arrived'               => 'Goods Arrived at Port',
        'customs'               => 'Customs Clearance Started',
        'clearance_completed'   => 'Customs Clearance Completed',
        'khi_warehouse'         => 'Arrived at Karachi Warehouse',
        'payment_received'      => 'Payment Received',
        'last_mile'             => 'Dispatched for Last-Mile Delivery',
        'delivered'             => 'Delivered',
    ];
    private const SEA_FLOW_COLORS = [
        'pending'              => '#94a3b8',
        'inbound'              => '#f59e0b',
        'loading'              => '#6366f1',
        'dispatched'           => '#0ea5e9',
        'at_sea'               => '#0ea5e9',
        'arrived'              => '#f59e0b',
        'customs'              => '#f59e0b',
        'clearance_completed'  => '#10b981',
        'khi_warehouse'        => '#10b981',
        'payment_received'     => '#f59e0b',
        'last_mile'            => '#8b5cf6',
        'delivered'            => '#059669',
    ];

    public static function seaStatusLabel(string $key): string
    {
        return self::SEA_FLOW_LABELS[$key] ?? $key;
    }

    public static function seaShortLabel(string $key): string
    {
        return self::SEA_SHORT_LABELS[$key] ?? self::seaStatusLabel($key);
    }

    /** What staff see in the Sea table: the public step, except that Payment shows as its own status. */
    public static function resolveSeaStaffKey(Order $order): string
    {
        return ($order->sea_status ?? '') === 'payment_received' ? 'payment_received' : self::resolveSeaStatusKey($order);
    }

    public static function seaStatusColor(string $key): string
    {
        return self::SEA_FLOW_COLORS[$key] ?? '#94a3b8';
    }

    /**
     * Resolve the single customer-facing status key for a sea order — the
     * exact same key the public tracking API (track(), below) would show.
     * Combines the order's coarse sea_status with its container's finer
     * container_status for the sub-steps sea_status alone can't express.
     */
    public static function resolveSeaStatusKey(Order $order): string
    {
        $seaStatus = $order->sea_status ?? 'pending';
        if ($seaStatus === 'pending') $seaStatus = 'inbound';   // "Pickup" stage retired: flow starts at Inbound at China Warehouse
        $rawContainerStatus = $order->container_status;
        $containerStatus = $rawContainerStatus
            ? (ContainerController::LEGACY_STATUS_REMAP[$rawContainerStatus] ?? $rawContainerStatus)
            : $rawContainerStatus;

        if ($seaStatus === 'loading' && in_array($containerStatus, ['loading','dispatched','at_sea','arrived'], true)) {
            return $containerStatus;
        }
        if ($seaStatus === 'customs' && in_array($containerStatus, ['customs','clearance_completed'], true)) {
            return $containerStatus;
        }
        if (in_array($seaStatus, ['khi_warehouse','payment_received'], true)) {
            return 'khi_warehouse';
        }
        return $seaStatus;
    }

    public function track(Request $request, string $number): JsonResponse
    {
        Order::ensureCpleColumn();
        Order::ensureContainerDispatchColumns();
        Order::ensureSelfReceiveColumns();
        \App\Services\TcsTrackingService::ensureColumns();

        $number = strtoupper(trim($number));

        try {
            // MySQL's default collation is case-insensitive, so a plain equality matches
            // regardless of case and (unlike UPPER(col) = ?) can use an index.
            // Customers track ONLY with the CPLE number we issue (PK2026xxxx / PKS…).
            // Speedaf's own PK numbers are internal and deliberately not searchable here.
            $order = Order::with('customer')
                ->where('cple_tracking_number', $number)
                ->first();
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Tracking API query failed', ['number' => $number, 'error' => $e->getMessage()]);
            return $this->withCors(response()->json([
                'found'   => false,
                'message' => 'Tracking is temporarily unavailable. Please try again shortly.',
            ], 503));
        }

        if (!$order) {
            return $this->withCors(response()->json([
                'found'   => false,
                'message' => 'No shipment found for this tracking number.',
            ], 404));
        }

        // Live check: if Speedaf hasn't been asked about this parcel in the last 10 minutes,
        // ask now (short timeout) so the customer always sees the latest movement.
        try {
            app(\App\Services\SpeedafStatusUpdater::class)->refreshIfStale($order, 10);
            $order = $order->fresh(['customer']);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Live Speedaf refresh failed', ['order' => $order->id, 'error' => $e->getMessage()]);
        }

        // Last mile: TCS says delivered -> the customer sees Delivered straight away.
        try {
            app(\App\Services\TcsTrackingService::class)->refreshIfStale($order, 10);
            $order = $order->fresh(['customer']);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Live TCS refresh failed', ['order' => $order->id, 'error' => $e->getMessage()]);
        }

        $isSea = $order->shipment_type === 'sea';
        $steps = $isSea ? self::SEA_STEPS : self::AIR_STEPS;
        // Self pickup (customer collected it from our warehouse): there is no last-mile courier step.
        $selfPickup = (bool) ($order->self_received ?? false);
        if ($selfPickup) {
            unset($steps[$isSea ? 'last_mile' : 'departed_for_tcs']);
        }
        $keys  = array_keys($steps);
        $notYetVisible = false;
        $currentIdx = false;

        if ($isSea) {
            $seaStatus = $order->sea_status ?? 'pending';

            if (false) {
            } else {
                // Same resolution used by the staff-facing Sea Orders CRM table,
                // so customer + staff always see the same status wording.
                $currentKey = self::resolveSeaStatusKey($order);
            }
        } else {
            $currentKey = $order->status ?? 'pending';
            if ($currentKey === 'payment_received') $currentKey = 'khi_warehouse';
        }

        if ($currentIdx === false) {
            $currentIdx = array_search($currentKey, $keys, true);
            if ($currentIdx === false && $selfPickup) {   // e.g. stale last_mile key: jump to the delivered step
                $currentKey = 'delivered';
                $currentIdx = array_search('delivered', $keys, true);
            }
            if ($currentIdx === false) {
                $currentIdx = 0;
                $currentKey = $keys[0];
            }
        }

        // Pull real status-change timestamps from order_history for accurate dates
        $history = OrderHistory::where('order_id', $order->id)
            ->orderBy('created_at')
            ->get()
            ->keyBy('new_status');

        // Container-only steps (dispatched/at_sea/arrived/clearance_completed) never
        // touch order_history — their timestamps live on the order's own
        // container_status_history instead (set by ContainerController::advanceStatus()).
        $containerHistory = $order->container_status_history ?: [];

        // The Inbound step shows the inbound date staff entered on the order (not the moment the status
        // button was pressed), and the first step never shows a date later than that.
        $inboundKey  = $isSea ? 'inbound' : 'shipment_inbound';
        $inboundDate = null;
        try { $inboundDate = $order->inbound_date ? \Carbon\Carbon::parse($order->inbound_date)->startOfDay() : null; } catch (\Throwable $e) {}
        $firstDate = $order->order_date ? \Carbon\Carbon::parse($order->order_date)->startOfDay() : $order->created_at;
        if ($inboundDate && $firstDate && $firstDate->gt($inboundDate)) $firstDate = $inboundDate;

        // Dates staff type in carry no time of day; give each a stable, natural-looking time
        // (09:00-20:59 Pakistan time = 04:00-15:59 UTC, with seconds, derived from order + step so it never changes between visits).
        $withTime = function ($day, string $key) use ($order) {
            $day  = \Carbon\Carbon::parse($day)->startOfDay();
            $seed = crc32($order->id . '|' . $key);
            return $day->addSeconds(4 * 3600 + ($seed % (12 * 3600)))->toIso8601String();
        };

        $stepsOut = [];
        foreach ($keys as $i => $key) {
            $reached = $i <= $currentIdx;
            $date = null;
            if ($reached) {
                if ($key === $keys[0]) {
                    $date = $firstDate ? $withTime($firstDate, 'first') : null;
                }
                if ($key === $inboundKey && $inboundDate) {
                    $date = $withTime($inboundDate, $key);
                } elseif ($isSea && $key === 'loading' && $order->load_date) {
                    // "Loading Completed" shows the load date entered on the container, not the click time
                    $date = $withTime($order->load_date, $key);
                } elseif ($isSea && isset($containerHistory[$key === 'khi_warehouse' ? 'closed' : $key])) {
                    // dates typed on the Containers page win over the moment the button was pressed
                    $date = $containerHistory[$key === 'khi_warehouse' ? 'closed' : $key];
                } elseif (isset($history[$key])) {
                    $date = optional($history[$key]->created_at)->toIso8601String();
                } elseif (isset($containerHistory[$key])) {
                    $date = $containerHistory[$key];
                }
            }
            $stepsOut[] = [
                'key'     => $key,
                'label'   => $steps[$key],
                'reached' => $reached,
                'current' => $i === $currentIdx,
                'date'    => $date,
            ];
        }

        // Sea orders: the China warehouse is real CRM data (Yiwu/Foshan/etc, set
        // on the sea order form) — show it instead of a hardcoded city. The
        // destination is always Karachi for sea freight, so that's hardcoded
        // rather than pulled from the customer's own city.
        if ($isSea) {
            $origin      = trim((string) ($order->origin_city ?? '')) ?: 'China';
            $originLabel = $origin.', China';
            $destinationLabel = 'Karachi, Pakistan';
        } else {
            $originLabel = 'Guangzhou, China';
            $destinationCity = trim((string) ($order->customer?->city ?? ''));
            $destinationLabel = $destinationCity !== '' ? ($destinationCity . ', Pakistan') : 'Pakistan';
        }

        $cartonsOut = $this->cartonsPayload($order, $steps, $currentKey);

        return $this->withCors(response()->json([
            'found'                 => true,
            'cartons'               => $cartonsOut,
            'tracking_number'       => $order->cple_tracking_number,
            // Latest scan text (Speedaf's own wording, never their name or number)
            'last_update'           => ($currentKey === 'departed_for_tcs' && ($order->tcs_last_event ?? null))
                                        ? ['message' => $order->tcs_last_event, 'time' => $order->tcs_last_event_at]
                                        : (($order->speedaf_last_event && stripos($order->speedaf_last_event, 'speedaf') === false)
                                            ? ['message' => $order->speedaf_last_event, 'time' => $order->speedaf_last_event_at]
                                            : null),
            'delivery_method'       => $selfPickup ? 'self_pickup' : ($currentKey === 'delivered' ? 'courier' : null),
            'received_by'           => ($currentKey === 'delivered' && $order->received_name) ? $order->received_name : null,
            'shipment_type'         => $order->shipment_type,
            'origin'                => $originLabel,
            'destination'           => $destinationLabel,
            'current_status'        => $currentKey,
            'current_status_label'  => $notYetVisible ? 'Order Received' : ($steps[$currentKey] ?? ucfirst(str_replace('_', ' ', $currentKey))),
            'steps'                 => $stepsOut,
        ]));
    }

    /**
     * Air order shipped as several cartons: a summary the website can draw (counts per step, a progress
     * bar and a "View all cartons" list). Customers see "Carton 1..N" - never the real Speedaf numbers.
     */
    private function cartonsPayload(Order $order, array $steps, ?string $orderKey = null): ?array
    {
        if ($order->shipment_type !== 'air') return null;
        try {
            if (!\App\Support\SchemaGuard::hasTable('order_cartons')) return null;
            $rows = \App\Models\OrderCarton::where('order_id', $order->id)->orderBy('id')->get();
        } catch (\Throwable $e) {
            return null;
        }
        if ($rows->count() < 2) return null;

        $flow = array_keys(self::AIR_STEPS);
        $idxOf = fn (?string $k) => $k === null ? -1 : (($i = array_search($k, $flow, true)) === false ? -1 : $i);
        // never show a carton behind the order's own (possibly manually advanced) step floor of "Order Received"
        $label = function (?string $k) use ($steps) {
            if ($k === null) return 'Order Received';
            return $steps[$k] ?? (self::AIR_STEPS[$k] ?? ucfirst(str_replace('_', ' ', $k)));
        };

        // The order moves only as far as its slowest carton, so no carton is behind the order's own step
        // (e.g. staff marked it Inbound before any Speedaf scan exists).
        $floor = $idxOf($order->status === 'payment_received' ? 'khi_warehouse' : $order->status);
        $eff = fn ($c) => max($idxOf($c->status), $floor);
        $lead = $rows->map($eff)->max();
        $leadKey = $lead >= 0 ? $flow[$lead] : null;
        $groups = $rows->groupBy(fn ($c) => ($e = $eff($c)) >= 0 ? $flow[$e] : '_none')
            ->map(fn ($g, $k) => ['key' => $k === '_none' ? null : $k, 'label' => $label($k === '_none' ? null : $k), 'count' => $g->count()])
            ->sortByDesc(fn ($g) => $idxOf($g['key']))->values()->all();

        return [
            'total'             => $rows->count(),
            'reached'           => $lead < 0 ? 0 : $rows->filter(fn ($c) => $eff($c) >= $lead)->count(),
            'reached_label'     => $label($leadKey),
            'summary'           => $groups,
            'items'             => $rows->values()->map(function ($c, $i) use ($eff, $flow, $idxOf, $orderKey, $label) {
                $e = $eff($c);
                $from = $idxOf($orderKey) + 1;
                $dates = [];
                // steps this carton has passed that the order as a whole has not (its own scan dates)
                for ($k = $from; $k <= $e; $k++) {
                    $d = ($c->history ?? [])[$flow[$k]] ?? null;
                    $dates[$flow[$k]] = $d ? \Carbon\Carbon::parse($d)->toIso8601String() : null;
                }
                return [
                'name'         => 'Carton ' . ($i + 1),
                'dates'        => (object) $dates,
                'status'       => ($e = $eff($c)) >= 0 ? $flow[$e] : null,
                'status_label' => $label(($e = $eff($c)) >= 0 ? $flow[$e] : null),
                ];
            })->all(),
        ];
    }

    private function withCors(JsonResponse $response): JsonResponse
    {
        return $response
            ->header('Access-Control-Allow-Origin', '*')
            ->header('Access-Control-Allow-Methods', 'GET, OPTIONS')
            ->header('Access-Control-Allow-Headers', 'Content-Type');
    }
}
