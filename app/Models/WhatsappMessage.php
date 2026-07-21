<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsappMessage extends Model
{
    protected $fillable = [
        'conversation_id', 'sent_by', 'direction', 'wa_message_id',
        'type', 'body', 'media_url', 'status', 'failure_reason',
    ];

    public function conversation(): BelongsTo { return $this->belongsTo(WhatsappConversation::class, 'conversation_id'); }
    public function sender(): BelongsTo { return $this->belongsTo(User::class, 'sent_by'); }

    public function getStatusIconAttribute(): string {
        return match($this->status) {
            'sent'      => 'bi-check2',
            'delivered' => 'bi-check2-all',
            'read'      => 'bi-check2-all text-primary',
            'failed'    => 'bi-exclamation-circle text-danger',
            default     => 'bi-clock',
        };
    }
}
