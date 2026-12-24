<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Pagos, deudas y devoluciones cargados en la cuenta corriente de un cliente.
     */
    public function up(): void
    {
        Schema::create('customer_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('backorder_id')->nullable()->constrained()->nullOnDelete();   // si es la seña de un encargo
            $table->string('type', 20);                 // App\Enums\CustomerMovementType
            $table->date('date');
            $table->decimal('amount', 14, 2);           // siempre positivo: el tipo dice si suma o resta
            $table->string('method', 20)->nullable();   // App\Enums\PaymentMethod (una deuda no tiene)
            $table->string('note')->nullable();
            $table->timestamps();

            $table->index(['customer_id', 'date']);
            $table->index(['type', 'date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_movements');
    }
};
