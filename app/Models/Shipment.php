<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class Shipment extends Model {
    use ScopesSalesParcels;

    use SoftDeletes;
    protected $fillable = ['tracking_number','shipment_type','customer_id','quotation_id','origin_country','origin_city','destination_country','destination_city','cargo_description','weight_kg','cbm','pieces','freight_cost','customs_cost','handling_cost','delivery_cost','total_cost','departure_date','estimated_arrival','actual_arrival','delivery_date','status','status_notes','assigned_to','created_by'];
    protected $casts    = ['departure_date'=>'date','estimated_arrival'=>'date','actual_arrival'=>'date','delivery_date'=>'date'];
    public function customer()   { return $this->belongsTo(Customer::class); }
    public function quotation()  { return $this->belongsTo(Quotation::class); }
    public function assignedTo() { return $this->belongsTo(User::class,'assigned_to'); }
    public function createdBy()  { return $this->belongsTo(User::class,'created_by'); }
    public function history()    { return $this->hasMany(ShipmentHistory::class)->latest(); }
    public static function generateTracking(string $type): string {
        $prefix = strtolower($type)==='air'?'SPD-AIR':'SPD-SEA';
        $year   = date('Y'); $count = self::withoutGlobalScope('salesParcel')->where('shipment_type',$type)->whereYear('created_at',$year)->count()+1;
        return $prefix.'-'.$year.'-'.str_pad($count,3,'0',STR_PAD_LEFT);
    }
    public function getStatusColorAttribute(): string {
        return match($this->status){'pending'=>'secondary','in_warehouse'=>'primary','in_transit'=>'info','customs_clearance'=>'warning','out_for_delivery'=>'primary','delivered'=>'success','cancelled'=>'danger',default=>'secondary'};
    }
    public function getStatusLabelAttribute(): string {
        return match($this->status){'pending'=>'Pending','in_warehouse'=>'In Warehouse','in_transit'=>'In Transit','customs_clearance'=>'Customs Clearance','out_for_delivery'=>'Out for Delivery','delivered'=>'Delivered','cancelled'=>'Cancelled',default=>ucfirst($this->status)};
    }
    public function getStatusStepAttribute(): int {
        return match($this->status){'pending'=>1,'in_warehouse'=>2,'in_transit'=>3,'customs_clearance'=>4,'out_for_delivery'=>5,'delivered'=>6,default=>0};
    }
}
