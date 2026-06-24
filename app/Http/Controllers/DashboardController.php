<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Inquiry;
use App\Models\Order;
use App\Models\Invoice;
use App\Models\Shipment;
use App\Models\User;
use App\Models\CrmTicket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $user    = auth()->user();
        $isAdmin = $user->isAdmin();

        // ── OPERATIONS STATS ──────────────────────────────
        $opsStats = [
            'total_orders'      => Order::when(!$isAdmin, fn($q) => $q->where(fn($q2) => $q2->where('created_by',$user->id)->orWhere('assigned_to',$user->id)))->count(),
            'pending'           => Order::when(!$isAdmin, fn($q) => $q->where(fn($q2) => $q2->where('created_by',$user->id)->orWhere('assigned_to',$user->id)))->where('status','pending')->count(),
            'china_warehouse'   => Order::when(!$isAdmin, fn($q) => $q->where(fn($q2) => $q2->where('created_by',$user->id)->orWhere('assigned_to',$user->id)))->where('status','china_warehouse')->count(),
            'in_transit'        => Order::when(!$isAdmin, fn($q) => $q->where(fn($q2) => $q2->where('created_by',$user->id)->orWhere('assigned_to',$user->id)))->whereIn('status',['tracking_generated','in_transit'])->count(),
            'customs'           => Order::when(!$isAdmin, fn($q) => $q->where(fn($q2) => $q2->where('created_by',$user->id)->orWhere('assigned_to',$user->id)))->where('status','customs_clearance')->count(),
            'karachi_warehouse' => Order::when(!$isAdmin, fn($q) => $q->where(fn($q2) => $q2->where('created_by',$user->id)->orWhere('assigned_to',$user->id)))->where('status','karachi_warehouse')->count(),
            'last_mile'         => Order::when(!$isAdmin, fn($q) => $q->where(fn($q2) => $q2->where('created_by',$user->id)->orWhere('assigned_to',$user->id)))->where('status','last_mile_delivery')->count(),
            'delivered'         => Order::when(!$isAdmin, fn($q) => $q->where(fn($q2) => $q2->where('created_by',$user->id)->orWhere('assigned_to',$user->id)))->where('status','delivered')->count(),
        ];

        // Recent orders needing attention
        $urgentOrders = Order::with('customer')
            ->when(!$isAdmin, fn($q) => $q->where(fn($q2) => $q2->where('created_by',$user->id)->orWhere('assigned_to',$user->id)))
            ->whereIn('status', ['karachi_warehouse', 'last_mile_delivery'])
            ->where('payment_received', 0)
            ->latest()->limit(5)->get();

        // ── CRM / INQUIRY STATS ───────────────────────────
        $crmStats = [
            'new_leads'     => 0,
            'in_pipeline'   => 0,
            'lost'          => 0,
            'confirmed'     => 0,
            'total_customers'=> Customer::when(!$isAdmin, fn($q) => $q->where('created_by',$user->id))->count(),
        ];

        // Try inquiries if table exists
        try {
            $crmStats['new_leads']   = Inquiry::when(!$isAdmin, fn($q) => $q->where('assigned_to',$user->id))->where('status','new')->count();
            $crmStats['in_pipeline'] = Inquiry::when(!$isAdmin, fn($q) => $q->where('assigned_to',$user->id))->whereIn('status',['contacted','quoted','negotiating'])->count();
            $crmStats['lost']        = Inquiry::when(!$isAdmin, fn($q) => $q->where('assigned_to',$user->id))->where('status','lost')->count();
            $crmStats['confirmed']   = Inquiry::when(!$isAdmin, fn($q) => $q->where('assigned_to',$user->id))->where('status','confirmed')->count();
        } catch(\Exception $e) {}

        // ── REVENUE STATS ─────────────────────────────────
        $revenueStats = [
            'total_invoiced'  => Invoice::when(!$isAdmin, fn($q) => $q->where('created_by',$user->id))->sum('total_amount'),
            'total_paid'      => Invoice::when(!$isAdmin, fn($q) => $q->where('created_by',$user->id))->where('status','paid')->sum('total_amount'),
            'outstanding'     => Invoice::when(!$isAdmin, fn($q) => $q->where('created_by',$user->id))->whereIn('status',['sent','partial','overdue'])->sum('balance_due'),
            'this_month'      => Order::when(!$isAdmin, fn($q) => $q->where(fn($q2) => $q2->where('created_by',$user->id)->orWhere('assigned_to',$user->id)))->whereMonth('created_at', now()->month)->sum('total_amount'),
        ];

        // ── LEADERBOARD (Admin only) ───────────────────────
        $leaderboard = [];
        if ($isAdmin) {
            $leaderboard = User::where('status','active')
                ->where('role', '!=', 'super_admin')
                ->withCount([
                    'createdOrders as total_orders',
                    'createdOrders as delivered_orders' => fn($q) => $q->where('status','delivered'),
                    'createdOrders as this_month_orders' => fn($q) => $q->whereMonth('created_at', now()->month),
                ])
                ->withSum('createdOrders as total_revenue', 'total_amount')
                ->withSum(['createdOrders as month_revenue' => fn($q) => $q->whereMonth('created_at', now()->month)], 'total_amount')
                ->orderByDesc('total_revenue')
                ->limit(10)
                ->get();
        }

        // ── TODAY FOLLOW UPS ──────────────────────────────
        $todayFollowUps = collect();
        try {
            $todayFollowUps = Inquiry::with('customer')
                ->when(!$isAdmin, fn($q) => $q->where('assigned_to',$user->id))
                ->whereDate('follow_up_date', today())
                ->whereNotIn('status',['confirmed','lost'])
                ->limit(8)->get();
        } catch(\Exception $e) {}

        // ── RECENT ORDERS ─────────────────────────────────
        $recentOrders = Order::with('customer')
            ->when(!$isAdmin, fn($q) => $q->where(fn($q2) => $q2->where('created_by',$user->id)->orWhere('assigned_to',$user->id)))
            ->latest()->limit(6)->get();

        // ── CRM TICKETS ───────────────────────────────────
        $openTickets = 0;
        try {
            $openTickets = CrmTicket::when(!$isAdmin, fn($q) => $q->where('created_by',$user->id))
                ->whereIn('status',['open','in_progress'])->count();
        } catch(\Exception $e) {}

        return view('dashboard.index', compact(
            'opsStats', 'crmStats', 'revenueStats',
            'leaderboard', 'todayFollowUps', 'recentOrders',
            'urgentOrders', 'openTickets', 'isAdmin'
        ));
    }
}
