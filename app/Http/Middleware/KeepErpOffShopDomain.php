<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * En el dominio de la tienda (SHOP_DOMAIN) solo existe la tienda: el ERP, el POS, el ingreso
 * y la API responden 404 ahí y se usan desde la dirección de Render.
 */
class KeepErpOffShopDomain
{
    public function handle(Request $request, Closure $next): Response
    {
        $shopDomain = config('app.shop_domain');

        abort_if($shopDomain && $request->getHost() === $shopDomain && ! $request->routeIs('shop.*'), 404);

        return $next($request);
    }
}
