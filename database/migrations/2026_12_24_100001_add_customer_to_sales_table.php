<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Una venta puede ser de un cliente y quedar (toda o en parte) en su cuenta corriente.
     * total = suma de los pagos + on_account.
     */
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->index()->constrained()->restrictOnDelete();
            $table->decimal('on_account', 14, 2)->default(0);   // lo que no se pagó en el momento
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropConstrainedForeignId('customer_id');
            $table->dropColumn('on_account');
        });
    }
};
