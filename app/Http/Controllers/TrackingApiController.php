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

    // Mirrors SeaOrderController::$seaStatuses — Sea freight status flow.
    // 'pending' (internal "Pickup" stage) is deliberately NOT customer-facing:
    // nothing is shown to the client until the shipment is inbound at the China
    // warehouse, so the public tracker's first visible step is 'inbound'.
    private const SEA_STEPS = [
        'inbound'          => 'Picked up',
        'loading'          => 'Departed',
        'customs'          => 'PK Customs',
        'khi_warehouse'    => 'KHI WH',
        'payment_received' => 'Payment',
        'last_mile'        => 'Last Mile',
        'delivered'        => 'Delivered',
    ];

    public function track(Request $request, string $number): JsonResponse
    {
        Order::ensureCpleColumn();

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

        $isSea       = $order->shipment_type === 'sea';
        $steps       = $isSea ? self::SEA_STEPS : self::AIR_STEPS;
        $keys        = array_keys($steps);
        $currentKey  = $isSea ? ($order->sea_status ?? 'pending') : ($order->status ?? 'pending');
        $currentIdx  = array_search($currentKey, $keys, true);
        $notYetVisible = false;
        if ($currentIdx === false) {
            if ($isSea && $currentKey === 'pending') {
                // Order hasn't reached the China warehouse yet — no step is public yet.
                $notYetVisible = true;
                $currentIdx = -1;
            } else {
                $currentIdx = 0;
                $currentKey = $keys[0];
            }
        }

        // Pull real status-change timestamps from order_history for accurate dates
        $history = OrderHistory::where('order_id', $order->id)
            ->orderBy('created_at')
            ->get()
            ->keyBy('new_status');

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

        // Order.origin_city/destination_city are always the literal strings
        // "China"/"Pakistan" (hidden fields on the order form) — the real
        // destination city lives on the customer record instead.
        $destinationCity = trim((string) ($order->customer?->city ?? ''));

        return $this->withCors(response()->json([
            'found'                 => true,
            'tracking_number'       => $order->cple_tracking_number ?: $order->speedaf_tracking_number,
            'shipment_type'         => $order->shipment_type,
            'origin'                => 'Guangzhou, China',
            'destination'           => $destinationCity !== '' ? ($destinationCity . ', Pakistan') : 'Pakistan',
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
