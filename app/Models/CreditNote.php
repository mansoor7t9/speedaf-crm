<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CreditNote extends Model {
    protected $table = 'credit_notes';
    protected $fillable = ['credit_note_number','invoice_id','customer_id','amount','reason','branch_id','created_by'];
    protected $casts = ['amount'=>'decimal:2'];
    public function invoice()   { return $this->belongsTo(Invoice::class); }
    public function customer()  { return $this->belongsTo(Customer::class); }
    public function createdBy() { return $this->belongsTo(User::class,'created_by'); }
    public static function generateNumber(): string {
        $year = date('Y');
        $count = self::whereYear('created_at',$year)->count() + 1;
        return 'CN-'.$year.'-'.str_pad($count,4,'0',STR_PAD_LEFT);
    }
}
