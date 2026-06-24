<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class Order extends Model {
    use SoftDeletes;
    protected $fillable = ['order_number','customer_id','shipment_type','origin_city','destination_city','cargo_description','rate_per_kg','rate_per_cbm','additional_charges','customs_charges','handling_charges','delivery_charges','total_weight_kg','total_cbm','total_pieces','freight_amount','total_amount','status','order_date','china_received_date','departure_date','estimated_arrival','karachi_received_date','delivery_date','invoice_id','assigned_to','created_by'];
    protected $casts = ['order_date'=>'date','china_received_date'=>'date','departure_date'=>'date','estimated_arrival'=>'date','karachi_received_date'=>'date','delivery_date'=>'date'];
    public function customer()   { return $this->belongsTo(Customer::class); }
    public function assignedTo() { return $this->belongsTo(User::class,'assigned_to'); }
    public function createdBy()  { return $this->belongsTo(User::class,'created_by'); }
    public function items()      { return $this->hasMany(OrderItem::class)->orderBy('id'); }
    public function history()    { return $this->hasMany(OrderHistory::class)->latest(); }
    public function invoice()    { return $this->belongsTo(Invoice::class); }
    public static function generateNumber(): string {
        $year = date('Y');
        $count = self::whereYear('created_at',$year)->withTrashed()->count()+1;
        return 'SPD-ORD-'.$year.'-'.str_pad($count,3,'0',STR_PAD_LEFT);
    }
    public function getStatusColorAttribute(): string {
        return match($this->status){'pending'=>'secondary','china_warehouse'=>'primary','in_transit'=>'info','customs'=>'warning','karachi_warehouse'=>'success','out_for_delivery'=>'primary','delivered'=>'success','cancelled'=>'danger',default=>'secondary'};
    }
    public function getStatusLabelAttribute(): string {
        return match($this->status){'pending'=>'Pending','china_warehouse'=>'China Warehouse','in_transit'=>'In Transit','customs'=>'Customs','karachi_warehouse'=>'Karachi Warehouse','out_for_delivery'=>'Out for Delivery','delivered'=>'Delivered','cancelled'=>'Cancelled',default=>ucfirst($this->status)};
    }
    public function getStatusStepAttribute(): int {
        return match($this->status){'pending'=>1,'china_warehouse'=>2,'in_transit'=>3,'customs'=>4,'karachi_warehouse'=>5,'out_for_delivery'=>6,'delivered'=>7,default=>0};
    }
    public function getTypeIconAttribute(): string { return $this->shipment_type==='air'?'✈':'🚢'; }
    public function canGenerateInvoice(): bool {
        return in_array($this->status,['karachi_warehouse','out_for_delivery','delivered']) && !$this->invoice_id;
    }
    public function recalculateTotals(): void {
        $items=$this->items; $tw=$items->sum('weight_kg'); $tc=$items->sum('cbm'); $tp=$items->sum('quantity');
        $freight=$this->shipment_type==='air'?($tw*$this->rate_per_kg):($tc*$this->rate_per_cbm);
        $total=$freight+($this->additional_charges??0)+($this->customs_charges??0)+($this->handling_charges??0)+($this->delivery_charges??0);
        $this->update(['total_weight_kg'=>$tw,'total_cbm'=>$tc,'total_pieces'=>$tp,'freight_amount'=>$freight,'total_amount'=>$total]);
    }
}
