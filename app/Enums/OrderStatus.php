<?php

namespace App\Enums;

/**
 * Estados de un pedido de la tienda online.
 *
 *  Pendiente  → llegó por la web; todavía no se tocó el stock.
 *  Confirmado → lo acordaron por WhatsApp y se descontó el stock (a mano, con el botón del ERP).
 *  Entregado  → ya lo tiene el cliente.
 *  Cancelado  → no se concretó. Si estaba confirmado, el stock vuelve.
 */
enum OrderStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente',
            self::Confirmed => 'Confirmado',
            self::Delivered => 'Entregado',
            self::Cancelled => 'Cancelado',
        };
    }

    /**
     * Clases de Tailwind para la etiqueta en los listados.
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-50 text-amber-800 ring-amber-600/20',
            self::Confirmed => 'bg-indigo-50 text-indigo-700 ring-indigo-600/20',
            self::Delivered => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            self::Cancelled => 'bg-zinc-100 text-zinc-500 ring-zinc-500/20',
        };
    }

    /**
     * Si el stock de este pedido ya está descontado.
     */
    public function holdsStock(): bool
    {
        return in_array($this, [self::Confirmed, self::Delivered], true);
    }
}
