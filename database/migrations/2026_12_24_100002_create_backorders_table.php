<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Encargo: un cliente espera un producto que todavía no tenemos en stock.
     */
    public function up(): void
    {
        Schema::create('backorders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            // Sin producto = todavía no está cargado en el sistema: se describe a mano.
            $table->foreignId('product_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('description')->nullable();
            $table->unsignedInteger('quantity');
            $table->string('status', 20)->default('waiting');   // App\Enums\BackorderStatus
            $table->string('notes')->nullable();
            $table->foreignId('sale_id')->nullable()->constrained()->nullOnDelete();   // la venta con la que se entregó
            $table->timestamp('closed_at')->nullable();         // cuándo se entregó o canceló
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index('customer_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('backorders');
    }
};
