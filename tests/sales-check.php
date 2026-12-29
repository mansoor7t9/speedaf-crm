<?php
use App\Models\{Customer,Order,OrderCarton,OrderItem,Shipment,User};
use Illuminate\Filesystem\Filesystem;
use Illuminate\View\Compilers\BladeCompiler;

require __DIR__.'/../vendor/autoload.php';
$root = dirname(__DIR__);
foreach (['Http/Controllers/EmployeeController','Http/Controllers/MobileController','Http/Controllers/SalesBookingController',
    'Http/Middleware/ActiveUserMiddleware','Models/User','Models/ScopesSalesParcels','Models/Customer'] as $file) {
    token_get_all(file_get_contents("$root/app/$file.php"), TOKEN_PARSE);
}
$blade = new BladeCompiler(new Filesystem(),sys_get_temp_dir());
foreach (['mobile/_air_card','mobile/status','mobile/_shipments','mobile/booking','employees/_modal',
    'employees/_modal_scripts','employees/index','layouts/app'] as $file) {
    token_get_all($blade->compileString(file_get_contents("$root/resources/views/$file.blade.php")),TOKEN_PARSE);
}
// No live data, queries or session writes. Inspect SQL generated for synthetic users.
$app = require "$root/bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
config(['session.driver'=>'array','database.default'=>'sales_check','database.connections.sales_check'=>[
    'driver'=>'sqlite','database'=>':memory:'
]]);
$manager = (new User)->forceFill(['id'=>7,'role'=>'sales_manager','sales_visibility'=>'all']);
auth()->setUser($manager);
if ($manager->isAdmin() || $manager->canSeeAllSales() || $manager->canSeeTeamSales() || $manager->seesAllBranches()) {
    throw new RuntimeException('Unexpected manager permission');
}
foreach ([Order::class, OrderItem::class, OrderCarton::class, Shipment::class, Customer::class] as $model) {
    $query = $model::query()->toBase();
    if (!str_contains($query->toSql(),'assigned_to') || !in_array(7,$query->getBindings(),true)) {
        throw new RuntimeException("Missing assignment filter on $model");
    }
}
$head = (new User)->forceFill(['id'=>8,'role'=>'sales_head','branch_id'=>3]);
auth()->setUser($head);
if (!$head->seesAllBranches() || !$head->isFinance() || $head->isSuperAdmin() || str_contains(Order::query()->toSql(),'assigned_to')) {
    throw new RuntimeException('Unexpected head permission');
}
$order = (new Order)->forceFill(['id'=>41,'shipment_type'=>'air','inbound_date'=>'2026-12-20','card_cartons'=>3,'card_volume'=>0.125]);
$order->setRelation('customer',(object)['name'=>'Test customer']);
$order->setRelation('assignedTo',(object)['name'=>'Demo rep']);
$html = view('mobile._air_card',[
    'order'=>$order,'phone'=>'03001234567','job'=>'PK100',
    'label'=>'Inbound','stage'=>'shipment_inbound','goods'=>'Tools','pk'=>collect(['PK101']),
    'china'=>collect(['CN1','CN2']),'gross'=>2.5,'bill'=>4200,'cartons'=>false
])->render();
foreach (['wa.me/923001234567','/orders/41/invoice-pdf','data-invoice','invoice-actions','CN1, CN2','20 Dec 2026','4,200','Demo rep','Tools'] as $field) {
    if (!str_contains($html,$field)) throw new RuntimeException("Card missing $field");
}
if (str_contains($html,'tel:')) throw new RuntimeException('Air call link still present');
echo "CPLE sales scopes and Air card passed\n";
$order->forceFill(['id'=>42,'shipment_type'=>'sea','origin_city'=>'Yiwu','container_number'=>'BOX321',
    'card_days'=>59,'local_courier'=>'TCS','tcs_tracking_number'=>'809573']);
$html = view('mobile._air_card',[
    'order'=>$order,'phone'=>'03001234567','job'=>'PKS100',
    'label'=>'Last mile','stage'=>'last_mile','goods'=>'Tools','pk'=>collect(),
    'china'=>collect(['CN1','CN2']),'gross'=>223,'bill'=>116566,'cartons'=>false
])->render();
foreach (['wa.me/923001234567','/orders/42/invoice-pdf','59 days','223.00 kg','116,566','Yiwu','BOX321','Not added','TCS 809573','CN1, CN2'] as $field) {
    if (!str_contains($html,$field)) throw new RuntimeException("Sea card missing $field");
}
echo "CPLE Sea card and invoice link passed\n";
$migration = require $root.'/database/migrations/2026_12_26_120000_extend_employee_sales_roles.php';
$roles = ['sales_head','sales_manager'];
$old = "enum('super_admin','admin','sales_executive','sales_manager') NOT NULL DEFAULT 'sales_executive'";
$expected = "enum('super_admin','admin','sales_executive','sales_manager','sales_head') NOT NULL DEFAULT 'sales_executive'";
if ($migration->extend($old,$roles) !== $expected ||
    $migration->extend($expected,$roles) !== $expected ||
    $migration->extend("enum('sales') DEFAULT NULL",$roles) !== "enum('sales','sales_head','sales_manager') DEFAULT NULL" ||
    $migration->extend('varchar(32) NOT NULL',$roles) !== 'varchar(32) NOT NULL') {
    throw new RuntimeException('Role schema preservation failed');
}
echo "CPLE role schema tests passed\n";

