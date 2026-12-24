<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('origin', 20);                   // App\Enums\CustomerOrigin: redes o local
            $table->string('instagram', 30)->nullable();    // sin la @
            $table->string('phone', 50)->nullable();
            $table->string('email')->nullable();
            $table->string('document', 20)->nullable();     // DNI o CUIT
            $table->string('address')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
