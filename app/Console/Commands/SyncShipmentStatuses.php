<?php

namespace App\Console\Commands;

use App\Services\SpeedafStatusUpdater;
use App\Services\TcsTrackingService;
use Illuminate\Console\Command;

/**
 * php artisan shipments:sync-status
 *
 * Checks Speedaf's public tracking for every active order (air and sea) that has a
 * Speedaf number and moves its CRM status forward when Speedaf shows progress.
 * Same rules as a manual scan: date fields stamped, OrderHistory row written,
 * customer notification sent. Status never moves backwards.
 *
 * Railway: run from a cron service, e.g. every 15 minutes:
 *   php artisan sheets:sync-air && php artisan shipments:sync-status
 */
class SyncShipmentStatuses extends Command
{
    protected $signature = 'shipments:sync-status
                            {--dry-run : Preview what would change without saving anything}
                            {--limit=1000 : Max number of active orders to check in one run}';

    protected $description = 'Check Speedaf tracking for all active shipments and auto-update their status when it has moved forward';

    public function handle(SpeedafStatusUpdater $updater): int
    {
        SpeedafStatusUpdater::ensureColumns();
        $dryRun = (bool) $this->option('dry-run');

        // Oldest-checked first, so every order gets its turn even with a limit.
        $orders = SpeedafStatusUpdater::activeQuery()
            ->orderByRaw('speedaf_checked_at IS NULL DESC')
            ->orderBy('speedaf_checked_at')
            ->limit((int) $this->option('limit'))
            ->get();

        if ($orders->isEmpty()) {
            $this->info('No active shipments with a Speedaf tracking number to check.');
        } else {
            $this->info("Checking {$orders->count()} active shipment(s) against Speedaf...");
            $r = $updater->refresh($orders, $dryRun);

            foreach ($r['changes'] as [$num, $trk, $from, $to, $msg]) {
                $this->line(($dryRun ? '  [dry-run] ' : '  updated ') . "{$num} ({$trk}): {$from} -> {$to}  {$msg}");
            }
            $this->info("Done. {$r['checked']} checked, {$r['updated']} " . ($dryRun ? 'would be updated' : 'updated') . ", {$r['skipped']} skipped (out-of-order).");
        }

        // Last mile: Last Mile orders with a TCS consignment number -> Delivered when TCS says so.
        TcsTrackingService::ensureColumns();
        $tcs = TcsTrackingService::activeQuery()
            ->orderByRaw('tcs_checked_at IS NULL DESC')
            ->orderBy('tcs_checked_at')
            ->limit((int) $this->option('limit'))
            ->get();
        if ($tcs->isEmpty()) {
            $this->info('No Last Mile shipments with a TCS number to check.');
        } else {
            $this->info("Checking {$tcs->count()} Last Mile shipment(s) against TCS...");
            $t = app(TcsTrackingService::class)->refresh($tcs, $dryRun);
            foreach ($t['changes'] as [$num, $cn, $from, $to, $who]) {
                $this->line(($dryRun ? '  [dry-run] ' : '  updated ') . "{$num} (TCS {$cn}): {$from} -> {$to}  {$who}");
            }
            $this->info("TCS done. {$t['checked']} checked, {$t['delivered']} delivered, {$t['unreachable']} unreachable.");
        }

        return self::SUCCESS;
    }
}
