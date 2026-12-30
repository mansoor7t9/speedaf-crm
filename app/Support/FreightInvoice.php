<?php

namespace App\Support;

use App\Models\Order;

final class FreightInvoice
{
    private static function spell(int $n): string
    {
        $small = ['Zero','One','Two','Three','Four','Five','Six','Seven','Eight','Nine','Ten',
            'Eleven','Twelve','Thirteen','Fourteen','Fifteen','Sixteen','Seventeen','Eighteen','Nineteen'];
        if ($n < 20) return $small[$n];
        if ($n < 100) {
            $tens = ['', '', 'Twenty','Thirty','Forty','Fifty','Sixty','Seventy','Eighty','Ninety'];
            return $tens[intdiv($n,10)].($n%10 ? '-'.$small[$n%10] : '');
        }
        foreach ([10000000=>'Crore',100000=>'Lakh',1000=>'Thousand',100=>'Hundred'] as $scale=>$name) {
            if ($n >= $scale) {
                return self::spell(intdiv($n,$scale)).' '.$name.($n%$scale ? ' '.self::spell($n%$scale) : '');
            }
        }
    }

    public static function words(float $amount): string
    {
        $paisa = (int)round(abs($amount)*100);
        return ($amount < 0 ? 'Minus ' : '').'Rupees '.self::spell(intdiv($paisa,100))
            .($paisa%100 ? ' and '.self::spell($paisa%100).' Paisa' : '').' Only';
    }

    public static function airQuote(Order $order): ?array
    {
        if ($order->shipment_type!=='air' || $order->air_pricing || ($order->charge_unit ?: 'kg')!=='kg') return null;
        $items=$order->items;
        if ($items->contains(fn($i)=>in_array($i->pricing_basis,['piece','all_in'],true))) return null;
        $charge=(float)$order->total_chargeable_weight;
        if ($charge<=0 && $items->isNotEmpty() && $items->every(fn($i)=>(float)$i->chargeable_weight_kg>0)) {
            $charge=(float)$items->sum('chargeable_weight_kg');
        }
        $charge=$charge ?: (float)$order->total_weight_kg;
        $rate=(float)$order->rate_per_kg ?: (float)$order->selling_price_per_kg ?: (float)$order->charge_rate;
        if ($items->count()>1 && $items->pluck('rate_per_kg')->map(fn($v)=>(float)$v)->filter()->unique()->count()>1) return null;
        $rate=$rate ?: (float)$items->first()?->rate_per_kg;
        if ($rate<=0 || $charge<=0) return null;
        return ['charge'=>$charge,'rate'=>$rate,'freight'=>round($charge*$rate,2)];
    }

    public static function rows(Order $order, float $amount, float $rate): array
    {
        $lines = $order->shipment_type === 'air' ? ($order->air_pricing['lines'] ?? []) : [];
        $rows = [];
        if ($lines) {
            foreach ($lines as $line) {
                $rows[] = [$line['name'], $line['cn']??null, $line['cartons']??null, $line['gross'], $line['kg'], $line['sell'], $line['bill'], $line['mode']??'kg'];
            }
        } elseif ($order->items->count() > 1 && $order->items->sum('freight_amount') > 0) {
            foreach ($order->items as $item) {
                $rows[] = [$item->product_name, $item->china_tracking_number, $item->cartons,
                    $item->actual_weight_kg ?: $item->weight_kg,
                    $order->shipment_type === 'sea' ? $item->cbm : $item->chargeable_weight_kg,
                    $order->charge_unit === 'piece' ? $item->rate_per_piece : ($order->shipment_type === 'air' ? $item->rate_per_kg : $rate),
                    $item->freight_amount, $item->pricing_basis ?: $order->charge_unit];
            }
        }
        // Never invent a split for an order-level quote or stale item prices.
        $fees = $order->shipmentExtras();
        if (!$rows || round(array_sum(array_column($rows,6))+$fees,2) !== round($amount,2)) return [];
        return $rows;
    }
}
