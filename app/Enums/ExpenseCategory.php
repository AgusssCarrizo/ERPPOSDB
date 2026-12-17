<?php

namespace App\Enums;

/**
 * Tipos de gasto. La mercadería no está a propósito: se carga en Compras.
 */
enum ExpenseCategory: string
{
    case Rent = 'rent';
    case Utilities = 'utilities';
    case Salaries = 'salaries';
    case Taxes = 'taxes';
    case Fees = 'fees';
    case Shipping = 'shipping';
    case Packaging = 'packaging';
    case Advertising = 'advertising';
    case Maintenance = 'maintenance';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Rent => 'Alquiler',
            self::Utilities => 'Servicios (luz, gas, internet)',
            self::Salaries => 'Sueldos',
            self::Taxes => 'Impuestos',
            self::Fees => 'Comisiones (tarjetas, Mercado Pago)',
            self::Shipping => 'Envíos y fletes',
            self::Packaging => 'Bolsas y embalaje',
            self::Advertising => 'Publicidad',
            self::Maintenance => 'Limpieza y mantenimiento',
            self::Other => 'Otros',
        };
    }
}
