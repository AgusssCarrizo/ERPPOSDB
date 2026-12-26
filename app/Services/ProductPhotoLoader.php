<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Carga las fotos y la descripción de un producto desde database/data/. Lo usan las migraciones
 * de contenido: en Render no hay consola, así que corren solas al publicar.
 */
class ProductPhotoLoader
{
    /**
     * No hace nada si el producto no existe (otra base, los tests) o ya tiene fotos en la ficha,
     * y no pisa la descripción ni la portada cargadas a mano.
     *
     * @param  string  $folder  carpeta de database/data; también es el comienzo del nombre de cada archivo
     * @param  list<string>  $photos  archivos sin extensión, en orden; el primero es la portada
     */
    public function load(string $sku, string $folder, array $photos, string $description): void
    {
        $product = Product::firstWhere('sku', $sku);

        if ($product === null || $product->photos()->exists()) {
            return;
        }

        $cover = array_shift($photos);

        // La ficha ya muestra la portada primero. Si había otra, esta se suma como una foto más.
        if ($product->image_path) {
            array_unshift($photos, $cover);
        } else {
            $product->image_path = $this->upload($folder, $cover);
        }

        foreach ($photos as $position => $photo) {
            $product->photos()->create(['path' => $this->upload($folder, $photo), 'position' => $position]);
        }

        $product->description = $product->description ?: $description;
        $product->save();
    }

    /**
     * Si la subida falla se corta: la migración no queda como hecha y se reintenta en el próximo arranque.
     */
    private function upload(string $folder, string $photo): string
    {
        $path = "products/{$folder}-{$photo}.jpg";
        $contents = file_get_contents(database_path("data/{$folder}/{$photo}.jpg"));

        if ($contents === false || ! Storage::disk('public')->put($path, $contents)) {
            throw new RuntimeException("No se pudo subir la foto {$path}.");
        }

        return $path;
    }
}
