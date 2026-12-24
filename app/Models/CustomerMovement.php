<?php

namespace App\Models;

use App\Enums\CustomerMovementType;
use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pago, deuda o devolución en la cuenta corriente de un cliente. No se edita: se corrige con otro movimiento.
 */
#[Fillable(['customer_id', 'backorder_id', 'type', 'date', 'amount', 'method', 'note'])]
class CustomerMovement extends Model
{
    protected function casts(): array
    {
        return [
            'type' => CustomerMovementType::class,
            'date' => 'date',
            'amount' => 'decimal:2',
            'method' => PaymentMethod::class,
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function backorder(): BelongsTo
    {
        return $this->belongsTo(Backorder::class);
    }
}
