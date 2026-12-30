<?php
// Replace app/Models/User.php completely

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Schema;

class User extends Authenticatable
{
    public static function ensureColumns(): void {
        try {
            if (!\App\Support\SchemaGuard::hasColumn('users', 'can_manage_crm_tickets')) {
                Schema::table('users', fn($t) => $t->boolean('can_manage_crm_tickets')->default(false));
            }
            if (!\App\Support\SchemaGuard::hasColumn('users', 'can_manage_operations')) {
                Schema::table('users', fn($t) => $t->boolean('can_manage_operations')->default(false));
            }
            if (!\App\Support\SchemaGuard::hasColumn('users', 'can_edit_orders')) {
                Schema::table('users', fn($t) => $t->boolean('can_edit_orders')->default(false));
            }
            if (!\App\Support\SchemaGuard::hasColumn('users', 'last_login_at')) {
                Schema::table('users', fn($t) => $t->timestamp('last_login_at')->nullable());
            }
            if (!\App\Support\SchemaGuard::hasColumn('users', 'last_login_ip')) {
                Schema::table('users', fn($t) => $t->string('last_login_ip')->nullable());
            }
            if (!\App\Support\SchemaGuard::hasColumn('users', 'mobile')) {
                Schema::table('users', function ($t) {
                    $t->string('mobile')->nullable();
                    $t->string('profile_photo')->nullable();
                    $t->string('father_name')->nullable();
                    $t->string('cnic')->nullable();
                    $t->date('date_of_birth')->nullable();
                    $t->string('gender')->nullable();
                    $t->string('blood_group')->nullable();
                    $t->string('whatsapp_number')->nullable();
                    $t->string('personal_email')->nullable();
                    $t->text('current_address')->nullable();
                    $t->text('permanent_address')->nullable();
                    $t->string('emergency_contact_name')->nullable();
                    $t->string('emergency_contact_number')->nullable();
                    $t->string('department')->nullable();
                    $t->string('designation')->nullable();
                    $t->unsignedBigInteger('reporting_manager_id')->nullable();
                    $t->string('employment_type')->nullable();
                    $t->date('joining_date')->nullable();
                    $t->date('probation_end_date')->nullable();
                    $t->string('employee_status')->nullable()->default('active');
                    $t->string('username')->nullable();
                    $t->boolean('force_password_change')->default(false);
                    $t->string('sales_team')->nullable();
                    $t->unsignedBigInteger('sales_manager_id')->nullable();
                    $t->decimal('monthly_target', 14, 2)->nullable();
                    $t->decimal('commission_percent', 5, 2)->nullable();
                    $t->boolean('lead_auto_assignment')->default(false);
                    $t->string('sales_visibility')->nullable()->default('own');
                });
            }
            if (!\App\Support\SchemaGuard::hasColumn('users', 'country_id')) {
                Schema::table('users', fn($t) => $t->unsignedBigInteger('country_id')->nullable());
            }
            if (!\App\Support\SchemaGuard::hasColumn('users', 'employee_code')) {
                Schema::table('users', fn($t) => $t->string('employee_code')->nullable()->unique());
            }
            if (!\App\Support\SchemaGuard::hasColumn('users', 'account_locked')) {
                Schema::table('users', fn($t) => $t->boolean('account_locked')->default(false));
            }
            if (!\App\Support\SchemaGuard::hasColumn('users', 'password_expires_at')) {
                Schema::table('users', fn($t) => $t->date('password_expires_at')->nullable());
            }
        } catch (\Throwable $e) {}
    }

    use Notifiable;

    protected $fillable = [
        'name','email','password','role','status',
        'can_edit_orders','can_view_all_data',
        'can_manage_operations','can_manage_crm_tickets',
        'mobile','employee_code','branch_id','country_id',
        // Basic Info
        'profile_photo','father_name','cnic','date_of_birth','gender','blood_group',
        // Contact Info
        'whatsapp_number','personal_email','current_address','permanent_address',
        'emergency_contact_name','emergency_contact_number',
        // Job Info
        'department','designation','reporting_manager_id','employment_type',
        'joining_date','probation_end_date','employee_status',
        // Login Info
        'username','force_password_change',
        // Sales Assignment
        'sales_team','sales_manager_id','monthly_target','commission_percent',
        'lead_auto_assignment','sales_visibility',
        'last_login_at','last_login_ip',
    ];

    protected $hidden = ['password','remember_token'];

    protected $casts = [
        'can_edit_orders'        => 'boolean',
        'can_view_all_data'      => 'boolean',
        'can_manage_operations'  => 'boolean',
        'can_manage_crm_tickets' => 'boolean',
        'date_of_birth'          => 'date',
        'joining_date'           => 'date',
        'probation_end_date'     => 'date',
        'force_password_change'  => 'boolean',
        'lead_auto_assignment'   => 'boolean',
        'account_locked'         => 'boolean',
        'password_expires_at'    => 'date',
        'last_login_at'          => 'datetime',
    ];

