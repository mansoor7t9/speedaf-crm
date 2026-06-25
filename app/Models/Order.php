<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model {
    use SoftDeletes;

    protected $fillable = [
        'order_number','customer_id','quotation_id','shipment_type',
        'origin_city','destination_city','cargo_description','special_instructions',
        'rate_per_kg','rate_per_cbm',
        'additional_charges','additional_charges_note',
        'customs_charges','handling_charges','delivery_charges',
        'total_weight_kg','total_chargeable_weight','total_cbm','total_pieces',
        'freight_amount','total_amount',
        'status',
        'order_date','china_received_date','departure_date',
        'estimated_arrival','inbound_date','karachi_received_date',
        'customs_clearance_date','delivery_date',
        'flight_number',
        'tcs_tracking_number','local_courier',
        'payment_received','payment_received_at',
        'invoice_id','assigned_to','created_by'
    ];

    protected $casts = [
        'order_date'             => 'date',
        'china_received_date'    => 'date',
        'departure_date'         => 'date',
        'estimated_arrival'      => 'date',
        'inbound_date'           => 'date',
        'karachi_received_date'  => 'date',
        'customs_clearance_date' => 'date',
        'delivery_date'          => 'date',
        'payment_received'       => 'boolean',
        'payment_received_at'    => 'datetime',
    ];

    public function customer()   { return $this->belongsTo(Customer::class); }
    public function quotation()  { return $this->belongsTo(Quotation::class); }
    public function assignedTo() { return $this->belongsTo(User::class,'assigned_to'); }
    public function createdBy()  { return $this->belongsTo(User::class,'created_by'); }
    public function items()      { return $this->hasMany(OrderItem::class)->orderBy('id'); }
    public function history()    { return $this->hasMany(OrderHistory::class)->latest(); }
    public function invoice()    { return $this->belongsTo(Invoice::class); }

    public static function generateNumber(): string {
        $year = date('Y');
        $count = self::whereYear('created_at',$year)->withTrashed()->count()+1;
        return 'SPD-ORD-'.$year.'-'.str_pad($count,3,'0',STR_PAD_LEFT);
    }

    public static function generateSpeedafTracking(string $type): string {
        $year   = date('Y');
        $prefix = strtolower($type)==='air'?'SPD-AIR':'SPD-SEA';
        $seq = \DB::table('tracking_sequences')->where('type',$type)->where('year',$year)->first();
        if (!$seq) {
            \DB::table('tracking_sequences')->insert(['type'=>$type,'year'=>$year,'last_number'=>1]);
            $num = 1;
        } else {
            \DB::table('tracking_sequences')->where('type',$type)->where('year',$year)->increment('last_number');
            $num = $seq->last_number+1;
        }
        return $prefix.'-'.$year.'-'.str_pad($num,4,'0',STR_PAD_LEFT);
    }

    // ── Status helpers ──────────────────────────────
    public function getStatusColorAttribute(): string {
        return match($this->status) {
            'pending'             => 'secondary',
            'china_warehouse'     => 'primary',
            'tracking_generated'  => 'info',
            'in_transit'          => 'info',
            'customs_clearance'   => 'warning',
            'karachi_warehouse'   => 'success',
            'payments'            => 'warning',
            'last_mile_delivery'  => 'primary',
            'delivered'           => 'success',
            'cancelled'           => 'danger',
            default               => 'secondary',
        };
    }

    public function getStatusLabelAttribute(): string {
        return match($this->status) {
            'pending'             => '⏳ Pending',
            'china_warehouse'     => '🏭 China Warehouse',
            'tracking_generated'  => '🏷️ Tracking Generated',
            'in_transit'          => '✈️ In Transit',
            'customs_clearance'   => '🛃 Customs',
            'karachi_warehouse'   => '🏢 Karachi Warehouse',
            'payments'            => '💰 Payment Received',
            'last_mile_delivery'  => '🚚 Last Mile Delivery',
            'delivered'           => '✅ Delivered',
            'cancelled'           => '❌ Cancelled',
            default               => ucfirst(str_replace('_',' ',$this->status)),
        };
    }

    public function getStatusStepAttribute(): int {
        return match($this->status) {
            'pending'            => 1,
            'china_warehouse'    => 2,
            'tracking_generated' => 3,
            'in_transit'         => 4,
            'customs_clearance'  => 5,
            'karachi_warehouse'  => 6,
            'payments'           => 7,
            'last_mile_delivery' => 8,
            'delivered'          => 9,
            default              => 0,
        };
    }

    // ── Next allowed status (ONLY next step) ──────────
    public function getNextStatusAttribute(): ?string {
        return match($this->status) {
            'pending'            => 'china_warehouse',
            'china_warehouse'    => 'in_transit',
            'tracking_generated' => 'in_transit',
            'in_transit'         => 'customs_clearance',
            'customs_clearance'  => 'karachi_warehouse',
            'karachi_warehouse'  => 'payments',
            'payments'           => 'last_mile_delivery',
            'last_mile_delivery' => 'delivered',
            default              => null,
        };
    }

    public function getNextStatusLabelAttribute(): ?string {
        $next = $this->next_status;
        if (!$next) return null;
        return match($next) {
            'china_warehouse'    => '🏭 Mark China Received',
            'in_transit'         => '✈️ Mark Departed',
            'customs_clearance'  => '🛃 Mark Customs',
            'karachi_warehouse'  => '🏢 Mark Karachi Arrived',
            'payments'           => '💰 Mark Payment Received',
            'last_mile_delivery' => '🚚 Send for Delivery',
            'delivered'          => '✅ Mark Delivered',
            default              => ucfirst(str_replace('_',' ',$next)),
        };
    }

    public function getTypeIconAttribute(): string {
        return $this->shipment_type==='air'?'✈️':'🚢';
    }

    public function isActive(): bool { return $this->status !== 'cancelled'; }

    public function canGenerateInvoice(): bool {
        return in_array($this->status,['karachi_warehouse','payments','last_mile_delivery','delivered'])
            && !$this->invoice_id;
    }

    public function recalculateTotals(): void {
        $items   = $this->items()->get();
        $tw      = $items->sum('weight_kg');
        $tc      = $items->sum('cbm');
        $tp      = $items->sum('quantity');
        $freight = $this->shipment_type==='air'
            ? ($tw*floatval($this->rate_per_kg))
            : ($tc*floatval($this->rate_per_cbm));
        $total = $freight
            +floatval($this->additional_charges??0)
            +floatval($this->customs_charges??0)
            +floatval($this->handling_charges??0)
            +floatval($this->delivery_charges??0);
        $this->update([
            'total_weight_kg'=>$tw,'total_cbm'=>$tc,
            'total_pieces'=>$tp,'freight_amount'=>$freight,'total_amount'=>$total
        ]);
    }
}
