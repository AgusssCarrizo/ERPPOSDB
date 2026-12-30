<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\Inventory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Conteo de cuántas unidades hay de cada color (ficha del ERP → "Stock por color").
 */
class ProductColorStockController extends Controller
{
    public function __invoke(Request $request, Product $product, Inventory $inventory): RedirectResponse
    {
        $rules = $product->colors->mapWithKeys(fn ($color) => ["stock.{$color->id}" => ['required', 'integer', 'min:0', 'max:1000000']]);

        $data = $request->validateWithBag('colorStock', ['stock' => ['required', 'array'], ...$rules], [
            '*' => 'Poné cuántas hay de cada color (0 si no queda).',
        ]);

        $inventory->countColors($product, array_map(intval(...), $data['stock']));

        return to_route('erp.products.show', $product)->with('success', "Stock por color guardado: hay {$product->stock} en total.");
    }
}
