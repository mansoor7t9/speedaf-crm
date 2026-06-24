<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class Invoice extends Model {
    use SoftDeletes;
    protected $fillable = ['invoice_number','customer_id','shipment_id','quotation_id','invoice_date','due_date','status','subtotal','discount_type','discount_value','discount_amount','tax_percentage','tax_amount','total_amount','paid_amount','balance_due','currency','currency_symbol','notes','terms','sent_at','paid_at','created_by'];
    protected $casts = ['invoice_date'=>'date','due_date'=>'date','sent_at'=>'datetime','paid_at'=>'datetime'];
    public function customer()  { return $this->belongsTo(Customer::class); }
    public function shipment()  { return $this->belongsTo(Shipment::class); }
    public function quotation() { return $this->belongsTo(Quotation::class); }
    public function createdBy() { return $this->belongsTo(User::class,'created_by'); }
    public function items()     { return $this->hasMany(InvoiceItem::class)->orderBy('sort_order'); }
    public function payments()  { return $this->hasMany(InvoicePayment::class)->latest(); }
    public static function generateNumber(): string {
        $settings = InvoiceSetting::first();
        $prefix = $settings->invoice_prefix ?? 'INV';
        $num = $settings->invoice_current_number ?? 1001;
        $settings->increment('invoice_current_number');
        return $prefix.'-'.$num;
    }
    public function getStatusColorAttribute(): string {
        return match($this->status){'draft'=>'secondary','sent'=>'info','paid'=>'success','partial'=>'warning','overdue'=>'danger','cancelled'=>'dark',default=>'secondary'};
    }
    public function getStatusLabelAttribute(): string {
        return match($this->status){'draft'=>'Draft','sent'=>'Sent','paid'=>'Paid','partial'=>'Partial','overdue'=>'Overdue','cancelled'=>'Cancelled',default=>ucfirst($this->status)};
    }
    public function getStatusIconAttribute(): string {
        return
cat > app/Models/InvoiceItem.php << 'EOF'
<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class InvoiceItem extends Model {
    public $timestamps = false;
    protected $fillable = ['invoice_id','description','quantity','unit','unit_price','total','sort_order'];
    public function invoice() { return $this->belongsTo(Invoice::class); }
}
