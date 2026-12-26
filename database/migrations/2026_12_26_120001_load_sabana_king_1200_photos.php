<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Carga por única vez las fotos, los colores y la descripción de "Sábana King 1200 hilos".
 * Va como migración porque en Render no hay consola: corre sola al publicar.
 * Si el producto no existe (otra base, los tests) o ya tiene colores, no hace nada.
 */
return new class extends Migration
{
    private const SLUG = 'sabana-king-1200-hilos';

    private const COLORS = [
        ['name' => 'Camel', 'hex' => '#C49E74', 'file' => 'camel'],
        ['name' => 'Gris oscuro', 'hex' => '#4B4B4F', 'file' => 'gris-oscuro'],
        ['name' => 'Blanco', 'hex' => '#FFFFFF', 'file' => 'blanco'],
    ];

    private const DESCRIPTION = <<<'TEXT'
        Juego de sábanas King City Blanco de 1200 hilos, con terminación piel de durazno: liso y suave al tacto.

        El juego trae 4 piezas:
        • 1 sábana de 260 x 280 cm
        • 1 sábana ajustable de 200 x 200 cm, con 40 cm de alto
        • 2 fundas de almohada de 50 x 100 cm

        Composición: 100% poliéster.
        Colores: camel, gris oscuro y blanco.

        Las fotos de la cama son ilustrativas: el juego incluye 2 fundas. No incluye almohadas, manta ni acolchado.
        TEXT;

    public function up(): void
    {
        $product = DB::table('products')->where('slug', self::SLUG)->whereNull('deleted_at')->first();

        if ($product === null || DB::table('product_colors')->where('product_id', $product->id)->exists()) {
            return;
        }

        foreach (self::COLORS as $position => $color) {
            $colorId = DB::table('product_colors')->insertGetId([
                'product_id' => $product->id,
                'name' => $color['name'],
                'hex' => $color['hex'],
                'position' => $position,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->addPhoto($product->id, $colorId, "{$color['file']}-paquete", 0);
            $this->addPhoto($product->id, $colorId, "{$color['file']}-cama", 1);
        }

        $this->addPhoto($product->id, null, 'tres-colores', 0);

        // No pisa lo que ya se haya cargado a mano. La portada es una copia aparte:
        // al cambiarla desde el ERP se borra el archivo anterior.
        DB::table('products')->where('id', $product->id)->update([
            'description' => filled($product->description) ? $product->description : self::DESCRIPTION,
            'image_path' => $product->image_path ?: $this->upload('camel-paquete', 'portada'),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // Es contenido, no estructura: se cambia o se borra desde el ERP.
    }

    private function addPhoto(int $productId, ?int $colorId, string $file, int $position): void
    {
        DB::table('product_photos')->insert([
            'product_id' => $productId,
            'product_color_id' => $colorId,
            'path' => $this->upload($file, $file),
            'position' => $position,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Si la subida falla se corta la migración: no se publica nada a medias y se reintenta en el próximo arranque.
     */
    private function upload(string $file, string $name): string
    {
        $path = 'products/'.self::SLUG."-{$name}.jpg";
        $contents = file_get_contents(database_path('data/'.self::SLUG."/{$file}.jpg"));

        if ($contents === false || ! Storage::disk('public')->put($path, $contents)) {
            throw new RuntimeException("No se pudo subir la foto {$path}.");
        }

        return $path;
    }
};
