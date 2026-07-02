<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Country extends Model
{
    protected $fillable = ['name','code','status'];

    public function branches() { return $this->hasMany(Branch::class); }
    public function users()    { return $this->hasMany(User::class); }
}
