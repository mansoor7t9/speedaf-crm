<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class MobileRedirect
{
    public function handle(Request $request, Closure $next)
    {
        // Skip if already on mobile routes, api, auth pages
        if ($request->is('mobile*') || $request->is('login') || $request->is('logout') || $request->ajax()) {
            return $next($request);
        }

        // Detect mobile browser
        $userAgent = strtolower($request->header('User-Agent', ''));
        // Only the native CPLE app (its user agent carries 'CPLEApp') lands on the mobile screens;
        // phone browsers keep the normal site.
        $isMobile  = str_contains($userAgent, 'cpleapp');

        // Check if PWA (standalone mode)
        $isPWA = $request->header('X-Requested-With') === 'com.speedaf.app'
               || $request->get('pwa') === '1';

        // If mobile and accessing dashboard - redirect to mobile
        if ($isMobile && $request->is('/') || ($isMobile && $request->routeIs('dashboard'))) {
            return redirect()->route('mobile.dashboard');
        }

        return $next($request);
    }
}
