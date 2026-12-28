<?php

namespace App\Services;

use App\Enums\SalePaymentMethod;
use App\Enums\StockMovementType;
use App\Models\Backorder;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Selling
{
    public function __construct(private readonly Inventory $inventory, private readonly Backordering $backordering) {}

    /**
     * Registra una venta del mostrador, en una sola transacción:
     *  - toma el precio final (con IVA) de cada producto desde la base, no desde la pantalla,
     *  - crea la venta, sus ítems y sus pagos,
     *  - descuenta el stock (movimiento "Venta" en Inventario).
     *
     * Los pagos más lo que queda en cuenta corriente ($onAccount, solo con cliente) tienen que sumar
     * exactamente el total; el vuelto se registra aparte con "tendered".
     * Si la venta entrega un encargo, el encargo queda cerrado.
     *
     * @param  list<array{product_id: int, color_id?: int|null, quantity: int}>  $items
     * @param  list<array{method: SalePaymentMethod, amount: float|string, tendered?: float|string|null}>  $payments
     */
    public function register(
        array $items,
        array $payments,
        float $discount = 0,
        ?string $notes = null,
        ?Customer $customer = null,
        float $onAccount = 0,
        ?Backorder $backorder = null,
    ): Sale {
        return DB::transaction(function () use ($items, $payments, $discount, $notes, $customer, $onAccount, $backorder) {
            $products = Product::query()->with('colors')->findMany(array_column($items, 'product_id'))->keyBy('id');

            $lines = array_map(function (array $item) use ($products) {
                $product = $products[$item['product_id']];

                return [
                    'product' => $product,
                    'color' => $product->colors->find($item['color_id'] ?? null),
                    'quantity' => (int) $item['quantity'],
                    'unit_price' => $product->final_price,
                    'subtotal' => round($item['quantity'] * $product->final_price, 2),
                ];
            }, $items);

            $subtotal = round(array_sum(array_column($lines, 'subtotal')), 2);
            $discount = round($discount, 2);
            $total = round($subtotal - $discount, 2);
            $onAccount = round($onAccount, 2);
            $paid = round(array_sum(array_map(fn ($payment) => (float) $payment['amount'], $payments)), 2);

            if ($discount > $subtotal) {
                throw ValidationException::withMessages(['discount' => 'El descuento no puede superar el total ('.money($subtotal).').']);
            }

            if ($onAccount > 0 && ! $customer) {
                throw ValidationException::withMessages(['customer_id' => 'Para dejar plata a cuenta, elegí el cliente.']);
            }

            // Si no coincide, lo más probable es que un precio haya cambiado mientras se armaba la venta.
            if (abs($paid + $onAccount - $total) > 0.009) {
                throw ValidationException::withMessages([
                    'payments' => 'Los pagos suman '.money($paid).($onAccount > 0 ? ' más '.money($onAccount).' a cuenta' : '').' y el total es '.money($total).'. Si cambió algún precio, recargá la pantalla.',
                ]);
            }

            $sale = Sale::create([
                'customer_id' => $customer?->id,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total' => $total,
                'on_account' => $onAccount,
                'notes' => $notes,
            ]);

            foreach ($lines as $line) {
                $sale->items()->create([
                    'product_id' => $line['product']->id,
                    'color_name' => $line['color']?->name,
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'tax_rate' => $line['product']->tax_rate,
                    'unit_cost' => $line['product']->cost_price,
                    'subtotal' => $line['subtotal'],
                ]);

                $this->inventory->record($line['product'], StockMovementType::Sale, -$line['quantity'], [
                    'color' => $line['color'],
                    'reference' => $sale,
                    'note' => "Venta {$sale->number}",
                ]);
            }

            foreach ($payments as $payment) {
                $sale->payments()->create([
                    'method' => $payment['method'],
                    'amount' => $payment['amount'],
                    // El "paga con" solo tiene sentido en efectivo.
                    'tendered' => $payment['method']->givesChange() ? ($payment['tendered'] ?? null) : null,
                ]);
            }

            if ($backorder) {
                $this->backordering->deliver($backorder, $sale);
            }

            return $sale;
        });
    }
}
