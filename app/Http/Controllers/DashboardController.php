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
        $baseOrders = Order::when(!$isAdmin, $userFilter);

        $opsStats = [
            'total_orders'      => (clone $baseOrders)->when($dateFrom, $dateFilter)->count(),
            'pending'           => (clone $baseOrders)->where('status','pending')->when($dateFrom, $dateFilter)->count(),
            'shipment_inbound'   => (clone $baseOrders)->where('status','shipment_inbound')->count(),
            'flight_departed'        => (clone $baseOrders)->whereIn('status',['clearance_in_process','delivery_to_airport','flight_departed'])->count(),
            'customs'           => (clone $baseOrders)->where('status','customs')->count(),
            'khi_warehouse' => (clone $baseOrders)->where('status','khi_warehouse')->count(),
            'payments'          => (clone $baseOrders)->where('status','payment_received')->count(),
            'last_mile'         => (clone $baseOrders)->where('status','departed_for_tcs')->count(),
            'delivered'         => (clone $baseOrders)->where('status','delivered')->when($dateFrom, $dateFilter)->count(),
        ];

        // Urgent orders
        $urgentOrders = Order::with('customer')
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
                ->withCount([
                    'createdOrders as total_orders',
                    'createdOrders as period_orders' => function($q) use ($dateFrom, $dateTo) {
                        if ($dateFrom) $q->whereDate('created_at','>=',$dateFrom);
                        if ($dateTo)   $q->whereDate('created_at','<=',$dateTo);
                    },
                    'createdOrders as delivered_orders' => fn($q) => $q->where('status','delivered'),
                ])
                ->withSum('createdOrders as total_revenue', 'total_amount')
                ->withSum(['createdOrders as period_revenue' => function($q) use ($dateFrom, $dateTo) {
                    if ($dateFrom) $q->whereDate('created_at','>=',$dateFrom);
                    if ($dateTo)   $q->whereDate('created_at','<=',$dateTo);
                }], 'total_amount')
                ->orderByDesc('period_revenue')
                ->limit(10)->get();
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
            'opsStats','crmStats','revenueStats',
            'leaderboard','todayFollowUps','recentOrders',
            'urgentOrders','openTickets','isAdmin',
            'dateFrom','dateTo','dateLabel','isAllTime'
        ));
    }
}
