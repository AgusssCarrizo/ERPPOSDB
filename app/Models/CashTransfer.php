<?php

namespace App\Models;

use Database\Factories\CashTransferFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Pase de efectivo a Mercado Pago. Es solo la anotación: el sistema no mueve plata de verdad.
 * No se edita; si está mal, se elimina y se carga de nuevo.
 */
#[Fillable(['date', 'amount', 'note'])]
class CashTransfer extends Model
{
    /** @use HasFactory<CashTransferFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    #[Scope]
    protected function between(Builder $query, string $from, string $to): void
    {
        $query->whereDate('date', '>=', $from)->whereDate('date', '<=', $to);
    }
}
