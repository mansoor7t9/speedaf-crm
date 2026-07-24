<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsappNote extends Model
{
    protected $fillable = ['conversation_id', 'note', 'created_by'];
    public function createdBy() { return $this->belongsTo(User::class, 'created_by'); }
    public function conversation() { return $this->belongsTo(WhatsappConversation::class, 'conversation_id'); }
}
