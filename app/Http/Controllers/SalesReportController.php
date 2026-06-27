<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SalesReportController extends Controller
{
    public function index(Request $request)
    {
        // Only admins
        if (!auth()->user()->isAdmin()) {
            return redirect()->route('dashboard')->with('error', 'Access denied.');
        }

        // Date range
        $dateFrom = $request->get('date_from', now()->startOfMonth()->format('Y-m-d'));
        $dateTo   = $request->get('date_to',   now()->format('Y-m-d'));
        $isAllTime = $request->get('range') === 'all';

        if ($isAllTime) { $dateFrom = null; $dateTo = null; }

        // Date label
        if ($isAllTime) {
            $dateLabel = 'All Time';
        } elseif ($dateFrom === now()->startOfMonth()->format('Y-m-d')) {
            $dateLabel = 'This Month — ' . now()->format('F Y');
        } else {
            $dateLabel = date('d M', strtotime($dateFrom)) . ' — ' . date('d M Y', strtotime($dateTo));
        }

        // Get all active employees
        $employees = User::where('status', 'active')
            ->whereNotIn('role', ['viewer'])
            ->get();

        $salesData = [];

        foreach ($employees as $emp) {
            // Base query for this employee
            $baseQ = Order::where(function($q) use ($emp) {
                $q->where('created_by', $emp->id)->orWhere('assigned_to', $emp->id);
            });

            if ($dateFrom) $baseQ->whereDate('created_at', '>=', $dateFrom);
            if ($dateTo)   $baseQ->whereDate('created_at', '<=', $dateTo);

            // AIR orders
            $airOrders = (clone $baseQ)->where('shipment_type', 'air')->get();
            $airCount  = $airOrders->count();
            $airKg     = $airOrders->sum('total_weight_kg');
            $airAmount = $airOrders->sum('total_amount');
            $airFreight = $airOrders->sum('freight_amount');
            $airExtra  = $airOrders->sum(fn($o) =>
                floatval($o->customs_charges ?? 0) +
                floatval($o->handling_charges ?? 0) +
                floatval($o->delivery_charges ?? 0) +
                floatval($o->additional_charges ?? 0)
            );
            $airProfit = $airFreight; // Freight is our earning

            // SEA orders
            $seaOrders  = (clone $baseQ)->where('shipment_type', 'sea')->get();
            $seaCount   = $seaOrders->count();
            $seaKg      = $seaOrders->sum('total_weight_kg');
            $seaCbm     = $seaOrders->sum('total_cbm');
            $seaAmount  = $seaOrders->sum('total_amount');
            $seaFreight = $seaOrders->sum('freight_amount');
            $seaExtra   = $seaOrders->sum(fn($o) =>
                floatval($o->customs_charges ?? 0) +
                floatval($o->handling_charges ?? 0) +
                floatval($o->delivery_charges ?? 0) +
                floatval($o->additional_charges ?? 0)
            );
            $seaProfit = $seaFreight;

            // Delivered orders
            $deliveredAir = (clone $baseQ)->where('shipment_type','air')->where('status','delivered')->count();
            $deliveredSea = (clone $baseQ)->where('shipment_type','sea')->where('status','delivered')->count();

            // Total
            $totalOrders = $airCount + $seaCount;
            $totalAmount = $airAmount + $seaAmount;
            $totalProfit = $airProfit + $seaProfit;

            if ($totalOrders === 0) continue; // Skip employees with no orders

            $salesData[] = [
                'employee'      => $emp,
                'air' => [
                    'count'     => $airCount,
                    'kg'        => round($airKg, 2),
                    'amount'    => round($airAmount, 2),
                    'freight'   => round($airFreight, 2),
                    'extra'     => round($airExtra, 2),
                    'profit'    => round($airProfit, 2),
                    'delivered' => $deliveredAir,
                ],
                'sea' => [
                    'count'     => $seaCount,
                    'cbm'       => round($seaCbm, 3),
                    'kg'        => round($seaKg, 2),
                    'amount'    => round($seaAmount, 2),
                    'freight'   => round($seaFreight, 2),
                    'extra'     => round($seaExtra, 2),
                    'profit'    => round($seaProfit, 2),
                    'delivered' => $deliveredSea,
                ],
                'total' => [
                    'orders'  => $totalOrders,
                    'amount'  => round($totalAmount, 2),
                    'profit'  => round($totalProfit, 2),
                ],
            ];
        }

        // Sort by total amount descending
        usort($salesData, fn($a,$b) => $b['total']['amount'] <=> $a['total']['amount']);

        // Grand totals
        $grandTotals = [
            'air_count'   => array_sum(array_column(array_column($salesData,'air'),'count')),
            'air_kg'      => array_sum(array_column(array_column($salesData,'air'),'kg')),
            'air_amount'  => array_sum(array_column(array_column($salesData,'air'),'amount')),
            'air_profit'  => array_sum(array_column(array_column($salesData,'air'),'profit')),
            'sea_count'   => array_sum(array_column(array_column($salesData,'sea'),'count')),
            'sea_cbm'     => array_sum(array_column(array_column($salesData,'sea'),'cbm')),
            'sea_kg'      => array_sum(array_column(array_column($salesData,'sea'),'kg')),
            'sea_amount'  => array_sum(array_column(array_column($salesData,'sea'),'amount')),
            'sea_profit'  => array_sum(array_column(array_column($salesData,'sea'),'profit')),
            'total_amount'=> array_sum(array_column(array_column($salesData,'total'),'amount')),
            'total_profit'=> array_sum(array_column(array_column($salesData,'total'),'profit')),
        ];

        return view('reports.sales_performance', compact(
            'salesData','grandTotals','dateFrom','dateTo','dateLabel','isAllTime'
        ));
    }
}
