<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Services\VisitTracker;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class VisitController extends Controller
{
    /**
     * Aviso de "se abrió una página" que manda el navegador (ver VisitTracker).
     */
    public function __invoke(Request $request, VisitTracker $visits): Response
    {
        $validated = $request->validate([
            'path' => ['required', 'string', 'max:300'],
            'tag' => ['nullable', 'string', 'max:100'],
            'referrer' => ['nullable', 'string', 'max:2000'],
        ]);

        $visits->record($validated['path'], $validated['tag'] ?? null, $validated['referrer'] ?? null);

        return response()->noContent();
    }
}
