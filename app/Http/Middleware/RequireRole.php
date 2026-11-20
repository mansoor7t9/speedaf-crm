<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Route-level capability gate, e.g. ->middleware('can.role:admin,finance').
 * Passes when the user has ANY of the listed capabilities. Used for pages that the
 * navigation already hides from other roles, so the URL can't be opened directly.
 */
class RequireRole
{
    public function handle(Request $request, Closure $next, string ...$capabilities)
    {
        $user = $request->user();
        if (!$user) {
            abort(403);
        }

        foreach ($capabilities as $cap) {
            $allowed = match ($cap) {
                'admin'      => $user->isAdmin(),
                'finance'    => $user->isFinance() || $user->isFinanceDept(),
                'operations' => $user->isOperations(),
                'hq'         => $user->isHQ(),
                default      => false,
            };
            if ($allowed) {
                return $next($request);
            }
        }

        if ($request->expectsJson()) {
            return response()->json(['success' => false, 'message' => 'You are not allowed to do this.'], 403);
        }
        abort(403, 'You are not allowed to access this page.');
    }
}
