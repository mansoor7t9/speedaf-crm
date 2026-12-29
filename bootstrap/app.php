<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->prepend(\App\Http\Middleware\MeasureCrm::class);
        $middleware->alias([
            'admin'       => \App\Http\Middleware\AdminMiddleware::class,
            'active.user' => \App\Http\Middleware\ActiveUserMiddleware::class,
            'can.role'    => \App\Http\Middleware\RequireRole::class,
            'safe.throttle' => \App\Http\Middleware\SafeThrottle::class,
        ]);
        $middleware->web(append: [
            \App\Http\Middleware\RestrictOfficeBoy::class,
            \App\Http\Middleware\RestrictCSDept::class,
        ]);
        $middleware->validateCsrfTokens(except: [
            'api/attendance/punch', 'whatsapp-webhook', 'api/web-quotes', 'api/web-quotes/check',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
