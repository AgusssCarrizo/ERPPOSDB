<?php

namespace App\Services;

use App\Enums\BackorderStatus;
use App\Enums\CustomerMovementType;
use App\Enums\PaymentMethod;
use App\Models\Backorder;
use App\Models\Sale;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Encargos de clientes: productos que esperan y todavía no están en stock.
 *
 * Un encargo NO toca el stock ni genera deuda. Eso pasa cuando se vende por el POS al entregarlo.
 */
class Backordering
{
    /**
     * Anota el encargo. La seña, si dejó, entra como pago: queda a favor en su cuenta corriente.
     *
     * @param  array{customer_id: int, product_id?: ?int, description?: ?string, quantity: int, notes?: ?string}  $data
     * @param  array{amount: float|string, method: PaymentMethod}|null  $deposit
     */
    public function place(array $data, ?array $deposit = null): Backorder
    {
        return DB::transaction(function () use ($data, $deposit) {
            $backorder = Backorder::create($data);

            if ($deposit && (float) $deposit['amount'] > 0) {
                $backorder->deposits()->create([
                    'customer_id' => $backorder->customer_id,
                    'type' => CustomerMovementType::Payment,
                    'date' => today(),
                    'amount' => $deposit['amount'],
                    'method' => $deposit['method'],
                    'note' => mb_substr("Seña: {$backorder->product_name}", 0, 255),
                ]);
            }

            return $backorder;
        });
    }

    /**
     * Esperando → Entregado. Con $sale si se entregó vendiéndolo por el POS.
     */
    public function deliver(Backorder $backorder, ?Sale $sale = null): void
    {
        $this->close($backorder, BackorderStatus::Delivered, $sale);
    }

    /**
     * Esperando → Cancelado. La seña sigue a favor del cliente hasta que la use o se le devuelva.
     */
    public function cancel(Backorder $backorder): void
    {
        $this->close($backorder, BackorderStatus::Cancelled);
    }

    private function close(Backorder $backorder, BackorderStatus $status, ?Sale $sale = null): void
    {
        if ($backorder->status !== BackorderStatus::Waiting) {
            throw ValidationException::withMessages(['status' => 'Ese encargo ya estaba cerrado.']);
        }

        $backorder->update(['status' => $status, 'sale_id' => $sale?->id, 'closed_at' => now()]);
    }
}
