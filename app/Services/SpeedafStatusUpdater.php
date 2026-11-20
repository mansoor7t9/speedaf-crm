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
    /** Steps whose date always comes from CPLE itself, never from Speedaf. */
    public const OWN_DATE_STATUSES = ['pending', 'shipment_inbound', 'inbound'];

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
        if (in_array($mapped, self::OWN_DATE_STATUSES, true)) {
            $mapped = null; // Speedaf never decides booking/inbound
        }
        $current  = $isAir ? $order->status : ($order->sea_status ?? 'pending');

        $base = [
            'speedaf_checked_at'    => now(),
            'speedaf_last_event'    => mb_substr((string) ($latest['message'] ?: ($latest['actionName'] ?? '')), 0, 500),
            'speedaf_last_event_at' => $latest['time'] ?? null,
        ];

        if (!$mapped || $mapped === $current || !$this->movesForward($sequence, $current, $mapped)) {
            if (!$dryRun) {
                DB::table('orders')->where('id', $order->id)->update($base);
                $this->backfillHistory($order, $latest['events'] ?? [], $map, $sequence, $current);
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
        $eventDate = self::eventTime($latest['time'] ?? null) ?? now();
        if (isset(BulkScanController::$dateFieldMap[$mapped])) {
            $update[BulkScanController::$dateFieldMap[$mapped]] = $eventDate->toDateString();
        }
        DB::table('orders')->where('id', $order->id)->update($update);

        OrderHistory::insert([
            'order_id'        => $order->id,
            'old_status'      => $current,
            'new_status'      => $mapped,
            'tracking_number' => $order->speedaf_tracking_number,
            'notes'           => 'Auto-updated from Speedaf tracking: ' . ($latest['message'] ?: ($latest['actionName'] ?? '')),
            'changed_by'      => null,
            'created_at'      => $eventDate,
        ]);
        $this->backfillHistory($order, $latest['events'] ?? [], $map, $sequence, $mapped);

        // Only tell the customer about fresh movement. Importing an old parcel (e.g. delivered
        // last month) must not send "your parcel was delivered" emails today.
        try {
            if ($eventDate->gt(now()->subDays(2))) {
                ShipmentNotificationService::notify($order->fresh(), $mapped);
            }
        } catch (\Throwable $e) {
            Log::error('ShipmentNotificationService::notify failed during Speedaf auto-update', ['order_id' => $order->id, 'error' => $e->getMessage()]);
        }

        $order->status = $update['status'];
        return 'updated';
    }

    public static function eventTime(?string $t): ?\Carbon\Carbon
    {
        if (!$t) return null;
        try {
            return \Carbon\Carbon::parse($t);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Rebuild the step dates from Speedaf's full scan history, so a parcel imported
     * today (e.g. from the Google Sheet) shows the real day it departed, cleared customs,
     * reached Karachi and was delivered — not today's date. Idempotent.
     */
    public function backfillHistory(Order $order, array $events, array $map, array $sequence, ?string $upTo): void
    {
        if (!$events) return;
        $limitIdx = $upTo !== null ? array_search($upTo, $sequence, true) : false;

        // first time each status was reached, moving forward only
        $firstSeen = [];
        $bestIdx = -1;
        foreach ($events as $e) {
            $st = $map[$e['action']] ?? null;
            $at = self::eventTime($e['time'] ?? null);
            if (!$st || !$at) continue;
            // Inbound is OUR date (when the parcel actually reached the China warehouse, from the
            // sheet / staff). Speedaf's tracking usually goes live 1–2 days later, so its dates are
            // never used for booking or inbound — only for the steps after it.
            if (in_array($st, self::OWN_DATE_STATUSES, true)) continue;
            $idx = array_search($st, $sequence, true);
            if ($idx === false || $idx <= $bestIdx) continue;
            if ($limitIdx !== false && $idx > $limitIdx) continue;
            $bestIdx = $idx;
            $firstSeen[$st] = [$at, $e['message'] ?? ''];
        }
        if (!$firstSeen) return;

        $isAir = $order->shipment_type === 'air';
        $orderDates = [];
        foreach ($firstSeen as $status => [$at, $msg]) {
            $mainStatus = $isAir ? $status : (BulkScanController::$seaToMainStatus[$status] ?? $status);
            $row = OrderHistory::where('order_id', $order->id)->where('new_status', $status)->orderBy('id')->first();
            if ($row) {
                // only correct rows written automatically (sync / import), never a staff entry
                if ($row->changed_by === null && (string) $row->created_at !== $at->toDateTimeString()) {
                    DB::table('order_history')->where('id', $row->id)->update(['created_at' => $at]);
                }
            } else {
                OrderHistory::insert([
                    'order_id'        => $order->id,
                    'old_status'      => null,
                    'new_status'      => $status,
                    'tracking_number' => $order->speedaf_tracking_number,
                    'notes'           => 'From Speedaf tracking history: ' . $msg,
                    'changed_by'      => null,
                    'created_at'      => $at,
                ]);
            }
            if (isset(BulkScanController::$dateFieldMap[$mainStatus])) {
                $orderDates[BulkScanController::$dateFieldMap[$mainStatus]] = $at->toDateString();
            }
        }
        if ($orderDates) {
            DB::table('orders')->where('id', $order->id)->update($orderDates);
        }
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
