<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class CashAdvance extends Model
{
    protected $fillable = ['employee_id','amount','advance_date','notes','given_by','branch_id'];

    protected $casts = [
        'advance_date' => 'date',
        'amount'       => 'decimal:2',
    ];

    public function employee() { return $this->belongsTo(User::class, 'employee_id'); }
    public function givenBy()  { return $this->belongsTo(User::class, 'given_by'); }
}