require __DIR__.'/freight-invoice-check.php';

require __DIR__.'/leaderboard-check.php';

require __DIR__.'/submission-check.php';

foreach (['orders/index','sea/index'] as $view) {
    token_get_all($blade->compileString(file_get_contents("$root/resources/views/$view.blade.php")),TOKEN_PARSE);
}
token_get_all(file_get_contents(app_path('Http/Controllers/SeaOrderController.php')),TOKEN_PARSE);
config(['cache.default'=>'array']);
$sheetLoads = 0;
$readOptions = function ($user,$mode) use (&$sheetLoads) {
    $data=\App\Support\SheetOptions::remember($user,$mode,function () use (&$sheetLoads,$mode) {
        $id=++$sheetLoads;
        if ($mode==='sea') return [collect([$id]),collect(['Ship'])];
        return [['companies'=>collect([$id]),'cities'=>collect(['Multan'])],collect([(object)['id'=>$id,'name'=>'Test']])];
    });
    if ($mode==='sea') return $data[0]->first();
    if ($data[0]['companies']->first()!==$data[1]->first()->id || $data[0]['cities']->first()!=='Multan')
        throw new RuntimeException('Air dropdown format failed');
    return $data[1]->first()->id;
};
$operator = (new User)->forceFill(['id'=>81,'role'=>'sales_head','branch_id'=>1]);
$restricted = (new User)->forceFill(['id'=>82,'role'=>'sales_manager','branch_id'=>1]);
foreach ([[$operator,'air',1],[$operator,'air',1],[$operator,'sea',2],[$operator,'sea',2],
          [$restricted,'air',3],[$restricted,'air',4]] as [$person,$mode,$expected]) {
    if ($readOptions($person,$mode) !== $expected) {
        throw new RuntimeException('Order sheet cache isolation failed');
    }
}
$operator->branch_id=2;
if ($readOptions($operator,'air') !== 5) {
    throw new RuntimeException('Order sheet branch isolation failed');
}
echo "CPLE sheet options and template checks passed\n";

require __DIR__.'/monitor-check.php';

// Render the directory and its modals with a synthetic row, without querying staff.
(function () {
    auth()->setUser((new \App\Models\User)->forceFill(['id'=>99,'role'=>'super_admin']));
    $person=(new \App\Models\User)->forceFill(['id'=>42,'name'=>"Test O'Neil",'email'=>'test@example.test',
        'employee_code'=>'9200042','stage_key'=>'active','status'=>'active','role'=>'sales_manager',
        'joining_date'=>'2026-12-29','employment_type'=>'full_time','department'=>'sales','cnic'=>'never-render-this']);
    $site=(new \App\Models\Branch)->forceFill(['id'=>1,'code'=>'MUX','name'=>'Multan']);
    $person->setRelation('branch',$site);
    $view=file_get_contents(resource_path('views/employees/index.blade.php'));
    $view=str_replace(["@extends('layouts.app')","@section('title','Employees')","@section('content')",
        '@endsection',"@push('scripts')",'@endpush'],'',$view);
    $rendered=\Illuminate\Support\Facades\Blade::render($view,[
        'errors'=>new \Illuminate\Support\ViewErrorBag(),'employees'=>new \Illuminate\Pagination\LengthAwarePaginator([$person],1,20),
        'branches'=>collect([$site]),'managers'=>collect([$person]),'tab'=>'all','counts'=>['active'=>1,'all'=>1],
        'salesTeam'=>1,'nextCode'=>'9200043',
    ],true);
    foreach (['employeeModalForm','9200042','9200043','2026-12-29','Assign sales roles','staffReveal','employees/42','employeePasswordResetModal'] as $part) {
        if (!str_contains($rendered,$part)) throw new RuntimeException("Missing employee UI $part");
    }
    if (str_contains($rendered,'never-render-this')) throw new RuntimeException('Unexpected employee data');
    echo "CPLE employee directory and modal checks passed\n";
})();
