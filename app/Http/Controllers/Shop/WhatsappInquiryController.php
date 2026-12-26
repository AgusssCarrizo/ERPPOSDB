<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Services\VisitTracker;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class WhatsappInquiryController extends Controller
{
    /**
     * Aviso de "tocó un botón de WhatsApp" que manda el navegador (ver VisitTracker).
     */
    public function __invoke(Request $request, VisitTracker $visits): Response
    {
        $validated = $request->validate(['product_id' => ['nullable', 'integer']]);

        $visits->askedOnWhatsapp(isset($validated['product_id']) ? (int) $validated['product_id'] : null);

        return response()->noContent();
    }
}
