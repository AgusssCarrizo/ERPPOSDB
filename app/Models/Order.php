<?php

namespace App\Models;

use App\Enums\OrderPaymentMethod;
use App\Enums\OrderStatus;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Pedido de la tienda online. Se crea con App\Services\Ordering y cambia de estado solo por ahí.
 */
#[Fillable(['token', 'status', 'customer_name', 'customer_phone', 'notes', 'total', 'confirmed_at', 'payment_method', 'paid_on'])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'total' => 'decimal:2',
            'confirmed_at' => 'datetime',
            'payment_method' => OrderPaymentMethod::class,
            'paid_on' => 'date',
        ];
    }

    /**
     * Cada pedido nace con un token al azar para su página pública (/pedido/{token}).
     */
    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            $order->token ??= (string) Str::ulid();
            $order->status ??= OrderStatus::Pending;
        });
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Número para mostrar: P-000012
     */
    protected function number(): Attribute
    {
        return Attribute::get(fn () => 'P-'.str_pad((string) $this->id, 6, '0', STR_PAD_LEFT));
    }

    public function isPaid(): bool
    {
        return $this->paid_on !== null;
    }

    /**
     * Ganancia bruta: lo cobrado sin IVA menos el costo (los dos se copian al confirmar el pedido).
     */
    protected function profit(): Attribute
    {
        return Attribute::get(fn () => round($this->items->sum(function (OrderItem $item) {
            $netPrice = (float) $item->unit_price / (1 + (float) $item->tax_rate / 100);

            return ($netPrice - (float) $item->unit_cost) * $item->quantity;
        }), 2));
    }

    /**
     * Mensaje de WhatsApp que manda el cliente con el detalle del pedido.
     */
    public function whatsappMessage(): string
    {
        $lines = $this->items->map(fn (OrderItem $item) => "• {$item->quantity} × {$item->product_name} — ".shop_price($item->subtotal));

        return collect([
            "¡Hola! Quiero hacer el pedido {$this->number}:",
            ...$lines,
            'Total: '.shop_price($this->total),
            '',
            "Nombre: {$this->customer_name}",
            $this->notes ? "Aclaraciones: {$this->notes}" : null,
        ])->reject(fn (?string $line) => $line === null)->implode("\n");
    }

    /**
     * Link para escribirle al cliente desde el ERP. El teléfono lo escribe como quiere
     * ("03388 458046", "+54 9 3388…"): wa.me necesita solo dígitos con el 549 de Argentina adelante.
     */
    public function customerWhatsappUrl(): ?string
    {
        $number = ltrim((string) preg_replace('/\D/', '', $this->customer_phone), '0');

        if ($number === '') {
            return null;
        }

        return 'https://wa.me/'.(str_starts_with($number, '54') ? $number : "549{$number}");
    }
}
