<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class SeaCostingQuery extends Model
{
    protected $fillable = [
        'query_id','customer_id','customer_name','customer_mobile','customer_email',
        'origin_city','destination_city','status','branch_id',
        'sales_person_id','costing_user_id','approved_by','approved_at','rejected_reason',
        'costing_completed_by','costing_completed_at',
        'hs_code','valuation_ruling','duty_percent','duty_amount','sales_tax_percent','sales_tax_amount','other_taxes_amount',
        'freight_rate_per_cbm','freight_rate_per_kg',
        'total_pieces','total_cartons','total_gross_weight','total_cbm','chargeable_weight',
        'company_cost','min_margin_percent',
        'quotation_ddp_price','quotation_warehouse_price','quotation_freight_only_price',
        'selected_quotation_type','quotation_sent_at','accepted_at',
        'notes','converted_order_id',
    ];

    protected $casts = [
        'approved_at' => 'datetime', 'quotation_sent_at' => 'datetime', 'accepted_at' => 'datetime',
        'costing_completed_at' => 'datetime',
        'duty_percent' => 'decimal:2', 'duty_amount' => 'decimal:2',
        'sales_tax_percent' => 'decimal:2', 'sales_tax_amount' => 'decimal:2', 'other_taxes_amount' => 'decimal:2',
        'freight_rate_per_cbm' => 'decimal:2', 'freight_rate_per_kg' => 'decimal:2',
        'total_gross_weight' => 'decimal:2', 'total_cbm' => 'decimal:3', 'chargeable_weight' => 'decimal:3',
        'company_cost' => 'decimal:2', 'min_margin_percent' => 'decimal:2',
        'quotation_ddp_price' => 'decimal:2', 'quotation_warehouse_price' => 'decimal:2', 'quotation_freight_only_price' => 'decimal:2',
    ];

    public static $statusLabels = [
        'pending'         => 'Pending',
        'rates_received'  => 'Rates Received',
        'ready_to_give'   => 'Ready to Give',
        'info_incomplete' => 'Info Incomplete',
        'converted'       => 'Converted',
        // legacy statuses kept only so any old records still display something sensible
        'draft'             => 'Pending',
        'submitted'         => 'Pending',
        'under_review'      => 'Pending',
        'costing_completed' => 'Rates Received',
        'approved'          => 'Rates Received',
        'quotation_sent'    => 'Ready to Give',
        'accepted'          => 'Ready to Give',
        'closed'            => 'Info Incomplete',
    ];

    public static $statusColors = [
        'pending'         => '#f59e0b',
        'rates_received'  => '#0ea5e9',
        'ready_to_give'   => '#16a34a',
        'info_incomplete' => '#ef4444',
        'converted'       => '#065f46',
        'draft'             => '#f59e0b',
        'submitted'         => '#f59e0b',
        'under_review'      => '#f59e0b',
        'costing_completed' => '#0ea5e9',
        'approved'          => '#0ea5e9',
        'quotation_sent'    => '#16a34a',
        'accepted'          => '#16a34a',
        'closed'            => '#ef4444',
    ];

    public function getDaysSinceSubmittedAttribute(): int
    {
        return (int) $this->created_at->diffInDays(now());
    }

    public function customer()     { return $this->belongsTo(Customer::class); }
    public function branch()       { return $this->belongsTo(Branch::class); }
    public function salesPerson()  { return $this->belongsTo(User::class, 'sales_person_id'); }
    public function costingUser()  { return $this->belongsTo(User::class, 'costing_user_id'); }
    public function costingCompletedBy() { return $this->belongsTo(User::class, 'costing_completed_by'); }
    public function approvedBy()   { return $this->belongsTo(User::class, 'approved_by'); }
    public function items()        { return $this->hasMany(SeaCostingItem::class, 'query_id')->orderBy('id'); }
    public function convertedOrder(){ return $this->belongsTo(Order::class, 'converted_order_id'); }
    public function activities()   { return $this->hasMany(SeaCostingActivity::class, 'query_id')->latest(); }

    public function getStatusLabelAttribute(): string { return self::$statusLabels[$this->status] ?? $this->status; }
    public function getStatusColorAttribute(): string { return self::$statusColors[$this->status] ?? '#94a3b8'; }

    public function marginPercent(string $type): ?float
    {
        $price = $this->{'quotation_' . $type . '_price'};
        if (!$price || !$this->company_cost) return null;
        return round((($price - $this->company_cost) / $price) * 100, 2);
    }

    public function isBelowMinMargin(string $type): bool
    {
        $m = $this->marginPercent($type);
        return $m !== null && $this->min_margin_percent !== null && $m < $this->min_margin_percent;
    }

    public static function generateQueryId(): string
    {
        $year = now()->format('Y');
        $last = self::where('query_id', 'LIKE', "SCQ-{$year}-%")->orderByDesc('id')->first();
        $num  = 1;
        if ($last && preg_match('/(\d+)$/', $last->query_id, $m)) $num = intval($m[1]) + 1;
        return "SCQ-{$year}-" . str_pad($num, 4, '0', STR_PAD_LEFT);
    }

    public static function ensureTables(): void
    {
        try {
            if (!\App\Support\SchemaGuard::hasTable('sea_costing_queries')) {
                Schema::create('sea_costing_queries', function ($t) {
                    $t->id();
                    $t->string('query_id')->unique();
                    $t->unsignedBigInteger('customer_id')->nullable();
                    $t->string('customer_name')->nullable();
                    $t->string('customer_mobile')->nullable();
                    $t->string('customer_email')->nullable();
                    $t->string('origin_city')->nullable();
                    $t->string('destination_city')->default('Karachi');
                    $t->string('status', 30)->default('draft');
                    $t->unsignedBigInteger('branch_id')->nullable();
                    $t->unsignedBigInteger('sales_person_id')->nullable();
                    $t->unsignedBigInteger('costing_user_id')->nullable();
                    $t->unsignedBigInteger('approved_by')->nullable();
                    $t->timestamp('approved_at')->nullable();
                    $t->unsignedBigInteger('costing_completed_by')->nullable();
                    $t->timestamp('costing_completed_at')->nullable();
                    $t->text('rejected_reason')->nullable();
                    // Customs assessment
                    $t->string('hs_code')->nullable();
                    $t->string('valuation_ruling')->nullable();
                    $t->decimal('duty_percent', 6, 2)->nullable();
                    $t->decimal('duty_amount', 14, 2)->nullable();
                    $t->decimal('sales_tax_percent', 6, 2)->nullable();
                    $t->decimal('sales_tax_amount', 14, 2)->nullable();
                    $t->decimal('other_taxes_amount', 14, 2)->nullable();
                    // Freight
                    $t->decimal('freight_rate_per_cbm', 12, 2)->nullable();
                    $t->decimal('freight_rate_per_kg', 12, 2)->nullable();
                    // Shipment summary
                    $t->integer('total_pieces')->default(0);
                    $t->integer('total_cartons')->default(0);
                    $t->decimal('total_gross_weight', 12, 2)->default(0);
                    $t->decimal('total_cbm', 12, 3)->default(0);
                    $t->decimal('chargeable_weight', 12, 3)->default(0);
                    // Cost & pricing
                    $t->decimal('company_cost', 14, 2)->nullable();
                    $t->decimal('min_margin_percent', 6, 2)->default(10);
                    $t->decimal('quotation_ddp_price', 14, 2)->nullable();
                    $t->decimal('quotation_warehouse_price', 14, 2)->nullable();
                    $t->decimal('quotation_freight_only_price', 14, 2)->nullable();
                    $t->string('selected_quotation_type', 20)->nullable();
                    $t->timestamp('quotation_sent_at')->nullable();
                    $t->timestamp('accepted_at')->nullable();
                    $t->text('notes')->nullable();
                    $t->unsignedBigInteger('converted_order_id')->nullable();
                    $t->timestamps();
                    $t->index(['status']);
                    $t->index(['branch_id']);
                });
            }
            // Migrate tables created before branch_id / costing attribution existed
            if (!\App\Support\SchemaGuard::hasColumn('sea_costing_queries', 'branch_id')) {
                Schema::table('sea_costing_queries', function ($t) {
                    $t->unsignedBigInteger('branch_id')->nullable()->after('status');
                    $t->unsignedBigInteger('costing_completed_by')->nullable()->after('approved_at');
                    $t->timestamp('costing_completed_at')->nullable()->after('costing_completed_by');
                });
            }
        } catch (\Throwable $e) {}
    }
}
