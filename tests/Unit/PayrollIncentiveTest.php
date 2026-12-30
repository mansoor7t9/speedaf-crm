<?php
namespace Tests\Unit;

use App\Support\Payroll;
use PHPUnit\Framework\TestCase;

class PayrollIncentiveTest extends TestCase
{
    public function test_combined_and_other_team_rates(): void
    {
        $p=Payroll::calculate(['basic'=>'50000','rate'=>'5','team_rate'=>'1.5','advance'=>'1000'],
            ['air'=>1200000,'sea'=>-200000,'team'=>2000000]);
        self::assertSame(30000,$p['team_pay']);
        self::assertSame(80000,$p['commission']);
        self::assertSame(4980000,$p['net']);
    }

    public function test_no_negative_incentive_and_rate_retained(): void
    {
        $p=Payroll::calculate(['basic'=>'100','rate'=>'8.25'],['air'=>-120,'sea'=>10,'team'=>0]);
        self::assertSame(0,$p['commission']);
        self::assertSame(825,$p['rate']);
    }

    public function test_over_limit_rate_rejected(): void
    {
        $this->expectException(\DomainException::class);
        Payroll::calculate(['team_rate'=>'100.01'],['air'=>0,'sea'=>0,'team'=>10000]);
    }
}