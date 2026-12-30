<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Desde cuándo está cada producto en la tienda: de acá sale "Novedades".
 *
 * La fecha del archivo es anterior a la real a propósito: la migración que crea las sábanas Cacharel
 * ya publica un producto, y en una base sin actualizar la columna tiene que existir antes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->timestamp('published_at')->nullable()->index()->after('is_published');
        });

        // De los que ya estaban publicados no se sabe el día: se toma el de carga, que es lo más cercano.
        DB::table('products')->where('is_published', true)->update(['published_at' => DB::raw('created_at')]);
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['published_at']);
            $table->dropColumn('published_at');
        });
    }
};
