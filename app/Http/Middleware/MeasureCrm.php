<?php
namespace App\Http\Middleware;

use App\Support\CrmMonitor;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class MeasureCrm
{
    public function handle(Request $request, \Closure $next)
    {
        $request->attributes->set('_crmStart',hrtime(true));
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        try {
            $start = $request->attributes->get('_crmStart');
            $name = $request->route()?->getName();
            $code = $response->getStatusCode();
            if ($name==='browser.timing' || !$start || (!$name && $code<500) || ($name==='system.health' && $code<500)) return;
            $ms = max(0,(int)round((hrtime(true)-$start)/1000000));
            CrmMonitor::record($name ?: 'other',$code,$ms,time());
        } catch (\Throwable) {
            // Telemetry must never interrupt a booking or payment.
        }
    }
}
