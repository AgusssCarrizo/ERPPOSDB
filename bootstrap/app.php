<?php

use App\Http\Middleware\KeepErpOffShopDomain;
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
        // En Render el https lo atiende su proxy: confiar en él para que las URLs salgan con https.
        $middleware->trustProxies(at: '*');

        // Primero de todo (antes del login): en el dominio de la tienda no existe el ERP.
        $middleware->web(prepend: KeepErpOffShopDomain::class);
        $middleware->api(prepend: KeepErpOffShopDomain::class);

        // Si ya ingresó y vuelve a /ingresar, va directo al ERP.
        $middleware->redirectUsersTo(fn () => route('erp.products.index'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
