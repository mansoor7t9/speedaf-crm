<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;

class ContainerController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        Order::ensureContainerDispatchColumns();

        $containerNumbers = Order::where('shipment_type', 'sea')
            ->whereNotNull('container_number')
            ->where('container_number', '!=', '')
            ->when($user->isSales(), fn($q) =>
                $q->where(fn($q2) => $q2->where('assigned_to', $user->id)->orWhere('created_by', $user->id))
            )
            ->orderBy('container_number')->distinct()->pluck('container_number');

        $vesselNames = Order::where('shipment_type', 'sea')
            ->whereNotNull('vessel_name')
            ->where('vessel_name', '!=', '')
            ->when($user->isSales(), fn($q) =>
                $q->where(fn($q2) => $q2->where('assigned_to', $user->id)->orWhere('created_by', $user->id))
            )
            ->orderBy('vessel_name')->distinct()->pluck('vessel_name');

        $orders = collect();
        $totals = ['count' => 0, 'weight' => 0, 'cbm' => 0, 'amount' => 0];
        $containerMeta = null;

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
                ];
            }
        }

        $seaLabels = ['pending'=>'Pickup','booking_confirmed'=>'Booked','inbound'=>'Inbound','loading'=>'Departed','customs'=>'PK Customs','khi_warehouse'=>'KHI WH','last_mile'=>'Last Mile','delivered'=>'Delivered'];
        $seaColors = ['pending'=>'#94a3b8','booking_confirmed'=>'#0ea5e9','inbound'=>'#ff8300','loading'=>'#6366f1','arrived'=>'#10b981','customs'=>'#f59e0b','khi_warehouse'=>'#10b981','last_mile'=>'#8b5cf6','delivered'=>'#059669'];

        return view('containers.index', compact('orders', 'totals', 'containerNumbers', 'vesselNames', 'containerMeta', 'seaLabels', 'seaColors'));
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
}
