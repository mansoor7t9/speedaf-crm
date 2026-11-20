<?php

namespace App\Console\Commands;

use App\Services\AirSheetSyncService;
use App\Models\Setting;
use Illuminate\Console\Command;

/**
 * php artisan sheets:sync-air [--dry-run]
 *
 * Pulls the "Air" tab of the Google Sheet (link saved on Air Orders → Sheet Sync)
 * and creates/updates Air orders. Run it on Railway from a cron service, e.g.
 *   php artisan sheets:sync-air && php artisan shipments:sync-status
 */
class SyncAirSheet extends Command
{
    protected $signature = 'sheets:sync-air {--dry-run : Show what would change without saving}';
    protected $description = 'Import / update Air orders from the Google Sheet';

    public function handle(AirSheetSyncService $sync): int
    {
        if (!$this->option('dry-run') && Setting::get(AirSheetSyncService::SETTING_ENABLED, '1') !== '1') {
            $this->info('Sheet sync is switched off (Air Orders → Sheet Sync).');
            return self::SUCCESS;
        }

        try {
            $r = $sync->run((bool) $this->option('dry-run'));
        } catch (\Throwable $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }

        $this->info(sprintf('%s rows: %d created, %d updated, %d unchanged, %d errors',
            $r['dry_run'] ? '[dry-run] ' : '', $r['created'], $r['updated'], $r['unchanged'], count($r['errors'])));
        foreach ($r['missing'] as $m) $this->warn("Column not found in sheet: {$m}");
        foreach ($r['unknown_statuses'] as $s) $this->warn("Unrecognised STATUS value (left as is): {$s}");
        foreach ($r['unknown_sales'] as $s) $this->warn("No CRM user matches SALES name: {$s}");
        foreach (array_slice($r['errors'], 0, 20) as $e) $this->error($e);
        return self::SUCCESS;
    }
}
