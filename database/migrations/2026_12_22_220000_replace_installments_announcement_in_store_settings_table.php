<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * La barra de anuncios prometía "3 cuotas sin interés", que la tienda no ofrece. El texto ya está
     * guardado en la base, así que no alcanza con cambiar el valor inicial. Si se editó a mano, no se toca.
     */
    public function up(): void
    {
        DB::table('store_settings')
            ->where('announcement', 'Envíos a todo el país • 3 cuotas sin interés en productos seleccionados')
            ->update(['announcement' => 'Envíos a todo el país por Correo Argentino • Gratis en compras desde $150.000']);
    }

    /**
     * Reverse the migrations.
     *
     * No vuelve atrás: el texto anterior anunciaba algo que no se ofrece.
     */
    public function down(): void
    {
        //
    }
};
