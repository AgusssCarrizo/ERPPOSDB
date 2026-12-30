<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Product;
use App\Models\StoreSetting;
use App\Services\Cart;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Todas las páginas de la tienda usan la configuración (anuncio, contacto), las categorías del pie
        // y la cantidad de unidades del carrito (el número de la bolsa).
        View::composer('components.layouts.shop', function ($view) {
            $view->with([
                'store' => StoreSetting::current(),
                'menuCategories' => Category::inStore()->ordered()->get(['id', 'name', 'slug', 'section']),
                // El menú muestra "Novedades" solo mientras haya alguna.
                'hasNewArrivals' => Product::availableInStore()->newArrivals()->exists(),
                'cartCount' => app(Cart::class)->count(),
            ]);
        });
    }
}
