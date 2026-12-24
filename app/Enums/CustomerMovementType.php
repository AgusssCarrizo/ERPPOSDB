<?php

namespace App\Enums;

/**
 * Movimientos a mano de la cuenta corriente de un cliente. (Lo que queda debiendo de una venta sale de la venta.)
 *
 *  Pago       → entra plata y baja la deuda (o queda a favor, como una seña).
 *  Deuda      → algo que debe y no pasó por el POS, ej. lo que ya debía antes de usar el sistema.
 *  Devolución → le devolvemos plata que tenía a favor, ej. la seña de un encargo cancelado.
 */
enum CustomerMovementType: string
{
    case Payment = 'payment';
    case Charge = 'charge';
    case Refund = 'refund';

    public function label(): string
    {
        return match ($this) {
            self::Payment => 'Pago',
            self::Charge => 'Deuda',
            self::Refund => 'Devolución',
        };
    }

    /**
     * Si se mueve plata: lleva medio de pago y se ve en la Caja.
     */
    public function movesMoney(): bool
    {
        return $this !== self::Charge;
    }
}
