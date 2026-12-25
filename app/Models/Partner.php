<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/**
 * Socio del negocio. Todos tienen la misma parte, sin importar quién puso plata de más: eso va como deuda.
 */
#[Fillable(['name'])]
class Partner extends Model
{
    public function shares(): HasMany
    {
        return $this->hasMany(DistributionShare::class);
    }

    /**
     * Lo que el negocio ya le devolvió de la plata que puso.
     */
    public function repayments(): HasManyThrough
    {
        return $this->hasManyThrough(DebtPayment::class, Debt::class);
    }
}
