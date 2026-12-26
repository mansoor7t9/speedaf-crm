<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/**
 * One Speedaf tracking number of an Air order that was shipped as several separate
 * cartons (one Chinese tracking, 10-200 Speedaf numbers). The order keeps its single
 * CPLE number; its status follows the slowest carton.
 */
class OrderCarton extends Model
{
    use ScopesSalesParcels;

    protected $table = 'order_cartons';
    protected $fillable = ['order_id', 'speedaf_tracking_number', 'status', 'last_event', 'last_event_at', 'checked_at', 'history'];
    protected $casts = ['checked_at' => 'datetime', 'history' => 'array'];

    public static function ensureTable(): void
    {
        try {
            if (!\App\Support\SchemaGuard::hasTable('order_cartons')) {
                Schema::create('order_cartons', function ($t) {
                    $t->id();
                    $t->unsignedBigInteger('order_id')->index();
                    $t->string('speedaf_tracking_number', 60);
                    $t->string('status', 40)->nullable();
                    $t->string('last_event', 500)->nullable();
                    $t->string('last_event_at', 40)->nullable();
                    $t->timestamp('checked_at')->nullable();
                    $t->timestamps();
                    $t->unique(['order_id', 'speedaf_tracking_number']);
                });
            }
            if (!\App\Support\SchemaGuard::hasColumn('order_cartons', 'history')) {
                Schema::table('order_cartons', fn ($t) => $t->longText('history')->nullable());
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('OrderCarton::ensureTable failed: ' . $e->getMessage());
        }
    }

    /** "A1\nA2, A3 A4" -> ['A1','A2','A3','A4'] (upper-cased, de-duplicated, order kept). */
    public static function parseList(?string $raw): array
    {
        $parts = preg_split('/[\s,;|]+/', (string) $raw, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $out = [];
        foreach ($parts as $p) {
            $p = strtoupper(mb_substr(trim($p), 0, 60));
            if ($p !== '') $out[$p] = $p;
        }
        return array_values($out);
    }

    /**
     * Make the order's carton rows match $numbers. Fewer than 2 numbers = a normal single-parcel
     * order, so any carton rows are removed. Existing rows (and their progress) are kept.
     */
    public static function syncFor(Order $order, array $numbers): void
    {
        self::ensureTable();
        $numbers = array_values(array_unique($numbers));
        if (count($numbers) < 2) {
            self::where('order_id', $order->id)->delete();
            return;
        }
        self::where('order_id', $order->id)->whereNotIn('speedaf_tracking_number', $numbers)->delete();
        $have = self::where('order_id', $order->id)->pluck('speedaf_tracking_number')->all();
        foreach (array_diff($numbers, $have) as $n) {
            self::create(['order_id' => $order->id, 'speedaf_tracking_number' => $n]);
        }
    }

    /** @return array<int,int> order_id => number of cartons (only orders with 2+). */
    public static function countsFor(iterable $orderIds): array
    {
        try {
            self::ensureTable();
            $ids = collect($orderIds)->unique()->values()->all();
            if (!$ids) return [];
            return self::whereIn('order_id', $ids)->selectRaw('order_id, COUNT(*) c')->groupBy('order_id')
                ->havingRaw('COUNT(*) > 1')->pluck('c', 'order_id')->map(fn ($c) => (int) $c)->all();
        } catch (\Throwable $e) {
            return [];
        }
    }
}
