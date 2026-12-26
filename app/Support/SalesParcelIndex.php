<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Production uses MySQL without running migrations on deploy. */
final class SalesParcelIndex
{
    public static function ensure(): void
    {
        try {
            if (DB::getDriverName() !== 'mysql') return;
            // One attempt per instance per day, outside the response path.
            if (!Cache::store('file')->add('orders-sales-index-v1', true, 86400)) return;
            $indexes = collect(DB::select('SHOW INDEX FROM orders'))->groupBy('Key_name');
            $columns = ['assigned_to','shipment_type','deleted_at','updated_at','id'];
            foreach ($indexes as $rows) {
                if ($rows->sortBy('Seq_in_index')->pluck('Column_name')->take(5)->all() === $columns) return;
            }

            // Never fall back to a table copy or queue behind prolonged metadata locks.
            $timeout = (int) DB::selectOne('SELECT @@SESSION.lock_wait_timeout AS seconds_wait')->seconds_wait;
            try {
                DB::statement('SET SESSION lock_wait_timeout = 2');
                DB::statement('ALTER TABLE orders ADD INDEX orders_sales_feed_idx
                    (assigned_to, shipment_type, deleted_at, updated_at, id), ALGORITHM=INPLACE, LOCK=NONE');
            } finally {
                DB::statement("SET SESSION lock_wait_timeout = $timeout");
            }
        } catch (\Throwable $error) {
            report($error);
        }
    }
}
