<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Gastos del negocio (alquiler, luz, bolsas...). La mercadería NO va acá: entra por Compras.
     */
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->string('category', 30);      // App\Enums\ExpenseCategory
            $table->string('description');
            $table->decimal('amount', 14, 2);
            $table->string('method', 20);        // App\Enums\PaymentMethod
            $table->timestamps();

            $table->index('date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
