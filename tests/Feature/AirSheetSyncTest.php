<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\InvoicePayment;
use App\Models\InvoiceSetting;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\AirSheetSyncService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AirSheetSyncTest extends TestCase
{
    /** Same layout as the real "Air" tab, incl. hidden columns and a multi-line CN cell. */
    private string $csv = <<<'CSV'
SR NO,JOB #,"INBOUND
DATE",SALES,CUSTOMER,HIDDEN F,MARK,GOODS,CN (China Tracking),PK TRACKING,CTNS,"G.W
(KG)",CTN SIZE (cm),"V.W
(KG)","C.W
(KG)",P,Q,R,STATUS,"RATE /
PER KG",BILL,LAST MILE,COST / KG,"TOTAL
COST",PROFIT,RECEIVED,BALANCE,PAYMENT,"DIVIDED
PROFIT"
1,LF260003,27-Aug-2026,Mansoor,Wirecraft,,A&O/WE,"Power Supply
供电电源","SF1577120557135
SF2035431882343
SF2055361821330",PK120146590355,3,48.61,58×23×46,30.68,48.61,,,,Delivered,"7,000","340,270",,"7,000","340,270",0,"340,270",0,Paid,
2,LF260021,28-Sep-2026,Meena,,,MA,Fabric 补料,SF1578546617158,PK120146590355,1,1.95,30*31*8.5,1.32,1.95,,,,Delivered,"4,500","8,775",,"4,500","8,775",0,"8,775",0,Paid,
3,LF260099,10-Nov-2026,Mansoor,Ashar,,MOAZZAM/MA,Medicine 药品,773443461200389,,1,43.55,47.5*70*40,22.17,43.55,,,,In Transit,"8,000","348,400",,"7,500","326,625","21,775","100,000","248,400",Partial,
,,,,,,,,,,,,,,,,,,,,,,,,,,,,
CSV;

    protected function setUp(): void
    {
        parent::setUp();

        $generic = function (string $table, array $cols, callable $extra = null) {
            Schema::create($table, function (Blueprint $t) use ($cols, $extra) {
                $t->id();
                foreach (array_unique($cols) as $c) {
                    if (!in_array($c, ['id', 'created_at', 'updated_at'], true)) {
                        $t->string($c)->nullable();
                    }
                }
                if ($extra) $extra($t);
                $t->timestamps();
            });
        };

        $generic('branches', ['name', 'code', 'type', 'status', 'country_id']);
        Schema::create('users', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('email'); $t->string('password'); $t->string('role')->default('sales');
            $t->string('status')->default('active'); $t->unsignedBigInteger('branch_id')->nullable(); $t->timestamps();
        });
        $generic('customers', (new Customer)->getFillable(), fn ($t) => $t->softDeletes());
        $generic('orders', array_diff((new Order)->getFillable(), ['shipper_name', 'cple_tracking_number', 'charge_unit', 'customer_reference', 'carton_length_cm', 'carton_width_cm', 'carton_height_cm']), fn ($t) => $t->softDeletes());
        $generic('order_items', (new OrderItem)->getFillable());
        Schema::create('order_history', function (Blueprint $t) {
            $t->id(); foreach ((new \App\Models\OrderHistory)->getFillable() as $c) $t->string($c)->nullable(); $t->timestamp('created_at')->nullable();
        });
        $generic('invoices', array_merge((new Invoice)->getFillable(), ['subtotal', 'discount_amount', 'tax_amount', 'total_amount', 'balance_due', 'paid_at', 'order_id', 'branch_id']), fn ($t) => $t->softDeletes());
        $generic('invoice_items', array_merge((new InvoiceItem)->getFillable(), ['tracking_number', 'pricing_basis']));
        Schema::create('invoice_payments', function (Blueprint $t) {
            $t->id(); foreach ((new InvoicePayment)->getFillable() as $c) $t->string($c)->nullable(); $t->timestamp('created_at')->nullable();
        });
        $generic('invoice_settings', array_merge((new InvoiceSetting)->getFillable(), ['invoice_prefix', 'invoice_current_number']));
        Schema::create('settings', function (Blueprint $t) { $t->id(); $t->string('key'); $t->text('value')->nullable(); $t->string('description')->nullable(); });

        DB::table('branches')->insert(['id' => 3, 'name' => 'Multan', 'code' => 'MUL']);
        User::forceCreate(['name' => 'Mansoor Ahmed', 'email' => 'm@x.com', 'password' => Hash::make('x'), 'role' => 'admin', 'branch_id' => 3]);
        User::forceCreate(['name' => 'Meena', 'email' => 'meena@x.com', 'password' => Hash::make('x'), 'role' => 'sales', 'branch_id' => 3]);
    }

    public function test_parse_maps_headers_by_name(): void
    {
        $p = (new AirSheetSyncService)->parse($this->csv);
        $this->assertCount(3, $p['rows']);
        foreach (['job_no', 'inbound_date', 'sales', 'customer', 'mark', 'goods', 'cn_tracking', 'pk_tracking', 'cartons',
                  'gross_weight', 'size', 'vol_weight', 'charge_weight', 'rate', 'bill', 'last_mile',
                  'cost_rate', 'total_cost', 'profit', 'received', 'balance', 'payment'] as $f) {
            $this->assertArrayHasKey($f, $p['columns'], "column $f not detected");
        }
        // the sheet's STATUS column is deliberately not used — status comes from Speedaf
        $this->assertContains('STATUS', $p['unmapped']);
        $this->assertSame('2026-08-27', AirSheetSyncService::date('27-Aug-2026'));
        $this->assertSame([58.0, 23.0, 46.0], AirSheetSyncService::dims('58×23×46'));
        $this->assertSame(340270.0, AirSheetSyncService::num('340,270'));
    }

    public function test_dry_run_saves_nothing(): void
    {
        $r = (new AirSheetSyncService)->sync($this->csv, true);
        $this->assertSame(3, $r['created']);
        $this->assertSame(0, Order::count());
    }

    public function test_sync_creates_orders_invoices_and_is_idempotent(): void
    {
        $svc = new AirSheetSyncService;
        $r = $svc->sync($this->csv);
        $this->assertSame([], $r['errors']);
        $this->assertSame(3, $r['created']);

        $o = Order::where('sheet_job_no', 'LF260003')->first();
        // sheet says Delivered, but status only comes from Speedaf → starts at Inbound
        $this->assertSame('shipment_inbound', $o->status);
        $this->assertSame('PK120146590355', $o->speedaf_tracking_number);
        $this->assertEquals(340270, (float) $o->total_amount);
        $this->assertEquals(48.61, (float) $o->total_chargeable_weight);
        $this->assertSame('Mansoor Ahmed', $o->assignedTo->name);
        $this->assertEquals(3, $o->branch_id);
        $this->assertStringContainsString('SF2035431882343', $o->items->first()->china_tracking_number);
        $this->assertSame('paid', $o->invoice->status);

        // Customer blank → named after MARK
        $this->assertSame('MA', Order::where('sheet_job_no', 'LF260021')->first()->customer->name);

        // Partial payment
        $p = Order::where('sheet_job_no', 'LF260099')->first();
        $this->assertSame('shipment_inbound', $p->status);
        $this->assertSame('partial', $p->invoice->status);
        $this->assertEquals(248400, (float) $p->invoice->balance_due);

        // Second run: nothing changes, no duplicates
        $r2 = $svc->sync($this->csv);
        $this->assertSame(3, $r2['unchanged']);
        $this->assertSame(3, Order::count());
        $this->assertSame(3, Invoice::count());
        $this->assertSame(3, InvoicePayment::count());
    }

    public function test_sheet_never_moves_status_backwards(): void
    {
        $svc = new AirSheetSyncService;
        $svc->sync($this->csv);
        // Speedaf sync moved LF260099 to KHI warehouse meanwhile
        Order::where('sheet_job_no', 'LF260099')->update(['status' => 'khi_warehouse']);
        // sheet row edited (received more money), still says "In Transit"
        $svc->sync(str_replace('"100,000","248,400"', '"348,400",0', $this->csv));
        $p = Order::where('sheet_job_no', 'LF260099')->first();
        $this->assertSame('khi_warehouse', $p->status);
        $this->assertSame('paid', $p->invoice->fresh()->status);
    }

    public function test_existing_crm_order_is_matched_not_duplicated(): void
    {
        $id = DB::table('orders')->insertGetId(['order_number' => 'PK20261234', 'shipment_type' => 'air', 'status' => 'shipment_inbound', 'branch_id' => 3]);
        DB::table('order_items')->insert(['order_id' => $id, 'product_name' => 'Medicine', 'china_tracking_number' => '773443461200389']);
        AirSheetSyncService::ensureColumns();
        (new AirSheetSyncService)->sync($this->csv);
        $this->assertSame(3, Order::count());
        $this->assertSame('LF260099', Order::find($id)->sheet_job_no);
    }

    public function test_admin_page_preview_and_sync_with_faked_google(): void
    {
        \Illuminate\Support\Facades\Http::fake(['docs.google.com/*' => \Illuminate\Support\Facades\Http::response($this->csv, 200)]);
        $admin = User::where('name', 'Mansoor Ahmed')->first();
        $sales = User::where('name', 'Meena')->first();

        $this->actingAs($sales)->get('/sheet-sync')->assertForbidden();

        $this->actingAs($admin)->post('/sheet-sync/settings', [
            'csv_url' => 'http://169.254.169.254/x', 'branch_id' => 3,
        ])->assertSessionHasErrors('csv_url');

        $this->actingAs($admin)->post('/sheet-sync/settings', [
            'csv_url' => 'https://docs.google.com/spreadsheets/d/e/ABC/pub?output=csv', 'branch_id' => 3, 'enabled' => 1,
        ])->assertSessionHasNoErrors();

        $this->actingAs($admin)->post('/sheet-sync/preview')->assertOk()->assertSee('INBOUND')->assertSee('LF260099');
        $this->assertSame(0, Order::count());
        $page = $this->actingAs($admin)->withSession(['sheet_preview' => (new AirSheetSyncService)->run(true)])->get('/sheet-sync');
        $page->assertOk()->assertSee('LF260003')->assertSee('naye orders banenge', false);

        $this->actingAs($admin)->post('/sheet-sync/run')->assertSessionHas('success');
        $this->assertSame(3, Order::count());

        $this->artisan('sheets:sync-air')->assertExitCode(0);
        $this->assertSame(3, Order::count());
    }

    public function test_real_sheet_statuses_and_helpers(): void
    {
        $map = [
            'Arrived at CN W.H' => 'shipment_inbound', 'CN Customs' => 'clearance_in_process',
            'Awaiting Flight' => 'delivery_to_airport', 'Flight Departed' => 'flight_departed',
            'PK Customs' => 'customs', 'Arrived at KHI W.H' => 'khi_warehouse', 'Delivered' => 'delivered',
        ];
        foreach ($map as $in => $out) {
            $this->assertSame($out, AirSheetSyncService::mapStatus($in), $in);
        }
        $html = '... items.push({name: "Executive Dashboard", pageUrl: "x", gid: "1083115923",initialSheet: true}); items.push({name: "Air", pageUrl: "https:\/\/docs.google.com\/x", gid: "1042588174",initialSheet: false});';
        $this->assertSame('1042588174', AirSheetSyncService::gidFromPubHtml($html, 'Air'));
    }

    public function test_real_header_layout_and_pk_only_rows(): void
    {
        $csv = "SR NO,JOB #,INBOUND DATE,SALES,CUSTOMER,PHONE,MARK,GOODS,CN (China Tracking),PK TRACKING,CTNS,G.W (KG),CTN SIZE (cm),V.W (KG),C.W (KG),SPEEDAF STAGE,SPEEDAF DETAIL,LAST UPDATE,STATUS,RATE / PER KG ,BILL,LAST MILE ,COST / KG,TOTAL COST,PROFIT,RECEIVED,BALANCE,PAYMENT,DIVIDED PROFIT,LILY ,REMARKS\r\n"
             . "15,LF260046,09-Oct-2026,Qadeer,Abu Bakr LHE,3175743047,Qadeer,Packaging,JYM188066278696,JYM188066278696,1,1.2,27*17*19,1.45,1.5,Arrived IN KHI,done,20-Oct-2026 13:21,CN Customs,\"4,500\",\"6,750\",\"779,421,787,538\",\"4,500\",\"6,750\",0,\"6,750\",0,Paid,0,,Old: Paid\r\n"
             . ",,,,,,,,,PK120165935555,,,,,,Waiting Flight,clearance in progress,20-Nov-2026 13:24,CN Customs,,,,,,,,,,,,\r\n";
        User::forceCreate(['name' => 'Abdul Qadeer', 'email' => 'q@x.com', 'password' => Hash::make('x'), 'role' => 'sales', 'branch_id' => 3]);
        $r = (new AirSheetSyncService)->sync($csv);
        $this->assertSame([], $r['errors']);
        $this->assertSame(1, $r['created']);
        $this->assertSame(1, $r['skipped_no_job']);
        $o = Order::where('sheet_job_no', 'LF260046')->first();
        $this->assertSame('03175743047', $o->customer->mobile);
        $this->assertSame('779421787538', $o->tcs_tracking_number);
        $this->assertSame('Abdul Qadeer', $o->assignedTo->name);
        $this->assertSame('shipment_inbound', $o->status);
    }

    public function test_air_orders_page_shows_sheet_columns(): void
    {
        (new AirSheetSyncService)->sync($this->csv);
        $admin = User::where('name', 'Mansoor Ahmed')->first();
        $res = $this->actingAs($admin)->get('/orders');
        if (getenv('DUMP_ORDERS_HTML')) file_put_contents(getenv('DUMP_ORDERS_HTML'), $res->getContent());
        $res->assertOk()
            ->assertSee('CN (China Tracking)')->assertSee('Rate / Per KG')->assertSee('LF260003')
            ->assertSee('SF2035431882343')->assertSee('340,270')->assertSee('pay-partial', false);
        $cust = Order::where('sheet_job_no', 'LF260003')->first()->customer;
        $cust->update(['company_name' => 'Acme Traders Pvt']);
        $this->actingAs($admin)->get('/orders')->assertSee('Acme Traders Pvt');
        $this->actingAs($admin)->get('/orders?search=Acme+Traders')->assertSee('LF260003')->assertDontSee('LF260099');
        $this->actingAs($admin)->get('/orders?search=773443461200389')->assertOk()->assertSee('LF260099')->assertDontSee('LF260003');
    }

    public function test_one_order_with_many_speedaf_cartons_follows_the_slowest_carton(): void
    {
        (new AirSheetSyncService)->sync($this->csv);
        $admin = User::where('name', 'Mansoor Ahmed')->first();
        $o = Order::where('sheet_job_no', 'LF260099')->first();
        Order::whereKey($o->id)->update(['status' => 'shipment_inbound']);

        $this->actingAs($admin)->post(route('orders.cartons.save', $o), ['numbers' => "pk1\npk2, pk3\nPK1"])
            ->assertSessionHas('success');
        $this->assertSame(3, \App\Models\OrderCarton::where('order_id', $o->id)->count());
        $this->assertSame('PK1', $o->fresh()->speedaf_tracking_number);

        $track = fn ($no, $act, $msg) => ['mailNo' => $no, 'tracks' => [['action' => $act, 'time' => '2026-11-19 10:00:00', 'msgEng' => $msg]]];
        $pk3 = ['220', 'Flight Departed'];
        \Illuminate\Support\Facades\Http::fake(['speedaf.com/*' => function () use ($track, &$pk3) { return \Illuminate\Support\Facades\Http::response(['success' => true, 'data' => [
            $track('PK1', '230', 'Cargo Flight Arrived'),
            $track('PK2', '230', 'Cargo Flight Arrived'),
            $track('PK3', $pk3[0], $pk3[1]),
        ]]); }]);

        $this->artisan('shipments:sync-status')->assertExitCode(0);
        // two cartons arrived, one only departed -> the order is "Flight Departed"
        $this->assertSame('flight_departed', $o->fresh()->status);

        $api = $this->getJson('/api/track/' . $o->cple_tracking_number)->assertOk();
        $this->assertSame(3, $api->json('cartons.total'));
        $this->assertSame(['Carton 1', 'Carton 2', 'Carton 3'], array_column($api->json('cartons.items'), 'name'));
        $this->assertStringNotContainsString('PK3', json_encode($api->json()));
        $this->assertSame(2, $api->json('cartons.reached'));
        $this->assertSame(2, $api->json('cartons.summary.0.count'));
        // Carton 1 is ahead of the order (arrived vs departed): it carries its own date for the arrived step
        $this->assertSame('flight_arrived', $api->json('cartons.items.0.status'));
        $this->assertNotNull($api->json('cartons.items.0.dates.flight_arrived'));
        $this->assertSame('flight_departed', $api->json('cartons.items.2.status'));
        $this->assertSame([], $api->json('cartons.items.2.dates'));

        // Air page shows the breakdown and the order page lists each carton
        $this->actingAs($admin)->get('/orders')->assertOk()->assertSee('+2 cartons');
        $this->actingAs($admin)->get(route('orders.show', $o))->assertOk()->assertSee('PK3');

        // once the last carton catches up the order moves on
        $pk3 = ['230', 'Cargo Flight Arrived'];
        Order::whereKey($o->id)->update(['speedaf_checked_at' => null]);
        $this->artisan('shipments:sync-status')->assertExitCode(0);
        $this->assertSame('flight_arrived', $o->fresh()->status);

        // a normal single-number order has no carton block
        $o2 = Order::where('sheet_job_no', 'LF260003')->first();
        $this->assertNull($this->getJson('/api/track/' . $o2->cple_tracking_number)->json('cartons'));
    }

    public function test_air_page_background_refresh_pulls_the_same_status_customers_see(): void
    {
        (new AirSheetSyncService)->sync($this->csv);
        $admin = User::where('name', 'Mansoor Ahmed')->first();
        $o = Order::where('sheet_job_no', 'LF260099')->first();
        \App\Services\SpeedafStatusUpdater::ensureColumns();
        Order::whereKey($o->id)->update(['status' => 'shipment_inbound', 'speedaf_tracking_number' => 'PKLIVE1', 'speedaf_checked_at' => null]);

        \Illuminate\Support\Facades\Http::fake(['speedaf.com/*' => \Illuminate\Support\Facades\Http::response(['success' => true, 'data' => [
            ['mailNo' => 'PKLIVE1', 'tracks' => [['action' => '220', 'time' => '2026-11-19 10:00:00', 'msgEng' => 'Flight Departed']]],
        ]])]);

        $this->actingAs($admin)->postJson(route('orders.refresh-live'))->assertOk()->assertJson(['updated' => 1]);
        $this->assertSame('flight_departed', $o->fresh()->status);
    }

    public function test_mobile_volume_shows_sales_only_their_own_and_admin_everyone(): void
    {
        (new AirSheetSyncService)->sync($this->csv);
        $admin = User::where('name', 'Mansoor Ahmed')->first();
        $a = User::forceCreate(['name' => 'Sales A', 'email' => 'a@x.com', 'password' => Hash::make('x'), 'role' => 'sales', 'branch_id' => 3, 'status' => 'active']);
        $b = User::forceCreate(['name' => 'Sales B', 'email' => 'b@x.com', 'password' => Hash::make('x'), 'role' => 'sales', 'branch_id' => 3, 'status' => 'active']);
        $ids = Order::pluck('id')->all();
        $this->assertGreaterThanOrEqual(2, count($ids));
        Order::whereKey($ids[0])->update(['assigned_to' => $a->id, 'created_by' => $a->id, 'total_weight_kg' => 10, 'total_amount' => 5000, 'profit_amount' => 700, 'order_date' => now()->toDateString()]);
        Order::whereKey($ids[1])->update(['assigned_to' => $b->id, 'created_by' => $b->id, 'total_weight_kg' => 99, 'total_amount' => 90000, 'profit_amount' => 9000, 'order_date' => now()->toDateString()]);
        Order::whereNotIn('id', [$ids[0], $ids[1]])->update(['assigned_to' => $b->id, 'created_by' => $b->id, 'order_date' => now()->subYears(2)->toDateString()]);

        // sales A: just their own shipment, nobody else's numbers, no team table
        $r = $this->actingAs($a)->get(route('mobile.volume', ['p' => 'month']))->assertOk();
        $r->assertSee('My Volume')->assertSee('5,000')->assertDontSee('90,000')->assertDontSee('Sales Team');
        $this->assertSame(1, (int) $r->viewData('sum')->c);

        // admin: both, plus the per-person table, and can drill into one person
        $r = $this->actingAs($admin)->get(route('mobile.volume', ['p' => 'month']))->assertOk();
        $r->assertSee('Team Volume')->assertSee('Sales Team')->assertSee('Sales A')->assertSee('Sales B');
        $this->assertSame(2, (int) $r->viewData('sum')->c);
        $r = $this->actingAs($admin)->get(route('mobile.volume', ['p' => 'month', 'staff' => $a->id]))->assertOk();
        $this->assertSame(1, (int) $r->viewData('sum')->c);

        // sales cannot widen their view by passing someone else's id
        $r = $this->actingAs($a)->get(route('mobile.volume', ['p' => 'all', 'staff' => $b->id]))->assertOk();
        $this->assertSame(1, (int) $r->viewData('sum')->c);
    }

    public function test_public_air_tracking_never_shows_the_internal_payment_step(): void
    {
        (new AirSheetSyncService)->sync($this->csv);
        $o = Order::whereNotNull('cple_tracking_number')->where('shipment_type', 'air')->first();
        $o->forceFill(['status' => 'payment_received'])->save();
        $r = $this->getJson('/api/track/' . $o->cple_tracking_number)->assertOk();
        $this->assertNotContains('payment_received', collect($r->json('steps'))->pluck('key')->all());
        $this->assertSame('khi_warehouse', $r->json('current_status'));
        $this->assertStringNotContainsString('Payment', json_encode($r->json()));
    }

    public function test_native_app_lands_on_mobile_screens_but_browsers_keep_the_desktop_site(): void
    {
        (new AirSheetSyncService)->sync($this->csv);
        $admin = User::where('name', 'Mansoor Ahmed')->first();
        $iphone = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Mobile/15E148';
        $this->actingAs($admin)->withHeader('User-Agent', $iphone . ' CPLEApp')->get('/')->assertRedirect(route('mobile.dashboard'));
        $this->actingAs($admin)->withHeader('User-Agent', $iphone)->get('/')->assertOk();
    }

    public function test_mobile_dashboard_tab_is_the_desktop_style_volume_page(): void
    {
        (new AirSheetSyncService)->sync($this->csv);
        $admin = User::where('name', 'Mansoor Ahmed')->first();
        $this->actingAs($admin)->get(route('mobile.dashboard'))->assertOk()->assertSee('Total Orders')->assertSee('In Transit')->assertSee('Revenue');
    }

    public function test_public_tracking_only_accepts_cple_number(): void
    {
        (new AirSheetSyncService)->sync($this->csv);
        $o = Order::where('sheet_job_no', 'LF260003')->first();
        $this->assertNotEmpty($o->cple_tracking_number);
        $this->getJson('/api/track/' . $o->cple_tracking_number)->assertOk()->assertJson(['found' => true, 'tracking_number' => $o->cple_tracking_number]);
        $this->getJson('/api/track/PK120146590355')->assertJson(['found' => false]);
    }

    public function test_speedaf_progress_updates_order_and_public_tracking_is_live(): void
    {
        (new AirSheetSyncService)->sync($this->csv);
        $o = Order::where('sheet_job_no', 'LF260099')->first();
        Order::whereKey($o->id)->update(['speedaf_tracking_number' => 'PK120199999999']);   // in transit, flight_departed
        \Illuminate\Support\Facades\Http::fake([
            'speedaf.com/*' => \Illuminate\Support\Facades\Http::response(['success' => true, 'data' => [[
                'mailNo' => 'PK120199999999',
                'tracks' => [
                    ['action' => '220', 'time' => '2026-11-19 10:00:00', 'msgEng' => 'Flight Departed'],
                    ['action' => '230', 'time' => '2026-11-19 20:00:00', 'msgEng' => 'Cargo Flight Arrived'],
                    ['action' => '360', 'time' => '2026-11-20 12:00:00', 'msgEng' => 'Customs Clearance Started'],
                ],
            ]]]),
        ]);

        // Customer tracks on cple.pk → live refresh moves it to PK Customs (not "Clearance")
        $res = $this->getJson('/api/track/' . $o->cple_tracking_number)->assertOk();
        $this->assertSame('customs', $o->fresh()->status);
        $this->assertSame('Customs Clearance Started', $res->json('last_update.message'));

        // Never backwards, and nothing after KHI WH is touched by Speedaf
        Order::whereKey($o->id)->update(['status' => 'delivered']);
        $this->artisan('shipments:sync-status')->assertExitCode(0);
        $this->assertSame('delivered', $o->fresh()->status);
    }

    public function test_speedaf_text_and_codes_map_to_the_agreed_air_stages(): void
    {
        $u = app(\App\Services\SpeedafStatusUpdater::class);
        $map = config('speedaf.air_action_map');
        $st = fn ($msg, $code = '') => $u->statusForEvent(['message' => $msg, 'action' => $code], $map, true);
        $this->assertSame('clearance_in_process', $st('Customs declaration in progress'));
        $this->assertSame('delivery_to_airport', $st('Handover completed'));
        $this->assertSame('flight_departed', $st('Flight Departed'));
        $this->assertSame('flight_arrived', $st('Cargo Flight Arrived'));
        $this->assertSame('customs', $st('Customs Clearance Started'));
        $this->assertSame('khi_warehouse', $st('Arrived at Karachi warehouse'));
        // the China declaration wording beats a reused code
        $this->assertSame('clearance_in_process', $st('Customs declaration in progress', '360'));
        // wording unknown → numeric code (customs_auto: China or Pakistan, decided from the scan's context)
        $this->assertSame('customs_auto', $st('something new', '360'));
        $this->assertSame('customs_auto', $st('Customs Clearance in Progress'));
        // last mile / delivered are manual: Speedaf codes 1, 2, 5 change nothing
        $this->assertNull($st('Delivered', '5'));
        $this->assertNull($st('Picked up', '1'));
    }

    public function test_old_parcels_get_real_dates_not_today(): void
    {
        \App\Models\Setting::updateOrCreate(['key' => AirSheetSyncService::SETTING_URL], ['value' => 'https://docs.google.com/spreadsheets/d/e/X/pub?gid=1&single=true&output=csv']);
        \Illuminate\Support\Facades\Http::fake([
            'docs.google.com/*' => \Illuminate\Support\Facades\Http::response($this->csv, 200),
            'speedaf.com/*' => \Illuminate\Support\Facades\Http::response(['success' => true, 'data' => [[
                'mailNo' => 'PK120146590355',
                'tracks' => [
                    ['action' => '5',   'time' => '2026-09-08 15:30:00', 'msgEng' => 'Delivered'],
                    ['action' => '3',   'time' => '2026-09-06 10:00:00', 'msgEng' => 'Arrived at Karachi warehouse'],
                    ['action' => '360', 'time' => '2026-09-05 10:00:00', 'msgEng' => 'Customs Clearance Started'],
                    ['action' => '230', 'time' => '2026-09-03 08:00:00', 'msgEng' => 'Cargo Flight Arrived'],
                    ['action' => '220', 'time' => '2026-09-02 08:00:00', 'msgEng' => 'Flight Departed'],
                    ['action' => '191', 'time' => '2026-09-01 09:00:00', 'msgEng' => 'Handover completed'],
                    ['action' => '100', 'time' => '2026-08-29 09:00:00', 'msgEng' => 'Tracking created'],
                ],
            ]]]),
        ]);
        // even if someone maps a Speedaf code to inbound, Speedaf's (later) date must not be used
        config(['speedaf.air_action_map' => config('speedaf.air_action_map') + ['100' => 'shipment_inbound']]);
        (new AirSheetSyncService)->run(false);

        $o = Order::where('sheet_job_no', 'LF260003')->first();
        $this->assertSame('2026-08-27', $o->created_at->toDateString());
        // Speedaf stops at KHI WH — "Delivered" is for staff to set
        $this->assertSame('khi_warehouse', $o->status);
        $hist = \App\Models\OrderHistory::where('order_id', $o->id)->pluck('created_at', 'new_status')->map(fn ($d) => substr((string) $d, 0, 10));
        $this->assertSame('2026-08-27', $hist['shipment_inbound']);
        $this->assertSame('2026-09-01', $hist['delivery_to_airport']);
        $this->assertSame('2026-09-02', $hist['flight_departed']);
        $this->assertSame('2026-09-03', $hist['flight_arrived']);
        $this->assertSame('2026-09-05', $hist['customs']);
        $this->assertSame('2026-09-06', $hist['khi_warehouse']);
        $this->assertArrayNotHasKey('delivered', $hist->all());

        $steps = collect($this->getJson('/api/track/' . $o->cple_tracking_number)->json('steps'))->keyBy('key');
        $this->assertStringStartsWith('2026-09-06', $steps['khi_warehouse']['date']);
        $this->assertStringStartsWith('2026-08-27', $steps['pending']['date']);
    }

    public function test_preview_edits_fill_blank_cells_and_missing_sales(): void
    {
        $csv = str_replace('10-Nov-2026,Mansoor,Ashar', '10-Nov-2026,Haseeb,Ashar', $this->csv);   // no CRM user "Haseeb"
        \Illuminate\Support\Facades\Http::fake(['docs.google.com/*' => \Illuminate\Support\Facades\Http::response($csv, 200)]);
        $admin = User::where('name', 'Mansoor Ahmed')->first();
        $meena = User::where('name', 'Meena')->first();
        \App\Models\Setting::updateOrCreate(['key' => AirSheetSyncService::SETTING_URL], ['value' => 'https://docs.google.com/spreadsheets/d/e/X/pub?gid=1&single=true&output=csv']);

        // preview shows editable inputs for blank cells
        $pv = $this->actingAs($admin)->post('/sheet-sync/preview');
        if (getenv('DUMP_PREVIEW_HTML')) file_put_contents(getenv('DUMP_PREVIEW_HTML'), $pv->getContent());
        $pv->assertOk()->assertSee('cust-pick', false)->assertDontSee('data-field="last_mile"', false)
            ->assertSee('data-calc="bill"', false)->assertDontSee('>RECEIVED<', false)->assertDontSee('>BALANCE<', false);

        // LF260021 has a blank CUSTOMER and PHONE in the sheet
        $this->actingAs($admin)->postJson('/sheet-sync/override', ['job' => 'LF260021', 'field' => 'customer', 'value' => 'Ali Raza'])->assertOk();
        $this->actingAs($admin)->postJson('/sheet-sync/override', ['job' => 'LF260021', 'field' => 'phone', 'value' => '3001234567'])->assertOk();
        // a filled cell can't be overwritten by an edit (sheet is master)
        $this->actingAs($admin)->postJson('/sheet-sync/override', ['job' => 'LF260003', 'field' => 'customer', 'value' => 'Someone Else'])->assertOk();
        // sales person picked by hand
        $this->actingAs($admin)->postJson('/sheet-sync/override', ['job' => 'LF260099', 'field' => 'sales_user_id', 'value' => (string) $meena->id])->assertOk();
        $this->actingAs($admin)->postJson('/sheet-sync/override', ['job' => 'LF260099', 'field' => 'password', 'value' => 'x'])->assertStatus(422);

        $this->actingAs($admin)->post('/sheet-sync/run')->assertSessionHas('success');

        $o = Order::where('sheet_job_no', 'LF260021')->first();
        $this->assertSame('Ali Raza', $o->customer->name);
        $this->assertSame('03001234567', $o->customer->mobile);
        $this->assertSame('Wirecraft', Order::where('sheet_job_no', 'LF260003')->first()->customer->name);
        $this->assertSame($meena->id, (int) Order::where('sheet_job_no', 'LF260099')->first()->assigned_to);
    }

    public function test_customer_picked_in_preview_is_saved_by_id(): void
    {
        \Illuminate\Support\Facades\Http::fake(['docs.google.com/*' => \Illuminate\Support\Facades\Http::response($this->csv, 200)]);
        \App\Models\Setting::updateOrCreate(['key' => AirSheetSyncService::SETTING_URL], ['value' => 'https://docs.google.com/spreadsheets/d/e/X/pub?gid=1&single=true&output=csv']);
        $admin = User::where('name', 'Mansoor Ahmed')->first();
        $existing = Customer::forceCreate(['name' => 'Ashar Traders', 'mobile' => '03215550000', 'status' => 'active', 'branch_id' => 3]);

        $pv = $this->actingAs($admin)->post('/sheet-sync/preview');
        $pv->assertOk()->assertSee('id="custList"', false)->assertSee('Ashar Traders (#' . $existing->id . ')', false);
        $existing->update(['company_name' => 'Ashar Group']);
        $this->actingAs($admin)->post('/sheet-sync/preview')->assertSee('Ashar Traders — Ashar Group (#' . $existing->id . ')', false);

        $this->actingAs($admin)->postJson('/sheet-sync/override', ['job' => 'LF260099', 'field' => 'customer_id', 'value' => (string) $existing->id])->assertOk();
        $this->actingAs($admin)->postJson('/sheet-sync/override', ['job' => 'LF260099', 'field' => 'customer_id', 'value' => '999999'])->assertStatus(422);

        $this->actingAs($admin)->post('/sheet-sync/run')->assertSessionHas('success');
        $o = Order::where('sheet_job_no', 'LF260099')->first();
        $this->assertSame($existing->id, (int) $o->customer_id);
        $this->assertSame('03215550000', $o->customer->mobile);
    }

    public function test_bill_cost_and_profit_come_from_per_kg_rates(): void
    {
        $m = AirSheetSyncService::money(['charge_weight' => '12.5', 'rate' => '1,450', 'cost_rate' => '1100', 'bill' => '', 'total_cost' => '', 'profit' => '']);
        $this->assertEquals(18125, $m['bill']);
        $this->assertEquals(13750, $m['total_cost']);
        $this->assertEquals(4375, $m['profit']);
        // no cost yet -> no made-up profit
        $this->assertEquals(0, AirSheetSyncService::money(['charge_weight' => '10', 'rate' => '1000'])['profit']);
        // a value written in the sheet still wins
        $this->assertEquals(20000, AirSheetSyncService::money(['charge_weight' => '10', 'rate' => '1000', 'bill' => '20,000'])['bill']);
        // bill/profit can't be typed in the preview; they're calculated
        $this->assertContains('bill', AirSheetSyncService::AUTO_FIELDS);
        $this->assertContains('profit', AirSheetSyncService::AUTO_FIELDS);
    }

    public function test_order_edit_calculates_bill_cost_and_profit(): void
    {
        $admin = User::where('name', 'Mansoor Ahmed')->first();
        $cust = Customer::forceCreate(['name' => 'Ali', 'mobile' => '03001234567', 'branch_id' => 3]);
        $order = Order::forceCreate(['order_number' => 'T1', 'customer_id' => $cust->id, 'branch_id' => 3, 'shipment_type' => 'air', 'status' => 'shipment_inbound']);
        $this->actingAs($admin)->put(route('orders.update', $order), ['pricing' => ['cw' => '10', 'sell' => '1500', 'cost' => '1200']])->assertRedirect();
        $order->refresh();
        $this->assertEquals(15000, (float) $order->total_amount);
        $this->assertEquals(1200, (float) $order->cost_price_per_kg);
        $this->assertEquals(3000, (float) $order->profit_amount);
        $this->assertEquals(0, (float) $order->loss_amount);
    }

    public function test_customers_own_sales_person_beats_the_sheet(): void
    {
        $meena = User::where('name', 'Meena')->first();
        $admin = User::where('name', 'Mansoor Ahmed')->first();
        // sheet says "Mansoor" for Wirecraft, but the CRM customer belongs to Meena
        Customer::forceCreate(['name' => 'Wirecraft', 'mobile' => '03001119999', 'status' => 'active', 'branch_id' => 3, 'assigned_to' => $meena->id]);
        (new AirSheetSyncService)->sync($this->csv);
        $o = Order::where('sheet_job_no', 'LF260003')->first();
        $this->assertSame($meena->id, (int) $o->assigned_to);

        // preview says so too
        \Illuminate\Support\Facades\Http::fake(['docs.google.com/*' => \Illuminate\Support\Facades\Http::response($this->csv, 200)]);
        \App\Models\Setting::updateOrCreate(['key' => AirSheetSyncService::SETTING_URL], ['value' => 'https://docs.google.com/spreadsheets/d/e/X/pub?gid=1&single=true&output=csv']);
        $this->actingAs($admin)->post('/sheet-sync/preview')->assertOk()->assertSee('Customer ka sales person');
    }

    public function test_only_ticked_rows_are_synced_and_synced_rows_are_hidden_in_next_preview(): void
    {
        \Illuminate\Support\Facades\Http::fake(['docs.google.com/*' => \Illuminate\Support\Facades\Http::response($this->csv, 200)]);
        \App\Models\Setting::updateOrCreate(['key' => AirSheetSyncService::SETTING_URL], ['value' => 'https://docs.google.com/spreadsheets/d/e/X/pub?gid=1&single=true&output=csv']);
        $admin = User::where('name', 'Mansoor Ahmed')->first();

        $this->actingAs($admin)->post('/sheet-sync/preview')->assertOk()
            ->assertSee('name="jobs[]"', false)->assertSee('value="LF260003"', false)->assertSee('value="LF260099"', false);

        // refreshing the preview page (a plain GET, e.g. F5 or reopening the tab) must not 405
        $this->actingAs($admin)->get('/sheet-sync/preview')->assertOk()->assertSee('name="jobs[]"', false);

        // selected mode with nothing ticked -> refused, nothing created
        $this->actingAs($admin)->post('/sheet-sync/run', ['selected' => 1])->assertSessionHas('error');
        $this->assertSame(0, Order::count());

        // tick one row only
        $this->actingAs($admin)->post('/sheet-sync/run', ['selected' => 1, 'jobs' => ['LF260099']])->assertSessionHas('success');
        $this->assertSame(1, Order::count());
        $this->assertNotNull(Order::where('sheet_job_no', 'LF260099')->first());

        // next preview hides the finished row, still lists the two not yet added
        $pv = $this->actingAs($admin)->post('/sheet-sync/preview')->assertOk();
        $pv->assertSee('value="LF260003"', false)->assertDontSee('value="LF260099"', false)->assertSee('pehle se poori synced', false);
        // ...but can be shown on request
        $this->actingAs($admin)->post('/sheet-sync/preview', ['show_all' => 1])->assertSee('value="LF260099"', false);

        // plain Sync Now (no selection) still imports everything
        $this->actingAs($admin)->post('/sheet-sync/run')->assertSessionHas('success');
        $this->assertSame(3, Order::count());
    }

    public function test_flight_arrived_status_and_speedaf_stops_at_khi(): void
    {
        $o = new Order(['status' => 'flight_departed', 'shipment_type' => 'air']);
        $this->assertSame('flight_arrived', $o->next_status);
        $o->status = 'flight_arrived';
        $this->assertSame('Flight Arrived', $o->status_label);
        $this->assertSame('customs', $o->next_status);
        $this->assertLessThan((new Order(['status' => 'customs']))->status_step, $o->status_step);

        (new AirSheetSyncService)->sync($this->csv);
        $a = Order::where('sheet_job_no', 'LF260003')->first();
        $b = Order::where('sheet_job_no', 'LF260099')->first();
        Order::whereKey($a->id)->update(['speedaf_tracking_number' => 'PKA', 'status' => 'khi_warehouse']);
        Order::whereKey($b->id)->update(['speedaf_tracking_number' => 'PKB', 'status' => 'flight_arrived']);
        $ids = \App\Services\SpeedafStatusUpdater::activeQuery()->pluck('id')->all();
        $this->assertNotContains($a->id, $ids);   // at KHI WH → no longer followed on Speedaf
        $this->assertContains($b->id, $ids);
    }

    public function test_customs_clearance_in_progress_is_china_before_the_flight_and_pakistan_after(): void
    {
        $u = app(\App\Services\SpeedafStatusUpdater::class);
        $map = config('speedaf.air_action_map');
        $ev = fn ($code, $msg, $raw = []) => ['action' => $code, 'message' => $msg, 'actionName' => '', 'time' => '2026-11-01 10:00:00', 'raw' => $raw];
        $of = fn (array $events) => collect($u->resolveEvents($events, $map, true))->pluck(1)->all();

        // same wording, before the flight → China's Clearance
        $this->assertSame(['clearance_in_process'], $of([$ev('402', 'Customs Clearance in Progress')]));
        // after the flight has left / arrived → Pakistan's Customs
        $this->assertSame(['flight_departed', 'customs'], $of([$ev('220', 'Flight Departed'), $ev('402', 'Customs Clearance in Progress')]));
        $this->assertSame(['flight_arrived', 'customs'], $of([$ev('230', 'Cargo Flight Arrived'), $ev('360', 'Customs Clearance in Progress')]));
        // order only: a place written on the scan does not change the rule
        $this->assertSame(['clearance_in_process'], $of([$ev('402', 'Customs Clearance in Progress', ['city' => 'Karachi', 'country' => 'Pakistan'])]));
        $this->assertSame(['flight_departed', 'customs'], $of([$ev('220', 'Flight Departed'), $ev('402', 'Customs Clearance in Progress', ['city' => 'Shenzhen'])]));
        // China customs first, then flight, then Pakistan customs
        $this->assertSame(['clearance_in_process', 'flight_departed', 'flight_arrived', 'customs'], $of([
            $ev('402', 'Customs Clearance in Progress'), $ev('220', 'Flight Departed'), $ev('230', 'Cargo Flight Arrived'), $ev('402', 'Customs Clearance in Progress'),
        ]));
    }

    public function test_admin_can_set_any_status_even_backwards_and_it_is_logged(): void
    {
        $admin = User::where('name', 'Mansoor Ahmed')->first();
        (new AirSheetSyncService)->sync($this->csv);
        $o = Order::where('sheet_job_no', 'LF260003')->first();
        Order::whereKey($o->id)->update(['status' => 'delivered', 'delivery_date' => '2026-11-10']);

        $this->actingAs($admin)->post(route('orders.force-status', $o), ['status' => 'customs'])->assertSessionHas('success');
        $o->refresh();
        $this->assertSame('customs', $o->status);
        $this->assertNull($o->delivery_date);
        $h = \App\Models\OrderHistory::where('order_id', $o->id)->where('new_status', 'customs')->latest('id')->first();
        $this->assertStringContainsString('manually corrected', $h->notes);

        // not for everybody
        $staff = User::where('id', '!=', $admin->id)->where('role', '!=', 'admin')->first();
        if ($staff) {
            $this->actingAs($staff)->post(route('orders.force-status', $o), ['status' => 'delivered'])->assertForbidden();
            $this->assertSame('customs', $o->fresh()->status);
        }
    }

    public function test_purge_air_orders_keeps_only_the_named_parcel(): void
    {
        (new AirSheetSyncService)->sync($this->csv);
        $all = Order::where('shipment_type', 'air')->pluck('id');
        $this->assertGreaterThan(1, $all->count());
        $keep = Order::whereKey($all->first())->first();
        Order::whereKey($keep->id)->update(['speedaf_tracking_number' => 'PK20262591']);

        $this->artisan('orders:purge-air', ['--keep' => ['PK20262591']])->assertSuccessful();   // dry run
        $this->assertSame($all->count(), Order::where('shipment_type', 'air')->count());

        $this->artisan('orders:purge-air', ['--keep' => ['PK20262591'], '--force' => true, '--with-invoiced' => true])->assertSuccessful();
        $this->assertSame([$keep->id], Order::where('shipment_type', 'air')->pluck('id')->all());
        $this->assertSame(1, \App\Models\Invoice::count());   // sync-made invoices went with their orders
        $this->artisan('orders:purge-air')->assertFailed();   // no --keep → refuses
    }

    public function test_purge_air_from_the_admin_page(): void
    {
        $admin = User::where('name', 'Mansoor Ahmed')->first();
        (new AirSheetSyncService)->sync($this->csv);
        $keep = Order::where('shipment_type', 'air')->first();
        Order::whereKey($keep->id)->update(['speedaf_tracking_number' => 'PK20262591']);
        $n = Order::where('shipment_type', 'air')->count();

        $this->actingAs($admin)->post(route('sheet-sync.purge-air'), ['keep' => 'PK20262591'])->assertSessionHas('success');
        $this->assertSame($n, Order::where('shipment_type', 'air')->count());   // count only
        $this->actingAs($admin)->post(route('sheet-sync.purge-air'), ['keep' => 'PK20262591', 'confirm' => 'DELETE'])->assertSessionHas('success');
        $this->assertSame([$keep->id], Order::where('shipment_type', 'air')->pluck('id')->all());
        $this->assertSame('0', \App\Models\Setting::get(AirSheetSyncService::SETTING_ENABLED));
        $this->actingAs($admin)->get('/sheet-sync')->assertOk()->assertSee('Purana Air data saaf karo');
    }

    public function test_bulk_delete_ticked_orders(): void
    {
        $admin = User::where('name', 'Mansoor Ahmed')->first();
        (new AirSheetSyncService)->sync($this->csv);
        $ids = Order::pluck('id')->all();
        $this->assertGreaterThan(1, count($ids));
        $this->actingAs($admin)->post(route('orders.bulk-delete'), ['ids' => [$ids[0], $ids[1]]])->assertSessionHas('success');
        $this->assertNull(Order::find($ids[0]));
        $this->assertNull(Order::find($ids[1]));
        $this->assertSame(count($ids) - 2, Order::count());
        $this->actingAs($admin)->post(route('orders.bulk-delete'), [])->assertSessionHasErrors('ids');
    }

    public function test_excel_template_and_upload_flow(): void
    {
        $admin = User::where('name', 'Mansoor Ahmed')->first();
        $this->actingAs($admin)->get(route('sheet-sync.template'))->assertOk()->assertHeader('content-disposition', 'attachment; filename="air-orders-template.xlsx"');

        // the template reads back with its own headers
        $tpl = tempnam(sys_get_temp_dir(), 'tpl') . '.xlsx';
        file_put_contents($tpl, \App\Services\AirExcelImport::templateXlsx());
        $rows = \App\Services\AirExcelImport::readRows($tpl, 'xlsx');
        $this->assertSame(\App\Services\AirExcelImport::TEMPLATE_HEADERS, $rows[0]);

        // a filled file: volume weight beats gross on row 1, gross beats volume on row 2, blank Job Number
        $h = \App\Services\AirExcelImport::TEMPLATE_HEADERS;
        $file = tempnam(sys_get_temp_dir(), 'up') . '.xlsx';
        file_put_contents($file, \App\Services\AirExcelImport::buildXlsx([
            $h,
            ['YT111', '', 'Mansoor Ahmed', 'PK900000000001', 'Excel Cust', 'Power supply', 4, 20, '60*50*40', 5000, 7000, '2026-11-20'],
            ['YT222', 'LF269999', '', 'PK900000000002', 'Excel Cust 2', 'Toys', 1, 30, '30 x 20 × 20', 5000, 7000, 46345],
            ['(example) skip me'],
            [],
        ]));
        $up = new \Illuminate\Http\UploadedFile($file, 'orders.xlsx', null, null, true);
        $r = $this->actingAs($admin)->post(route('sheet-sync.upload'), ['file' => $up])->assertOk();
        $r->assertSee('upload ki hui Excel file', false)->assertSee('XL-PK900000000001', false)->assertSee('LF269999', false);
        $this->assertSame(0, Order::where('sheet_job_no', 'XL-PK900000000001')->count());   // preview saves nothing

        $this->actingAs($admin)->post(route('sheet-sync.run'), ['source' => 'file', 'selected' => 1, 'jobs' => ['XL-PK900000000001', 'LF269999']])->assertSessionHas('success');
        $a = Order::where('sheet_job_no', 'XL-PK900000000001')->first();
        $b = Order::where('sheet_job_no', 'LF269999')->first();
        $this->assertNotNull($a);
        $this->assertNotNull($b);
        $this->assertEquals(80.0, (float) $a->total_chargeable_weight);   // 4 ctns × 60×50×40 ÷ 6000 = 80 > 20 gross
        $this->assertSame('shipment_inbound', $a->status);
        $this->assertSame('Power supply', $a->cargo_description);
        $this->assertEquals(30.0, (float) $b->total_chargeable_weight);   // 1 ctn 30×20×20/6000 = 2 < 30 gross
        $this->assertEquals(30 * 7000, (float) $b->total_amount);
        $this->assertSame('2026-11-20', $a->inbound_date->toDateString());

        // reloading the upload address (GET) must not 405 — it shows the uploaded file's preview again
        $this->actingAs($admin)->get(route('sheet-sync.upload'))->assertOk()->assertSee('upload ki hui Excel file', false);

        // same file again → updates nothing / no duplicates
        $this->actingAs($admin)->post(route('sheet-sync.upload'), ['file' => new \Illuminate\Http\UploadedFile($file, 'orders.xlsx', null, null, true)])->assertOk();
        $this->assertSame(1, Order::where('sheet_job_no', 'XL-PK900000000001')->count());
    }

    public function test_xlsx_made_by_real_excel_reads_without_the_zip_extension(): void
    {
        // a compressed workbook with shared strings, as Excel / Google Sheets save it
        $file = tempnam(sys_get_temp_dir(), 'real') . '.xlsx';
        file_put_contents($file, base64_decode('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'));
        $rows = \App\Services\AirExcelImport::readRows($file, 'xlsx');
        $this->assertSame('PK900000000009', $rows[1][3]);
        $this->assertSame('Real Excel Cust', $rows[1][4]);
        $conv = \App\Services\AirExcelImport::toSheetCsv($rows);
        $this->assertStringContainsString('XL-PK900000000009', $conv['csv']);
        $this->assertStringContainsString(',80,', $conv['csv']);   // 4 ctns × 60×50×40 ÷ 6000
        // and the zip routine itself round-trips
        $z = \App\Services\AirExcelImport::unzip(\App\Services\AirExcelImport::zip(['a/b.txt' => 'hello', 'c.xml' => str_repeat('x', 5000)]));
        $this->assertSame('hello', $z['a/b.txt']);
        $this->assertSame(5000, strlen($z['c.xml']));
    }

    public function test_file_sync_errors_are_shown_on_the_page(): void
    {
        $admin = User::where('name', 'Mansoor Ahmed')->first();
        $this->actingAs($admin)->withSession(['error' => 'Sync done: 0 new, 9 errors', 'sync_errors' => ['JOB X1 (line 2): boom reason']])
            ->get('/sheet-sync')->assertOk()->assertSee('Error ki wajah', false)->assertSee('boom reason', false);
    }

    public function test_a_job_deleted_in_the_crm_can_be_synced_again(): void
    {
        (new AirSheetSyncService)->sync($this->csv);
        $o = Order::where('sheet_job_no', 'LF260003')->first();
        $o->delete();   // the CRM's normal (soft) delete keeps the order number
        $this->assertNull(Order::where('sheet_job_no', 'LF260003')->first());

        $r = (new AirSheetSyncService)->sync($this->csv);
        $this->assertSame([], $r['errors']);
        $again = Order::where('sheet_job_no', 'LF260003')->first();
        $this->assertNotNull($again);
        $this->assertSame('shipment_inbound', $again->status);
        $this->assertSame(1, Order::withTrashed()->where('order_number', 'LF260003')->count());
    }

    public function test_existing_order_with_same_number_is_updated_not_duplicated(): void
    {
        (new AirSheetSyncService)->sync($this->csv);
        Order::where('sheet_job_no', 'LF260003')->update(['sheet_job_no' => null, 'sheet_row_hash' => null]);
        $r = (new AirSheetSyncService)->sync($this->csv);
        $this->assertSame([], $r['errors']);
        $this->assertSame(1, Order::where('order_number', 'LF260003')->count());
        $this->assertSame('LF260003', Order::where('order_number', 'LF260003')->first()->sheet_job_no);
    }

    // ---- Last mile: TCS only, Self Pickup, TCS auto-tracking ----

    private function tcsJson(string $cn, bool $delivered): array
    {
        $checks = [['consignmentno' => $cn, 'datetime' => 'Friday Nov 06, 2026 19:13', 'recievedby' => null, 'status' => 'Out For Delivery']];
        $deliv = [];
        if ($delivered) {
            $checks[] = ['consignmentno' => $cn, 'datetime' => 'Saturday Nov 07, 2026 18:02', 'recievedby' => 'ALI RAZA', 'status' => 'Shipment Delivered'];
            $deliv[]  = ['consignmentno' => $cn, 'station' => 'LAHORE', 'datetime' => 'Saturday Nov 07, 2026 18:02', 'recievedby' => 'ALI RAZA', 'status' => 'Delivered', 'code' => 'OK'];
        }
        return ['isSuccess' => true, 'responseData' => [
            'shipmentinfo' => [['consignmentno' => $cn, 'referenceno' => 'x'], ['consignmentno' => '999999999', 'referenceno' => $cn]],
            'checkpoints'  => array_merge($checks, [['consignmentno' => '999999999', 'datetime' => 'Saturday Nov 07, 2026 18:02', 'recievedby' => 'SOMEONE ELSE', 'status' => 'Shipment Delivered']]),
            'deliveryinfo' => $deliv,
        ]];
    }

    private function lastMileOrder(string $status = 'payment_received'): Order
    {
        (new AirSheetSyncService)->sync($this->csv);
        $o = Order::where('sheet_job_no', 'LF260003')->first();
        $o->update(['status' => $status]);
        return $o->fresh();
    }

    public function test_last_mile_is_tcs_only_and_needs_a_consignment_number(): void
    {
        $admin = User::where('name', 'Mansoor Ahmed')->first();
        $o = $this->lastMileOrder();
        $this->actingAs($admin)->patchJson(route('orders.status', $o), ['status' => 'departed_for_tcs', 'tcs_tracking_number' => ' '])->assertStatus(422);
        $this->actingAs($admin)->patchJson(route('orders.status', $o), ['status' => 'departed_for_tcs', 'tcs_tracking_number' => '173019408352', 'local_courier' => 'Leopards'])->assertOk();
        $o->refresh();
        $this->assertSame('departed_for_tcs', $o->status);
        $this->assertSame('TCS', $o->local_courier);   // whatever was sent, Last Mile is TCS
        $this->assertSame('173019408352', $o->tcs_tracking_number);
    }

    public function test_self_pickup_goes_straight_to_delivered_with_receiver_details(): void
    {
        $admin = User::where('name', 'Mansoor Ahmed')->first();
        $o = $this->lastMileOrder();
        // number is required for a self pickup
        $this->actingAs($admin)->patchJson(route('orders.status', $o), ['status' => 'delivered', 'self_received' => 1, 'received_name' => 'Ahmed Khan'])->assertStatus(422);
        $this->actingAs($admin)->patchJson(route('orders.status', $o), ['status' => 'delivered', 'self_received' => 1, 'received_name' => 'Ahmed Khan', 'received_number' => '03001234567', 'delivery_date' => '2026-11-24'])->assertOk();
        $o->refresh();
        $this->assertSame('delivered', $o->status);
        $this->assertTrue((bool) $o->self_received);
        $this->assertSame('Ahmed Khan', $o->received_name);
        $this->assertSame('03001234567', $o->received_number);
        // never passed through Last Mile
        $this->assertSame(0, \App\Models\OrderHistory::where('order_id', $o->id)->where('new_status', 'departed_for_tcs')->count());

        $page = $this->actingAs($admin)->get(route('orders.show', $o))->assertOk();
        $page->assertSee('Self Pickup by', false)->assertSee('Ahmed Khan', false)->assertSee('03001234567', false);
    }

    public function test_public_tracking_hides_last_mile_for_self_pickup_and_shows_receiver(): void
    {
        $admin = User::where('name', 'Mansoor Ahmed')->first();
        $o = $this->lastMileOrder();
        Order::ensureCpleColumn();
        $o->update(['cple_tracking_number' => 'PK2026TEST1']);
        $this->actingAs($admin)->patchJson(route('orders.status', $o), ['status' => 'delivered', 'self_received' => 1, 'received_name' => 'Ahmed Khan', 'received_number' => '0300'])->assertOk();

        $j = $this->getJson('/api/track/PK2026TEST1')->assertOk()->json();
        $keys = array_column($j['steps'], 'key');
        $this->assertNotContains('departed_for_tcs', $keys);
        $this->assertSame('delivered', $j['current_status']);
        $this->assertSame('Ahmed Khan', $j['received_by']);
        $this->assertSame('self_pickup', $j['delivery_method']);
    }

    public function test_tcs_parser_matches_only_the_exact_consignment(): void
    {
        $r = \App\Services\TcsTrackingService::parse($this->tcsJson('173019408352', true), '173019408352');
        $this->assertTrue($r['found']);
        $this->assertTrue($r['delivered']);
        $this->assertSame('ALI RAZA', $r['received_by']);
        $this->assertSame('2026-11-07', $r['delivered_at']->toDateString());
        $this->assertCount(3, $r['events']);   // the other consignment's row is ignored

        $r = \App\Services\TcsTrackingService::parse($this->tcsJson('173019408352', false), '173019408352');
        $this->assertTrue($r['found']);
        $this->assertFalse($r['delivered']);
        $this->assertSame('Out For Delivery', $r['last_message']);

        $r = \App\Services\TcsTrackingService::parse($this->tcsJson('173019408352', true), '111');
        $this->assertFalse($r['found']);
    }

    public function test_tcs_sync_marks_delivered_only_when_tcs_delivers(): void
    {
        $o = $this->lastMileOrder('departed_for_tcs');
        $o->update(['tcs_tracking_number' => '173019408352', 'local_courier' => 'TCS']);

        $delivered = false;
        \Illuminate\Support\Facades\Http::fake(['www.tcsexpress.com/*' => function () use (&$delivered) {
            return \Illuminate\Support\Facades\Http::response($this->tcsJson('173019408352', $delivered), 200);
        }]);
        $this->artisan('shipments:sync-status')->assertSuccessful();
        $this->assertSame('departed_for_tcs', $o->fresh()->status);
        $this->assertSame('Out For Delivery', $o->fresh()->tcs_last_event);

        $delivered = true;
        $this->artisan('shipments:sync-status')->assertSuccessful();
        $o->refresh();
        $this->assertSame('delivered', $o->status);
        $this->assertSame('ALI RAZA', $o->received_name);
        $this->assertFalse((bool) $o->self_received);
        $this->assertSame('2026-11-07', substr((string) $o->getRawOriginal('delivery_date'), 0, 10));
        $this->assertSame(1, \App\Models\OrderHistory::where('order_id', $o->id)->where('new_status', 'delivered')->count());
    }

    public function test_tcs_unreachable_leaves_the_order_alone(): void
    {
        $o = $this->lastMileOrder('departed_for_tcs');
        $o->update(['tcs_tracking_number' => '173019408352', 'local_courier' => 'TCS']);
        \Illuminate\Support\Facades\Http::fake(['www.tcsexpress.com/*' => \Illuminate\Support\Facades\Http::response('boom', 500)]);
        $this->artisan('shipments:sync-status')->assertSuccessful();
        $this->assertSame('departed_for_tcs', $o->fresh()->status);
    }

    public function test_opening_air_orders_checks_tcs_and_shows_the_last_mile_column(): void
    {
        $admin = User::where('name', 'Mansoor Ahmed')->first();
        $o = $this->lastMileOrder('departed_for_tcs');
        $o->update(['tcs_tracking_number' => '173019408352', 'local_courier' => 'TCS']);
        $delivered = false;
        \Illuminate\Support\Facades\Http::fake(['www.tcsexpress.com/*' => function () use (&$delivered) {
            return \Illuminate\Support\Facades\Http::response($this->tcsJson('173019408352', $delivered), 200);
        }]);

        $this->actingAs($admin)->get(route('orders.index'))->assertOk()
            ->assertSee('Last Mile', false)->assertSee('173019408352')->assertSee('Out For Delivery');
        $this->assertSame('departed_for_tcs', $o->fresh()->status);

        // within the 10 minute window TCS is not asked again
        $delivered = true;
        $this->actingAs($admin)->get(route('orders.index'))->assertOk();
        $this->assertSame('departed_for_tcs', $o->fresh()->status);

        // after the window, opening the page is enough to flip it to Delivered
        \Illuminate\Support\Facades\DB::table('orders')->where('id', $o->id)->update(['tcs_checked_at' => now()->subMinutes(20)]);
        $this->actingAs($admin)->get(route('orders.index'))->assertOk();
        $o->refresh();
        $this->assertSame('delivered', $o->status);
        $this->assertSame('ALI RAZA', $o->received_name);
    }

    public function test_tcs_down_does_not_break_or_hammer_the_orders_page(): void
    {
        $admin = User::where('name', 'Mansoor Ahmed')->first();
        $o = $this->lastMileOrder('departed_for_tcs');
        $o->update(['tcs_tracking_number' => '173019408352', 'local_courier' => 'TCS']);
        \Illuminate\Support\Facades\Http::fake(['www.tcsexpress.com/*' => \Illuminate\Support\Facades\Http::response('boom', 500)]);
        $this->actingAs($admin)->get(route('orders.index'))->assertOk()->assertSee('TCS check pending');
        $this->assertNotNull($o->fresh()->tcs_checked_at);   // stamped, so the next page load is not delayed again
        $this->assertSame('departed_for_tcs', $o->fresh()->status);
    }


    public function test_air_order_defers_client_and_rates_independently(): void
    {
        $admin=User::where('name','Mansoor Ahmed')->first();
        $client=Customer::forceCreate(['name'=>'Known Client','mobile'=>'03001234567','branch_id'=>3,'status'=>'active']);
        $base=['shipment_type'=>'air','origin_city'=>'China','assigned_to'=>$admin->id,
            'customer_id'=>$client->id,'is_new_customer'=>'0','additional_charges'=>75,
            'lines'=>[['name'=>'Goods','mode'=>'kg','gross'=>10,'kg'=>10,'sell'=>500,'cost'=>400,'cn'=>'CN123','cartons'=>1]]];
        $this->actingAs($admin);
        foreach ([[false,false],[true,false],[false,true],[true,true]] as [$clientLater,$ratesLater]) {
            $payload=array_replace($base,['defer_client'=>$clientLater,'defer_rates'=>$ratesLater]);
            $response=$this->postJson(route('orders.store'),$payload)->assertOk();
            $order=Order::findOrFail($response->json('order_id'));
            $this->assertSame($clientLater,$order->pendingAirClient());
            $this->assertSame($ratesLater,$order->pendingAirRates());
            $this->assertSame($clientLater ? null : (int)$client->id,$order->customer_id===null ? null : (int)$order->customer_id);
            $this->assertSame($ratesLater ? 0.0 : 5075.0,(float)$order->total_amount);
            $this->assertSame(10.0,(float)$order->total_chargeable_weight);
            $this->assertNotEmpty($order->cple_tracking_number);
            $this->assertSame('CN123',$order->items()->first()->china_tracking_number ?? null);
            if ($clientLater || $ratesLater) {
                $this->patchJson('/orders/'.$order->id.'/status',['status'=>'payment_received'])->assertStatus(422);
                $this->get(route('orders.invoice-pdf',$order))->assertStatus(422);
            }
            if ($clientLater && $ratesLater) {
                $this->putJson(route('orders.air-shipments',$order),['version'=>$order->pricingVersion(),'lines'=>$base['lines']])->assertOk();
                $order->refresh();
                $this->assertFalse($order->pendingAirRates());
                $this->assertTrue($order->pendingAirClient());
                $this->assertSame(5075.0,(float)$order->total_amount);
                $this->putJson('/orders/'.$order->id,['customer_id'=>$client->id])->assertOk();
                $order->refresh();
                $this->assertFalse($order->pendingAirDetails());
                $this->assertSame((int)$client->id,(int)$order->customer_id);
            }
        }
        $this->assertSame(1,Customer::count(),'Deferred bookings must not create placeholder customers');
        $response=$this->postJson(route('orders.store'),array_replace($base,['defer_client'=>true]))->assertOk();
        $order=Order::findOrFail($response->json('order_id'));
        $new=['complete_new_customer'=>true,'new_customer'=>['name'=>'New deferred client','mobile'=>'03001112222']];
        $this->putJson('/orders/'.$order->id,$new)->assertOk();
        $order->refresh();
        $this->assertFalse($order->pendingAirDetails());
        $this->assertSame('New deferred client',$order->customer->name);
        $this->putJson('/orders/'.$order->id,$new)->assertStatus(422);
        $this->assertSame(2,Customer::count(),'Retry must not create a second client');
        $inbound=$this->postJson(route('orders.store'),array_replace($base,['defer_client'=>true,'defer_rates'=>true,'mark_inbound'=>1,'inbound_speedaf_tracking'=>'PK120999000112','inbound_total_weight_kg'=>10]))->assertOk();
        $received=Order::findOrFail($inbound->json('order_id'));
        $this->assertSame('shipment_inbound',$received->status);
        $this->assertTrue($received->pendingAirClient());
        $this->assertTrue($received->pendingAirRates());
        $this->assertSame('PK120999000112',$received->speedaf_tracking_number);
        $this->postJson(route('orders.store'),array_replace($base,['defer_rates'=>true,'shipment_type'=>'sea']))->assertStatus(422);
    }

    public function test_new_air_order_date_is_the_inbound_date_shown_in_the_table(): void
    {
        $admin = User::where('name', 'Mansoor Ahmed')->first();
        $c = Customer::forceCreate(['name' => 'Date Client', 'mobile' => '0322222222']);
        $base = ['shipment_type' => 'air', 'origin_city' => 'China', 'customer_id' => $c->id, 'is_new_customer' => '0',
            'gross_weight_kg' => 10, 'chargeable_weight_kg' => 10, 'num_cartons' => 1, 'sell_rate' => 1000, 'order_date' => '2026-11-22'];
        $this->actingAs($admin)->postJson(route('orders.store'), $base)->assertOk();
        $o = Order::where('customer_id', $c->id)->latest('id')->first();
        $this->assertSame('2026-11-22', substr((string) $o->getRawOriginal('order_date'), 0, 10));
        $this->actingAs($admin)->get(route('orders.index'))->assertOk()->assertSee('22-Nov-2026');

        // "Mark as inbound now" takes the same chosen date, not today
        $this->actingAs($admin)->postJson(route('orders.store'), $base + ['mark_inbound' => 1, 'inbound_speedaf_tracking' => 'PK120999000111', 'inbound_total_weight_kg' => 10])->assertOk();
        $o2 = Order::where('customer_id', $c->id)->latest('id')->first();
        $this->assertSame('shipment_inbound', $o2->status);
        $this->assertSame('2026-11-22', substr((string) $o2->getRawOriginal('inbound_date'), 0, 10));
    }

    public function test_new_sea_order_takes_the_chosen_inbound_date(): void
    {
        $admin = User::where('name', 'Mansoor Ahmed')->first();
        $c = Customer::forceCreate(['name' => 'Sea Date', 'mobile' => '0333333333']);
        $this->actingAs($admin)->get(route('sea.create'))->assertOk()->assertSee('name="inbound_date"', false);
        $this->actingAs($admin)->post(route('sea.store'), ['customer_id' => $c->id, 'assigned_to' => $admin->id, 'inbound_date' => '2026-11-22'])->assertRedirect();
        $o = Order::where('customer_id', $c->id)->where('shipment_type', 'sea')->first();
        $this->assertSame('2026-11-22', substr((string) $o->getRawOriginal('order_date'), 0, 10));
        $this->actingAs($admin)->get(route('sea.index'))->assertOk()->assertSee('22-Nov-2026');
    }

    public function test_sea_popup_adds_every_tracking_marks_inbound_and_keeps_cartons(): void
    {
        $admin = User::where('name', 'Mansoor Ahmed')->first();
        $c = Customer::forceCreate(['name' => 'Sea Popup', 'mobile' => '0344444444']);
        $page = $this->actingAs($admin)->get(route('sea.index'))->assertOk();
        $page->assertDontSee('Mark as Inbound Now', false)->assertDontSee('save as Pickup', false)->assertDontSee('>Pickup<', false)->assertSee('Cartons', false)->assertSee('smAddRow', false);

        $this->actingAs($admin)->post(route('sea.store'), [
            'customer_id' => $c->id, 'assigned_to' => $admin->id, 'inbound_date' => '2026-11-22', 'mark_inbound' => 1,
            'charge_unit' => 'piece', 'charge_rate' => 100, 'cost_rate' => 60,
            'items' => [
                ['product_name' => 'Garments', 'china_tracking_number' => 'SF111', 'quantity' => 2, 'cartons' => 2],
                ['product_name' => '', 'china_tracking_number' => 'SF222', 'quantity' => 3, 'cartons' => 1],
                ['product_name' => '', 'china_tracking_number' => '', 'quantity' => 1, 'cartons' => 1],
            ],
        ])->assertRedirect();
        $o = Order::where('customer_id', $c->id)->where('shipment_type', 'sea')->first();
        $this->assertSame('inbound', $o->sea_status);
        $this->assertSame('shipment_inbound', $o->status);
        $this->assertSame('2026-11-22', substr((string) $o->getRawOriginal('inbound_date'), 0, 10));
        $this->assertSame(['SF111', 'SF222'], $o->items()->orderBy('id')->pluck('china_tracking_number')->all());
        $this->assertSame('Garments', $o->items()->orderBy('id')->skip(1)->first()->product_name);   // tracking-only row inherits the goods name
        $this->assertSame(3, (int) $o->total_pieces);   // cartons 2 + 1 (the blank row is ignored)
        $this->assertEquals(500.0, (float) $o->total_amount);   // per piece: 100 x (2+3)

        // there is no Pickup stage any more: even without the flag a new Sea order starts at Inbound
        $this->actingAs($admin)->post(route('sea.store'), ['customer_id' => $c->id, 'assigned_to' => $admin->id, 'items' => [['product_name' => 'X', 'quantity' => 1]]])->assertRedirect();
        $this->assertSame('inbound', Order::where('customer_id', $c->id)->where('shipment_type', 'sea')->latest('id')->first()->sea_status);
        $this->actingAs($admin)->get(route('sea.index'))->assertOk()->assertDontSee('save as Pickup', false)->assertDontSee('>Pickup<', false);
    }

    public function test_sea_popup_weight_and_cbm_are_the_row_total_and_summed(): void
    {
        $admin = User::where('name', 'Mansoor Ahmed')->first();
        $c = Customer::forceCreate(['name' => 'Sea Weight', 'mobile' => '0355555555']);
        $this->actingAs($admin)->get(route('sea.index'))->assertOk()->assertSee('sm_t_gw', false)->assertSee('weight_each', false)->assertSee('cbm_each', false);
        $this->actingAs($admin)->post(route('sea.store'), [
            'customer_id' => $c->id, 'assigned_to' => $admin->id, 'charge_unit' => 'kg', 'charge_rate' => 100, 'cost_rate' => 70,
            'items' => [
                ['product_name' => 'A', 'china_tracking_number' => 'T1', 'quantity' => 1, 'cartons' => 20, 'weight_each' => 400, 'cbm_each' => 1.2],
                ['product_name' => 'B', 'china_tracking_number' => 'T2', 'quantity' => 1, 'cartons' => 2, 'weight_each' => 31, 'cbm_each' => 0.5],
            ],
        ])->assertRedirect();
        $o = Order::where('customer_id', $c->id)->where('shipment_type', 'sea')->first();
        $this->assertEquals(431.0, (float) $o->total_weight_kg);   // 400 + 31, NOT multiplied by cartons
        $this->assertEquals(1.7, (float) $o->total_cbm);           // 1.2 + 0.5
        $this->assertSame(22, (int) $o->total_pieces);
        $this->assertEquals([400.0, 31.0], $o->items()->orderBy('id')->pluck('weight_kg')->map(fn ($v) => (float) $v)->all());
        $this->assertEquals(43100.0, (float) $o->total_amount);    // per kg: 100 x 431
        $this->assertEquals(12930.0, (float) $o->profit_amount);   // (100-70) x 431

        $this->actingAs($admin)->post(route('sea.store'), ['customer_id' => $c->id, 'assigned_to' => $admin->id, 'charge_unit' => 'cbm', 'charge_rate' => 10000, 'cost_rate' => 8000,
            'items' => [['product_name' => 'C', 'cartons' => 4, 'weight_each' => 10, 'cbm_each' => 0.2]]])->assertRedirect();
        $o2 = Order::where('customer_id', $c->id)->where('shipment_type', 'sea')->latest('id')->first();
        $this->assertEquals(2000.0, (float) $o2->total_amount);   // 10000 x 0.2
    }

    public function test_sea_popup_keeps_a_mark_per_tracking_row_and_lists_them_on_the_order(): void
    {
        $admin = User::where('name', 'Mansoor Ahmed')->first();
        $c = Customer::forceCreate(['name' => 'Sea Mark', 'mobile' => '0366666666']);
        $this->actingAs($admin)->get(route('sea.index'))->assertOk()->assertSee('sm-mark', false);
        $this->actingAs($admin)->post(route('sea.store'), ['customer_id' => $c->id, 'assigned_to' => $admin->id,
            'items' => [
                ['product_name' => 'A', 'china_tracking_number' => 'T1', 'mark' => 'ABC'],
                ['product_name' => 'B', 'china_tracking_number' => 'T2', 'mark' => 'XYZ'],
                ['product_name' => 'C', 'china_tracking_number' => 'T3', 'mark' => 'ABC'],
            ]])->assertRedirect();
        $o = Order::where('customer_id', $c->id)->where('shipment_type', 'sea')->first();
        $this->assertSame(['ABC', 'XYZ', 'ABC'], $o->items()->orderBy('id')->pluck('mark')->all());
        $this->assertSame('ABC, XYZ', $o->customer_reference);
        $this->actingAs($admin)->get(route('sea.index'))->assertOk()->assertSee('ABC, XYZ');
    }

    public function test_public_tracking_shows_the_entered_inbound_date_not_the_click_time(): void
    {
        $admin = User::where('name', 'Mansoor Ahmed')->first();
        $c = Customer::forceCreate(['name' => 'Track Date', 'mobile' => '0377777777']);
        $this->actingAs($admin)->postJson(route('orders.store'), ['shipment_type' => 'air', 'origin_city' => 'China', 'customer_id' => $c->id, 'is_new_customer' => '0',
            'gross_weight_kg' => 10, 'chargeable_weight_kg' => 10, 'num_cartons' => 1, 'sell_rate' => 1000, 'order_date' => '2026-11-22',
            'mark_inbound' => 1, 'inbound_speedaf_tracking' => 'PK120999000222', 'inbound_total_weight_kg' => 10])->assertOk();
        $o = Order::where('customer_id', $c->id)->latest('id')->first();
        $steps = collect($this->getJson('/api/track/' . $o->cple_tracking_number)->assertOk()->json('steps'))->keyBy('key');
        $this->assertStringStartsWith('2026-11-22', $steps['shipment_inbound']['date']);   // not today
        $this->assertStringStartsWith('2026-11-22', $steps['pending']['date']);
        $this->assertDoesNotMatchRegularExpression('/T00:00:00/', $steps['shipment_inbound']['date']);
        $this->assertSame('2026-11-22', \Carbon\Carbon::parse($steps['shipment_inbound']['date'])->setTimezone('Asia/Karachi')->toDateString());   // Pakistan viewers see the date that was typed   // natural time of day, not midnight
        $again = collect($this->getJson('/api/track/' . $o->cple_tracking_number)->json('steps'))->keyBy('key');
        $this->assertSame($steps['shipment_inbound']['date'], $again['shipment_inbound']['date']);   // stable between visits

        // Sea: same
        $this->actingAs($admin)->post(route('sea.store'), ['customer_id' => $c->id, 'assigned_to' => $admin->id, 'inbound_date' => '2026-11-21', 'mark_inbound' => 1,
            'items' => [['product_name' => 'X', 'china_tracking_number' => 'S1']]])->assertRedirect();
        $sea = Order::where('customer_id', $c->id)->where('shipment_type', 'sea')->latest('id')->first();
        $ss = collect($this->getJson('/api/track/' . $sea->cple_tracking_number)->assertOk()->json('steps'))->keyBy('key');
        $this->assertStringStartsWith('2026-11-21', $ss['inbound']['date']);

        // container load date -> "Loading Completed" step
        $sea->update(['load_date' => '2026-11-24', 'container_number' => 'CONT1']);
        $this->actingAs($admin)->patchJson(route('sea.status', $sea), ['status' => 'loading'])->assertOk();
        $ls = collect($this->getJson('/api/track/' . $sea->fresh()->cple_tracking_number)->assertOk()->json('steps'))->keyBy('key');
        $this->assertStringStartsWith('2026-11-24', $ls['loading']['date']);
    }

    public function test_container_status_asks_a_date_and_sea_row_payment_and_last_mile_flow(): void
    {
        $admin = User::where('name', 'Mansoor Ahmed')->first();
        $c = Customer::forceCreate(['name' => 'Ctn Flow', 'mobile' => '0388888888']);
        $this->actingAs($admin)->post(route('sea.store'), ['customer_id' => $c->id, 'assigned_to' => $admin->id, 'inbound_date' => '2026-11-10',
            'items' => [['product_name' => 'Goods', 'china_tracking_number' => 'CT1']]])->assertRedirect();
        $o = Order::where('customer_id', $c->id)->where('shipment_type', 'sea')->first();
        $o->update(['container_number' => 'CONT-9', 'sea_status' => 'loading', 'load_date' => '2026-11-12']);

        // date is required, and nothing blocks the move off Loading any more
        $this->actingAs($admin)->postJson(route('containers.advance-status'), ['container_number' => 'CONT-9'])->assertStatus(422);
        $dates = ['dispatched' => '2026-11-14', 'at_sea' => '2026-11-15', 'arrived' => '2026-11-18', 'customs' => '2026-11-19', 'clearance_completed' => '2026-11-20', 'closed' => '2026-11-21'];
        foreach ($dates as $st => $d) {
            $this->actingAs($admin)->postJson(route('containers.advance-status'), ['container_number' => 'CONT-9', 'status_date' => $d])->assertOk()->assertJsonPath('status', $st);
        }
        $this->assertSame('khi_warehouse', $o->fresh()->sea_status);
        $steps = collect($this->getJson('/api/track/' . $o->fresh()->cple_tracking_number)->assertOk()->json('steps'))->keyBy('key');
        $this->assertStringStartsWith('2026-11-12', $steps['loading']['date']);
        $this->assertStringStartsWith('2026-11-14', $steps['dispatched']['date']);
        $this->assertStringStartsWith('2026-11-19', $steps['customs']['date']);
        $this->assertStringStartsWith('2026-11-21', $steps['khi_warehouse']['date']);

        // per shipment from here: Payment, then Last Mile
        $page = $this->actingAs($admin)->get(route('sea.index'))->assertOk();
        $page->assertSee('Payment Received', false)->assertSee('seaLastMile', false);
        $this->actingAs($admin)->patchJson(route('sea.status', $o), ['status' => 'payment_received'])->assertOk();
        // staff see Payment as its own short status (tab + filter); the public page never does
        $this->actingAs($admin)->get(route('sea.index', ['status' => 'payment_received']))->assertOk()->assertSee($o->order_number, false)->assertSee('>Payment', false);
        $this->actingAs($admin)->get(route('sea.index', ['status' => 'khi_warehouse']))->assertOk()->assertDontSee($o->order_number, false);
        $pub = $this->getJson('/api/track/' . $o->fresh()->cple_tracking_number)->assertOk();
        $this->assertSame('khi_warehouse', $pub->json('current_status'));
        $this->assertNotContains('payment_received', collect($pub->json('steps'))->pluck('key')->all());
        $this->actingAs($admin)->patchJson(route('sea.status', $o), ['status' => 'last_mile', 'tcs_tracking_number' => '779900', 'local_courier' => 'TCS'])->assertOk();
        $f = $o->fresh();
        $this->assertSame('last_mile', $f->sea_status);
        $this->assertSame('departed_for_tcs', $f->status);
        $this->assertSame('779900', $f->tcs_tracking_number);

        // self pickup goes straight to Delivered
        $o2 = Order::forceCreate(['order_number' => 'SEA-SELF', 'customer_id' => $c->id, 'shipment_type' => 'sea', 'sea_status' => 'payment_received', 'status' => 'payment_received', 'origin_city' => 'China', 'destination_city' => 'Karachi']);
        $this->actingAs($admin)->patchJson(route('sea.status', $o2), ['status' => 'last_mile', 'delivery_method' => 'self', 'received_name' => 'Ali', 'received_number' => '0300', 'delivery_date' => '2026-11-25'])->assertOk();
        $this->assertSame('delivered', $o2->fresh()->sea_status);
        $this->assertSame('Ali', $o2->fresh()->received_name);
    }

    public function test_air_popup_has_only_gross_and_chargeable_weight_and_always_shows_customer_waybill(): void
    {
        $admin = User::where('name', 'Mansoor Ahmed')->first();
        $html = $this->actingAs($admin)->get(route('orders.index'))->assertOk()->getContent();
        $this->assertStringContainsString('id="no_grossWeight"', $html);
        $this->assertStringContainsString('id="no_chargeableWeight"', $html);
        foreach (['no_cartonSize', 'no_numCartons', 'no_inb_weight'] as $gone) {
            $this->assertStringNotContainsString('id="' . $gone . '"', $html);
        }
        // the customer waybill box is outside the "existing customer" block, so New Customer mode shows it too
        $existing = strpos($html, 'id="no_existingSection"');
        $newSec   = strpos($html, 'id="no_newSection"');
        $box      = strpos($html, 'id="no_customerReference"');
        $this->assertTrue($box > $newSec, 'customer waybill box must not live inside the existing-customer section');
        $this->assertTrue($existing < $newSec);
    }

    public function test_sea_transit_days_count_up_and_stop_when_the_shipment_reaches_karachi(): void
    {
        $admin = User::where('name', 'Mansoor Ahmed')->first();
        $c = Customer::forceCreate(['name' => 'Transit Days Co', 'mobile' => '0377777777']);
        $start = now()->subDays(10)->toDateString();
        $this->actingAs($admin)->post(route('sea.store'), ['customer_id' => $c->id, 'assigned_to' => $admin->id, 'inbound_date' => $start,
            'items' => [['product_name' => 'Goods', 'china_tracking_number' => 'TD1']]])->assertRedirect();
        $o = Order::where('customer_id', $c->id)->where('shipment_type', 'sea')->first();
        $o->update(['sea_status' => 'at_sea']);

        $html = $this->actingAs($admin)->get(route('sea.index'))->assertOk()->getContent();
        $this->assertStringContainsString('Transit Days', $html);
        $this->assertMatchesRegularExpression('/Still in transit"[^>]*>\s*<span[^>]*>10<\/span>/', $html);

        // arrives in Karachi 4 days after inbound: counter freezes at 4 even though today is day 10
        $o->update(['sea_status' => 'khi_warehouse', 'container_status_history' => ['closed' => now()->subDays(6)->toIso8601String()]]);
        $html = $this->actingAs($admin)->get(route('sea.index'))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/Reached Karachi WH on [^"]*"[^>]*>\s*<span[^>]*>4<\/span>/', $html);
        $this->assertDoesNotMatchRegularExpression('/Still in transit"[^>]*>\s*<span[^>]*>10<\/span>/', $html);
    }

    // ---- Sea orders page: same sheet-style table as Air ----

    public function test_sea_orders_page_uses_the_sheet_table_with_totals_profit_and_bulk_delete(): void
    {
        $admin = User::where('name', 'Mansoor Ahmed')->first();
        Order::ensureContainerDispatchColumns();
        Order::ensureChargeUnitColumn();
        $c = Customer::forceCreate(['name' => 'Sea Client', 'mobile' => '0311111111']);
        $a = Order::forceCreate(['order_number' => 'PKS2026001', 'shipment_type' => 'sea', 'sea_status' => 'pending', 'status' => 'pending', 'customer_id' => $c->id,
            'branch_id' => 3, 'charge_unit' => 'cbm', 'charge_rate' => 20000, 'cost_rate' => 15000, 'total_cbm' => 2, 'total_weight_kg' => 500, 'total_amount' => 40000, 'assigned_to' => 2]);
        $b = Order::forceCreate(['order_number' => 'PKS2026002', 'shipment_type' => 'sea', 'sea_status' => 'pending', 'status' => 'pending', 'customer_id' => $c->id,
            'branch_id' => 3, 'charge_unit' => 'kg', 'charge_rate' => 100, 'total_weight_kg' => 100, 'total_amount' => 10000]);

        $page = $this->actingAs($admin)->get(route('sea.index'))->assertOk();
        $page->assertSee('sheet-table', false)->assertSee('PKS2026001', false)->assertSee('Page total', false)
            ->assertSee('Ticked orders delete karo', false)->assertSee('Rows per page', false)
            ->assertSee('sheetFit', false)->assertDontSee('<th>Phone</th>', false)->assertDontSee('<th class="sticky-l2">Sr</th>', false)
            ->assertSee('0311111111', false);   // phone now sits under the customer name
        // profit = bill 40,000 - (2 cbm x 15,000) = 10,000
        $page->assertSee('10,000', false);

        $this->actingAs($admin)->get(route('sea.index') . '?per_page=10&date_from=2000-01-01', ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertSee('PKS2026002', false);
        $this->actingAs($admin)->get(route('sea.index') . '?date_from=2999-01-01')->assertOk()->assertDontSee('PKS2026001', false);

        $this->actingAs($admin)->post(route('orders.bulk-delete'), ['ids' => [$a->id, $b->id]])->assertSessionHas('success');
        $this->assertSame(0, Order::where('shipment_type', 'sea')->count());
    }

    public function test_order_invoice_pdf_downloads_for_air_and_sea_and_settings_save(): void
    {
        $admin = User::where('name', 'Mansoor Ahmed')->first();
        Order::ensureChargeUnitColumn();
        $c = Customer::forceCreate(['name' => 'Invoice Client', 'company_name' => 'Inv Co', 'mobile' => '0322222222']);
        $air = Order::forceCreate(['order_number' => 'PKA2026901', 'shipment_type' => 'air', 'status' => 'pending', 'customer_id' => $c->id,
            'branch_id' => 3, 'total_weight_kg' => 40, 'total_chargeable_weight' => 55, 'total_pieces' => 4, 'rate_per_kg' => 10, 'total_amount' => 550]);
        $sea = Order::forceCreate(['order_number' => 'PKS2026901', 'shipment_type' => 'sea', 'sea_status' => 'pending', 'status' => 'pending', 'customer_id' => $c->id,
            'branch_id' => 3, 'charge_unit' => 'cbm', 'charge_rate' => 20000, 'total_cbm' => 2, 'total_weight_kg' => 500, 'total_pieces' => 8]);

        \App\Models\InvoiceSetting::getSettings()->update(['bank_name' => 'HBL', 'account_title' => 'CPLE', 'iban' => 'PK00TEST', 'payment_notice' => 'Send proof', 'invoice_footer' => 'Thanks']);
        $this->assertSame('PK00TEST', \App\Models\InvoiceSetting::getSettings()->iban);
        $this->assertSame('Send proof', \App\Models\InvoiceSetting::getSettings()->payment_notice);
        $this->actingAs($admin)->get(route('invoices.settings'))->assertOk()->assertSee('PK00TEST', false)->assertSee('Payment Notice', false);

        foreach ([$air, $sea] as $o) {
            $r = $this->actingAs($admin)->get(route('orders.invoice-pdf', $o))->assertOk();
            $this->assertStringContainsString('application/pdf', $r->headers->get('content-type'));
            $this->assertStringContainsString('attachment', $r->headers->get('content-disposition'));
            $this->assertStringStartsWith('%PDF', $r->getContent());
        }
        // the Invoice button sits in both order tables
        $this->actingAs($admin)->get(route('orders.index'))->assertSee('invoice-pdf', false);
        $this->actingAs($admin)->get(route('sea.index'))->assertSee('invoice-pdf', false);
    }

    public function test_invoice_settings_page_has_no_clutter_but_keeps_hidden_values(): void
    {
        $admin = User::where('name', 'Mansoor Ahmed')->first();
        $st = \App\Models\InvoiceSetting::first() ?? \App\Models\InvoiceSetting::create([]);
        $st->update(['company_ntn' => '1234567-8', 'show_company_logo' => 1, 'show_ntn_strn' => 0]);
        $r = $this->actingAs($admin)->get(route('invoices.settings'))->assertOk();
        $r->assertDontSee('Template Settings', false)->assertDontSee('Invoice Preview', false)->assertSee('Company Logo (top left)', false)->assertSee('Bank Account', false)->assertSee('Invoice Header', false)->assertDontSee('Tax &amp; Registration Details', false)
          ->assertDontSee('Contact Information (Will appear', false)->assertDontSee('Incorporation Date', false);
        $r->assertSee('name="company_ntn" value="1234567-8"', false)->assertSee('name="show_company_logo" value="1"', false);
        $r->assertDontSee('name="show_ntn_strn"', false)->assertSee('Save Changes', false);
    }

    public function test_air_quick_edit_popup_saves_mark_goods_sales_weight_and_rates(): void
    {
        $admin = User::where('name', 'Mansoor Ahmed')->first();
        Order::ensureNewOrderColumns();
        $c = Customer::forceCreate(['name' => 'Edit Client', 'mobile' => '0333']);
        $o = Order::forceCreate(['order_number' => 'PKA2026777', 'shipment_type' => 'air', 'status' => 'pending', 'customer_id' => $c->id, 'branch_id' => 3, 'total_weight_kg' => 10]);

        $page = $this->actingAs($admin)->get(route('orders.index'))->assertOk();
        $page->assertSee('editAirOrderModal', false)->assertSee('Mark', false);

        $c2 = Customer::forceCreate(['name' => 'Other Client', 'mobile' => '0444']);
        $this->actingAs($admin)->putJson(route('orders.update', $o), [
            'customer_id' => $c2->id, 'customer_reference' => 'MK-9', 'cargo_description' => 'LED lights', 'assigned_to' => $admin->id,
            'speedaf_numbers' => "SP111\nSP222", 'china_numbers' => "YT100\nYT200", 'total_weight_kg' => 42, 'total_pieces' => 5, 'pricing' => ['cw' => 50, 'sell' => 10, 'cost' => 8],
        ])->assertOk()->assertJson(['success' => true]);
        $o->refresh();
        $this->assertSame($c2->id, (int) $o->customer_id);
        $this->assertSame('MK-9', $o->customer_reference);
        $this->assertSame('LED lights', $o->cargo_description);
        $this->assertEquals(42, $o->total_weight_kg);
        $this->assertEquals(50, $o->total_chargeable_weight);
        $this->assertEquals(10, $o->rate_per_kg);
        $this->assertEquals(8, $o->cost_price_per_kg);
        $this->assertEquals(500, $o->total_amount);
        $this->assertSame(['YT100', 'YT200'], $o->fresh('items')->chinaTrackingList());
        $this->assertSame('SP111', $o->speedaf_tracking_number);
        $this->assertSame(2, \App\Models\OrderCarton::where('order_id', $o->id)->count());
        $this->actingAs($admin)->get(route('orders.index'))->assertSee('openEditAirModal', false)->assertSee('SP222', false);
    }

    public function test_sea_quick_edit_changes_china_tracking_and_keeps_item_mapping(): void
    {
        $admin = User::where('name', 'Mansoor Ahmed')->first();
        Order::ensureNewOrderColumns(); Order::ensureChargeUnitColumn(); Order::ensureShipperColumns();
        $c = Customer::forceCreate(['name' => 'Sea Edit', 'mobile' => '0555']);
        $o = Order::forceCreate(['order_number' => 'C5000000001', 'shipment_type' => 'sea', 'status' => 'pending', 'sea_status' => 'pending', 'customer_id' => $c->id, 'branch_id' => 3]);
        $i1 = OrderItem::forceCreate(['order_id' => $o->id, 'product_name' => 'A', 'china_tracking_number' => 'CN1, CN2', 'quantity' => 1, 'weight_kg' => 0]);
        $i2 = OrderItem::forceCreate(['order_id' => $o->id, 'product_name' => 'B', 'china_tracking_number' => 'CN3', 'quantity' => 1, 'weight_kg' => 0]);
        $this->actingAs($admin)->putJson(route('sea.update', $o), ['china_numbers' => "CN2\nCN3\nCN9", 'customer_reference' => 'M1'])->assertOk();
        $this->assertSame('CN2, CN9', $i1->fresh()->china_tracking_number);
        $this->assertSame('CN3', $i2->fresh()->china_tracking_number);
        $this->assertSame('M1', $o->fresh()->customer_reference);
    }
}
