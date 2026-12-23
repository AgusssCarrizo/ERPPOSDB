<?php

use App\Models\StoreSetting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Textos de la página "Envíos y cambios", editables desde ERP → Tienda online.
     */
    public function up(): void
    {
        Schema::table('store_settings', function (Blueprint $table) {
            $table->text('shipping_policy')->nullable();
            $table->text('returns_policy')->nullable();
        });

        // La fila de configuración ya existe: arranca con los textos iniciales.
        DB::table('store_settings')->update([
            'shipping_policy' => StoreSetting::DEFAULTS['shipping_policy'],
            'returns_policy' => StoreSetting::DEFAULTS['returns_policy'],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('store_settings', fn (Blueprint $table) => $table->dropColumn(['shipping_policy', 'returns_policy']));
    }
};
