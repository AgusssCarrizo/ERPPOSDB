<?php

use App\Models\Category;
use App\Models\Product;
use App\Services\ProductPhotoLoader;
use Illuminate\Database\Migrations\Migration;

/**
 * Crea "Sábanas Cacharel Hotel 200 hilos floreadas" con sus fotos y lo publica en la tienda.
 * El costo queda en 0 a propósito: el repo es público, así que se carga desde el ERP.
 */
return new class extends Migration
{
    private const NAME = 'Sábanas Cacharel Hotel 200 hilos floreadas';

    private const DESCRIPTION = <<<'TEXT'
        Juego de sábanas Cacharel, colección Hotel, en percal americano de 200 hilos. Estampado de flores silvestres sobre fondo crudo, con vista lisa en rosa.

        Composición: 100% algodón.

        La foto de la cama es ilustrativa: no incluye almohadas, manta ni acolchado.
        TEXT;

    public function up(): void
    {
        $category = Category::firstWhere('slug', 'ropa-de-cama');

        // Sin esa categoría no es la base del negocio (tests, base de ejemplo).
        if ($category === null || Product::withTrashed()->where('name', self::NAME)->exists()) {
            return;
        }

        $product = Product::create([
            'name' => self::NAME,
            'sku' => $this->freeSku(),
            'category_id' => $category->id,
            'unit' => 'unidad',
            'cost_price' => 0,
            'sale_price' => 76033.06,   // $92.000 final con IVA
            'tax_rate' => 21,
            'stock' => 1,
            'min_stock' => 0,
            'is_active' => true,
            'is_published' => true,
        ]);

        app(ProductPhotoLoader::class)->load($product->sku, 'sabanas-cacharel-hotel', ['paquete', 'cama', 'local'], self::DESCRIPTION);
    }

    public function down(): void
    {
        // Es contenido, no estructura: se cambia o se borra desde el ERP.
    }

    /**
     * Primer código DB-00001, DB-00002… libre, como al importar productos.
     */
    private function freeSku(): string
    {
        $used = Product::withTrashed()->pluck('sku')->flip();

        for ($number = 1; $used->has($sku = sprintf('DB-%05d', $number)); $number++);

        return $sku;
    }
};
