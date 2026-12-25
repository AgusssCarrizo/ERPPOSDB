<?php

namespace App\Models;

use Database\Factories\DebtFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Plata que debe el negocio (ej.: la que un socio puso de su bolsillo). Se devuelve antes de repartir ganancias.
 * La deuda con proveedores no va acá: sale sola de las Compras.
 */
#[Fillable(['name', 'partner_id', 'date', 'amount', 'note'])]
class Debt extends Model
{
    /** @use HasFactory<DebtFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['date' => 'date', 'amount' => 'decimal:2'];
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(DebtPayment::class);
    }

    /**
     * Lo ya devuelto. En los listados conviene traerlo con withSum('payments', 'amount').
     */
    protected function paid(): Attribute
    {
        return Attribute::get(fn () => round((float) (array_key_exists('payments_sum_amount', $this->attributes)
            ? $this->attributes['payments_sum_amount']
            : $this->payments()->sum('amount')), 2));
    }

    /**
     * Lo que falta devolver.
     */
    protected function balance(): Attribute
    {
        return Attribute::get(fn () => round((float) $this->amount - $this->paid, 2));
    }
}
