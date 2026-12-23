<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Contador de visitas de la tienda. No se guarda nada que identifique a la persona (ni IP ni navegador).
     */
    public function up(): void
    {
        Schema::create('store_visits', function (Blueprint $table) {
            $table->id();
            $table->date('date')->index();
            $table->string('source', 20);                       // App\Enums\VisitSource
            $table->unsignedInteger('pages')->default(1);       // páginas que miró en la visita
            $table->boolean('added_to_cart')->default(false);
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        // Cuántas veces se abrió la ficha de cada producto, por día.
        Schema::create('product_views', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('views')->default(0);
            $table->timestamps();

            $table->unique(['date', 'product_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_views');
        Schema::dropIfExists('store_visits');
    }
};
