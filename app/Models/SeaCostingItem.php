<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class SeaCostingItem extends Model
{
    protected $fillable = [
        'query_id','goods_name','quantity','gross_weight','cbm','value',
        'purpose_of_use','material','packing_list_path','product_picture_path',
        // kept for backward compatibility with rows created before this change
        'pieces','cartons',
    ];
    protected $casts = ['gross_weight' => 'decimal:2', 'cbm' => 'decimal:3', 'value' => 'decimal:2'];

    public function costingQuery() { return $this->belongsTo(SeaCostingQuery::class, 'query_id'); }

    public static function ensureTable(): void
    {
        try {
            if (!\App\Support\SchemaGuard::hasTable('sea_costing_items')) {
                Schema::create('sea_costing_items', function ($t) {
                    $t->id();
                    $t->unsignedBigInteger('query_id');
                    $t->string('goods_name');
                    $t->integer('quantity')->default(0);
                    $t->decimal('gross_weight', 12, 2)->default(0);
                    $t->decimal('cbm', 12, 3)->default(0);
                    $t->decimal('value', 14, 2)->default(0);
                    $t->string('purpose_of_use')->nullable();
                    $t->string('material')->nullable();
                    $t->string('packing_list_path')->nullable();
                    $t->string('product_picture_path')->nullable();
                    // legacy columns kept nullable for older rows, no longer collected on new items
                    $t->integer('pieces')->default(0);
                    $t->integer('cartons')->default(0);
                    $t->timestamps();
                    $t->index('query_id');
                });
            }
            // Migrate tables created before this change
            if (!\App\Support\SchemaGuard::hasColumn('sea_costing_items', 'quantity')) {
                Schema::table('sea_costing_items', function ($t) {
                    $t->integer('quantity')->default(0)->after('goods_name');
                    $t->string('purpose_of_use')->nullable();
                    $t->string('material')->nullable();
                    $t->string('packing_list_path')->nullable();
                    $t->string('product_picture_path')->nullable();
                });
            }
        } catch (\Throwable $e) {}
    }
}
