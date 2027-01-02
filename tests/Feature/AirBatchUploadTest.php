<?php

namespace Tests\Feature;

use App\Models\{Customer,Order,OrderCarton,OrderHistory,OrderItem,User};
use App\Support\AirBatchWorkbook;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB,Hash,Schema};
use Tests\TestCase;
use ZipArchive;

class AirBatchUploadTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $generic = function (string $table, array $cols, ?callable $extra=null) {
            Schema::create($table, function (Blueprint $t) use ($cols,$extra) {
                $t->id();
                foreach (array_unique($cols) as $c) if (!in_array($c,['id','created_at','updated_at'],true)) $t->string($c)->nullable();
                if ($extra) $extra($t);
                $t->timestamps();
            });
        };
        $generic('branches',['name','code','type','status','country_id']);
        Schema::create('users',function(Blueprint $t){
            $t->id();$t->string('name');$t->string('email');$t->string('password');$t->string('role');
            $t->string('status')->default('active');$t->unsignedBigInteger('branch_id')->nullable();$t->timestamps();
        });
        $generic('customers',(new Customer)->getFillable(),fn($t)=>$t->softDeletes());
        $generic('orders',(new Order)->getFillable(),function($t){$t->softDeletes();$t->text('air_pricing')->nullable();});
        $generic('order_items',(new OrderItem)->getFillable());
        Schema::create('order_history',function(Blueprint $t){
            $t->id();foreach((new OrderHistory)->getFillable() as $c) $t->string($c)->nullable();$t->timestamp('created_at')->nullable();
        });
        $generic('order_cartons',(new OrderCarton)->getFillable());
        DB::table('branches')->insert(['id'=>3,'name'=>'Multan','code'=>'MUL']);
        $this->actingAs(User::forceCreate(['name'=>'Admin','email'=>'batch@example.test','password'=>Hash::make('x'),'role'=>'admin','branch_id'=>3]));
    }

    // Invoke the real controller with Laravel Request validation against the isolated database.
    private function endpoint(string $action, array $data=[]): \Illuminate\Testing\TestResponse
    {
        $route=app('router')->getRoutes()->getByName('orders.air-batch.'.$action);
        $this->assertSame(\App\Http\Controllers\AirBatchController::class.'@'.$action,$route->getActionName());
        $request=\Illuminate\Http\Request::create('/orders/air-batch/'.$action,'POST',$data,[],[],['HTTP_ACCEPT'=>'application/json']);
        $request->setUserResolver(fn()=>auth()->user());
        try { $response=app(\App\Http\Controllers\AirBatchController::class)->$action($request); }
        catch (\Illuminate\Validation\ValidationException $e) { $response=response()->json(['errors'=>$e->errors()],422); }
        catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) { $response=response()->json(['message'=>$e->getMessage()],$e->getStatusCode()); }
        return \Illuminate\Testing\TestResponse::fromBaseResponse($response);
    }

    private function row(array $overrides=[]): array
    {
        return array_replace(['row'=>2,'date'=>now()->subDay()->toDateString(),'cn'=>'CNBATCH001','mark'=>'','packages'=>'10',
            'gross'=>'30.00','size'=>'50 x 40 x 35','volume'=>'','tracking'=>implode("\n",array_map(fn($i)=>'00012345678'.$i,range(1,10))),'customer'=>'later'],$overrides);
    }

    public function test_preview_is_read_only_and_commit_creates_pending_order_with_all_cartons(): void
    {
        $row=$this->row();
        $this->endpoint('preview',['rows'=>[$row]])->assertOk()
            ->assertJsonPath('rows.0.state','check')->assertJsonPath('rows.0.charge',116.67)->assertJsonCount(10,'rows.0.pk');
        $this->assertDatabaseCount('orders',0);
        $this->endpoint('commit',['rows'=>[$row]])->assertOk()->assertJsonCount(1,'created');
        $order=Order::firstOrFail();
        $this->assertTrue($order->pendingAirClient());
        $this->assertTrue($order->pendingAirRates());
        $this->assertNull($order->assigned_to);
        $this->assertEquals(116.67,(float)$order->total_chargeable_weight);
        $this->assertEquals(0,(float)$order->total_amount);
        $this->assertSame('shipment_inbound',$order->status);
        $this->assertDatabaseCount('order_cartons',10);
        $this->assertDatabaseHas('order_cartons',['speedaf_tracking_number'=>'0001234567810']);
        $this->endpoint('commit',['rows'=>[$row]])->assertUnprocessable();
        $this->assertDatabaseCount('orders',1);
    }

    public function test_invalid_rows_block_atomic_commit_and_missing_3pl_is_allowed(): void
    {
        $first=$this->row(['tracking'=>'']);
        $duplicate=$this->row(['row'=>3,'tracking'=>'']);
        $invalid=$this->row(['row'=>4,'cn'=>'CNBATCH002','size'=>'','tracking'=>'']);
        $this->endpoint('preview',['rows'=>[$first,$duplicate,$invalid]])->assertOk()
            ->assertJsonPath('rows.0.state','check')->assertJsonPath('rows.1.state','fix')->assertJsonPath('rows.2.state','fix');
        $this->endpoint('commit',['rows'=>[$first,$invalid]])->assertUnprocessable();
        $this->assertDatabaseCount('orders',0);
        $this->endpoint('commit',['rows'=>[$first]])->assertOk();
        $this->assertDatabaseCount('orders',1);
        $this->assertDatabaseCount('order_cartons',0);
    }

    public function test_template_roundtrip_preserves_multiline_tracking_text(): void
    {
        $this->endpoint('template')->assertOk();
        $path=tempnam(sys_get_temp_dir(),'air-xlsx-test');
        try {
            AirBatchWorkbook::template($path);
            $zip=new ZipArchive();
            $this->assertTrue($zip->open($path)===true);
            $xml=$zip->getFromName('xl/worksheets/sheet1.xml');
            $cells='';
            foreach(AirBatchWorkbook::KEYS as $i=>$key) {
                $v=htmlspecialchars($this->row()[$key],ENT_XML1,'UTF-8');
                $cells.='<c r="'.chr(65+$i).'2" t="inlineStr"><is><t xml:space="preserve">'.$v.'</t></is></c>';
            }
            $zip->addFromString('xl/worksheets/sheet1.xml',str_replace('</sheetData>','<row r="2">'.$cells.'</row></sheetData>',$xml));
            $zip->close();
            $rows=AirBatchWorkbook::read($path);
            $this->assertCount(1,$rows);
            $this->assertSame($this->row()['tracking'],$rows[0]['tracking']);
            $this->endpoint('preview',['rows'=>$rows])->assertOk()->assertJsonCount(10,'rows.0.pk');
        } finally { @unlink($path); }
    }

    public function test_sales_cannot_import(): void
    {
        $this->actingAs(User::forceCreate(['name'=>'Sales','email'=>'sales@example.test','password'=>Hash::make('x'),'role'=>'sales','branch_id'=>3]));
        $this->endpoint('template')->assertForbidden();
        $this->endpoint('preview',['rows'=>[$this->row()]])->assertForbidden();
        $this->endpoint('commit',['rows'=>[$this->row()]])->assertForbidden();
    }
}
