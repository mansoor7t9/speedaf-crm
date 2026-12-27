<?php
use App\Support\CrmMonitor;
use App\Support\CourierCircuit;
use App\Http\Controllers\SystemHealthController;
use App\Http\Middleware\MeasureCrm;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

(function () {
    $app=app();
    $original=storage_path();
    $temp=sys_get_temp_dir().'/crm-monitor-'.bin2hex(random_bytes(8));
    $app->useStoragePath($temp);
    try {
        $now=1800000120;
        for ($n=1;$n<=20;$n++) CrmMonitor::record('orders.index',200,$n*100,$now);
        CrmMonitor::record('sea.index',500,30,$now-3600);
        $r=CrmMonitor::report($now,1);
        if ($r['p95']!==1900 || $r['count']!==20 || $r['slow']!==1 || $r['errors']!==0 || $r['avg']!==1050)
            throw new RuntimeException('Monitor timing failed');
        if (CrmMonitor::report($now,24)['errors']!==1 || !CrmMonitor::alertSeconds())
            throw new RuntimeException('Monitor alert failed');
        if (CrmMonitor::report($now+86400,24)['count']!==0)
            throw new RuntimeException('Monitor expiry failed');
        $req=Request::create('/test?search=private-example');
        $middleware=new MeasureCrm();
        $response=$middleware->handle($req, fn()=>new Response('',503));
        $middleware->terminate($req,$response);
        if (CrmMonitor::report(time(),1)['errors']<1) throw new RuntimeException('Missing middleware event');
        foreach (glob(CrmMonitor::directory().'/*.log') as $file) {
            if (str_contains(file_get_contents($file),'private-example')) throw new RuntimeException('Query recorded');
        }
        foreach (['sales_manager','sales_head'] as $role) {
            $req->setUserResolver(fn()=>(new \App\Models\User)->forceFill(['role'=>$role]));
            try {
                (new SystemHealthController())($req);
                throw new RuntimeException('Monitor access not denied');
            } catch (HttpException $e) {
                if ($e->getStatusCode()!==403) throw $e;
            }
        }
        $layout=file_get_contents(resource_path('views/layouts/app.blade.php'));
        foreach (['id="topNav"', "@yield('content')", "route('system.health')"] as $required) {
            if (!str_contains($layout,$required)) throw new RuntimeException('Incomplete CRM layout');
        }
        $compiler=new Illuminate\View\Compilers\BladeCompiler(new Illuminate\Filesystem\Filesystem(),sys_get_temp_dir());
        token_get_all($compiler->compileString(file_get_contents(resource_path('views/system-health.blade.php'))),TOKEN_PARSE);
        if (!app('router')->getRoutes()->getByName('system.health')) throw new RuntimeException('Monitor route missing');
        foreach (['Speedaf','Tcs'] as $service) {
            token_get_all(file_get_contents(app_path("Services/{$service}TrackingService.php")),TOKEN_PARSE);
        }
        $bad=fn()=>new Illuminate\Http\Client\Response(new GuzzleHttp\Psr7\Response(503));
        $good=fn()=>new Illuminate\Http\Client\Response(new GuzzleHttp\Psr7\Response(200,[], '{"responseData":null,"data":[]}'));
        $blocked=fn()=>throw new RuntimeException('Circuit allowed a blocked call');
        for ($i=0;$i<3;$i++) CourierCircuit::request('tcs',$bad);
        if (!isset(CourierCircuit::paused()['TCS']) || CourierCircuit::request('tcs',$blocked)!==null)
            throw new RuntimeException('Circuit did not pause');
        if (!CourierCircuit::request('speedaf',$good)?->ok()) throw new RuntimeException('Carrier isolation failed');
        $pulse=Request::create('/system-health?pulse=1');
        $pulse->setUserResolver(fn()=>(new \App\Models\User)->forceFill(['role'=>'super_admin']));
        $result=(new SystemHealthController())($pulse)->getData(true);
        if (!isset($result['paused']['TCS']) || !$result['errorSeconds']) throw new RuntimeException('Alert pulse failed');
        $path=CrmMonitor::directory().'/tcs.json';
        $state=json_decode(file_get_contents($path),true);
        $state['until']=time()-1;
        file_put_contents($path,json_encode($state));
        CourierCircuit::request('tcs',function () use ($good,$blocked) {
            CourierCircuit::request('tcs',$blocked);
            return $good();
        });
        if (CourierCircuit::paused()) throw new RuntimeException('Recovery probe failed');
        $health=['Application'=>['ok'=>true,'ms'=>0]];
        $report=$r;
        $paused=['TCS'=>30];
        $html=view('health-report',compact('health','report','paused'))->render();
        foreach (['TCS tracking paused','orders.index','healthReport'] as $needle) {
            if (!str_contains($html,$needle)) throw new RuntimeException('Incomplete monitoring fragment');
        }
        if (app('router')->getRoutes()->match(Request::create('/up'))->uri()!=='up')
            throw new RuntimeException('Deployment health route missing');
        echo "CPLE circuit, recovery, alert and readiness checks passed\n";
        echo "CPLE monitoring checks passed\n";
    } finally {
        $app->useStoragePath($original);
        (new Illuminate\Filesystem\Filesystem())->deleteDirectory($temp);
    }
})();
