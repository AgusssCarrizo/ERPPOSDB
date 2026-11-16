<?php

namespace App\Http\Controllers\Erp;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    /**
     * Pedidos de la tienda online, filtrados por estado (pestañas). Sin filtro, todos.
     */
    public function index(Request $request): View
    {
        $status = OrderStatus::tryFrom((string) $request->query('estado'));

        return view('erp.orders.index', [
            'orders' => Order::query()
                ->withSum('items as units', 'quantity')
                ->when($status, fn ($query) => $query->where('status', $status))
                ->latest()
                ->latest('id')
                ->paginate(25)
                ->withQueryString(),
            'status' => $status,
            'counts' => Order::query()->selectRaw('status, count(*) as orders_count')->groupBy('status')->pluck('orders_count', 'status'),
        ]);
    }

    /**
     * Detalle del pedido, con el stock actual de cada producto para decidir si se puede confirmar.
     */
    public function show(Order $order): View
    {
        return view('erp.orders.show', [
            'order' => $order->load('items.product'),
        ]);
    }
}
