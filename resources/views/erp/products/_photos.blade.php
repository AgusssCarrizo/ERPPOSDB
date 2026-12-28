{{--
    Colores y fotos de la ficha de la tienda. Variable: $product (con colors.photos).
    La portada (listados, catálogo, POS) se cambia desde "Editar".
--}}
@php
    $groups = $product->colors->map(fn ($color) => ['color' => $color, 'photos' => $color->photos])
        ->push(['color' => null, 'photos' => $product->photos->whereNull('product_color_id')]);
@endphp
<section class="card">
    <header class="card-header">
        <h2 class="font-medium">Colores y fotos</h2>
        <p class="text-sm text-zinc-500">En la tienda, cada botón de color muestra sus fotos. Al vender se elige el color y se descuenta del suyo.</p>
    </header>

    @if ($errors->photos->any())
        <p class="px-5 pt-4 text-sm text-rose-600">{{ $errors->photos->first() }}</p>
    @endif

    <div class="divide-y divide-zinc-100">
        @foreach ($groups as ['color' => $color, 'photos' => $photos])
            <div class="p-5">
                <div class="flex items-center justify-between gap-3">
                    <p class="flex items-center gap-2 text-sm font-medium">
                        @if ($color)
                            <span class="size-5 rounded-full ring-1 ring-zinc-300" style="background-color: {{ $color->hex }}"></span> {{ $color->name }}
                            @if ($product->unassignedStock() === 0)
                                <span @class(['font-normal', 'text-zinc-500' => $color->stock > 0, 'text-rose-600' => $color->stock === 0])>· {{ $color->stock > 0 ? "{$color->stock} en stock" : 'agotado' }}</span>
                            @endif
                        @else
                            Fotos generales <span class="font-normal text-zinc-500">(se ven con todos los colores)</span>
                        @endif
                    </p>
                    @if ($color)
                        <form method="POST" action="{{ route('erp.products.colors.destroy', [$product, $color]) }}" onsubmit="return confirm('¿Eliminar este color y sus fotos?{{ $color->stock > 0 ? " Sus {$color->stock} unidades quedan sin color." : '' }}')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="cursor-pointer text-xs font-medium text-rose-600 hover:text-rose-700">Eliminar color</button>
                        </form>
                    @endif
                </div>

                <div class="mt-3 flex flex-wrap gap-3">
                    @foreach ($photos as $photo)
                        <div class="relative w-24">
                            <img src="{{ $photo->url }}" alt="" loading="lazy" class="aspect-4/5 w-full rounded-lg object-cover ring-1 ring-zinc-200">
                            <form method="POST" action="{{ route('erp.products.photos.destroy', [$product, $photo]) }}" onsubmit="return confirm('¿Eliminar esta foto?')" class="absolute top-1 right-1">
                                @csrf
                                @method('DELETE')
                                <button type="submit" title="Eliminar foto" class="grid size-7 cursor-pointer place-items-center rounded-full bg-white/90 text-rose-600 shadow-sm hover:bg-white">
                                    <x-icon name="trash" class="size-3.5" />
                                </button>
                            </form>
                        </div>
                    @endforeach

                    {{-- Se suben apenas se eligen --}}
                    <form method="POST" action="{{ route('erp.products.photos.store', $product) }}" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="product_color_id" value="{{ $color?->id }}">
                        <label class="flex aspect-4/5 w-24 cursor-pointer flex-col items-center justify-center gap-1 rounded-lg border-2 border-dashed border-zinc-300 bg-zinc-50 text-center text-xs font-medium text-indigo-600 hover:border-indigo-400">
                            <x-icon name="photo" class="size-6 text-zinc-400" /> Subir fotos
                            <input type="file" name="photos[]" accept="image/*" multiple class="sr-only" onchange="this.form.submit()">
                        </label>
                    </form>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Conteo: cuántas hay de cada color. Deja el stock total igual a la suma. --}}
    @if ($product->colors->isNotEmpty())
        @php $counted = $product->colors->sum('stock') > 0 || $product->stock === 0; @endphp
        <form id="stock-por-color" method="POST" action="{{ route('erp.products.colors.stock', $product) }}" class="scroll-mt-24 border-t border-zinc-200 p-5"
              x-data="{
                  counts: @js($product->colors->mapWithKeys(fn ($color) => [$color->id => old("stock.{$color->id}", $counted ? $color->stock : '')])),
                  stock: {{ $product->stock }},
                  get total() { return Object.values(this.counts).reduce((total, count) => total + (Number(count) || 0), 0) },
              }">
            @csrf
            @method('PUT')
            <h3 class="text-sm font-medium">Stock por color</h3>
            <p class="mt-0.5 text-sm text-zinc-500">
                @if ($product->unassignedStock() > 0)
                    <span class="font-medium text-amber-700">Hay {{ $product->unassignedStock() }} sin repartir.</span> Contá cuántas tenés de cada uno.
                @else
                    Si contás y da distinto, corregilo acá.
                @endif
            </p>
            <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3">
                @foreach ($product->colors as $color)
                    <label class="block text-sm text-zinc-700">
                        <span class="flex items-center gap-1.5"><span class="size-3 shrink-0 rounded-full ring-1 ring-zinc-300" style="background-color: {{ $color->hex }}"></span> <span class="truncate">{{ $color->name }}</span></span>
                        <input type="number" inputmode="numeric" min="0" step="1" name="stock[{{ $color->id }}]" x-model="counts[{{ $color->id }}]" class="form-input mt-1 tabular-nums" placeholder="0" required>
                    </label>
                @endforeach
            </div>
            <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-zinc-500">
                    Total: <b class="text-zinc-900 tabular-nums" x-text="total"></b>
                    <span x-show="total !== stock" x-cloak class="text-amber-700" x-text="`(hoy figuran ${stock}: el stock va a quedar en ${total})`"></span>
                </p>
                <button type="submit" class="btn-primary">Guardar stock por color</button>
            </div>
            @if ($errors->colorStock->any())
                <p class="mt-2 text-xs text-rose-600">{{ $errors->colorStock->first() }}</p>
            @endif
        </form>
    @endif

    <form method="POST" action="{{ route('erp.products.colors.store', $product) }}" class="flex flex-wrap items-end gap-3 border-t border-zinc-200 p-5">
        @csrf
        <div>
            <label for="color-name" class="block text-sm font-medium text-zinc-700">Color nuevo</label>
            <input type="text" id="color-name" name="name" maxlength="40" placeholder="Ej.: Beige" class="form-input mt-1.5" required>
        </div>
        <input type="color" name="hex" value="#d6c4a8" title="Color del botón" class="h-9.5 w-14 cursor-pointer rounded-md border border-zinc-300 bg-white p-1">
        <button type="submit" class="btn-secondary">Agregar color</button>
        @if ($errors->colors->any())
            <p class="w-full text-xs text-rose-600">{{ $errors->colors->first() }}</p>
        @endif
    </form>
</section>
