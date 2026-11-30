<?php
namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MobileController extends Controller
{
    public function officeBoyDashboard()
    {
        $user = auth()->user();

        $myExpenses = \App\Models\Expense::where('created_by', $user->id);

        $myAdvances = \App\Models\CashAdvance::where('employee_id', $user->id)->sum('amount');
        $mySpent    = (clone $myExpenses)->where('status','approved')->sum('amount');
        $myPending  = (clone $myExpenses)->where('status','pending')->sum('amount');
        $myBalance  = $myAdvances - $mySpent;

        $stats = [
            'advances'    => $myAdvances,
            'spent'       => $mySpent,
            'pending'     => $myPending,
            'balance'     => $myBalance,
            'today'       => (clone $myExpenses)->where('status','approved')->whereDate('expense_date', today())->sum('amount'),
            'this_month'  => (clone $myExpenses)->where('status','approved')->whereMonth('expense_date', now()->month)->whereYear('expense_date', now()->year)->sum('amount'),
        ];

        $recentExpenses = (clone $myExpenses)->latest('expense_date')->limit(10)->get();

        return view('mobile.officeboy', compact('stats', 'recentExpenses', 'user'));
    }

    public function dashboard()
    {
        if (auth()->user()->isOfficeBoy()) {
            return redirect()->route('mobile.officeboy');
        }

        $user = auth()->user();

        $base = Order::when($user->isSales(), fn($q) =>
            $q->where(fn($q2) => $q2->where('created_by',$user->id)->orWhere('assigned_to',$user->id))
        );
        $baseAir = (clone $base)->where('shipment_type','air');
        $baseSea = (clone $base)->where('shipment_type','sea');
        $baseInv = \App\Models\Invoice::when($user->isSales(), fn($q) => $q->where('created_by',$user->id));

        // Air stats
        $airStats = [
            'pending'   => (clone $baseAir)->where('status','pending')->count(),
            'inbound'   => (clone $baseAir)->where('status','shipment_inbound')->count(),
            'transit'   => (clone $baseAir)->whereIn('status',['clearance_in_process','delivery_to_airport','flight_departed','flight_arrived'])->count(),
            'customs'   => (clone $baseAir)->where('status','customs')->count(),
            'khi'       => (clone $baseAir)->where('status','khi_warehouse')->count(),
            'payment'   => (clone $baseAir)->where('status','payment_received')->count(),
            'tcs'       => (clone $baseAir)->where('status','departed_for_tcs')->count(),
            'delivered' => (clone $baseAir)->where('status','delivered')->count(),
            'total'     => (clone $baseAir)->count(),
            'active'    => (clone $baseAir)->whereNotIn('status',['pending','delivered','cancelled'])->count(),
        ];

        // Sea stats
        $seaStats = [
            'pending'      => (clone $baseSea)->where('sea_status','pending')->count(),
            'inbound'      => (clone $baseSea)->where('sea_status','inbound')->count(),
            'loading'      => (clone $baseSea)->where('sea_status','loading')->count(),
            'arrived'      => (clone $baseSea)->where('sea_status','arrived')->count(),
            'customs'      => (clone $baseSea)->where('sea_status','customs')->count(),
            'khi_warehouse'=> (clone $baseSea)->where('sea_status','khi_warehouse')->count(),
            'last_mile'    => (clone $baseSea)->where('sea_status','last_mile')->count(),
            'delivered'    => (clone $baseSea)->where('sea_status','delivered')->count(),
            'total'        => (clone $baseSea)->count(),
            'active'       => (clone $baseSea)->whereNotIn('sea_status',['pending','delivered'])->count(),
        ];

        // KPIs
        $kpi = [
            'total_orders'   => (clone $base)->count(),
            'active_orders'  => (clone $base)->whereNotIn('status',['delivered','cancelled','pending'])->count(),
            'total_invoiced' => (clone $baseInv)->sum('total_amount'),
            'outstanding'    => (clone $baseInv)->whereIn('status',['created','unpaid'])->sum('balance_due'),
            'collected'      => (clone $baseInv)->where('status','paid')->sum('total_amount'),
            'air_invoiced'   => \App\Models\Invoice::whereHas('order',fn($q)=>$q->where('shipment_type','air'))->sum('total_amount'),
            'sea_invoiced'   => \App\Models\Invoice::whereHas('order',fn($q)=>$q->where('shipment_type','sea'))->sum('total_amount'),
        ];

        $recentOrders = (clone $base)->with('customer')->latest()->limit(5)->get();

        return view('mobile.dashboard', compact('airStats','seaStats','kpi','recentOrders','user'));
    }

    /**
     * "My volume": orders / kg / CBM / revenue / profit for a period, status-wise and customer-wise.
     * Sales see only their own shipments; admins and sales managers see everyone and can drill into one person.
     */
    public function volume(Request $request)
    {
        $user = auth()->user();
        $seeAll = $user->canSeeAllSales();

        $periods = ['today' => 'Today', 'week' => 'This week', 'month' => 'This month', 'last_month' => 'Last month', 'all' => 'All time'];
        $p = array_key_exists($request->get('p'), $periods) ? $request->get('p') : 'month';
        [$from, $to] = match ($p) {
            'today'      => [now()->startOfDay(), now()->endOfDay()],
            'week'       => [now()->startOfWeek(), now()->endOfWeek()],
            'month'      => [now()->startOfMonth(), now()->endOfMonth()],
            'last_month' => [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()],
            default      => [null, null],
        };

        $staffId = $seeAll ? (int) $request->get('staff') : 0;

        $base = fn () => Order::query()
            ->whereIn('orders.shipment_type', ['air', 'sea'])
            ->where(fn ($q) => $q->whereNull('orders.status')->orWhere('orders.status', '!=', 'cancelled'))
            ->when(!$user->seesAllBranches(), fn ($q) => $q->where('orders.branch_id', $user->branch_id))
            ->when(!$seeAll, fn ($q) => $q->where(fn ($q2) => $q2->where('orders.created_by', $user->id)->orWhere('orders.assigned_to', $user->id)))
            ->when($staffId, fn ($q) => $q->where(fn ($q2) => $q2->where('orders.assigned_to', $staffId)->orWhere(fn ($q3) => $q3->whereNull('orders.assigned_to')->where('orders.created_by', $staffId))))
            ->when($from, fn ($q) => $q->whereRaw('COALESCE(orders.order_date, orders.created_at) >= ?', [$from->toDateTimeString()])
                                       ->whereRaw('COALESCE(orders.order_date, orders.created_at) <= ?', [$to->toDateTimeString()]));

        $sum = $base()->selectRaw('COUNT(*) c, COALESCE(SUM(total_weight_kg),0) kg, COALESCE(SUM(total_cbm),0) cbm, COALESCE(SUM(total_amount),0) rev, COALESCE(SUM(profit_amount),0) profit')->first();
        $byType = $base()->selectRaw('orders.shipment_type t, COUNT(*) c, COALESCE(SUM(orders.total_weight_kg),0) kg, COALESCE(SUM(orders.total_cbm),0) cbm, COALESCE(SUM(orders.total_amount),0) rev')
            ->groupBy('orders.shipment_type')->get()->keyBy('t');

        // status-wise buckets (air uses status, sea uses sea_status)
        $bucketOf = function (string $type, ?string $st): string {
            $st = $st ?: 'pending';
            return match (true) {
                $st === 'delivered' => 'Delivered',
                in_array($st, ['departed_for_tcs', 'last_mile'], true) => 'Last mile',
                in_array($st, ['khi_warehouse', 'payment_received'], true) => 'At Karachi WH',
                in_array($st, ['pending', 'shipment_inbound', 'inbound'], true) => 'Booked / China WH',
                default => 'In transit',
            };
        };
        $statusRows = [];
        foreach (['air' => 'status', 'sea' => 'sea_status'] as $type => $col) {
            foreach ($base()->where('orders.shipment_type', $type)->selectRaw("orders.$col s, COUNT(*) c")->groupBy("orders.$col")->get() as $r) {
                $b = $bucketOf($type, $r->s);
                $statusRows[$b] = ($statusRows[$b] ?? 0) + (int) $r->c;
            }
        }
        $order = ['Booked / China WH', 'In transit', 'At Karachi WH', 'Last mile', 'Delivered'];
        $byStatus = collect($order)->mapWithKeys(fn ($k) => [$k => $statusRows[$k] ?? 0])->all();

        $byCustomer = $base()->leftJoin('customers', 'customers.id', '=', 'orders.customer_id')
            ->selectRaw('customers.name cname, COUNT(*) c, COALESCE(SUM(orders.total_weight_kg),0) kg, COALESCE(SUM(orders.total_cbm),0) cbm, COALESCE(SUM(orders.total_amount),0) rev')
            ->groupBy('orders.customer_id', 'customers.name')->orderByDesc('rev')->limit(10)->get();

        // admins: one line per sales person
        $byStaff = collect();
        $staffList = collect();
        if ($seeAll) {
            $byStaff = $base()->leftJoin('users', 'users.id', '=', DB::raw('COALESCE(orders.assigned_to, orders.created_by)'))
                ->selectRaw('users.id uid, users.name uname, COUNT(*) c, COALESCE(SUM(orders.total_weight_kg),0) kg, COALESCE(SUM(orders.total_cbm),0) cbm, COALESCE(SUM(orders.total_amount),0) rev, COALESCE(SUM(orders.profit_amount),0) profit')
                ->groupBy('users.id', 'users.name')->orderByDesc('rev')->get();
            $staffList = User::where('status', 'active')->orderBy('name')->get(['id', 'name']);
        }

        return view('mobile.volume', compact('user', 'seeAll', 'periods', 'p', 'sum', 'byType', 'byStatus', 'byCustomer', 'byStaff', 'staffList', 'staffId'));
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
