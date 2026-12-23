<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    /**
     * Productos disponibles de una categoría activa, con los mismos filtros que el catálogo.
     */
    public function __invoke(Request $request, Category $category): View
    {
        abort_unless($category->is_active, 404);

        return view('shop.products.index', [
            'title' => $category->name,
            'eyebrow' => $category->section?->label() ?? 'Categoría',
            ...ProductController::listing($request, $category, $category->section),
        ]);
    }
}
