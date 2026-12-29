<?php

namespace App\Support;

final class AttendanceArrival
{
    public const CUTOFF = '09:45';

    /** Input is one employee's punches for one Pakistan calendar day. */
    public static function forDay(iterable $punches): ?array
    {
        $first = null;
        foreach ($punches as $punch) {
            if (!in_array($punch->direction, ['in', 'scan'], true)) {
                continue;
            }
            $clock = substr($punch->punched_at, 11, 8);
            if ($first === null || $clock < $first) {
                $first = $clock;
            }
        }
        if ($first === null) {
            return null;
        }

        // Compare whole minutes so the full 09:45 minute is on time.
        $minutes = static fn(string $time): int => 60 * (int) substr($time, 0, 2) + (int) substr($time, 3, 2);
        return [
            'time' => $first,
            'late' => max(0, $minutes($first) - $minutes(self::CUTOFF)),
        ];
    }
}
