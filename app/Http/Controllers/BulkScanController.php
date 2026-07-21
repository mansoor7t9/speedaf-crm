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
        'customs'               => 'Customs',
        'khi_warehouse'         => 'Arrived KHI Warehouse',
        'payment_received'      => 'Payment Received',
        'delivered'             => 'Delivered',
    ];

    public static $seaStatuses = [
        'loading'       => 'Loading',
        'arrived'       => 'Arrived',
        'customs'       => 'Customs',
        'khi_warehouse' => 'Karachi Warehouse',
        'last_mile'     => 'Last Mile',
        'payment_received' => 'Payment Received',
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

    public function index()
    {
        return view('orders.bulk-scan', [
            'airStatuses' => self::$airStatuses,
            'seaStatuses' => self::$seaStatuses,
        ]);
    }

    public function scan(Request $request)
    {
        $request->validate([
            'type'            => 'required|in:air,sea',
            'status'          => 'required|string',
            'tracking_number' => 'required|string',
        ]);

        $type   = $request->type;
        $status = $request->status;
        $code   = trim($request->tracking_number);
        $user   = auth()->user();

        $validStatuses = $type === 'air' ? self::$airStatuses : self::$seaStatuses;
        if (!isset($validStatuses[$status])) {
            return response()->json(['success' => false, 'error' => 'Invalid status for bulk scan. Statuses requiring extra details (e.g. Inbound weight, TCS tracking) must be updated individually from the order page.'], 422);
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
        if ($currentStatus === $status) {
            return response()->json(['success' => false, 'error' => "{$order->order_number} is already at this status", 'code' => $code], 409);
        }

        $updateData = [];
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

        DB::table('orders')->where('id', $order->id)->update($updateData);

        try {
            OrderHistory::create([
                'order_id'        => $order->id,
                'old_status'      => $currentStatus,
                'new_status'      => $status,
                'tracking_number' => $code,
                'notes'           => 'Bulk scan status update',
                'changed_by'      => $user->id,
            ]);
        } catch (\Throwable $e) {}

        return response()->json([
            'success'      => true,
            'code'         => $code,
            'order_number' => $order->order_number,
            'tracking'     => $order->speedaf_tracking_number,
            'customer'     => $order->customer?->name ?? '—',
            'old_status'   => $validStatuses[$currentStatus] ?? ($type === 'air' ? \App\Models\Order::make(['status'=>$currentStatus])->status_label : ucwords(str_replace('_',' ',$currentStatus))),
            'new_status'   => $validStatuses[$status],
        ]);
    }
}
