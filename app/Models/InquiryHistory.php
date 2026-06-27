<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class InquiryHistory extends Model {
    protected $table = 'inquiry_history';
    public $timestamps = false;
    protected $casts = ['created_at'=>'datetime'];
    const CREATED_AT = 'created_at';
    protected $fillable = ['inquiry_id','old_status','new_status','notes','changed_by'];
    public function inquiry()   { return $this->belongsTo(Inquiry::class); }
    public function changedBy() { return $this->belongsTo(User::class,'changed_by'); }
}
