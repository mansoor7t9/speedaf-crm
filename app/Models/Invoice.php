<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class Invoice extends Model {
    use SoftDeletes;
    protected $fillable = ['invoice_number','customer_id','order_id','shipment_id','quotation_id','invoice_date','due_date','status','subtotal','discount_type','discount_value','discount_amount','tax_percentage','tax_amount','total_amount','paid_amount','balance_due','currency','currency_symbol','notes','terms','sent_at','paid_at','created_by','branch_id'];
    protected $casts = ['invoice_date'=>'date','due_date'=>'date','sent_at'=>'datetime','paid_at'=>'datetime'];
    public function customer()  { return $this->belongsTo(Customer::class); }
    public function shipment()  { return $this->belongsTo(Shipment::class); }
    public function createdBy() { return $this->belongsTo(User::class,'created_by'); }
    public function order()     { return $this->belongsTo(\App\Models\Order::class,'order_id'); }
    public function items()     { return $this->hasMany(InvoiceItem::class)->orderBy('sort_order'); }
    public function payments()  { return $this->hasMany(InvoicePayment::class)->latest(); }
    public static function generateNumber(): string {
        $s = InvoiceSetting::first();
        $n = $s->invoice_current_number ?? 1001;
        $s->increment('invoice_current_number');
        return ($s->invoice_prefix ?? 'INV').'-'.$n;
    }
    public function getStatusColorAttribute(): string {
        return match($this->status){'draft'=>'secondary','sent'=>'info','paid'=>'success','partial'=>'warning','overdue'=>'danger',default=>'secondary'};
    }
    public function getStatusLabelAttribute(): string {
        return match($this->status){'draft'=>'Draft','sent'=>'Sent','paid'=>'Paid','partial'=>'Partial','overdue'=>'Overdue','cancelled'=>'Cancelled',default=>ucfirst($this->status)};
    }
    public function getStatusIconAttribute(): string {
        return match($this->status){'draft'=>'Draft','sent'=>'Sent','paid'=>'Paid','partial'=>'Partial',default=>''};
    }
    public function recalculate(): void {
        $sub = $this->items->sum('total');
        $disc = $this->discount_type==='percentage' ? ($sub*$this->discount_value/100) : (float)$this->discount_value;
        $tax = ($sub-$disc)*($this->tax_percentage/100);
        $total = $sub-$disc+$tax;
        $bal = $total-$this->paid_amount;
        $this->update(['subtotal'=>$sub,'discount_amount'=>$disc,'tax_amount'=>$tax,'total_amount'=>$total,'balance_due'=>$bal]);
        if ($bal<=0 && $total>0) $this->update(['status'=>'paid','paid_at'=>now()]);
        elseif ($this->paid_amount>0 && $bal>0) $this->update(['status'=>'partial']);
    }
}
