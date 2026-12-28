<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductColor;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Carrito de la tienda online, guardado en la sesión del visitante: [renglón => cantidad].
 * El renglón es el id del producto, o "id-color" si se eligió un color ("12-3").
 *
 * Solo se guardan ids y cantidades; precio y stock se leen siempre de la base al mostrarlo,
 * así nunca queda un precio viejo. Si un producto se agota o se despublica, desaparece solo.
 */
class Cart
{
    private const KEY = 'cart';

    public function __construct(private readonly Session $session) {}

    /**
     * @return array<int|string, int>
     */
    public function quantities(): array
    {
        return $this->session->get(self::KEY, []);
    }

    /**
     * Clave del renglón en la sesión.
     */
    public static function key(Product $product, ?ProductColor $color = null): int|string
    {
        return $color === null ? $product->id : "{$product->id}-{$color->id}";
    }

    /**
     * El color de un renglón: "12-3" → 3. Sin color, 0.
     */
    private static function colorId(int|string $key): int
    {
        return Str::contains((string) $key, '-') ? (int) Str::after((string) $key, '-') : 0;
    }

    /**
     * Suma unidades de un producto. No deja pasar el stock: devuelve la cantidad que quedó.
     */
    public function add(Product $product, int $quantity = 1, ?ProductColor $color = null): int
    {
        return $this->set($product, ($this->quantities()[self::key($product, $color)] ?? 0) + $quantity, $color);
    }

    /**
     * Fija la cantidad de un producto (0 lo quita). Devuelve la cantidad que quedó.
     * Lo que ya hay de otros colores cuenta si usa unidades sin repartir (ver Product::availableStock()).
     */
    public function set(Product $product, int $quantity, ?ProductColor $color = null): int
    {
        $key = self::key($product, $color);
        $quantities = $this->quantities();
        $taken = collect($quantities)
            ->filter(fn (int $units, int|string $line) => (int) $line === $product->id && $line !== $key)
            ->mapWithKeys(fn (int $units, int|string $line) => [self::colorId($line) => $units])
            ->all();
        $quantity = max(0, min($quantity, $product->availableStock($color, $taken)));

        if ($quantity === 0) {
            unset($quantities[$key]);
        } else {
            $quantities[$key] = $quantity;
        }

        $this->session->put(self::KEY, $quantities);

        return $quantity;
    }

    public function remove(Product $product, ?ProductColor $color = null): void
    {
        $this->set($product, 0, $color);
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
     * @return Collection<int, array{product: Product, color: ?ProductColor, quantity: int, subtotal: float}>
     */
    public function lines(): Collection
    {
        $quantities = $this->quantities();

        // (int) "12-3" = 12: el id del producto es lo que está antes del guion.
        $products = Product::availableInStore()
            ->with('colors')
            ->findMany(collect($quantities)->keys()->map(fn (int|string $key) => (int) $key)->unique())
            ->keyBy('id');
        $taken = [];   // [producto => [color => unidades]] de los renglones ya leídos

        $lines = collect($quantities)
            ->map(function (int $quantity, int|string $key) use ($products, &$taken) {
                $product = $products->get((int) $key);
                $color = $product?->colors->find(self::colorId($key));

                // Ya no se vende, o se quitó ese color.
                if ($product === null || self::key($product, $color) !== $key) {
                    return null;
                }

                $quantity = min($quantity, $product->availableStock($color, $taken[$product->id] ?? []));
                $taken[$product->id][(int) $color?->id] = $quantity;

                return $quantity === 0 ? null : [
                    'product' => $product,
                    'color' => $color,
                    'quantity' => $quantity,
                    'subtotal' => round($product->final_price * $quantity, 2),
                ];
            })
            ->filter()
            ->values();

        $this->session->put(self::KEY, $lines->mapWithKeys(fn (array $line) => [self::key($line['product'], $line['color']) => $line['quantity']])->all());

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
