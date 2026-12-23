<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Solicitud del botón de arrepentimiento: un cliente quiere devolver lo que compró online.
 */
#[Fillable(['customer_name', 'customer_contact', 'order_number', 'reason', 'resolved_at'])]
class Withdrawal extends Model
{
    /**
     * Días corridos que da la ley desde que se recibe el producto (Ley 24.240, art. 34).
     */
    public const LEGAL_DAYS = 10;

    protected function casts(): array
    {
        return ['resolved_at' => 'datetime'];
    }

    /**
     * El código que se le da al cliente. Al azar: así no revela cuántas solicitudes hubo.
     */
    protected static function booted(): void
    {
        static::creating(fn (Withdrawal $withdrawal) => $withdrawal->code ??= 'ARR-'.Str::upper(Str::random(8)));
    }

    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->whereNull('resolved_at');
    }

    /**
     * El pedido que nombró el cliente ("P-000012", "12"...), si existe.
     */
    public function order(): ?Order
    {
        $id = ltrim((string) preg_replace('/\D/', '', (string) $this->order_number), '0');

        return $id === '' || strlen($id) > 9 ? null : Order::find((int) $id);
    }
}
