<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class Expense extends Model
{
    protected $fillable = [
        'type','category','employee_id','amount','expense_date',
        'description','payment_method','receipt_path','created_by',
        'status','approved_by','approved_at','rejection_reason','branch_id',
        'is_recurring','recurrence_interval'
    ];

    protected $casts = [
        'expense_date' => 'date',
        'amount'       => 'decimal:2',
        'approved_at'  => 'datetime',
        'is_recurring' => 'boolean',
    ];

    public function employee()   { return $this->belongsTo(User::class, 'employee_id'); }
    public function createdBy()  { return $this->belongsTo(User::class, 'created_by'); }
    public function approvedBy() { return $this->belongsTo(User::class, 'approved_by'); }

    public static $officeCategories = [
        'rent'             => 'Rent',
        'utilities'        => 'Utilities (Electricity/Internet)',
        'office_supplies'  => 'Office Supplies',
        'transport'        => 'Transport/Fuel',
        'marketing'        => 'Marketing',
        'maintenance'      => 'Maintenance/Repair',
        'food'             => 'Food/Refreshments',
        'misc'             => 'Miscellaneous',
    ];

    public static $categoryMeta = [
        'rent'             => ['icon'=>'bi-building',        'color'=>'#8b5cf6'],
        'utilities'        => ['icon'=>'bi-lightning-charge','color'=>'#f59e0b'],
        'office_supplies'  => ['icon'=>'bi-box-seam',         'color'=>'#0ea5e9'],
        'transport'        => ['icon'=>'bi-truck',            'color'=>'#8b5cf6'],
        'marketing'        => ['icon'=>'bi-megaphone',        'color'=>'#ec4899'],
        'maintenance'      => ['icon'=>'bi-tools',             'color'=>'#64748b'],
        'food'             => ['icon'=>'bi-cup-hot',           'color'=>'#10b981'],
        'misc'             => ['icon'=>'bi-three-dots',        'color'=>'#ff8300'],
    ];

    public static function ensureColumns(): void {
        try {
            if (!\App\Support\SchemaGuard::hasColumn('expenses', 'is_recurring')) {
                Schema::table('expenses', function ($t) {
                    $t->boolean('is_recurring')->default(false);
                    $t->string('recurrence_interval', 20)->nullable();
                });
            }
            if (!\App\Support\SchemaGuard::hasTable('expense_budgets')) {
                Schema::create('expense_budgets', function ($t) {
                    $t->id();
                    $t->string('category', 50);
                    $t->decimal('monthly_limit', 12, 2)->default(0);
                    $t->unsignedBigInteger('branch_id')->nullable();
                    $t->timestamps();
                });
            }
        } catch (\Throwable $e) {}
    }

    public function getCategoryLabelAttribute(): string {
        return self::$officeCategories[$this->category] ?? ucwords(str_replace('_',' ', $this->category ?? 'Other'));
    }
    public function getCategoryIconAttribute(): string {
        return self::$categoryMeta[$this->category]['icon'] ?? 'bi-receipt';
    }
    public function getCategoryColorAttribute(): string {
        return self::$categoryMeta[$this->category]['color'] ?? '#94a3b8';
    }
    public function getPaymentMethodLabelAttribute(): string {
        return match($this->payment_method){'cash'=>'Cash','bank_transfer'=>'Bank Transfer','jazzcash'=>'JazzCash','easypaisa'=>'EasyPaisa','cheque'=>'Cheque',default=>ucfirst($this->payment_method ?? 'Cash')};
    }
}
