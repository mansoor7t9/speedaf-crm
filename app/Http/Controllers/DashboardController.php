<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $allBranches = $user->seesAllBranches();
        $isAdmin = $user->isAdmin() || $user->isFinance() || $user->isOperationsRole();
        $allTime = $request->query('range') === 'all';
        $dateFrom = $allTime ? null : $request->query('date_from', today()->startOfMonth()->toDateString());
        $dateTo = $allTime ? null : $request->query('date_to', today()->toDateString());
        if (!$allTime) {
            $request->validate([
                'date_from' => 'nullable|date_format:Y-m-d',
                'date_to' => 'nullable|date_format:Y-m-d',
            ]);
            if ($dateFrom && $dateTo && $dateFrom > $dateTo) {
                [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
            }
        }

        // The overview and recent rows must use the same visibility and booking dates.
        $orders = Order::query()
            ->when(!$allBranches, fn($q) => $q->where('branch_id', $user->branch_id))
            ->when(!$isAdmin, fn($q) => $q->where(fn($own) =>
                $own->where('created_by', $user->id)->orWhere('assigned_to', $user->id)))
            ->when($dateFrom, fn($q) => $q->where('created_at', '>=', $dateFrom.' 00:00:00'))
            ->when($dateTo, fn($q) => $q->where('created_at', '<', \Carbon\CarbonImmutable::parse($dateTo)->addDay()));

        $rows = (clone $orders)->whereIn('shipment_type', ['air','sea'])
            ->select('shipment_type')
            ->selectRaw("COUNT(*) AS total, COALESCE(SUM(total_amount),0) AS revenue,
                SUM(CASE WHEN (CASE WHEN shipment_type='sea' THEN sea_status ELSE status END)
                    NOT IN ('pending','delivered','cancelled') THEN 1 ELSE 0 END) AS in_transit,
                SUM(CASE WHEN (CASE WHEN shipment_type='sea' THEN sea_status ELSE status END)
                    = 'delivered' THEN 1 ELSE 0 END) AS delivered")
            ->groupBy('shipment_type')->toBase()->get()->keyBy('shipment_type');
        $summary = static fn($row) => [
            'total' => (int) ($row->total ?? 0),
            'in_transit' => (int) ($row->in_transit ?? 0),
            'delivered' => (int) ($row->delivered ?? 0),
            'revenue' => (float) ($row->revenue ?? 0),
        ];
        $airMode = $summary($rows->get('air'));
        $seaMode = $summary($rows->get('sea'));

        $recentOrders = (clone $orders)->with('customer:id,name')->latest()->orderByDesc('id')
            ->limit(8)->get(['id','customer_id','order_number','shipment_type','destination_city','status','sea_status','created_at']);
        $customers = Customer::where('status','active')
            ->when(!$allBranches, fn($q) => $q->where('branch_id', $user->branch_id))
            ->when($user->isSales(), fn($q) => $q->where('created_by', $user->id))
            ->get(['id','name','mobile','company_name','customer_code']);
        $employees = User::where('status','active')
            ->when(!$allBranches, fn($q) => $q->where('branch_id', $user->branch_id))
            ->get(['id','name','role']);

        return view('dashboard.index', compact(
            'customers','employees','recentOrders','dateFrom','dateTo','airMode','seaMode'
        ));
    }
}
