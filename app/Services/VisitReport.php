<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\ProductInquiry;
use App\Models\ProductView;
use App\Models\StoreVisit;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Números de la tienda online para un período: cuánta gente entró, de dónde vino y cuántos pidieron.
 */
class VisitReport
{
    /** @var Collection<int, StoreVisit> una fila por origen, con sus totales */
    private readonly Collection $sources;

    public function __construct(public readonly string $from, public readonly string $to)
    {
        $this->sources = StoreVisit::query()
            ->whereDate('date', '>=', $from)
            ->whereDate('date', '<=', $to)
            ->selectRaw('source, count(*) as visits, sum(case when added_to_cart then 1 else 0 end) as carts, sum(case when asked_on_whatsapp then 1 else 0 end) as inquiries, count(order_id) as orders')
            ->groupBy('source')
            ->get();
    }

    public function visits(): int
    {
        return (int) $this->sources->sum('visits');
    }

    /**
     * Visitas que agregaron algo al carrito.
     */
    public function carts(): int
    {
        return (int) $this->sources->sum('carts');
    }

    /**
     * Visitas que tocaron un botón de WhatsApp para consultar.
     */
    public function inquiries(): int
    {
        return (int) $this->sources->sum('inquiries');
    }

    /**
     * Visitas que terminaron en un pedido.
     */
    public function orders(): int
    {
        return (int) $this->sources->sum('orders');
    }

    /**
     * Qué parte de las visitas representa una cantidad (ej.: 3 pedidos de 200 visitas = 1,5).
     */
    public function rate(int $amount): float
    {
        return $this->visits() > 0 ? round($amount / $this->visits() * 100, 1) : 0.0;
    }

    /**
     * De dónde vinieron, de mayor a menor.
     *
     * @return Collection<int, array{label: string, visits: int, inquiries: int, orders: int, share: float}>
     */
    public function bySource(): Collection
    {
        return $this->sources
            ->sortByDesc('visits')
            ->map(fn (StoreVisit $row) => [
                'label' => $row->source->label(),
                'visits' => (int) $row->visits,
                'inquiries' => (int) $row->inquiries,
                'orders' => (int) $row->orders,
                'share' => $this->rate((int) $row->visits),
            ])
            ->values();
    }

    /**
     * Día por día, del más viejo al más nuevo. Los días sin visitas no aparecen.
     *
     * @return Collection<int, array{date: string, visits: int, carts: int, inquiries: int, orders: int}>
     */
    public function daily(): Collection
    {
        return StoreVisit::query()
            ->whereDate('date', '>=', $this->from)
            ->whereDate('date', '<=', $this->to)
            ->selectRaw('date, count(*) as visits, sum(case when added_to_cart then 1 else 0 end) as carts, sum(case when asked_on_whatsapp then 1 else 0 end) as inquiries, count(order_id) as orders')
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->map(fn (StoreVisit $row) => [
                'date' => $row->date->toDateString(),
                'visits' => (int) $row->visits,
                'carts' => (int) $row->carts,
                'inquiries' => (int) $row->inquiries,
                'orders' => (int) $row->orders,
            ]);
    }

    /**
     * Los productos más mirados (sirve para saber cuáles publicar y promocionar).
     *
     * @return Collection<int, ProductView>
     */
    public function topProducts(int $limit = 10): Collection
    {
        return ProductView::query()
            ->with('product')
            ->whereDate('date', '>=', $this->from)
            ->whereDate('date', '<=', $this->to)
            ->selectRaw('product_id, sum(views) as views')
            ->groupBy('product_id')
            ->orderByDesc('views')
            ->orderBy('product_id')
            ->limit($limit)
            ->get();
    }

    /**
     * Los productos por los que más consultaron por WhatsApp.
     *
     * @return Collection<int, ProductInquiry>
     */
    public function topInquiries(int $limit = 10): Collection
    {
        return ProductInquiry::query()
            ->with('product')
            ->whereDate('date', '>=', $this->from)
            ->whereDate('date', '<=', $this->to)
            ->selectRaw('product_id, count(*) as inquiries')
            ->groupBy('product_id')
            ->orderByDesc('inquiries')
            ->orderBy('product_id')
            ->limit($limit)
            ->get();
    }

    /**
     * Mes a mes, del más nuevo al más viejo. "Pedidos" y "vendido" son los que se confirmaron,
     * y growth es cuánto crecieron los pedidos contra el mes anterior (null = no hay con qué comparar).
     *
     * @return list<array{month: CarbonImmutable, visits: int, orders: int, sold: float, growth: ?float}>
     */
    public static function monthly(int $months = 6): array
    {
        $current = CarbonImmutable::today()->startOfMonth();
        // Un mes de más, para comparar el más viejo que se muestra.
        $since = $current->subMonths($months);

        $visits = StoreVisit::query()
            ->whereDate('date', '>=', $since)
            ->selectRaw('date, count(*) as visits')
            ->groupBy('date')
            ->get()
            ->groupBy(fn (StoreVisit $row) => $row->date->format('Y-m'))
            ->map(fn (Collection $days) => (int) $days->sum('visits'));

        $orders = Order::query()
            ->whereIn('status', [OrderStatus::Confirmed, OrderStatus::Delivered])
            ->where('confirmed_at', '>=', $since)
            ->get(['id', 'total', 'confirmed_at'])
            ->groupBy(fn (Order $order) => $order->confirmed_at->format('Y-m'));

        $rows = [];

        for ($i = 0; $i < $months; $i++) {
            $month = $current->subMonths($i);
            $monthOrders = $orders->get($month->format('Y-m'), collect());
            $before = $orders->get($month->subMonth()->format('Y-m'), collect())->count();

            $rows[] = [
                'month' => $month,
                'visits' => $visits->get($month->format('Y-m'), 0),
                'orders' => $monthOrders->count(),
                'sold' => round((float) $monthOrders->sum('total'), 2),
                'growth' => $before > 0 ? round(($monthOrders->count() - $before) / $before * 100, 1) : null,
            ];
        }

        return $rows;
    }
}
