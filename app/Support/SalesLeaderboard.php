<?php

namespace App\Support;

use App\Models\{Order,User};

final class SalesLeaderboard
{
    public const PERIODS = ['today'=>'Today','week'=>'This week','month'=>'This month','last'=>'Last month','all'=>'All time'];

    public static function query(User $user, string $period)
    {
        $today = now('Asia/Karachi')->toImmutable()->startOfDay();
        $start = match ($period) {
            'today' => $today,
            'week' => $today->startOfWeek(1),
            'last' => $today->startOfMonth()->subMonth(),
            'all' => null,
            default => $today->startOfMonth(),
        };
        $end = $period === 'last' ? $today->startOfMonth() : $today->addDay();
        $query = Order::query()->leftJoin('users','users.id','=','orders.assigned_to')
            ->whereIn('orders.shipment_type',['air','sea'])
            ->whereRaw("COALESCE(orders.status,'') <> 'cancelled'")
            ->whereRaw("(orders.shipment_type <> 'sea' OR COALESCE(orders.sea_status,'') <> 'cancelled')");
        if (!$user->isSuperAdmin() && !$user->isSalesHead()) {
            $query->where('orders.assigned_to',$user->id);
        }
        if ($start) {
            $query->whereRaw('COALESCE(orders.order_date, orders.created_at) >= ? AND COALESCE(orders.order_date, orders.created_at) < ?',
                [$start->toDateString(),$end->toDateString()]);
        }
        return $query->select('orders.shipment_type','orders.assigned_to','users.name')
            ->selectRaw('SUM(COALESCE(orders.total_weight_kg,0)) AS kg, SUM(COALESCE(orders.total_amount,0)) AS revenue')
            ->groupBy('orders.shipment_type','orders.assigned_to','users.name')
            ->orderByDesc('kg')->orderByDesc('revenue')->orderBy('orders.assigned_to')->toBase();
    }

    public static function summarize($rows): array
    {
        $result = [];
        foreach (['air','sea'] as $mode) {
            $group = $rows->where('shipment_type',$mode);
            $result[$mode] = [
                'kg'=>$group->sum('kg'), 'revenue'=>$group->sum('revenue'),
                'people'=>$group->filter(fn($row)=>$row->assigned_to !== null)->values(),
                'unassigned'=>$group->first(fn($row)=>$row->assigned_to === null),
            ];
        }
        return $result;
    }
}
