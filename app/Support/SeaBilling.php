<?php

namespace App\Support;

use App\Models\Order;

final class SeaBilling
{
    public const FEES = ['additional_charges', 'customs_charges', 'handling_charges', 'delivery_charges'];

    public static function fees(object $order): float
    {
        $fees = 0;
        foreach (self::FEES as $field) {
            $fees += (float) ($order->$field ?? 0);
        }
        return round($fees, 2);
    }

    public static function locked(object $order): bool
    {
        return !empty($order->invoice_id) || !empty($order->payment_received)
            || in_array($order->status ?? '', ['payment_received','departed_for_tcs','delivered','cancelled'], true)
            || in_array($order->sea_status ?? '', ['payment_received','last_mile','delivered','cancelled'], true);
    }

    public static function amounts(float $basis, float $sell, float $cost, float $fees = 0): array
    {
        $freight = round($basis * $sell, 2);
        $margin = round($freight - round($basis * $cost, 2), 2);
        return [
            'freight_amount' => $freight,
            'total_amount' => round($freight + $fees, 2),
            'profit_amount' => max(0, $margin),
            'loss_amount' => max(0, -$margin),
        ];
    }

    // Null keeps a booked amount. Item-level pricing belongs to the loading workflow.
    public static function quote(object $order, float $itemFreight, bool $editing = false): ?array
    {
        $unit = $order->charge_unit ?? 'kg';
        if (self::locked($order) || ($itemFreight > 0 && $unit !== 'all_in')) {
            return null;
        }
        $basis = match ($unit) {
            'kg' => (float) ($order->total_weight_kg ?? 0),
            'cbm' => (float) ($order->total_cbm ?? 0),
            'all_in' => 1,
            // Older orders store cartons in total_pieces. Never reinterpret them on read.
            'piece' => $editing ? (float) ($order->total_pieces ?: 1) : 0,
            default => 0,
        };
        $rate = (float) ($order->charge_rate ?? 0);
        if (!$editing && ($basis <= 0 || $rate <= 0)) {
            return null;
        }
        return self::amounts($basis, $rate, (float) ($order->cost_rate ?? 0), self::fees($order));
    }

    // View only. Persist the same calculation on a pricing save, never on GET.
    public static function display(Order $order): Order
    {
        if ($order->shipment_type === 'sea') {
            $quote = self::quote($order, (float) $order->items->sum('freight_amount'));
            if ($quote !== null) {
                $order = clone $order;
                $order->fill($quote);
            }
        }
        return $order;
    }
}
