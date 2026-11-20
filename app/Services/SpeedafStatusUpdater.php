<?php

namespace App\Services;

use App\Http\Controllers\BulkScanController;
use App\Models\Order;
use App\Models\OrderHistory;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps CRM order statuses in step with Speedaf tracking.
 *
 * Used by:
 *  - php artisan shipments:sync-status (cron, every 15–30 min) for all active orders
 *  - the public tracking API (cple.pk): when a customer tracks a parcel whose Speedaf
 *    status hasn't been checked for a few minutes, it is refreshed live first, so the
 *    customer always sees the latest movement.
 *
 * Status only moves forward (config/speedaf.php *_status_order).
 */
class SpeedafStatusUpdater
{
    public function __construct(protected SpeedafTrackingService $speedaf)
    {
    }

    public static function ensureColumns(): void
    {
        try {
            if (!Schema::hasColumn('orders', 'speedaf_checked_at')) {
                Schema::table('orders', function ($t) {
                    $t->timestamp('speedaf_checked_at')->nullable();
                    $t->string('speedaf_last_event', 500)->nullable();
                    $t->string('speedaf_last_event_at', 40)->nullable();
                });
            }
        } catch (\Throwable $e) {
            Log::warning('SpeedafStatusUpdater ensureColumns failed: ' . $e->getMessage());
        }
    }

    /** Active orders that have a Speedaf number. */
    public static function activeQuery()
    {
        return Order::with('customer')
            ->whereNotNull('speedaf_tracking_number')
            ->where('speedaf_tracking_number', '!=', '')
            ->whereNotIn('status', ['delivered', 'cancelled']);
    }

    /**
     * Refresh a set of orders from Speedaf. Several orders may share one PK number.
     *
     * @return array{checked:int, updated:int, skipped:int, changes:array}
     */
    public function refresh(Collection $orders, bool $dryRun = false): array
    {
        self::ensureColumns();
        $stats = ['checked' => 0, 'updated' => 0, 'skipped' => 0, 'changes' => []];
        if ($orders->isEmpty()) {
            return $stats;
        }

        $byTracking = $orders->groupBy(fn ($o) => strtoupper(trim((string) $o->speedaf_tracking_number)));
        $results = $this->speedaf->track($byTracking->keys()->all());

        foreach ($results as $trackingNumber => $latest) {
            foreach ($byTracking->get(strtoupper(trim((string) $trackingNumber)), collect()) as $order) {
                $stats['checked']++;
                $r = $this->apply($order, $latest, $dryRun);
                if ($r === 'updated') {
                    $stats['updated']++;
                    $stats['changes'][] = [$order->order_number, $trackingNumber, $order->getOriginal('status'), $order->status, $latest['message'] ?? ''];
                } elseif ($r === 'skipped') {
                    $stats['skipped']++;
                }
            }
        }
        return $stats;
    }

    /** Refresh one order live if it hasn't been checked in the last $minutes. */
    public function refreshIfStale(Order $order, int $minutes = 10): void
    {
        self::ensureColumns();
        if (!$order->speedaf_tracking_number || in_array($order->status, ['delivered', 'cancelled'], true)) {
            return;
        }
        $checked = $order->speedaf_checked_at ? \Carbon\Carbon::parse($order->speedaf_checked_at) : null;
        if ($checked && $checked->gt(now()->subMinutes($minutes))) {
            return;
        }
        // Customer is waiting on the page — short timeout, no retries.
        $this->speedaf->setTimeouts(6, 0);
        $siblings = self::activeQuery()->where('speedaf_tracking_number', $order->speedaf_tracking_number)->get();
        $this->refresh($siblings->isEmpty() ? collect([$order]) : $siblings);
    }

    /** @return 'updated'|'skipped'|'same'|'none' */
    public function apply(Order $order, ?array $latest, bool $dryRun = false): string
    {
        if (!$latest || empty($latest['action'])) {
            if (!$dryRun) {
                DB::table('orders')->where('id', $order->id)->update(['speedaf_checked_at' => now()]);
            }
            return 'none';
        }

        $isAir    = $order->shipment_type === 'air';
        $map      = config($isAir ? 'speedaf.air_action_map' : 'speedaf.sea_action_map', []);
        $sequence = config($isAir ? 'speedaf.air_status_order' : 'speedaf.sea_status_order', []);
        $mapped   = $map[$latest['action']] ?? null;
        $current  = $isAir ? $order->status : ($order->sea_status ?? 'pending');

        $base = [
            'speedaf_checked_at'    => now(),
            'speedaf_last_event'    => mb_substr((string) ($latest['message'] ?: ($latest['actionName'] ?? '')), 0, 500),
            'speedaf_last_event_at' => $latest['time'] ?? null,
        ];

        if (!$mapped || $mapped === $current || !$this->movesForward($sequence, $current, $mapped)) {
            if (!$dryRun) {
                DB::table('orders')->where('id', $order->id)->update($base);
            }
            return ($mapped && $mapped !== $current) ? 'skipped' : 'same';
        }

        if ($dryRun) {
            $order->status = $isAir ? $mapped : $order->status;
            return 'updated';
        }

        $update = $base;
        if ($isAir) {
            $update['status'] = $mapped;
        } else {
            $update['sea_status'] = $mapped;
            $update['status'] = BulkScanController::$seaToMainStatus[$mapped] ?? $order->status;
        }
        if (isset(BulkScanController::$dateFieldMap[$mapped])) {
            $update[BulkScanController::$dateFieldMap[$mapped]] = now()->toDateString();
        }
        DB::table('orders')->where('id', $order->id)->update($update);

        OrderHistory::insert([
            'order_id'        => $order->id,
            'old_status'      => $current,
            'new_status'      => $mapped,
            'tracking_number' => $order->speedaf_tracking_number,
            'notes'           => 'Auto-updated from Speedaf tracking: ' . ($latest['message'] ?: ($latest['actionName'] ?? '')),
            'changed_by'      => null,
            'created_at'      => now(),
        ]);

        try {
            ShipmentNotificationService::notify($order->fresh(), $mapped);
        } catch (\Throwable $e) {
            Log::error('ShipmentNotificationService::notify failed during Speedaf auto-update', ['order_id' => $order->id, 'error' => $e->getMessage()]);
        }

        $order->status = $update['status'];
        return 'updated';
    }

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
