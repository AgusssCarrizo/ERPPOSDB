<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Devolución de una deuda del negocio: suelta, o como parte de un reparto (distribution_id).
 */
#[Fillable(['debt_id', 'distribution_id', 'date', 'amount', 'method', 'note'])]
class DebtPayment extends Model
{
    protected function casts(): array
    {
        return ['date' => 'date', 'amount' => 'decimal:2', 'method' => PaymentMethod::class];
    }

    public function debt(): BelongsTo
    {
        return $this->belongsTo(Debt::class);
    }

    public function distribution(): BelongsTo
    {
        return $this->belongsTo(Distribution::class);
    }
}
