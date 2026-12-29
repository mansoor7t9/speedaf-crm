<?php

namespace Tests\Unit;

use App\Support\AttendanceArrival;
use PHPUnit\Framework\TestCase;

class AttendanceSummaryTest extends TestCase
{
    public function test_scan_span_and_no_automatic_payroll_decisions(): void
    {
        $scan = fn($t) => (object)['punched_at'=>'2026-12-29 '.$t,'direction'=>'scan'];
        $rows = [$scan('18:43:38'),$scan('19:18:10')];
        $summary = AttendanceArrival::summary($rows,true,true);
        self::assertSame('35m',$summary['hours']);
        self::assertSame('19:18:10',$summary['last']);
        self::assertSame(['in','out'],array_column($summary['scans'],'type'));
        self::assertNull(AttendanceArrival::summary([$scan('09:45:59')],true,true)['last']);
        self::assertSame('No scan',AttendanceArrival::summary([],true,false)['status']);
        self::assertSame('Absent',AttendanceArrival::summary([],true,true)['status']);
        self::assertSame('Not counted',AttendanceArrival::summary([],false,true)['status']);
    }
}
