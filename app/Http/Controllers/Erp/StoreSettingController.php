<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Http\Requests\Erp\StoreSettingRequest;
use App\Models\Product;
use App\Models\StoreSetting;
use App\Services\ImageStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class StoreSettingController extends Controller
{
    /**
     * Textos e imágenes de la tienda online.
     */
    public function edit(): View
    {
        return view('erp.store.edit', [
            'settings' => StoreSetting::current(),
            'featuredCount' => Product::availableInStore()->where('is_featured', true)->count(),
            'publishedCount' => Product::availableInStore()->count(),
            // Para la promoción se puede elegir cualquier producto publicado (si no tiene stock, el bloque no se muestra).
            'promoProducts' => Product::publishedInStore()->orderBy('name')->get(['id', 'name', 'stock']),
        ]);
    }

    public function update(StoreSettingRequest $request, ImageStorage $images): RedirectResponse
    {
        $settings = StoreSetting::current();
        $data = $request->safe()->except([
            ...StoreSetting::IMAGES,
            ...array_map(fn (string $image) => "remove_{$image}", StoreSetting::IMAGES),
        ]);

        foreach (StoreSetting::IMAGES as $image) {
            $column = "{$image}_path";

            if ($request->hasFile($image)) {
                $data[$column] = $images->replace($request->file($image), 'store', $image, $settings->{$column});
            } elseif ($request->boolean("remove_{$image}")) {
                $images->delete($settings->{$column});
                $data[$column] = null;
            }
        }

        $settings->update($data);

        return redirect()
            ->route('erp.store.edit')
            ->with('success', 'Tienda actualizada.');
    }
}
