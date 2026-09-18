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
        'pending'               => 'Pending',
        'shipment_inbound'      => 'Shipment Inbound',
        'clearance_in_process'  => 'Clearance in Process',
        'delivery_to_airport'   => 'Delivery to Airport',
        'flight_departed'       => 'Flight Departed',
        'customs'               => 'Customs',
        'khi_warehouse'         => 'Arrived KHI Warehouse',
        'payment_received'      => 'Payment Received',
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

    public function track(Request $request, string $number): JsonResponse
    {
        Order::ensureCpleColumn();
        Order::ensureContainerDispatchColumns();

        $number = strtoupper(trim($number));

        try {
            $order = Order::with('customer')
                ->whereRaw('UPPER(cple_tracking_number) = ?', [$number])
                ->orWhereRaw('UPPER(speedaf_tracking_number) = ?', [$number])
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

        $isSea = $order->shipment_type === 'sea';
        $steps = $isSea ? self::SEA_STEPS : self::AIR_STEPS;
        $keys  = array_keys($steps);
        $notYetVisible = false;
        $currentIdx = false;

        if ($isSea) {
            $seaStatus  = $order->sea_status ?? 'pending';
            $rawContainerStatus = $order->container_status;
            $containerStatus = $rawContainerStatus ? (\App\Http\Controllers\ContainerController::LEGACY_STATUS_REMAP[$rawContainerStatus] ?? $rawContainerStatus) : $rawContainerStatus;

            if ($seaStatus === 'pending') {
                // Order hasn't reached the China warehouse yet — no step is public yet.
                $notYetVisible = true;
                $currentKey = $keys[0];
                $currentIdx = -1;
            } elseif ($seaStatus === 'loading' && in_array($containerStatus, ['loading','dispatched','at_sea','arrived'], true)) {
                // Sea-status only has one coarse "loading" milestone — while the
                // order sits there, the container's own (finer) status carries
                // the real, customer-visible progress.
                $currentKey = $containerStatus;
            } elseif ($seaStatus === 'customs' && in_array($containerStatus, ['customs','clearance_completed'], true)) {
                $currentKey = $containerStatus;
            } elseif (in_array($seaStatus, ['khi_warehouse','payment_received'], true)) {
                // "Payment Received" isn't a customer-facing step — it's still
                // sitting at the Karachi warehouse as far as tracking shows.
                $currentKey = 'khi_warehouse';
            } else {
                $currentKey = $seaStatus;
            }
        } else {
            $currentKey = $order->status ?? 'pending';
        }

        if ($currentIdx === false) {
            $currentIdx = array_search($currentKey, $keys, true);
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

        $stepsOut = [];
        foreach ($keys as $i => $key) {
            $reached = $i <= $currentIdx;
            $date = null;
            if ($reached) {
                if ($key === $keys[0]) {
                    $date = optional($order->created_at)->toIso8601String();
                }
                if (isset($history[$key])) {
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

        return $this->withCors(response()->json([
            'found'                 => true,
            'tracking_number'       => $order->cple_tracking_number ?: $order->speedaf_tracking_number,
            'shipment_type'         => $order->shipment_type,
            'origin'                => $originLabel,
            'destination'           => $destinationLabel,
            'current_status'        => $currentKey,
            'current_status_label'  => $notYetVisible ? 'Order Received' : ($steps[$currentKey] ?? ucfirst(str_replace('_', ' ', $currentKey))),
            'steps'                 => $stepsOut,
        ]));
    }

    private function withCors(JsonResponse $response): JsonResponse
    {
        return $response
            ->header('Access-Control-Allow-Origin', '*')
            ->header('Access-Control-Allow-Methods', 'GET, OPTIONS')
            ->header('Access-Control-Allow-Headers', 'Content-Type');
    }
}
