<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\StoreSetting;
use Illuminate\View\View;

class FaqController extends Controller
{
    /**
     * Preguntas frecuentes: cómo comprar, pagos, envíos y cambios.
     */
    public function __invoke(): View
    {
        $settings = StoreSetting::current();

        return view('shop.faq', [
            'settings' => $settings,
            'faqs' => $settings->faqs(),
        ]);
    }
}
