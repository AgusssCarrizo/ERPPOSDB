<?php

namespace App\Services;

use App\Enums\AdjustmentReason;
use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\ProductColor;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Único lugar donde cambia el stock de un producto (salvo el stock inicial al crearlo).
 * Cada cambio deja un StockMovement y actualiza products.stock en la misma transacción.
 *
 * Si el producto tiene colores, cada uno tiene su parte del stock (product_colors.stock). Lo que no es
 * de ningún color está "sin repartir": al vender un color se usan primero las suyas y después esas.
 */
class Inventory
{
    /**
     * Registra un movimiento. $quantity positivo suma, negativo resta. Con "color", también cambia su stock.
     *
     * @param  array{color?: ProductColor|null, reason?: AdjustmentReason, note?: string|null, unit_cost?: float|string|null, reference?: Model}  $details
     */
    public function record(Product $product, StockMovementType $type, int $quantity, array $details = []): StockMovement
    {
        return DB::transaction(function () use ($product, $type, $quantity, $details) {
            // Relee el producto bloqueándolo, por si dos movimientos llegan a la vez.
            $locked = Product::query()->lockForUpdate()->findOrFail($product->getKey());
            $stockAfter = $locked->stock + $quantity;

            if ($stockAfter < 0) {
                throw ValidationException::withMessages([
                    'quantity' => "No alcanza el stock: hay {$locked->stock} y querés sacar ".abs($quantity).'.',
                ]);
            }

            $color = isset($details['color']) ? $locked->colors()->findOrFail($details['color']->getKey()) : null;
            $available = $locked->availableStock($color);

            if ($quantity < 0 && -$quantity > $available) {
                throw ValidationException::withMessages([
                    'quantity' => $color
                        ? "No alcanza el stock de {$color->name}: hay {$available} y querés sacar ".abs($quantity).'.'
                        : 'Elegí el color: el stock de este producto está repartido por color.',
                ]);
            }

            $color?->update(['stock' => max(0, $color->stock + $quantity)]);
            $locked->update(['stock' => $stockAfter]);
            $product->setRawAttributes($locked->getAttributes(), true);   // el objeto que nos pasaron queda al día
            $product->unsetRelation('colors');

            $reference = $details['reference'] ?? null;

            return $locked->stockMovements()->create([
                'color_name' => $color?->name,
                'type' => $type,
                'reason' => $details['reason'] ?? null,
                'quantity' => $quantity,
                'stock_after' => $stockAfter,
                'unit_cost' => $details['unit_cost'] ?? $locked->cost_price,
                'note' => $details['note'] ?? null,
                'reference_type' => $reference?->getMorphClass(),
                'reference_id' => $reference?->getKey(),
            ]);
        });
    }

    /**
     * Ajuste manual: rotura, pérdida, devolución, corrección…
     */
    public function adjust(Product $product, int $quantity, AdjustmentReason $reason, ?string $note = null, ?ProductColor $color = null): StockMovement
    {
        return $this->record($product, StockMovementType::Adjustment, $quantity, compact('reason', 'note', 'color'));
    }

    /**
     * Conteo físico: se carga lo que hay y se registra la diferencia.
     * Con color, se cuenta solo ese color. Devuelve null si el conteo coincide con el sistema (no hay nada que ajustar).
     */
    public function count(Product $product, int $counted, ?string $note = null, ?ProductColor $color = null): ?StockMovement
    {
        $difference = $counted - ($color ?? $product)->fresh()->stock;

        if ($difference === 0) {
            return null;
        }

        return $this->record($product, StockMovementType::Count, $difference, compact('note', 'color'));
    }

    /**
     * Conteo de todos los colores: el stock del producto pasa a ser la suma y no queda nada sin repartir.
     * Si la suma da distinto de lo que había, la diferencia queda registrada como un conteo.
     *
     * @param  array<int, int>  $counts  [id del color => unidades], con todos los colores del producto
     */
    public function countColors(Product $product, array $counts): void
    {
        DB::transaction(function () use ($product, $counts) {
            // Bloquea el producto antes de tocar los colores, como hace record().
            Product::query()->lockForUpdate()->findOrFail($product->getKey());
            $colors = $product->colors()->get();

            // Todo pasa a "sin repartir", se corrige el total y recién ahí se reparte.
            $product->colors()->update(['stock' => 0]);
            $note = mb_substr('Por color: '.$colors->map(fn (ProductColor $color) => "{$color->name} {$counts[$color->id]}")->join(', '), 0, 255);
            $this->count($product, array_sum($counts), $note);
            $colors->each(fn (ProductColor $color) => $product->colors()->whereKey($color->id)->update(['stock' => $counts[$color->id]]));

            $product->refresh();
        });
    }
}
