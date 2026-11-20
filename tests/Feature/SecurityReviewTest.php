<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Regression tests for the Nov 2026 security review. The production schema is created
 * lazily (no migrations on Railway), so these tests build the minimal tables they need.
 */
class SecurityReviewTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('branches', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('code')->nullable(); $t->string('type')->default('branch');
            $t->string('status')->default('active'); $t->unsignedBigInteger('country_id')->nullable(); $t->timestamps();
        });
        Schema::create('users', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('email')->unique(); $t->string('password');
            $t->string('role')->default('sales'); $t->string('status')->default('active');
            $t->unsignedBigInteger('branch_id')->nullable(); $t->unsignedBigInteger('country_id')->nullable();
            $t->boolean('can_edit_orders')->default(false); $t->boolean('can_view_all_data')->default(false);
            $t->boolean('can_manage_operations')->default(false); $t->boolean('can_manage_crm_tickets')->default(false);
            $t->boolean('account_locked')->default(false); $t->boolean('force_password_change')->default(false);
            $t->string('employee_code')->nullable(); $t->string('mobile')->nullable(); $t->string('profile_photo')->nullable();
            $t->timestamp('last_login_at')->nullable(); $t->string('last_login_ip')->nullable();
            $t->string('employee_status')->nullable(); $t->boolean('lead_auto_assignment')->default(false);
            $t->rememberToken(); $t->timestamps();
        });
        Schema::create('orders', function (Blueprint $t) {
            $t->id(); $t->string('order_number')->nullable(); $t->string('shipment_type')->default('air');
            $t->string('status')->default('pending'); $t->unsignedBigInteger('branch_id')->nullable();
            $t->unsignedBigInteger('created_by')->nullable(); $t->unsignedBigInteger('assigned_to')->nullable();
            $t->unsignedBigInteger('customer_id')->nullable(); $t->unsignedBigInteger('invoice_id')->nullable();
            $t->decimal('total_amount', 12, 2)->default(0); $t->softDeletes(); $t->timestamps();
        });
        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('user_id')->nullable(); $t->string('user_name')->nullable(); $t->string('action');
            $t->string('model_type')->nullable(); $t->unsignedBigInteger('model_id')->nullable(); $t->text('old_values')->nullable();
            $t->text('new_values')->nullable(); $t->string('ip_address')->nullable(); $t->string('user_agent')->nullable(); $t->timestamps();
        });

        DB::table('branches')->insert([
            ['id' => 1, 'name' => 'Lahore', 'type' => 'branch'],
            ['id' => 2, 'name' => 'Multan', 'type' => 'branch'],
        ]);
    }

    private function user(array $attrs = []): User
    {
        static $n = 0; $n++;
        return User::forceCreate(array_merge([
            'name' => "User $n", 'email' => "u$n@example.com", 'password' => Hash::make('secret123'),
            'role' => 'sales', 'status' => 'active', 'branch_id' => 1,
        ], $attrs));
    }

    private function order(array $attrs = []): int
    {
        return DB::table('orders')->insertGetId(array_merge(['order_number' => 'PK20260001', 'branch_id' => 1], $attrs));
    }

    public function test_other_branch_order_is_forbidden(): void
    {
        $me = $this->user(['role' => 'operations', 'branch_id' => 1]);
        $other = $this->order(['branch_id' => 2]);
        $this->actingAs($me)->get("/orders/$other")->assertForbidden();
        $this->actingAs($me)->patchJson("/orders/$other/status", ['status' => 'delivered'])->assertForbidden();
        $this->actingAs($me)->deleteJson("/orders/$other")->assertForbidden();
    }

    public function test_own_branch_order_is_not_forbidden(): void
    {
        $me = $this->user(['role' => 'operations', 'branch_id' => 1]);
        $mine = $this->order(['branch_id' => 1]);
        $this->assertNotEquals(403, $this->actingAs($me)->get("/orders/$mine")->getStatusCode());
    }

    public function test_sales_user_cannot_open_colleagues_order(): void
    {
        $sales = $this->user(['role' => 'sales', 'branch_id' => 1]);
        $colleague = $this->user(['role' => 'sales', 'branch_id' => 1]);
        $theirs = $this->order(['branch_id' => 1, 'created_by' => $colleague->id, 'assigned_to' => $colleague->id]);
        $this->actingAs($sales)->get("/orders/$theirs")->assertForbidden();
    }

    public function test_hq_sees_every_branch(): void
    {
        $hq = $this->user(['role' => 'super_admin', 'branch_id' => null]);
        $other = $this->order(['branch_id' => 2]);
        $this->assertNotEquals(403, $this->actingAs($hq)->get("/orders/$other")->getStatusCode());
    }

    public function test_invoice_settings_need_admin_or_finance(): void
    {
        $sales = $this->user(['role' => 'sales']);
        $this->actingAs($sales)->get('/invoice-settings')->assertForbidden();
        $this->actingAs($sales)->put('/invoice-settings', ['bank_account_number' => 'x'])->assertForbidden();
    }

    public function test_branch_admin_cannot_take_over_super_admin(): void
    {
        $branchAdmin = $this->user(['role' => 'admin', 'branch_id' => 1]);
        $hq = $this->user(['role' => 'super_admin', 'branch_id' => null]);

        $this->actingAs($branchAdmin)
            ->post("/employees/{$hq->id}/reset-password", ['password' => 'hacked123', 'password_confirmation' => 'hacked123'])
            ->assertForbidden();
        $this->assertTrue(Hash::check('secret123', $hq->fresh()->password));
    }

    public function test_admin_cannot_create_super_admin(): void
    {
        $branchAdmin = $this->user(['role' => 'admin', 'branch_id' => 1]);
        $this->actingAs($branchAdmin)->post('/employees', [
            'name' => 'Evil', 'email' => 'evil@example.com', 'role' => 'super_admin',
            'password' => 'password1', 'password_confirmation' => 'password1',
        ])->assertSessionHasErrors('role');
        $this->assertDatabaseMissing('users', ['email' => 'evil@example.com']);
    }

    public function test_login_is_rate_limited(): void
    {
        $u = $this->user();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $u->email, 'password' => 'wrong-pass']);
        }
        $this->post('/login', ['email' => $u->email, 'password' => 'secret123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_private_storage_needs_login_and_html_is_never_rendered(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('packing-lists/a.pdf', '%PDF-1.4 test');
        Storage::disk('public')->put('branding/evil.html', '<script>alert(1)</script>');

        $this->get('/storage/packing-lists/a.pdf')->assertNotFound();
        $this->get('/storage/../.env')->assertNotFound();

        $res = $this->get('/storage/branding/evil.html');
        $res->assertOk();
        $this->assertStringContainsString('attachment', $res->headers->get('Content-Disposition'));
        $this->assertSame('nosniff', $res->headers->get('X-Content-Type-Options'));
        $this->assertStringNotContainsString('text/html', (string) $res->headers->get('Content-Type'));
    }

    public function test_webhook_rejects_unsigned_posts_when_secret_set(): void
    {
        config(['services.whatsapp.app_secret' => 'topsecret']);
        putenv('WHATSAPP_APP_SECRET=topsecret');
        try {
            $this->postJson('/whatsapp-webhook', ['entry' => []])->assertForbidden();

            $body = json_encode(['entry' => []]);
            $sig  = 'sha256=' . hash_hmac('sha256', $body, 'topsecret');
            $this->call('POST', '/whatsapp-webhook', [], [], [], [
                'CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => $sig,
            ], $body)->assertOk();
        } finally {
            putenv('WHATSAPP_APP_SECRET');
        }
    }

    public function test_lead_import_rejects_internal_urls(): void
    {
        $u = $this->user(['role' => 'sales']);
        $this->actingAs($u)->post('/lead-import/settings', ['csv_url' => 'http://169.254.169.254/latest/meta-data'])
            ->assertSessionHasErrors('csv_url');
    }
}
