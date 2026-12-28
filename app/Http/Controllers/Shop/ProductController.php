<?php

namespace App\Http\Controllers\Shop;

use App\Enums\StoreSection;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\StoreSetting;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    /**
     * Órdenes del listado. El precio final depende del IVA, así que se ordena por la cuenta completa
     * (con 100.0: en SQLite 21 / 100 da 0 por ser división entera).
     */
    public const SORTS = [
        'recent' => 'Más nuevos',
        'price_asc' => 'Menor precio',
        'price_desc' => 'Mayor precio',
        'name' => 'Nombre (A–Z)',
    ];

    /**
     * Catálogo completo: todos los productos disponibles, o los de la búsqueda del encabezado,
     * con filtros de categoría (?categoria=slug), precio (?desde= &hasta=) y ofertas (?ofertas=1).
     */
    public function index(Request $request): View
    {
        $term = trim((string) $request->query('q'));

        $category = $request->filled('categoria')
            ? Category::query()->where('is_active', true)->firstWhere('slug', $request->query('categoria'))
            : null;

        return view('shop.products.index', [
            'title' => match (true) {
                $term !== '' => "Resultados para “{$term}”",
                $category !== null => $category->name,
                default => 'Todos los productos',
            },
            'eyebrow' => $term !== '' ? 'Búsqueda' : 'Catálogo',
            ...self::listing($request, $category),
        ]);
    }

    /**
     * Arma el listado filtrado y ordenado. Lo usan el catálogo y las páginas de categoría
     * (ahí la categoría viene de la URL y no se puede quitar).
     * Con $section, los productos y las categorías del costado son solo los de esa sección.
     * Con $newArrivals, solo las novedades, y "Más nuevos" ordena por la fecha en que se publicaron.
     *
     * @return array{products: LengthAwarePaginator, category: ?Category, section: ?StoreSection, newArrivals: bool, filters: array{q: string, desde: ?float, hasta: ?float, ofertas: bool}, filterCategories: Collection<int, Category>}
     */
    public static function listing(Request $request, ?Category $category, ?StoreSection $section = null, bool $newArrivals = false): array
    {
        $filters = [
            'q' => trim((string) $request->query('q')),
            'desde' => self::priceFrom($request->query('desde')),
            'hasta' => self::priceFrom($request->query('hasta')),
            'ofertas' => $request->boolean('ofertas'),
        ];

        // Todo lo que coincide con los filtros salvo la categoría: de acá salen los contadores de cada una.
        $matching = Product::availableInStore()
            ->when($filters['q'] !== '', fn (Builder $query) => $query->whereLike('name', "%{$filters['q']}%"))
            ->finalPriceBetween($filters['desde'], $filters['hasta'])
            ->when($filters['ofertas'], fn (Builder $query) => $query->onSale())
            ->when($section, fn (Builder $query) => $query->whereRelation('category', 'section', $section))
            ->when($newArrivals, fn (Builder $query) => $query->newArrivals());

        $counts = $matching->clone()
            ->groupBy('category_id')
            ->selectRaw('category_id, count(*) as total')
            ->pluck('total', 'category_id');

        $products = $matching->clone()->when($category, fn (Builder $query) => $query->where('category_id', $category->id));
        $newestBy = $newArrivals ? 'published_at' : 'created_at';

        return [
            'products' => self::sorted($products, $request->query('orden'), $newestBy)->paginate(24)->withQueryString(),
            'category' => $category,
            'section' => $section,
            'newArrivals' => $newArrivals,
            'filters' => $filters,
            // Se ocultan las categorías sin resultados (salvo la elegida, para poder ver que está marcada).
            'filterCategories' => Category::inStore()->ordered()
                ->when($section, fn (Builder $query) => $query->where('section', $section))
                ->get()
                ->each(fn (Category $item) => $item->setAttribute('matching_count', (int) ($counts[$item->id] ?? 0)))
                ->filter(fn (Category $item) => $item->matching_count > 0 || $item->is($category))
                ->values(),
        ];
    }

    /**
     * Precio escrito en el filtro: vacío o inválido = sin límite.
     */
    private static function priceFrom(mixed $value): ?float
    {
        return is_numeric($value) && $value >= 0 ? (float) $value : null;
    }

    /**
     * Ficha del producto. Se ve aunque no tenga stock (el link pudo haberse compartido antes de agotarse).
     */
    public function show(Product $product): View
    {
        abort_unless(Product::publishedInStore()->whereKey($product->id)->exists(), 404);

        $settings = StoreSetting::current();

        return view('shop.products.show', [
            'product' => $product->load(['category', 'brand', 'colors', 'photos']),
            'settings' => $settings,
            // Solo las del momento de comprar (cómo comprar, pagos, envíos y cambios).
            'faqs' => array_slice($settings->faqs(), 0, 4),
            'whatsappUrl' => $settings->productWhatsappUrl($product),
            'related' => Product::availableInStore()
                ->whereKeyNot($product->id)
                ->when($product->category_id, fn (Builder $query, int $id) => $query->where('category_id', $id))
                ->inRandomOrder()
                ->take(4)
                ->get(),
        ]);
    }

    /**
     * Aplica el orden elegido en el listado (lo usan también las páginas de categoría).
     */
    public static function sorted(Builder $query, ?string $sort, string $newestBy = 'created_at'): Builder
    {
        return match ($sort) {
            'price_asc' => $query->orderByRaw(Product::FINAL_PRICE_SQL.' asc'),
            'price_desc' => $query->orderByRaw(Product::FINAL_PRICE_SQL.' desc'),
            'name' => $query->orderBy('name'),
            default => $query->latest($newestBy)->latest('id'),
        };
    }
}
