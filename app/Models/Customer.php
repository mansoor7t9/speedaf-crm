<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class Customer extends Model {
    use SoftDeletes;
    protected $fillable = ['customer_code','name','company_name','mobile','whatsapp','email','city','address','service_type','source','notes','assigned_to','status','created_by'];
    public function assignedTo() { return $this->belongsTo(User::class,'assigned_to'); }
    public function createdBy()  { return $this->belongsTo(User::class,'created_by'); }
    public function orders() { return $this->hasMany(\App\Models\Order::class); }

    public function inquiries()  { return $this->hasMany(Inquiry::class); }
    public function quotations() { return $this->hasMany(Quotation::class); }
    public function shipments()  { return $this->hasMany(Shipment::class); }
    public static function generateCode(): string {
        $last = self::withTrashed()->latest()->first();
        $num  = $last ? (intval(substr($last->customer_code,-4))+1) : 1;
        return 'CUST-'.str_pad($num,4,'0',STR_PAD_LEFT);
    }
    public function getServiceTypeLabelAttribute(): string {
        return match($this->service_type){'air_cargo'=>'Air Cargo','sea_cargo'=>'Sea Cargo','both'=>'Air & Sea',default=>ucfirst($this->service_type)};
    }
}
