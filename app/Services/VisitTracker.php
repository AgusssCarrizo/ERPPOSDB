<?php

namespace App\Services;

use App\Enums\VisitSource;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductInquiry;
use App\Models\ProductView;
use App\Models\StoreVisit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/**
 * Contador de visitas de la tienda online.
 *
 * El aviso lo manda el navegador (resources/js/app.js) en cada página: los robots de Google o las vistas
 * previas de WhatsApp no ejecutan JavaScript y casi no se cuentan. Una visita dura hasta 2 horas sin actividad.
 *
 * El número de visita va en una cookie propia y no en la sesión: si el aviso llegara junto con un
 * "Agregar al carrito", al guardar la sesión podría pisar el carrito.
 */
class VisitTracker
{
    public const COOKIE = 'visita';

    private const MINUTES = 120;

    public function __construct(private readonly Request $request) {}

    /**
     * Suma una página a la visita en curso, o empieza una nueva.
     */
    public function record(string $path, ?string $tag, ?string $referrer): void
    {
        if (Str::contains((string) $this->request->userAgent(), ['bot', 'crawl', 'spider', 'headless', 'lighthouse'], ignoreCase: true)) {
            return;
        }

        $visit = $this->current();

        if ($visit) {
            $visit->increment('pages');
        } else {
            $visit = StoreVisit::create([
                'date' => today(),
                'source' => VisitSource::detect($tag, $referrer, $this->request->userAgent(), $this->request->getHost()),
            ]);
        }

        // Se renueva en cada página: las 2 horas corren desde la última.
        Cookie::queue(self::COOKIE, (string) $visit->id, self::MINUTES);

        $this->countProduct($path);
    }

    public function addedToCart(): void
    {
        $this->current()?->update(['added_to_cart' => true]);
    }

    /**
     * Tocó un botón de WhatsApp para consultar. No es un pedido: el chat sigue fuera de la tienda.
     */
    public function askedOnWhatsapp(?int $productId): void
    {
        $visit = $this->current();

        if (! $visit) {
            return;
        }

        $visit->update(['asked_on_whatsapp' => true]);

        // Solo el botón de la ficha dice el producto; los demás (pie, preguntas) son consultas generales.
        $product = $productId ? Product::publishedInStore()->find($productId) : null;

        if ($product) {
            ProductInquiry::firstOrCreate(['store_visit_id' => $visit->id, 'product_id' => $product->id], ['date' => today()]);
        }
    }

    public function ordered(Order $order): void
    {
        $this->current()?->update(['added_to_cart' => true, 'order_id' => $order->id]);
    }

    private function current(): ?StoreVisit
    {
        $id = $this->request->cookie(self::COOKIE);

        return is_string($id) && ctype_digit($id) ? StoreVisit::find((int) $id) : null;
    }

    /**
     * Si la página es la ficha de un producto (/producto/{slug}), suma una vista.
     */
    private function countProduct(string $path): void
    {
        if (! Str::startsWith($path, '/producto/')) {
            return;
        }

        $product = Product::publishedInStore()->firstWhere('slug', rawurldecode(Str::after($path, '/producto/')));

        if ($product) {
            ProductView::firstOrCreate(['date' => today(), 'product_id' => $product->id])->increment('views');
        }
    }
}
