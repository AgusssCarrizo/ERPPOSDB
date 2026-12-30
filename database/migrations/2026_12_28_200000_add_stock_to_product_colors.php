<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Stock por color. products.stock sigue siendo el total: lo que no está en ningún color queda
     * "sin repartir" (como todo lo que ya había) hasta que se cuente desde la ficha del producto.
     * En el historial va el nombre del color y no su id, para que no se pierda si el color se elimina.
     */
    public function up(): void
    {
        Schema::table('product_colors', fn (Blueprint $table) => $table->unsignedInteger('stock')->default(0));

        foreach (['stock_movements', 'sale_items', 'purchase_items'] as $history) {
            Schema::table($history, fn (Blueprint $table) => $table->string('color_name', 40)->nullable());
        }

        // El pedido web sí necesita el color: el stock se descuenta recién al confirmarlo.
        Schema::table('order_items', fn (Blueprint $table) => $table->foreignId('product_color_id')->nullable()->constrained()->nullOnDelete());

        // Los pedidos que ya estaban tienen el color solo en el nombre: "Sábana King (Camel)".
        foreach (DB::table('product_colors')->get(['id', 'product_id', 'name']) as $color) {
            $items = DB::table('order_items')->where('product_id', $color->product_id)->get(['id', 'product_name'])
                ->filter(fn (object $item) => str_ends_with($item->product_name, " ({$color->name})"));

            DB::table('order_items')->whereIn('id', $items->pluck('id'))->update(['product_color_id' => $color->id]);
        }
    }

    public function down(): void
    {
        Schema::table('order_items', fn (Blueprint $table) => $table->dropConstrainedForeignId('product_color_id'));

        foreach (['stock_movements', 'sale_items', 'purchase_items'] as $history) {
            Schema::table($history, fn (Blueprint $table) => $table->dropColumn('color_name'));
        }

        Schema::table('product_colors', fn (Blueprint $table) => $table->dropColumn('stock'));
    }
};
