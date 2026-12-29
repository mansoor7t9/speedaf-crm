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

    public static function duration(int $minutes): string
    {
        return ($minutes >= 60 ? intdiv($minutes,60).'h ' : '').($minutes % 60).'m';
    }

    // The receiver stores plain scans separately from explicit check-ins and check-outs.
    public static function summary(iterable $logs, bool $linked, bool $closed): array
    {
        $items = is_array($logs) ? $logs : iterator_to_array($logs, false);
        $arrival = self::forDay($items);
        $first = $arrival['time'] ?? null;
        $last = null;
        $scans = [];
        foreach ($items as $p) {
            $time = substr($p->punched_at,11,8);
            $scans[] = ['time'=>$time,'type'=>$p->direction];
            if ($p->direction !== 'in' && (!$first || $time > $first) && (!$last || $time > $last)) {
                $last = $time;
            }
        }
        $hours = '—';
        if ($first && $last) {
            $seconds = static fn($s) => (int)substr($s,0,2)*3600 + (int)substr($s,3,2)*60 + (int)substr($s,6,2);
            $hours = self::duration((int) round(($seconds($last)-$seconds($first))/60));
        }
        $status = $arrival ? ($arrival['late'] ? 'Late' : 'On time')
            : ($items ? 'No check-in' : (!$linked ? 'Not counted' : ($closed ? 'Absent' : 'No scan')));
        $badge = $status === 'Late' ? 'Late · '.self::duration($arrival['late']) : $status;
        foreach ($scans as &$scan) {
            if ($scan['type'] === 'scan') {
                $scan['type'] = $scan['time'] === $first ? 'in' : ($scan['time'] === $last ? 'out' : 'scan');
            }
        }
        unset($scan);
        return compact('first','last','hours','scans','status','badge');
    }
}
