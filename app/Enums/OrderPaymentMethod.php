<?php

namespace App\Enums;

/**
 * Medios de cobro de un pedido web: los del mostrador más la transferencia.
 * Mismos valores que SalePaymentMethod y PaymentMethod: la Caja los cruza.
 */
enum OrderPaymentMethod: string
{
    case Transfer = 'transfer';
    case MercadoPago = 'mercado_pago';
    case Cash = 'cash';
    case Debit = 'debit';
    case Credit = 'credit';

    public function label(): string
    {
        return match ($this) {
            self::Transfer => 'Transferencia',
            self::MercadoPago => 'Mercado Pago',
            self::Cash => 'Efectivo',
            self::Debit => 'Tarjeta de débito',
            self::Credit => 'Tarjeta de crédito',
        };
    }
}
