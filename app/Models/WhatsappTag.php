<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsappTag extends Model
{
    protected $fillable = ['name', 'color'];
    public function conversations() { return $this->belongsToMany(WhatsappConversation::class, 'whatsapp_conversation_tag', 'tag_id', 'conversation_id'); }
}
