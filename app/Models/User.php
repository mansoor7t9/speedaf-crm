<?php
// ── User.php ──────────────────────────────────────────────
namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;
class User extends Authenticatable {
    use Notifiable, SoftDeletes;
    protected $fillable = ['name','email','password','role','phone','avatar','status','last_login_at','last_login_ip'];
    protected $hidden   = ['password','remember_token'];
    protected $casts    = ['last_login_at'=>'datetime'];
    public function isAdmin(): bool  { return $this->role === 'admin'; }
    public function isActive(): bool { return $this->status === 'active'; }
    public function customers()           { return $this->hasMany(Customer::class,'assigned_to'); }
    public function inquiries()           { return $this->hasMany(Inquiry::class,'assigned_to'); }
    public function notifications()       { return $this->hasMany(Notification::class); }
    public function unreadNotifications() { return $this->notifications()->where('is_read',0); }
    public function getAvatarUrlAttribute(): string {
        return $this->avatar ? asset('storage/'.$this->avatar) : 'https://ui-avatars.com/api/?name='.urlencode($this->name).'&background=1a56db&color=fff';
    }
}
