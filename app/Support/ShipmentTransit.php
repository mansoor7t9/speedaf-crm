<?php
namespace App\Support;

use App\Models\OrderHistory;
use Carbon\CarbonImmutable;

final class ShipmentTransit
{
    public static function attach($orders): void
    {
        $dates=[];
        if ($orders->isNotEmpty() && SchemaGuard::hasTable('order_history')) {
            $dates=OrderHistory::whereIn('order_id',$orders->pluck('id'))
                ->where('new_status','khi_warehouse')->groupBy('order_id')
                ->selectRaw('order_id, MIN(created_at) AS arrival')->pluck('arrival','order_id');
        }
        foreach ($orders as $o) {
            $stage=$o->shipment_type==='sea'
                ? \App\Http\Controllers\TrackingApiController::resolveSeaStaffKey($o) : $o->status;
            $date=$o->karachi_received_date;
            $raw=$dates[$o->id] ?? ($o->shipment_type==='sea' ? ($o->container_status_history['closed']??null) : null);
            if (!$date && $raw) {
                try {
                    $date=CarbonImmutable::parse($raw)->setTimezone('Asia/Karachi');
                } catch (\Exception $ignored) {}
            }
            $o->transit_arrival=$date?->format('Y-m-d');
            $o->card_days=self::days(($o->inbound_date??$o->china_received_date)?->format('Y-m-d'),$o->transit_arrival,$stage);
        }
    }

    public static function days(?string $start,?string $arrival,?string $stage): ?int
    {
        if (!$start || $stage==='cancelled') return null;
        if (!$arrival && in_array($stage,['khi_warehouse','payment_received','last_mile','departed_for_tcs','delivered'],true)) return null;
        $end=$arrival ?? CarbonImmutable::now('Asia/Karachi')->toDateString();
        if ($start>$end) return null;
        return (int)CarbonImmutable::parse($start,'Asia/Karachi')->diffInDays(CarbonImmutable::parse($end,'Asia/Karachi'));
    }
}
