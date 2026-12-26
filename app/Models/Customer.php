<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class Customer extends Model {
    use SoftDeletes;

    protected static function booted(): void
    {
        static::addGlobalScope('salesCustomer', static function ($query) {
            $user = auth()->user();
            if ($user?->isSalesManager()) {
                $query->where('customers.assigned_to', $user->getKey());
            }
        });
    }
    protected $fillable = ['customer_code','name','company_name','name_chinese','mobile','whatsapp','email','city','address','service_type','source','notes','assigned_to','status','created_by','branch_id','contract_start_date','contract_end_date','customer_label','customer_category'];
    protected $casts = ['contract_start_date' => 'date', 'contract_end_date' => 'date'];

    public static function ensureExtraColumns(): void {
        try {
            if (!\App\Support\SchemaGuard::hasColumn('customers', 'name_chinese')) {
                \Illuminate\Support\Facades\Schema::table('customers', function ($t) {
                    $t->string('name_chinese')->nullable();
                    $t->date('contract_start_date')->nullable();
                    $t->date('contract_end_date')->nullable();
                    $t->string('customer_label')->nullable();
                    $t->string('customer_category')->nullable();
                });
            }
        } catch (\Throwable $e) {}
    }

    public function assignedTo() { return $this->belongsTo(User::class,'assigned_to'); }
    public function createdBy()  { return $this->belongsTo(User::class,'created_by'); }
    public function branch()      { return $this->belongsTo(Branch::class); }
    public function orders() { return $this->hasMany(\App\Models\Order::class); }

    public function inquiries()  { return $this->hasMany(Inquiry::class); }
    public function quotations() { return $this->hasMany(Quotation::class); }
    public function shipments()  { return $this->hasMany(Shipment::class); }
    public static function generateCode(?int $branchId = null): string {
        $prefix = 'CUST';
        if ($branchId) {
            $branch = \App\Models\Branch::find($branchId);
            if ($branch && $branch->code) {
                $prefix = $branch->code;
            }
        }
        do {
            $code = $prefix . '-' . strtoupper(substr(md5(uniqid(rand(), true)), 0, 6));
        } while (self::where('customer_code', $code)->exists());
        return $code;
    }
    public function getServiceTypeLabelAttribute(): string {
        return match($this->service_type){'air_cargo'=>'Air Cargo','sea_cargo'=>'Sea Cargo','both'=>'Air & Sea',default=>ucfirst($this->service_type)};
    }
}
