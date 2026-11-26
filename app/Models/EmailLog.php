<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class EmailLog extends Model
{
    protected $fillable = [
        'order_id', 'order_number', 'shipment_type', 'status_trigger',
        'customer_name', 'customer_email', 'subject', 'sent_status',
        'error_message', 'sent_at',
    ];

    protected $casts = ['sent_at' => 'datetime'];

    public function order() { return $this->belongsTo(Order::class); }

    public function getDisplayTypeAttribute(): string
    {
        return EmailNotificationSetting::$displayMeta[$this->status_trigger]['type'] ?? 'General Info';
    }

    public function getDisplayColorAttribute(): string
    {
        return EmailNotificationSetting::$displayMeta[$this->status_trigger]['color'] ?? '#64748b';
    }

    public function getStatusLabelAttribute(): string
    {
        $catalog = EmailNotificationSetting::$catalog[$this->shipment_type] ?? [];
        return $catalog[$this->status_trigger]['label'] ?? ucwords(str_replace('_', ' ', $this->status_trigger ?? ''));
    }

    public static function ensureTable(): void
    {
        try {
            // If a previous broken deploy already created this table with an
            // incompatible schema (missing sent_status), drop and recreate it —
            // it's just a log table, safe to lose a handful of test rows.
            if (\App\Support\SchemaGuard::hasTable('email_logs') && !\App\Support\SchemaGuard::hasColumn('email_logs', 'sent_status')) {
                Schema::drop('email_logs');
            }

            if (!\App\Support\SchemaGuard::hasTable('email_logs')) {
                Schema::create('email_logs', function ($t) {
                    $t->id();
                    $t->unsignedBigInteger('order_id')->nullable();
                    $t->string('order_number')->nullable();
                    $t->enum('shipment_type', ['air', 'sea'])->nullable();
                    $t->string('status_trigger', 50)->nullable();
                    $t->string('customer_name')->nullable();
                    $t->string('customer_email')->nullable();
                    $t->string('subject')->nullable();
                    $t->enum('sent_status', ['sent', 'failed', 'skipped'])->default('sent');
                    $t->text('error_message')->nullable();
                    $t->timestamp('sent_at')->nullable();
                    $t->timestamps();
                    $t->index(['shipment_type', 'status_trigger']);
                    $t->index('order_id');
                });
            }
        } catch (\Throwable $e) {}
    }
}
