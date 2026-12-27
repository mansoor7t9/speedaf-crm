<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderHistory;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Follows TCS (last mile) the same way SpeedafStatusUpdater follows Speedaf.
 *
 * Uses the same public lookup the tcsexpress.com tracking page uses (no login), and when TCS shows
 * the consignment as delivered, marks the CRM order Delivered with TCS's "received by" name.
 * Only orders in Last Mile (departed_for_tcs) with a TCS consignment number are checked.
 */
class TcsTrackingService
{
    public const ENDPOINT = 'https://www.tcsexpress.com/apibridge';

    protected int $timeout = 15;
    protected int $retries = 1;

    public function setTimeouts(int $timeout, int $retries): void
    {
        $this->timeout = $timeout;
        $this->retries = $retries;
    }

    public static function ensureColumns(): void
    {
        Order::ensureStatusColumn();
        Order::ensureSelfReceiveColumns();
        try {
            if (!\App\Support\SchemaGuard::hasColumn('orders', 'tcs_checked_at')) {
                Schema::table('orders', function ($t) {
                    $t->timestamp('tcs_checked_at')->nullable();
                    $t->string('tcs_last_event', 500)->nullable();
                    $t->string('tcs_last_event_at', 40)->nullable();
                });
            }
            if (!\App\Support\SchemaGuard::hasColumn('orders', 'tcs_events')) {
                Schema::table('orders', fn ($t) => $t->longText('tcs_events')->nullable());
            }
        } catch (\Throwable $e) {
            Log::warning('TcsTrackingService ensureColumns failed: ' . $e->getMessage());
        }
    }

    /** Orders in Last Mile that have a TCS consignment number. */
    public static function activeQuery()
    {
        return Order::with('customer')
            ->where('status', 'departed_for_tcs')
            ->whereNotNull('tcs_tracking_number')
            ->where('tcs_tracking_number', '!=', '')
            ->where(fn ($q) => $q->whereNull('local_courier')->orWhere('local_courier', '')->orWhere('local_courier', 'TCS'));
    }

    /**
     * Ask TCS about one consignment.
     *
     * @return array|null null = TCS unreachable / no usable answer.
     *   Otherwise ['found'=>bool, 'delivered'=>bool, 'received_by'=>?string, 'delivered_at'=>?Carbon,
     *              'events'=>[['time'=>,'message'=>,'received_by'=>]...] (oldest first), 'last_message'=>?string, 'last_time'=>?string]
     */
    public function track(string $consignment): ?array
    {
        $cn = trim($consignment);
        if ($cn === '') return null;

        try {
            $res = \App\Support\CourierCircuit::request('tcs', fn()=>Http::connectTimeout(min(4, max(1,$this->timeout)))->timeout($this->timeout)->retry($this->retries, 500, throw: false)
                ->withHeaders([
                    'Origin'     => 'https://www.tcsexpress.com',
                    'Referer'    => 'https://www.tcsexpress.com/track',
                    'User-Agent' => 'Mozilla/5.0 (compatible; CPLE-CRM)',
                ])
                ->asJson()->acceptJson()
                ->post(self::ENDPOINT, ['body' => [
                    'url' => 'trackapinew', 'type' => 'GET', 'headers' => new \stdClass(), 'payload' => new \stdClass(),
                    'param' => 'consignee=' . $cn,
                ]]));
            if (!$res || !$res->ok()) return null;
            $json = $res->json();
        } catch (\Throwable $e) {
            Log::warning('TCS tracking request failed', ['cn' => $cn, 'error' => $e->getMessage()]);
            return null;
        }

        return self::parse($json, $cn);
    }

