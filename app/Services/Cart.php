<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Collection;

/**
 * Carrito de la tienda online, guardado en la sesión del visitante: [product_id => cantidad].
 *
 * Solo se guardan ids y cantidades; precio y stock se leen siempre de la base al mostrarlo,
 * así nunca queda un precio viejo. Si un producto se agota o se despublica, desaparece solo.
 */
class Cart
{
    private const KEY = 'cart';

    public function __construct(private readonly Session $session) {}

    /**
     * @return array<int, int>
     */
    public function quantities(): array
    {
        return $this->session->get(self::KEY, []);
    }

    /**
     * Suma unidades de un producto. No deja pasar el stock: devuelve la cantidad que quedó.
     */
    public function add(Product $product, int $quantity = 1): int
    {
        return $this->set($product, ($this->quantities()[$product->id] ?? 0) + $quantity);
    }

    /**
     * Fija la cantidad de un producto (0 lo quita). Devuelve la cantidad que quedó.
     */
    public function set(Product $product, int $quantity): int
    {
        $quantity = max(0, min($quantity, $product->stock));
        $quantities = $this->quantities();

        if ($quantity === 0) {
            unset($quantities[$product->id]);
        } else {
            $quantities[$product->id] = $quantity;
        }

        $this->session->put(self::KEY, $quantities);

        return $quantity;
    }

    public function remove(Product $product): void
    {
        $this->set($product, 0);
    }

    public function clear(): void
    {
        $this->session->forget(self::KEY);
    }

    /**
     * Unidades en total (el número del ícono de la bolsa).
     */
    public function count(): int
    {
        return array_sum($this->quantities());
    }

    /**
     * Renglones con los datos actuales de cada producto. De paso corrige la sesión:
     * saca lo que ya no se puede comprar y baja cantidades al stock que queda.
     *
     * @return Collection<int, array{product: Product, quantity: int, subtotal: float}>
     */
    public function lines(): Collection
    {
        $quantities = $this->quantities();

        $products = Product::availableInStore()->findMany(array_keys($quantities))->keyBy('id');

        $lines = collect($quantities)
            ->filter(fn (int $quantity, int $id) => $products->has($id))
            ->map(function (int $quantity, int $id) use ($products) {
                $product = $products[$id];
                $quantity = min($quantity, $product->stock);

                return [
                    'product' => $product,
                    'quantity' => $quantity,
                    'subtotal' => round($product->final_price * $quantity, 2),
                ];
            })
            ->values();

        $this->session->put(self::KEY, $lines->mapWithKeys(fn (array $line) => [$line['product']->id => $line['quantity']])->all());

        return $lines;
    }

    /**
     * Si al leer el carrito hubo que sacar o achicar algo (para avisarle al cliente).
     */
    public function changedSince(array $before): bool
    {
        return $before != $this->quantities();
    }
}
