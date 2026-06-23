<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AuditLog extends Model {
    public $timestamps = false;
    protected $fillable = ['user_id','user_name','action','model_type','model_id','old_values','new_values','ip_address','user_agent'];
    protected $casts    = ['old_values'=>'array','new_values'=>'array','created_at'=>'datetime'];
    const CREATED_AT    = 'created_at';
    public function user() { return $this->belongsTo(User::class); }
    public static function log(string $action, $model=null, array $old=[], array $new=[]): void {
        self::create(['user_id'=>auth()->id(),'user_name'=>auth()->user()?->name,'action'=>$action,'model_type'=>$model?class_basename($model):null,'model_id'=>$model?->id,'old_values'=>$old?:null,'new_values'=>$new?:null,'ip_address'=>request()->ip(),'user_agent'=>request()->userAgent()]);
    }
}
