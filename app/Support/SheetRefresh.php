<?php
namespace App\Support;

use Illuminate\Support\Facades\Cache;

final class SheetRefresh
{
    // One set of pending flags per web container, shared with schedule:work.
    public static function request(bool $air, bool $poll): array
    {
        $cache = Cache::store('file');
        $version = $cache->get('sheet-change', '');
        if (!$poll) {
            $cache->add('sheet-tcs', 1, 300);
            if ($air) $cache->add('sheet-speedaf', 1, 300);
        }
        return ['version'=>$version, 'updated'=>0, 'pending'=>
            $cache->has('sheet-tcs') || ($air && $cache->has('sheet-speedaf'))];
    }

    public static function pending(): bool
    {
        $cache = Cache::store('file');
        return $cache->has('sheet-tcs') || $cache->has('sheet-speedaf');
    }

    public static function run(): void
    {
        $cache = Cache::store('file');
        foreach ([
            'sheet-speedaf' => fn() => app(\App\Services\SpeedafStatusUpdater::class)->refreshStaleBatch(40, 10)['updated'],
            'sheet-tcs' => fn() => app(\App\Services\TcsTrackingService::class)->refreshStale(12),
        ] as $key => $work) {
            if (!$cache->has($key)) continue;
            try {
                if ($work() > 0) $cache->put('sheet-change', bin2hex(random_bytes(12)), 86400);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Background tracking refresh failed', ['carrier'=>$key, 'type'=>get_class($e)]);
            } finally {
                $cache->forget($key);
            }
        }
    }
}
