<?php

namespace Tests\Unit;

use App\Support\HikvisionPunch;
use PHPUnit\Framework\TestCase;

final class HikvisionPunchTest extends TestCase
{
    public function test_only_verified_scans_are_converted(): void
    {
        $event = ['eventType'=>'AccessControllerEvent','dateTime'=>'2026-12-29T13:30:00+05:00',
            'AccessControllerEvent'=>['employeeNoString'=>'001','majorEventType'=>5,'subEventType'=>75,
                'attendanceStatus'=>'checkIn','name'=>'Private','picturesNumber'=>1]];
        $this->assertSame(['employee_no'=>'001','time'=>$event['dateTime'],'direction'=>'in'], HikvisionPunch::parse($event));
        $access = &$event['AccessControllerEvent'];
        $access['subEventType'] = 38;
        $access['attendanceStatus'] = 'checkOut';
        $this->assertSame('out', HikvisionPunch::parse($event)['direction']);
        unset($access['attendanceStatus']);
        $this->assertSame('scan', HikvisionPunch::parse($event)['direction']);
        foreach ([76,39,0,null] as $failure) {
            $access['subEventType'] = $failure;
            $this->assertNull(HikvisionPunch::parse($event));
        }
        $this->assertNull(HikvisionPunch::parse([]));
    }
}
