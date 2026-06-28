<?php
namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\Request;

class MobileController extends Controller
{
    public function dashboard()
    {
        $user = auth()->user();

        $baseOrders = Order::when($user->isSales(), fn($q) =>
            $q->where(fn($q2) => $q2->where('created_by',$user->id)->orWhere('assigned_to',$user->id))
        );

        $baseInvoices = \App\Models\Invoice::when($user->isSales(), fn($q) =>
            $q->where('created_by',$user->id)
        );

        $stats = [
            'total'    => (clone $baseOrders)->count(),
            'pending'  => (clone $baseOrders)->where('status','pending')->count(),
            'inbound'  => (clone $baseOrders)->where('status','shipment_inbound')->count(),
            'transit'  => (clone $baseOrders)->whereIn('status',['clearance_in_process','delivery_to_airport','flight_departed'])->count(),
            'customs'  => (clone $baseOrders)->where('status','customs')->count(),
            'khi'      => (clone $baseOrders)->where('status','khi_warehouse')->count(),
            'payment'  => (clone $baseOrders)->where('status','payment_received')->count(),
            'tcs'      => (clone $baseOrders)->where('status','departed_for_tcs')->count(),
            'delivered'=> (clone $baseOrders)->where('status','delivered')->count(),
        ];

        // KPI stats
        $kpi = [
            'total_orders'    => (clone $baseOrders)->count(),
            'total_invoiced'  => (clone $baseInvoices)->sum('total_amount'),
            'outstanding'     => (clone $baseInvoices)->whereIn('status',['created','unpaid'])->sum('balance_due'),
            'collected'       => (clone $baseInvoices)->where('status','paid')->sum('total_amount'),
            'active_orders'   => (clone $baseOrders)->whereNotIn('status',['delivered','cancelled','pending'])->count(),
        ];

        $recentOrders = (clone $baseOrders)
            ->with('customer')
            ->latest()->limit(5)->get();

        return view('mobile.dashboard', compact('stats', 'recentOrders', 'user', 'kpi'));
    }

    public function newOrder()
    {
        $user      = auth()->user();
        $customers = Customer::where('status','active')
            ->when($user->isSales(), fn($q) => $q->where('created_by',$user->id))
            ->get();
        $employees = User::where('status','active')->get();
        return view('mobile.new_order', compact('customers','employees','user'));
    }

    public function orders(Request $request)
    {
        $user  = auth()->user();
        $query = \App\Models\Order::with(['customer','items'])
            ->when($user->isSales(), fn($q) =>
                $q->where(fn($q2) => $q2->where('created_by',$user->id)->orWhere('assigned_to',$user->id))
            );

        if ($s = $request->get('search')) {
            $query->where(fn($q) =>
                $q->where('order_number','LIKE',"%$s%")
                  ->orWhereHas('customer', fn($q2) => $q2->where('name','LIKE',"%$s%"))
                  ->orWhere('speedaf_tracking_number','LIKE',"%$s%")
            );
        }
        if ($f = $request->get('status')) $query->where('status',$f);

        $orders = $query->latest()->paginate(10);

        $stats = [
            'total'           => (clone $query->getQuery())->count(),
            'pending'         => \App\Models\Order::when($user->isSales(), fn($q) => $q->where(fn($q2) => $q2->where('created_by',$user->id)->orWhere('assigned_to',$user->id)))->where('status','pending')->count(),
            'shipment_inbound'=> \App\Models\Order::when($user->isSales(), fn($q) => $q->where(fn($q2) => $q2->where('created_by',$user->id)->orWhere('assigned_to',$user->id)))->where('status','shipment_inbound')->count(),
            'khi_warehouse'   => \App\Models\Order::when($user->isSales(), fn($q) => $q->where(fn($q2) => $q2->where('created_by',$user->id)->orWhere('assigned_to',$user->id)))->where('status','khi_warehouse')->count(),
            'delivered'       => \App\Models\Order::when($user->isSales(), fn($q) => $q->where(fn($q2) => $q2->where('created_by',$user->id)->orWhere('assigned_to',$user->id)))->where('status','delivered')->count(),
        ];

        return view('mobile.orders', compact('orders','stats'));
    }

    public function track(Request $request)
    {
        $q     = trim($request->get('q',''));
        $order = null;

        if ($q) {
            $order = Order::with(['customer','items','history'])
                ->where(fn($query) =>
                    $query->where('order_number','LIKE',"%$q%")
                          ->orWhere('speedaf_tracking_number','LIKE',"%$q%")
                          ->orWhere('tcs_tracking_number','LIKE',"%$q%")
                )
                ->when(auth()->user()->isSales(), fn($q2) =>
                    $q2->where(fn($q3) => $q3->where('created_by',auth()->id())->orWhere('assigned_to',auth()->id()))
                )
                ->first();

            if (!$order) {
                $item = \App\Models\OrderItem::where('china_tracking_number','LIKE',"%$q%")
                    ->orWhere('speedaf_tracking_number','LIKE',"%$q%")
                    ->first();
                if ($item) {
                    $order = Order::with(['customer','items','history'])->find($item->order_id);
                }
            }
        }

        return view('mobile.track', compact('order','q'));
    }
}
