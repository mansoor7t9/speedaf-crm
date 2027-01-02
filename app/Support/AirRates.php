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
            $mode = $row['mode'] ?? 'kg';
            $cartons = (int) ($row['cartons'] ?? 1);
            $size = trim($row['size'] ?? '');
            $volume = null;
            if ($size !== '') {
                $dims = preg_split('/\s*[xX×*,]\s*|\s+/u', $size);
                if (count($dims) !== 3 || array_filter($dims, fn($n) =>
                    !preg_match('/^\d{1,4}(?:\.\d{1,2})?$/D', $n) || (float)$n <= 0 || (float)$n > 9999)) {
                    throw ValidationException::withMessages(["lines.$i.size" => 'Check carton dimensions in cm.']);
                }
                $volume = round(array_product($dims) * $cartons / 6000, 2);
                if ($volume > 999999.99) {
                    throw ValidationException::withMessages(["lines.$i.size" => 'Volume weight is too large.']);
                }
                $w = max($g, (int) round($volume * 100));
            }
            $pieces = (int) ($row['pieces'] ?? 0);
            $units = match ($mode) {
                'piece' => $pieces * 100,
                'all_in' => 100,
                default => $w,
            };
            $bill = intdiv($units * $s + 50,100);
            $expense = intdiv($w * $c + 50,100);
            $gross += $g;
            $weight += $w;
            $sale += $bill;
            $cost += $expense;
            $lines[] = [
                'mode'=>$mode, 'pieces'=>$mode==='piece' ? $pieces : null,
                'size'=>$size, 'cartons'=>$cartons, 'volume'=>$volume,
                'cn'=>$row['cn'] ?? '', 'carrier'=>$row['carrier'] ?? '',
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
            'total_amount'=>!empty($rates['pending_rates']) ? 0 : round($rates['bill']+$extra,2),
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
        $rules += [
            'lines.*.mode'=>'nullable|in:kg,all_in,piece',
            'lines.*.pieces'=>'required_if:lines.*.mode,piece|nullable|integer|min:1|max:999999',
            'lines.*.cartons'=>'nullable|integer|min:1|max:9999',
            'lines.*.size'=>'nullable|string|max:40',
            'lines.*.cn'=>'nullable|string|max:200',
            'lines.*.carrier'=>'nullable|string|max:5000',
        ];
        $validated=validator($data,$rules)->validate();
        $result=self::calculate($validated['lines']);
        if (max($result['bill'],$result['expense'])>999999999.99 || max($result['gross'],$result['kg'])>999999.99) {
            throw ValidationException::withMessages(['lines'=>'Check the combined weights and rates.']);
        }
        return $result;
    }
}