    // ── Relationships ──────────────────────────────────────
    public function orders()      { return $this->hasMany(Order::class, 'assigned_to'); }
    public function createdOrders(){ return $this->hasMany(Order::class, 'created_by'); }
    public function customers()   { return $this->hasMany(Customer::class, 'created_by'); }
    public function tickets()     { return $this->hasMany(CrmTicket::class, 'created_by'); }
    public function inquiries()   { return $this->hasMany(Inquiry::class, 'assigned_to'); }
    public function branch()      { return $this->belongsTo(Branch::class); }
    public function country()     { return $this->belongsTo(Country::class); }
    public function reportingManager() { return $this->belongsTo(User::class, 'reporting_manager_id'); }
    public function salesManager()     { return $this->belongsTo(User::class, 'sales_manager_id'); }
    public function subordinates()     { return $this->hasMany(User::class, 'reporting_manager_id'); }
    public function salesTeamMembers() { return $this->hasMany(User::class, 'sales_manager_id'); }

    public function isSalesHead(): bool        { return $this->role === 'sales_head'; }
    public function isSalesManager(): bool     { return $this->role === 'sales_manager'; }
    public function isSalesExecutive(): bool   { return $this->role === 'sales_executive'; }
    public function isOperationsManager(): bool{ return $this->role === 'operations_manager'; }
    public function isCostingTeam(): bool      { return $this->role === 'costing_team'; }
    public function isAccounts(): bool         { return $this->role === 'accounts'; }

    // Sales visibility scope - own/team/all
    public function canSeeAllSales(): bool
    {
        return $this->isAdmin() || (!$this->isSalesManager() && $this->sales_visibility === 'all');
    }

    public function canSeeTeamSales(): bool
    {
        return !$this->isSalesManager() && ($this->isSalesHead() || $this->sales_visibility === 'team');
    }

    // 7-digit numeric employee ID starting with 92, e.g. 9200001, 9200002, ...
    public static function generateEmployeeCode(): string
    {
        $max = self::where('employee_code', 'like', '92%')
            ->get(['employee_code'])
            ->pluck('employee_code')
            ->filter(fn ($c) => preg_match('/^92\\d{5}$/', (string) $c))
            ->map(fn ($c) => intval(substr($c, 2)))
            ->max();

        $num = ($max ?? 0) + 1;
        $reserved = Schema::hasTable('attendance_terminals')
            ? json_decode(\Illuminate\Support\Facades\DB::table('attendance_terminals')->where('id',1)->value('mapping') ?? '{}', true)
            : [];
        $reserved = array_map('strval', $reserved);
        do {
            $code = '92' . str_pad($num++, 5, '0', STR_PAD_LEFT);
        } while (in_array($code,$reserved,true));
        return $code;
    }

    // ── Role checks ────────────────────────────────────────
    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function isFinance(): bool
    {
        return in_array($this->role, ['super_admin', 'sales_head', 'admin', 'finance']);
    }

    public function isSales(): bool
    {
        return $this->isSalesManager() || $this->role === 'sales';
    }

    public function isOperationsRole(): bool
    {
        return in_array($this->role, ['super_admin', 'sales_head', 'admin', 'operations']);
    }

    public function canViewAllData(): bool
    {
        return in_array($this->role, ['super_admin', 'sales_head', 'admin', 'finance', 'operations']);
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, ['super_admin', 'sales_head', 'admin']);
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

    // Department site checks - cross-branch visibility for specific domains
    public function isFinanceDept(): bool
    {
        return !$this->isSalesHead() && !$this->isSalesManager() && $this->branch?->type === 'finance';
    }

    public function isCustomerServiceDept(): bool
    {
        return !$this->isSalesHead() && !$this->isSalesManager() && $this->branch?->type === 'customer_service';
    }

    // Should this user see data across ALL branches for operational modules (Orders/Customers/Invoices/Expenses)?
    public function seesAllBranches(): bool
    {
        return $this->isSuperAdmin() || $this->isSalesHead() || $this->isFinanceDept();
    }

    public function isOperations(): bool
    {
        return in_array($this->role, ['super_admin', 'sales_head', 'admin', 'operations'])
            || !$this->isSalesManager() && $this->can_manage_operations;
    }

    public function canEditOrders(): bool
    {
        return $this->isAdmin() || !$this->isSalesManager() && $this->can_edit_orders;
    }


    public function canManageCrmTickets(): bool
    {
        return $this->isAdmin() || !$this->isSalesManager() && $this->can_manage_crm_tickets;
    }

    public function canManageOperations(): bool
    {
        return $this->isOperations();
    }

    // ── Role label ────────────────────────────────────────
    public function getRoleLabelAttribute(): string
    {
        return match($this->role) {
            'super_admin' => 'Super Admin',
            'sales_head' => 'Sales Head',
            'sales_manager' => 'Sales Manager',
            'admin'       => '🔧 Admin',
            'operations'  => '📦 Operations',
            'sales'       => '💼 Sales',
            'viewer'      => '👁️ Viewer',
            default       => ucfirst($this->role ?? 'staff'),
        };
    }

    public function getAvatarUrlAttribute(): string
    {
        if ($this->profile_photo) {
            return asset('storage/' . $this->profile_photo);
        }
        $initials = e(strtoupper(mb_substr((string) $this->name, 0, 2)));
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="80" height="80"><rect width="80" height="80" rx="20" fill="#ff6a00"/>'
             . '<text x="50%" y="54%" dominant-baseline="middle" text-anchor="middle" font-family="Arial" font-size="30" font-weight="700" fill="#fff">' . $initials . '</text></svg>';
        return 'data:image/svg+xml;base64,' . base64_encode($svg);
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
