<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case Transfer = 'transfer';
    case MercadoPago = 'mercado_pago';   // mismo valor que en SalePaymentMethod: la Caja los cruza
    case Check = 'check';
    case Card = 'card';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Efectivo',
            self::Transfer => 'Transferencia',
            self::MercadoPago => 'Mercado Pago',
            self::Check => 'Cheque',
            self::Card => 'Tarjeta',
            self::Other => 'Otro',
        };
    }
}
