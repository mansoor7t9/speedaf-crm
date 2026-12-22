<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

final class AirRates
{
    // Calculate every row in hundredths of kg and paisa before summing.
    public static function calculate(array $rows): array
    {
        $lines = [];
        $gross = $weight = $sale = $cost = 0;
        foreach ($rows as $i => $row) {
            $g = (int) round((float)$row['gross'] * 100);
            $w = (int) round((float)$row['kg'] * 100);
            $s = (int) round((float)$row['sell'] * 100);
            $c = (int) round((float)$row['cost'] * 100);
            if ($g < 1 || $w < 1 || min($s,$c) < 0) {
                throw new \DomainException('Check shipment weights and rates.');
            }
            $bill = intdiv($w * $s + 50,100);
            $expense = intdiv($w * $c + 50,100);
            $gross += $g;
            $weight += $w;
            $sale += $bill;
            $cost += $expense;
            $lines[] = [
                'name'=>trim($row['name'] ?? '') ?: 'Shipment '.($i+1),
                'gross'=>$g/100, 'kg'=>$w/100, 'sell'=>$s/100, 'cost'=>$c/100,
                'bill'=>$bill/100, 'expense'=>$expense/100, 'profit'=>($bill-$expense)/100,
            ];
        }
        if (!$weight) throw new \DomainException('Enter at least one shipment.');
        return [
            'lines'=>$lines, 'gross'=>$gross/100, 'kg'=>$weight/100,
            'bill'=>$sale/100, 'expense'=>$cost/100, 'profit'=>($sale-$cost)/100,
            'sell'=>round($sale/$weight,2), 'cost'=>round($cost/$weight,2),
        ];
    }

    public static function fields(array $rates, float $extra): array
    {
        return [
            'total_weight_kg'=>$rates['gross'], 'total_chargeable_weight'=>$rates['kg'],
            'rate_per_kg'=>$rates['sell'], 'selling_price_per_kg'=>$rates['sell'],
            'cost_price_per_kg'=>$rates['cost'], 'freight_amount'=>$rates['bill'],
            'total_amount'=>round($rates['bill']+$extra,2),
            'profit_amount'=>max(0,$rates['profit']), 'loss_amount'=>max(0,-$rates['profit']),
        ];
    }

    public static function validate(array $data): array
    {
        $rules = ['lines'=>'required|array|list|min:1|max:100','lines.*.name'=>'nullable|string|max:140'];
        foreach (['gross','kg','sell','cost'] as $key) {
            $rules['lines.*.'.$key]=['required','numeric','decimal:0,2',
                in_array($key,['gross','kg']) ? 'min:0.01' : 'min:0','max:999999.99'];
        }
        $validated=validator($data,$rules)->validate();
        $result=self::calculate($validated['lines']);
        if (max($result['bill'],$result['expense'])>999999999.99 || max($result['gross'],$result['kg'])>999999.99) {
            throw ValidationException::withMessages(['lines'=>'Check the combined weights and rates.']);
        }
        return $result;
    }
}
