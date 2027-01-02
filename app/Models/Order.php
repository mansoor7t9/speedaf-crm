<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Schema;

class Order extends Model {
    use ScopesSalesParcels;

    use SoftDeletes;

    protected $hidden = ['air_pricing'];

    public static function ensureAirPricing(): void
    {
        if (Schema::hasColumn('orders','air_pricing')) return;
        try {
            Schema::table('orders',fn($table)=>$table->json('air_pricing')->nullable());
        } catch (\Throwable $error) {
            if (!Schema::hasColumn('orders','air_pricing')) throw $error;
        }
    }

    public function pendingAirRates(): bool
    {
        return $this->shipment_type==='air' && !empty($this->air_pricing['pending_rates']);
    }

    public function pendingAirClient(): bool
    {
        return $this->shipment_type==='air' && !$this->customer_id && !empty($this->air_pricing['pending_client']);
    }

    public function pendingAirDetails(): bool
    {
        return $this->pendingAirClient() || $this->pendingAirRates();
    }

    public function canPriceAir(): bool
    {
        return $this->shipment_type==='air' && !$this->invoice_id && !$this->payment_received
            && (!in_array($this->status,['payment_received','departed_for_tcs','delivered','cancelled'],true)
                || ($this->status==='delivered' && $this->pendingAirRates()));
    }

    public function shipmentExtras(): float
    {
        return round((float)$this->additional_charges+(float)$this->customs_charges
            +(float)$this->handling_charges+(float)$this->delivery_charges,2);
    }

    public function pricingVersion(): string
    {
        return hash('sha256',json_encode([$this->air_pricing,$this->total_weight_kg,
            $this->total_chargeable_weight,$this->total_amount,$this->rate_per_kg,
            $this->selling_price_per_kg,$this->cost_price_per_kg,$this->shipmentExtras()]));
    }


