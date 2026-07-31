<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class SeaCostingItem extends Model
{
    protected $fillable = ['query_id','goods_name','pieces','cartons','gross_weight','cbm','value'];
    protected $casts = ['gross_weight' => 'decimal:2', 'cbm' => 'decimal:3', 'value' => 'decimal:2'];

    public function costingQuery() { return $this->belongsTo(SeaCostingQuery::class, 'query_id'); }

    public static function ensureTable(): void
    {
        try {
            if (!Schema::hasTable('sea_costing_items')) {
                Schema::create('sea_costing_items', function ($t) {
                    $t->id();
                    $t->unsignedBigInteger('query_id');
                    $t->string('goods_name');
                    $t->integer('pieces')->default(0);
                    $t->integer('cartons')->default(0);
                    $t->decimal('gross_weight', 12, 2)->default(0);
                    $t->decimal('cbm', 12, 3)->default(0);
                    $t->decimal('value', 14, 2)->default(0);
                    $t->timestamps();
                    $t->index('query_id');
                });
            }
        } catch (\Throwable $e) {}
    }
}
