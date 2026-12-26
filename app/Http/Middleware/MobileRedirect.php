<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class MobileRedirect
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->ajax() || $request->expectsJson() || $request->session()->get('phone.full')) {
            return $next($request);
        }

        // This middleware is only mounted on the two dashboard routes.
        $agent = strtolower((string) $request->userAgent());
        $phone = preg_match('/iphone|ipod|android.*mobile|windows phone|cpleapp/', $agent)
            || $request->header('Sec-CH-UA-Mobile') === '?1'
            || $request->header('X-Requested-With') === 'com.speedaf.app';
        if ($phone) {
            return redirect()->route('tracking.phone');
        }

        return $next($request);
    }
}
