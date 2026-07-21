<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ExpenseBudget extends Model {
    protected $table = 'expense_budgets';
    protected $fillable = ['category','monthly_limit','branch_id'];
    protected $casts = ['monthly_limit'=>'decimal:2'];
}
