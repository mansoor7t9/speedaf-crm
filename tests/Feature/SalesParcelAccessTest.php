<?php

namespace Tests\Feature;

use App\Models\{Order, OrderCarton, OrderHistory, OrderItem, Shipment, ShipmentHistory, User};
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SalesParcelAccessTest extends TestCase
{
    public function test_only_current_assignment_controls_parcel_and_child_visibility(): void
    {
        $this->assertSame('sqlite', DB::getDriverName());
        foreach (['orders', 'shipments'] as $table) {
            DB::statement("CREATE TABLE $table (id INTEGER PRIMARY KEY, shipment_type TEXT, assigned_to INTEGER, created_by INTEGER, deleted_at TEXT)");
            DB::statement("INSERT INTO $table VALUES (1,'air',7,8,NULL),(2,'sea',8,7,NULL),(3,'air',NULL,7,NULL),(4,'sea',7,8,NULL)");
        }
        foreach (['order_items','order_cartons','order_history','shipment_histories'] as $table) {
            $fk = $table === 'shipment_histories' ? 'shipment_id' : 'order_id';
            DB::statement("CREATE TABLE $table (id INTEGER PRIMARY KEY, $fk INTEGER)");
            DB::statement("INSERT INTO $table VALUES (1,1),(2,2),(3,3),(4,4)");
        }

        $exec = (new User)->forceFill(['id'=>7,'role'=>'sales_executive','sales_visibility'=>'all']);
        $this->actingAs($exec);
        $models = [Order::class, Shipment::class, OrderItem::class, OrderCarton::class, OrderHistory::class, ShipmentHistory::class];
        foreach ($models as $model) {
            $this->assertSame([1,4], $model::orderBy('id')->pluck('id')->all());
            $this->assertNull((new $model)->resolveRouteBinding(2));
        }
        $this->assertSame(2, Order::where('created_by',7)->orWhere('assigned_to',7)->toBase()->count());
        $this->assertSame(1, Order::where('shipment_type','sea')->whereHas('items')->count());
        $this->assertSame(1, (int) Order::withCount('cartons')->findOrFail(1)->cartons_count);

        DB::statement("CREATE TABLE customers (id INTEGER PRIMARY KEY, assigned_to INTEGER, deleted_at TEXT)");
        DB::statement("INSERT INTO customers VALUES (1,7,NULL),(2,8,NULL),(3,NULL,NULL)");
        $manager = (new User)->forceFill(['id'=>7,'role'=>'sales_manager','sales_visibility'=>'all','status'=>'active']);
        $this->actingAs($manager);
        $this->assertFalse($manager->canSeeAllSales());
        $this->assertFalse($manager->canSeeTeamSales());
        foreach ($models as $model) {
            $this->assertSame([1,4], $model::orderBy('id')->pluck('id')->all());
            $this->assertNull((new $model)->resolveRouteBinding(2));
        }
        $this->assertSame([1], \App\Models\Customer::pluck('id')->all());
        DB::table('orders')->where('id',1)->update(['assigned_to'=>8]);
        $this->assertNull(Order::find(1));
        $this->assertNull(OrderCarton::find(1));
        $this->actingAs((new User)->forceFill(['id'=>8,'role'=>'sales_executive']));
        $this->assertSame([1,2], Order::orderBy('id')->pluck('id')->all());
        $this->actingAs((new User)->forceFill(['id'=>9,'role'=>'sales_head','branch_id'=>4]));
        foreach ($models as $model) {
            $this->assertSame(4, $model::count());
        }
    }

    public function test_sales_routes_and_capabilities(): void
    {
        $manager = (new User)->forceFill(['id'=>7,'role'=>'sales_manager','status'=>'active']);
        $this->actingAs($manager);
        $this->get('/')->assertRedirect(route('tracking.phone',['mode'=>'air']));
        foreach (['/hr','/reports','/invoices','/settings','/employees','/mobile/volume'] as $path) {
            $this->get($path)->assertForbidden();
        }
        $head = (new User)->forceFill(['id'=>8,'role'=>'sales_head','status'=>'active','branch_id'=>1]);
        $this->assertTrue($head->seesAllBranches());
        $this->assertTrue($head->isFinance());
        $this->assertFalse($head->isSuperAdmin());
        $this->actingAs($head);
        foreach (['/settings','/employees','/invoice-settings'] as $path) {
            $this->get($path)->assertForbidden();
        }
        $this->post('/employees/apply-sales-roles', ['heads'=>[7,8]])->assertForbidden();
    }

    public function test_mobile_air_card_and_sales_rollout(): void
    {
        $this->assertSame('sqlite', DB::getDriverName());
        DB::statement("CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT, role TEXT, sales_visibility TEXT, status TEXT, updated_at TEXT, created_at TEXT)");
        DB::statement("INSERT INTO users (id,name,role,status) VALUES (1,'Owner','super_admin','active'),(2,'Head A','sales','active'),(3,'Head B','admin','active'),(4,'Staff','sales_executive','active')");
        DB::statement("CREATE TABLE audit_logs (id INTEGER PRIMARY KEY, user_id INTEGER,user_name TEXT,action TEXT,model_type TEXT,model_id INTEGER,old_values TEXT,new_values TEXT,ip_address TEXT,user_agent TEXT)");
        $this->actingAs(User::findOrFail(1));
        $this->post('/employees/apply-sales-roles',['heads'=>[2,3]])->assertRedirect(route('employees.index'));
        $this->assertSame(['super_admin','sales_head','sales_head','sales_manager'],User::orderBy('id')->pluck('role')->all());
        $this->assertSame(3,DB::table('audit_logs')->count());
        $order = (new Order)->forceFill(['id'=>41,'shipment_type'=>'air','updated_at'=>'2026-12-20 10:00:00','inbound_date'=>'2026-12-20','card_cartons'=>2,'card_bill'=>4200]);
        $order->setRelation('customer',(object)['name'=>'Test customer']);
        $order->setRelation('assignedTo',User::findOrFail(4));
        $html = view('mobile._air_card',[
            'order'=>$order,'phone'=>'03001234567','job'=>'PK100',
            'label'=>'Inbound','stage'=>'shipment_inbound','goods'=>'Tools','pk'=>collect(['PK101']),
            'china'=>collect(['CN1','CN2']),'gross'=>2.5,'bill'=>4200,'cartons'=>false
        ])->render();
        foreach (['wa.me/923001234567','/orders/41/invoice-pdf','data-invoice','invoice-actions','CN1, CN2','20 Dec 2026','4,200','Staff','Tools'] as $field) {
            $this->assertStringContainsString($field,$html);
        }
    }
}
