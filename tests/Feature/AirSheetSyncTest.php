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
            ['YT111', '', 'Mansoor Ahmed', 'PK900000000001', 'Excel Cust', 4, 20, 60, 50, 40, 5000, 7000, '2026-11-20'],
            ['YT222', 'LF269999', '', 'PK900000000002', 'Excel Cust 2', 1, 30, 30, 20, 20, 5000, 7000, 46345],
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
        $this->assertEquals(30.0, (float) $b->total_chargeable_weight);   // 1 ctn 30×20×20/6000 = 2 < 30 gross
        $this->assertEquals(30 * 7000, (float) $b->total_amount);
        $this->assertSame('2026-11-20', $a->inbound_date->toDateString());

        // same file again → updates nothing / no duplicates
        $this->actingAs($admin)->post(route('sheet-sync.upload'), ['file' => new \Illuminate\Http\UploadedFile($file, 'orders.xlsx', null, null, true)])->assertOk();
        $this->assertSame(1, Order::where('sheet_job_no', 'XL-PK900000000001')->count());
    }
}
