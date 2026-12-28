<?php

namespace App\Http\Controllers\Pos;

use App\Enums\SalePaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\Backorder;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductColor;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pantalla de venta del mostrador.
 */
class PosController extends Controller
{
    /**
     * Puede abrirse con un cliente ya elegido (?cliente=) o para entregar un encargo (?encargo=).
     */
    public function __invoke(Request $request): View
    {
        $backorder = Backorder::query()->waiting()->whereNotNull('product_id')->find($request->integer('encargo'));

        // Se cargan todos los productos activos de una vez: la búsqueda en pantalla es instantánea
        // y funciona igual con el lector de código de barras.
        $products = Product::query()
            ->with('colors.photos')
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'category_id', 'name', 'sku', 'barcode', 'sale_price', 'tax_rate', 'stock', 'image_path'])
            ->map(fn (Product $product) => [
                'id' => $product->id,
                'category_id' => $product->category_id,
                'name' => $product->name,
                'sku' => $product->sku,
                'barcode' => $product->barcode,
                'price' => $product->final_price,
                'stock' => $product->stock,
                'image' => $product->image_url,
                'url' => route('erp.products.show', $product).'#stock-por-color',
                'colors' => $product->colors->map(fn (ProductColor $color) => [
                    'id' => $color->id,
                    'name' => $color->name,
                    'hex' => $color->hex,
                    'stock' => $color->stock,
                    'image' => $color->photos->first()?->url,
                ]),
            ]);

        return view('pos.index', [
            'products' => $products,
            'categories' => Category::ordered()->whereIn('id', $products->pluck('category_id'))->get(['id', 'name']),
            'methods' => SalePaymentMethod::cases(),
            'customers' => Customer::query()
                ->withBalance()
                ->orderBy('name')
                ->get()
                ->map(fn (Customer $customer) => $customer->forPos()),
            'customerId' => $backorder?->customer_id ?? ($request->integer('cliente') ?: null),
            'backorder' => $backorder?->only(['id', 'customer_id', 'product_id', 'quantity']),
        ]);
    }
}
