<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductColor;
use App\Services\Cart;
use App\Services\VisitTracker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    /**
     * El carrito, con el formulario para mandar el pedido.
     */
    public function index(Cart $cart): View
    {
        $before = $cart->quantities();
        $lines = $cart->lines();

        return view('shop.cart', [
            'lines' => $lines,
            'total' => round($lines->sum('subtotal'), 2),
            // Se agotó o se despublicó algo desde que lo agregó: se le avisa.
            'adjusted' => $cart->changedSince($before),
        ]);
    }

    /**
     * "Agregar al carrito". Desde la tienda llega por fetch (JSON, sin recargar);
     * si el navegador no tiene JavaScript, es un formulario común y vuelve a la página.
     */
    public function store(Request $request, Cart $cart, VisitTracker $visits): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer'],
            'color_id' => ['nullable', 'integer'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:999'],
        ]);

        $product = Product::availableInStore()->find($validated['product_id']);

        if ($product === null) {
            return $this->respond($request, $cart, 'Este producto ya no está disponible.', 422);
        }

        $color = $this->color($product, $validated['color_id'] ?? null);

        // Sin el color no se puede preparar el pedido (o lo quitaron mientras miraba la página).
        if ($color === null && $product->colors()->exists()) {
            return $this->respond($request, $cart, 'Elegí un color disponible.', 422);
        }

        $previous = $cart->quantities()[Cart::key($product, $color)] ?? 0;
        $quantity = $cart->add($product, (int) ($validated['quantity'] ?? 1), $color);

        if ($quantity === 0) {
            return $this->respond($request, $cart, "No quedan unidades de {$product->shop_name}".($color ? " ({$color->name})" : '').'.', 422);
        }

        $visits->addedToCart();

        $message = $quantity === $previous
            ? "Ya tenés en el carrito todas las unidades que quedan de {$product->shop_name}."
            : "Agregaste {$product->shop_name}".($color ? " ({$color->name})" : '').' al carrito.';

        // "Comprar ahora" sin JavaScript: agrega y va directo al carrito.
        if ($request->boolean('buy_now') && ! $request->expectsJson()) {
            return to_route('shop.cart.index');
        }

        return $this->respond($request, $cart, $message);
    }

    /**
     * Cambiar la cantidad desde el carrito (0 lo quita).
     */
    public function update(Request $request, Cart $cart, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:999'],
            'color_id' => ['nullable', 'integer'],
        ]);

        $quantity = $cart->set($product, (int) $validated['quantity'], $this->color($product, $validated['color_id'] ?? null));

        return to_route('shop.cart.index')->with(
            'cart_message',
            $quantity < $validated['quantity'] ? "De {$product->shop_name} quedan solo {$quantity}." : null,
        );
    }

    public function destroy(Request $request, Cart $cart, Product $product): RedirectResponse
    {
        $cart->remove($product, $this->color($product, $request->integer('color_id')));

        return to_route('shop.cart.index');
    }

    /**
     * El color elegido, solo si es de ese producto.
     */
    private function color(Product $product, ?int $colorId): ?ProductColor
    {
        return $colorId ? $product->colors()->find($colorId) : null;
    }

    private function respond(Request $request, Cart $cart, string $message, int $status = 200): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'count' => $cart->count()], $status);
        }

        return back()->with('cart_message', $message);
    }
}
