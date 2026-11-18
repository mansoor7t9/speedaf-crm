<?php

namespace App\Http\Middleware;

use App\Support\CacheTables;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Routing\Middleware\ThrottleRequests;

/**
 * Same as Laravel's `throttle` middleware, but if the cache store is unavailable
 * (e.g. the cache table was never created on Railway) it creates the table and lets the
 * request through instead of turning the public tracking API into a 500.
 */
class SafeThrottle extends ThrottleRequests
{
    public function handle($request, Closure $next, $maxAttempts = 60, $decayMinutes = 1, $prefix = '')
    {
        try {
            return parent::handle($request, $next, $maxAttempts, $decayMinutes, $prefix);
        } catch (QueryException $e) {
            CacheTables::ensure();
            return $next($request);
        }
    }
}
