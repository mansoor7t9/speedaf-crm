<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class SeaCostingActivity extends Model
{
    protected $fillable = ['query_id','action','notes','user_id'];

    public function user() { return $this->belongsTo(User::class, 'user_id'); }

    public static function log(int $queryId, string $action, ?string $notes = null): void
    {
        try {
            self::create(['query_id' => $queryId, 'action' => $action, 'notes' => $notes, 'user_id' => auth()->id()]);
        } catch (\Throwable $e) {}
    }

    public static function ensureTable(): void
    {
        try {
            if (!\App\Support\SchemaGuard::hasTable('sea_costing_activities')) {
                Schema::create('sea_costing_activities', function ($t) {
                    $t->id();
                    $t->unsignedBigInteger('query_id');
                    $t->string('action');
                    $t->text('notes')->nullable();
                    $t->unsignedBigInteger('user_id')->nullable();
                    $t->timestamps();
                    $t->index('query_id');
                });
            }
        } catch (\Throwable $e) {}
    }
}
