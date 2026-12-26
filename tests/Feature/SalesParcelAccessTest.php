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
}
