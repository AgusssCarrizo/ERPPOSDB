<?php

namespace App\Services;

use App\Enums\OrderPaymentMethod;
use App\Enums\OrderStatus;
use App\Enums\StockMovementType;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductColor;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pedidos de la tienda online: se crean desde el carrito y cambian de estado desde el ERP.
 *
 * Hacer el pedido NO toca el stock (el cliente todavía tiene que mandarlo por WhatsApp y acordar).
 * El stock se descuenta a mano al confirmarlo, y vuelve si un pedido confirmado se cancela.
 */
class Ordering
{
    public function __construct(private readonly Inventory $inventory) {}

    /**
     * Crea el pedido con los renglones del carrito. Los precios salen de la base, no del navegador.
     *
     * @param  Collection<int, array{product: Product, color?: ?ProductColor, quantity: int, subtotal: float}>  $lines
     * @param  array{customer_name: string, customer_phone: string, notes?: string|null}  $customer
     */
    public function place(Collection $lines, array $customer): Order
    {
        if ($lines->isEmpty()) {
            throw ValidationException::withMessages(['cart' => 'Tu carrito está vacío.']);
        }

        return DB::transaction(function () use ($lines, $customer) {
            $order = Order::create([
                'customer_name' => $customer['customer_name'],
                'customer_phone' => $customer['customer_phone'],
                'notes' => $customer['notes'] ?? null,
                'total' => round($lines->sum('subtotal'), 2),
            ]);

            foreach ($lines as $line) {
                $order->items()->create([
                    'product_id' => $line['product']->id,
                    'product_color_id' => $line['color']->id ?? null,
                    // Con el color, para saber cuál preparar: "Sábana King 1200 hilos (Camel)".
                    'product_name' => mb_substr($line['product']->shop_name, 0, 210).(isset($line['color']) ? " ({$line['color']->name})" : ''),
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['product']->final_price,
                    'subtotal' => $line['subtotal'],
                ]);
            }

            return $order;
        });
    }

    /**
     * Pendiente → Confirmado: descuenta el stock de todos los productos (o de ninguno, si alguno no alcanza).
     */
    public function confirm(Order $order): void
    {
        $this->ensureStatus($order, [OrderStatus::Pending], 'Solo se puede confirmar un pedido pendiente.');

        DB::transaction(function () use ($order) {
            foreach ($order->items as $item) {
                $this->moveStock($item, -$item->quantity, "Pedido {$order->number}");
                // Se copian ahora, como en una venta: si después cambian, la ganancia de este pedido no.
                $item->update(['tax_rate' => $item->product->tax_rate, 'unit_cost' => $item->product->cost_price]);
            }

            $order->update(['status' => OrderStatus::Confirmed, 'confirmed_at' => now()]);
        });
    }

    /**
     * Confirmado → Entregado.
     */
    public function deliver(Order $order): void
    {
        $this->ensureStatus($order, [OrderStatus::Confirmed], 'Primero confirmá el pedido (eso descuenta el stock).');

        $order->update(['status' => OrderStatus::Delivered]);
    }

    /**
     * Pendiente o Confirmado → Cancelado. Si ya se había descontado el stock, vuelve.
     * Un pedido entregado no se cancela: eso sería una devolución.
     */
    public function cancel(Order $order): void
    {
        $this->ensureStatus($order, [OrderStatus::Pending, OrderStatus::Confirmed], 'Un pedido entregado no se puede cancelar.');

        if ($order->isPaid()) {
            throw ValidationException::withMessages(['status' => 'Este pedido está cobrado. Si devolviste la plata, primero quitá el cobro y después cancelalo.']);
        }

        DB::transaction(function () use ($order) {
            if ($order->status->holdsStock()) {
                foreach ($order->items as $item) {
                    $this->moveStock($item, $item->quantity, "Pedido {$order->number} cancelado");
                }
            }

            $order->update(['status' => OrderStatus::Cancelled]);
        });
    }

    /**
     * Registra que el pedido se cobró: desde ese momento cuenta en la Caja, en la fecha del cobro.
     */
    public function registerPayment(Order $order, OrderPaymentMethod $method, string $date): void
    {
        $this->ensureStatus($order, [OrderStatus::Confirmed, OrderStatus::Delivered], 'Primero confirmá el pedido (eso descuenta el stock).');

        if ($order->isPaid()) {
            throw ValidationException::withMessages(['status' => 'Este pedido ya está cobrado.']);
        }

        $order->update(['payment_method' => $method, 'paid_on' => $date]);
    }

    /**
     * Quita el cobro (se cargó mal o se devolvió la plata): deja de contar en la Caja.
     */
    public function removePayment(Order $order): void
    {
        $order->update(['payment_method' => null, 'paid_on' => null]);
    }

    /**
     * Movimiento de inventario del renglón. Si no alcanza el stock, el mensaje dice de qué producto.
     */
    private function moveStock(OrderItem $item, int $quantity, string $note): void
    {
        try {
            $this->inventory->record($item->product, StockMovementType::WebOrder, $quantity, [
                'color' => $item->color,
                'reference' => $item->order,
                'note' => $note,
            ]);
        } catch (ValidationException) {
            throw ValidationException::withMessages([
                'status' => "No alcanza el stock de \"{$item->product_name}\": hay {$item->product->fresh()->availableStock($item->color)} y el pedido lleva {$item->quantity}. Cargá la compra o ajustá el pedido con el cliente.",
            ]);
        }
    }

    /**
     * @param  list<OrderStatus>  $allowed
     */
    private function ensureStatus(Order $order, array $allowed, string $message): void
    {
        if (! in_array($order->status, $allowed, true)) {
            throw ValidationException::withMessages(['status' => $message]);
        }
    }
}
