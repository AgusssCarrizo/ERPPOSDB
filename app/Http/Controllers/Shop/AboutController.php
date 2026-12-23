<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\StoreSetting;
use Illuminate\View\View;

class AboutController extends Controller
{
    /**
     * "Sobre nosotros": la historia y las fotos se cambian desde ERP → Tienda online.
     */
    public function __invoke(): View
    {
        return view('shop.about', ['settings' => StoreSetting::current()]);
    }
}
