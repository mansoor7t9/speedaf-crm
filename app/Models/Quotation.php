<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class Quotation extends Model {
    use SoftDeletes;
    protected $fillable = ['quotation_number','inquiry_id','customer_id','service_type','origin_city','destination_city','cargo_description','chargeable_weight','rate_per_kg','cbm','rate_per_cbm','weight_kg','transit_days','freight_charges','customs_charges','handling_charges','delivery_charges','other_charges','discount','total_amount','currency','validity_date','terms_conditions','notes','status','created_by'];
    protected $casts    = ['validity_date'=>'date'];
    public function customer()   { return $this->belongsTo(Customer::class); }
    public function inquiry()    { return $this->belongsTo(Inquiry::class); }
    public function createdBy()  { return $this->belongsTo(User::class,'created_by'); }
    public static function generateNumber(): string {
        $year  = date('Y'); $count = self::whereYear('created_at',$year)->count()+1;
        return 'QT-'.$year.'-'.str_pad($count,3,'0',STR_PAD_LEFT);
    }
    public function getStatusColorAttribute(): string {
        return match($this->status){'draft'=>'secondary','sent'=>'info','accepted'=>'success','rejected'=>'danger','expired'=>'warning',default=>'secondary'};
    }
}
