<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class EmailLog extends Model
{
    protected $fillable = [
        'status_key', 'order_id', 'customer_id', 'recipient', 'subject',
        'success', 'error_message', 'sent_by',
    ];

    protected $casts = ['success' => 'boolean'];

    public function order()    { return $this->belongsTo(Order::class); }
    public function customer() { return $this->belongsTo(Customer::class); }

    public static function ensureTable(): void
    {
        try {
            if (!Schema::hasTable('email_logs')) {
                Schema::create('email_logs', function ($t) {
                    $t->id();
                    $t->string('status_key', 50);
                    $t->unsignedBigInteger('order_id')->nullable();
                    $t->unsignedBigInteger('customer_id')->nullable();
                    $t->string('recipient');
                    $t->string('subject')->nullable();
                    $t->boolean('success')->default(true);
                    $t->text('error_message')->nullable();
                    $t->unsignedBigInteger('sent_by')->nullable();
                    $t->timestamps();
                    $t->index(['status_key', 'created_at']);
                });
            }
        } catch (\Throwable $e) {}
    }

    public function getStatusLabelAttribute(): string
    {
        return EmailTemplate::$statusLabels[$this->status_key] ?? ucwords(str_replace('_', ' ', $this->status_key));
    }
}
