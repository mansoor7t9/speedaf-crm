<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class OrderHistory extends Model {
    use ScopesSalesParcels;

    protected $table = 'order_history';
    public $timestamps = false;
    protected $fillable = ['order_id','old_status','new_status','location','tracking_number','courier_name','notes','changed_by'];
    protected $casts = ['created_at'=>'datetime'];
    const CREATED_AT = 'created_at';
    public function order()     { return $this->belongsTo(Order::class); }
    public function changedBy() { return $this->belongsTo(User::class,'changed_by'); }
}
