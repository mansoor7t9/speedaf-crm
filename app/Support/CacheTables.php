<?php

namespace App\Support;

use Illuminate\Support\Facades\Schema;

/**
 * Railway deploys never run `php artisan migrate`, so the `cache` table used by the
 * database cache store (rate limiting, webhook diagnostics) may not exist. Follows the
 * project's ensure*() pattern: create it lazily the first time it's needed.
 */
class CacheTables
{
    public static function ensure(): void
    {
        try {
            if (config('cache.default') !== 'database') {
                return;
            }
            $table = config('cache.stores.database.table', 'cache');
            if (!\App\Support\SchemaGuard::hasTable($table)) {
                Schema::create($table, function ($t) {
                    $t->string('key')->primary();
                    $t->mediumText('value');
                    $t->integer('expiration')->index();
                });
            }
            $locks = config('cache.stores.database.lock_table', 'cache_locks');
            if (!\App\Support\SchemaGuard::hasTable($locks)) {
                Schema::create($locks, function ($t) {
                    $t->string('key')->primary();
                    $t->string('owner');
                    $t->integer('expiration')->index();
                });
            }
        } catch (\Throwable $e) {
            // never let this break a request
        }
    }
}
