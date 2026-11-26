<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Schema;
class Invoice extends Model {
    use SoftDeletes;
    protected $fillable = ['invoice_number','customer_id','order_id','shipment_id','quotation_id','invoice_date','due_date','status','subtotal','discount_type','discount_value','discount_amount','tax_percentage','tax_amount','total_amount','paid_amount','balance_due','currency','currency_symbol','notes','terms','sent_at','paid_at','created_by','branch_id','is_recurring','recurrence_interval','archived'];
    protected $casts = ['invoice_date'=>'date','due_date'=>'date','sent_at'=>'datetime','paid_at'=>'datetime','is_recurring'=>'boolean','archived'=>'boolean'];
    public function customer()  { return $this->belongsTo(Customer::class); }
    public function shipment()  { return $this->belongsTo(Shipment::class); }
    public function createdBy() { return $this->belongsTo(User::class,'created_by'); }
    public function order()     { return $this->belongsTo(\App\Models\Order::class,'order_id'); }
    public function branch()    { return $this->belongsTo(Branch::class); }
    public function items()     { return $this->hasMany(InvoiceItem::class)->orderBy('sort_order'); }
    public function payments()  { return $this->hasMany(InvoicePayment::class)->latest(); }
    public function orders()    { return $this->hasMany(\App\Models\Order::class, 'invoice_id'); }

    public static function ensureColumns(): void {
        try {
            if (!\App\Support\SchemaGuard::hasColumn('invoices', 'is_recurring')) {
                Schema::table('invoices', function ($t) {
                    $t->boolean('is_recurring')->default(false);
                    $t->string('recurrence_interval', 20)->nullable();
                });
            }
            if (!\App\Support\SchemaGuard::hasColumn('invoices', 'archived')) {
                Schema::table('invoices', function ($t) {
                    $t->boolean('archived')->default(false);
                });
            }
            // The 'status' column was originally created as a narrow ENUM (missing values
            // like 'sent') so inserting anything outside its fixed list throws "Data truncated
            // for column 'status'". Widen it to a plain VARCHAR once so any status string the
            // app uses (draft/sent/partial/paid/overdue/cancelled/created/...) always fits.
            try {
                $col = \DB::selectOne("SHOW COLUMNS FROM invoices WHERE Field = 'status'");
                if ($col && stripos($col->Type, 'enum') !== false) {
                    \DB::statement("ALTER TABLE invoices MODIFY status VARCHAR(20) NOT NULL DEFAULT 'draft'");
                }
            } catch (\Throwable $e) {}

            if (!\App\Support\SchemaGuard::hasTable('credit_notes')) {
                Schema::create('credit_notes', function ($t) {
                    $t->id();
                    $t->string('credit_note_number');
                    $t->unsignedBigInteger('invoice_id')->nullable();
                    $t->unsignedBigInteger('customer_id')->nullable();
                    $t->decimal('amount', 12, 2)->default(0);
                    $t->text('reason')->nullable();
                    $t->unsignedBigInteger('branch_id')->nullable();
                    $t->unsignedBigInteger('created_by')->nullable();
                    $t->timestamps();
                });
            }
        } catch (\Throwable $e) {}
    }

    public static function generateNumber(): string {
        // Row lock so two invoices created at the same moment can't get the same number.
        return \DB::transaction(function () {
            $s = InvoiceSetting::lockForUpdate()->first();
            if (!$s) {
                $s = InvoiceSetting::getSettings();
            }
            $n = $s->invoice_current_number ?? 1001;
            InvoiceSetting::whereKey($s->getKey())->update(['invoice_current_number' => $n + 1]);
            return ($s->invoice_prefix ?? 'INV').'-'.$n;
        });
    }
    public function getStatusColorAttribute(): string {
        return match($this->status){'draft'=>'secondary','sent'=>'info','paid'=>'success','partial'=>'warning','overdue'=>'danger',default=>'secondary'};
    }
    public function getStatusLabelAttribute(): string {
        return match($this->status){'draft'=>'Draft','sent'=>'Sent','paid'=>'Paid','partial'=>'Partially Paid','overdue'=>'Overdue','cancelled'=>'Void',default=>ucfirst($this->status)};
    }
    public function getStatusIconAttribute(): string {
        return match($this->status){'draft'=>'Draft','sent'=>'Sent','paid'=>'Paid','partial'=>'Partial',default=>''};
    }
    public function getServiceTypeAttribute(): ?string {
        return $this->order?->shipment_type;
    }
    public function getServiceLabelAttribute(): string {
        return match($this->order?->shipment_type){'air'=>'Air Freight','sea'=>'Sea Freight',default=>'General'};
    }
    public function getDaysOverdueAttribute(): int {
        if (!$this->due_date || $this->balance_due <= 0) return 0;
        return max(0, (int) now()->diffInDays($this->due_date, false) * -1);
    }
    public function recalculate(): void {
        $sub = $this->items->sum('total');
        $disc = $this->discount_type==='percentage' ? ($sub*$this->discount_value/100) : (float)$this->discount_value;
        $tax = ($sub-$disc)*($this->tax_percentage/100);
        $total = $sub-$disc+$tax;
        $bal = $total-$this->paid_amount;
        $this->update(['subtotal'=>$sub,'discount_amount'=>$disc,'tax_amount'=>$tax,'total_amount'=>$total,'balance_due'=>$bal]);
        if ($bal<=0 && $total>0) $this->update(['status'=>'paid','paid_at'=>$this->paid_at ?? now()]);
        elseif ($this->paid_amount>0 && $bal>0) $this->update(['status'=>'partial']);
        // Items/amount changed after it was marked paid and nothing has actually been paid:
        // don't leave it showing as Paid.
        elseif ($this->paid_amount<=0 && $bal>0 && in_array($this->status, ['paid','partial'], true)) $this->update(['status'=>'sent','paid_at'=>null]);
    }
}
