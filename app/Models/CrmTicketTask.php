<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CrmTicketTask extends Model {
    protected $table = 'crm_ticket_tasks';
    protected $fillable = ['ticket_id','title','due_date','is_completed','assigned_to','created_by'];
    protected $casts = ['due_date'=>'datetime','is_completed'=>'boolean'];
    public function assignedTo() { return $this->belongsTo(User::class,'assigned_to'); }
    public function ticket()     { return $this->belongsTo(CrmTicket::class,'ticket_id'); }
}
