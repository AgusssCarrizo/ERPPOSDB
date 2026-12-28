{{--
    Listado de la tienda: catálogo completo, una búsqueda o una categoría ($category).
    Filtros (columna izquierda; en el celular se abren con "Filtros"): categoría, precio y ofertas.
    En la página de una categoría, elegir otra lleva a esa categoría; en el catálogo, se filtra con ?categoria=.
--}}
@php
    $onCategoryPage = request()->routeIs('shop.categories.show');
    // Se vuelve a la sección (Blanquería / Bazar) o a Novedades si se está ahí; si no, a todos los productos.
    $parentUrl = fn (array $query = []) => match (true) {
        $section !== null => route('shop.sections.show', [$section, ...$query]),
        $newArrivals => route('shop.new-arrivals', $query),
        default => route('shop.products.index', $query),
    };
    $parentLabel = $section?->label() ?? ($newArrivals ? 'Novedades' : 'Productos');
    $activeFilters = collect([
        'q' => $filters['q'] !== '' ? "“{$filters['q']}”" : null,
        'categoria' => ! $onCategoryPage && $category ? $category->name : null,
        'desde' => $filters['desde'] !== null ? 'Desde '.shop_price($filters['desde']) : null,
        'hasta' => $filters['hasta'] !== null ? 'Hasta '.shop_price($filters['hasta']) : null,
        'ofertas' => $filters['ofertas'] ? 'Solo ofertas' : null,
    ])->filter();

    // Link a una categoría conservando el resto de los filtros (sin la página: se vuelve a la 1).
    $categoryUrl = fn (?\App\Models\Category $item) => match (true) {
        $onCategoryPage && $item !== null => route('shop.categories.show', [$item, ...request()->except('page', 'categoria')]),
        $onCategoryPage => $parentUrl(request()->except('page', 'categoria')),
        default => request()->fullUrlWithQuery(['categoria' => $item?->slug, 'page' => null]),
    };
@endphp

