<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobileAttendanceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('users',function ($table) {
            $table->id();
            $table->string('name');
            $table->string('role');
            $table->string('status');
        });
        Schema::create('attendance_terminals',function ($table) {
            $table->id();
            $table->text('mapping');
        });
        Schema::create('attendance_punches',function ($table) {
            $table->integer('user_id');
            $table->string('punched_at');
            $table->string('direction');
        });
        DB::table('users')->insert([
            ['id'=>10,'name'=>'Own Employee','role'=>'sales_manager','status'=>'active'],
            ['id'=>20,'name'=>'Other Employee','role'=>'sales_manager','status'=>'active'],
        ]);
        DB::table('attendance_terminals')->insert(['id'=>1,'mapping'=>'{"10":"101","20":"202"}']);
        DB::table('attendance_punches')->insert([
            ['user_id'=>10,'punched_at'=>'2026-12-29 09:45:22','direction'=>'scan'],
            ['user_id'=>20,'punched_at'=>'2026-12-29 10:33:44','direction'=>'scan'],
        ]);
    }

    public function test_staff_can_only_view_own_attendance(): void
    {
        $uri = '/mobile/status?mode=attendance&day=2026-12-29';
        foreach (['sales_manager','sales_executive','admin','office_boy'] as $role) {
            $user = User::findOrFail(10);
            $user->role = $role;
            $this->actingAs($user);
            foreach ([[],['X-CPLE-View'=>'shipments']] as $headers) {
                $this->get($uri,$headers)->assertOk()->assertSee('09:45:22')->assertSee('On time')
                    ->assertDontSee('Other Employee')->assertDontSee('10:33:44')->assertDontSee('Hikvision settings');
                $this->get($uri.'&employee=20',$headers)->assertForbidden();
            }
        }
    }

    public function test_team_roles_can_view_staff_and_history(): void
    {
        $uri = '/mobile/status?mode=attendance&day=2026-12-29';
        foreach (['super_admin','sales_head'] as $role) {
            $user = User::findOrFail(10);
            $user->role = $role;
            $this->actingAs($user)->get($uri)->assertOk()->assertSee('Own Employee')->assertSee('Other Employee')
                ->assertSee('Late · 48m')->assertDontSee('Hikvision settings');
            $this->get($uri.'&employee=20',['X-CPLE-View'=>'shipments'])->assertOk()
                ->assertHeader('X-CPLE-View','shipments')->assertSee('10:33:44')->assertDontSee('09:45:22');
        }
    }
}
