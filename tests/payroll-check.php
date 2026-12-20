<?php

use App\Support\Payroll;
use Illuminate\Filesystem\Filesystem;
use Illuminate\View\Compilers\BladeCompiler;

require __DIR__.'/../vendor/autoload.php';
$root=dirname(__DIR__);
foreach (['app/Http/Controllers/PayrollController.php','app/Models/PayrollRun.php','routes/web.php'] as $file) {
    token_get_all(file_get_contents("$root/$file"), TOKEN_PARSE);
}
$blade=new BladeCompiler(new Filesystem(),sys_get_temp_dir());
foreach (glob("$root/resources/views/hr/*.blade.php") as $file) {
    token_get_all($blade->compileString(file_get_contents($file)),TOKEN_PARSE);
}
$p=Payroll::calculate(['basic'=>'50000','allowance'=>'2000','bonus'=>'1500','basis'=>'125000','rate'=>'2.5',
    'refund'=>'900.50','advance'=>'5000','deduction'=>'600']);
if ($p['commission']!==312500 || $p['incentive']!==462500 || $p['gross']!==5662500 ||
    Payroll::money($p['net'])!=='51,925.50') throw new RuntimeException('Incorrect monthly payroll');
if (Payroll::calculate(['basis'=>'0.50','rate'=>'1'])['net']!==1) throw new RuntimeException('Incorrect rounding');
foreach ([[],['basic'=>'-5'],['basic'=>'1.234'],['basic'=>'1','advance'=>'2'],
    ['basis'=>'100','rate'=>'101'],['basic'=>'100','rate'=>'5'],['basis'=>'50','basic'=>'10']] as $bad) {
    try { Payroll::calculate($bad); } catch (DomainException $e) { continue; }
    throw new RuntimeException('Unexpected valid payroll');
}
echo "Payroll checks passed\n";
