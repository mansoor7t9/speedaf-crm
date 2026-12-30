<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class OrderItem extends Model {
    use ScopesSalesParcels;

    /** Per-tracking "Mark" (the customer's carton mark) — added lazily, like the other optional columns. */
    public static function ensureMarkColumn(): void {
        try {
            if (!\App\Support\SchemaGuard::hasColumn('order_items', 'mark')) {
                \Illuminate\Support\Facades\Schema::table('order_items', fn ($t) => $t->string('mark', 120)->nullable());
            }
        } catch (\Throwable $e) {}
    }

    protected $fillable = [
        'order_id','china_tracking_number','speedaf_tracking_number',
        'product_name','product_category','quantity','cartons',
        'weight_kg','actual_weight_kg','chargeable_weight_kg',
        'rate_per_kg','rate_per_piece','freight_amount',
        'length_cm','width_cm','height_cm','cbm','mark',
        'china_received_date','china_received_by',
        'karachi_received_date','karachi_received_by',
        'received_at_china','photo_path','status','notes'
    ];
    protected $casts = ['china_received_date'=>'date','karachi_received_date'=>'date','received_at_china'=>'datetime'];
    public function order() { return $this->belongsTo(Order::class); }
    public function getStatusLabelAttribute(): string {
        return match($this->status){'pending'=>'Pending','china_warehouse'=>'China Warehouse','in_transit'=>'In Transit','karachi_warehouse'=>'Karachi Arrived','delivered'=>'Delivered',default=>ucfirst($this->status)};
    }
}
