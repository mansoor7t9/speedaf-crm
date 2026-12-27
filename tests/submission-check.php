<?php
use App\Support\SubmissionGuard;
use Illuminate\Validation\ValidationException;
foreach (['Http/Controllers/AuthController','Http/Controllers/OrderController','Http/Controllers/InvoiceController','Http/Middleware/ActiveUserMiddleware'] as $path) {
    token_get_all(file_get_contents(app_path($path.'.php')),TOKEN_PARSE);
}
config(['cache.default'=>'array']);
$payload = ['customer_id'=>1,'items'=>[['name'=>'Sample','quantity'=>2]]];
$count = 0;
$save = function () use (&$count) { ++$count; };
SubmissionGuard::run('air:1',$payload,120,$save);
try {
    SubmissionGuard::run('air:1',array_reverse($payload,true),120,$save);
    throw new RuntimeException('Repeated submission accepted');
} catch (ValidationException $e) {}
SubmissionGuard::run('sea:1',$payload,120,$save);
try {
    SubmissionGuard::run('invoice:1',$payload,60,fn()=>throw ValidationException::withMessages(['amount'=>'Invalid']));
} catch (ValidationException $e) {}
SubmissionGuard::run('invoice:1',$payload,60,$save);
if ($count!==3 || !SubmissionGuard::paymentAllowed('partial',100,60,40)
    || SubmissionGuard::paymentAllowed('partial',100,60,40.01)
    || SubmissionGuard::paymentAllowed('paid',100,0,50)
    || SubmissionGuard::paymentAllowed('cancelled',100,0,50)) {
    throw new RuntimeException('Submission guard regression');
}
echo "CPLE duplicate submission and payment checks passed\n";
