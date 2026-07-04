<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RestrictCSDept
{
    public function handle(Request $request, Closure $next)
    {
        $user = auth()->user();

        if ($user && $user->isCustomerServiceDept()) {
            // Allow only complaints routes, dashboard, logout, and profile
            $allowed = $request->routeIs('complaints.*')
                    || $request->routeIs('export.complaints.*')
                    || $request->routeIs('tracking.*')
                    || $request->routeIs('customer-lookup.*')
                    || $request->routeIs('dashboard')
                    || $request->routeIs('logout')
                    || $request->routeIs('profile*');

            if (!$allowed) {
                return redirect()->route('complaints.index');
            }
        }

        return $next($request);
    }
}
