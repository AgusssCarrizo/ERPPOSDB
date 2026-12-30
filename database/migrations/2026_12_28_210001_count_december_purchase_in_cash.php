<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * La compra C-000002 se pagó por transferencia con plata del negocio, pero cuando se cargó
 * la Caja solo restaba el efectivo. Se marca ese pago para que cuente en diciembre.
 */
return new class extends Migration
{
    public function up(): void
    {
        $supplierId = DB::table('purchases')->where('id', 2)->value('supplier_id');

        // En una base nueva (tests, base de ejemplo) esa compra no existe.
        if ($supplierId === null) {
            return;
        }

        DB::table('supplier_payments')
            ->where('supplier_id', $supplierId)
            ->where('method', 'transfer')
            ->whereDate('date', '>=', '2026-12-01')
            ->whereDate('date', '<=', '2026-12-31')
            ->update(['from_register' => true]);
    }

    public function down(): void
    {
        // Es una corrección de datos, no de estructura.
    }
};
