<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Models\Partner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Nombre de los socios. No hay porcentaje: la parte es siempre igual para todos.
 */
class PartnerController extends Controller
{
    public function update(Request $request, Partner $partner): RedirectResponse
    {
        $partner->update($request->validate(
            ['name' => ['required', 'string', 'max:60']],
            ['name.required' => 'Escribí el nombre del socio.', 'name.max' => 'El nombre es demasiado largo.'],
        ));

        return redirect()->route('erp.debts.index')->with('success', 'Nombre guardado.');
    }
}
