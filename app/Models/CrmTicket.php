<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class CrmTicket extends Model {
    protected $table = 'crm_tickets';
    protected $fillable = ['ticket_number','subject','description','category','priority','status','order_id','customer_id','created_by','assigned_to','resolved_at','closed_at','channel','satisfaction_rating','due_date'];
    protected $casts = ['resolved_at'=>'datetime','closed_at'=>'datetime','due_date'=>'datetime'];

    public function createdBy()  { return $this->belongsTo(User::class,'created_by'); }
    public function assignedTo() { return $this->belongsTo(User::class,'assigned_to'); }
    public function order()      { return $this->belongsTo(Order::class); }
    public function customer()   { return $this->belongsTo(Customer::class); }
    public function replies()    { return $this->hasMany(CrmTicketReply::class,'ticket_id')->orderBy('created_at'); }
    public function tasks()      { return $this->hasMany(CrmTicketTask::class,'ticket_id')->orderBy('created_at'); }
    public function attachments(){ return $this->hasMany(CrmTicketAttachment::class,'ticket_id')->latest(); }

    public static function ensureColumns(): void {
        try {
            if (!\App\Support\SchemaGuard::hasColumn('crm_tickets', 'channel')) {
                Schema::table('crm_tickets', function ($t) {
                    $t->string('channel', 30)->default('whatsapp')->after('category');
                    $t->unsignedTinyInteger('satisfaction_rating')->nullable()->after('closed_at');
                    $t->dateTime('due_date')->nullable()->after('satisfaction_rating');
                });
            }
            if (!\App\Support\SchemaGuard::hasTable('crm_ticket_tasks')) {
                Schema::create('crm_ticket_tasks', function ($t) {
                    $t->id();
                    $t->unsignedBigInteger('ticket_id');
                    $t->string('title', 255);
                    $t->dateTime('due_date')->nullable();
                    $t->boolean('is_completed')->default(false);
                    $t->unsignedBigInteger('assigned_to')->nullable();
                    $t->unsignedBigInteger('created_by')->nullable();
                    $t->timestamps();
                    $t->index('ticket_id');
                });
            }
            if (!\App\Support\SchemaGuard::hasTable('crm_ticket_attachments')) {
                Schema::create('crm_ticket_attachments', function ($t) {
                    $t->id();
                    $t->unsignedBigInteger('ticket_id');
                    $t->unsignedBigInteger('reply_id')->nullable();
                    $t->string('file_path');
                    $t->string('file_name');
                    $t->unsignedBigInteger('uploaded_by')->nullable();
                    $t->timestamps();
                    $t->index('ticket_id');
                });
            }
        } catch (\Throwable $e) {}
    }

    public static function generateNumber(): string {
        $year=date('Y'); $count=self::whereYear('created_at',$year)->count()+1;
        return 'TK-'.date('ymd').'-'.str_pad($count,3,'0',STR_PAD_LEFT);
    }
    public function getStatusColorAttribute(): string {
        return match($this->status){'open'=>'primary','in_progress'=>'info','pending'=>'warning','resolved'=>'success','closed'=>'secondary',default=>'secondary'};
    }
    public function getStatusLabelAttribute(): string {
        return match($this->status){'open'=>'🔵 Open','in_progress'=>'🟡 In Progress','pending'=>'🟠 Pending','resolved'=>'🟢 Resolved','closed'=>'⚫ Closed',default=>ucfirst($this->status)};
    }
    public function getPriorityColorAttribute(): string {
        return match($this->priority){'urgent'=>'danger','high'=>'warning','medium'=>'info','low'=>'secondary',default=>'secondary'};
    }
    public function getCategoryLabelAttribute(): string {
        return match($this->category){'order_issue'=>'📦 Order Issue','shipment_query'=>'🚢 Shipment Query','invoice_dispute'=>'🧾 Invoice Dispute','customer_complaint'=>'👤 Customer Complaint','system_issue'=>'💻 System Issue',default=>'❓ Other'};
    }
    public function getChannelIconAttribute(): string {
        return match($this->channel){'whatsapp'=>'bi-whatsapp','email'=>'bi-envelope-fill','phone'=>'bi-telephone-fill','chat'=>'bi-chat-dots-fill',default=>'bi-globe'};
    }
}
