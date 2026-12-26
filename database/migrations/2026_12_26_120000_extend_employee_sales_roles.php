<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        // Use MySQL's complete definition so old enum indexes, defaults, collation
        // and nullability all survive. Append values only, never reorder or remove.
        $row = (array) DB::selectOne('SHOW CREATE TABLE users');
        $ddl = $row['Create Table'] ?? '';
        $line = collect(explode("\n", $ddl))->map(fn ($v) => trim($v))
            ->first(fn ($v) => str_starts_with($v, chr(96).'role'.chr(96).' '));
        if (!$line) {
            throw new RuntimeException('Employee role column not found.');
        }
        $definition = rtrim(substr($line, 7), ',');
        $required = ['sales_head','sales_manager'];
        $updated = $this->extend($definition, $required);
        if ($updated !== $definition) {
            DB::statement('ALTER TABLE users MODIFY COLUMN role '.$updated);
        }

        // Round trip both values using the actual post-migration column type.
        // No real employee record is inserted or changed.
        $type = DB::selectOne("SHOW COLUMNS FROM users LIKE 'role'")->Type;
        DB::statement('CREATE TEMPORARY TABLE cple_role_check (role '.$type.' NOT NULL)');
        try {
            foreach ($required as $role) {
                DB::table('cple_role_check')->insert(['role'=>$role]);
                if (DB::table('cple_role_check')->where('role',$role)->value('role') !== $role) {
                    throw new RuntimeException('Employee role round trip failed.');
                }
            }
        } finally {
            DB::statement('DROP TEMPORARY TABLE cple_role_check');
        }
        echo "CPLE MySQL role check passed: sales_head and sales_manager\n";
    }

    public function extend(string $definition, array $roles): string
    {
        if (preg_match("/^enum\((?:'[a-zA-Z0-9_ -]+'[,]?)+\)/i", $definition, $match)) {
            $enum = $match[0];
            $missing = array_filter($roles, fn ($role) => !str_contains($enum, "'".$role."'"));
            if (!$missing) return $definition;
            return substr($enum,0,-1).",'".implode("','",$missing)."')".substr($definition,strlen($enum));
        }
        if (preg_match('/^(var)?char\((\d+)\)/i', $definition, $match)) {
            return (int)$match[2] >= 13 ? $definition : 'varchar(64)'.substr($definition,strlen($match[0]));
        }
        throw new RuntimeException('Unrecognized employee role type. Existing values preserved.');
    }

    // Rolling back must not truncate roles already assigned to employees.
    public function down(): void {}
};
