<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Inquiry;
use App\Models\Order;
use App\Models\Invoice;
use App\Models\User;
use App\Models\CrmTicket;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user    = auth()->user();
        $isAdmin = $user->isAdmin() || $user->isFinance() || $user->isOperationsRole();

        // ── Date Range ─────────────────────────────────
        $dateFrom = $request->get('date_from', now()->startOfMonth()->format('Y-m-d'));
        $dateTo   = $request->get('date_to',   now()->format('Y-m-d'));
        $isAllTime = $request->get('range') === 'all';

        if ($isAllTime) {
            $dateFrom = null;
            $dateTo   = null;
        }

        // Helper closure for date filter
        $dateFilter = function($q) use ($dateFrom, $dateTo) {
            if ($dateFrom) $q->whereDate('created_at', '>=', $dateFrom);
            if ($dateTo)   $q->whereDate('created_at', '<=', $dateTo);
        };

        // User filter
        $userFilter = function($q) use ($user, $isAdmin) {
            if (!$isAdmin) {
                $q->where(fn($q2) => $q2->where('created_by',$user->id)->orWhere('assigned_to',$user->id));
            }
        };

        // ── OPERATIONS STATS ──────────────────────────
        $branchFilter = fn($q) => $q->where('branch_id', $user->branch_id);

        $baseOrders    = Order::when(!$user->seesAllBranches(), $branchFilter)->when(!$isAdmin, $userFilter);
        $baseAirOrders = Order::where('shipment_type','air')->when(!$user->seesAllBranches(), $branchFilter)->when(!$isAdmin, $userFilter);
        $baseSeaOrders = Order::where('shipment_type','sea')->when(!$user->seesAllBranches(), $branchFilter)->when(!$isAdmin, $userFilter);

        $opsStats = [
            'total_orders'    => (clone $baseOrders)->when($dateFrom, $dateFilter)->count(),
            'pending'         => (clone $baseAirOrders)->where('status','pending')->count(),
            'shipment_inbound'=> (clone $baseAirOrders)->where('status','shipment_inbound')->count(),
            'flight_departed' => (clone $baseAirOrders)->whereIn('status',['clearance_in_process','delivery_to_airport','flight_departed'])->count(),
            'customs'         => (clone $baseAirOrders)->where('status','customs')->count(),
            'khi_warehouse'   => (clone $baseAirOrders)->where('status','khi_warehouse')->count(),
            'payments'        => (clone $baseAirOrders)->where('status','payment_received')->count(),
            'last_mile'       => (clone $baseAirOrders)->where('status','departed_for_tcs')->count(),
            'delivered'       => (clone $baseAirOrders)->where('status','delivered')->when($dateFrom, $dateFilter)->count(),
        ];

        // Air KPIs
        $airStats = [
            'total'       => (clone $baseAirOrders)->when($dateFrom, $dateFilter)->count(),
            'active'      => (clone $baseAirOrders)->whereNotIn('status',['pending','delivered','cancelled'])->count(),
            'invoiced'    => \App\Models\Invoice::whereHas('order', fn($q)=>$q->where('shipment_type','air'))->sum('total_amount'),
            'outstanding' => \App\Models\Invoice::whereHas('order', fn($q)=>$q->where('shipment_type','air'))->whereIn('status',['created','unpaid'])->sum('balance_due'),
            'profit'      => (clone $baseAirOrders)->sum('profit_amount'),
        ];

        // Sea pipeline stats
        $seaStats = [
            'pending'         => (clone $baseSeaOrders)->where('sea_status','pending')->count(),
            'inbound'         => (clone $baseSeaOrders)->where('sea_status','inbound')->count(),
            'loading'         => (clone $baseSeaOrders)->where('sea_status','loading')->count(),
            'arrived'         => (clone $baseSeaOrders)->where('sea_status','arrived')->count(),
            'customs'         => (clone $baseSeaOrders)->where('sea_status','customs')->count(),
            'khi_warehouse'   => (clone $baseSeaOrders)->where('sea_status','khi_warehouse')->count(),
            'last_mile'       => (clone $baseSeaOrders)->where('sea_status','last_mile')->count(),
            'delivered'       => (clone $baseSeaOrders)->where('sea_status','delivered')->count(),
        ];

        // Sea KPIs
        $seaKpis = [
            'total'       => (clone $baseSeaOrders)->when($dateFrom, $dateFilter)->count(),
            'active'      => (clone $baseSeaOrders)->whereNotIn('sea_status',['pending','delivered'])->count(),
            'invoiced'    => \App\Models\Invoice::whereHas('order', fn($q)=>$q->where('shipment_type','sea'))->sum('total_amount'),
            'outstanding' => \App\Models\Invoice::whereHas('order', fn($q)=>$q->where('shipment_type','sea'))->whereIn('status',['created','unpaid'])->sum('balance_due'),
            'profit'      => (clone $baseSeaOrders)->sum('profit_amount'),
        ];

        // Urgent orders
        $urgentOrders = Order::with('customer')
            ->when(!$user->seesAllBranches(), $branchFilter)
            ->when(!$isAdmin, $userFilter)
            ->whereIn('status', ['khi_warehouse','departed_for_tcs'])
            ->where('payment_received', 0)
            ->latest()->limit(5)->get();

        // ── CRM STATS ─────────────────────────────────
        $crmStats = [
            'new_leads'       => 0,
            'in_pipeline'     => 0,
            'lost'            => 0,
            'confirmed'       => 0,
            'total_customers' => Customer::when(!$isAdmin, fn($q) => $q->where('created_by',$user->id))
                                         ->when($dateFrom, $dateFilter)->count(),
        ];

        try {
            $baseInq = Inquiry::when(!$isAdmin, fn($q) => $q->where('assigned_to',$user->id));
            $crmStats['new_leads']   = (clone $baseInq)->where('status','new')->when($dateFrom, $dateFilter)->count();
            $crmStats['in_pipeline'] = (clone $baseInq)->whereIn('status',['contacted','quoted','negotiating'])->when($dateFrom, $dateFilter)->count();
            $crmStats['lost']        = (clone $baseInq)->where('status','lost')->when($dateFrom, $dateFilter)->count();
            $crmStats['confirmed']   = (clone $baseInq)->where('status','confirmed')->when($dateFrom, $dateFilter)->count();
        } catch(\Exception $e) {}

        // ── REVENUE STATS ─────────────────────────────
        $baseInvoice = Invoice::when(!$isAdmin, fn($q) => $q->where('created_by',$user->id));
        $revenueStats = [
            'total_invoiced' => (clone $baseInvoice)->when($dateFrom, $dateFilter)->sum('total_amount'),
            'total_paid'     => (clone $baseInvoice)->where('status','paid')->when($dateFrom, $dateFilter)->sum('total_amount'),
            'outstanding'    => (clone $baseInvoice)->whereIn('status',['sent','partial','overdue'])->sum('balance_due'),
            'period_orders'  => (clone $baseOrders)->when($dateFrom, $dateFilter)->sum('total_amount'),
        ];

        // ── LEADERBOARD ───────────────────────────────
        $leaderboard = [];
        if ($isAdmin || $user->isFinance()) {
            $leaderboard = User::where('status','active')
                ->whereNotIn('role',['super_admin'])
                ->when(!$user->seesAllBranches(), fn($q) => $q->where('branch_id', $user->branch_id))
                ->get()
                ->map(function($emp) use ($dateFrom, $dateTo) {
                    // Count orders where assigned_to OR created_by = emp id
                    $base = \App\Models\Order::where(function($q) use ($emp) {
                        $q->where('assigned_to', $emp->id)
                          ->orWhere('created_by', $emp->id);
                    });
                    $period = \App\Models\Order::where(function($q) use ($emp) {
                        $q->where('assigned_to', $emp->id)
                          ->orWhere('created_by', $emp->id);
                    });
                    if ($dateFrom) $period->whereDate('created_at','>=',$dateFrom);
                    if ($dateTo)   $period->whereDate('created_at','<=',$dateTo);

                    $emp->total_orders     = (clone $base)->count();
                    $emp->period_orders    = (clone $period)->count();
                    $emp->delivered_orders = (clone $base)->where('status','delivered')->count();
                    $emp->total_revenue    = (clone $base)->sum('total_amount');
                    $emp->period_revenue   = (clone $period)->sum('total_amount');
                    return $emp;
                })
                ->sortByDesc('period_revenue')
                ->take(10)
                ->values();
        }

        // ── TODAY FOLLOW UPS ──────────────────────────
        $todayFollowUps = collect();
        try {
            $todayFollowUps = Inquiry::with('customer')
                ->when(!$isAdmin, fn($q) => $q->where('assigned_to',$user->id))
                ->whereDate('follow_up_date', today())
                ->whereNotIn('status',['confirmed','lost'])
                ->limit(8)->get();
        } catch(\Exception $e) {}

        // ── RECENT ORDERS ─────────────────────────────
        $recentOrders = Order::with('customer')
            ->when(!$user->seesAllBranches(), $branchFilter)
            ->when(!$isAdmin, $userFilter)
            ->when($dateFrom, $dateFilter)
            ->latest()->limit(8)->get();

        // ── OPEN TICKETS ──────────────────────────────
        $openTickets = 0;
        try {
            $openTickets = CrmTicket::when(!$isAdmin, fn($q) => $q->where('created_by',$user->id))
                ->whereIn('status',['open','in_progress'])->count();
        } catch(\Exception $e) {}

        // ── DATE LABEL ────────────────────────────────
        if ($isAllTime) {
            $dateLabel = 'All Time';
        } elseif ($dateFrom === now()->startOfMonth()->format('Y-m-d') && $dateTo === now()->format('Y-m-d')) {
            $dateLabel = 'This Month (' . now()->format('F Y') . ')';
        } else {
            $dateLabel = date('d M', strtotime($dateFrom)) . ' — ' . date('d M Y', strtotime($dateTo));
        }

        return view('dashboard.index', compact(
            'opsStats','crmStats','revenueStats','airStats','seaStats','seaKpis',
            'leaderboard','todayFollowUps','recentOrders',
            'urgentOrders','openTickets','isAdmin',
            'dateFrom','dateTo','dateLabel','isAllTime'
        ));
    }
}
