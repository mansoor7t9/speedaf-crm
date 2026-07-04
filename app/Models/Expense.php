<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    protected $fillable = [
        'type','category','employee_id','amount','expense_date',
        'description','payment_method','receipt_path','created_by',
        'status','approved_by','approved_at','rejection_reason','branch_id'
    ];

    protected $casts = [
        'expense_date' => 'date',
        'amount'       => 'decimal:2',
        'approved_at'  => 'datetime',
    ];

    public function employee()   { return $this->belongsTo(User::class, 'employee_id'); }
    public function createdBy()  { return $this->belongsTo(User::class, 'created_by'); }
    public function approvedBy() { return $this->belongsTo(User::class, 'approved_by'); }

    public static $officeCategories = [
        'rent'         => 'Rent',
        'utilities'    => 'Utilities (Electricity/Internet)',
        'office_supplies' => 'Office Supplies',
        'transport'    => 'Transport/Fuel',
        'marketing'    => 'Marketing',
        'maintenance'  => 'Maintenance/Repair',
        'food'         => 'Food/Refreshments',
        'misc'         => 'Miscellaneous',
    ];
}
