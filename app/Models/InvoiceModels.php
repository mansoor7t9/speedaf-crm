<?php
// ============================================================
// app/Models/Invoice.php
// ============================================================
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Invoice extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'invoice_number','customer_id','shipment_id','quotation_id',
        'invoice_date','due_date','status',
        'subtotal','discount_type','discount_value','discount_amount',
        'tax_percentage','tax_amount','total_amount','paid_amount','balance_due',
        'currency','currency_symbol','notes','terms',
        'sent_at','paid_at','created_by'
    ];

    protected $casts = [
        'invoice_date' => 'date',
        'due_date'     => 'date',
        'sent_at'      => 'datetime',
        'paid_at'      => 'datetime',
    ];

    public function customer()   { return $this->belongsTo(Customer::class); }
    public function shipment()   { return $this->belongsTo(Shipment::class); }
    public function quotation()  { return $this->belongsTo(Quotation::class); }
    public function createdBy()  { return $this->belongsTo(User::class, 'created_by'); }
    public function items()      { return $this->hasMany(InvoiceItem::class)->orderBy('sort_order'); }
    public function payments()   { return $this->hasMany(InvoicePayment::class)->latest(); }

    public static function generateNumber(): string
    {
        $settings = InvoiceSetting::first();
        $prefix   = $settings->invoice_prefix ?? 'INV';
        $num      = $settings->invoice_current_number ?? 1001;
        $settings->increment('invoice_current_number');
        return $prefix . '-' . $num;
    }

    public function getStatusColorAttribute(): string
    {
        return match($this->status) {
            'draft'     => 'secondary',
            'sent'      => 'info',
            'paid'      => 'success',
            'partial'   => 'warning',
            'overdue'   => 'danger',
            'cancelled' => 'dark',
            default     => 'secondary'
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return match($this->status) {
            'draft'     => 'Draft',
            'sent'      => 'Sent',
            'paid'      => 'Paid',
            'partial'   => 'Partial',
            'overdue'   => 'Overdue',
            'cancelled' => 'Cancelled',
            default     => ucfirst($this->status)
        };
    }

    public function getStatusIconAttribute(): string
    {
        return match($this->status) {
            'draft'   => '📝',
            'sent'    => '📤',
            'paid'    => '✅',
            'partial' => '⏳',
            'overdue' => '⚠️',
            default   => '📄'
        };
    }

    public function recalculate(): void
    {
        $subtotal = $this->items->sum('total');
        $discount = $this->discount_type === 'percentage'
            ? ($subtotal * $this->discount_value / 100)
            : $this->discount_value;
        $afterDiscount = $subtotal - $discount;
        $tax    = $afterDiscount * ($this->tax_percentage / 100);
        $total  = $afterDiscount + $tax;
        $balance = $total - $this->paid_amount;

        $this->update([
            'subtotal'         => $subtotal,
            'discount_amount'  => $discount,
            'tax_amount'       => $tax,
            'total_amount'     => $total,
            'balance_due'      => $balance,
        ]);

        // Auto update status
        if ($balance <= 0 && $total > 0) {
            $this->update(['status' => 'paid', 'paid_at' => now()]);
        } elseif ($this->paid_amount > 0 && $balance > 0) {
            $this->update(['status' => 'partial']);
        } elseif ($this->due_date && $this->due_date->isPast() && $balance > 0) {
            $this->update(['status' => 'overdue']);
        }
    }
}


// ============================================================
// app/Models/InvoiceItem.php
// ============================================================
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class InvoiceItem extends Model
{
    public $timestamps = false;
    protected $fillable = ['invoice_id','description','quantity','unit','unit_price','total','sort_order'];

    public function invoice() { return $this->belongsTo(Invoice::class); }
}


// ============================================================
// app/Models/InvoicePayment.php
// ============================================================
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class InvoicePayment extends Model
{
    public $timestamps = false;
    protected $fillable = ['invoice_id','amount','payment_method','payment_date','reference_number','notes','created_by'];
    protected $casts    = ['payment_date' => 'date', 'created_at' => 'datetime'];
    const CREATED_AT    = 'created_at';

    public function invoice()   { return $this->belongsTo(Invoice::class); }
    public function createdBy() { return $this->belongsTo(User::class, 'created_by'); }

    public function getMethodLabelAttribute(): string
    {
        return match($this->payment_method) {
            'cash'          => '💵 Cash',
            'bank_transfer' => '🏦 Bank Transfer',
            'jazzcash'      => '📱 JazzCash',
            'easypaisa'     => '📱 EasyPaisa',
            'cheque'        => '📝 Cheque',
            default         => ucfirst($this->payment_method)
        };
    }
}


// ============================================================
// app/Models/InvoiceSetting.php
// ============================================================
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class InvoiceSetting extends Model
{
    protected $table    = 'invoice_settings';
    public $timestamps  = false;
    protected $fillable = [
        'company_name','company_tagline','company_address','company_city',
        'company_country','company_phone','company_whatsapp','company_email',
        'company_website','company_ntn','company_strn','logo_path',
        'invoice_prefix','invoice_start_number','invoice_current_number',
        'bank_name','account_title','account_number','iban',
        'jazzcash_number','easypaisa_number',
        'default_terms','default_notes','default_due_days',
        'primary_color','secondary_color','accent_color',
        'tax_enabled','tax_label','tax_percentage',
        'currency','currency_symbol','invoice_footer',
    ];

    public static function getSettings(): self
    {
        return self::firstOrCreate([], [
            'company_name' => 'Speedaf Logistics',
            'invoice_prefix' => 'INV',
            'invoice_current_number' => 1001,
        ]);
    }
}
