<?php

namespace App\Support;

use Illuminate\Support\Facades\Schema;

/**
 * The ensure*() helpers (no migrations run on Railway) used to ask the database
 * "does this column exist?" once per column, on every request: 20-40 information_schema
 * queries per page, 22 of 37 on the public tracking API. This asks once per table per
 * request and remembers only positive answers, so a missing column is still re-checked
 * for real (and created) exactly as before.
 */
class SchemaGuard
{
    /** @var array<string, array<string, true>> */
    private static array $columns = [];
    /** @var array<string, true> */
    private static array $loaded = [];
    /** @var array<string, true> */
    private static array $tables = [];

    public static function hasColumn(string $table, string $column): bool
    {
        if (isset(self::$columns[$table][$column])) {
            return true;
        }
        if (!isset(self::$loaded[$table])) {
            try {
                foreach (Schema::getColumnListing($table) as $c) {
                    self::$columns[$table][$c] = true;
                }
                self::$loaded[$table] = true;
            } catch (\Throwable $e) {
                return Schema::hasColumn($table, $column);
            }
            if (isset(self::$columns[$table][$column])) {
                return true;
            }
        }
        // Not seen: ask for real (the column may have just been added).
        if (Schema::hasColumn($table, $column)) {
            self::$columns[$table][$column] = true;
            return true;
        }
        return false;
    }

    public static function hasTable(string $table): bool
    {
        if (isset(self::$tables[$table])) {
            return true;
        }
        if (Schema::hasTable($table)) {
            self::$tables[$table] = true;
            return true;
        }
        return false;
    }

    /** For tests: forget everything remembered so far. */
    public static function reset(): void
    {
        self::$columns = self::$loaded = self::$tables = [];
    }
}
