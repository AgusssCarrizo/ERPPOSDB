<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Suma la Cortina Blackout City a Novedades: se había cargado antes de que existiera la sección,
 * pero llegó con los productos nuevos. En otra base (tests, ejemplo) no existe y no cambia nada.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('products')
            ->where('slug', 'cortina-blackout-city')
            ->where('is_published', true)
            ->update(['published_at' => now()]);
    }

    public function down(): void
    {
        // Es contenido, no estructura.
    }
};
