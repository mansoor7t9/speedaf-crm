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

    public static function calculate(array $values, ?array $profits=null, bool $preview=false): array
    {
        $p = [];
        foreach (self::INPUTS as $key=>$label) {
            $p[$key] = self::units((string)($values[$key] ?? '0'));
        }
        if ($profits !== null) {
            $p['auto'] = true;
            $p['air'] = $profits['air'];
            $p['sea'] = $profits['sea'];
            $p['basis'] = max(0, $p['air'] + $p['sea']);
            $p['team'] = max(0, $profits['team']);
            $p['team_rate'] = self::units((string)($values['team_rate'] ?? '0'));
            if ($p['team_rate'] > 10000 || $p['rate'] > 10000) {
                throw new DomainException('Each percentage must be between 0 and 100.');
            }
            $p['team_pay'] = self::share($p['team'], $p['team_rate']);
        } elseif ($p['rate'] > 10000 || ($p['rate'] > 0) !== ($p['basis'] > 0)) {
            throw new DomainException('Enter both the eligible amount and a percentage up to 100, or leave both zero.');
        }
        $p['commission'] = self::share($p['basis'], $p['rate']) + ($p['team_pay'] ?? 0);
        $p['incentive'] = $p['bonus'] + $p['commission'];
        $p['gross'] = $p['basic'] + $p['allowance'] + $p['incentive'];
        $p['net'] = $p['gross'] + $p['refund'] - $p['advance'] - $p['deduction'];
        if (!$preview && ($p['net'] < 0 || $p['gross'] + $p['refund'] === 0)) {
            throw new DomainException('Add earnings or reimbursement and check that deductions do not exceed them.');
        }
        return $p;
    }

    private static function share(int $amount, int $rate): int
    {
        return intdiv($amount,10000)*$rate + intdiv(($amount%10000)*$rate+5000,10000);
    }

    public static function money(int $value, string $separator=','): string
    {
        return number_format($value/100, 2, '.', $separator);
    }
}
