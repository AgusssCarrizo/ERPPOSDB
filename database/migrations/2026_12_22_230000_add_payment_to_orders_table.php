<?php

use App\Enums\OrderStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Cobro del pedido web: con esto entra a la Caja como una venta más.
     * IVA y costo se copian al confirmar (igual que en sale_items) para calcular la ganancia.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('payment_method', 20)->nullable();   // App\Enums\OrderPaymentMethod
            $table->date('paid_on')->nullable()->index();       // sin fecha = todavía no se cobró
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->decimal('tax_rate', 5, 2)->nullable();
            $table->decimal('unit_cost', 12, 2)->nullable();
        });

        // Los pedidos que ya estaban confirmados toman el costo de hoy: el del momento no quedó guardado.
        DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->whereIn('orders.status', [OrderStatus::Confirmed->value, OrderStatus::Delivered->value])
            ->select('order_items.id', 'products.tax_rate', 'products.cost_price')
            ->get()
            ->each(fn (object $item) => DB::table('order_items')
                ->where('id', $item->id)
                ->update(['tax_rate' => $item->tax_rate, 'unit_cost' => $item->cost_price]));
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn(['tax_rate', 'unit_cost']));

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['paid_on']);
            $table->dropColumn(['payment_method', 'paid_on']);
        });
    }
};
