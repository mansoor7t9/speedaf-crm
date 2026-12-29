<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

class AttendanceController extends Controller
{
    private const ZONE = 'Asia/Karachi';

    // Match payroll's on-demand provisioning on installations without startup migrations.
    private function setup(Request $request): void
    {
        abort_unless($request->user()->isHQ(), 403);
        if (!Schema::hasTable('attendance_terminals')) {
            Schema::create('attendance_terminals', function (Blueprint $table) {
                $table->unsignedInteger('id')->primary();
                $table->string('label')->default('Multan office');
                $table->string('token_hash', 64)->nullable();
                $table->text('mapping')->nullable();
                $table->dateTime('last_received')->nullable();
            });
        }
        if (!Schema::hasTable('attendance_punches')) {
            Schema::create('attendance_punches', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->dateTime('punched_at')->index();
                $table->string('direction', 8);
                $table->string('event_key', 64)->unique();
            });
        }
        DB::table('attendance_terminals')->insertOrIgnore(['id'=>1]);
    }

    public function index(Request $request)
    {
        $this->setup($request);
        $request->validate(['day'=>'sometimes|required|date_format:Y-m-d']);
        $day = $request->input('day', now(self::ZONE)->toDateString());
        $terminal = DB::table('attendance_terminals')->find(1);
        $mapping = json_decode($terminal->mapping ?? '{}', true);
        $staff = User::orderBy('name')->get(['id','name']);
        $punches = DB::table('attendance_punches')
            ->whereBetween('punched_at', [$day.' 00:00:00', $day.' 23:59:59'])
            ->orderBy('punched_at')->get()->groupBy('user_id');
        return response()->view('hr.attendance', compact('day','terminal','mapping','staff','punches'))
            ->header('Cache-Control','private, no-store');
    }

    public function configure(Request $request)
    {
        $this->setup($request);
        $action = $request->validate(['action'=>'required|in:save,issue,disable'])['action'];
        $terminal = DB::table('attendance_terminals')->where('id',1);
        if ($action === 'save') {
            $data = $request->validate([
                'label'=>'required|string|max:80',
                'codes'=>'required|array',
                'codes.*'=>['nullable','string','regex:/^[a-zA-Z0-9_-]{1,32}$/D','distinct:ignore_case'],
            ]);
            $ids = User::pluck('id')->all();
            abort_if(array_diff(array_keys($data['codes']), $ids) || array_diff($ids, array_keys($data['codes'])), 422);
            $terminal->update(['label'=>$data['label'], 'mapping'=>json_encode(array_filter(
                $data['codes'], fn($v)=>$v !== null && $v !== ''
            ), JSON_THROW_ON_ERROR)]);
        } else {
            $key = $action === 'issue' ? bin2hex(random_bytes(32)) : null;
            $terminal->update(['token_hash'=>$key ? hash('sha256',$key) : null, 'last_received'=>null]);
            if ($key) {
                return response()->view('hr.attendance-key', compact('key'))->header('Cache-Control','private, no-store');
            }
        }
        return redirect()->route('hr.attendance')->with('attendance_notice', $action === 'save' ? 'Settings saved.' : 'Sync disabled.');
    }

    // Office connector sends one successful punch per request. Never store biometric payloads.
    public function receive(Request $request)
    {
        $key = $request->bearerToken();
        abort_unless($key && strlen($key) === 64 && Schema::hasTable('attendance_terminals'), 401);
        abort_unless($request->isJson(), 415);
        $hash = hash('sha256',$key);
        return DB::transaction(function () use ($request,$hash) {
            $terminal = DB::table('attendance_terminals')->lockForUpdate()->find(1);
            abort_unless($terminal && $terminal->token_hash && hash_equals($terminal->token_hash,$hash), 401);
            $validator = Validator::make($request->json()->all(), [
                'employee_no'=>'required|string|max:32',
                'time'=>'required|string|date_format:Y-m-d\TH:i:sP',
                'direction'=>'required|string|in:in,out,scan',
            ]);
            if ($validator->fails() || array_diff(array_keys($request->json()->all()), ['employee_no','time','direction'])) {
                return response()->json(['error'=>'Invalid punch'],422);
            }
            $data = $validator->validated();
            $id = array_search($data['employee_no'], json_decode($terminal->mapping ?? '{}',true), true);
            if ($id === false || !User::whereKey($id)->exists()) {
                return response()->json(['error'=>'Unmapped employee'],422);
            }
            $time = (new \DateTimeImmutable($data['time']))->setTimezone(new \DateTimeZone(self::ZONE));
            if ($time->getTimestamp() > time()+300 || $time->format('Y') < 2000) {
                return response()->json(['error'=>'Check device clock'],422);
            }
            $stamp = $time->format('Y-m-d H:i:s');
            $event = hash('sha256', $data['employee_no'].'|'.$stamp.'|'.$data['direction']);
            $duplicate = DB::table('attendance_punches')->where('event_key',$event)->exists();
            if (!$duplicate) {
                DB::table('attendance_punches')->insert([
                    'user_id'=>$id, 'punched_at'=>$stamp, 'direction'=>$data['direction'], 'event_key'=>$event,
                ]);
            }
            DB::table('attendance_terminals')->where('id',1)->update(['last_received'=>now(self::ZONE)->toDateTimeString()]);
            return response()->json(['accepted'=>true,'duplicate'=>$duplicate]);
        });
    }
}
