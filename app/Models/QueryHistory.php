<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class QueryHistory extends Model
{
    protected $table = 'query_history';
    public $timestamps = false;
    protected $fillable = ['query_id','old_status','new_status','notes','changed_by'];
    protected $casts = ['created_at'=>'datetime'];
    const CREATED_AT = 'created_at';

    public function changedBy() { return $this->belongsTo(User::class, 'changed_by'); }
}
