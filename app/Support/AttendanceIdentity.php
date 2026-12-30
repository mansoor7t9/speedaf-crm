<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class AttendanceIdentity
{
    // Never derive a device credential from the database primary key.
    public static function resolve(string $number, array $legacy): ?int
    {
        $owners = [];
        foreach ($legacy as $id => $value) {
            if ((string)$value === $number) {
                $owners[(int)$id] = true;
            }
        }
        if (Schema::hasColumn('users','employee_code')) {
            foreach (User::where('employee_code',$number)->get(['id','employee_code']) as $employee) {
                if ((string)$employee->employee_code === $number) {
                    $owners[(int)$employee->id] = true;
                }
            }
        }
        if (count($owners) !== 1) {
            return null;
        }
        $id = array_key_first($owners);
        return User::whereKey($id)->where('status','active')->exists() ? $id : null;
    }

    // Only select staff IDs in the viewer's permitted scope.
    public static function numbers(array $legacy, ?int $only = null): array
    {
        $result = [];
        $fields = Schema::hasColumn('users','employee_code') ? ['id','employee_code'] : ['id'];
        foreach (User::query()->when($only !== null,fn($query)=>$query->whereKey($only))->get($fields) as $user) {
            $code = (string)($user->employee_code ?? '');
            $number = $code !== '' ? $code : (string)($legacy[$user->id] ?? '');
            if ($number !== '') {
                $result[$user->id] = $number;
            }
        }
        return $result;
    }

    // A generated code alone does not mean the employee has been enrolled on the terminal.
    public static function enrolled(array $legacy, string $day, ?int $only = null): array
    {
        $query = DB::table('attendance_punches')->where('punched_at','<=',$day.' 23:59:59');
        if ($only !== null) {
            $query->where('user_id',$only);
            $legacy = array_intersect_key($legacy,[$only=>true]);
        }
        return array_fill_keys(array_merge(array_keys($legacy),$query->distinct()->pluck('user_id')->all()),true);
    }
}
