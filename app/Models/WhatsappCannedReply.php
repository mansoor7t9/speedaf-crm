<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsappCannedReply extends Model
{
    protected $fillable = ['title', 'message', 'created_by'];
    public function createdBy() { return $this->belongsTo(User::class, 'created_by'); }
}
