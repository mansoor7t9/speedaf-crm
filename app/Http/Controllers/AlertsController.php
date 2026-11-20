<?php
namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Query;
use Illuminate\Http\Request;

class AlertsController extends Controller
{
    public function index(Request $request)
    {
        $user      = auth()->user();
        abort_if($user->isCustomerServiceDept() || $user->isFinanceDept(), 403, 'Alerts are not available for this site type.');
        $threshold = intval($request->get('days', 2));

        // ── AIR ORDERS ──────────────────────────────────
        $activeAirStatuses = [
            'pending','shipment_inbound','clearance_in_process',
            'delivery_to_airport','flight_departed','flight_arrived','customs',
            'khi_warehouse','payment_received','departed_for_tcs'
        ];

        $stuckAir = Order::with(['customer','assignedTo','history'])
            ->where('shipment_type','air')
            ->whereIn('status', $activeAirStatuses)
            ->when(!$user->seesAllBranches(), fn($q) => $q->where('branch_id', $user->branch_id))
            ->when($user->isSales(), fn($q) =>
                $q->where(fn($q2) => $q2->where('created_by',$user->id)->orWhere('assigned_to',$user->id))
            )
            ->get()
            ->map(function($order) {
                $lastHistory = $order->history->first();
                $lastChanged = $lastHistory ? \Carbon\Carbon::parse($lastHistory->created_at) : $order->updated_at;
                $order->module        = 'air';
                $order->last_changed  = $lastChanged;
                $order->days_stuck    = (int) $lastChanged->diffInDays(now());
                $order->status_display = $order->status_label;
                $order->link          = route('orders.show', $order);
                $order->color         = '#ff8300';
                $order->icon          = 'bi-airplane-fill';
                return $order;
            })
            ->filter(fn($o) => $o->days_stuck >= $threshold);

        // ── SEA ORDERS ──────────────────────────────────
        $seaStatusLabels = [
            'pending'=>'Pickup','inbound'=>'Inbound','loading'=>'Departed',
            'customs'=>'PK Customs','khi_warehouse'=>'KHI WH','last_mile'=>'Last Mile'
        ];
        $activeSeaStatuses = array_keys($seaStatusLabels);

        $stuckSea = Order::with(['customer','assignedTo','history'])
            ->where('shipment_type','sea')
            ->whereIn('sea_status', $activeSeaStatuses)
            ->when(!$user->seesAllBranches(), fn($q) => $q->where('branch_id', $user->branch_id))
            ->when($user->isSales(), fn($q) =>
                $q->where(fn($q2) => $q2->where('created_by',$user->id)->orWhere('assigned_to',$user->id))
            )
            ->get()
            ->map(function($order) use ($seaStatusLabels) {
                $lastHistory = $order->history->first();
                $lastChanged = $lastHistory ? \Carbon\Carbon::parse($lastHistory->created_at) : $order->updated_at;
                $order->module        = 'sea';
                $order->last_changed  = $lastChanged;
                $order->days_stuck    = (int) $lastChanged->diffInDays(now());
                $order->status_display = $seaStatusLabels[$order->sea_status] ?? $order->sea_status;
                $order->link          = route('sea.show', $order);
                $order->color         = '#0ea5e9';
                $order->icon          = 'bi-water';
                return $order;
            })
            ->filter(fn($o) => $o->days_stuck >= $threshold);

        // ── QUERIES (leads stuck in conversation/costing) ──
        $activeQueryStatuses = ['assigned','in_conversation','at_costing','rates_received','rates_given'];

        $stuckQueries = Query::with(['assignedTo'])
            ->whereIn('status', $activeQueryStatuses)
            ->when(!$user->seesAllBranches(), fn($q) => $q->where('branch_id', $user->branch_id))
            ->when($user->isSales(), fn($q) => $q->where('assigned_to', $user->id))
            ->get()
            ->map(function($q) {
                $lastChanged = $q->status_changed_at ?? $q->updated_at;
                $q->module         = 'query';
                $q->last_changed   = $lastChanged;
                $q->days_stuck     = (int) \Carbon\Carbon::parse($lastChanged)->diffInDays(now());
                $q->status_display = $q->status_label;
                $q->link           = route('queries.show', $q);
                $q->color          = $q->type === 'air' ? '#ff8300' : '#0ea5e9';
                $q->icon           = 'bi-chat-square-text-fill';
                $q->order_number   = $q->customer_name;
                $q->customer       = (object)['name' => $q->customer_name, 'mobile' => $q->mobile];
                return $q;
            })
            ->filter(fn($q) => $q->days_stuck >= $threshold);

        // ── MERGE ALL (for stats, before card filter) ──
        $mergedAll = $stuckAir->concat($stuckSea)->concat($stuckQueries)->sortByDesc('days_stuck')->values();

        $stats = [
            'total'        => $mergedAll->count(),
            'critical'     => $mergedAll->filter(fn($o) => $o->days_stuck >= 5)->count(),
            'warning'      => $mergedAll->filter(fn($o) => $o->days_stuck >= 2 && $o->days_stuck < 5)->count(),
            'air_count'    => $stuckAir->count(),
            'sea_count'    => $stuckSea->count(),
            'query_count'  => $stuckQueries->count(),
        ];

        // ── Apply card filter (air/sea/critical/warning) ──
        $filterType = $request->get('filter');
        $allStuck = match($filterType) {
            'air'      => $stuckAir->sortByDesc('days_stuck')->values(),
            'sea'      => $stuckSea->sortByDesc('days_stuck')->values(),
            'critical' => $mergedAll->filter(fn($o) => $o->days_stuck >= 5)->values(),
            'warning'  => $mergedAll->filter(fn($o) => $o->days_stuck >= 2 && $o->days_stuck < 5)->values(),
            default    => $mergedAll,
        };

        // Debug safety - if empty but stats show count, don't crash
        if ($allStuck->isEmpty() && in_array($filterType, ['air','sea'])) {
            $allStuck = $filterType === 'air' ? $stuckAir->values() : $stuckSea->values();
        }

        $critical = $allStuck->filter(fn($o) => $o->days_stuck >= 5);
        $warning  = $allStuck->filter(fn($o) => $o->days_stuck >= 2 && $o->days_stuck < 5);

        return view('alerts.index', compact('allStuck', 'critical', 'warning', 'stats', 'threshold'));
    }

