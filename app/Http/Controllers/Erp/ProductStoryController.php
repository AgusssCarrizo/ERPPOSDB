<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\ProductStoryImage;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ProductStoryController extends Controller
{
    /**
     * Historia de Instagram del producto (PNG 1080x1920).
     * Con ?foto= se elige la foto (ver Product::storyPhotos()); sin eso va la portada o, si no tiene, la primera.
     * Con ?descargar=1 el navegador la descarga en vez de mostrarla.
     */
    public function __invoke(Request $request, Product $product, ProductStoryImage $story): Response
    {
        $photos = $product->storyPhotos();

        // Una foto que ya no existe da 404: mejor eso que descargar la historia con otra foto sin avisar.
        abort_if($request->filled('foto') && ! $photos->has($request->query('foto')), 404);

        $photo = $photos->get($request->query('foto')) ?? $photos->first();
        $disposition = $request->boolean('descargar') ? 'attachment' : 'inline';

        return response($story->render($product, $photo['path'] ?? null), 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => "{$disposition}; filename=\"historia-{$product->slug}.png\"",
            'Cache-Control' => 'no-store',
        ]);
    }
}
