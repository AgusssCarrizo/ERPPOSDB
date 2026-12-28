<?php

namespace App\Http\Controllers\Shop;

use App\Enums\StoreSection;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\StoreSetting;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Portada de la tienda: hero, categorías, novedades, "Lo más buscado" (los ❤ del ERP), promoción y beneficios.
     */
    public function __invoke(): View
    {
        $settings = StoreSetting::current();

        // La promoción solo se muestra si el producto se puede comprar (publicado y con stock).
        $promoProduct = $settings->promo_product_id
            ? Product::availableInStore()->find($settings->promo_product_id)
            : null;

        $categories = Category::inStore()->ordered()->get();

        return view('shop.home', [
            'settings' => $settings,
            'categories' => $categories,
            // Los dos accesos grandes. Una sección sin productos disponibles no se muestra.
            'sections' => array_values(array_filter(
                StoreSection::cases(),
                fn (StoreSection $section) => $categories->contains('section', $section),
            )),
            // Lo último publicado. Varios pueden tener la misma fecha (importados juntos): desempata el id.
            'newArrivals' => Product::availableInStore()->newArrivals()->latest('published_at')->latest('id')->take(8)->get(),
            'featured' => Product::availableInStore()->where('is_featured', true)->latest('updated_at')->take(8)->get(),
            'promoProduct' => $promoProduct,
        ]);
    }
}
