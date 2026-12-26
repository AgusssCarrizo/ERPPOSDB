<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductPhoto;
use App\Services\ImageStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Fotos de la ficha de la tienda, de un color o generales (ficha del ERP → "Colores y fotos").
 */
class ProductPhotoController extends Controller
{
    public function store(Request $request, Product $product, ImageStorage $images): RedirectResponse
    {
        $data = $request->validateWithBag('photos', [
            'product_color_id' => ['nullable', Rule::exists('product_colors', 'id')->where('product_id', $product->id)],
            'photos' => ['required', 'array', 'max:5'],
            'photos.*' => ['image', 'max:5120'],
        ], [
            'photos.required' => 'Elegí al menos una foto.',
            'photos.max' => 'Subí hasta 5 fotos por vez.',
            'photos.*.image' => 'El archivo debe ser una imagen.',
            'photos.*.max' => 'Cada foto puede pesar hasta 5 MB.',
            'photos.*.uploaded' => 'Cada foto puede pesar hasta 5 MB.',
            'product_color_id.exists' => 'Ese color ya no existe.',
        ]);

        $color = $product->colors()->find($data['product_color_id'] ?? null);
        $position = $product->photos()->where('product_color_id', $color?->id)->max('position') ?? -1;

        foreach ($data['photos'] as $file) {
            // El archivo lleva el nombre del producto y del color, no el que traía del celular.
            $path = $images->store($file, 'products', 'photos', Str::slug("{$product->slug} {$color?->name}"));
            $product->photos()->create(['product_color_id' => $color?->id, 'path' => $path, 'position' => ++$position]);
        }

        return to_route('erp.products.show', $product)->with('success', 'Fotos guardadas.');
    }

    public function destroy(Product $product, ProductPhoto $photo, ImageStorage $images): RedirectResponse
    {
        $photo->delete();
        $images->delete($photo->path);

        return to_route('erp.products.show', $product)->with('success', 'Foto eliminada.');
    }
}
