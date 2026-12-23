<?php

namespace App\Http\Controllers\Shop;

use App\Enums\StoreSection;
use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SectionController extends Controller
{
    /**
     * Blanquería o Bazar: los productos de sus categorías, con los mismos filtros que el catálogo.
     */
    public function __invoke(Request $request, StoreSection $section): View
    {
        // ?categoria= de la otra sección (o que no existe) se ignora: muestra la sección completa.
        $category = $request->filled('categoria')
            ? Category::query()->where('is_active', true)->where('section', $section)->firstWhere('slug', $request->query('categoria'))
            : null;

        return view('shop.products.index', [
            'title' => $category?->name ?? $section->label(),
            'eyebrow' => $category ? $section->label() : 'Sección',
            ...ProductController::listing($request, $category, $section),
        ]);
    }
}
