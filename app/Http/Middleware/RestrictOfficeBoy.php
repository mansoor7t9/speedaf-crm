<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RestrictOfficeBoy
{
    public function handle(Request $request, Closure $next)
    {
        $user = auth()->user();

        if ($user && $user->isOfficeBoy()) {
            // Mobile status is restricted to the personal attendance view.
            $allowed = $request->routeIs('expenses.*')
                    || ($request->routeIs('tracking.phone') && $request->query('mode') === 'attendance')
                    || $request->routeIs('browser.timing')
                    || $request->routeIs('logout')
                    || $request->routeIs('profile*');

            if (!$allowed) {
                return redirect()->route('expenses.index');
            }
        }

        return $next($request);
    }
}
