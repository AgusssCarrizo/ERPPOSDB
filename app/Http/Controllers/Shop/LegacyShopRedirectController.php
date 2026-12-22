<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LegacyShopRedirectController extends Controller
{
    /**
     * Links viejos de la tienda (/tienda/... o la dirección de Render) a la misma página
     * en su dirección actual, con sus filtros (?categoria=...).
     */
    public function __invoke(Request $request, string $path = ''): RedirectResponse
    {
        $query = $request->getQueryString();

        // La portada ya trae el dominio de la tienda, si está configurado (SHOP_DOMAIN).
        return redirect(rtrim(route('shop.home'), '/').'/'.ltrim($path, '/').($query ? '?'.$query : ''), 301);
    }
}
