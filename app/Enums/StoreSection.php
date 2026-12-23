<?php

namespace App\Enums;

/**
 * Las dos grandes secciones de la tienda online. Cada categoría va en una (o en ninguna).
 * El valor es también la dirección: /blanqueria y /bazar.
 */
enum StoreSection: string
{
    case Linens = 'blanqueria';
    case Bazaar = 'bazar';

    public function label(): string
    {
        return match ($this) {
            self::Linens => 'Blanquería',
            self::Bazaar => 'Bazar',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Linens => 'Sábanas, toallas, mantas y todo lo textil para tu casa.',
            self::Bazaar => 'Cocina, mesa, mates, organización y decoración.',
        };
    }
}
