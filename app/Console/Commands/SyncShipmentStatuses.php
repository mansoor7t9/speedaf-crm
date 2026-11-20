<?php

namespace App\Console\Commands;

use App\Http\Controllers\BulkScanController;
use App\Models\Order;
use App\Models\OrderHistory;
use App\Services\ShipmentNotificationService;
use App\Services\SpeedafTrackingService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * php artisan shipments:sync-status
 *
 * Polls Speedaf's public tracking API for every active (non-delivered)
 * order that has a speedaf_tracking_number, and auto-advances the order's
 * status when Speedaf shows it has moved further along.
 *
 * This mirrors BulkScanController::scan() exactly (same update columns,
 * date-field stamping, OrderHistory row, ShipmentNotificationService call)
 * so an auto-synced status change looks identical downstream to a manual
 * staff scan — just with changed_by = null and a note saying it was automatic.
 *
 * Status only ever moves FORWARD (see config/speedaf.php *_status_order) —
 * if Speedaf's code is ambiguous or arrives out of order, the order is
 * simply left alone rather than risking a wrong/backward update.
 */
class SyncShipmentStatuses extends Command
{
    protected $signature = 'shipments:sync-status
                            {--dry-run : Preview what would change without saving anything}
                            {--limit=500 : Max number of active orders to check in one run}';

    protected $description = 'Check Speedaf tracking for all active shipments and auto-update their status when it has moved forward';

    public function handle(SpeedafTrackingService $speedaf): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $limit  = (int) $this->option('limit');

        $orders = Order::with('customer')
            ->whereNotNull('speedaf_tracking_number')
            ->where('speedaf_tracking_number', '!=', '')
            ->where('status', '!=', 'delivered')
            ->where('status', '!=', 'cancelled')
            ->orderBy('id')
            ->limit($limit)
            ->get();

        if ($orders->isEmpty()) {
            $this->info('No active shipments with a Speedaf tracking number to check.');
            return self::SUCCESS;
        }

        $this->info("Checking {$orders->count()} active shipment(s) against Speedaf...");

        // Several orders can share one Speedaf number (consolidated parcels in the
        // Google Sheet) — keep all of them, not just the last one.
        $byTracking = $orders->groupBy(fn ($o) => strtoupper(trim($o->speedaf_tracking_number)));
        $results    = $speedaf->track($byTracking->keys()->all());

        $airMap   = config('speedaf.air_action_map', []);
        $seaMap   = config('speedaf.sea_action_map', []);
        $airOrder = config('speedaf.air_status_order', []);
        $seaOrder = config('speedaf.sea_status_order', []);

        $updated = 0;
        $skipped = 0;
        $historyRows = [];

        foreach ($results as $trackingNumber => $latest) {
            if (!$latest || empty($latest['action'])) {
                continue;
            }
          foreach ($byTracking->get(strtoupper(trim((string) $trackingNumber)), collect()) as $order) {

            $isAir        = $order->shipment_type === 'air';
            $map          = $isAir ? $airMap : $seaMap;
            $sequence     = $isAir ? $airOrder : $seaOrder;
            $mappedStatus = $map[$latest['action']] ?? null;

            if (!$mappedStatus) {
                continue; // unrecognized action code — leave the order untouched
            }

            $currentStatus = $isAir ? $order->status : ($order->sea_status ?? 'pending');

            if ($mappedStatus === $currentStatus) {
                continue; // already up to date
            }

            if (!$this->movesForward($sequence, $currentStatus, $mappedStatus)) {
                $skipped++;
                $this->line("  skip {$order->order_number}: Speedaf says '{$mappedStatus}' but order is already at/past '{$currentStatus}'");
                continue;
            }

            if ($dryRun) {
                $this->line("  [dry-run] {$order->order_number} ({$trackingNumber}): {$currentStatus} -> {$mappedStatus}  ({$latest['message']})");
                $updated++;
                continue;
            }

            $updateData = [];
            if ($isAir) {
                $updateData['status'] = $mappedStatus;
            } else {
                $updateData['sea_status'] = $mappedStatus;
                $updateData['status'] = BulkScanController::$seaToMainStatus[$mappedStatus] ?? $order->status;
            }

            if (isset(BulkScanController::$dateFieldMap[$mappedStatus])) {
                $updateData[BulkScanController::$dateFieldMap[$mappedStatus]] = now()->toDateString();
            }

            DB::table('orders')->where('id', $order->id)->update($updateData);

            try {
                ShipmentNotificationService::notify($order->fresh(), $mappedStatus);
            } catch (\Throwable $e) {
                Log::error('ShipmentNotificationService::notify failed during auto-sync', [
                    'order_id' => $order->id,
                    'error'    => $e->getMessage(),
                ]);
            }

            $historyRows[] = [
                'order_id'        => $order->id,
                'old_status'      => $currentStatus,
                'new_status'      => $mappedStatus,
                'tracking_number' => $trackingNumber,
                'notes'           => 'Auto-synced from Speedaf tracking: ' . ($latest['message'] ?: $latest['actionName']),
                'changed_by'      => null,
                'created_at'      => now(),
            ];

            $this->info("  updated {$order->order_number} ({$trackingNumber}): {$currentStatus} -> {$mappedStatus}");
            $updated++;
          }
        }

        if (!empty($historyRows) && !$dryRun) {
            OrderHistory::insert($historyRows);
        }

        $this->info("Done. {$updated} order(s) " . ($dryRun ? 'would be updated' : 'updated') . ", {$skipped} skipped (out-of-order/ambiguous).");

        return self::SUCCESS;
    }

    /**
     * True if $to comes strictly after $from in $sequence. Unknown statuses
     * (not in the sequence at all) are allowed through rather than blocked,
     * since blocking on an unrecognized status would silently freeze that order forever.
     */
    protected function movesForward(array $sequence, ?string $from, string $to): bool
    {
        $fromIdx = array_search($from, $sequence, true);
        $toIdx   = array_search($to, $sequence, true);

        if ($fromIdx === false || $toIdx === false) {
            return true;
        }

        return $toIdx > $fromIdx;
    }
}
