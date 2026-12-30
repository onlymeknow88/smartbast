<?php

use App\Http\Middleware\JwtMiddleware;
use App\Http\Middleware\CheckPermission;
use Illuminate\Foundation\Application;
use App\Http\Middleware\JwtTokenMiddlware;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [
            \App\Http\Middleware\HandleInertiaRequests::class,
            \Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->alias([
            'jwt.auth'   => JwtMiddleware::class,
            'jwt'        => JwtTokenMiddlware::class,
            'permission' => CheckPermission::class,
        ]);

        //
    })
    ->withSchedule(function (Schedule $schedule) {
        // Define your scheduled tasks here

        // Jaga token Office365 (login/id terbaru) tetap hidup — refresh_token
        // Microsoft kedaluwarsa ±90 hari tanpa pemakaian; refresh harian mencegahnya.
        $schedule->command('app:refresh-token365')->daily();
        $schedule->command('users:deactivate-expired')->daily();
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
