<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Visitas que tocaron un botón de WhatsApp para consultar: antes no quedaba registro de esas personas.
     */
    public function up(): void
    {
        Schema::table('store_visits', function (Blueprint $table) {
            $table->boolean('asked_on_whatsapp')->default(false);
        });

        // Por qué producto consultaron. Una fila por visita y producto: tocar dos veces el botón no suma dos.
        Schema::create('product_inquiries', function (Blueprint $table) {
            $table->id();
            $table->date('date')->index();
            $table->foreignId('store_visit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['store_visit_id', 'product_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_inquiries');

        Schema::table('store_visits', function (Blueprint $table) {
            $table->dropColumn('asked_on_whatsapp');
        });
    }
};
