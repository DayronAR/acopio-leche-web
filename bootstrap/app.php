<?php

use App\Http\Middleware\AgregarGeneracionDatos;
use App\Http\Middleware\AsegurarRol;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'rol' => AsegurarRol::class,
        ]);

        // Hostinger termina HTTPS en un proxy delante de PHP: sin esto, Request::isSecure()
        // y las URLs generadas (route(), Vite) salen en http:// aunque el visitante use https.
        // '*' porque no se conocen las IPs fijas del proxy del hosting compartido.
        $middleware->trustProxies(at: '*');

        $middleware->api(append: [AgregarGeneracionDatos::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
