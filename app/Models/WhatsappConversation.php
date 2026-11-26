<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class WhatsappConversation extends Model
{
    protected $fillable = [
        'wa_id', 'customer_name', 'customer_id', 'branch_id',
        'assigned_to', 'status', 'last_message_at', 'unread_count',
    ];

    protected $casts = ['last_message_at' => 'datetime'];

    public function messages(): HasMany { return $this->hasMany(WhatsappMessage::class, 'conversation_id')->orderBy('created_at'); }
    public function assignedAgent(): BelongsTo { return $this->belongsTo(User::class, 'assigned_to'); }
    public function customer(): BelongsTo { return $this->belongsTo(Customer::class, 'customer_id'); }
    public function lastMessage() { return $this->hasOne(WhatsappMessage::class, 'conversation_id')->latestOfMany(); }
    public function tags() { return $this->belongsToMany(WhatsappTag::class, 'whatsapp_conversation_tag', 'conversation_id', 'tag_id'); }
    public function notes() { return $this->hasMany(WhatsappNote::class, 'conversation_id')->latest(); }

    // Response time in minutes: first inbound message -> first outbound reply after it
    public function getFirstResponseMinutesAttribute(): ?int
    {
        $firstInbound = $this->messages->firstWhere('direction', 'inbound');
        if (!$firstInbound) return null;
        $firstReply = $this->messages->where('direction', 'outbound')->where('created_at', '>', $firstInbound->created_at)->sortBy('created_at')->first();
        if (!$firstReply) return null;
        return $firstInbound->created_at->diffInMinutes($firstReply->created_at);
    }

    public static function ensureTables(): void
    {
        try {
            if (!\App\Support\SchemaGuard::hasTable('whatsapp_conversations')) {
                Schema::create('whatsapp_conversations', function ($t) {
                    $t->id();
                    $t->string('wa_id')->unique();
                    $t->string('customer_name')->nullable();
                    $t->unsignedBigInteger('customer_id')->nullable();
                    $t->unsignedBigInteger('branch_id')->nullable();
                    $t->unsignedBigInteger('assigned_to')->nullable();
                    $t->enum('status', ['open', 'pending', 'closed'])->default('open');
                    $t->timestamp('last_message_at')->nullable();
                    $t->unsignedInteger('unread_count')->default(0);
                    $t->timestamps();
                    $t->index(['status', 'assigned_to']);
                });
            }
            if (!\App\Support\SchemaGuard::hasTable('whatsapp_messages')) {
                Schema::create('whatsapp_messages', function ($t) {
                    $t->id();
                    $t->unsignedBigInteger('conversation_id');
                    $t->unsignedBigInteger('sent_by')->nullable();
                    $t->enum('direction', ['inbound', 'outbound']);
                    $t->string('wa_message_id')->nullable()->unique();
                    $t->enum('type', ['text','image','document','audio','video','template','location','other'])->default('text');
                    $t->text('body')->nullable();
                    $t->string('media_url')->nullable();
                    $t->enum('status', ['queued','sent','delivered','read','failed'])->default('queued');
                    $t->text('failure_reason')->nullable();
                    $t->timestamps();
                    $t->index('conversation_id');
                });
            }
            if (!\App\Support\SchemaGuard::hasTable('whatsapp_tags')) {
                Schema::create('whatsapp_tags', function ($t) {
                    $t->id();
                    $t->string('name');
                    $t->string('color', 20)->default('#ff8300');
                    $t->timestamps();
                });
            }
            if (!\App\Support\SchemaGuard::hasTable('whatsapp_conversation_tag')) {
                Schema::create('whatsapp_conversation_tag', function ($t) {
                    $t->id();
                    $t->unsignedBigInteger('conversation_id');
                    $t->unsignedBigInteger('tag_id');
                    $t->timestamps();
                    $t->unique(['conversation_id', 'tag_id']);
                });
            }
            if (!\App\Support\SchemaGuard::hasTable('whatsapp_canned_replies')) {
                Schema::create('whatsapp_canned_replies', function ($t) {
                    $t->id();
                    $t->string('title');
                    $t->text('message');
                    $t->unsignedBigInteger('created_by')->nullable();
                    $t->timestamps();
                });
            }
            if (!\App\Support\SchemaGuard::hasTable('whatsapp_notes')) {
                Schema::create('whatsapp_notes', function ($t) {
                    $t->id();
                    $t->unsignedBigInteger('conversation_id');
                    $t->text('note');
                    $t->unsignedBigInteger('created_by')->nullable();
                    $t->timestamps();
                    $t->index('conversation_id');
                });
            }
        } catch (\Throwable $e) {}
    }
}
