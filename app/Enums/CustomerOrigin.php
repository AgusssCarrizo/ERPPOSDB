<?php

namespace App\Enums;

/**
 * De dónde es el cliente: nos conoce por las redes o viene al local.
 */
enum CustomerOrigin: string
{
    case Store = 'store';
    case Social = 'social';

    public function label(): string
    {
        return match ($this) {
            self::Store => 'Local',
            self::Social => 'Redes sociales',
        };
    }

    /**
     * Ícono de <x-icon>.
     */
    public function icon(): string
    {
        return match ($this) {
            self::Store => 'storefront',
            self::Social => 'instagram',
        };
    }

    /**
     * Clases de Tailwind para la etiqueta en los listados.
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Store => 'bg-sky-50 text-sky-700 ring-sky-600/20',
            self::Social => 'bg-fuchsia-50 text-fuchsia-700 ring-fuchsia-600/20',
        };
    }
}
