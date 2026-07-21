<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CrmTicketAttachment extends Model {
    protected $table = 'crm_ticket_attachments';
    protected $fillable = ['ticket_id','reply_id','file_path','file_name','uploaded_by'];
    public function uploadedBy() { return $this->belongsTo(User::class,'uploaded_by'); }
    public function ticket()     { return $this->belongsTo(CrmTicket::class,'ticket_id'); }
    public function getIconAttribute(): string {
        $ext = strtolower(pathinfo($this->file_name, PATHINFO_EXTENSION));
        return match(true) {
            in_array($ext,['jpg','jpeg','png','gif','webp']) => 'bi-file-image',
            in_array($ext,['pdf']) => 'bi-file-earmark-pdf',
            in_array($ext,['doc','docx']) => 'bi-file-earmark-word',
            in_array($ext,['xls','xlsx']) => 'bi-file-earmark-excel',
            default => 'bi-file-earmark',
        };
    }
}
