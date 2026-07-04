<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Complaint extends Model
{
    protected $fillable = [
        'customer_name','mobile','whatsapp','tracking_number',
        'complaint_type','platform_name','branch_id','issue_description',
        'assigned_to','status','resolution_notes','status_changed_at',
        'assigned_at','created_by','is_priority'
    ];

    protected $casts = [
        'status_changed_at' => 'datetime',
        'assigned_at'        => 'datetime',
    ];

    public function assignedTo() { return $this->belongsTo(User::class, 'assigned_to'); }
    public function createdBy()  { return $this->belongsTo(User::class, 'created_by'); }
    public function branch()     { return $this->belongsTo(Branch::class); }
    public function history()    { return $this->hasMany(ComplaintHistory::class)->latest(); }

    public static $statuses = [
        'pending'         => ['label'=>'Pending',         'color'=>'#94a3b8', 'step'=>1],
        'assigned'        => ['label'=>'Assigned',        'color'=>'#0ea5e9', 'step'=>2],
        'in_conversation' => ['label'=>'In Conversation',  'color'=>'#f59e0b', 'step'=>3],
        'resolved'        => ['label'=>'Resolved',         'color'=>'#10b981', 'step'=>4],
        'not_resolved'    => ['label'=>'Not Resolved',     'color'=>'#ef4444', 'step'=>5],
    ];

    public static $complaintTypes = [
        'china_pakistan'  => 'China to Pakistan Shipping',
        'platform_order'  => 'Platform Order (Temu/Shein/AliExpress)',
        'branch_service'  => 'Branch Service',
        'other'           => 'Other',
    ];

    public static $platforms = ['Temu','Shein','AliExpress','Other'];

    public function getStatusLabelAttribute()
    {
        return self::$statuses[$this->status]['label'] ?? $this->status;
    }

    public function getStatusColorAttribute()
    {
        return self::$statuses[$this->status]['color'] ?? '#94a3b8';
    }

    public function getComplaintTypeLabelAttribute()
    {
        return self::$complaintTypes[$this->complaint_type] ?? $this->complaint_type;
    }

    public function getDaysReceivedAttribute()
    {
        return (int) $this->created_at->diffInDays(now());
    }

    public function getDaysInStatusAttribute()
    {
        if (!$this->status_changed_at) return 0;
        return (int) \Carbon\Carbon::parse($this->status_changed_at)->diffInDays(now());
    }

    public function getDaysAssignedAttribute()
    {
        if (!$this->assigned_at) return null;
        return (int) \Carbon\Carbon::parse($this->assigned_at)->diffInDays(now());
    }
}
