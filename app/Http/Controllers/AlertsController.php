<?php
namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AlertsController extends Controller
{
    public function index(Request $request)
    {
        $user    = auth()->user();
        $isAdmin = $user->isAdmin();

        // Threshold in days
        $threshold = intval($request->get('days', 2));

        // Active statuses (not delivered/cancelled)
        $activeStatuses = [
            'pending','shipment_inbound','clearance_in_process',
            'delivery_to_airport','flight_departed','customs',
            'khi_warehouse','payment_received','departed_for_tcs'
        ];

        // Get orders stuck on a status
        // We use the last history entry date to check when status last changed
        // If no history, use order updated_at

        $stuckOrders = Order::with(['customer','assignedTo','history'])
            ->whereIn('status', $activeStatuses)
            ->when($user->isSales(), function($q) use ($user) {
                $q->where(function($q2) use ($user) {
                    $q2->where('created_by', $user->id)
                       ->orWhere('assigned_to', $user->id);
                });
            })
            ->get()
            ->map(function($order) {
                // Get last status change date
                $lastHistory = $order->history->first(); // latest first
                $lastChanged = $lastHistory
                    ? \Carbon\Carbon::parse($lastHistory->created_at)
                    : $order->updated_at;

                $daysStuck = $lastChanged->diffInDays(now());
                $hoursStuck = $lastChanged->diffInHours(now());

                $order->last_changed  = $lastChanged;
                $order->days_stuck    = $daysStuck;
                $order->hours_stuck   = $hoursStuck;
                $order->last_changed_human = $lastChanged->diffForHumans();

                return $order;
            })
            ->filter(fn($o) => $o->days_stuck >= request('days', 2))
            ->sortByDesc('days_stuck')
            ->values();

        // Group by urgency
        $critical = $stuckOrders->filter(fn($o) => $o->days_stuck >= 5);
        $warning  = $stuckOrders->filter(fn($o) => $o->days_stuck >= 2 && $o->days_stuck < 5);

        // Stats
        $stats = [
            'total'    => $stuckOrders->count(),
            'critical' => $critical->count(),
            'warning'  => $warning->count(),
        ];

        return view('alerts.index', compact(
            'stuckOrders', 'critical', 'warning', 'stats', 'threshold'
        ));
    }

    // API — count for sidebar badge
    public function count()
    {
        $user = auth()->user();
        $count = Order::whereIn('status', [
            'pending','shipment_inbound','clearance_in_process',
            'delivery_to_airport','flight_departed','customs',
            'khi_warehouse','payment_received','departed_for_tcs'
        ])
        ->when(!$user->isAdmin(), function($q) use ($user) {
            $q->where(fn($q2) => $q2->where('created_by',$user->id)->orWhere('assigned_to',$user->id));
        })
        ->where('updated_at', '<', now()->subDays(2))
        ->count();

        return response()->json(['count' => $count]);
    }
}
