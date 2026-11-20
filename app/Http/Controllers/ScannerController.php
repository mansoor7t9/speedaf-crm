<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;

class ScannerController extends Controller
{
    // Mirrors SeaOrderController::$seaStatuses order — sea freight status flow.
    private const SEA_FLOW = [
        'pending'          => 'Pickup',
        'inbound'          => 'Inbound',
        'loading'          => 'Departed',
        'customs'          => 'PK Customs',
        'khi_warehouse'    => 'KHI WH',
        'payment_received' => 'Payment',
        'last_mile'        => 'Last Mile',
        'delivered'        => 'Delivered',
    ];

    // Mirrors Order::getStatusLabelAttribute() / TrackingApiController::AIR_STEPS — air freight status flow.
    private const AIR_FLOW = [
        'pending'               => 'Pending',
        'shipment_inbound'      => 'Shipment Inbound',
        'clearance_in_process'  => 'Clearance in Process',
        'delivery_to_airport'   => 'Delivery to Airport',
        'flight_departed'       => 'Flight Departed',
        'flight_arrived'        => 'Flight Arrived',
        'customs'               => 'Customs',
        'khi_warehouse'         => 'Arrived KHI Warehouse',
        'payment_received'      => 'Payment Received',
        'departed_for_tcs'      => 'Departed for TCS',
        'delivered'             => 'Delivered',
    ];

    // Statuses that need extra info (file upload, weight, receiver name, etc.) captured
    // through the full order's own modal — the scanner can't safely skip these, so it
    // links out to the order instead of advancing status directly.
    private const SEA_NEEDS_EXTRA = ['inbound', 'loading', 'last_mile'];
    private const AIR_NEEDS_EXTRA = ['shipment_inbound', 'payment_received', 'departed_for_tcs', 'delivered'];

    public function index()
    {
        return view('operations.scanner');
    }

    public function lookup(Request $request)
    {
        $request->validate(['tracking_number' => 'required|string|max:120']);
        $number = trim($request->tracking_number);

        Order::ensureCpleColumn();

        $order = Order::with(['customer', 'items'])
            ->where(function ($q) use ($number) {
                $q->whereRaw('UPPER(order_number) = ?', [strtoupper($number)])
                  ->orWhereRaw('UPPER(cple_tracking_number) = ?', [strtoupper($number)])
                  ->orWhereRaw('UPPER(speedaf_tracking_number) = ?', [strtoupper($number)])
                  ->orWhereHas('items', function ($q2) use ($number) {
                      $q2->whereRaw('UPPER(china_tracking_number) = ?', [strtoupper($number)]);
                  });
            })
            ->first();

        if (!$order) {
            return response()->json(['found' => false, 'message' => 'No order found for this tracking number.']);
        }

        $isSea   = $order->shipment_type === 'sea';
        $flow    = $isSea ? self::SEA_FLOW : self::AIR_FLOW;
        $keys    = array_keys($flow);
        $current = $isSea ? ($order->sea_status ?? 'pending') : ($order->status ?? 'pending');
        $idx     = array_search($current, $keys, true);
        $next    = ($idx !== false && isset($keys[$idx + 1])) ? $keys[$idx + 1] : null;
        $needsExtra = $next && in_array($next, $isSea ? self::SEA_NEEDS_EXTRA : self::AIR_NEEDS_EXTRA, true);

        // Sea "Inbound" can be completed right here with a small popup (cartons/weight/cbm/date)
        // instead of sending staff to the full order page.
        $popupType = ($needsExtra && $isSea && $next === 'inbound') ? 'sea_inbound' : null;

        return response()->json([
            'found'            => true,
            'order_id'         => $order->id,
            'order_number'     => $order->order_number,
            'customer_name'    => $order->customer->name ?? 'Deleted Customer',
            'shipment_type'    => $order->shipment_type,
            'shipment_label'   => $isSea ? 'Sea' : 'Air',
            'current_status'   => $current,
            'current_label'    => $flow[$current] ?? ucfirst(str_replace('_', ' ', $current)),
            'next_status'      => $next,
            'next_label'       => $next ? ($flow[$next] ?? ucfirst(str_replace('_', ' ', $next))) : null,
            'needs_extra'      => $needsExtra,
            'popup_type'       => $popupType,
            'charge_unit'      => $order->charge_unit,
            'charge_rate'      => $order->charge_rate,
            'is_final'         => $current === 'delivered' || $next === null,
            'status_update_url'=> $isSea ? route('sea.status', $order) : route('orders.status', $order),
            'show_url'         => $isSea ? route('sea.show', $order) : route('orders.show', $order),
        ]);
    }

    // Container Scan mode: scan/type a container number, see every shipment inside it,
    // and bulk-push them all to the same next status in one go.
    public function lookupContainer(Request $request)
    {
        $request->validate(['container_number' => 'required|string|max:120']);
        $number = trim($request->container_number);
        $user   = auth()->user();

        $orders = Order::with('customer')
            ->where('shipment_type', 'sea')
            ->whereRaw('UPPER(container_number) = ?', [strtoupper($number)])
            ->when($user->isSales(), fn($q) =>
                $q->where(fn($q2) => $q2->where('assigned_to', $user->id)->orWhere('created_by', $user->id))
            )
            ->when(!$user->seesAllBranches(), fn($q) => $q->where('branch_id', $user->branch_id))
            ->orderBy('order_number')
            ->get();

        if ($orders->isEmpty()) {
            return response()->json(['found' => false, 'message' => 'No shipments found for this container number.']);
        }

        // Statuses that can be safely bulk-pushed for a whole container in one tap
        // (excludes "loading" — that's the Container Dispatch step — and "last_mile",
        // which needs a courier/tracking # captured per shipment).
        $bulkStatuses = [
            'customs'          => 'PK Customs',
            'khi_warehouse'    => 'KHI Warehouse',
            'payment_received' => 'Payment Received',
            'delivered'        => 'Delivered',
        ];

        return response()->json([
            'found'            => true,
            'container_number' => $number,
            'count'            => $orders->count(),
            'bulk_statuses'    => $bulkStatuses,
            'orders'           => $orders->map(function ($o) {
                $st = $o->sea_status ?? 'pending';
                return [
                    'order_number' => $o->order_number,
                    'customer'     => $o->customer->name ?? 'Deleted Customer',
                    'status'       => $st,
                    'status_label' => self::SEA_FLOW[$st] ?? ucfirst(str_replace('_', ' ', $st)),
                ];
            })->values(),
        ]);
    }
}
