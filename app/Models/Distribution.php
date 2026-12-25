<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Reparto de ganancias: primero devuelve deudas (debtPayments) y el resto va en partes iguales (shares).
 * No se edita: si está mal, se elimina y se carga de nuevo. Lo crea App\Services\ProfitSharing.
 */
#[Fillable(['date', 'amount', 'method', 'note'])]
class Distribution extends Model
{
    protected function casts(): array
    {
        return ['date' => 'date', 'amount' => 'decimal:2', 'method' => PaymentMethod::class];
    }

    public function shares(): HasMany
    {
        return $this->hasMany(DistributionShare::class);
    }

    public function debtPayments(): HasMany
    {
        return $this->hasMany(DebtPayment::class);
    }
}
