<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Deudas del negocio y reparto de ganancias: primero se devuelven las deudas y el resto va en partes iguales.
     */
    public function up(): void
    {
        Schema::create('partners', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->timestamps();
        });

        // Los nombres se cambian desde la pantalla de Deudas y reparto.
        DB::table('partners')->insert([
            ['name' => 'Socio 1', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Socio 2', 'created_at' => now(), 'updated_at' => now()],
        ]);

        Schema::create('debts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->foreignId('partner_id')->nullable()->constrained()->restrictOnDelete();   // si la plata la puso un socio
            $table->date('date');
            $table->decimal('amount', 14, 2);
            $table->string('note')->nullable();
            $table->timestamps();
        });

        Schema::create('distributions', function (Blueprint $table) {
            $table->id();
            $table->date('date')->index();
            $table->decimal('amount', 14, 2);   // ganancia repartida: devolución de deudas + parte de cada socio
            $table->string('method', 20);       // App\Enums\PaymentMethod
            $table->string('note')->nullable();
            $table->timestamps();
        });

        Schema::create('distribution_shares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('distribution_id')->constrained()->cascadeOnDelete();
            $table->foreignId('partner_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 14, 2);
        });

        Schema::create('debt_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('debt_id')->constrained()->restrictOnDelete();
            $table->foreignId('distribution_id')->nullable()->constrained()->cascadeOnDelete();   // null = pago suelto
            $table->date('date')->index();
            $table->decimal('amount', 14, 2);
            $table->string('method', 20);       // App\Enums\PaymentMethod
            $table->string('note')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('debt_payments');
        Schema::dropIfExists('distribution_shares');
        Schema::dropIfExists('distributions');
        Schema::dropIfExists('debts');
        Schema::dropIfExists('partners');
    }
};
