<?php

namespace Tests\Unit;

use App\Support\AttendanceArrival;
use PHPUnit\Framework\TestCase;

final class AttendanceArrivalTest extends TestCase
{
    private function punch(string $time, string $direction = 'scan'): object
    {
        return (object) ['punched_at'=>'2026-12-29 '.$time, 'direction'=>$direction];
    }

    public function test_arrival_is_by_local_minute(): void
    {
        foreach (['08:00:00'=>0,'09:45:00'=>0,'09:45:59'=>0,'09:46:00'=>1,'10:05:30'=>20] as $time=>$late) {
            self::assertSame(['time'=>$time,'late'=>$late], AttendanceArrival::forDay([$this->punch($time)]));
        }
    }

    public function test_first_scan_wins_even_after_retries_or_late_delivery(): void
    {
        $rows = [$this->punch('10:00:00','in'), $this->punch('08:00:00','out'),
            $this->punch('09:41:10'), $this->punch('09:41:10'), $this->punch('17:15:00')];
        self::assertSame(['time'=>'09:41:10','late'=>0], AttendanceArrival::forDay($rows));
        self::assertNull(AttendanceArrival::forDay([]));
        self::assertNull(AttendanceArrival::forDay([$this->punch('17:00:00','out')]));
    }
}
