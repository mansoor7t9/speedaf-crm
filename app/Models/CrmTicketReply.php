<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class CrmTicketReply extends Model
{
    protected $table = 'crm_ticket_replies';
    public $timestamps = false;
    protected $casts = ['created_at' => 'datetime'];
    const CREATED_AT = 'created_at';

    protected $fillable = [
        'ticket_id','message','is_internal',
        'old_status','new_status','created_by'
    ];

    public function ticket()    { return $this->belongsTo(CrmTicket::class, 'ticket_id'); }
    public function createdBy() { return $this->belongsTo(User::class, 'created_by'); }
}
