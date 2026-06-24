<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class CrmTicket extends Model
{
    protected $table = 'crm_tickets';

    protected $fillable = [
        'ticket_number','subject','description','category',
        'priority','status','order_id','customer_id',
        'created_by','assigned_to','resolved_at','closed_at'
    ];

    protected $casts = [
        'resolved_at' => 'datetime',
        'closed_at'   => 'datetime',
    ];

    // Relationships
    public function createdBy()  { return $this->belongsTo(User::class, 'created_by'); }
    public function assignedTo() { return $this->belongsTo(User::class, 'assigned_to'); }
    public function order()      { return $this->belongsTo(Order::class); }
    public function customer()   { return $this->belongsTo(Customer::class); }
    public function replies()    { return $this->hasMany(CrmTicketReply::class, 'ticket_id')->orderBy('created_at'); }

    // Generate ticket number
    public static function generateNumber(): string
    {
        $year  = date('Y');
        $count = self::whereYear('created_at', $year)->count() + 1;
        return 'TKT-' . $year . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
    }

    // Status helpers
    public function getStatusColorAttribute(): string
    {
        return match($this->status) {
            'open'        => 'primary',
            'in_progress' => 'info',
            'pending'     => 'warning',
            'resolved'    => 'success',
            'closed'      => 'secondary',
            default       => 'secondary',
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return match($this->status) {
            'open'        => '🔵 Open',
            'in_progress' => '🟡 In Progress',
            'pending'     => '🟠 Pending',
            'resolved'    => '🟢 Resolved',
            'closed'      => '⚫ Closed',
            default       => ucfirst($this->status),
        };
    }

    public function getPriorityColorAttribute(): string
    {
        return match($this->priority) {
            'urgent' => 'danger',
            'high'   => 'warning',
            'medium' => 'info',
            'low'    => 'secondary',
            default  => 'secondary',
        };
    }

    public function getCategoryLabelAttribute(): string
    {
        return match($this->category) {
            'order_issue'       => '📦 Order Issue',
            'shipment_query'    => '🚢 Shipment Query',
            'invoice_dispute'   => '🧾 Invoice Dispute',
            'customer_complaint'=> '👤 Customer Complaint',
            'system_issue'      => '💻 System Issue',
            default             => '❓ Other',
        };
    }
}


// ─────────────────────────────────────────────
// CrmTicketReply Model (same file for reference)
// Create app/Models/CrmTicketReply.php separately
// ─────────────────────────────────────────────
