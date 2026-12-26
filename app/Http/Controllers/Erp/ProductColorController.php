<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductColor;
use App\Services\ImageStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Colores de un producto (ficha del ERP → "Colores y fotos").
 */
class ProductColorController extends Controller
{
    public function store(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validateWithBag('colors', [
            'name' => ['required', 'string', 'max:40', Rule::unique('product_colors')->where('product_id', $product->id)],
            'hex' => ['required', 'hex_color', 'size:7'],
        ], [
            'name.required' => 'Poné el nombre del color.',
            'name.max' => 'El nombre del color es demasiado largo.',
            'name.unique' => 'Este producto ya tiene ese color.',
            'hex.*' => 'Elegí el color del botón.',
        ]);

        $product->colors()->create([...$data, 'position' => ($product->colors()->max('position') ?? -1) + 1]);

        return to_route('erp.products.show', $product)->with('success', "Color {$data['name']} agregado. Ahora subile sus fotos.");
    }

    public function destroy(Product $product, ProductColor $color, ImageStorage $images): RedirectResponse
    {
        $paths = $color->photos->pluck('path');
        $color->delete(); // las fotos se van con el color (cascada)
        $paths->each(fn (string $path) => $images->delete($path));

        return to_route('erp.products.show', $product)->with('success', "Color {$color->name} eliminado.");
    }
}
