<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class InquiryHistory extends Model {
    public $timestamps = false;
    protected $fillable = ['inquiry_id','old_status','new_status','notes','changed_by'];
    protected $casts    = ['created_at'=>'datetime'];
    const CREATED_AT    = 'created_at';
    public function inquiry()    { return $this->belongsTo(Inquiry::class); }
    public function changedBy()  { return $this->belongsTo(User::class,'changed_by'); }
}
