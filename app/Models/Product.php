<?php

namespace App\Models;

use App\Enums\StockMovementType;
use App\Models\Concerns\HasSlug;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'category_id', 'brand_id', 'name', 'slug', 'sku', 'barcode', 'description', 'unit',
    'cost_price', 'sale_price', 'tax_rate', 'compare_price', 'stock', 'min_stock',
    'image_path', 'is_active', 'is_published', 'is_featured',
])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, HasSlug, SoftDeletes;

    public const UNITS = [
        'unidad' => 'Unidad',
        'caja' => 'Caja',
        'pack' => 'Pack',
        'kg' => 'Kilogramo',
        'litro' => 'Litro',
        'metro' => 'Metro',
    ];

    /**
     * Alícuotas de IVA sugeridas en el formulario. También se puede cargar cualquier otra a mano.
     */
    public const TAX_RATES = [
        '0' => 'Exento (0%)',
        '10.5' => '10,5%',
        '21' => '21%',
        '27' => '27%',
    ];

    /**
     * Precio final con IVA calculado en SQL (para filtrar y ordenar). Va 100.0 porque en SQLite
     * 21 / 100 es división entera y da 0. Redondea igual que `final_price`.
     */
    public const FINAL_PRICE_SQL = 'ROUND(sale_price * (1 + tax_rate / 100.0))';

    /**
     * Cuántos días es "novedad" un producto desde que se publicó en la tienda.
     */
    public const NEW_ARRIVAL_DAYS = 30;

    /**
     * Las novedades empiezan a contarse este día. Lo anterior se cargó todo junto al abrir la tienda:
     * sin este límite, el primer mes casi todo el catálogo sería "novedad".
     */
    private const NEW_ARRIVALS_SINCE = '2026-12-28';

    /**
     * Abreviaturas de depósito que se escriben completas en la tienda: "C/VASO" -> "con vaso".
     */
    private const SHOP_ABBREVIATIONS = [
        'c/' => 'con ',
        's/' => 'sin ',
        'p/' => 'para ',
    ];

    protected function casts(): array
    {
        return [
            'cost_price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'compare_price' => 'decimal:2',
            'stock' => 'integer',
            'min_stock' => 'integer',
            'is_active' => 'boolean',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
            'is_featured' => 'boolean',
        ];
    }

    /**
     * El stock con el que se crea el producto queda registrado como "Stock inicial".
     * Después, el stock solo cambia a través de App\Services\Inventory.
     */
    protected static function booted(): void
    {
        // Fecha de publicación (para Novedades). Solo la primera vez: ocultar un producto viejo
        // y volver a mostrarlo no lo hace nuevo.
        static::saving(function (Product $product) {
            if ($product->is_published && $product->published_at === null) {
                $product->published_at = now();
            }
        });

        static::created(function (Product $product) {
            if ($product->stock !== 0) {
                $product->stockMovements()->create([
                    'type' => StockMovementType::Initial,
                    'quantity' => $product->stock,
                    'stock_after' => $product->stock,
                    'unit_cost' => $product->cost_price,
                ]);
            }
        });
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     * Colores para elegir en la tienda (puede no tener ninguno).
     */
    public function colors(): HasMany
    {
        return $this->hasMany(ProductColor::class)->orderBy('position')->orderBy('id');
    }

    /**
     * Unidades que todavía no se sabe de qué color son: las que ya estaban antes de contar por color.
     */
    public function unassignedStock(): int
    {
        return max(0, $this->stock - (int) $this->colors->sum('stock'));
    }

    /**
     * Cuántas se pueden vender de un color: las suyas más las que están sin repartir.
     * $taken son las unidades de otros colores en la misma venta o carrito ([id del color => cantidad]):
     * si alguno lleva más de las que tiene, ya usó parte de las que están sin repartir.
     * Sin colores (o sin color elegido) es el stock que no es de ningún color.
     *
     * @param  array<int, int>  $taken
     */
    public function availableStock(?ProductColor $color = null, array $taken = []): int
    {
        $unassigned = $this->unassignedStock();

        foreach ($taken as $colorId => $quantity) {
            if ($colorId !== $color?->id) {
                $unassigned -= max(0, $quantity - (int) $this->colors->find($colorId)?->stock);
            }
        }

        return max(0, (int) $this->colors->find($color?->id)?->stock + $unassigned);
    }

    /**
     * Fotos de la ficha, además de la portada (image_path).
     */
    public function photos(): HasMany
    {
        return $this->hasMany(ProductPhoto::class)->orderBy('position')->orderBy('id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /**
     * Productos con stock positivo pero en o por debajo del mínimo.
     */
    #[Scope]
    protected function lowStock(Builder $query): void
    {
        $query->where('stock', '>', 0)->whereColumn('stock', '<=', 'min_stock');
    }

    #[Scope]
    protected function outOfStock(Builder $query): void
    {
        $query->where('stock', '<=', 0);
    }

    /**
     * Lo que se puede ver en la tienda online: publicado, activo y de una categoría activa (o sin categoría).
     * El stock no se filtra acá: la ficha de un producto agotado se sigue viendo (ver availableInStore()).
     */
    #[Scope]
    protected function publishedInStore(Builder $query): void
    {
        $query->where('is_published', true)
            ->where('is_active', true)
            ->where(function (Builder $query) {
                $query->whereNull('category_id')
                    ->orWhereHas('category', fn (Builder $query) => $query->where('is_active', true));
            });
    }

    /**
     * Lo que se lista en la tienda (portada, categorías, búsqueda): como el catálogo, solo con stock.
     */
    #[Scope]
    protected function availableInStore(Builder $query): void
    {
        $query->publishedInStore()->where('stock', '>', 0);
    }

    /**
     * Novedades: publicado hace poco. Con el tiempo sale solo, no hay que sacarlo a mano.
     */
    #[Scope]
    protected function newArrivals(Builder $query): void
    {
        $query->where('published_at', '>=', now()->subDays(self::NEW_ARRIVAL_DAYS)->max(self::NEW_ARRIVALS_SINCE));
    }

    /**
     * Ofertas: el precio "antes" (compare_price, final con IVA) es mayor al precio final actual.
     */
    #[Scope]
    protected function onSale(Builder $query): void
    {
        $query->whereNotNull('compare_price')->whereRaw('compare_price > '.self::FINAL_PRICE_SQL);
    }

    /**
     * Precio final (con IVA) entre dos valores. Cualquiera de los dos puede faltar.
     * El CAST hace falta en SQLite: el valor llega como texto y un número nunca es >= que un texto.
     */
    #[Scope]
    protected function finalPriceBetween(Builder $query, ?float $min, ?float $max): void
    {
        $query
            ->when($min !== null, fn (Builder $query) => $query->whereRaw(self::FINAL_PRICE_SQL.' >= CAST(? AS DECIMAL(12, 2))', [$min]))
            ->when($max !== null, fn (Builder $query) => $query->whereRaw(self::FINAL_PRICE_SQL.' <= CAST(? AS DECIMAL(12, 2))', [$max]));
    }

    /**
     * Aplica los filtros del listado (búsqueda, categoría, estado, stock, canal).
     */
    #[Scope]
    protected function filter(Builder $query, array $filters): void
    {
        $query
            ->when($filters['q'] ?? null, function (Builder $query, string $term) {
                $query->where(function (Builder $query) use ($term) {
                    $query->whereLike('name', "%{$term}%")
                        ->orWhereLike('sku', "%{$term}%")
                        ->orWhereLike('barcode', "%{$term}%");
                });
            })
            ->when($filters['category'] ?? null, fn (Builder $query, $id) => $query->where('category_id', $id))
            ->when($filters['brand'] ?? null, fn (Builder $query, $id) => $query->where('brand_id', $id))
            ->when($filters['status'] ?? null, fn (Builder $query, $status) => $query->where('is_active', $status === 'active'))
            ->when(($filters['stock'] ?? null) === 'low', fn (Builder $query) => $query->lowStock())
            ->when(($filters['stock'] ?? null) === 'out', fn (Builder $query) => $query->outOfStock())
            ->when(($filters['channel'] ?? null) === 'web', fn (Builder $query) => $query->where('is_published', true))
            ->when(($filters['channel'] ?? null) === 'pos', fn (Builder $query) => $query->where('is_active', true))
            ->when(($filters['channel'] ?? null) === 'featured', fn (Builder $query) => $query->where('is_featured', true));
    }

    /**
     * Precio final con IVA incluido, siempre en pesos enteros: el precio sin IVA se guarda con dos
     * decimales y, al sumarle el IVA, un precio redondo como 7250 daba 7250,01.
     */
    protected function finalPrice(): Attribute
    {
        return Attribute::get(fn () => round($this->sale_price * (1 + $this->tax_rate / 100)));
    }

    /**
     * Nombre para la tienda. Los importados vienen en MAYÚSCULAS de sistema ("ESCOBILLA C/VASO ACERO"):
     * se pasan a oración y se escriben las abreviaturas ("Escobilla con vaso acero"). Si el nombre
     * tiene bastantes minúsculas, alguien lo escribió a mano y se respeta tal cual.
     */
    protected function shopName(): Attribute
    {
        return Attribute::get(function () {
            $name = trim((string) $this->name);

            // "Casi todo en mayúsculas" (80% de las letras) también cuenta: "CANASTO C/TAPA 3.7 Lt." es de sistema.
            $letters = preg_replace('/\P{L}/u', '', $name);
            $uppercase = preg_replace('/\P{Lu}/u', '', $name);

            if ($letters === '' || mb_strlen($uppercase) / mb_strlen($letters) < 0.8) {
                return $name;
            }

            $name = mb_strtolower($name);
            $name = preg_replace_callback(
                '~(?<![\p{L}\d])([csp])/\s*~u',
                fn (array $match) => self::SHOP_ABBREVIATIONS[$match[1].'/'],
                $name,
            );

            return mb_strtoupper(mb_substr($name, 0, 1)).mb_substr($name, 1);
        });
    }

    /**
     * Está en oferta si tiene un precio "antes" mayor al precio final actual.
     */
    protected function isOnSale(): Attribute
    {
        return Attribute::get(fn () => $this->compare_price !== null && (float) $this->compare_price > $this->final_price);
    }

    /**
     * Margen sobre el costo, en porcentaje: costo 1000 y venta 1500 = 50%.
     */
    protected function margin(): Attribute
    {
        return Attribute::get(function () {
            if ($this->cost_price <= 0) {
                return null;
            }

            return round(($this->sale_price - $this->cost_price) / $this->cost_price * 100, 1);
        });
    }

    /**
     * 'out', 'low' u 'ok' según el stock actual.
     */
    protected function stockStatus(): Attribute
    {
        return Attribute::get(fn () => match (true) {
            $this->stock <= 0 => 'out',
            $this->stock <= $this->min_stock => 'low',
            default => 'ok',
        });
    }

    /**
     * Precios ya formateados. Lo usan la fila del listado y la edición rápida (JSON).
     */
    public function pricingSummary(): array
    {
        return [
            'has_cost' => $this->cost_price > 0,
            'margin' => $this->margin,
            'margin_label' => $this->margin === null ? '—' : percent($this->margin),
            'tax_rate' => (float) $this->tax_rate,
            'tax_label' => percent($this->tax_rate),
            'sale_price_label' => money($this->sale_price),
            'final_price_label' => money($this->final_price),
        ];
    }

    /**
     * Fotos de la ficha de la tienda, en orden. Las generales (color null) van al final y se ven con
     * cualquier color. La portada solo se suma si no hay fotos por color: si las hay, sería una repetida.
     *
     * @return list<array{url: string, color: ?int, alt: string}>
     */
    public function gallery(): array
    {
        $colors = $this->colors->keyBy('id');
        [$general, $byColor] = $this->photos->partition(fn (ProductPhoto $photo) => $photo->product_color_id === null);

        $gallery = $byColor->concat($general)->map(fn (ProductPhoto $photo) => [
            'url' => $photo->url,
            'color' => $photo->product_color_id,
            'alt' => trim($this->shop_name.' '.mb_strtolower((string) $colors->get($photo->product_color_id)?->name)),
        ]);

        if ($byColor->isEmpty() && $this->image_url) {
            $gallery->prepend(['url' => $this->image_url, 'color' => null, 'alt' => $this->shop_name]);
        }

        return $gallery->values()->all();
    }

    /**
     * Fotos para elegir en la historia de Instagram: primero la portada, después las de cada color y las generales.
     * La clave ('portada' o el id de la foto) es la que viaja en la dirección (?foto=).
     *
     * @return Collection<array-key, array{path: string, url: string, label: string}>
     */
    public function storyPhotos(): Collection
    {
        $photos = collect();

        if ($this->image_path) {
            $photos->put('portada', ['path' => $this->image_path, 'url' => $this->image_url, 'label' => 'Portada']);
        }

        foreach ($this->colors as $color) {
            foreach ($color->photos as $photo) {
                $photos->put($photo->id, ['path' => $photo->path, 'url' => $photo->url, 'label' => $color->name]);
            }
        }

        foreach ($this->photos->whereNull('product_color_id') as $photo) {
            $photos->put($photo->id, ['path' => $photo->path, 'url' => $photo->url, 'label' => 'General']);
        }

        return $photos;
    }

    protected function imageUrl(): Attribute
    {
        return Attribute::get(fn () => $this->image_path ? Storage::disk('public')->url($this->image_path) : null);
    }
}
