<?php
// ============================================================
// SAVE EACH CLASS INTO ITS OWN FILE IN app/Models/
// e.g. app/Models/User.php, app/Models/Customer.php, etc.
// ============================================================

// ============================================================
// app/Models/User.php
// ============================================================
namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;

class User extends Authenticatable
{
    use Notifiable, SoftDeletes;

    protected $fillable = [
        'name','email','password','role','phone','avatar','status',
        'last_login_at','last_login_ip'
    ];

    protected $hidden = ['password','remember_token'];

    protected $casts = ['last_login_at' => 'datetime'];

    public function isAdmin(): bool { return $this->role === 'admin'; }
    public function isActive(): bool { return $this->status === 'active'; }

    public function customers() { return $this->hasMany(Customer::class, 'assigned_to'); }
    public function inquiries() { return $this->hasMany(Inquiry::class, 'assigned_to'); }
    public function notifications() { return $this->hasMany(Notification::class); }
    public function unreadNotifications() { return $this->notifications()->where('is_read', 0); }

    public function getAvatarUrlAttribute(): string {
        return $this->avatar
            ? asset('storage/'.$this->avatar)
            : 'https://ui-avatars.com/api/?name='.urlencode($this->name).'&background=1a56db&color=fff';
    }
}


// ============================================================
// app/Models/Customer.php
// ============================================================
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'customer_code','name','company_name','mobile','whatsapp','email',
        'city','address','service_type','source','notes','assigned_to',
        'status','created_by'
    ];

    public function assignedTo() { return $this->belongsTo(User::class, 'assigned_to'); }
    public function createdBy() { return $this->belongsTo(User::class, 'created_by'); }
    public function inquiries() { return $this->hasMany(Inquiry::class); }
    public function quotations() { return $this->hasMany(Quotation::class); }
    public function shipments() { return $this->hasMany(Shipment::class); }

    public static function generateCode(): string {
        $last = self::withTrashed()->latest()->first();
        $num = $last ? (intval(substr($last->customer_code, -4)) + 1) : 1;
        return 'CUST-'.str_pad($num, 4, '0', STR_PAD_LEFT);
    }

    public function getServiceTypeLabelAttribute(): string {
        return match($this->service_type) {
            'air_cargo' => 'Air Cargo',
            'sea_cargo' => 'Sea Cargo',
            'both' => 'Air & Sea',
            default => ucfirst($this->service_type)
        };
    }
}


// ============================================================
// app/Models/Inquiry.php
// ============================================================
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Inquiry extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'inquiry_number','customer_id','service_type','origin_city','destination_city',
        'cargo_description','estimated_weight','estimated_cbm','status','lost_reason',
        'assigned_to','follow_up_date','follow_up_time','follow_up_notes','priority','created_by'
    ];

    protected $casts = ['follow_up_date' => 'date'];

    public function customer() { return $this->belongsTo(Customer::class); }
    public function assignedTo() { return $this->belongsTo(User::class, 'assigned_to'); }
    public function createdBy() { return $this->belongsTo(User::class, 'created_by'); }
    public function history() { return $this->hasMany(InquiryHistory::class)->latest(); }
    public function quotations() { return $this->hasMany(Quotation::class); }

    public static function generateNumber(): string {
        $year = date('Y');
        $count = self::whereYear('created_at', $year)->count() + 1;
        return 'INQ-'.$year.'-'.str_pad($count, 3, '0', STR_PAD_LEFT);
    }

    public function getStatusColorAttribute(): string {
        return match($this->status) {
            'new_lead' => 'primary',
            'follow_up' => 'warning',
            'quotation_sent' => 'info',
            'negotiation' => 'secondary',
            'confirmed' => 'success',
            'lost' => 'danger',
            default => 'secondary'
        };
    }

    public function getStatusLabelAttribute(): string {
        return match($this->status) {
            'new_lead' => 'New Lead',
            'follow_up' => 'Follow Up',
            'quotation_sent' => 'Quotation Sent',
            'negotiation' => 'Negotiation',
            'confirmed' => 'Confirmed',
            'lost' => 'Lost',
            default => ucfirst($this->status)
        };
    }
}


// ============================================================
// app/Models/InquiryHistory.php
// ============================================================
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InquiryHistory extends Model
{
    public $timestamps = false;
    protected $fillable = ['inquiry_id','old_status','new_status','notes','changed_by'];
    protected $casts = ['created_at' => 'datetime'];
    const CREATED_AT = 'created_at';

    public function inquiry() { return $this->belongsTo(Inquiry::class); }
    public function changedBy() { return $this->belongsTo(User::class, 'changed_by'); }
}


