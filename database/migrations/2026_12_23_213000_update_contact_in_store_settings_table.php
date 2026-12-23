<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * La tienda pasa a tener su propio WhatsApp e Instagram. Los de Deco Bazar ya están guardados en la
     * base, así que no alcanza con cambiar el valor inicial. Si se editaron a mano, no se tocan.
     */
    public function up(): void
    {
        DB::table('store_settings')
            ->where('whatsapp', '+54 9 3388 458046')
            ->update(['whatsapp' => '+54 9 2302 582846']);

        DB::table('store_settings')
            ->where('instagram', 'decobazar.db')
            ->update(['instagram' => 'tiendaselah_']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('store_settings')
            ->where('whatsapp', '+54 9 2302 582846')
            ->update(['whatsapp' => '+54 9 3388 458046']);

        DB::table('store_settings')
            ->where('instagram', 'tiendaselah_')
            ->update(['instagram' => 'decobazar.db']);
    }
};
