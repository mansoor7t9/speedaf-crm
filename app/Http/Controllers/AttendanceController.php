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

    private function ensureUnlinked(): void
    {
        if (!Schema::hasTable('attendance_unlinked')) {
            Schema::create('attendance_unlinked', function (Blueprint $table) {
                $table->string('event_key',64)->primary();
                $table->string('employee_no',32);
                $table->dateTime('punched_at')->index();
                $table->string('direction',8);
                $table->dateTime('received_at')->index();
            });
        }
    }

    // Short-lived, HQ-only feedback. Never cache the request, URL, credentials or picture.
    private function feedback($terminal, ?string $message = null): ?string
    {
        try {
            $cache = \Illuminate\Support\Facades\Cache::store('file');
            $key = 'attendance.feedback.'.hash('sha256',(string)$terminal->token_hash);
            if ($message === null) {
                return $cache->get($key);
            }
            if ($message === '') {
                $cache->forget($key);
            } else {
                $cache->put($key, now(self::ZONE)->format('H:i:s').' PKT · '.$message, 1800);
            }
        } catch (\Throwable) {
            // A diagnostic failure must not stop attendance.
        }
        return null;
    }

    public function index(Request $request)
    {
        $this->setup($request);
        $request->validate(['day'=>'sometimes|required|date_format:Y-m-d','employee'=>'sometimes|required|integer|min:1']);
        $day = $request->input('day', now(self::ZONE)->toDateString());
        $terminal = DB::table('attendance_terminals')->find(1);
        $feedback = $this->feedback($terminal);
        $unlinked = Schema::hasTable('attendance_unlinked')
            ? DB::table('attendance_unlinked')->whereBetween('punched_at', [$day.' 00:00:00', $day.' 23:59:59'])
                ->select('employee_no', DB::raw('COUNT(*) as total'), DB::raw('MAX(punched_at) as latest'))
                ->groupBy('employee_no')->orderByDesc('latest')->get()
            : collect();
        $mapping = json_decode($terminal->mapping ?? '{}', true);
        $staff = User::orderBy('name')->get(['id','name']);
        $now = now(self::ZONE);
        $date = \Carbon\CarbonImmutable::parse($day, self::ZONE);
        $person = $request->has('employee') ? $staff->firstWhere('id',$request->integer('employee')) : null;
        abort_if($request->has('employee') && !$person, 404);
        $query = DB::table('attendance_punches')->orderBy('punched_at');
        $rows = collect();
        if ($person) {
            $logs = $query->where('user_id',$person->id)
                ->whereBetween('punched_at',[$date->startOfMonth()->toDateTimeString(),$date->endOfMonth()->toDateTimeString()])
                ->get()->groupBy(fn($p)=>substr($p->punched_at,0,10));
            for ($i = 1; $i <= $date->daysInMonth; $i++) {
                $stamp = $date->day($i)->toDateString();
                $rows->push(\App\Support\AttendanceArrival::summary($logs->get($stamp,[]), true, false)
                    + ['label'=>$date->day($i)->format('D, d M'), 'date'=>$stamp, 'user'=>$person]);
            }
        } else {
            $logs = $query->whereBetween('punched_at',[$day.' 00:00:00',$day.' 23:59:59'])->get()->groupBy('user_id');
            $closed = $now->gte($date->setTime(17,0));
            foreach ($staff as $user) {
                $rows->push(\App\Support\AttendanceArrival::summary($logs->get($user->id,[]),isset($mapping[$user->id]),$closed)
                    + ['label'=>$user->name, 'date'=>$day, 'user'=>$user]);
            }
        }
        $counts = $rows->countBy('status');
        $stats = ['Checked in'=>$counts->get('On time',0)+$counts->get('Late',0),
            'On time'=>$counts->get('On time',0), 'Late'=>$counts->get('Late',0)];
        if (!$person) {
            $stats += ['Absent'=>$counts->get('Absent',0), 'ID not linked'=>$rows->filter(fn($r)=>!isset($mapping[$r['user']->id]))->count()];
        }
        $cutoff = \App\Support\AttendanceArrival::CUTOFF;
        return response()->view('hr.attendance', compact('day','date','terminal','mapping','staff','feedback','unlinked','person','stats','rows','cutoff'))
            ->header('Cache-Control','private, no-store');
    }

    public function configure(Request $request)
    {
        $this->setup($request);
        $action = $request->validate(['action'=>'required|in:save,issue,direct,disable'])['action'];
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
            $direct = $action === 'direct';
            $key = $direct ? bin2hex(random_bytes(20)) : ($action === 'issue' ? bin2hex(random_bytes(32)) : null);
            $terminal->update(['token_hash'=>$key ? hash('sha256', ($direct ? 'hik:' : '').$key) : null, 'last_received'=>null]);
            if ($key) {
                return response()->view('hr.attendance-key', compact('key','direct'))->header('Cache-Control','private, no-store');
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
        return $this->record($request, $hash, false);
    }

    public function hikvision(Request $request, string $secret)
    {
        abort_unless(Schema::hasTable('attendance_terminals'), 401);
        $hash = hash('sha256', 'hik:'.$secret);
        $stored = DB::table('attendance_terminals')->where('id',1)->value('token_hash');
        abort_unless($stored && hash_equals($stored,$hash),401);
        $this->ensureUnlinked();
        return $this->record($request, $hash, true);
    }

    private function deviceEvent(Request $request): array
    {
        // Only read JSON metadata. Picture parts are never copied into application storage.
        foreach (['event_log','AccessControllerEvent','EventNotificationAlert','event'] as $field) {
            $file = $request->file($field);
            if ($file instanceof \Illuminate\Http\UploadedFile && $file->isValid() && $file->getSize() <= 65536) {
                $raw = $file->get();
            } else {
                $raw = $request->request->all()[$field] ?? null;
            }
            if (is_string($raw) && strlen($raw) <= 65536) {
                $payload = json_decode($raw,true,24);
                if (is_array($payload)) {
                    return $payload;
                }
            }
        }
        $raw = $request->getContent();
        $payload = strlen($raw) <= 65536 ? json_decode($raw,true,24) : null;
        return is_array($payload) ? $payload : [];
    }

    private function record(Request $request, string $hash, bool $direct)
    {
        return DB::transaction(function () use ($request,$hash,$direct) {
            $terminal = DB::table('attendance_terminals')->lockForUpdate()->find(1);
            abort_unless($terminal && $terminal->token_hash && hash_equals($terminal->token_hash,$hash), 401);
            if ($direct) {
                $input = \App\Support\HikvisionPunch::parse($this->deviceEvent($request));
                if (!$input) {
                    return response('OK', 200);
                }
            } else {
                $input = $request->json()->all();
            }
            $validator = Validator::make($input, [
                'employee_no'=>'required|string|max:32',
                'time'=>'required|string|date_format:Y-m-d\TH:i:sP',
                'direction'=>'required|string|in:in,out,scan',
            ]);
            if ($validator->fails() || array_diff(array_keys($input), ['employee_no','time','direction'])) {
                $this->feedback($terminal, 'Invalid scan format. Check the time and employee number on the terminal.');
                return response()->json(['error'=>'Invalid punch'],422);
            }
            $data = $validator->validated();
            $mapping = json_decode($terminal->mapping ?? '{}',true);
            $id = array_search($data['employee_no'], array_map('strval', $mapping), true);
            $time = (new \DateTimeImmutable($data['time']))->setTimezone(new \DateTimeZone(self::ZONE));
            if ($time->getTimestamp() > time()+300 || $time->format('Y') < 2000) {
                $this->feedback($terminal, 'Check device clock. Scan time was '.$time->format('Y-m-d H:i:s').' PKT.');
                return response()->json(['error'=>'Check device clock'],422);
            }
            $stamp = $time->format('Y-m-d H:i:s');
            $event = hash('sha256', $data['employee_no'].'|'.$stamp.'|'.$data['direction']);
            $duplicate = DB::table('attendance_punches')->where('event_key',$event)->exists();
            if ($direct && DB::table('attendance_unlinked')->where('event_key',$event)->exists()) {
                return response('OK',200);
            }
            if ($id === false || !User::whereKey($id)->exists()) {
                if (!$direct) {
                    return response()->json(['error'=>'Unmapped employee'],422);
                }
                // Acknowledge only after durable storage. Never infer a user from another ID.
                if (!$duplicate) {
                    DB::table('attendance_unlinked')->insert([
                        'event_key'=>$event, 'employee_no'=>$data['employee_no'], 'punched_at'=>$stamp,
                        'direction'=>$data['direction'], 'received_at'=>now(self::ZONE)->toDateTimeString(),
                    ]);
                    error_log('Attendance delivery held: unlinked ID, scan time PKT '.$stamp);
                }
                $this->feedback($terminal,'');
                return response('OK',200);
            }
            if (!$duplicate) {
                DB::table('attendance_punches')->insert([
                    'user_id'=>$id, 'punched_at'=>$stamp, 'direction'=>$data['direction'], 'event_key'=>$event,
                ]);
            }
            if ($direct) {
                if (!$duplicate) {
                    error_log('Attendance delivery matched: scan time PKT '.$stamp);
                }
            }
            DB::table('attendance_terminals')->where('id',1)->update(['last_received'=>now(self::ZONE)->toDateTimeString()]);
            $this->feedback($terminal, '');
            if ($direct) {
                return response('OK', 200);
            }
            return response()->json(['accepted'=>true,'duplicate'=>$duplicate]);
        });
    }
}
