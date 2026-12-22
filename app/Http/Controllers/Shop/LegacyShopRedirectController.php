<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LegacyShopRedirectController extends Controller
{
    /**
     * Links viejos de la tienda (/tienda/...) a la misma página en la raíz, con sus filtros (?categoria=...).
     */
    public function __invoke(Request $request, string $path = ''): RedirectResponse
    {
        $query = $request->getQueryString();

        // ltrim: "/tienda//otro.com" quedaría "//otro.com", que el navegador toma como otro sitio.
        return redirect('/'.ltrim($path, '/\\').($query ? '?'.$query : ''), 301);
    }
}
