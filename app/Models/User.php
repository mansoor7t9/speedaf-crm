<?php
// Replace app/Models/User.php completely

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = [
        'name','email','password','role','status',
        'can_edit_orders','can_view_all_data',
        'can_manage_operations','can_manage_crm_tickets',
        'mobile','employee_code',
    ];

    protected $hidden = ['password','remember_token'];

    protected $casts = [
        'can_edit_orders'        => 'boolean',
        'can_view_all_data'      => 'boolean',
        'can_manage_operations'  => 'boolean',
        'can_manage_crm_tickets' => 'boolean',
    ];

    // ── Relationships ──────────────────────────────────────
    public function orders()      { return $this->hasMany(Order::class, 'assigned_to'); }
    public function createdOrders(){ return $this->hasMany(Order::class, 'created_by'); }
    public function customers()   { return $this->hasMany(Customer::class, 'created_by'); }
    public function tickets()     { return $this->hasMany(CrmTicket::class, 'created_by'); }
    public function inquiries()   { return $this->hasMany(Inquiry::class, 'assigned_to'); }
    public function branch()      { return $this->belongsTo(Branch::class); }
    public function country()     { return $this->belongsTo(Country::class); }

    // ── Role checks ────────────────────────────────────────
    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function isFinance(): bool
    {
        return in_array($this->role, ['super_admin', 'admin', 'finance']);
    }

    public function isSales(): bool
    {
        return $this->role === 'sales';
    }

    public function isOperationsRole(): bool
    {
        return in_array($this->role, ['super_admin', 'admin', 'operations']);
    }

    public function canViewAllData(): bool
    {
        return in_array($this->role, ['super_admin', 'admin', 'finance', 'operations']);
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, ['super_admin', 'admin']);
    }

    public function isOfficeBoy(): bool
    {
        return $this->role === 'office_boy';
    }

    public function isHQ(): bool
    {
        return $this->role === 'super_admin' && is_null($this->branch_id);
    }

    public function isCountryAdmin(): bool
    {
        return $this->role === 'country_admin';
    }

    public function isOperations(): bool
    {
        return in_array($this->role, ['super_admin', 'admin', 'operations'])
            || $this->can_manage_operations;
    }

    public function canEditOrders(): bool
    {
        return $this->isAdmin() || $this->can_edit_orders;
    }


    public function canManageCrmTickets(): bool
    {
        return $this->isAdmin() || $this->can_manage_crm_tickets;
    }

    public function canManageOperations(): bool
    {
        return $this->isOperations();
    }

    // ── Role label ────────────────────────────────────────
    public function getRoleLabelAttribute(): string
    {
        return match($this->role) {
            'super_admin' => '👑 Super Admin',
            'admin'       => '🔧 Admin',
            'operations'  => '📦 Operations',
            'sales'       => '💼 Sales',
            'viewer'      => '👁️ Viewer',
            default       => ucfirst($this->role ?? 'staff'),
        };
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function getRoleColorAttribute(): string
    {
        return match($this->role) {
            'super_admin' => 'danger',
            'admin'       => 'primary',
            'operations'  => 'info',
            'sales'       => 'success',
            'viewer'      => 'secondary',
            default       => 'secondary',
        };
    }
}