// ============================================================
// app/Models/Quotation.php
// ============================================================
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Quotation extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'quotation_number','inquiry_id','customer_id','service_type',
        'origin_city','destination_city','cargo_description',
        'chargeable_weight','rate_per_kg','cbm','rate_per_cbm','weight_kg','transit_days',
        'freight_charges','customs_charges','handling_charges','delivery_charges',
        'other_charges','discount','total_amount','currency',
        'validity_date','terms_conditions','notes','status','created_by'
    ];

    protected $casts = ['validity_date' => 'date'];

    public function customer() { return $this->belongsTo(Customer::class); }
    public function inquiry() { return $this->belongsTo(Inquiry::class); }
    public function createdBy() { return $this->belongsTo(User::class, 'created_by'); }
    public function shipments() { return $this->hasMany(Shipment::class); }

    public static function generateNumber(): string {
        $year = date('Y');
        $count = self::whereYear('created_at', $year)->count() + 1;
        return 'QT-'.$year.'-'.str_pad($count, 3, '0', STR_PAD_LEFT);
    }

    public function getStatusColorAttribute(): string {
        return match($this->status) {
            'draft' => 'secondary',
            'sent' => 'info',
            'accepted' => 'success',
            'rejected' => 'danger',
            'expired' => 'warning',
            default => 'secondary'
        };
    }

    public function computeTotal(): float {
        $subtotal = $this->freight_charges + $this->customs_charges +
                    $this->handling_charges + $this->delivery_charges + $this->other_charges;
        return max(0, $subtotal - $this->discount);
    }
}


// ============================================================
// app/Models/Shipment.php
// ============================================================
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Shipment extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'tracking_number','shipment_type','customer_id','quotation_id',
        'origin_country','origin_city','destination_country','destination_city',
        'cargo_description','weight_kg','cbm','pieces',
        'freight_cost','customs_cost','handling_cost','delivery_cost','total_cost',
        'departure_date','estimated_arrival','actual_arrival','delivery_date',
        'status','status_notes','assigned_to','created_by'
    ];

    protected $casts = [
        'departure_date' => 'date',
        'estimated_arrival' => 'date',
        'actual_arrival' => 'date',
        'delivery_date' => 'date',
    ];

    public function customer() { return $this->belongsTo(Customer::class); }
    public function quotation() { return $this->belongsTo(Quotation::class); }
    public function assignedTo() { return $this->belongsTo(User::class, 'assigned_to'); }
    public function createdBy() { return $this->belongsTo(User::class, 'created_by'); }
    public function history() { return $this->hasMany(ShipmentHistory::class)->latest(); }

    public static function generateTracking(string $type): string {
        $prefix = strtoupper($type) === 'air' ? 'SPD-AIR' : 'SPD-SEA';
        $year = date('Y');
        $count = self::where('shipment_type', $type)->whereYear('created_at', $year)->count() + 1;
        return $prefix.'-'.$year.'-'.str_pad($count, 3, '0', STR_PAD_LEFT);
    }

    public function getStatusColorAttribute(): string {
        return match($this->status) {
            'pending' => 'secondary',
            'in_warehouse' => 'primary',
            'in_transit' => 'info',
            'customs_clearance' => 'warning',
            'out_for_delivery' => 'primary',
            'delivered' => 'success',
            'cancelled' => 'danger',
            default => 'secondary'
        };
    }

    public function getStatusLabelAttribute(): string {
        return match($this->status) {
            'pending' => 'Pending',
            'in_warehouse' => 'In Warehouse',
            'in_transit' => 'In Transit',
            'customs_clearance' => 'Customs Clearance',
            'out_for_delivery' => 'Out for Delivery',
            'delivered' => 'Delivered',
            'cancelled' => 'Cancelled',
            default => ucfirst($this->status)
        };
    }

    public function getStatusStepAttribute(): int {
        return match($this->status) {
            'pending' => 1, 'in_warehouse' => 2, 'in_transit' => 3,
            'customs_clearance' => 4, 'out_for_delivery' => 5, 'delivered' => 6,
            default => 0
        };
    }
}


// ============================================================
// app/Models/ShipmentHistory.php
// ============================================================
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShipmentHistory extends Model
{
    public $timestamps = false;
    protected $fillable = ['shipment_id','old_status','new_status','location','notes','changed_by'];
    protected $casts = ['created_at' => 'datetime'];
    const CREATED_AT = 'created_at';

    public function shipment() { return $this->belongsTo(Shipment::class); }
    public function changedBy() { return $this->belongsTo(User::class, 'changed_by'); }
}


// ============================================================
// app/Models/Notification.php
// ============================================================
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    public $timestamps = false;
    protected $fillable = [
        'user_id','type','title','message','related_type','related_id','is_read','read_at'
    ];
    protected $casts = ['is_read' => 'boolean', 'read_at' => 'datetime', 'created_at' => 'datetime'];
    const CREATED_AT = 'created_at';

    public function user() { return $this->belongsTo(User::class); }
}


// ============================================================
// app/Models/AuditLog.php
// ============================================================
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    public $timestamps = false;
    protected $fillable = [
        'user_id','user_name','action','model_type','model_id',
        'old_values','new_values','ip_address','user_agent'
    ];
    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'created_at' => 'datetime'
    ];
    const CREATED_AT = 'created_at';

    public function user() { return $this->belongsTo(User::class); }

    public static function log(string $action, $model = null, array $old = [], array $new = []): void {
        self::create([
            'user_id' => auth()->id(),
            'user_name' => auth()->user()?->name,
            'action' => $action,
            'model_type' => $model ? class_basename($model) : null,
            'model_id' => $model?->id,
            'old_values' => $old ?: null,
            'new_values' => $new ?: null,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }
}
