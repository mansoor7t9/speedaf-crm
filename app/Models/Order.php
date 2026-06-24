<?php
// Replace app/Models/Order.php completely

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'order_number','customer_id','quotation_id','shipment_type',
        'origin_city','destination_city','cargo_description','special_instructions',
        'rate_per_kg','rate_per_cbm',
        'additional_charges','additional_charges_note',
        'customs_charges','handling_charges','delivery_charges',
        'total_weight_kg','total_cbm','total_pieces',
        'freight_amount','total_amount',
        'status',
        'order_date','china_received_date','departure_date',
        'estimated_arrival','karachi_received_date',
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
        'karachi_received_date'  => 'date',
        'customs_clearance_date' => 'date',
        'delivery_date'          => 'date',
        'payment_received'       => 'boolean',
        'payment_received_at'    => 'datetime',
    ];

    // ── Relationships ──────────────────────────────────────
    public function customer()   { return $this->belongsTo(Customer::class); }
    public function quotation()  { return $this->belongsTo(Quotation::class); }
    public function assignedTo() { return $this->belongsTo(User::class, 'assigned_to'); }
    public function createdBy()  { return $this->belongsTo(User::class, 'created_by'); }
    public function items()      { return $this->hasMany(OrderItem::class)->orderBy('id'); }
    public function history()    { return $this->hasMany(OrderHistory::class)->latest(); }
    public function invoice()    { return $this->belongsTo(Invoice::class); }

    // ── Auto generate order number ─────────────────────────
    public static function generateNumber(): string
    {
        $year  = date('Y');
        $count = self::whereYear('created_at', $year)->withTrashed()->count() + 1;
        return 'SPD-ORD-' . $year . '-' . str_pad($count, 3, '0', STR_PAD_LEFT);
    }

    // ── Auto generate Speedaf tracking ────────────────────
    public static function generateSpeedafTracking(string $type): string
    {
        $year   = date('Y');
        $prefix = strtolower($type) === 'air' ? 'SPD-AIR' : 'SPD-SEA';

        $seq = \DB::table('tracking_sequences')
            ->where('type', $type)->where('year', $year)->first();

        if (!$seq) {
            \DB::table('tracking_sequences')->insert([
                'type' => $type, 'year' => $year, 'last_number' => 1
            ]);
            $num = 1;
        } else {
            \DB::table('tracking_sequences')
                ->where('type', $type)->where('year', $year)
                ->increment('last_number');
            $num = $seq->last_number + 1;
        }

        return $prefix . '-' . $year . '-' . str_pad($num, 4, '0', STR_PAD_LEFT);
    }

    // ── Status helpers ─────────────────────────────────────
    public function getStatusColorAttribute(): string
    {
        return match($this->status) {
            'pending'             => 'secondary',
            'china_warehouse'     => 'primary',
            'tracking_generated'  => 'info',
            'in_transit'          => 'info',
            'customs_clearance'   => 'warning',
            'karachi_warehouse'   => 'success',
            'last_mile_delivery'  => 'primary',
            'delivered'           => 'success',
            'cancelled'           => 'danger',
            default               => 'secondary',
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return match($this->status) {
            'pending'             => '⏳ Pending',
            'china_warehouse'     => '🏭 China Warehouse',
            'tracking_generated'  => '🏷️ Tracking Generated',
            'in_transit'          => '✈️ Cargo Departed',
            'customs_clearance'   => '🛃 Customs Clearance',
            'karachi_warehouse'   => '🏢 Karachi Warehouse',
            'last_mile_delivery'  => '🚚 Last Mile Delivery',
            'delivered'           => '✅ Delivered',
            'cancelled'           => '❌ Cancelled',
            default               => ucfirst(str_replace('_', ' ', $this->status)),
        };
    }

    public function getStatusStepAttribute(): int
    {
        return match($this->status) {
            'pending'            => 1,
            'china_warehouse'    => 2,
            'tracking_generated' => 3,
            'in_transit'         => 4,
            'customs_clearance'  => 5,
            'karachi_warehouse'  => 6,
            'last_mile_delivery' => 7,
            'delivered'          => 8,
            default              => 0,
        };
    }

    // ── Business logic checks ──────────────────────────────
    public function canGenerateInvoice(): bool
    {
        return in_array($this->status, [
                'karachi_warehouse', 'last_mile_delivery', 'delivered'
            ]) && !$this->invoice_id;
    }

    public function canMoveToLastMile(): bool
    {
        return $this->status === 'karachi_warehouse' && $this->payment_received;
    }

    public function getTypeIconAttribute(): string
    {
        return $this->shipment_type === 'air' ? '✈️' : '🚢';
    }

    // ── Recalculate totals ─────────────────────────────────
    public function recalculateTotals(): void
    {
        $items   = $this->items;
        $tw      = $items->sum('weight_kg');
        $tc      = $items->sum('cbm');
        $tp      = $items->sum('quantity');
        $freight = $this->shipment_type === 'air'
            ? ($tw * $this->rate_per_kg)
            : ($tc * $this->rate_per_cbm);

        $total = $freight
            + ($this->additional_charges ?? 0)
            + ($this->customs_charges ?? 0)
            + ($this->handling_charges ?? 0)
            + ($this->delivery_charges ?? 0);

        $this->update([
            'total_weight_kg' => $tw,
            'total_cbm'       => $tc,
            'total_pieces'    => $tp,
            'freight_amount'  => $freight,
            'total_amount'    => $total,
        ]);
    }
}
