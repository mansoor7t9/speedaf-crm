<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Branch extends Model
{
    protected $fillable = ['country_id','name','city','code','status','created_by','type','address','ownership_type','manager_name'];

    public function country()   { return $this->belongsTo(Country::class); }
    public function createdBy() { return $this->belongsTo(User::class, 'created_by'); }
    public function users()     { return $this->hasMany(User::class); }
    public function orders()    { return $this->hasMany(Order::class); }
    public function customers() { return $this->hasMany(Customer::class); }
}
