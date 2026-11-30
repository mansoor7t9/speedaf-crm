<?php

namespace App\Services;

use App\Http\Controllers\BulkScanController;
use App\Models\Order;
use App\Models\OrderCarton;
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
        Order::ensureStatusColumn();
        try {
            if (!\App\Support\SchemaGuard::hasColumn('orders', 'speedaf_checked_at')) {
                Schema::table('orders', function ($t) {
                    $t->timestamp('speedaf_checked_at')->nullable();
                    $t->string('speedaf_last_event', 500)->nullable();
                    $t->string('speedaf_last_event_at', 40)->nullable();
                });
            }
            if (!\App\Support\SchemaGuard::hasColumn('orders', 'speedaf_events')) {
                Schema::table('orders', fn ($t) => $t->longText('speedaf_events')->nullable());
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
            ->whereNotIn('status', ['delivered', 'cancelled'])
            // air stops at KHI WH: Payment / Last Mile / Delivered are updated by hand
            ->where(fn ($q) => $q->where('shipment_type', 'sea')->orWhereNotIn('status', config('speedaf.air_stop_statuses', [])));
    }

    /** Which CRM status does one Speedaf scan stand for? (wording first, numeric code as fallback) */
    public function statusForEvent(array $e, array $map, bool $isAir): ?string
    {
        if ($isAir) {
            $text = trim(($e['message'] ?? '') . ' ' . ($e['actionName'] ?? ''));
            if ($text !== '') {
                foreach (config('speedaf.air_text_rules', []) as $regex => $status) {
                    if (@preg_match($regex, $text)) return $status;
                }
            }
        }
        return $map[(string) ($e['action'] ?? '')] ?? null;
    }

    /**
     * Scans oldest → newest with their CRM status. "customs_auto" (Speedaf's own "Customs Clearance
     * in Progress", used on both sides of the border) becomes China's Clearance or Pakistan's Customs
     * by order only: seen before Flight Departed → China Clearance; after Flight Departed / Arrived → PK Customs.
     *
     * @return array<int, array{0:array,1:?string}>
     */
    public function resolveEvents(array $events, array $map, bool $isAir): array
    {
        $out = [];
        $seenFlight = false;
        foreach ($events as $e) {
            $st = $this->statusForEvent($e, $map, $isAir);
            if ($st === 'customs_auto') {
                $st = $seenFlight ? 'customs' : 'clearance_in_process';
            }
            if (in_array($st, ['flight_departed', 'flight_arrived', 'customs', 'khi_warehouse'], true)) {
                $seenFlight = true;
            }
            $out[] = [$e, $st];
        }
        return $out;
    }

    /**
     * Furthest status Speedaf's scans have reached (so a late or missing scan can't hold a parcel back),
     * with the time / wording of the first scan that reached it.
     *
     * @return array{0:?string,1:?string,2:?string}
     */
    protected function furthestStatus(array $events, array $map, array $sequence): array
    {
        $best = [null, null, null];
        $bestIdx = -1;
        foreach ($this->resolveEvents($events, $map, true) as [$e, $st]) {
            if (!$st || in_array($st, self::OWN_DATE_STATUSES, true)) continue;
            $idx = array_search($st, $sequence, true);
            if ($idx === false || $idx <= $bestIdx) continue;
            $bestIdx = $idx;
            $best = [$st, $e['time'] ?? null, $e['message'] ?? ''];
        }
        return $best;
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

        // Air orders shipped as several cartons (2+ Speedaf numbers) follow their slowest carton.
        $multiCounts = OrderCarton::countsFor($orders->pluck('id'));
        if ($multiCounts) {
            [$multi, $orders] = $orders->partition(fn ($o) => $o->shipment_type === 'air' && isset($multiCounts[$o->id]));
            foreach ($multi as $order) {
                $stats['checked']++;
                $r = $this->refreshMulti($order, $dryRun);
                if ($r === 'updated') {
                    $stats['updated']++;
                    $stats['changes'][] = [$order->order_number, 'x' . $multiCounts[$order->id] . ' cartons', $order->getOriginal('status'), $order->status, ''];
                } elseif ($r === 'skipped') {
                    $stats['skipped']++;
                }
            }
            if ($orders->isEmpty()) return $stats;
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

    /**
     * Several Speedaf numbers on one order: every carton is read from Speedaf, its own furthest step is
     * stored, and the ORDER moves only as far as its slowest carton (forward only, so a manual move
     * ahead is never pulled back). Cartons already at the stop status are not asked again.
     *
     * @return 'updated'|'skipped'|'same'|'none'
     */
    protected function refreshMulti(Order $order, bool $dryRun = false): string
    {
        $cartons  = OrderCarton::where('order_id', $order->id)->get();
        $stop     = config('speedaf.air_stop_statuses', []);
        $sequence = config('speedaf.air_status_order', []);
        $map      = config('speedaf.air_action_map', []);

        $todo = $cartons->filter(fn ($c) => !in_array($c->status, $stop, true));
        $found = [];
        if ($todo->isNotEmpty()) {
            foreach ($this->speedaf->track($todo->pluck('speedaf_tracking_number')->all()) as $k => $v) {
                $found[strtoupper(trim((string) $k))] = $v;
            }
        }

        $slowIdx = PHP_INT_MAX; $slowLatest = null; $slowKnown = false;
        foreach ($cartons as $c) {
            $latest = $found[strtoupper(trim($c->speedaf_tracking_number))] ?? null;
            $status = $c->status;
            if ($latest !== null) {
                if (!empty($latest['events'])) {
                    [$st] = $this->furthestStatus($latest['events'], $map, $sequence);
                    if ($st) $status = $st;
                }
                // first time this carton reached each step (forward only) - the website draws its own timeline from it
                $hist = [];
                $best = -1;
                foreach ($this->resolveEvents($latest['events'] ?? [], $map, true) as [$e, $st]) {
                    $at = self::eventTime($e['time'] ?? null);
                    if (!$st || !$at || in_array($st, self::OWN_DATE_STATUSES, true)) continue;
                    $ix = array_search($st, $sequence, true);
                    if ($ix === false || $ix <= $best) continue;
                    $best = $ix;
                    $hist[$st] = $at->toDateTimeString();
                }
                if (!$dryRun) {
                    $c->update([
                        'history'       => $hist ?: $c->history,
                        'status'        => $status,
                        'last_event'    => mb_substr((string) ($latest['message'] ?: ($latest['actionName'] ?? '')), 0, 500),
                        'last_event_at' => $latest['time'] ?? null,
                        'checked_at'    => now(),
                    ]);
                }
            }
            $idx = $status === null ? -1 : (array_search($status, $sequence, true) === false ? -1 : array_search($status, $sequence, true));
            if ($idx < $slowIdx || ($idx === $slowIdx && !$slowKnown && $latest !== null)) {
                $slowIdx = $idx; $slowLatest = $latest; $slowKnown = $latest !== null;
            }
        }

        if (!$slowKnown || $slowLatest === null) {
            if (!$dryRun) DB::table('orders')->where('id', $order->id)->update(['speedaf_checked_at' => now()]);
            return 'none';
        }
        return $this->apply($order, $slowLatest, $dryRun);
    }

    /**
     * Air orders that have not been checked for $minutes (oldest first), refreshed in one Speedaf call.
     * Used by the Air Orders page so it never lags behind what a customer sees on the website.
     *
     * @return array{checked:int, updated:int, skipped:int, changes:array}
     */
    public function refreshStaleBatch(int $limit = 40, int $minutes = 10): array
    {
        self::ensureColumns();
        $orders = self::activeQuery()
            ->where('shipment_type', 'air')
            ->where(fn ($q) => $q->whereNull('speedaf_checked_at')->orWhere('speedaf_checked_at', '<', now()->subMinutes($minutes)))
            ->orderByRaw('speedaf_checked_at IS NOT NULL')->orderBy('speedaf_checked_at')
            ->limit($limit)->get();
        if ($orders->isEmpty()) {
            return ['checked' => 0, 'updated' => 0, 'skipped' => 0, 'changes' => []];
        }
        $this->speedaf->setTimeouts(8, 0);
        return $this->refresh($orders);
    }

    /** Refresh one order live if it hasn't been checked in the last $minutes. */
    public function refreshIfStale(Order $order, int $minutes = 10): void
    {
        self::ensureColumns();
        if (!$order->speedaf_tracking_number || in_array($order->status, ['delivered', 'cancelled'], true)) {
            return;
        }
        if ($order->shipment_type !== 'sea' && in_array($order->status, config('speedaf.air_stop_statuses', []), true)) {
            return;   // air: Speedaf is not followed beyond KHI WH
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
        $mapped = null; $eventAt = null; $eventMsg = null;
        if ($isAir && !empty($latest['events'])) {
            [$mapped, $eventAt, $eventMsg] = $this->furthestStatus($latest['events'], $map, $sequence);
        } else {
            $mapped = $map[$latest['action']] ?? null;
        }
        if (in_array($mapped, self::OWN_DATE_STATUSES, true)) {
            $mapped = null; // Speedaf never decides booking/inbound
        }
        $current  = $isAir ? $order->status : ($order->sea_status ?? 'pending');

        $base = [
            'speedaf_checked_at'    => now(),
            'speedaf_last_event'    => mb_substr((string) ($latest['message'] ?: ($latest['actionName'] ?? '')), 0, 500),
            'speedaf_last_event_at' => $latest['time'] ?? null,
        ];
        if (!empty($latest['events']) && \App\Support\SchemaGuard::hasColumn('orders', 'speedaf_events')) {
            $base['speedaf_events'] = json_encode($latest['events'], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        }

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
        $eventDate = self::eventTime($eventAt ?: ($latest['time'] ?? null)) ?? now();
        if (isset(BulkScanController::$dateFieldMap[$mapped])) {
            $update[BulkScanController::$dateFieldMap[$mapped]] = $eventDate->toDateString();
        }
        DB::table('orders')->where('id', $order->id)->update($update);

        OrderHistory::insert([
            'order_id'        => $order->id,
            'old_status'      => $current,
            'new_status'      => $mapped,
            'tracking_number' => $order->speedaf_tracking_number,
            'notes'           => 'Auto-updated from Speedaf tracking: ' . ($eventMsg ?: ($latest['message'] ?: ($latest['actionName'] ?? ''))),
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
        $isAir = $order->shipment_type === 'air';

        // first time each status was reached, moving forward only
        $firstSeen = [];
        $bestIdx = -1;
        foreach ($this->resolveEvents($events, $map, $isAir) as [$e, $st]) {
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