    /** Pure parser (unit-testable). Matches the consignment number exactly: the lookup also matches reference numbers. */
    public static function parse($json, string $cn): ?array
    {
        if (!is_array($json) || !array_key_exists('responseData', $json)) return null;
        $d = $json['responseData'];
        if (!is_array($d)) return ['found' => false, 'delivered' => false, 'received_by' => null, 'delivered_at' => null, 'events' => [], 'last_message' => null, 'last_time' => null];

        $norm = fn ($v) => strtoupper(preg_replace('/\s+/', '', (string) $v));
        $want = $norm($cn);
        $mine = fn ($row) => is_array($row) && $norm($row['consignmentno'] ?? '') === $want;

        $info   = array_values(array_filter((array) ($d['shipmentinfo'] ?? []), $mine));
        $checks = array_values(array_filter((array) ($d['checkpoints'] ?? []), $mine));
        $deliv  = array_values(array_filter((array) ($d['deliveryinfo'] ?? []), $mine));

        if (!$info && !$checks && !$deliv) {
            return ['found' => false, 'delivered' => false, 'received_by' => null, 'delivered_at' => null, 'events' => [], 'last_message' => null, 'last_time' => null];
        }

        $events = [];
        foreach ($checks as $c) {
            $events[] = ['time' => $c['datetime'] ?? null, 'message' => trim((string) ($c['status'] ?? '')), 'received_by' => self::clean($c['recievedby'] ?? null)];
        }
        foreach ($deliv as $c) {
            $events[] = ['time' => $c['datetime'] ?? null, 'message' => trim((string) ($c['status'] ?? '')), 'received_by' => self::clean($c['recievedby'] ?? null), 'code' => $c['code'] ?? null];
        }
        usort($events, fn ($a, $b) => (self::parseTime($a['time'])?->timestamp ?? 0) <=> (self::parseTime($b['time'])?->timestamp ?? 0));

        $delivered = null;
        foreach ($events as $e) {
            $m = strtolower($e['message']);
            $isDelivered = (($e['code'] ?? null) === 'OK' && $m === 'delivered')
                || (str_contains($m, 'delivered') && !preg_match('/undeliver|not delivered|attempt/', $m));
            if ($isDelivered) { $delivered = $e; }   // keep the latest delivered scan
        }

        $last = $events ? end($events) : null;
        $receivedBy = $delivered['received_by'] ?? null;
        if (!$receivedBy && !empty($d['shipmentsummary']) && preg_match('/Signed By:\s*(.+)/i', (string) $d['shipmentsummary'], $m)) {
            $receivedBy = self::clean($m[1]);
        }

        return [
            'found'        => true,
            'delivered'    => $delivered !== null,
            'received_by'  => $receivedBy,
            'delivered_at' => $delivered ? self::parseTime($delivered['time']) : null,
            'events'       => $events,
            'last_message' => $last['message'] ?? null,
            'last_time'    => $last['time'] ?? null,
        ];
    }

    protected static function clean($v): ?string
    {
        $v = trim(preg_replace('/\s+/', ' ', (string) $v));
        return $v === '' ? null : $v;
    }

