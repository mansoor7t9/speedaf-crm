<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class InvoicePayment extends Model {
    public $timestamps = false;
    protected $fillable = ['invoice_id','amount','payment_method','payment_date','reference_number','notes','created_by'];
    protected $casts = ['payment_date'=>'date','created_at'=>'datetime'];
    const CREATED_AT = 'created_at';
    public function invoice()   { return $this->belongsTo(Invoice::class); }
    public function createdBy() { return $this->belongsTo(User::class,'created_by'); }
    public function getMethodLabelAttribute(): string {
        return match($this->payment_method){'cash'=>'💵 Cash','bank_transfer'=>'🏦 Bank Transfer','jazzcash'=>'📱 JazzCash','easypaisa'=>'📱 EasyPaisa','cheque'=>'📝 Cheque',default=>ucfirst($this->payment_method)};
    }
}
