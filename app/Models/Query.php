<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Query extends Model
{
    protected $table = 'queries';

    protected $fillable = [
        'type','customer_name','mobile','whatsapp','source','message',
        'assigned_to','status','final_response','created_by'
    ];

    public function assignedTo() { return $this->belongsTo(User::class, 'assigned_to'); }
    public function createdBy()  { return $this->belongsTo(User::class, 'created_by'); }
    public function history()    { return $this->hasMany(QueryHistory::class)->latest(); }

    public static $statuses = [
        'pending'   => ['label'=>'Pending',   'color'=>'#94a3b8'],
        'assigned'  => ['label'=>'Assigned',  'color'=>'#0ea5e9'],
        'chatting'  => ['label'=>'Chatting',  'color'=>'#f59e0b'],
        'converted' => ['label'=>'Converted', 'color'=>'#10b981'],
        'lost'      => ['label'=>'Lost',      'color'=>'#ef4444'],
    ];

    public function getStatusLabelAttribute()
    {
        return self::$statuses[$this->status]['label'] ?? $this->status;
    }

    public function getStatusColorAttribute()
    {
        return self::$statuses[$this->status]['color'] ?? '#94a3b8';
    }
}
