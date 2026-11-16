<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Pedido de la tienda online: el cliente arma el carrito y lo manda por WhatsApp.
     * No descuenta stock solo: eso se hace a mano desde el ERP al confirmarlo.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('token', 26)->unique();            // para la página pública del pedido (no se adivina como el id)
            $table->string('status', 20)->default('pending'); // App\Enums\OrderStatus
            $table->string('customer_name');
            $table->string('customer_phone', 40);
            $table->text('notes')->nullable();                // aclaraciones del cliente (envío, retiro, regalo…)
            $table->decimal('total', 14, 2);                  // precios finales con IVA
            $table->timestamp('confirmed_at')->nullable();    // cuándo se descontó el stock
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
