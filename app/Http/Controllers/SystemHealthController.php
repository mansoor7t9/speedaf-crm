<?php
namespace App\Http\Controllers;

use App\Support\CrmMonitor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Cache,DB};

final class SystemHealthController extends Controller
{
    public function __invoke(Request $request)
    {
        abort_unless($request->user()?->isSuperAdmin(),403);
        $paused=\App\Support\CourierCircuit::paused();
        if ($request->boolean('pulse')) {
            return response()->json(['errorSeconds'=>CrmMonitor::alertSeconds(),'paused'=>$paused])
                ->header('Cache-Control','private, no-store');
        }
        $hours = (int)$request->query('hours')===1 ? 1 : 24;
        $checks = [
            'Application'=>fn()=>true,
            'Database'=>fn()=>DB::selectOne('select 1') !== null,
            'Cache'=>function () {
                $key='crm-probe-'.bin2hex(random_bytes(8));
                Cache::put($key,1,15);
                return (int)Cache::pull($key)===1;
            },
            'Monitor storage'=>fn()=>CrmMonitor::ready(),
        ];
        $health=[];
        foreach ($checks as $name=>$test) {
            $start=hrtime(true);
            try { $ok=$test(); } catch (\Throwable) { $ok=false; }
            $health[$name]=['ok'=>$ok,'ms'=>round((hrtime(true)-$start)/1000000,1)];
        }
        $report=CrmMonitor::report(time(),$hours);
        $view = $request->boolean('fragment') ? 'health-report' : 'system-health';
        return response()->view($view,compact('report','health','hours','paused'))
            ->header('Cache-Control','private, no-store');
    }
}
