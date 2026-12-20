<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

class PayrollRun extends Model
{
    protected $casts = ['pay'=>'array','history'=>'array','version'=>'integer'];
    public static function ensureTable(): void
    {
        if (Schema::hasTable('payroll_runs')) return;
        try {
            Schema::create('payroll_runs', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('employee_id');
                $t->unsignedBigInteger('branch_id')->nullable();
                $t->string('employee_name');
                $t->string('employee_code')->nullable();
                $t->char('period',7);
                $t->json('pay');
                $t->text('notes')->nullable();
                $t->string('state',16)->default('draft');
                $t->date('paid_on')->nullable();
                $t->string('reference')->nullable();
                $t->json('history');
                $t->unsignedInteger('version')->default(0);
                $t->timestamps();
                $t->unique(['employee_id','period']);
                $t->index(['period','branch_id']);
            });
        } catch (\Throwable $e) {
            if (!Schema::hasTable('payroll_runs')) throw $e;
        }
    }
}
