<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\OrderRequest;
use App\Models\Order;
use App\Models\StoreSetting;
use App\Services\Cart;
use App\Services\Ordering;
use App\Services\VisitTracker;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class OrderController extends Controller
{
    /**
     * Manda el carrito: crea el pedido (Pendiente, sin tocar el stock), vacía el carrito
     * y lleva a la página del pedido, donde está el botón para enviarlo por WhatsApp.
     */
    public function store(OrderRequest $request, Cart $cart, Ordering $ordering, VisitTracker $visits): RedirectResponse
    {
        $lines = $cart->lines();

        if ($lines->isEmpty()) {
            return to_route('shop.cart.index')->with('cart_message', 'Tu carrito quedó vacío: los productos que tenías se agotaron.');
        }

        $order = $ordering->place($lines, $request->validated());
        $cart->clear();
        $visits->ordered($order);

        return to_route('shop.orders.show', $order);
    }

    /**
     * Página del pedido. Se entra por el token (al azar), no por el número: tiene datos del cliente.
     */
    public function show(Order $order): View
    {
        return view('shop.order', [
            'order' => $order->load('items.product'),
            'whatsappUrl' => StoreSetting::current()->whatsappUrl($order->whatsappMessage()),
        ]);
    }
}
