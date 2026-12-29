<?php

namespace App\Support;

final class HikvisionPunch
{
    public static function parse(array $event): ?array
    {
        $access = $event['AccessControllerEvent'] ?? null;
        if (($event['eventType'] ?? '') !== 'AccessControllerEvent'
            || ($event['eventState'] ?? 'active') !== 'active'
            || !is_array($access)
            || !in_array($access['majorEventType'] ?? null, [5,'5'], true)
            || !in_array($access['subEventType'] ?? null, [1,38,75,77,'1','38','75','77'], true)) {
            return null;
        }
        $id = $access['employeeNoString'] ?? $access['employeeNo'] ?? null;
        $time = $event['dateTime'] ?? null;
        if ((!is_string($id) && !is_int($id)) || !preg_match('/^[a-zA-Z0-9_-]{1,32}$/D',(string)$id)
            || !is_string($time) || !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})$/D',$time)) {
            return null;
        }
        return [
            'employee_no'=>(string)$id,
            'time'=>preg_replace(['/\.\d+/','/Z$/'],['','+00:00'],$time),
            'direction'=>match ($access['attendanceStatus'] ?? '') {
                'checkIn'=>'in',
                'checkOut'=>'out',
                default=>'scan',
            },
        ];
    }
}
