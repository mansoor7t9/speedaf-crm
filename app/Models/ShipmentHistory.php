<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ShipmentHistory extends Model {
    use ScopesSalesParcels;

    public $timestamps = false;
    protected $fillable = ['shipment_id','old_status','new_status','location','notes','changed_by'];
    protected $casts    = ['created_at'=>'datetime'];
    const CREATED_AT    = 'created_at';
    public function shipment()  { return $this->belongsTo(Shipment::class); }
    public function changedBy() { return $this->belongsTo(User::class,'changed_by'); }
}