    /** Chinese (customer) tracking numbers across all items, de-duplicated, in order. */
    public function chinaTrackingList(): array
    {
        return $this->items->pluck('china_tracking_number')->filter()
            ->flatMap(fn ($c) => preg_split('/[\s,;|]+/', (string) $c, -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn ($c) => trim($c))->filter()->unique()->values()->all();
    }

    /**
     * Replace the order's Chinese tracking numbers with $list. Numbers that stay keep the item
     * they were on; removed ones are dropped; brand-new ones go on the first item.
     */
    public function setChinaTrackings(array $list): void
    {
        $list = array_values(array_unique(array_filter(array_map(fn ($c) => trim((string) $c), $list))));
        $items = $this->items()->orderBy('id')->get();
        if ($items->isEmpty()) {
            if ($list) {
                OrderItem::create(['order_id' => $this->id, 'product_name' => $this->cargo_description ?: 'Shipment',
                    'china_tracking_number' => implode(', ', $list), 'quantity' => 1, 'weight_kg' => 0, 'status' => 'pending']);
            }
            return;
        }
        $placed = [];
        foreach ($items as $it) {
            $mine = collect(preg_split('/[\s,;|]+/', (string) $it->china_tracking_number, -1, PREG_SPLIT_NO_EMPTY))
                ->filter(fn ($c) => in_array($c, $list, true))->unique()->values()->all();
            $placed = array_merge($placed, $mine);
            $it->china_tracking_number = $mine ? implode(', ', $mine) : null;
        }
        $new = array_values(array_diff($list, $placed));
        if ($new) {
            $first = $items->first();
            $first->china_tracking_number = implode(', ', array_filter(array_merge(
                $first->china_tracking_number ? [$first->china_tracking_number] : [], $new)));
        }
        foreach ($items as $it) {
            if ($it->isDirty()) $it->save();
        }
    }

    public function cartons() {
        return $this->hasMany(OrderCarton::class, 'order_id');
    }

    public static function ensureSelfReceiveColumns(): void {
        try {
            if (!\App\Support\SchemaGuard::hasColumn('orders', 'self_received')) {
                Schema::table('orders', function ($t) {
                    $t->boolean('self_received')->default(false);
                    $t->string('received_name')->nullable();
                    $t->string('received_number')->nullable();
                });
            }
        } catch (\Throwable $e) {}
    }

    public static function ensureShipperColumns(): void {
        try {
            if (!\App\Support\SchemaGuard::hasColumn('orders', 'shipper_name')) {
                Schema::table('orders', function ($t) {
                    $t->string('shipper_name')->nullable();
                    $t->string('shipper_phone')->nullable();
                    $t->string('shipper_email')->nullable();
                    $t->text('shipper_address')->nullable();
                });
            }
        } catch (\Throwable $e) {}
    }

    /**
     * orders.status may have been created as a fixed ENUM — a new status such as
     * "flight_arrived" would then fail with "Data truncated". Widen it to VARCHAR once.
     */
    public static function ensureStatusColumn(): void {
        static $done = false;
        if ($done) return;
        $done = true;
        try {
            if (\Illuminate\Support\Facades\Cache::get('orders_status_is_varchar')) return;
            $col = \DB::selectOne("SHOW COLUMNS FROM orders WHERE Field = 'status'");
            if ($col && stripos($col->Type, 'enum') !== false) {
                \DB::statement("ALTER TABLE orders MODIFY status VARCHAR(40) NOT NULL DEFAULT 'pending'");
            }
            \Illuminate\Support\Facades\Cache::forever('orders_status_is_varchar', true);
        } catch (\Throwable $e) {
            // not MySQL (tests) or no permission — nothing to do
        }
    }

    public static function ensureCpleColumn(): void {
        self::ensureStatusColumn();
        try {
            if (!\App\Support\SchemaGuard::hasColumn('orders', 'cple_tracking_number')) {
                Schema::table('orders', function ($t) {
                    $t->string('cple_tracking_number')->nullable()->unique();
                });
            }
        } catch (\Throwable $e) {}
    }

    public static function ensureChargeUnitColumn(): void {
        try {
            if (!\App\Support\SchemaGuard::hasColumn('orders', 'charge_unit')) {
                Schema::table('orders', function ($t) {
                    $t->string('charge_unit')->nullable()->default('kg'); // kg | piece | cbm | all_in
                    $t->decimal('charge_rate', 12, 2)->nullable()->default(0);
                });
            }
            if (!\App\Support\SchemaGuard::hasColumn('orders', 'cost_rate')) {
                Schema::table('orders', function ($t) {
                    $t->decimal('cost_rate', 12, 2)->nullable()->default(0); // cost per charge_unit, for profit/loss
                });
            }
        } catch (\Throwable $e) {}
    }

    public static function ensureNewOrderColumns(): void {
        try {
            if (!\App\Support\SchemaGuard::hasColumn('orders', 'customer_reference')) {
                Schema::table('orders', function ($t) {
                    $t->string('customer_reference')->nullable();
                    $t->decimal('carton_length_cm', 8, 2)->nullable();
                    $t->decimal('carton_width_cm', 8, 2)->nullable();
                    $t->decimal('carton_height_cm', 8, 2)->nullable();
                });
            }
        } catch (\Throwable $e) {}
    }

    public static function ensureContainerDispatchColumns(): void {
        try {
            if (!\App\Support\SchemaGuard::hasColumn('orders', 'carrier_name')) {
                Schema::table('orders', function ($t) {
                    $t->string('carrier_name')->nullable();
                    $t->string('container_code')->nullable();
                    $t->date('load_date')->nullable();
                    $t->string('so_number')->nullable();
                });
            }
            if (!\App\Support\SchemaGuard::hasColumn('orders', 'packing_list_path')) {
                Schema::table('orders', function ($t) {
                    $t->string('packing_list_path')->nullable();
                });
            }
            if (!\App\Support\SchemaGuard::hasColumn('orders', 'container_status')) {
                Schema::table('orders', function ($t) {
                    $t->string('container_status')->nullable(); // loading|dispatched|at_sea|arrived|customs|clearance_completed|closed
                });
            }
            if (!\App\Support\SchemaGuard::hasColumn('orders', 'container_status_history')) {
                Schema::table('orders', function ($t) {
                    $t->text('container_status_history')->nullable(); // JSON: {status_key: iso8601_datetime}
                });
            }
        } catch (\Throwable $e) {}
    }

    public static function ensureCostingTeamColumn(): void {
        try {
            if (!\App\Support\SchemaGuard::hasColumn('orders', 'costing_team')) {
                Schema::table('orders', function ($t) {
                    $t->string('costing_team')->nullable(); // MIT | LHE | KHI
                });
            }
        } catch (\Throwable $e) {}
    }

    public static $seaCostingTeams = ['MIT' => 'MIT', 'LHE' => 'LHE', 'KHI' => 'KHI'];

    protected $fillable = [
        'order_number','customer_id','sea_status','shipment_type',
        'container_number','bl_number','vessel_name','eta_date','etd_date','total_cbm','rate_per_cbm','packing_list_path',
        'customer_reference','carton_length_cm','carton_width_cm','carton_height_cm',
        'carrier_name','container_code','load_date','so_number','container_status','container_status_history',
        'origin_city','destination_city','cargo_description','special_instructions',
        'rate_per_kg','rate_per_cbm','cost_price_per_kg','selling_price_per_kg','profit_amount','loss_amount',
        'charge_unit','charge_rate','cost_rate','costing_team',
        'additional_charges','additional_charges_note',
        'customs_charges','handling_charges','delivery_charges',
        'total_weight_kg','total_chargeable_weight','total_cbm','total_pieces',
        'freight_amount','total_amount',
        'status',
        'order_date','china_received_date','departure_date',
        'inbound_date','karachi_received_date',
        'customs_clearance_date','delivery_date','flight_number',
        'speedaf_tracking_number','cple_tracking_number',
        'tcs_tracking_number','local_courier',
        'payment_received','payment_received_at',
        'self_received','received_name','received_number',
        'shipper_name','shipper_phone','shipper_email','shipper_address',
        'invoice_id','assigned_to','created_by','branch_id'
    ];

    protected $casts = [
        'air_pricing' => 'array',
        'order_date'            => 'date',
        'china_received_date'   => 'date',
        'departure_date'        => 'date',
        'inbound_date'          => 'date',
        'load_date'             => 'date',
        'eta_date'              => 'date',
        'etd_date'              => 'date',
        'karachi_received_date' => 'date',
        'customs_clearance_date'=> 'date',
        'delivery_date'         => 'date',
        'payment_received'      => 'boolean',
        'payment_received_at'   => 'datetime',
        'container_status_history' => 'array',
    ];

    // ── Relationships ──────────────────────────────
    public function customer()   { return $this->belongsTo(Customer::class); }
    public function assignedTo() { return $this->belongsTo(User::class,'assigned_to'); }
    public function branch()     { return $this->belongsTo(Branch::class); }
    public function createdBy()  { return $this->belongsTo(User::class,'created_by'); }
    public function items()      { return $this->hasMany(OrderItem::class)->orderBy('id'); }
    public function history()    { return $this->hasMany(OrderHistory::class)->latest(); }
    public function invoice()    { return $this->belongsTo(Invoice::class); }

    // ── Generate Numbers ───────────────────────────
    public static function generateNumber(): string {
        $year  = date('Y');
        $count = self::withoutGlobalScope('salesParcel')->whereYear('created_at',$year)->withTrashed()->count()+1;
        return 'SPD-ORD-'.$year.'-'.str_pad($count,3,'0',STR_PAD_LEFT);
    }

    /**
     * The orders list pages filter on these columns; with no indexes every page scans the whole
     * table, which gets slower with each shipment. Created once (MySQL only), then remembered.
     */
    public static function ensureIndexes(): void {
        try {
            if (\DB::getDriverName() !== 'mysql' || \Illuminate\Support\Facades\Cache::get('orders_indexes_v1')) return;
            $have = collect(\DB::select('SHOW INDEX FROM orders'))->pluck('Column_name')->all();
            $want = ['shipment_type', 'status', 'sea_status', 'branch_id', 'container_number', 'created_at'];
            foreach ($want as $col) {
                if (in_array($col, $have, true) || !\App\Support\SchemaGuard::hasColumn('orders', $col)) continue;
                try { \DB::statement("CREATE INDEX orders_{$col}_idx ON orders ({$col})"); } catch (\Throwable $e) {}
            }
            \Illuminate\Support\Facades\Cache::forever('orders_indexes_v1', true);
        } catch (\Throwable $e) {}
    }

    // Lazily creates the tracking_sequences table if it doesn't exist yet
    // (this table was never in a migration, so on any fresh/older DB it's missing).
    public static function ensureTrackingSequencesTable(): void {
        try {
            if (!\App\Support\SchemaGuard::hasTable('tracking_sequences')) {
                Schema::create('tracking_sequences', function ($t) {
                    $t->id();
                    $t->string('type');
                    $t->integer('year')->default(0);
                    $t->unsignedBigInteger('last_number')->default(0);
                    $t->timestamps();
                    $t->unique(['type','year']);
                });
            }
        } catch (\Throwable $e) {}
    }

    public static function generateSpeedafTracking(string $type): string {
        self::ensureTrackingSequencesTable();
        $year   = date('Y');
        $prefix = strtolower($type)==='air'?'SPD-AIR':'SPD-SEA';
        // Lock the sequence row so two simultaneous requests can't both read N and hand out N+1.
        $num = \DB::transaction(function () use ($type, $year) {
            $seq = \DB::table('tracking_sequences')->where('type',$type)->where('year',$year)->lockForUpdate()->first();
            if (!$seq) {
                \DB::table('tracking_sequences')->insert(['type'=>$type,'year'=>$year,'last_number'=>1]);
                return 1;
            }
            \DB::table('tracking_sequences')->where('type',$type)->where('year',$year)->update(['last_number' => $seq->last_number + 1]);
            return $seq->last_number + 1;
        });
        return $prefix.'-'.$year.'-'.str_pad($num,4,'0',STR_PAD_LEFT);
    }

    // CPLE (China Pakistan Logistics Expert) brand tracking number.
    // Air numbers: PK  + current year + 4 random (non-sequential) digits, e.g. PK20269675.
    // Sea numbers: PKS + current year + 4 random (non-sequential) digits, e.g. PKS20269675.
    // The last 4 digits are deliberately randomized rather than an incrementing
    // counter (0001, 0002, ...) per business requirement — uniqueness is enforced
    // by checking against existing order_number/cple_tracking_number values and
    // retrying on collision, not by the number being sequential.
    public static function generateCpleTracking(string $type): string {
        $type = strtolower($type) === 'sea' ? 'sea' : 'air';
        return $type === 'sea' ? self::generatePkTracking('PKS') : self::generatePkTracking('PK');
    }

    // PK/PKS + year + 4 random digits (e.g. PK20269675 / PKS20269675). Retries on
    // collision so the number is still guaranteed unique despite not being a plain sequence.
    public static function generatePkTracking(string $prefix): string {
        $year = date('Y');
        for ($attempt = 0; $attempt < 30; $attempt++) {
            $rand = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
            $candidate = $prefix.$year.$rand;
            $taken = self::withoutGlobalScope('salesParcel')->withTrashed()
                ->where(function ($q) use ($candidate) {
                    $q->where('order_number', $candidate)->orWhere('cple_tracking_number', $candidate);
                })->exists();
            if (!$taken) {
                return $candidate;
            }
        }
        // Astronomically unlikely fallback (all 10,000 combos for this year taken) —
        // append a millisecond-based suffix so we still never collide or block order creation.
        return $prefix.$year.substr((string) round(microtime(true) * 1000), -4);
    }

    // Kept for backward compatibility with any external caller expecting the old name.
    public static function generatePkAirTracking(): string {
        return self::generatePkTracking('PK');
    }

    // ── Status Color ───────────────────────────────
    public function getStatusColorAttribute(): string {
        return match($this->status) {
            'pending'               => 'secondary',
            'shipment_inbound'      => 'primary',
            'clearance_in_process'  => 'info',
            'delivery_to_airport'   => 'info',
            'flight_departed'       => 'primary',
            'flight_arrived'        => 'info',
            'customs'               => 'warning',
            'khi_warehouse'         => 'success',
            'payment_received'      => 'warning',
            'departed_for_tcs'      => 'primary',
            'delivered'             => 'success',
            'cancelled'             => 'danger',
            default                 => 'secondary',
        };
    }

    // ── Status Label ───────────────────────────────
    public function getStatusLabelAttribute(): string {
        return match($this->status) {
            'pending'               => 'Pending',
            'shipment_inbound'      => 'Shipment Inbound',
            'clearance_in_process'  => 'Clearance in Process',
            'delivery_to_airport'   => 'Delivery to Airport',
            'flight_departed'       => 'Flight Departed',
            'flight_arrived'        => 'Flight Arrived',
            'customs'               => 'Customs',
            'khi_warehouse'         => 'Arrived KHI Warehouse',
            'payment_received'      => 'Payment Received',
            'departed_for_tcs'      => 'Departed for TCS',
            'delivered'             => 'Delivered',
            'cancelled'             => 'Cancelled',
            default                 => ucfirst(str_replace('_',' ',$this->status)),
        };
    }

    // ── Next Status (SEQUENTIAL ONLY) ──────────────
    public function getStatusStepAttribute(): int {
        return match($this->status) {
            'pending'               => 1,
            'shipment_inbound'      => 2,
            'clearance_in_process'  => 3,
            'delivery_to_airport'   => 4,
            'flight_departed'       => 5,
            'flight_arrived'        => 6,
            'customs'               => 7,
            'khi_warehouse'         => 8,
            'payment_received'      => 9,
            'departed_for_tcs'      => 10,
            'delivered'             => 11,
            default                 => 1,
        };
    }

    public function getNextStatusAttribute(): ?string {
        return match($this->status) {
            'pending'               => 'shipment_inbound',
            'shipment_inbound'      => 'clearance_in_process',
            'clearance_in_process'  => 'delivery_to_airport',
            'delivery_to_airport'   => 'flight_departed',
            'flight_departed'       => 'flight_arrived',
            'flight_arrived'        => 'customs',
            'customs'               => 'khi_warehouse',
            'khi_warehouse'         => 'payment_received',
            'payment_received'      => 'departed_for_tcs',
            'departed_for_tcs'      => 'delivered',
            default                 => null,
        };
    }

    public function getNextStatusLabelAttribute(): ?string {
        return match($this->next_status) {
            'shipment_inbound'      => 'Mark Inbound',
            'clearance_in_process'  => 'Clearance Started',
            'delivery_to_airport'   => 'Sent to Airport',
            'flight_departed'       => 'Flight Departed',
            'flight_arrived'        => 'Flight Arrived',
            'customs'               => 'Reached Customs',
            'khi_warehouse'         => 'Arrived KHI',
            'payment_received'      => 'Payment Collected',
            'departed_for_tcs'      => 'Dispatch via TCS',
            'delivered'             => 'Mark Delivered',
            default                 => null,
        };
    }

    public function getTypeIconAttribute(): string {
        return $this->shipment_type==='air' ? 'Air' : 'Sea';
    }

    public function getProfitLossAttribute(): array {
        $profit = floatval($this->profit_amount ?? 0);
        $loss   = floatval($this->loss_amount ?? 0);
        $net    = $profit - $loss;
        return [
            'profit'     => $profit,
            'loss'       => $loss,
            'net'        => $net,
            'is_profit'  => $net >= 0,
        ];
    }

    /**
     * Called before deleting an order. Deletes the order's own invoice when it is safe,
     * otherwise returns a message explaining why the order can't be deleted:
     * - the invoice also bills other orders (deleting it would wipe their billing too), or
     * - money has already been received against it.
     */
    public function releaseInvoiceForDeletion(): ?string {
        if (!$this->invoice_id) {
            return null;
        }
        $invoice = \App\Models\Invoice::find($this->invoice_id);
        if (!$invoice) {
            return null;
        }
        $shared = self::withoutGlobalScope('salesParcel')->where('invoice_id', $invoice->id)->where('id', '!=', $this->id)->exists();
        if ($shared) {
            return "This order is billed on invoice {$invoice->invoice_number} together with other orders. Remove it from that invoice first.";
        }
        // invoice made by the sheet sync whose only payments are the sheet's own "SHEET-…" rows → goes with the order
        $sheetOnly = str_contains((string) $invoice->notes, '[sheet-sync]')
            && !$invoice->payments()->where(fn ($w) => $w->whereNull('reference_number')->orWhere('reference_number', 'not like', 'SHEET-%'))->exists();
        if ($sheetOnly) {
            $invoice->payments()->delete();
        } elseif ($invoice->payments()->exists() || (float) $invoice->paid_amount > 0) {
            return "Invoice {$invoice->invoice_number} already has payments recorded. Void or delete the invoice first.";
        }
        $invoice->items()->delete();
        $invoice->delete();
        return null;
    }

    public function canGenerateInvoice(): bool {
        return !$this->pendingAirDetails() && in_array($this->status, [
            'khi_warehouse','payment_received','departed_for_tcs','delivered'
        ]) && !$this->invoice_id;
    }

    public function previewTotals(?float $itemWeight = null): void {
        if ($this->air_pricing) {
            $this->fill(\App\Support\AirRates::fields($this->air_pricing,$this->shipmentExtras()));
            return;
        }
        $tw = $itemWeight ?? $this->items->sum('weight_kg');

        // "All In" is a single flat price for the whole order — it must never
        // be multiplied by weight (or any other basis). Every other charge
        // unit (kg/cbm/piece) is still rate × basis as before.
        if (($this->charge_unit ?? 'kg') === 'all_in') {
            $freight = floatval($this->charge_rate ?? 0);
        } else {
            $basis=$this->shipment_type==='air' && ($this->charge_unit ?: 'kg')==='kg'
                ? ((float)$this->total_chargeable_weight ?: $tw) : $tw;
            $freight = round($basis * floatval($this->rate_per_kg ?? 0),2);
        }

        $total = $freight
            + floatval($this->additional_charges ?? 0)
            + floatval($this->customs_charges ?? 0)
            + floatval($this->handling_charges ?? 0)
            + floatval($this->delivery_charges ?? 0);
        $this->fill([
            'total_weight_kg'  => $tw,
            'freight_amount'   => $freight,
            'total_amount'     => $total,
        ]);
    }
}
