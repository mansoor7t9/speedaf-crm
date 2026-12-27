<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

final class SubmissionGuard
{
    private static function normalize(array $fields): array
    {
        if (!array_is_list($fields)) ksort($fields);
        foreach ($fields as $key=>$value) {
            $fields[$key] = is_array($value) ? self::normalize($value) : trim((string)$value);
        }
        return $fields;
    }

    public static function run(string $scope, array $fields, int $seconds, callable $save)
    {
        CacheTables::ensure();
        $key = 'submission:'.hash('sha256',serialize([$scope,self::normalize($fields)]));
        if (!Cache::add($key, true, $seconds)) {
            throw ValidationException::withMessages(['submission'=>'This submission was already received. Check the saved record before retrying.']);
        }
        try {
            return $save();
        } catch (ValidationException $error) {
            Cache::forget($key);
            throw $error;
        }
    }

    public static function order(Request $request, callable $save)
    {
        $scope = $request->route()->getName().':'.$request->user()->id;
        return self::run($scope, $request->except(['_token','_method']), 120, $save);
    }

    public static function paymentAllowed(string $status, float $total, float $paid, float $amount): bool
    {
        return !in_array($status,['cancelled','paid'],true) && round($amount*100)>0
            && round($amount*100) <= round($total*100)-round($paid*100);
    }
}
