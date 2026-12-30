<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\AttendanceIdentity;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AttendanceIdentityTest extends TestCase
{
    public function test_auto_match_legacy_fallback_and_conflicts(): void
    {
        Schema::create('users',function ($table) {
            $table->id();
            $table->string('employee_code')->nullable()->unique();
            $table->string('status');
        });
        Schema::create('attendance_terminals',function ($table) {
            $table->id();
            $table->text('mapping');
        });
        Schema::create('attendance_punches',function ($table) {
            $table->integer('user_id');
            $table->dateTime('punched_at');
        });
        $legacy = [22=>'22', 8=>'9200002'];
        DB::table('attendance_terminals')->insert(['id'=>1,'mapping'=>json_encode($legacy)]);
        DB::table('users')->insert([
            ['id'=>22,'employee_code'=>'9200001','status'=>'active'],
            ['id'=>8,'employee_code'=>null,'status'=>'active'],
        ]);
        $code = User::generateEmployeeCode();
        self::assertSame('9200003',$code);
        DB::table('users')->insert(['id'=>42,'employee_code'=>$code,'status'=>'active']);
        self::assertSame(42,AttendanceIdentity::resolve($code,$legacy));
        self::assertSame([42=>$code],AttendanceIdentity::numbers($legacy,42));
        self::assertSame(22,AttendanceIdentity::resolve('22',$legacy));
        self::assertSame(22,AttendanceIdentity::resolve('9200001',$legacy));
        self::assertNull(AttendanceIdentity::resolve('42',$legacy));
        self::assertNull(AttendanceIdentity::resolve('09200003',$legacy));
        self::assertNull(AttendanceIdentity::resolve($code,[8=>$code]));
        self::assertSame([],AttendanceIdentity::enrolled($legacy,'2026-12-30',42));
        DB::table('attendance_punches')->insert(['user_id'=>42,'punched_at'=>'2026-12-30 09:30:00']);
        self::assertSame([42=>true],AttendanceIdentity::enrolled($legacy,'2026-12-31',42));
        DB::table('users')->where('id',42)->update(['status'=>'inactive']);
        self::assertNull(AttendanceIdentity::resolve($code,$legacy));
    }
}
