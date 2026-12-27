<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ActiveUserMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (!$user || !$user->isActive() || $user->account_locked) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login')->withErrors(['email'=>'Your account has been suspended.']);
        }

        if ($user->isSalesManager()) {
            if ($request->isMethod('GET') && $request->routeIs('dashboard', 'dashboard.index', 'mobile.dashboard', 'mobile.orders', 'orders.index', 'sea.index')) {
                return redirect()->route('tracking.phone', ['mode'=>$request->routeIs('sea.index') ? 'sea' : 'air']);
            }
            abort_unless($request->routeIs('orders.invoice-pdf', 'tracking.phone', 'booking.new', 'booking.store', 'profile.password'), 403);
        }

        if (!$user->isSuperAdmin()) {
            abort_if($request->routeIs('employees.*'), 403);
        }
        if ($user->isSalesHead()) {
            abort_if($request->routeIs('settings.*', '*settings*', 'branches.*', 'audit-logs.*', 'sheet-sync.*', 'lead-import.*')
                || $request->is('*settings*','debug-*','test-*','*backup*')
                || !$request->route()->getName(), 403);
        }
        if ($request->isMethod('POST') && $request->routeIs('orders.store','sea.store','booking.store')) {
            return \App\Support\SubmissionGuard::order($request, fn() => $next($request));
        }
        return $next($request);
    }
}
