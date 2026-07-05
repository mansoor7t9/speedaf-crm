<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Query extends Model
{
    protected $table = 'queries';

    protected $fillable = [
        'type','customer_name','mobile','whatsapp','city','source','message',
        'expected_cbm','expected_weight','costing_rate','given_rate','is_first_time','is_priority',
        'assigned_to','status','final_response','created_by','status_changed_at','assigned_at','branch_id','external_lead_id','company_name','email','lead_date','expected_weight_range'
    ];

    protected $casts = [
        'status_changed_at' => 'datetime',
        'assigned_at'        => 'datetime',
        'is_first_time'      => 'boolean',
        'is_priority'        => 'boolean',
    ];

    public function assignedTo() { return $this->belongsTo(User::class, 'assigned_to'); }
    public function createdBy()  { return $this->belongsTo(User::class, 'created_by'); }
    public function history()    { return $this->hasMany(QueryHistory::class)->latest(); }

    public static $statuses = [
        'query_received'   => ['label'=>'Query Received',          'color'=>'#94a3b8', 'step'=>1],
        'assigned'         => ['label'=>'Assigned',                'color'=>'#0ea5e9', 'step'=>2],
        'in_conversation'  => ['label'=>'In Conversation',         'color'=>'#f59e0b', 'step'=>3],
        'follow_up'        => ['label'=>'Follow Up',                'color'=>'#eab308', 'step'=>3.5],
        'at_costing'       => ['label'=>'Given to Costing Team',   'color'=>'#8b5cf6', 'step'=>4],
        'rates_received'   => ['label'=>'Rates Received',          'color'=>'#6366f1', 'step'=>5],
        'rates_given'      => ['label'=>'Rates Given to Client',   'color'=>'#0891b2', 'step'=>6],
        'converted'        => ['label'=>'Converted',               'color'=>'#10b981', 'step'=>7],
        'not_serious'      => ['label'=>'Not Serious',             'color'=>'#f97316', 'step'=>8],
        'not_responding'   => ['label'=>'Not Responding',          'color'=>'#ef4444', 'step'=>9],
    ];

    public static $sources = [
        'social_media' => 'Social Media',
        'offline'      => 'Offline Market',
    ];

    public function getStatusLabelAttribute()
    {
        return self::$statuses[$this->status]['label'] ?? $this->status;
    }

    public function getStatusColorAttribute()
    {
        return self::$statuses[$this->status]['color'] ?? '#94a3b8';
    }

    public function getSourceLabelAttribute()
    {
        return self::$sources[$this->source] ?? $this->source;
    }

    // Days since current status started
    public function getDaysInStatusAttribute()
    {
        if (!$this->status_changed_at) return 0;
        return (int) \Carbon\Carbon::parse($this->status_changed_at)->diffInDays(now());
    }

    // Days since query was received (created)
    public function getDaysReceivedAttribute()
    {
        return (int) $this->created_at->diffInDays(now());
    }

    // Days since assigned
    public function getDaysAssignedAttribute()
    {
        if (!$this->assigned_at) return null;
        return (int) \Carbon\Carbon::parse($this->assigned_at)->diffInDays(now());
    }
}
