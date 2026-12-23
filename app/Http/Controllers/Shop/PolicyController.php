<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class PolicyController extends Controller
{
    /**
     * Página "Envíos y cambios". Los textos se editan desde ERP → Tienda online.
     */
    public function __invoke(): View
    {
        return view('shop.policies');
    }
}
