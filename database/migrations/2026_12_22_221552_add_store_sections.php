<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Categorías que ya existían y son de blanquería. Las demás quedan en Bazar.
     * "bano" va acá porque casi todo lo que tiene son toallas y toallones.
     */
    private const LINENS = [
        'abrigo-y-cama', 'alfombras', 'almohadas', 'bano', 'cocina-y-mesa',
        'cortinas', 'fundas', 'ropa-de-cama', 'varios',
    ];

    /**
     * La tienda se divide en Blanquería y Bazar (ver App\Enums\StoreSection).
     */
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            // null = en ninguna de las dos: se ve igual en "Todos los productos".
            $table->string('section')->nullable()->default('bazar')->index();
        });

        // lower(): en producción hay direcciones con mayúsculas ("Bano").
        DB::table('categories')->whereIn(DB::raw('lower(slug)'), self::LINENS)->update(['section' => 'blanqueria']);
        DB::table('categories')->where('slug', 'indumentaria-y-calzado')->update(['section' => null]);

        // Fotos de los dos accesos de la portada (vacías = la foto de una categoría de la sección)
        Schema::table('store_settings', function (Blueprint $table) {
            $table->string('blanqueria_image_path')->nullable();
            $table->string('bazar_image_path')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropIndex(['section']);
            $table->dropColumn('section');
        });

        Schema::table('store_settings', function (Blueprint $table) {
            $table->dropColumn(['blanqueria_image_path', 'bazar_image_path']);
        });
    }
};
