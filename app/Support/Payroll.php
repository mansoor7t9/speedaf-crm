<?php

namespace App\Support;

use DomainException;

final class Payroll
{
    public const INPUTS = [
        'basic'=>'Basic salary', 'allowance'=>'Allowances', 'bonus'=>'Fixed incentive',
        'basis'=>'Eligible amount', 'rate'=>'Commission %', 'refund'=>'Expense reimbursement',
        'advance'=>'Salary advance recovery', 'deduction'=>'Other deductions',
    ];

    // All money is stored as integer paisa. Rates use basis points.
    public static function units(string $value): int
    {
        if (!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $value)) {
            throw new DomainException('Use positive amounts with up to two decimal places.');
        }
        [$whole,$fraction] = array_pad(explode('.', $value), 2, '');
        return (int)$whole * 100 + (int)str_pad($fraction, 2, '0');
    }

    public static function calculate(array $values): array
    {
        $p = [];
        foreach (self::INPUTS as $key=>$label) {
            $p[$key] = self::units((string)($values[$key] ?? '0'));
        }
        if ($p['rate'] > 10000 || ($p['rate'] > 0) !== ($p['basis'] > 0)) {
            throw new DomainException('Enter both the eligible amount and a percentage up to 100, or leave both zero.');
        }
        $p['commission'] = intdiv($p['basis'] * $p['rate'] + 5000, 10000);
        $p['incentive'] = $p['bonus'] + $p['commission'];
        $p['gross'] = $p['basic'] + $p['allowance'] + $p['incentive'];
        $p['net'] = $p['gross'] + $p['refund'] - $p['advance'] - $p['deduction'];
        if ($p['net'] < 0 || $p['gross'] + $p['refund'] === 0) {
            throw new DomainException('Add earnings or reimbursement and check that deductions do not exceed them.');
        }
        return $p;
    }

    public static function money(int $value, string $separator=','): string
    {
        return number_format($value/100, 2, '.', $separator);
    }
}
