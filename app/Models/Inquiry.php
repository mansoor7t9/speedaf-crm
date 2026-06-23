<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class Inquiry extends Model {
    use SoftDeletes;
    protected $fillable = ['inquiry_number','customer_id','service_type','origin_city','destination_city','cargo_description','estimated_weight','estimated_cbm','status','lost_reason','assigned_to','follow_up_date','follow_up_time','follow_up_notes','priority','created_by'];
    protected $casts    = ['follow_up_date'=>'date'];
    public function customer()   { return $this->belongsTo(Customer::class); }
    public function assignedTo() { return $this->belongsTo(User::class,'assigned_to'); }
    public function createdBy()  { return $this->belongsTo(User::class,'created_by'); }
    public function history()    { return $this->hasMany(InquiryHistory::class)->latest(); }
    public function quotations() { return $this->hasMany(Quotation::class); }
    public static function generateNumber(): string {
        $year  = date('Y');
        $count = self::whereYear('created_at',$year)->count()+1;
        return 'INQ-'.$year.'-'.str_pad($count,3,'0',STR_PAD_LEFT);
    }
    public function getStatusColorAttribute(): string {
        return match($this->status){'new_lead'=>'primary','follow_up'=>'warning','quotation_sent'=>'info','negotiation'=>'secondary','confirmed'=>'success','lost'=>'danger',default=>'secondary'};
    }
    public function getStatusLabelAttribute(): string {
        return match($this->status){'new_lead'=>'New Lead','follow_up'=>'Follow Up','quotation_sent'=>'Quotation Sent','negotiation'=>'Negotiation','confirmed'=>'Confirmed','lost'=>'Lost',default=>ucfirst($this->status)};
    }
}