<x-layouts.shop :title="$title">
    <section class="mx-auto max-w-7xl px-4 pt-12 sm:px-6 lg:px-8" x-data="{ filtersOpen: false }">
        <nav class="flex items-center gap-1.5 text-[11px] font-medium tracking-[0.15em] text-ink/50 uppercase">
            <a href="{{ route('shop.home') }}" class="hover:text-ink">Inicio</a>
            <x-icon name="chevron-right" class="size-3" />
            @if ($category)
                <a href="{{ $parentUrl() }}" class="hover:text-ink">{{ $parentLabel }}</a>
                <x-icon name="chevron-right" class="size-3" />
                <span class="text-ink">{{ $category->name }}</span>
            @else
                <span class="text-ink">{{ $parentLabel }}</span>
            @endif
        </nav>

        <div class="mt-6 flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="shop-eyebrow">{{ $eyebrow }}</p>
                <h1 class="mt-3 font-display text-4xl sm:text-5xl">{{ $title }}</h1>
                @if ($section && ! $category)
                    <p class="mt-3 text-sm text-ink/60">{{ $section->description() }}</p>
                @endif
                <p class="mt-2 text-sm text-ink/50">
                    {{ $products->total() }} {{ $products->total() === 1 ? 'producto' : 'productos' }}
                </p>
            </div>

            <div class="flex items-center gap-2 text-sm">
                <button type="button" @click="filtersOpen = ! filtersOpen"
                        class="flex cursor-pointer items-center gap-2 rounded-full border border-ink/10 bg-white px-4 py-2 lg:hidden">
                    <x-icon name="adjustments" class="size-4" />
                    Filtros
                    @if ($activeFilters->isNotEmpty())
                        <span class="grid size-5 place-items-center rounded-full bg-ink text-[10px] text-white">{{ $activeFilters->count() }}</span>
                    @endif
                </button>

                {{-- Pertenece al formulario de filtros (form="filtros"): al ordenar se mantienen los filtros --}}
                <label for="orden" class="hidden text-ink/50 sm:inline">Ordenar por</label>
                <select id="orden" name="orden" form="filtros" onchange="this.form.submit()"
                        class="cursor-pointer rounded-full border border-ink/10 bg-white py-2 pr-8 pl-4 focus:border-sand focus:outline-none">
                    @foreach (\App\Http\Controllers\Shop\ProductController::SORTS as $value => $label)
                        <option value="{{ $value }}" @selected(request('orden', 'recent') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- minmax(0, 1fr): sin eso la columna de productos no se achica y en el celular se sale de la pantalla --}}
        <div class="mt-10 grid grid-cols-[minmax(0,1fr)] gap-10 lg:grid-cols-[14rem_minmax(0,1fr)]">
            {{--
                Filtros. La lista de categorías se desliza sola, sin mover los productos: en la compu la columna
                queda fija y no pasa el alto de la pantalla, así Precio y Promociones están siempre a la vista.
            --}}
            <aside class="lg:block" :class="filtersOpen ? 'block' : 'hidden'">
                <form id="filtros" method="GET" action="{{ request()->url() }}" class="space-y-8 rounded-3xl bg-white p-6 lg:sticky lg:top-28 lg:flex lg:max-h-[calc(100vh-8.5rem)] lg:flex-col lg:bg-transparent lg:p-0">
                    @if ($filters['q'] !== '')
                        <input type="hidden" name="q" value="{{ $filters['q'] }}">
                    @endif
                    @if (! $onCategoryPage && $category)
                        <input type="hidden" name="categoria" value="{{ $category->slug }}">
                    @endif

                    @if ($filterCategories->isNotEmpty())
                        <div class="lg:flex lg:min-h-48 lg:flex-col">
                            <h2 class="text-[11px] font-semibold tracking-[0.25em] uppercase">Categoría</h2>
                            {{--
                                Al abrir, la lista arranca en la categoría elegida (si no, podría quedar escondida más abajo).
                                Solo si hay algo para deslizar se frena el arrastre a la página; si entra entera, la rueda mueve la página.
                            --}}
                            <ul x-data="{
                                    scrolls: false,
                                    measure() { this.scrolls = this.$el.scrollHeight > this.$el.clientHeight },
                                    showCurrent() {
                                        const item = this.$el.querySelector('[aria-current]');
                                        this.$el.scrollTop = item ? item.offsetTop - this.$el.clientHeight / 2 : 0;
                                        this.measure();
                                    },
                                }"
                                x-init="$nextTick(() => showCurrent()); $watch('filtersOpen', () => $nextTick(() => showCurrent()))"
                                @resize.window="measure()"
                                :class="scrolls && 'overscroll-contain'"
                                class="slim-scrollbar relative mt-4 max-h-[17rem] space-y-1 overflow-y-auto pr-2 text-sm lg:max-h-none lg:min-h-0">
                                <li>
                                    <a href="{{ $categoryUrl(null) }}" @if (! $category) aria-current="true" @endif
                                       @class(['flex rounded-lg px-3 py-1.5 transition', 'bg-ink text-white' => ! $category, 'text-ink/70 hover:bg-sand-light hover:text-ink' => $category])>
                                        Todas
                                    </a>
                                </li>
                                @foreach ($filterCategories as $item)
                                    <li>
                                        <a href="{{ $categoryUrl($item) }}" @if ($item->is($category)) aria-current="true" @endif
                                           @class(['flex items-center justify-between gap-2 rounded-lg px-3 py-1.5 transition', 'bg-ink text-white' => $item->is($category), 'text-ink/70 hover:bg-sand-light hover:text-ink' => ! $item->is($category)])>
                                            <span class="truncate">{{ $item->name }}</span>
                                            <span class="text-xs opacity-60">{{ $item->matching_count }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div>
                        <h2 class="text-[11px] font-semibold tracking-[0.25em] uppercase">Precio</h2>
                        <div class="mt-4 flex items-center gap-2">
                            <label class="sr-only" for="desde">Precio desde</label>
                            <input id="desde" type="number" name="desde" min="0" step="1" inputmode="numeric" placeholder="Desde"
                                   value="{{ $filters['desde'] !== null ? (int) $filters['desde'] : '' }}"
                                   class="w-full min-w-0 rounded-full border border-ink/10 bg-white px-4 py-2 text-sm placeholder:text-ink/40 focus:border-sand focus:outline-none">
                            <span class="text-ink/30">–</span>
                            <label class="sr-only" for="hasta">Precio hasta</label>
                            <input id="hasta" type="number" name="hasta" min="0" step="1" inputmode="numeric" placeholder="Hasta"
                                   value="{{ $filters['hasta'] !== null ? (int) $filters['hasta'] : '' }}"
                                   class="w-full min-w-0 rounded-full border border-ink/10 bg-white px-4 py-2 text-sm placeholder:text-ink/40 focus:border-sand focus:outline-none">
                        </div>
                        <button type="submit" class="shop-btn-outline mt-3 w-full cursor-pointer py-2.5">Aplicar precio</button>
                    </div>

                    <div>
                        <h2 class="text-[11px] font-semibold tracking-[0.25em] uppercase">Promociones</h2>
                        <label class="mt-4 flex cursor-pointer items-center gap-3 text-sm">
                            <input type="checkbox" name="ofertas" value="1" @checked($filters['ofertas']) onchange="this.form.submit()"
                                   class="size-4 cursor-pointer rounded accent-ink">
                            Solo ofertas
                        </label>
                    </div>
                </form>
            </aside>

            <div>
                {{-- Filtros aplicados: cada uno se quita con su cruz --}}
                @if ($activeFilters->isNotEmpty())
                    <div class="mb-8 flex flex-wrap items-center gap-2">
                        @foreach ($activeFilters as $key => $label)
                            <a href="{{ request()->fullUrlWithoutQuery([$key, 'page']) }}" title="Quitar filtro"
                               class="flex items-center gap-1.5 rounded-full bg-white py-1.5 pr-2.5 pl-4 text-xs ring-1 ring-ink/10 transition hover:ring-ink/30">
                                {{ $label }}
                                <x-icon name="x" class="size-3.5 text-ink/50" />
                            </a>
                        @endforeach
                        <a href="{{ request()->url() }}" class="shop-link ml-2">Limpiar filtros</a>
                    </div>
                @endif

                @if ($products->isEmpty())
                    <div class="rounded-[2rem] bg-white px-6 py-20 text-center">
                        <p class="font-display text-2xl italic">No encontramos productos</p>
                        @if ($activeFilters->isNotEmpty())
                            <p class="mt-2 text-sm text-ink/50">Probá sacando algún filtro.</p>
                            <a href="{{ request()->url() }}" class="shop-btn mt-8">Limpiar filtros</a>
                        @else
                            <p class="mt-2 text-sm text-ink/50">Probá con otra búsqueda o mirá todo el catálogo.</p>
                            <a href="{{ route('shop.products.index') }}" class="shop-btn mt-8">Ver todo</a>
                        @endif
                    </div>
                @else
                    <div class="grid grid-cols-2 gap-x-5 gap-y-10 md:grid-cols-3">
                        @foreach ($products as $product)
                            <x-shop.product-card :product="$product" />
                        @endforeach
                    </div>

                    @if ($products->hasPages())
                        <div class="mt-14">
                            {{ $products->links() }}
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </section>
</x-layouts.shop>
