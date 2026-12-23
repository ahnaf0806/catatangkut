<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use App\Http\Middleware\IsAdmin;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
        ->withMiddleware(function (Middleware $middleware) {
          $middleware->alias([
        'isAdmin' => IsAdmin::class,
    ]);
    })
    ->withMiddleware(function (Middleware $middleware) {
    $middleware->trustProxies(at: '*');

    // middleware lain yang sudah ada biarkan saja
})
    ->withExceptions(function (Exceptions $exceptions): void {
        // $exceptions->shouldRenderJsonWhen(
        //     fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        // );
        $exceptions->report(function (\Throwable $e) {
        error_log('PENYEBAB: ' . get_class($e) . ' | ' . substr($e->getMessage(), 0, 500));
    });
    })->create();
