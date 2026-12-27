<?php
use App\Support\CrmMonitor;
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
        echo "CPLE monitoring checks passed\n";
    } finally {
        $app->useStoragePath($original);
        (new Illuminate\Filesystem\Filesystem())->deleteDirectory($temp);
    }
})();
