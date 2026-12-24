<?php

namespace App\Enums;

/**
 * Estados de un encargo. "Ya hay stock" no es un estado: se calcula con el stock del producto.
 */
enum BackorderStatus: string
{
    case Waiting = 'waiting';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Waiting => 'Esperando stock',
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
            self::Waiting => 'bg-amber-50 text-amber-800 ring-amber-600/20',
            self::Delivered => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            self::Cancelled => 'bg-zinc-100 text-zinc-500 ring-zinc-500/20',
        };
    }
}
