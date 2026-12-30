<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NewArrivalController extends Controller
{
    /**
     * Novedades: lo último que se publicó, con los mismos filtros que el catálogo.
     */
    public function __invoke(Request $request): View
    {
        $category = $request->filled('categoria')
            ? Category::query()->where('is_active', true)->firstWhere('slug', $request->query('categoria'))
            : null;

        return view('shop.products.index', [
            'title' => $category?->name ?? 'Novedades',
            'eyebrow' => $category ? 'Novedades' : 'Recién llegados',
            ...ProductController::listing($request, $category, newArrivals: true),
        ]);
    }
}