    // API — count for sidebar badge
    public function count()
    {
        $user = auth()->user();

        $airCount = Order::where('shipment_type','air')
            ->whereIn('status', ['pending','shipment_inbound','clearance_in_process','delivery_to_airport','flight_departed','flight_arrived','customs','khi_warehouse','payment_received','departed_for_tcs'])
            ->when(!$user->seesAllBranches(), fn($q) => $q->where('branch_id', $user->branch_id))
            ->when(!$user->canViewAllData(), fn($q) => $q->where(fn($q2) => $q2->where('created_by',$user->id)->orWhere('assigned_to',$user->id)))
            ->where('updated_at', '<', now()->subDays(2))
            ->count();

        $seaCount = Order::where('shipment_type','sea')
            ->whereIn('sea_status', ['pending','inbound','loading','arrived','customs','khi_warehouse','last_mile'])
            ->when(!$user->seesAllBranches(), fn($q) => $q->where('branch_id', $user->branch_id))
            ->when(!$user->canViewAllData(), fn($q) => $q->where(fn($q2) => $q2->where('created_by',$user->id)->orWhere('assigned_to',$user->id)))
            ->where('updated_at', '<', now()->subDays(2))
            ->count();

        $queryCount = Query::whereIn('status', ['assigned','in_conversation','at_costing','rates_received','rates_given'])
            ->when(!$user->seesAllBranches(), fn($q) => $q->where('branch_id', $user->branch_id))
            ->when($user->isSales(), fn($q) => $q->where('assigned_to', $user->id))
            ->where('status_changed_at', '<', now()->subDays(2))
            ->count();

        return response()->json(['count' => $airCount + $seaCount + $queryCount]);
    }
}
