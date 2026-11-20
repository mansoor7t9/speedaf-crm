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

        // Scoped query factories for every widget below. Many charts/KPIs used to query the
        // whole company (Invoice::..., Order::..., Customer::...) so a branch user or a sales
        // executive saw HQ-wide revenue, top customers and trends.
        $scopeO = fn() => Order::query()->when(!$user->seesAllBranches(), $branchFilter)->when(!$isAdmin, $userFilter);
        $scopeI = fn() => Invoice::query()->when(!$user->seesAllBranches(), $branchFilter)->when(!$isAdmin, fn($q) => $q->where('created_by', $user->id));
        $scopeC = fn() => Customer::query()->when(!$user->seesAllBranches(), $branchFilter)->when(!$isAdmin, fn($q) => $q->where('created_by', $user->id));
        $scopeInq = fn() => Inquiry::query()->when(!$isAdmin, fn($q) => $q->where('assigned_to', $user->id));
        // 'unpaid' was never a real status; order-generated invoices start as 'created'.
        $unpaidStatuses = ['created', 'draft', 'sent', 'partial', 'overdue'];

        $opsStats = [
            'total_orders'    => (clone $baseOrders)->when($dateFrom, $dateFilter)->count(),
            'pending'         => (clone $baseAirOrders)->where('status','pending')->count(),
            'shipment_inbound'=> (clone $baseAirOrders)->where('status','shipment_inbound')->count(),
            'flight_departed' => (clone $baseAirOrders)->whereIn('status',['clearance_in_process','delivery_to_airport','flight_departed','flight_arrived'])->count(),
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
            // Revenue comes straight from the orders themselves (orders.total_amount),
            // not from invoices — invoices are now created manually/selectively per
            // order, so summing invoices would undercount real air revenue.
            'invoiced'    => (clone $baseAirOrders)->sum('total_amount'),
            'outstanding' => $scopeI()->whereHas('order', fn($q)=>$q->where('shipment_type','air'))->whereIn('status',$unpaidStatuses)->sum('balance_due'),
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
            // Same reasoning as air above — real order revenue, not invoice revenue.
            'invoiced'    => (clone $baseSeaOrders)->sum('total_amount'),
            'outstanding' => $scopeI()->whereHas('order', fn($q)=>$q->where('shipment_type','sea'))->whereIn('status',$unpaidStatuses)->sum('balance_due'),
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
            'total_customers' => $scopeC()->when($dateFrom, $dateFilter)->count(),
        ];

        try {
            $baseInq = Inquiry::when(!$isAdmin, fn($q) => $q->where('assigned_to',$user->id));
            $crmStats['new_leads']   = (clone $baseInq)->where('status','new')->when($dateFrom, $dateFilter)->count();
            $crmStats['in_pipeline'] = (clone $baseInq)->whereIn('status',['contacted','quoted','negotiating'])->when($dateFrom, $dateFilter)->count();
            $crmStats['lost']        = (clone $baseInq)->where('status','lost')->when($dateFrom, $dateFilter)->count();
            $crmStats['confirmed']   = (clone $baseInq)->where('status','confirmed')->when($dateFrom, $dateFilter)->count();
        } catch(\Exception $e) {}

        // ── REVENUE STATS ─────────────────────────────
        $baseInvoice = $scopeI();
        $revenueStats = [
            'total_invoiced' => (clone $baseInvoice)->when($dateFrom, $dateFilter)->sum('total_amount'),
            'total_paid'     => (clone $baseInvoice)->where('status','paid')->when($dateFrom, $dateFilter)->sum('total_amount'),
            'outstanding'    => (clone $baseInvoice)->whereIn('status',$unpaidStatuses)->sum('balance_due'),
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

        // ── DASHBOARD V2 (mockup) DATA ────────────────
        // Monthly revenue: this year vs last year
        $monthlyThisYear = array_fill(1, 12, 0); $monthlyLastYear = array_fill(1, 12, 0);
        try {
            $rows = $scopeI()->selectRaw('MONTH(invoice_date) as m, YEAR(invoice_date) as y, SUM(total_amount) as t')
                ->whereYear('invoice_date', '>=', now()->year - 1)
                ->groupBy('y','m')->get();
            foreach ($rows as $r) {
                if ((int)$r->y === (int)now()->year) $monthlyThisYear[(int)$r->m] = (float)$r->t;
                elseif ((int)$r->y === (int)now()->year - 1) $monthlyLastYear[(int)$r->m] = (float)$r->t;
            }
        } catch (\Throwable $e) {}

        // Daily revenue for selected range (default: this month)
        $revDaily = [];
        try {
            $rFrom = $dateFrom ?: now()->subDays(29)->format('Y-m-d');
            $rTo   = $dateTo   ?: now()->format('Y-m-d');
            $daily = $scopeI()->selectRaw('DATE(invoice_date) as d, SUM(total_amount) as t')
                ->whereDate('invoice_date','>=',$rFrom)->whereDate('invoice_date','<=',$rTo)
                ->groupBy('d')->orderBy('d')->pluck('t','d');
            $cur = \Carbon\Carbon::parse($rFrom); $end = \Carbon\Carbon::parse($rTo);
            while ($cur <= $end) {
                $revDaily[$cur->format('d M')] = (float)($daily[$cur->format('Y-m-d')] ?? 0);
                $cur->addDay();
            }
        } catch (\Throwable $e) {}

        // Shipments status donut
        $delayedCount = 0;
        try {
            $delayedCount = $scopeO()->whereIn('status',['pending','shipment_inbound','clearance_in_process','delivery_to_airport','flight_departed','flight_arrived','customs','khi_warehouse','payment_received','departed_for_tcs'])
                ->when(!$user->seesAllBranches(), $branchFilter)
                ->where('updated_at','<',now()->subDays(2))->count();
        } catch (\Throwable $e) {}
        $shipStatus = [
            'delivered' => ($opsStats['delivered'] ?? 0) + ($seaStats['delivered'] ?? 0),
            'transit'   => max(0, ($airStats['active'] ?? 0) + ($seaKpis['active'] ?? 0) - $delayedCount),
            'pending'   => ($opsStats['pending'] ?? 0) + ($seaStats['pending'] ?? 0),
            'delayed'   => $delayedCount,
        ];

        // Top customers by invoiced amount
        $topCustomers = collect();
        try {
            $topCustomers = $scopeI()->selectRaw('customer_id, SUM(total_amount) as total')
                ->whereNotNull('customer_id')
                ->groupBy('customer_id')->orderByDesc('total')
                ->with('customer')->limit(5)->get();
        } catch (\Throwable $e) {}

        // Sales pipeline funnel
        $funnel = ['inquiries'=>0,'quotations'=>0,'negotiations'=>0,'won'=>0];
        try {
            $funnel['inquiries']    = $scopeInq()->count();
            $funnel['quotations']   = \App\Models\Quotation::when(!$isAdmin, fn($q) => $q->where('created_by', $user->id))->count();
            $funnel['negotiations'] = $scopeInq()->where('status','negotiating')->count();
            $funnel['won']          = $scopeInq()->where('status','confirmed')->count();
        } catch (\Throwable $e) {}
        $conversionRate = $funnel['inquiries'] > 0 ? round($funnel['won'] / $funnel['inquiries'] * 100, 1) : 0;

        // Recent activities
        $recentActivities = collect();
        try {
            // Activity feed = other staff's actions; admins only, and branch admins only see
            // their own branch's people.
            if ($user->isAdmin()) {
                $recentActivities = \App\Models\AuditLog::when(!$user->seesAllBranches(), fn($q) =>
                        $q->whereIn('user_id', User::where('branch_id', $user->branch_id)->pluck('id')))
                    ->latest()->limit(6)->get();
            }
        } catch (\Throwable $e) {}

        // ── KPI TRENDS (this month vs last month) ─────
        $tmS = now()->startOfMonth(); $tmE = now()->endOfDay();
        $lmS = now()->subMonthNoOverflow()->startOfMonth(); $lmE = now()->subMonthNoOverflow()->endOfMonth();
        $pct = function($cur, $prev) {
            if ($prev == 0) return $cur > 0 ? 100.0 : 0.0;
            return round(($cur - $prev) / abs($prev) * 100, 1);
        };
        $trends = ['revenue'=>0,'shipments'=>0,'customers'=>0,'outstanding'=>0,'pending'=>0,'profit'=>0];
        try {
            $trends['revenue']     = $pct($scopeI()->whereBetween('invoice_date', [$tmS,$tmE])->sum('total_amount'),
                                          $scopeI()->whereBetween('invoice_date', [$lmS,$lmE])->sum('total_amount'));
            $trends['shipments']   = $pct($scopeO()->whereBetween('created_at', [$tmS,$tmE])->count(),
                                          $scopeO()->whereBetween('created_at', [$lmS,$lmE])->count());
            $trends['customers']   = $pct($scopeC()->whereBetween('created_at', [$tmS,$tmE])->count(),
                                          $scopeC()->whereBetween('created_at', [$lmS,$lmE])->count());
            $trends['outstanding'] = $pct($scopeI()->whereBetween('invoice_date', [$tmS,$tmE])->sum('balance_due'),
                                          $scopeI()->whereBetween('invoice_date', [$lmS,$lmE])->sum('balance_due'));
            $trends['pending']     = $pct($scopeO()->whereBetween('created_at', [$tmS,$tmE])->whereIn('status',['pending'])->count(),
                                          $scopeO()->whereBetween('created_at', [$lmS,$lmE])->whereIn('status',['pending'])->count());
            $trends['profit']      = $pct($scopeO()->whereBetween('created_at', [$tmS,$tmE])->sum('profit_amount'),
                                          $scopeO()->whereBetween('created_at', [$lmS,$lmE])->sum('profit_amount'));
        } catch (\Throwable $e) {}

        // ── SPARKLINES (last 14 days) ─────────────────
        $sparks = ['revenue'=>[], 'shipments'=>[], 'customers'=>[], 'outstanding'=>[], 'pending'=>[], 'profit'=>[]];
        try {
            $sFrom = now()->subDays(13)->startOfDay();
            $mkSeries = function($rows) {
                $out = [];
                for ($i = 13; $i >= 0; $i--) {
                    $k = now()->subDays($i)->format('Y-m-d');
                    $out[] = (float)($rows[$k] ?? 0);
                }
                return $out;
            };
            $sparks['revenue']     = $mkSeries($scopeI()->selectRaw('DATE(invoice_date) d, SUM(total_amount) t')->where('invoice_date','>=',$sFrom)->groupBy('d')->pluck('t','d'));
            $sparks['shipments']   = $mkSeries($scopeO()->selectRaw('DATE(created_at) d, COUNT(*) t')->where('created_at','>=',$sFrom)->groupBy('d')->pluck('t','d'));
            $sparks['customers']   = $mkSeries($scopeC()->selectRaw('DATE(created_at) d, COUNT(*) t')->where('created_at','>=',$sFrom)->groupBy('d')->pluck('t','d'));
            $sparks['outstanding'] = $mkSeries($scopeI()->selectRaw('DATE(invoice_date) d, SUM(balance_due) t')->where('invoice_date','>=',$sFrom)->groupBy('d')->pluck('t','d'));
            $sparks['pending']     = $mkSeries($scopeO()->selectRaw('DATE(created_at) d, COUNT(*) t')->where('created_at','>=',$sFrom)->where('status','pending')->groupBy('d')->pluck('t','d'));
            $sparks['profit']      = $mkSeries($scopeO()->selectRaw('DATE(created_at) d, SUM(profit_amount) t')->where('created_at','>=',$sFrom)->groupBy('d')->pluck('t','d'));
        } catch (\Throwable $e) {}

        // ── TOP SERVICES with growth ──────────────────
        $services = [];
        try {
            $svc = function($thisQ, $lastQ, $total) use ($pct) {
                return ['total' => (float)$total, 'growth' => $pct($thisQ, $lastQ)];
            };
            $services = [
                // Air/Sea revenue + month-over-month growth now come from the orders'
                // own total_amount (by order date), not from invoices — see note above.
                'air' => $svc(
                    $scopeO()->where('shipment_type','air')->whereBetween('created_at',[$tmS,$tmE])->sum('total_amount'),
                    $scopeO()->where('shipment_type','air')->whereBetween('created_at',[$lmS,$lmE])->sum('total_amount'),
                    $airStats['invoiced'] ?? 0),
                'sea' => $svc(
                    $scopeO()->where('shipment_type','sea')->whereBetween('created_at',[$tmS,$tmE])->sum('total_amount'),
                    $scopeO()->where('shipment_type','sea')->whereBetween('created_at',[$lmS,$lmE])->sum('total_amount'),
                    $seaKpis['invoiced'] ?? 0),
                'customs' => $svc(
                    $scopeO()->whereBetween('created_at',[$tmS,$tmE])->sum('customs_charges'),
                    $scopeO()->whereBetween('created_at',[$lmS,$lmE])->sum('customs_charges'),
                    $scopeO()->sum('customs_charges')),
                'warehousing' => $svc(
                    $scopeO()->whereBetween('created_at',[$tmS,$tmE])->sum('handling_charges'),
                    $scopeO()->whereBetween('created_at',[$lmS,$lmE])->sum('handling_charges'),
                    $scopeO()->sum('handling_charges')),
            ];
        } catch (\Throwable $e) {}

        // ── TOP CUSTOMER GROWTH ───────────────────────
        $custGrowth = [];
        try {
            $ids = $topCustomers->pluck('customer_id')->filter()->all();
            if ($ids) {
                $cThis = $scopeI()->selectRaw('customer_id, SUM(total_amount) t')->whereIn('customer_id',$ids)->whereBetween('invoice_date',[$tmS,$tmE])->groupBy('customer_id')->pluck('t','customer_id');
                $cLast = $scopeI()->selectRaw('customer_id, SUM(total_amount) t')->whereIn('customer_id',$ids)->whereBetween('invoice_date',[$lmS,$lmE])->groupBy('customer_id')->pluck('t','customer_id');
                foreach ($ids as $cid) $custGrowth[$cid] = $pct((float)($cThis[$cid] ?? 0), (float)($cLast[$cid] ?? 0));
            }
        } catch (\Throwable $e) {}

        // ── FRESH DASHBOARD HERO STATS ────────────────
        $heroTotalOrders = (clone $baseOrders)->count();
        $heroDelivered   = (clone $baseOrders)->where(fn($q) => $q->where('status','delivered')->orWhere('sea_status','delivered'))->count();
        $heroInTransit   = max(0, $heroTotalOrders - $heroDelivered - (clone $baseOrders)->where(fn($q) => $q->where('status','pending')->orWhere('sea_status','pending'))->count());
        $heroRevenue     = (clone $baseInvoice)->sum('total_amount');
        $heroTrends = [
            'total_orders' => $trends['shipments'] ?? 0,
            'in_transit'   => $pct((clone $baseOrders)->whereNotIn('status',['pending','delivered','cancelled'])->whereBetween('created_at',[$tmS,$tmE])->count(),
                                    (clone $baseOrders)->whereNotIn('status',['pending','delivered','cancelled'])->whereBetween('created_at',[$lmS,$lmE])->count()),
            'delivered'    => $pct((clone $baseOrders)->where('status','delivered')->whereBetween('updated_at',[$tmS,$tmE])->count(),
                                    (clone $baseOrders)->where('status','delivered')->whereBetween('updated_at',[$lmS,$lmE])->count()),
            'revenue'      => $trends['revenue'] ?? 0,
        ];

        $heroAirCount = (clone $baseAirOrders)->count();
        $heroSeaCount = (clone $baseSeaOrders)->count();
        $heroShipTotal = $heroAirCount + $heroSeaCount;
        $heroAirPct = $heroShipTotal > 0 ? round($heroAirCount / $heroShipTotal * 100) : 0;
        $heroSeaPct = 100 - $heroAirPct;
        $heroBranchCount = 0;
        try { $heroBranchCount = \App\Models\Branch::count(); } catch (\Throwable $e) {}

        // ── PER-MODE (AIR / SEA) CARD STATS ───────────
        $airTotalTrend = $pct(
            (clone $baseAirOrders)->whereBetween('created_at', [$tmS, $tmE])->count(),
            (clone $baseAirOrders)->whereBetween('created_at', [$lmS, $lmE])->count()
        );
        $airInTransitTrend = $pct(
            (clone $baseAirOrders)->whereNotIn('status', ['pending', 'delivered', 'cancelled'])->whereBetween('created_at', [$tmS, $tmE])->count(),
            (clone $baseAirOrders)->whereNotIn('status', ['pending', 'delivered', 'cancelled'])->whereBetween('created_at', [$lmS, $lmE])->count()
        );
        $airDeliveredTrend = $pct(
            (clone $baseAirOrders)->where('status', 'delivered')->whereBetween('updated_at', [$tmS, $tmE])->count(),
            (clone $baseAirOrders)->where('status', 'delivered')->whereBetween('updated_at', [$lmS, $lmE])->count()
        );

        $seaTotalTrend = $pct(
            (clone $baseSeaOrders)->whereBetween('created_at', [$tmS, $tmE])->count(),
            (clone $baseSeaOrders)->whereBetween('created_at', [$lmS, $lmE])->count()
        );
        $seaInTransitTrend = $pct(
            (clone $baseSeaOrders)->whereNotIn('sea_status', ['pending', 'delivered'])->whereBetween('created_at', [$tmS, $tmE])->count(),
            (clone $baseSeaOrders)->whereNotIn('sea_status', ['pending', 'delivered'])->whereBetween('created_at', [$lmS, $lmE])->count()
        );
        $seaDeliveredTrend = $pct(
            (clone $baseSeaOrders)->where('sea_status', 'delivered')->whereBetween('updated_at', [$tmS, $tmE])->count(),
            (clone $baseSeaOrders)->where('sea_status', 'delivered')->whereBetween('updated_at', [$lmS, $lmE])->count()
        );

        $airMode = [
            'total'            => $airStats['total'] ?? 0,
            'total_trend'      => $airTotalTrend,
            'in_transit'       => $airStats['active'] ?? 0,
            'in_transit_trend' => $airInTransitTrend,
            'delivered'        => $opsStats['delivered'] ?? 0,
            'delivered_trend'  => $airDeliveredTrend,
            'revenue'          => $services['air']['total'] ?? ($airStats['invoiced'] ?? 0),
            'revenue_trend'    => $services['air']['growth'] ?? 0,
        ];
        $seaMode = [
            'total'            => $seaKpis['total'] ?? 0,
            'total_trend'      => $seaTotalTrend,
            'in_transit'       => $seaKpis['active'] ?? 0,
            'in_transit_trend' => $seaInTransitTrend,
            'delivered'        => $seaStats['delivered'] ?? 0,
            'delivered_trend'  => $seaDeliveredTrend,
            'revenue'          => $services['sea']['total'] ?? ($seaKpis['invoiced'] ?? 0),
            'revenue_trend'    => $services['sea']['growth'] ?? 0,
        ];

        return view('dashboard.index', compact(
            'opsStats','crmStats','revenueStats','airStats','seaStats','seaKpis',
            'leaderboard','todayFollowUps','recentOrders',
            'urgentOrders','openTickets','isAdmin',
            'dateFrom','dateTo','dateLabel','isAllTime',
            'monthlyThisYear','monthlyLastYear','revDaily','shipStatus',
            'topCustomers','funnel','conversionRate','recentActivities','delayedCount',
            'trends','sparks','services','custGrowth',
            'heroTotalOrders','heroInTransit','heroDelivered','heroRevenue','heroTrends',
            'heroAirPct','heroSeaPct','heroBranchCount',
            'airMode','seaMode'
        ));
    }
}