    /** "Saturday Nov 07, 2026 18:02" */
    public static function parseTime(?string $t): ?Carbon
    {
        if (!$t) return null;
        $t = trim(preg_replace('/\s+/', ' ', $t));
        foreach (['l M d, Y H:i', 'D M d, Y H:i', 'M d, Y H:i'] as $fmt) {
            try {
                $c = Carbon::createFromFormat($fmt, $t);
                if ($c) return $c;
            } catch (\Throwable $e) {}
        }
        try {
            return Carbon::parse($t);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Check a set of Last Mile orders. Delivered at TCS => CRM Delivered.
     *
     * @return array{checked:int, delivered:int, unreachable:int, changes:array}
     */
    public function refresh(Collection $orders, bool $dryRun = false): array
    {
        self::ensureColumns();
        $stats = ['checked' => 0, 'delivered' => 0, 'unreachable' => 0, 'changes' => []];
        foreach ($orders as $order) {
            $r = $this->apply($order, $this->track((string) $order->tcs_tracking_number), $dryRun);
            $stats['checked']++;
            if ($r === 'delivered') {
                $stats['delivered']++;
                $stats['changes'][] = [$order->order_number, $order->tcs_tracking_number, 'departed_for_tcs', 'delivered', (string) ($order->received_name ?? '')];
            } elseif ($r === 'unreachable') {
                $stats['unreachable']++;
            }
        }
        return $stats;
    }

    /** Refresh one order live if it hasn't been checked in the last $minutes (public tracking page). */
    public function refreshIfStale(Order $order, int $minutes = 10): void
    {
        if ($order->status !== 'departed_for_tcs' || !$order->tcs_tracking_number) return;
        if ($order->local_courier && strtoupper($order->local_courier) !== 'TCS') return;
        self::ensureColumns();
        $order = $order->fresh();
        $checked = $order->tcs_checked_at ? Carbon::parse($order->tcs_checked_at) : null;
        if ($checked && $checked->gt(now()->subMinutes($minutes))) return;
        $this->setTimeouts(6, 0);
        $this->refresh(collect([$order]));
    }


    /**
     * Page-load safety net (no cron needed): check Last Mile orders whose TCS lookup is older than $minutes.
     * tcs_checked_at is stamped BEFORE asking TCS, so an unreachable TCS only costs one short attempt per window.
     *
     * @return int number of orders that became Delivered
     */
    public function refreshStale(int $max = 8, int $minutes = 10): int
    {
        self::ensureColumns();
        try {
            $orders = self::activeQuery()
                ->where(fn ($q) => $q->whereNull('tcs_checked_at')->orWhere('tcs_checked_at', '<', now()->subMinutes($minutes)))
                ->orderBy('tcs_checked_at')->limit($max)->get();
        } catch (\Throwable $e) {
            return 0;
        }
        if ($orders->isEmpty()) return 0;
        DB::table('orders')->whereIn('id', $orders->pluck('id'))->update(['tcs_checked_at' => now()]);
        $this->setTimeouts(5, 0);
        return $this->refresh($orders)['delivered'];
    }

    /** @return 'delivered'|'same'|'unreachable' */
    public function apply(Order $order, ?array $r, bool $dryRun = false): string
    {
        if ($r === null) return 'unreachable';
        if (!$dryRun) {
            $base = ['tcs_checked_at' => now()];
            if ($r['found']) {
                $base['tcs_last_event']    = mb_substr((string) ($r['last_message'] ?? ''), 0, 500);
                $base['tcs_last_event_at'] = $r['last_time'];
                $base['tcs_events']        = json_encode($r['events'], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
            }
            DB::table('orders')->where('id', $order->id)->update($base);
        }

        if (!$r['found'] || !$r['delivered']) return 'same';
        if ($dryRun) {
            $order->received_name = $r['received_by'];
            return 'delivered';
        }

        $at = $r['delivered_at'] ?? now();
        $name = $r['received_by'] ?: 'Receiver (TCS)';
        DB::table('orders')->where('id', $order->id)->update([
            'status'        => 'delivered',
            'delivery_date' => $at->toDateString(),
            'received_name' => mb_substr($name, 0, 120),
            'self_received' => false,
        ] + ($order->shipment_type === 'sea' ? ['sea_status' => 'delivered'] : []));
        OrderHistory::insert([
            'order_id'        => $order->id,
            'old_status'      => $order->status,
            'new_status'      => 'delivered',
            'tracking_number' => $order->tcs_tracking_number,
            'notes'           => 'Auto-updated from TCS tracking: delivered' . ($r['received_by'] ? ' to ' . $r['received_by'] : ''),
            'changed_by'      => null,
            'created_at'      => $at,
        ]);
        $order->received_name = $name;

        try {
            if ($at->gt(now()->subDays(2))) {
                ShipmentNotificationService::notify($order->fresh(), 'delivered');
            }
        } catch (\Throwable $e) {
            Log::error('Notification failed during TCS auto-delivery', ['order_id' => $order->id, 'error' => $e->getMessage()]);
        }
        return 'delivered';
    }
}
